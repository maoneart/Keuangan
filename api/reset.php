<?php
// /sdcard/www/Keuangan/api/reset.php
require_once __DIR__ . '/config.php';

$userId = getActiveUserId($pdo);

try {
    // 1. Hapus riwayat pembayaran hutang & hutang
    $stmtPay = $pdo->prepare("DELETE FROM pembayaran_hutang WHERE id_hutang IN (SELECT id FROM hutang WHERE id_user = ?)");
    $stmtPay->execute([$userId]);

    $stmtDebt = $pdo->prepare("DELETE FROM hutang WHERE id_user = ?");
    $stmtDebt->execute([$userId]);

    // 2. Hapus riwayat setoran tabungan & tabungan
    $stmtSavSet = $pdo->prepare("DELETE FROM setoran_tabungan WHERE id_tabungan IN (SELECT id FROM tabungan WHERE id_user = ?)");
    $stmtSavSet->execute([$userId]);

    $stmtSav = $pdo->prepare("DELETE FROM tabungan WHERE id_user = ?");
    $stmtSav->execute([$userId]);

    // 3. Hapus seluruh catatan transaksi
    $stmtTx = $pdo->prepare("DELETE FROM transaksi WHERE id_user = ?");
    $stmtTx->execute([$userId]);

    sendResponse([
        'status' => 'success',
        'message' => 'Seluruh data transaksi, hutang, dan tabungan di database phpMyAdmin (MySQL) berhasil di-reset ke 0.',
        'user_id' => $userId,
    ]);
} catch (Exception $e) {
    sendResponse([
        'status' => 'error',
        'message' => 'Gagal mereset database phpMyAdmin: ' . $e->getMessage()
    ], 500);
}
