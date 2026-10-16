<?php
// /sdcard/www/Keuangan/api/kategori.php
require_once __DIR__ . '/config.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $userId = getActiveUserId($pdo, $_REQUEST['userId'] ?? null);

    if ($method === 'GET') {
        $stmt = $pdo->prepare("SELECT id, nama_kategori as name, tipe as type, ikon as icon, warna as color FROM kategori WHERE id_user IS NULL OR id_user = ? ORDER BY id ASC");
        $stmt->execute([$userId]);
        $list = $stmt->fetchAll();
        sendResponse(['status' => 'success', 'data' => $list]);
    } elseif ($method === 'POST') {
        $rawBody = file_get_contents('php://input');
        $input = json_decode($rawBody, true);
        if (!$input) {
            $input = $_POST;
        }

        $nama = trim($input['name'] ?? $input['nama_kategori'] ?? '');
        $tipe = ($input['type'] ?? $input['tipe'] ?? 'pengeluaran') === 'pemasukan' ? 'pemasukan' : 'pengeluaran';
        $icon = trim($input['icon'] ?? $input['ikon'] ?? 'bi-bookmark');
        $warna = trim($input['color'] ?? $input['warna'] ?? '#10B981');

        if (empty($nama)) {
            sendResponse(['status' => 'error', 'message' => 'Nama kategori tidak boleh kosong'], 400);
        }

        // Cek duplikat
        $stmtCheck = $pdo->prepare("SELECT id FROM kategori WHERE (id_user = ? OR id_user IS NULL) AND TRIM(LOWER(nama_kategori)) = TRIM(LOWER(?)) AND tipe = ? LIMIT 1");
        $stmtCheck->execute([$userId, $nama, $tipe]);
        $existingId = $stmtCheck->fetchColumn();

        if ($existingId) {
            sendResponse([
                'status' => 'success',
                'message' => 'Kategori sudah tersedia',
                'id' => (int)$existingId
            ]);
        }

        $stmtInsert = $pdo->prepare("INSERT INTO kategori (id_user, nama_kategori, tipe, ikon, warna) VALUES (?, ?, ?, ?, ?)");
        $stmtInsert->execute([$userId, $nama, $tipe, $icon, $warna]);
        $newId = (int)$pdo->lastInsertId();

        sendResponse([
            'status' => 'success',
            'message' => 'Kategori baru berhasil disimpan di phpMyAdmin (db_keuangan)',
            'id' => $newId
        ], 201);
    } elseif ($method === 'PUT') {
        $rawBody = file_get_contents('php://input');
        $input = json_decode($rawBody, true) ?? [];

        $id = (int)($input['id'] ?? 0);
        $nama = trim($input['name'] ?? $input['nama_kategori'] ?? '');
        $tipe = ($input['type'] ?? $input['tipe'] ?? 'pengeluaran') === 'pemasukan' ? 'pemasukan' : 'pengeluaran';
        $icon = trim($input['icon'] ?? $input['ikon'] ?? 'bi-bookmark');
        $warna = trim($input['color'] ?? $input['warna'] ?? '#10B981');

        if ($id <= 0 || empty($nama)) {
            sendResponse(['status' => 'error', 'message' => 'ID dan nama kategori wajib diisi'], 400);
        }

        $stmtUpdate = $pdo->prepare("UPDATE kategori SET nama_kategori = ?, tipe = ?, ikon = ?, warna = ? WHERE id = ? AND (id_user = ? OR id_user IS NULL)");
        $stmtUpdate->execute([$nama, $tipe, $icon, $warna, $id, $userId]);

        sendResponse(['status' => 'success', 'message' => 'Kategori berhasil diperbarui']);
    } elseif ($method === 'DELETE') {
        $id = (int)($_GET['id'] ?? 0);
        $name = trim($_GET['name'] ?? '');
        $type = trim($_GET['type'] ?? '');

        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM kategori WHERE id = ?");
            $stmt->execute([$id]);
        } elseif (!empty($name)) {
            $stmt = $pdo->prepare("DELETE FROM kategori WHERE TRIM(LOWER(nama_kategori)) = TRIM(LOWER(?)) AND (tipe = ? OR ? = '')");
            $stmt->execute([$name, $type, $type]);
        }

        sendResponse(['status' => 'success', 'message' => 'Kategori berhasil dihapus dari phpMyAdmin']);
    }
} catch (Throwable $e) {
    sendResponse([
        'status' => 'error',
        'message' => 'Database error kategori: ' . $e->getMessage()
    ], 500);
}
