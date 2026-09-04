<?php
// /sdcard/www/Keuangan/api/transaksi.php
require_once __DIR__ . '/config.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $userId = getActiveUserId($pdo, $_GET['userId'] ?? null);
        $stmt = $pdo->prepare("SELECT t.id, t.tanggal as date, t.tipe as type, t.id_kategori as categoryId, t.jumlah as amount, t.keterangan as note, k.nama_kategori as categoryName FROM transaksi t LEFT JOIN kategori k ON t.id_kategori = k.id WHERE t.id_user = ? ORDER BY t.tanggal DESC, t.id DESC");
        $stmt->execute([$userId]);
        $list = $stmt->fetchAll();
        sendResponse(['status' => 'success', 'data' => $list]);
    } elseif ($method === 'POST') {
        $rawBody = file_get_contents('php://input');
        $input = json_decode($rawBody, true);
        if (!$input) {
            $input = $_POST;
        }

        $tgl = date('Y-m-d', strtotime($input['date'] ?? 'now'));
        $tipe = ($input['type'] === 'pemasukan') ? 'pemasukan' : 'pengeluaran';
        $catId = (int)($input['categoryId'] ?? 1);
        $amt = (float)($input['amount'] ?? 0);
        $note = trim($input['note'] ?? '');
        $userId = getActiveUserId($pdo, $input['userId'] ?? null);

        $stmt = $pdo->prepare("INSERT INTO transaksi (id_user, tanggal, tipe, id_kategori, jumlah, keterangan) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$userId, $tgl, $tipe, $catId, $amt, $note]);
        $newId = $pdo->lastInsertId();

        sendResponse([
            'status' => 'success',
            'message' => 'Transaksi tersimpan permanen di phpMyAdmin (db_keuangan)',
            'id' => (int)$newId
        ], 201);
    } elseif ($method === 'DELETE') {
        $id = (int)($_GET['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM transaksi WHERE id = ?");
            $stmt->execute([$id]);
        }
        sendResponse(['status' => 'success', 'message' => 'Transaksi berhasil dihapus']);
    }
} catch (Throwable $e) {
    sendResponse([
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    ], 500);
}
