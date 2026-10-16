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
            $stmtCheck = $pdo->prepare("SELECT id FROM transaksi WHERE id_user = ? AND tanggal = ? AND ABS(jumlah - ?) < 0.01 AND TRIM(LOWER(COALESCE(keterangan, ''))) = TRIM(LOWER(?)) LIMIT 1");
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
            $stmtCheckDebt = $pdo->prepare("SELECT id FROM hutang WHERE id_user = ? AND TRIM(LOWER(nama_penghutang)) = TRIM(LOWER(?)) AND ABS(total_hutang - ?) < 0.01 LIMIT 1");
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
                $existingDebtId = $stmtCheckDebt->fetchColumn();
                if (!$existingDebtId) {
                    $stmtInsertDebt->execute([$userId, $nama, $tipe, $kat, $total, $sisa, $status, $tgl, $dueDate, $tenor, $dueDay, $installment, $note]);
                    $syncedDebts++;
                }
            }
        }

        // 2b. Sinkronkan Riwayat Pembayaran Hutang
        if (!empty($input['debt_payments']) && is_array($input['debt_payments'])) {
            $stmtCheckPay = $pdo->prepare("SELECT id FROM pembayaran_hutang WHERE id_hutang = ? AND tanggal_bayar = ? AND ABS(jumlah_bayar - ?) < 0.01 LIMIT 1");
            $stmtInsertPay = $pdo->prepare("INSERT INTO pembayaran_hutang (id_hutang, tanggal_bayar, jumlah_bayar, keterangan) VALUES (?, ?, ?, ?)");

            foreach ($input['debt_payments'] as $dp) {
                $hId = (int)($dp['debtId'] ?? $dp['id_hutang'] ?? 0);
                $tglBayar = date('Y-m-d', strtotime($dp['paymentDate'] ?? $dp['tanggal_bayar'] ?? 'now'));
                $jml = (float)($dp['amount'] ?? $dp['jumlah_bayar'] ?? 0);
                $ket = trim($dp['note'] ?? $dp['keterangan'] ?? '');

                if ($hId > 0 && $jml > 0) {
                    $stmtCheckPay->execute([$hId, $tglBayar, $jml]);
                    if (!$stmtCheckPay->fetch()) {
                        $stmtInsertPay->execute([$hId, $tglBayar, $jml, $ket]);
                    }
                }
            }
        }

        // 3. Simpan/Sinkronkan Tabungan
        if (!empty($input['savings']) && is_array($input['savings'])) {
            $stmtCheckSav = $pdo->prepare("SELECT id FROM tabungan WHERE id_user = ? AND TRIM(LOWER(nama_tabungan)) = TRIM(LOWER(?)) LIMIT 1");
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

        // 4. Simpan/Sinkronkan Kategori
        $syncedCats = 0;
        if (!empty($input['categories']) && is_array($input['categories'])) {
            $stmtCheckCat = $pdo->prepare("SELECT id FROM kategori WHERE (id_user = ? OR id_user IS NULL) AND TRIM(LOWER(nama_kategori)) = TRIM(LOWER(?)) AND tipe = ? LIMIT 1");
            $stmtInsertCat = $pdo->prepare("INSERT INTO kategori (id_user, nama_kategori, tipe, ikon, warna) VALUES (?, ?, ?, ?, ?)");

            foreach ($input['categories'] as $c) {
                $namaCat = trim($c['name'] ?? $c['nama_kategori'] ?? '');
                $tipeCat = ($c['type'] ?? $c['tipe'] ?? 'pengeluaran') === 'pemasukan' ? 'pemasukan' : 'pengeluaran';
                $iconCat = $c['icon'] ?? $c['ikon'] ?? 'bi-bookmark';
                $colorCat = $c['color'] ?? $c['warna'] ?? '#10B981';

                if (empty($namaCat)) continue;

                $stmtCheckCat->execute([$userId, $namaCat, $tipeCat]);
                if (!$stmtCheckCat->fetch()) {
                    $stmtInsertCat->execute([$userId, $namaCat, $tipeCat, $iconCat, $colorCat]);
                    $syncedCats++;
                }
            }
        }

        // Bersihkan data duplikat di MySQL jika sempat terjadi
        $pdo->exec("DELETE t1 FROM transaksi t1 INNER JOIN transaksi t2 WHERE t1.id > t2.id AND t1.id_user = t2.id_user AND t1.tanggal = t2.tanggal AND ABS(t1.jumlah - t2.jumlah) < 0.01 AND TRIM(LOWER(COALESCE(t1.keterangan, ''))) = TRIM(LOWER(COALESCE(t2.keterangan, '')))");

        // 5. Simpan Gemini API Key jika dikirim
        if (!empty($input['gemini_api_key'])) {
            $stmtKey = $pdo->prepare("INSERT INTO app_settings (key_name, key_value) VALUES ('gemini_api_key', ?) ON DUPLICATE KEY UPDATE key_value = VALUES(key_value)");
            $stmtKey->execute([trim($input['gemini_api_key'])]);
        }
    }

    $activeUserId = getActiveUserId($pdo);

    // Rekalkulasi sisa hutang di MySQL berdasarkan pembayaran_hutang secara akurat
    $debtsRows = $pdo->query("SELECT id, total_hutang FROM hutang WHERE id_user = $activeUserId")->fetchAll();
    foreach ($debtsRows as $dr) {
        $dId = (int)$dr['id'];
        $tot = (float)$dr['total_hutang'];
        $stmtPaid = $pdo->prepare("SELECT COALESCE(SUM(jumlah_bayar), 0) FROM pembayaran_hutang WHERE id_hutang = ?");
        $stmtPaid->execute([$dId]);
        $paid = (float)$stmtPaid->fetchColumn();
        $sisa = max(0, $tot - $paid);
        $stt = ($sisa <= 0) ? 'lunas' : 'belum_lunas';
        $pdo->prepare("UPDATE hutang SET sisa_hutang = ?, status = ? WHERE id = ?")->execute([$sisa, $stt, $dId]);
    }

    // Ambil Gemini API Key dari app_settings
    $geminiKey = $pdo->query("SELECT key_value FROM app_settings WHERE key_name = 'gemini_api_key' LIMIT 1")->fetchColumn();
    if ($geminiKey === false) {
        $geminiKey = '';
    }

    // Ambil semua transaksi
    $stmtTx = $pdo->prepare("SELECT t.id, t.tanggal as date, t.tipe as type, t.id_kategori as categoryId, t.jumlah as amount, t.keterangan as note, k.nama_kategori as categoryName FROM transaksi t LEFT JOIN kategori k ON t.id_kategori = k.id WHERE t.id_user = ? ORDER BY t.tanggal DESC, t.id DESC");
    $stmtTx->execute([$activeUserId]);
    $txList = $stmtTx->fetchAll();

    // Ambil semua hutang beserta riwayat pembayarannya (payments)
    $stmtDebt = $pdo->prepare("SELECT id, nama_penghutang as debtorName, tipe as type, kategori_hutang as categoryDebt, total_hutang as totalAmount, sisa_hutang as remainingAmount, status, tanggal_pinjam as borrowDate, tenggat_waktu as dueDate, tenor_bulan as tenorMonths, jatuh_tempo_hari as dueDay, cicilan_per_bulan as monthlyInstallment, keterangan as note FROM hutang WHERE id_user = ? ORDER BY id DESC");
    $stmtDebt->execute([$activeUserId]);
    $rawDebtList = $stmtDebt->fetchAll();

    $debtList = [];
    $stmtPayLog = $pdo->prepare("SELECT id, id_hutang as debtId, tanggal_bayar as paymentDate, jumlah_bayar as amount, keterangan as note FROM pembayaran_hutang WHERE id_hutang = ? ORDER BY tanggal_bayar DESC, id DESC");

    foreach ($rawDebtList as $d) {
        $dId = (int)$d['id'];
        $stmtPayLog->execute([$dId]);
        $d['payments'] = $stmtPayLog->fetchAll();
        $debtList[] = $d;
    }

    // Ambil semua tabungan
    $stmtSav = $pdo->prepare("SELECT id, nama_tabungan as name, target_jumlah as targetAmount, saldo_terkumpul as collectedAmount, status, keterangan as note FROM tabungan WHERE id_user = ? ORDER BY id DESC");
    $stmtSav->execute([$activeUserId]);
    $savList = $stmtSav->fetchAll();

    // Ambil semua kategori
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
