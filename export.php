<?php
// export.php
require_once __DIR__ . '/config/database.php';
checkAuth();

$user_id = getUserId();
$tipe = $_GET['tipe'] ?? '';
$kategori = $_GET['kategori'] ?? '';
$q = trim($_GET['q'] ?? '');
$periode = $_GET['periode'] ?? 'all';

$sql = "SELECT t.tanggal, t.tipe, k.nama_kategori, t.jumlah, t.keterangan 
        FROM transaksi t 
        JOIN kategori k ON t.id_kategori = k.id 
        WHERE t.id_user = ?";
$params = [$user_id];

if (!empty($tipe)) {
    $sql .= " AND t.tipe = ?";
    $params[] = $tipe;
}

if (!empty($kategori)) {
    $sql .= " AND t.id_kategori = ?";
    $params[] = $kategori;
}

if (!empty($q)) {
    $sql .= " AND (t.keterangan LIKE ? OR k.nama_kategori LIKE ?)";
    $params[] = "%$q%";
    $params[] = "%$q%";
}

if ($periode === 'today') {
    $sql .= " AND DATE(t.tanggal) = CURDATE()";
} elseif ($periode === 'yesterday') {
    $sql .= " AND DATE(t.tanggal) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
} elseif ($periode === 'month') {
    $sql .= " AND MONTH(t.tanggal) = MONTH(CURDATE()) AND YEAR(t.tanggal) = YEAR(CURDATE())";
}

$sql .= " ORDER BY t.tanggal DESC, t.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$filename = "Laporan_Keuangan_" . date('Ymd_His') . ".csv";

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

$output = fopen('php://output', 'w');

// UTF-8 BOM untuk Excel
fputs($output, "\xEF\xBB\xBF");

// Header CSV
fputcsv($output, ['No', 'Tanggal', 'Tipe', 'Kategori', 'Jumlah (Rp)', 'Keterangan']);

$no = 1;
foreach ($rows as $row) {
    fputcsv($output, [
        $no++,
        $row['tanggal'],
        ucfirst($row['tipe']),
        $row['nama_kategori'],
        $row['jumlah'],
        $row['keterangan']
    ]);
}

fclose($output);
exit;
