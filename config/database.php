<?php
// Defaults match a fresh XAMPP install.
$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '3306';
$database = getenv('DB_NAME') ?: 'merivale';

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
        getenv('DB_USER') ?: 'root',
        getenv('DB_PASSWORD') ?: '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
         PDO::ATTR_EMULATE_PREPARES => false]
    );
} catch (PDOException $error) {
    error_log('Merivale database connection failed (' . $error->getCode() . '): ' . $error->getMessage());

    if (PHP_SAPI === 'cli') {
        throw $error;
    }

    http_response_code(503);
    header('Content-Type: text/html; charset=UTF-8');
    exit(
        '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Database unavailable</title></head><body>' .
        '<h1>Database unavailable</h1>' .
        '<p>Start MySQL in the XAMPP Control Panel, then verify DB_HOST, DB_PORT, DB_NAME, DB_USER, and DB_PASSWORD.</p>' .
        '<p>If the database has not been created yet, create it and import schema.sql.</p></body></html>'
    );
}
