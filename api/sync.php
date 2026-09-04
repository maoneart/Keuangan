<?php
// /sdcard/www/Keuangan/api/sync.php
require_once __DIR__ . '/config.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'POST') {
        $rawBody = file_get_contents('php://input');
        $input = json_decode($rawBody, true) ?? [];

        $userId = getActiveUserId($pdo, $input['userId'] ?? null);

        $syncedTx = 0;
        $syncedDebts = 0;
        $syncedSavings = 0;

        // 1. Simpan/Sinkronkan Transaksi
        if (!empty($input['transactions']) && is_array($input['transactions'])) {
            $stmtCheck = $pdo->prepare("SELECT id FROM transaksi WHERE id_user = ? AND tanggal = ? AND jumlah = ? AND keterangan = ? LIMIT 1");
            $stmtInsert = $pdo->prepare("INSERT INTO transaksi (id_user, tanggal, tipe, id_kategori, jumlah, keterangan) VALUES (?, ?, ?, ?, ?, ?)");

            foreach ($input['transactions'] as $tx) {
                $tgl = date('Y-m-d', strtotime($tx['date'] ?? 'now'));
                $tipe = ($tx['type'] === 'pemasukan') ? 'pemasukan' : 'pengeluaran';
                $catId = (int)($tx['categoryId'] ?? 1);
                $amt = (float)($tx['amount'] ?? 0);
                $note = trim($tx['note'] ?? '');

                if ($amt <= 0) continue;

                $stmtCheck->execute([$userId, $tgl, $amt, $note]);
                if (!$stmtCheck->fetch()) {
                    $stmtInsert->execute([$userId, $tgl, $tipe, $catId, $amt, $note]);
                    $syncedTx++;
                }
            }
        }

        // 2. Simpan/Sinkronkan Hutang Piutang
        if (!empty($input['debts']) && is_array($input['debts'])) {
            $stmtCheckDebt = $pdo->prepare("SELECT id FROM hutang WHERE id_user = ? AND nama_penghutang = ? AND total_hutang = ? LIMIT 1");
            $stmtInsertDebt = $pdo->prepare("INSERT INTO hutang (id_user, nama_penghutang, tipe, kategori_hutang, total_hutang, sisa_hutang, status, tanggal_pinjam, tenggat_waktu, tenor_bulan, jatuh_tempo_hari, cicilan_per_bulan, keterangan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

            foreach ($input['debts'] as $d) {
                $nama = trim($d['debtorName'] ?? 'Rekan');
                $tipe = ($d['type'] === 'piutang') ? 'piutang' : 'hutang';
                $kat = $d['categoryDebt'] ?? 'Perorangan / Teman';
                $total = (float)($d['totalAmount'] ?? 0);
                $sisa = (float)($d['remainingAmount'] ?? $total);
                $status = ($d['status'] === 'lunas') ? 'lunas' : 'belum_lunas';
                $tgl = date('Y-m-d', strtotime($d['borrowDate'] ?? 'now'));
                $dueDate = !empty($d['dueDate']) ? date('Y-m-d', strtotime($d['dueDate'])) : null;
                $tenor = (int)($d['tenorMonths'] ?? 0);
                $dueDay = (int)($d['dueDay'] ?? 0);
                $installment = (float)($d['monthlyInstallment'] ?? 0.0);
                $note = trim($d['note'] ?? '');

                if ($total <= 0) continue;

                $stmtCheckDebt->execute([$userId, $nama, $total]);
                if (!$stmtCheckDebt->fetch()) {
                    $stmtInsertDebt->execute([$userId, $nama, $tipe, $kat, $total, $sisa, $status, $tgl, $dueDate, $tenor, $dueDay, $installment, $note]);
                    $syncedDebts++;
                }
            }
        }

        // 3. Simpan/Sinkronkan Tabungan
        if (!empty($input['savings']) && is_array($input['savings'])) {
            $stmtCheckSav = $pdo->prepare("SELECT id FROM tabungan WHERE id_user = ? AND nama_tabungan = ? LIMIT 1");
            $stmtInsertSav = $pdo->prepare("INSERT INTO tabungan (id_user, nama_tabungan, target_jumlah, saldo_terkumpul, status, keterangan) VALUES (?, ?, ?, ?, ?, ?)");

            foreach ($input['savings'] as $s) {
                $nama = trim($s['name'] ?? 'Target Tabungan');
                $target = (float)($s['targetAmount'] ?? 0);
                $terkumpul = (float)($s['collectedAmount'] ?? 0);
                $status = ($s['status'] === 'tercapai') ? 'tercapai' : 'berlangsung';
                $note = trim($s['note'] ?? '');

                if ($target <= 0) continue;

                $stmtCheckSav->execute([$userId, $nama]);
                if (!$stmtCheckSav->fetch()) {
                    $stmtInsertSav->execute([$userId, $nama, $target, $terkumpul, $status, $note]);
                    $syncedSavings++;
                }
            }
        }

        // 4. Simpan Gemini API Key jika dikirim
        if (!empty($input['gemini_api_key'])) {
            $stmtKey = $pdo->prepare("INSERT INTO app_settings (key_name, key_value) VALUES ('gemini_api_key', ?) ON DUPLICATE KEY UPDATE key_value = VALUES(key_value)");
            $stmtKey->execute([trim($input['gemini_api_key'])]);
        }
    }

    // Ambil Gemini API Key dari app_settings
    $geminiKey = $pdo->query("SELECT key_value FROM app_settings WHERE key_name = 'gemini_api_key' LIMIT 1")->fetchColumn();
    if ($geminiKey === false) {
        $geminiKey = '';
    }

    $activeUserId = getActiveUserId($pdo);

    // Selalu kembalikan SEMUA data terbaru milik user aktif dari phpMyAdmin (MySQL)
    $stmtTx = $pdo->prepare("SELECT t.id, t.tanggal as date, t.tipe as type, t.id_kategori as categoryId, t.jumlah as amount, t.keterangan as note, k.nama_kategori as categoryName FROM transaksi t LEFT JOIN kategori k ON t.id_kategori = k.id WHERE t.id_user = ? ORDER BY t.tanggal DESC, t.id DESC");
    $stmtTx->execute([$activeUserId]);
    $txList = $stmtTx->fetchAll();

    $stmtDebt = $pdo->prepare("SELECT id, nama_penghutang as debtorName, tipe as type, kategori_hutang as categoryDebt, total_hutang as totalAmount, sisa_hutang as remainingAmount, status, tanggal_pinjam as borrowDate, tenggat_waktu as dueDate, tenor_bulan as tenorMonths, jatuh_tempo_hari as dueDay, cicilan_per_bulan as monthlyInstallment, keterangan as note FROM hutang WHERE id_user = ? ORDER BY id DESC");
    $stmtDebt->execute([$activeUserId]);
    $debtList = $stmtDebt->fetchAll();

    $stmtSav = $pdo->prepare("SELECT id, nama_tabungan as name, target_jumlah as targetAmount, saldo_terkumpul as collectedAmount, status, keterangan as note FROM tabungan WHERE id_user = ? ORDER BY id DESC");
    $stmtSav->execute([$activeUserId]);
    $savList = $stmtSav->fetchAll();

    $stmtCat = $pdo->prepare("SELECT id, nama_kategori as name, tipe as type, ikon as icon, warna as color FROM kategori WHERE id_user IS NULL OR id_user = ? ORDER BY id ASC");
    $stmtCat->execute([$activeUserId]);
    $catList = $stmtCat->fetchAll();

    sendResponse([
        'status' => 'success',
        'message' => 'Sinkronisasi berhasil dengan database phpMyAdmin (db_keuangan)',
        'pushed_new' => [
            'transactions' => $syncedTx ?? 0,
            'debts' => $syncedDebts ?? 0,
            'savings' => $syncedSavings ?? 0,
        ],
        'data' => [
            'transactions' => $txList,
            'debts' => $debtList,
            'savings' => $savList,
            'categories' => $catList,
            'gemini_api_key' => $geminiKey,
        ],
        'server_time' => date('Y-m-d H:i:s'),
    ]);
} catch (Throwable $e) {
    sendResponse([
        'status' => 'error',
        'message' => 'Error sync database: ' . $e->getMessage()
    ], 500);
}
