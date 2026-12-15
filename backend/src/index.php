<?php

// Libera requisições do frontend React (CORS)
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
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