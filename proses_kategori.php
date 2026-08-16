<?php
// proses_kategori.php
require_once __DIR__ . '/config/database.php';
checkAuth();

$user_id = getUserId();
$aksi = $_GET['aksi'] ?? '';

if ($aksi === 'tambah' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_kategori = sanitize($_POST['nama_kategori'] ?? '');
    $tipe = sanitize($_POST['tipe'] ?? 'pengeluaran');
    $ikon = sanitize($_POST['ikon'] ?? 'bi-bookmark');
    $warna = sanitize($_POST['warna'] ?? '#0047cc');

    if (!empty($nama_kategori)) {
        $stmt = $pdo->prepare("INSERT INTO kategori (id_user, nama_kategori, tipe, ikon, warna) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $nama_kategori, $tipe, $ikon, $warna]);
        header("Location: kategori.php?tab=$tipe&status=success_add");
        exit;
    }
}

if ($aksi === 'edit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $nama_kategori = sanitize($_POST['nama_kategori'] ?? '');
    $tipe = sanitize($_POST['tipe'] ?? 'pengeluaran');
    $ikon = sanitize($_POST['ikon'] ?? 'bi-bookmark');
    $warna = sanitize($_POST['warna'] ?? '#0047cc');

    if ($id > 0 && !empty($nama_kategori)) {
        // Hanya bisa edit kategori milik user sendiri
        $stmt = $pdo->prepare("UPDATE kategori SET nama_kategori = ?, tipe = ?, ikon = ?, warna = ? WHERE id = ? AND id_user = ?");
        $stmt->execute([$nama_kategori, $tipe, $ikon, $warna, $id, $user_id]);
        header("Location: kategori.php?tab=$tipe&status=success_edit");
        exit;
    }
}

if ($aksi === 'hapus') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id > 0) {
        // Cek apakah kategori digunakan dalam transaksi
        $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM transaksi WHERE id_kategori = ? AND id_user = ?");
        $stmt_check->execute([$id, $user_id]);

        if ($stmt_check->fetchColumn() > 0) {
            header("Location: kategori.php?status=error_used");
            exit;
        }

        // Hapus hanya jika milik user ini
        $stmt = $pdo->prepare("DELETE FROM kategori WHERE id = ? AND id_user = ?");
        $stmt->execute([$id, $user_id]);
        header("Location: kategori.php?status=success_delete");
        exit;
    }
}

header('Location: kategori.php');
exit;
