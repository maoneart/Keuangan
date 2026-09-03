<?php
// /sdcard/www/Keuangan/api/status.php
require_once __DIR__ . '/config.php';

try {
    $txCount = $pdo->query("SELECT count(*) FROM transaksi")->fetchColumn();
    $catCount = $pdo->query("SELECT count(*) FROM kategori")->fetchColumn();
    $debtCount = $pdo->query("SELECT count(*) FROM hutang")->fetchColumn();
    $savCount = $pdo->query("SELECT count(*) FROM tabungan")->fetchColumn();

    sendResponse([
        'status' => 'connected',
        'message' => 'Server & Database phpMyAdmin Aktif Terhubung',
        'database' => 'db_keuangan',
        'counts' => [
            'transaksi' => (int)$txCount,
            'kategori' => (int)$catCount,
            'hutang' => (int)$debtCount,
            'tabungan' => (int)$savCount,
        ],
        'server_time' => date('Y-m-d H:i:s'),
    ]);
} catch (Exception $e) {
    sendResponse([
        'status' => 'error',
        'message' => $e->getMessage()
    ], 500);
}
