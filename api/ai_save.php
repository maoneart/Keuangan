<?php
// /sdcard/www/Keuangan/api/ai_save.php
require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(['status' => 'error', 'message' => 'Method not allowed'], 405);
}

$userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : getActiveUserId($pdo);

$rawBody = file_get_contents('php://input');
$input = json_decode($rawBody, true);

if (empty($input) || empty($input['transactions']) || !is_array($input['transactions'])) {
    sendResponse(['status' => 'error', 'message' => 'Data catatan tidak valid atau kosong'], 400);
}

try {
    $savedTx = 0;
    $savedDebt = 0;
    $savedSaving = 0;
    $savedDeposit = 0;

    $stmtInsertTx = $pdo->prepare("INSERT INTO transaksi (id_user, tanggal, tipe, id_kategori, jumlah, keterangan) VALUES (?, ?, ?, ?, ?, ?)");
    $stmtInsertDebt = $pdo->prepare("INSERT INTO hutang (id_user, nama_penghutang, tipe, kategori_hutang, total_hutang, sisa_hutang, status, tanggal_pinjam, tenggat_waktu, tenor_bulan, jatuh_tempo_hari, cicilan_per_bulan, keterangan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmtInsertSav = $pdo->prepare("INSERT INTO tabungan (id_user, nama_tabungan, target_jumlah, saldo_terkumpul, status, keterangan) VALUES (?, ?, ?, ?, ?, ?)");
    $stmtInsertDep = $pdo->prepare("INSERT INTO setoran_tabungan (id_tabungan, tanggal_setor, jumlah_setor, keterangan) VALUES (?, ?, ?, ?)");
    $stmtUpdateSav = $pdo->prepare("UPDATE tabungan SET saldo_terkumpul = saldo_terkumpul + ?, status = CASE WHEN (saldo_terkumpul + ?) >= target_jumlah THEN 'tercapai' ELSE 'berlangsung' END WHERE id = ?");

    // Dapatkan daftar kategori untuk mapping nama kategori ke ID
    $catMap = [];
    $stmtCats = $pdo->query("SELECT id, LOWER(nama_kategori) as name FROM kategori");
    while ($row = $stmtCats->fetch()) {
        $catMap[$row['name']] = (int)$row['id'];
    }

    foreach ($input['transactions'] as $item) {
        $type = strtolower($item['type'] ?? 'pengeluaran');
        $amount = (float)($item['amount'] ?? 0);
        $note = trim($item['note'] ?? '');
        $date = !empty($item['date']) ? date('Y-m-d', strtotime($item['date'])) : date('Y-m-d');

        if ($amount <= 0 && $type !== 'target_tabungan') continue;

        if ($type === 'pemasukan' || $type === 'pengeluaran') {
            $catName = strtolower($item['categoryName'] ?? '');
            $catId = (int)($item['categoryId'] ?? 0);

            if ($catId <= 0) {
                if ($catName && isset($catMap[$catName])) {
                    $catId = $catMap[$catName];
                } else {
                    // Coba pencocokan parsial kategori
                    $found = false;
                    foreach ($catMap as $cName => $cId) {
                        if (str_contains($catName, $cName) || str_contains($cName, $catName)) {
                            $catId = $cId;
                            $found = true;
                            break;
                        }
                    }
                    if (!$found) {
                        $catId = ($type === 'pemasukan') ? 1 : 5; // Default Gaji atau Makanan
                    }
                }
            }

            $stmtInsertTx->execute([$userId, $date, $type, $catId, $amount, $note]);
            $savedTx++;
        } elseif ($type === 'hutang' || $type === 'piutang') {
            $personName = trim($item['personName'] ?? ($type === 'hutang' ? 'Pihak Lain' : 'Teman'));
            $katHutang = $item['categoryDebt'] ?? 'Kartu Kredit / Paylater / Teman';
            $tenor = (int)($item['tenorMonths'] ?? 0);
            $dueDay = (int)($item['dueDay'] ?? 0);
            $installment = (float)($item['monthlyInstallment'] ?? 0.0);
            $dueDate = !empty($item['dueDate']) ? date('Y-m-d', strtotime($item['dueDate'])) : null;

            $stmtInsertDebt->execute([
                $userId,
                $personName,
                $type,
                $katHutang,
                $amount,
                $amount,
                'belum_lunas',
                $date,
                $dueDate,
                $tenor,
                $dueDay,
                $installment,
                $note
            ]);
            $savedDebt++;
        } elseif ($type === 'target_tabungan') {
            $targetName = trim($item['targetName'] ?? 'Tabungan Impian');
            $targetAmount = (float)($item['targetAmount'] ?? ($amount > 0 ? $amount : 1000000));
            $initialDeposit = (float)($item['initialDeposit'] ?? 0);
            $status = ($initialDeposit >= $targetAmount) ? 'tercapai' : 'berlangsung';

            $stmtInsertSav->execute([
                $userId,
                $targetName,
                $targetAmount,
                $initialDeposit,
                $status,
                $note
            ]);
            $savedSaving++;
        } elseif ($type === 'setoran_tabungan') {
            $targetName = trim($item['targetName'] ?? '');
            $stmtFindSav = $pdo->prepare("SELECT id FROM tabungan WHERE id_user = ? AND LOWER(nama_tabungan) LIKE ? LIMIT 1");
            $stmtFindSav->execute([$userId, '%' . strtolower($targetName) . '%']);
            $savId = $stmtFindSav->fetchColumn();

            if ($savId) {
                $stmtInsertDep->execute([$savId, $date, $amount, $note]);
                $stmtUpdateSav->execute([$amount, $amount, $savId]);
                $savedDeposit++;
            } else {
                $newTarget = $amount * 5;
                $stmtInsertSav->execute([$userId, $targetName ?: 'Tabungan Impian', $newTarget, $amount, 'berlangsung', $note]);
                $savedSaving++;
            }
        }
    }

    $totalSaved = $savedTx + $savedDebt + $savedSaving + $savedDeposit;

    sendResponse([
        'status' => 'success',
        'message' => "Berhasil menyimpan $totalSaved catatan keuangan ke database!",
        'saved_counts' => [
            'transaksi' => $savedTx,
            'hutang' => $savedDebt,
            'tabungan' => $savedSaving,
            'setoran' => $savedDeposit,
            'total' => $totalSaved
        ]
    ]);
} catch (Exception $e) {
    sendResponse([
        'status' => 'error',
        'message' => 'Gagal menyimpan ke database: ' . $e->getMessage()
    ], 500);
}
