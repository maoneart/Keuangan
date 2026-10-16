<?php
// /home/maonear1/api.maoneart.my.id/public/keuangan/config.php
// Production Cloud Database Configuration for MaoneArt Keuangan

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
$dbname   = 'maonear1_keuangan';
$username = 'maonear1_admin';
$password = 'Tokopedia1803';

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
        'message' => 'Gagal koneksi cloud database: ' . $e->getMessage()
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
    // Cari user Hermawan atau user terakhir
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = 'maone.miui@gmail.com' LIMIT 1");
    $stmt->execute();
    $id = $stmt->fetchColumn();
    if ($id) {
        return (int)$id;
    }
    $stmt2 = $pdo->query("SELECT id FROM users ORDER BY id DESC LIMIT 1");
    $id2 = $stmt2->fetchColumn();
    return $id2 ? (int)$id2 : 1;
}
