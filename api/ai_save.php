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
    $stmtCheckTx = $pdo->prepare("SELECT id FROM transaksi WHERE id_user = ? AND tanggal = ? AND ABS(jumlah - ?) < 0.01 AND TRIM(LOWER(COALESCE(keterangan, ''))) = TRIM(LOWER(?)) LIMIT 1");

    $stmtInsertDebt = $pdo->prepare("INSERT INTO hutang (id_user, nama_penghutang, tipe, kategori_hutang, total_hutang, sisa_hutang, status, tanggal_pinjam, tenggat_waktu, tenor_bulan, jatuh_tempo_hari, cicilan_per_bulan, keterangan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmtCheckDebt = $pdo->prepare("SELECT id FROM hutang WHERE id_user = ? AND TRIM(LOWER(nama_penghutang)) = TRIM(LOWER(?)) AND ABS(total_hutang - ?) < 0.01 LIMIT 1");

    $stmtInsertSav = $pdo->prepare("INSERT INTO tabungan (id_user, nama_tabungan, target_jumlah, saldo_terkumpul, status, keterangan) VALUES (?, ?, ?, ?, ?, ?)");
    $stmtCheckSav = $pdo->prepare("SELECT id FROM tabungan WHERE id_user = ? AND TRIM(LOWER(nama_tabungan)) = TRIM(LOWER(?)) LIMIT 1");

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
            $combined = strtolower($note . ' ' . $catName);

            if ($catId <= 0) {
                if ($catName && isset($catMap[$catName])) {
                    $catId = $catMap[$catName];
                } else {
                    // Coba pencocokan parsial nama kategori
                    $found = false;
                    foreach ($catMap as $cName => $cId) {
                        if (str_contains($catName, $cName) || str_contains($cName, $catName)) {
                            $catId = $cId;
                            $found = true;
                            break;
                        }
                    }

                    // Pencocokan semantik kata kunci jika belum cocok
                    if (!$found) {
                        if ($type === 'pemasukan') {
                            if (preg_match('/\b(gaji|upah|salary|honor|thr|lembur|tunjangan|gajian)\b/i', $combined)) {
                                $catId = $catMap['gaji & upah'] ?? 1;
                            } elseif (preg_match('/\b(usaha|jual|omset|dagang|toko|freelance|proyek|bisnis)\b/i', $combined)) {
                                $catId = $catMap['usaha & sampingan'] ?? 2;
                            } elseif (preg_match('/\b(investasi|saham|crypto|dividen|deviden|emas|bunga)\b/i', $combined)) {
                                $catId = $catMap['investasi & deviden'] ?? $catMap['investasi & bunga'] ?? 3;
                            } elseif (preg_match('/\b(bonus|hadiah|giveaway|angpao|cashback)\b/i', $combined)) {
                                $catId = $catMap['bonus & hadiah'] ?? 4;
                            } else {
                                $catId = 1;
                            }
                        } else {
                            // Pengeluaran
                            if (preg_match('/\b(listrik|pln|token|pdam|air|tagihan|iuran|bpjs|pbb|spaylater|gopaylater|paylater|kredivo|kartu kredit|cicilan)\b/i', $combined)) {
                                $catId = $catMap['tagihan & listrik'] ?? 8;
                            } elseif (preg_match('/\b(indihome|wifi|pulsa|paket data|internet|kuota|telkomsel|indosat|xl)\b/i', $combined)) {
                                $catId = $catMap['pulsa & internet'] ?? $catMap['tagihan & listrik'] ?? 8;
                            } elseif (preg_match('/\b(bensin|pertalite|pertamax|solar|bbm|spbu|ojol|grab|gojek|parkir|tol|transport)\b/i', $combined)) {
                                $catId = $catMap['transportasi'] ?? $catMap['transportasi & bensin'] ?? 7;
                            } elseif (preg_match('/\b(makan|minum|resto|cafe|warteg|kopi|coffee|snack|jajan|sarapan|siang|malam|bakso|mie|nasi)\b/i', $combined)) {
                                $catId = $catMap['makanan & minuman'] ?? 5;
                            } elseif (preg_match('/\b(belanja|pasar|supermarket|indomaret|alfamart|galon|gas|lpg|sayur|sabun|shampo|minyak|beras|telur|bulanan|harian)\b/i', $combined)) {
                                $catId = $catMap['belanja harian'] ?? 6;
                            } elseif (preg_match('/\b(obat|dokter|klinik|apotek|rumah sakit|vitamin|medis)\b/i', $combined)) {
                                $catId = $catMap['kesehatan & medis'] ?? 10;
                            } elseif (preg_match('/\b(spp|sekolah|kuliah|buku|kursus|les|pendidikan)\b/i', $combined)) {
                                $catId = $catMap['pendidikan'] ?? 11;
                            } elseif (preg_match('/\b(sedekah|infaq|zakat|donasi|amal|masjid)\b/i', $combined)) {
                                $catId = $catMap['sedekah & infaq'] ?? 12;
                            } elseif (preg_match('/\b(hiburan|liburan|nonton|bioskop|game|topup|wisata)\b/i', $combined)) {
                                $catId = $catMap['hiburan & liburan'] ?? 9;
                            } else {
                                $catId = $catMap['lain-lain'] ?? 12;
                            }
                        }
                    }
                }
            }

            $stmtCheckTx->execute([$userId, $date, $amount, $note]);
            if (!$stmtCheckTx->fetch()) {
                $stmtInsertTx->execute([$userId, $date, $type, $catId, $amount, $note]);
                $savedTx++;
            }
        } elseif ($type === 'hutang' || $type === 'piutang') {
            $personName = trim($item['personName'] ?? ($type === 'hutang' ? 'Pihak Lain' : 'Teman'));
            $katHutang = $item['categoryDebt'] ?? 'Kartu Kredit / Paylater / Teman';
            $tenor = (int)($item['tenorMonths'] ?? 0);
            $dueDay = (int)($item['dueDay'] ?? 0);
            $installment = (float)($item['monthlyInstallment'] ?? 0.0);
            $dueDate = !empty($item['dueDate']) ? date('Y-m-d', strtotime($item['dueDate'])) : null;

            $stmtCheckDebt->execute([$userId, $personName, $amount]);
            if (!$stmtCheckDebt->fetch()) {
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
            }
        } elseif ($type === 'target_tabungan') {
            $targetName = trim($item['targetName'] ?? 'Tabungan Impian');
            $targetAmount = (float)($item['targetAmount'] ?? ($amount > 0 ? $amount : 1000000));
            $initialDeposit = (float)($item['initialDeposit'] ?? 0);
            $status = ($initialDeposit >= $targetAmount) ? 'tercapai' : 'berlangsung';

            $stmtCheckSav->execute([$userId, $targetName]);
            if (!$stmtCheckSav->fetch()) {
                $stmtInsertSav->execute([
                    $userId,
                    $targetName,
                    $targetAmount,
                    $initialDeposit,
                    $status,
                    $note
                ]);
                $savedSaving++;
            }
        } elseif ($type === 'bayar_hutang' || $type === 'bayar_cicilan' || $type === 'terima_piutang') {
            $personName = trim($item['personName'] ?? '');
            $targetDebtId = 0;

            if ($personName) {
                $stmtFindDebt = $pdo->prepare("SELECT id FROM hutang WHERE id_user = ? AND LOWER(nama_penghutang) LIKE ? LIMIT 1");
                $stmtFindDebt->execute([$userId, '%' . strtolower($personName) . '%']);
                $targetDebtId = (int)$stmtFindDebt->fetchColumn();
            }

            if (!$targetDebtId) {
                // Ambil hutang belum lunas pertama
                $stmtFirstDebt = $pdo->prepare("SELECT id FROM hutang WHERE id_user = ? AND status = 'belum_lunas' ORDER BY id ASC LIMIT 1");
                $stmtFirstDebt->execute([$userId]);
                $targetDebtId = (int)$stmtFirstDebt->fetchColumn();
            }

            if ($targetDebtId > 0) {
                $stmtInsertPay = $pdo->prepare("INSERT INTO pembayaran_hutang (id_hutang, tanggal_bayar, jumlah_bayar, keterangan) VALUES (?, ?, ?, ?)");
                $stmtInsertPay->execute([$targetDebtId, $date, $amount, $note]);

                // Recalculate sisa_hutang
                $stmtTot = $pdo->prepare("SELECT total_hutang, nama_penghutang, tipe FROM hutang WHERE id = ?");
                $stmtTot->execute([$targetDebtId]);
                $dRow = $stmtTot->fetch();

                if ($dRow) {
                    $tot = (float)$dRow['total_hutang'];
                    $stmtPaid = $pdo->prepare("SELECT COALESCE(SUM(jumlah_bayar), 0) FROM pembayaran_hutang WHERE id_hutang = ?");
                    $stmtPaid->execute([$targetDebtId]);
                    $paid = (float)$stmtPaid->fetchColumn();
                    $sisa = max(0, $tot - $paid);
                    $stt = ($sisa <= 0) ? 'lunas' : 'belum_lunas';
                    $pdo->prepare("UPDATE hutang SET sisa_hutang = ?, status = ? WHERE id = ?")->execute([$sisa, $stt, $targetDebtId]);

                    // Rekam transaksi jika belum tercatat
                    $debtorName = $dRow['nama_penghutang'];
                    $tipeTx = ($dRow['tipe'] === 'hutang') ? 'pengeluaran' : 'pemasukan';
                    $ketTx = "Pelunasan/Cicilan Hutang ke $debtorName" . ($note ? " ($note)" : "");

                    $stmtCheckTx->execute([$userId, $date, $amount, $ketTx]);
                    if (!$stmtCheckTx->fetch()) {
                        $catId = ($tipeTx === 'pengeluaran') ? 8 : 4;
                        $stmtInsertTx->execute([$userId, $date, $tipeTx, $catId, $amount, $ketTx]);
                        $savedTx++;
                    }
                }
                $savedDebt++;
            }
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
                $stmtCheckSav->execute([$userId, $targetName ?: 'Tabungan Impian']);
                if (!$stmtCheckSav->fetch()) {
                    $stmtInsertSav->execute([$userId, $targetName ?: 'Tabungan Impian', $newTarget, $amount, 'berlangsung', $note]);
                    $savedSaving++;
                }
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
