<?php
// /sdcard/www/Keuangan/api/index.php
require_once __DIR__ . '/config.php';

try {
    $txCount = $pdo->query("SELECT count(*) FROM transaksi")->fetchColumn();
    $debtCount = $pdo->query("SELECT count(*) FROM hutang")->fetchColumn();
    $savCount = $pdo->query("SELECT count(*) FROM tabungan")->fetchColumn();
    $catCount = $pdo->query("SELECT count(*) FROM kategori")->fetchColumn();

    sendResponse([
        'status' => 'online',
        'service' => 'MaoneArt Cloud Keuangan API',
        'version' => '1.0.0',
        'database' => [
            'name' => $dbname,
            'connected' => true,
            'counts' => [
                'transaksi' => (int)$txCount,
                'hutang' => (int)$debtCount,
                'tabungan' => (int)$savCount,
                'kategori' => (int)$catCount,
            ]
        ],
        'endpoints' => [
            'status' => 'GET /status.php',
            'transaksi' => [
                'list' => 'GET /transaksi.php',
                'create' => 'POST /transaksi.php',
                'delete' => 'DELETE /transaksi.php?id={id}'
            ],
            'hutang' => [
                'list' => 'GET /hutang.php',
                'create' => 'POST /hutang.php',
                'pay' => 'POST /hutang.php (action=pay)'
            ],
            'tabungan' => [
                'list' => 'GET /tabungan.php',
                'create' => 'POST /tabungan.php',
                'deposit' => 'POST /tabungan.php (action=deposit)'
            ],
            'kategori' => 'GET/POST /kategori.php',
            'sync' => 'POST /sync.php',
            'settings' => 'GET/POST /settings.php'
        ],
        'server_time' => date('Y-m-d H:i:s'),
    ]);
} catch (Exception $e) {
    sendResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
}
