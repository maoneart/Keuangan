<?php
// /sdcard/www/Keuangan/api/hutang.php
require_once __DIR__ . '/config.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $userId = getActiveUserId($pdo, $_REQUEST['userId'] ?? null);

    if ($method === 'GET') {
        $stmtDebt = $pdo->prepare("SELECT id, nama_penghutang as debtorName, tipe as type, kategori_hutang as categoryDebt, total_hutang as totalAmount, sisa_hutang as remainingAmount, status, tanggal_pinjam as borrowDate, tenggat_waktu as dueDate, tenor_bulan as tenorMonths, jatuh_tempo_hari as dueDay, cicilan_per_bulan as monthlyInstallment, keterangan as note FROM hutang WHERE id_user = ? ORDER BY id DESC");
        $stmtDebt->execute([$userId]);
        $rawDebtList = $stmtDebt->fetchAll();

        $debtList = [];
        $stmtPayLog = $pdo->prepare("SELECT id, id_hutang as debtId, tanggal_bayar as paymentDate, jumlah_bayar as amount, keterangan as note FROM pembayaran_hutang WHERE id_hutang = ? ORDER BY tanggal_bayar DESC, id DESC");

        foreach ($rawDebtList as $d) {
            $dId = (int)$d['id'];
            $stmtPayLog->execute([$dId]);
            $d['payments'] = $stmtPayLog->fetchAll();
            $debtList[] = $d;
        }

        sendResponse(['status' => 'success', 'data' => $debtList]);
    } elseif ($method === 'POST') {
        $rawBody = file_get_contents('php://input');
        $input = json_decode($rawBody, true) ?? $_POST;

        $action = $input['action'] ?? '';

        if ($action === 'pay') {
            // Bayar Cicilan / Pelunasan Hutang
            $debtId = (int)($input['debtId'] ?? $input['id_hutang'] ?? 0);
            $amount = (float)($input['amount'] ?? $input['jumlah_bayar'] ?? 0);
            $payDate = !empty($input['paymentDate']) ? date('Y-m-d', strtotime($input['paymentDate'])) : date('Y-m-d');
            $note = trim($input['note'] ?? $input['keterangan'] ?? '');

            if ($debtId <= 0 || $amount <= 0) {
                sendResponse(['status' => 'error', 'message' => 'ID Hutang dan jumlah bayar valid wajib diisi'], 400);
            }

            // 1. Catat ke pembayaran_hutang
            $stmtPay = $pdo->prepare("INSERT INTO pembayaran_hutang (id_hutang, tanggal_bayar, jumlah_bayar, keterangan) VALUES (?, ?, ?, ?)");
            $stmtPay->execute([$debtId, $payDate, $amount, $note]);

            // 2. Ambil data hutang & update sisa_hutang
            $stmtDebt = $pdo->prepare("SELECT id, id_user, nama_penghutang, tipe, total_hutang FROM hutang WHERE id = ?");
            $stmtDebt->execute([$debtId]);
            $debtRow = $stmtDebt->fetch();

            if ($debtRow) {
                $tot = (float)$debtRow['total_hutang'];
                $stmtPaid = $pdo->prepare("SELECT COALESCE(SUM(jumlah_bayar), 0) FROM pembayaran_hutang WHERE id_hutang = ?");
                $stmtPaid->execute([$debtId]);
                $paid = (float)$stmtPaid->fetchColumn();
                $sisa = max(0, $tot - $paid);
                $stt = ($sisa <= 0) ? 'lunas' : 'belum_lunas';

                $pdo->prepare("UPDATE hutang SET sisa_hutang = ?, status = ? WHERE id = ?")->execute([$sisa, $stt, $debtId]);

                // 3. Catat ke tabel transaksi jika belum dicatat
                $debtorName = $debtRow['nama_penghutang'];
                $tipeTx = ($debtRow['tipe'] === 'hutang') ? 'pengeluaran' : 'pemasukan';
                $ketTx = "Pelunasan/Cicilan Hutang ke $debtorName" . ($note ? " ($note)" : "");

                $stmtCheckTx = $pdo->prepare("SELECT id FROM transaksi WHERE id_user = ? AND tanggal = ? AND ABS(jumlah - ?) < 0.01 AND TRIM(LOWER(COALESCE(keterangan, ''))) = TRIM(LOWER(?)) LIMIT 1");
                $stmtCheckTx->execute([$userId, $payDate, $amount, $ketTx]);
                if (!$stmtCheckTx->fetch()) {
                    $catId = ($tipeTx === 'pengeluaran') ? 8 : 4;
                    $stmtTx = $pdo->prepare("INSERT INTO transaksi (id_user, tanggal, tipe, id_kategori, jumlah, keterangan) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmtTx->execute([$userId, $payDate, $tipeTx, $catId, $amount, $ketTx]);
                }
            }

            sendResponse([
                'status' => 'success',
                'message' => 'Pembayaran hutang berhasil dicatat di phpMyAdmin (db_keuangan)',
                'remainingAmount' => $sisa ?? 0
            ]);
        } else {
            // Tambah Hutang Baru
            $nama = trim($input['debtorName'] ?? $input['nama_penghutang'] ?? 'Pihak Lain');
            $tipe = ($input['type'] ?? $input['tipe'] ?? 'hutang') === 'piutang' ? 'piutang' : 'hutang';
            $kat = $input['categoryDebt'] ?? $input['kategori_hutang'] ?? 'Perorangan / Teman';
            $total = (float)($input['totalAmount'] ?? $input['total_hutang'] ?? 0);
            $sisa = (float)($input['remainingAmount'] ?? $input['sisa_hutang'] ?? $total);
            $status = ($input['status'] ?? '') === 'lunas' ? 'lunas' : 'belum_lunas';
            $tgl = !empty($input['borrowDate']) ? date('Y-m-d', strtotime($input['borrowDate'])) : date('Y-m-d');
            $dueDate = !empty($input['dueDate']) ? date('Y-m-d', strtotime($input['dueDate'])) : null;
            $tenor = (int)($input['tenorMonths'] ?? 0);
            $dueDay = (int)($input['dueDay'] ?? 0);
            $installment = (float)($input['monthlyInstallment'] ?? 0.0);
            $note = trim($input['note'] ?? $input['keterangan'] ?? '');

            if ($total <= 0) {
                sendResponse(['status' => 'error', 'message' => 'Jumlah hutang wajib lebih dari 0'], 400);
            }

            $stmtInsert = $pdo->prepare("INSERT INTO hutang (id_user, nama_penghutang, tipe, kategori_hutang, total_hutang, sisa_hutang, status, tanggal_pinjam, tenggat_waktu, tenor_bulan, jatuh_tempo_hari, cicilan_per_bulan, keterangan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmtInsert->execute([$userId, $nama, $tipe, $kat, $total, $sisa, $status, $tgl, $dueDate, $tenor, $dueDay, $installment, $note]);
            $newId = (int)$pdo->lastInsertId();

            sendResponse([
                'status' => 'success',
                'message' => 'Data hutang baru berhasil disimpan di phpMyAdmin (db_keuangan)',
                'id' => $newId
            ], 201);
        }
    } elseif ($method === 'DELETE') {
        $id = (int)($_GET['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM hutang WHERE id = ?");
            $stmt->execute([$id]);
        }
        sendResponse(['status' => 'success', 'message' => 'Data hutang berhasil dihapus']);
    }
} catch (Throwable $e) {
    sendResponse([
        'status' => 'error',
        'message' => 'Database error hutang: ' . $e->getMessage()
    ], 500);
}
