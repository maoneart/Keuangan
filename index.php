<?php
// index.php
require_once __DIR__ . '/config/database.php';
checkAuth();

$pageTitle = "Beranda";
require_once __DIR__ . '/includes/header.php';

$user_id = getUserId();
$current_month = date('m');
$current_year = date('Y');

// Total Pemasukan
$stmt_in = $pdo->prepare("SELECT SUM(jumlah) as total FROM transaksi WHERE id_user = ? AND tipe = 'pemasukan'");
$stmt_in->execute([$user_id]);
$total_pemasukan = (float)($stmt_in->fetch()['total'] ?? 0);

// Total Pengeluaran
$stmt_out = $pdo->prepare("SELECT SUM(jumlah) as total FROM transaksi WHERE id_user = ? AND tipe = 'pengeluaran'");
$stmt_out->execute([$user_id]);
$total_pengeluaran = (float)($stmt_out->fetch()['total'] ?? 0);

// Saldo Saat Ini
$saldo = $total_pemasukan - $total_pengeluaran;

// 6 Transaksi Terbaru
$stmt_recent = $pdo->prepare("
    SELECT t.*, k.nama_kategori, k.ikon, k.warna 
    FROM transaksi t 
    JOIN kategori k ON t.id_kategori = k.id 
    WHERE t.id_user = ?
    ORDER BY t.tanggal DESC, t.id DESC 
    LIMIT 6
");
$stmt_recent->execute([$user_id]);
$recent_transactions = $stmt_recent->fetchAll();

// Semua Kategori (Max 8 untuk Grid Features)
$stmt_features = $pdo->prepare("SELECT * FROM kategori WHERE id_user IS NULL OR id_user = ? ORDER BY id ASC LIMIT 8");
$stmt_features->execute([$user_id]);
$feature_categories = $stmt_features->fetchAll();

$pastel_classes = [
  'pastel-green', 'pastel-yellow', 'pastel-purple', 'pastel-pink',
  'pastel-blue', 'pastel-teal', 'pastel-indigo', 'pastel-slate'
];
?>

<!-- BuildWithAngga Royal Blue Header -->
<div class="app-header">
  <div class="header-top">
    <div class="header-user">
      <p>Total Balance &bull; <?= htmlspecialchars(getUserName()) ?></p>
      <h2><?= formatRupiah($saldo) ?></h2>
    </div>
    <!-- Avatar Icon Button (Opens profile.php) -->
    <a href="profile.php" class="avatar-badge" title="Lihat Profil Saya">
      <i class="bi bi-person-fill"></i>
    </a>
  </div>

  <!-- Glassmorphic Quick Action Buttons (Top Up, Bayar, Hutang, Tabungan) -->
  <div class="header-actions-grid">
    <button type="button" class="glass-action-item js-open-modal" data-type="pemasukan">
      <div class="glass-action-icon"><i class="bi bi-arrow-down-left-square-fill"></i></div>
      <span>Top Up</span>
    </button>
    <button type="button" class="glass-action-item js-open-modal" data-type="pengeluaran">
      <div class="glass-action-icon"><i class="bi bi-arrow-up-right-square-fill"></i></div>
      <span>Bayar</span>
    </button>
    <a href="hutang.php" class="glass-action-item">
      <div class="glass-action-icon"><i class="bi bi-journal-bookmark-fill"></i></div>
      <span>Hutang</span>
    </a>
    <a href="tabungan.php" class="glass-action-item">
      <div class="glass-action-icon"><i class="bi bi-piggy-bank-fill"></i></div>
      <span>Tabungan</span>
    </a>
  </div>
</div>

<!-- Main Content Area -->
<div class="content-area">

  <!-- Notification Alerts -->
  <?php if (isset($_GET['status'])): ?>
    <?php if ($_GET['status'] === 'welcome'): ?>
      <div class="alert alert-success"><i class="bi bi-person-check-fill"></i> Selamat datang kembali, <strong><?= htmlspecialchars(getUserName()) ?></strong>!</div>
    <?php elseif ($_GET['status'] === 'success_add'): ?>
      <div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> Transaksi baru berhasil disimpan!</div>
    <?php elseif ($_GET['status'] === 'error_invalid'): ?>
      <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill"></i> Mohon isi data transaksi dengan benar.</div>
    <?php elseif ($_GET['status'] === 'error_saldo'): ?>
      <div class="alert alert-danger" style="flex-direction: column; align-items: flex-start; gap: 4px;">
        <div style="font-weight: 800;"><i class="bi bi-x-circle-fill"></i> Pengeluaran Gagal Ditambahkan!</div>
        <div style="font-size: 0.78rem;">
          Saldo kas Anda saat ini <strong><?= formatRupiah($_GET['saldo'] ?? 0) ?></strong>. 
          Pengeluaran sebesar <strong><?= formatRupiah($_GET['dibayar'] ?? 0) ?></strong> melebihi saldo kas yang tersedia.
        </div>
      </div>
    <?php endif; ?>
  <?php endif; ?>

  <!-- APP FEATURES Section -->
  <div class="section-label">
    <span>APP FEATURES</span>
    <a href="kategori.php">See All</a>
  </div>

  <div class="app-features-grid">
    <?php 
      $i = 0;
      foreach ($feature_categories as $cat): 
        $pastel = $pastel_classes[$i % count($pastel_classes)];
        $i++;
    ?>
      <a href="transaksi.php?kategori=<?= $cat['id'] ?>" class="feature-card">
        <div class="feature-icon-box <?= $pastel ?>">
          <i class="bi <?= htmlspecialchars($cat['ikon']) ?>"></i>
        </div>
        <span><?= htmlspecialchars($cat['nama_kategori']) ?></span>
      </a>
    <?php endforeach; ?>
  </div>

  <!-- LAST TRANSACTION Section -->
  <div class="section-label">
    <span>LAST TRANSACTION</span>
    <a href="transaksi.php">See All</a>
  </div>

  <?php if (empty($recent_transactions)): ?>
    <div class="card-box empty-state">
      <i class="bi bi-receipt"></i>
      <p>Belum ada riwayat transaksi.</p>
    </div>
  <?php else: ?>
    <div class="transaction-list">
      <?php foreach ($recent_transactions as $tx): ?>
        <div class="transaction-item">
          <div class="transaction-left">
            <div class="tx-icon-box" style="background-color: <?= $tx['warna'] ?>15; color: <?= $tx['warna'] ?>;">
              <i class="bi <?= htmlspecialchars($tx['ikon']) ?>"></i>
            </div>
            <div class="tx-details">
              <h4><?= htmlspecialchars($tx['keterangan'] ?: $tx['nama_kategori']) ?></h4>
              <p><?= formatTanggal($tx['tanggal']) ?> &bull; <?= htmlspecialchars($tx['nama_kategori']) ?></p>
            </div>
          </div>
          <div class="tx-right">
            <div class="tx-val <?= $tx['tipe'] ?>">
              <?= ($tx['tipe'] == 'pemasukan' ? '+' : '-') . formatRupiah($tx['jumlah']) ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

</div>

<?php 
require_once __DIR__ . '/includes/navbar.php';
require_once __DIR__ . '/includes/footer.php'; 
?>
