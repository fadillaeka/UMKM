<?php
// ============================================================
//  config.php  –  Konfigurasi koneksi database Thors Printing
//  Letakkan file ini di folder yang SAMA dengan api/*.php
// ============================================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // ← ganti sesuai user MySQL kamu
define('DB_PASS', '');           // ← ganti sesuai password MySQL kamu
define('DB_NAME', 'thors_printing');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

// Helper: kirim JSON response
function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');          // izinkan akses dari file HTML lokal
    header('Access-Control-Allow-Headers: Content-Type');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Helper: baca JSON body dari request
function getBody(): array {
    $raw = file_get_contents('php://input');
    return json_decode($raw, true) ?? [];
}
