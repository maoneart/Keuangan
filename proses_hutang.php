<?php
// proses_hutang.php
require_once __DIR__ . '/config/database.php';
checkAuth();

$user_id = getUserId();
$aksi = $_GET['aksi'] ?? '';

if ($aksi === 'tambah' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_penghutang = sanitize($_POST['nama_penghutang'] ?? '');
    $tipe = sanitize($_POST['tipe'] ?? 'hutang'); 
    $kategori_hutang = sanitize($_POST['kategori_hutang'] ?? 'Kartu Kredit');
    $tanggal_pinjam = sanitize($_POST['tanggal_pinjam'] ?? date('Y-m-d'));
    $tenggat_waktu = !empty($_POST['tenggat_waktu']) ? sanitize($_POST['tenggat_waktu']) : null;
    $keterangan = sanitize($_POST['keterangan'] ?? '');

    $tenor_bulan = (int)($_POST['tenor_bulan'] ?? 0);
    $jatuh_tempo_hari = (int)($_POST['jatuh_tempo_hari'] ?? 0);

    $raw_cicilan = $_POST['cicilan_per_bulan'] ?? '0';
    $cicilan_per_bulan = (float) str_replace(['.', ','], ['', '.'], $raw_cicilan);

    $raw_jumlah = $_POST['total_hutang'] ?? '0';
    $total_hutang = (float) str_replace(['.', ','], ['', '.'], $raw_jumlah);

    if ($tenor_bulan > 0 && $cicilan_per_bulan <= 0 && $total_hutang > 0) {
        $cicilan_per_bulan = round($total_hutang / $tenor_bulan, 2);
    }

    // Hitung estimasi tenggat waktu jika tenor diisi namun tenggat waktu kosong
    if ($tenor_bulan > 0 && empty($tenggat_waktu)) {
        $tenggat_waktu = date('Y-m-d', strtotime("+$tenor_bulan month", strtotime($tanggal_pinjam)));
    }

    if (!empty($nama_penghutang) && $total_hutang > 0) {
        $stmt = $pdo->prepare("
            INSERT INTO hutang (id_user, nama_penghutang, tipe, kategori_hutang, total_hutang, sisa_hutang, status, tanggal_pinjam, tenggat_waktu, tenor_bulan, jatuh_tempo_hari, cicilan_per_bulan, keterangan)
            VALUES (?, ?, ?, ?, ?, ?, 'belum_lunas', ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$user_id, $nama_penghutang, $tipe, $kategori_hutang, $total_hutang, $total_hutang, $tanggal_pinjam, $tenggat_waktu, $tenor_bulan, $jatuh_tempo_hari, $cicilan_per_bulan, $keterangan]);
        
        header('Location: hutang.php?status=success_add');
        exit;
    } else {
        header('Location: hutang.php?status=error_invalid');
        exit;
    }
}

