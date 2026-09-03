<?php
// /sdcard/www/Keuangan/api/config.php
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$host     = '127.0.0.1';
$port     = '3306';
$dbname   = 'db_keuangan';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Gagal koneksi database: ' . $e->getMessage()
    ]);
    exit;
}

function sendResponse($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

function getActiveUserId($pdo, $requestedId = null) {
    if (!empty($requestedId) && (int)$requestedId > 0) {
        return (int)$requestedId;
    }
    $stmt = $pdo->query("SELECT id FROM users ORDER BY id DESC LIMIT 1");
    $id = $stmt->fetchColumn();
    return $id ? (int)$id : 1;
}
