<?php
// proses_tabungan.php
require_once __DIR__ . '/config/database.php';
checkAuth();

$user_id = getUserId();
$aksi = $_GET['aksi'] ?? '';

if ($aksi === 'tambah' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_tabungan = sanitize($_POST['nama_tabungan'] ?? '');
    $tenggat_waktu = !empty($_POST['tenggat_waktu']) ? sanitize($_POST['tenggat_waktu']) : null;
    $keterangan = sanitize($_POST['keterangan'] ?? '');

    $raw_jumlah = $_POST['target_jumlah'] ?? '0';
    $target_jumlah = (float) str_replace(['.', ','], ['', '.'], $raw_jumlah);

    if (!empty($nama_tabungan) && $target_jumlah > 0) {
        $stmt = $pdo->prepare("
            INSERT INTO tabungan (id_user, nama_tabungan, target_jumlah, saldo_terkumpul, status, tenggat_waktu, keterangan)
            VALUES (?, ?, ?, 0, 'berlangsung', ?, ?)
        ");
        $stmt->execute([$user_id, $nama_tabungan, $target_jumlah, $tenggat_waktu, $keterangan]);
        
        header('Location: tabungan.php?status=success_add');
        exit;
    } else {
        header('Location: tabungan.php?status=error_invalid');
        exit;
    }
}

if ($aksi === 'setor' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_tabungan = (int)($_POST['id_tabungan'] ?? 0);
    $tanggal_setor = sanitize($_POST['tanggal_setor'] ?? date('Y-m-d'));
    $keterangan = sanitize($_POST['keterangan'] ?? 'Nabung Impian');

    $raw_jumlah = $_POST['jumlah_setor'] ?? '0';
    $jumlah_setor = (float) str_replace(['.', ','], ['', '.'], $raw_jumlah);

    // Fetch tabungan milik user ini
    $stmt_t = $pdo->prepare("SELECT * FROM tabungan WHERE id = ? AND id_user = ?");
    $stmt_t->execute([$id_tabungan, $user_id]);
    $t = $stmt_t->fetch();

    if (!$t || $jumlah_setor <= 0) {
        header('Location: tabungan.php?status=error_invalid');
        exit;
    }

    // Validation: Check current available cash balance for this user
    $stmt_in = $pdo->prepare("SELECT SUM(jumlah) as total FROM transaksi WHERE id_user = ? AND tipe = 'pemasukan'");
    $stmt_in->execute([$user_id]);
    $tot_in = (float)($stmt_in->fetch()['total'] ?? 0);

    $stmt_out = $pdo->prepare("SELECT SUM(jumlah) as total FROM transaksi WHERE id_user = ? AND tipe = 'pengeluaran'");
    $stmt_out->execute([$user_id]);
    $tot_out = (float)($stmt_out->fetch()['total'] ?? 0);

    $saldo_saat_ini = $tot_in - $tot_out;

    if ($jumlah_setor > $saldo_saat_ini) {
        header('Location: tabungan.php?status=error_saldo&saldo=' . $saldo_saat_ini . '&disetor=' . $jumlah_setor);
        exit;
    }

    $saldo_baru = $t['saldo_terkumpul'] + $jumlah_setor;
    $status_baru = ($saldo_baru >= $t['target_jumlah']) ? 'tercapai' : 'berlangsung';

    // 1. Simpan Log Setoran
    $stmt_s = $pdo->prepare("INSERT INTO setoran_tabungan (id_tabungan, tanggal_setor, jumlah_setor, keterangan) VALUES (?, ?, ?, ?)");
    $stmt_s->execute([$id_tabungan, $tanggal_setor, $jumlah_setor, $keterangan]);

    // 2. Update Saldo Terkumpul & Status Tabungan
    $stmt_u = $pdo->prepare("UPDATE tabungan SET saldo_terkumpul = ?, status = ? WHERE id = ? AND id_user = ?");
    $stmt_u->execute([$saldo_baru, $status_baru, $id_tabungan, $user_id]);

    // 3. Catat Ke Transaksi Kas (Pengeluaran untuk Tabungan)
    $ket_tx = "Setor Tabungan Impian (" . $t['nama_tabungan'] . "): " . $keterangan;
    
    // Cari kategori tabungan yang valid secara dinamis
    $stmt_cat = $pdo->prepare("SELECT id FROM kategori WHERE nama_kategori LIKE '%Tabungan%' AND tipe = 'pengeluaran' AND (id_user IS NULL OR id_user = ?) ORDER BY id ASC LIMIT 1");
    $stmt_cat->execute([$user_id]);
    $cat_row = $stmt_cat->fetch();

    if ($cat_row) {
        $cat_id = (int)$cat_row['id'];
    } else {
        $stmt_fb = $pdo->prepare("SELECT id FROM kategori WHERE tipe = 'pengeluaran' AND (id_user IS NULL OR id_user = ?) ORDER BY id ASC LIMIT 1");
        $stmt_fb->execute([$user_id]);
        $fb_row = $stmt_fb->fetch();
        $cat_id = $fb_row ? (int)$fb_row['id'] : 12;
    }

    $stmt_tx = $pdo->prepare("INSERT INTO transaksi (id_user, tanggal, tipe, id_kategori, jumlah, keterangan) VALUES (?, ?, 'pengeluaran', ?, ?, ?)");
    $stmt_tx->execute([$user_id, $tanggal_setor, $cat_id, $jumlah_setor, $ket_tx]);

    header('Location: tabungan.php?status=success_setor');
    exit;
}

if ($aksi === 'hapus') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id > 0) {
        $stmt = $pdo->prepare("DELETE FROM tabungan WHERE id = ? AND id_user = ?");
        $stmt->execute([$id, $user_id]);
        header('Location: tabungan.php?status=success_delete');
        exit;
    }
}

header('Location: tabungan.php');
exit;
