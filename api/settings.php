<?php
// /sdcard/www/Keuangan/api/settings.php
require_once __DIR__ . '/config.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $key = $_GET['key'] ?? 'gemini_api_key';
    $stmt = $pdo->prepare("SELECT key_value FROM app_settings WHERE key_name = ? LIMIT 1");
    $stmt->execute([$key]);
    $val = $stmt->fetchColumn();

    sendResponse([
        'status' => 'success',
        'key_name' => $key,
        'key_value' => $val !== false ? $val : '',
    ]);
} elseif ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        $input = $_POST;
    }

    $key = $input['key_name'] ?? 'gemini_api_key';
    $val = trim($input['key_value'] ?? '');

    $stmt = $pdo->prepare("INSERT INTO app_settings (key_name, key_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE key_value = VALUES(key_value)");
    $stmt->execute([$key, $val]);

    sendResponse([
        'status' => 'success',
        'message' => 'Pengaturan berhasil disimpan di phpMyAdmin (app_settings)',
        'key_name' => $key,
    ]);
}
