<?php
// Koneksi database MySQL (default XAMPP: user root, tanpa password)
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn  = getenv('DS_DB_DSN') ?: 'mysql:host=127.0.0.1;dbname=digitalsign;charset=utf8mb4';
        $user = getenv('DS_DB_USER') ?: 'root';
        $pass = getenv('DS_DB_PASS') ?: '';
        try {
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            http_response_code(500);
            exit('Koneksi database gagal. Pastikan MySQL aktif dan database.sql sudah diimpor.');
        }
    }
    return $pdo;
}
