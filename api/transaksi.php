<?php
// /sdcard/www/Keuangan/api/transaksi.php
require_once __DIR__ . '/config.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $pdo->query("SELECT t.id, t.tanggal as date, t.tipe as type, t.id_kategori as categoryId, t.jumlah as amount, t.keterangan as note, k.nama_kategori as categoryName FROM transaksi t LEFT JOIN kategori k ON t.id_kategori = k.id ORDER BY t.tanggal DESC, t.id DESC");
    $list = $stmt->fetchAll();
    sendResponse(['status' => 'success', 'data' => $list]);
} elseif ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        $input = $_POST;
    }

    $tgl = date('Y-m-d', strtotime($input['date'] ?? 'now'));
    $tipe = ($input['type'] === 'pemasukan') ? 'pemasukan' : 'pengeluaran';
    $catId = (int)($input['categoryId'] ?? 1);
    $amt = (float)($input['amount'] ?? 0);
    $note = $input['note'] ?? '';

    $stmt = $pdo->prepare("INSERT INTO transaksi (id_user, tanggal, tipe, id_kategori, jumlah, keterangan) VALUES (1, ?, ?, ?, ?, ?)");
    $stmt->execute([$tgl, $tipe, $catId, $amt, $note]);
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