if ($aksi === 'bayar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_hutang = (int)($_POST['id_hutang'] ?? 0);
    $tanggal_bayar = sanitize($_POST['tanggal_bayar'] ?? date('Y-m-d'));
    $keterangan = sanitize($_POST['keterangan'] ?? 'Bayar Cicilan');
    $catat_transaksi = isset($_POST['catat_transaksi']) ? 1 : 0;

    $raw_jumlah = $_POST['jumlah_bayar'] ?? '0';
    $jumlah_bayar = (float) str_replace(['.', ','], ['', '.'], $raw_jumlah);

    // Ambil data hutang milik user ini
    $stmt_h = $pdo->prepare("SELECT * FROM hutang WHERE id = ? AND id_user = ?");
    $stmt_h->execute([$id_hutang, $user_id]);
    $h = $stmt_h->fetch();

    if (!$h || $jumlah_bayar <= 0) {
        header('Location: hutang.php?status=error_invalid');
        exit;
    }

    // Validation: Hitung Total Saldo Kas Keuangan User Saat Ini
    $stmt_in = $pdo->prepare("SELECT SUM(jumlah) as total FROM transaksi WHERE id_user = ? AND tipe = 'pemasukan'");
    $stmt_in->execute([$user_id]);
    $tot_in = (float)($stmt_in->fetch()['total'] ?? 0);

    $stmt_out = $pdo->prepare("SELECT SUM(jumlah) as total FROM transaksi WHERE id_user = ? AND tipe = 'pengeluaran'");
    $stmt_out->execute([$user_id]);
    $tot_out = (float)($stmt_out->fetch()['total'] ?? 0);

    $saldo_saat_ini = $tot_in - $tot_out;

    if ($catat_transaksi && $h['tipe'] === 'hutang' && $jumlah_bayar > $saldo_saat_ini) {
        header('Location: hutang.php?status=error_saldo&saldo=' . $saldo_saat_ini . '&dibayar=' . $jumlah_bayar);
        exit;
    }

    $sisa_baru = max(0, $h['sisa_hutang'] - $jumlah_bayar);
    $status_baru = ($sisa_baru <= 0) ? 'lunas' : 'belum_lunas';

    // 1. Simpan Log Cicilan Pembayaran
    $stmt_p = $pdo->prepare("INSERT INTO pembayaran_hutang (id_hutang, tanggal_bayar, jumlah_bayar, keterangan) VALUES (?, ?, ?, ?)");
    $stmt_p->execute([$id_hutang, $tanggal_bayar, $jumlah_bayar, $keterangan]);

    // 2. Update Sisa & Status Hutang
    $stmt_u = $pdo->prepare("UPDATE hutang SET sisa_hutang = ?, status = ? WHERE id = ? AND id_user = ?");
    $stmt_u->execute([$sisa_baru, $status_baru, $id_hutang, $user_id]);

    // 3. Jika Opsi Catat ke Transaksi Kas Otomatis Dicentang
    if ($catat_transaksi) {
        $tipe_tx = ($h['tipe'] === 'hutang') ? 'pengeluaran' : 'pemasukan';
        $ket_tx = "Bayar " . $h['kategori_hutang'] . " (" . $h['nama_penghutang'] . "): " . $keterangan;

        if ($tipe_tx === 'pengeluaran') {
            $stmt_cat = $pdo->prepare("SELECT id FROM kategori WHERE (nama_kategori LIKE '%Tagihan%' OR nama_kategori LIKE '%Lain%') AND tipe = 'pengeluaran' AND (id_user IS NULL OR id_user = ?) ORDER BY id ASC LIMIT 1");
            $stmt_cat->execute([$user_id]);
            $cat_row = $stmt_cat->fetch();

            if ($cat_row) {
                $cat_id = (int)$cat_row['id'];
            } else {
                $stmt_fb = $pdo->prepare("SELECT id FROM kategori WHERE tipe = 'pengeluaran' AND (id_user IS NULL OR id_user = ?) ORDER BY id ASC LIMIT 1");
                $stmt_fb->execute([$user_id]);
                $fb_row = $stmt_fb->fetch();
                $cat_id = $fb_row ? (int)$fb_row['id'] : 8;
            }
        } else {
            $stmt_cat = $pdo->prepare("SELECT id FROM kategori WHERE tipe = 'pemasukan' AND (id_user IS NULL OR id_user = ?) ORDER BY id ASC LIMIT 1");
            $stmt_cat->execute([$user_id]);
            $cat_row = $stmt_cat->fetch();
            $cat_id = $cat_row ? (int)$cat_row['id'] : 1;
        }

        $stmt_tx = $pdo->prepare("INSERT INTO transaksi (id_user, tanggal, tipe, id_kategori, jumlah, keterangan) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt_tx->execute([$user_id, $tanggal_bayar, $tipe_tx, $cat_id, $jumlah_bayar, $ket_tx]);
    }

    header('Location: hutang.php?status=success_bayar');
    exit;
}

if ($aksi === 'hapus') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id > 0) {
        $stmt = $pdo->prepare("DELETE FROM hutang WHERE id = ? AND id_user = ?");
        $stmt->execute([$id, $user_id]);
        header('Location: hutang.php?status=success_delete');
        exit;
    }
}

header('Location: hutang.php');
exit;
