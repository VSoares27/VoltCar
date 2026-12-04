<?php

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

// Conexão PDO com PostgreSQL
function getDb(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'pgsql:host=%s;port=5432;dbname=%s',
            getenv('DB_HOST') ?: 'db',
            getenv('POSTGRES_DB') ?: 'voltcar'
        );
        $pdo = new PDO($dsn, getenv('POSTGRES_USER'), getenv('POSTGRES_PASSWORD'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}

// 1. Healthcheck (R1 e R2)
if ($uri === '/api/health' && $method === 'GET') {
    header('Content-Type: application/json');
    try {
        getDb()->query('SELECT 1');
        echo json_encode(['status' => 'ok', 'db' => 'connected']);
    } catch (Throwable $e) {
        http_response_code(503);
        echo json_encode(['status' => 'error', 'db' => 'disconnected']);
    }
    exit;
}

// 2. Endpoint de métricas para o Prometheus (R6)
if ($uri === '/metrics' && $method === 'GET') {
    header('Content-Type: text/plain; version=0.0.4');
    try {
        $stmt = getDb()->query('SELECT tire_compound, COUNT(*) AS total FROM lap_setups GROUP BY tire_compound');
        $rows = $stmt->fetchAll();

        echo "# HELP race_laps_recorded_total Total de voltas registradas por composto\n";
        echo "# TYPE race_laps_recorded_total gauge\n";
        foreach ($rows as $row) {
            $compound = preg_replace('/[^a-zA-Z0-9_]/', '', $row['tire_compound']);
            echo "race_laps_recorded_total{compound=\"{$compound}\"} {$row['total']}\n";
        }
    } catch (Throwable $e) {
        echo "# Erro ao coletar métricas do banco\n";
    }
    exit;
}

// 3. CRUD de Setups (/api/setups)
header('Content-Type: application/json');

if ($uri === '/api/setups' && $method === 'GET') {
    $stmt = getDb()->query('SELECT * FROM lap_setups ORDER BY created_at DESC');
    echo json_encode($stmt->fetchAll());
    exit;
}

if ($uri === '/api/setups' && $method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (empty($data['track_name']) || empty($data['car_model']) || empty($data['lap_time']) || empty($data['tire_compound'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Campos obrigatórios ausentes']);
        exit;
    }

    $stmt = getDb()->prepare(
        'INSERT INTO lap_setups (track_name, car_model, lap_time, lap_time_ms, tire_compound, setup_notes)
         VALUES (:track, :car, :lap, :ms, :compound, :notes) RETURNING *'
    );
    $stmt->execute([
        ':track'    => $data['track_name'],
        ':car'      => $data['car_model'],
        ':lap'      => $data['lap_time'],
        ':ms'       => (int) ($data['lap_time_ms'] ?? 0),
        ':compound' => $data['tire_compound'],
        ':notes'    => $data['setup_notes'] ?? '',
    ]);

    http_response_code(201);
    echo json_encode($stmt->fetch());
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