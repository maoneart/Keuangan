<?php
// proses_transaksi.php
require_once __DIR__ . '/config/database.php';
checkAuth();

$user_id = getUserId();
$aksi = $_GET['aksi'] ?? '';

if ($aksi === 'tambah' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipe = sanitize($_POST['tipe'] ?? 'pengeluaran');
    $id_kategori = (int)($_POST['id_kategori'] ?? 0);
    $tanggal = sanitize($_POST['tanggal'] ?? date('Y-m-d'));
    $keterangan = sanitize($_POST['keterangan'] ?? '');
    
    $raw_jumlah = $_POST['jumlah'] ?? '0';
    $jumlah = (float) str_replace(['.', ','], ['', '.'], $raw_jumlah);

    if ($id_kategori > 0 && $jumlah > 0) {
        // Validation: Cek Saldo Kas saat ini jika Pengeluaran
        if ($tipe === 'pengeluaran') {
            $stmt_in = $pdo->prepare("SELECT SUM(jumlah) as total FROM transaksi WHERE id_user = ? AND tipe = 'pemasukan'");
            $stmt_in->execute([$user_id]);
            $tot_in = (float)($stmt_in->fetch()['total'] ?? 0);

            $stmt_out = $pdo->prepare("SELECT SUM(jumlah) as total FROM transaksi WHERE id_user = ? AND tipe = 'pengeluaran'");
            $stmt_out->execute([$user_id]);
            $tot_out = (float)($stmt_out->fetch()['total'] ?? 0);

            $saldo_saat_ini = $tot_in - $tot_out;

            if ($jumlah > $saldo_saat_ini) {
                header('Location: index.php?status=error_saldo&saldo=' . $saldo_saat_ini . '&dibayar=' . $jumlah);
                exit;
            }
        }

        $stmt = $pdo->prepare("INSERT INTO transaksi (id_user, tanggal, tipe, id_kategori, jumlah, keterangan) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $tanggal, $tipe, $id_kategori, $jumlah, $keterangan]);
        header('Location: index.php?status=success_add');
        exit;
    } else {
        header('Location: index.php?status=error_invalid');
        exit;
    }
}

if ($aksi === 'edit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $tipe = sanitize($_POST['tipe'] ?? 'pengeluaran');
    $id_kategori = (int)($_POST['id_kategori'] ?? 0);
    $tanggal = sanitize($_POST['tanggal'] ?? date('Y-m-d'));
    $keterangan = sanitize($_POST['keterangan'] ?? '');
    
    $raw_jumlah = $_POST['jumlah'] ?? '0';
    $jumlah = (float) str_replace(['.', ','], ['', '.'], $raw_jumlah);

    if ($id > 0 && $id_kategori > 0 && $jumlah > 0) {
        $stmt = $pdo->prepare("UPDATE transaksi SET tanggal = ?, tipe = ?, id_kategori = ?, jumlah = ?, keterangan = ? WHERE id = ? AND id_user = ?");
        $stmt->execute([$tanggal, $tipe, $id_kategori, $jumlah, $keterangan, $id, $user_id]);
        header('Location: transaksi.php?status=success_edit');
        exit;
    } else {
        header('Location: transaksi.php?status=error_invalid');
        exit;
    }
}

if ($aksi === 'hapus') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id > 0) {
        $stmt = $pdo->prepare("DELETE FROM transaksi WHERE id = ? AND id_user = ?");
        $stmt->execute([$id, $user_id]);
        header('Location: transaksi.php?status=success_delete');
        exit;
    }
}

header('Location: index.php');
exit;
