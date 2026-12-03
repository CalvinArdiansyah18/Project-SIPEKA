<?php
// Koneksi database. Kredensial dibaca dari environment / .env (lihat env.php).
// Jangan tulis host/user/password langsung di file ini.

require_once __DIR__ . '/env.php';

$DB_HOST = env_atau('DB_HOST');
$DB_PORT = env_atau('DB_PORT', '5432');
$DB_NAME = env_atau('DB_NAME', 'postgres');
$DB_USER = env_atau('DB_USER');
$DB_PASS = env_atau('DB_PASS');
$DB_SSLMODE = env_atau('DB_SSLMODE', 'prefer');

$dsn = "pgsql:host={$DB_HOST};port={$DB_PORT};dbname={$DB_NAME};sslmode={$DB_SSLMODE}";

try {
    $pdo = new PDO(
        $dsn,
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Database connection failed.');
}