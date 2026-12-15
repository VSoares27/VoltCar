<?php

// Libera requisições do frontend React (CORS)
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$uri = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/') ?: '/';
$method = $_SERVER['REQUEST_METHOD'];

function getDb(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $databaseUrl = getenv('DATABASE_URL');
        if ($databaseUrl) {
            $parts = parse_url($databaseUrl);
            $dsn = sprintf(
                'pgsql:host=%s;port=%s;dbname=%s',
                $parts['host'],
                $parts['port'] ?? 5432,
                ltrim($parts['path'], '/')
            );
            $user = $parts['user'] ?? '';
            $pass = $parts['pass'] ?? '';
        } else {
            $dsn = sprintf(
                'pgsql:host=%s;port=%s;dbname=%s',
                getenv('DB_HOST') ?: 'db',
                getenv('DB_PORT') ?: '5432',
                getenv('POSTGRES_DB') ?: 'voltcar'
            );
            $user = getenv('POSTGRES_USER');
            $pass = getenv('POSTGRES_PASSWORD');
        }

        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        $pdo->exec('
            CREATE TABLE IF NOT EXISTS lap_setups (
                id SERIAL PRIMARY KEY,
                track_name VARCHAR(100) NOT NULL,
                car_model VARCHAR(100) NOT NULL,
                lap_time VARCHAR(20) NOT NULL,
                lap_time_ms INTEGER NOT NULL,
                tire_compound VARCHAR(30) NOT NULL,
                setup_notes TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ');
    }
    return $pdo;
}

// 1. Endpoint de Saúde (R1 e R2)
if ($uri === '/api/health' && $method === 'GET') {
    header('Content-Type: application/json');
    $start = microtime(true);
    try {
        getDb()->query('SELECT 1');
        $latencyMs = round((microtime(true) - $start) * 1000, 2);

        http_response_code(200);
        echo json_encode([
            'status'     => 'ok',
            'service'    => 'voltcar-backend',
            'db'         => 'connected',
            'latency_ms' => $latencyMs,
            'timestamp'  => date('c'),
        ]);
    } catch (Throwable $e) {
        http_response_code(503);
        echo json_encode([
            'status'  => 'error',
            'service' => 'voltcar-backend',
            'db'      => 'disconnected',
            'error'   => 'Falha na conexão com o banco de dados',
        ]);
    }
    exit;
}

// 2. Endpoint de Métricas para o Prometheus (R6)
if ($uri === '/metrics' && $method === 'GET') {
    header('Content-Type: text/plain; version=0.0.4');
    try {
        $stmt = getDb()->query('SELECT tire_compound, COUNT(*) AS total FROM lap_setups GROUP BY tire_compound');
        $rows = $stmt->fetchAll();

        echo "# HELP voltcar_laps_recorded_total Total de voltas registradas por composto\n";
        echo "# TYPE voltcar_laps_recorded_total gauge\n";
        foreach ($rows as $row) {
            $compound = preg_replace('/[^a-zA-Z0-9_]/', '', $row['tire_compound']);
            echo "voltcar_laps_recorded_total{compound=\"{$compound}\"} {$row['total']}\n";
        }
    } catch (Throwable $e) {
        echo "# Erro ao coletar métricas\n";
    }
    exit;
}

// 3. Rotas do CRUD (/api/setups)
header('Content-Type: application/json');

if ($uri === '/api/setups' && $method === 'GET') {
    $stmt = getDb()->query('SELECT * FROM lap_setups ORDER BY created_at DESC');
    echo json_encode($stmt->fetchAll());
    exit;
}

if ($uri === '/api/setups' && $method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (
        empty($data['track_name']) ||
        empty($data['car_model']) ||
        empty($data['lap_time']) ||
        empty($data['tire_compound'])
    ) {
        http_response_code(400);
        echo json_encode(['error' => 'Campos obrigatórios: track_name, car_model, lap_time, tire_compound']);
        exit;
    }

    $stmt = getDb()->prepare(
        'INSERT INTO lap_setups (track_name, car_model, lap_time, lap_time_ms, tire_compound, setup_notes)
         VALUES (:track, :car, :lap, :ms, :compound, :notes) RETURNING *'
    );
    $stmt->execute([
        ':track'    => trim($data['track_name']),
        ':car'      => trim($data['car_model']),
        ':lap'      => trim($data['lap_time']),
        ':ms'       => (int) ($data['lap_time_ms'] ?? 0),
        ':compound' => trim($data['tire_compound']),
        ':notes'    => trim($data['setup_notes'] ?? ''),
    ]);

    http_response_code(201);
    echo json_encode($stmt->fetch());
    exit;
}

if (preg_match('#^/api/setups/(\d+)$#', $uri, $matches) && $method === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);
    $stmt = getDb()->prepare(
        'UPDATE lap_setups
         SET track_name = :track, car_model = :car, lap_time = :lap, lap_time_ms = :ms, tire_compound = :compound, setup_notes = :notes
         WHERE id = :id RETURNING *'
    );
    $stmt->execute([
        ':track'    => trim($data['track_name'] ?? ''),
        ':car'      => trim($data['car_model'] ?? ''),
        ':lap'      => trim($data['lap_time'] ?? ''),
        ':ms'       => (int) ($data['lap_time_ms'] ?? 0),
        ':compound' => trim($data['tire_compound'] ?? ''),
        ':notes'    => trim($data['setup_notes'] ?? ''),
        ':id'       => (int) $matches[1],
    ]);

    $updated = $stmt->fetch();
    if (!$updated) {
        http_response_code(404);
        echo json_encode(['error' => 'Setup não encontrado']);
        exit;
    }
    echo json_encode($updated);
    exit;
}

if (preg_match('#^/api/setups/(\d+)$#', $uri, $matches) && $method === 'DELETE') {
    $stmt = getDb()->prepare('DELETE FROM lap_setups WHERE id = :id');
    $stmt->execute([':id' => (int) $matches[1]]);
    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Setup não encontrado']);
        exit;
    }
    http_response_code(204);
    exit;
}

http_response_code(404);
echo json_encode(['error' => 'Rota não encontrada']);