<?php
// /sdcard/www/Keuangan/api/tabungan.php
require_once __DIR__ . '/config.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $userId = getActiveUserId($pdo, $_REQUEST['userId'] ?? null);

    if ($method === 'GET') {
        $stmtSav = $pdo->prepare("SELECT id, nama_tabungan as name, target_jumlah as targetAmount, saldo_terkumpul as currentAmount, tenggat_waktu as targetDate, status, keterangan as note FROM tabungan WHERE id_user = ? ORDER BY id DESC");
        $stmtSav->execute([$userId]);
        $rawSavList = $stmtSav->fetchAll();

        $savList = [];
        $stmtDepositLog = $pdo->prepare("SELECT id, id_tabungan as savingsId, tanggal_setor as depositDate, jumlah_setor as amount, keterangan as note FROM setoran_tabungan WHERE id_tabungan = ? ORDER BY tanggal_setor DESC, id DESC");

        foreach ($rawSavList as $s) {
            $sId = (int)$s['id'];
            $stmtDepositLog->execute([$sId]);
            $s['deposits'] = $stmtDepositLog->fetchAll();
            $savList[] = $s;
        }

        sendResponse(['status' => 'success', 'data' => $savList]);
    } elseif ($method === 'POST') {
        $rawBody = file_get_contents('php://input');
        $input = json_decode($rawBody, true) ?? $_POST;

        $action = $input['action'] ?? '';

        if ($action === 'deposit') {
            // Setor Uang ke Tabungan
            $savId = (int)($input['savingsId'] ?? $input['id_tabungan'] ?? 0);
            $amount = (float)($input['amount'] ?? $input['jumlah_setor'] ?? 0);
            $depositDate = !empty($input['depositDate']) ? date('Y-m-d', strtotime($input['depositDate'])) : date('Y-m-d');
            $note = trim($input['note'] ?? $input['keterangan'] ?? '');

            if ($savId <= 0 || $amount <= 0) {
                sendResponse(['status' => 'error', 'message' => 'ID Tabungan dan jumlah setor valid wajib diisi'], 400);
            }

            // Catat setoran
            $stmtDep = $pdo->prepare("INSERT INTO setoran_tabungan (id_tabungan, tanggal_setor, jumlah_setor, keterangan) VALUES (?, ?, ?, ?)");
            $stmtDep->execute([$savId, $depositDate, $amount, $note]);

            // Update total saldo terkumpul
            $stmtSum = $pdo->prepare("SELECT COALESCE(SUM(jumlah_setor), 0) FROM setoran_tabungan WHERE id_tabungan = ?");
            $stmtSum->execute([$savId]);
            $totalTerkumpul = (float)$stmtSum->fetchColumn();

            $stmtTarget = $pdo->prepare("SELECT target_jumlah FROM tabungan WHERE id = ?");
            $stmtTarget->execute([$savId]);
            $target = (float)$stmtTarget->fetchColumn();

            $stt = ($totalTerkumpul >= $target && $target > 0) ? 'tercapai' : 'berlangsung';

            $pdo->prepare("UPDATE tabungan SET saldo_terkumpul = ?, status = ? WHERE id = ?")->execute([$totalTerkumpul, $stt, $savId]);

            sendResponse([
                'status' => 'success',
                'message' => 'Setoran berhasil dicatat',
                'saldo_terkumpul' => $totalTerkumpul,
                'status_tabungan' => $stt
            ]);
        } else {
            // Tambah Tabungan / Impian Baru
            $nama = trim($input['name'] ?? $input['nama_tabungan'] ?? '');
            $target = (float)($input['targetAmount'] ?? $input['target_jumlah'] ?? 0);
            $targetDate = !empty($input['targetDate']) ? date('Y-m-d', strtotime($input['targetDate'])) : (!empty($input['tenggat_waktu']) ? date('Y-m-d', strtotime($input['tenggat_waktu'])) : null);
            $note = trim($input['note'] ?? $input['keterangan'] ?? '');

            if (empty($nama) || $target <= 0) {
                sendResponse(['status' => 'error', 'message' => 'Nama tabungan dan target jumlah wajib diisi'], 400);
            }

            $stmtNew = $pdo->prepare("INSERT INTO tabungan (id_user, nama_tabungan, target_jumlah, saldo_terkumpul, tenggat_waktu, status, keterangan) VALUES (?, ?, ?, 0.00, ?, 'berlangsung', ?)");
            $stmtNew->execute([$userId, $nama, $target, $targetDate, $note]);

            sendResponse([
                'status' => 'success',
                'message' => 'Target tabungan berhasil dibuat',
                'id' => (int)$pdo->lastInsertId()
            ], 201);
        }
    } elseif ($method === 'DELETE') {
        $id = (int)($_GET['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM tabungan WHERE id = ? AND id_user = ?");
            $stmt->execute([$id, $userId]);
        }
        sendResponse(['status' => 'success', 'message' => 'Target tabungan berhasil dihapus']);
    }
} catch (Throwable $e) {
    sendResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
}
