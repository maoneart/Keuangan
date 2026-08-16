<?php
// laporan.php
require_once __DIR__ . '/config/database.php';
checkAuth();

$pageTitle = "Laporan Keuangan";
require_once __DIR__ . '/includes/header.php';

$user_id = getUserId();
$periode = $_GET['periode'] ?? 'month';

// Query berdasarkan periode (Gunakan t.id_user agar tidak ambigu saat JOIN dengan kategori)
$where = "WHERE t.id_user = ?";
$params = [$user_id];

if ($periode === 'today') {
    $where .= " AND DATE(t.tanggal) = CURDATE()";
} elseif ($periode === 'yesterday') {
    $where .= " AND DATE(t.tanggal) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
} elseif ($periode === 'month') {
    $where .= " AND MONTH(t.tanggal) = MONTH(CURDATE()) AND YEAR(t.tanggal) = YEAR(CURDATE())";
}

// Total Pemasukan
$stmt_in = $pdo->prepare("SELECT SUM(t.jumlah) as total FROM transaksi t $where AND t.tipe = 'pemasukan'");
$stmt_in->execute($params);
$tot_in = (float)($stmt_in->fetch()['total'] ?? 0);

// Total Pengeluaran
$stmt_out = $pdo->prepare("SELECT SUM(t.jumlah) as total FROM transaksi t $where AND t.tipe = 'pengeluaran'");
$stmt_out->execute($params);
$tot_out = (float)($stmt_out->fetch()['total'] ?? 0);

$net_saldo = $tot_in - $tot_out;
$total_cashflow = $tot_in + $tot_out;
$in_percent = ($total_cashflow > 0) ? round(($tot_in / $total_cashflow) * 100) : 50;
$out_percent = 100 - $in_percent;

// Breakdown Pengeluaran per Kategori
$stmt_out_cats = $pdo->prepare("
    SELECT k.nama_kategori, k.warna, k.ikon, SUM(t.jumlah) as total_jumlah
    FROM transaksi t
    JOIN kategori k ON t.id_kategori = k.id
    $where AND t.tipe = 'pengeluaran'
    GROUP BY k.id
    ORDER BY total_jumlah DESC
");
$stmt_out_cats->execute($params);
$out_categories = $stmt_out_cats->fetchAll();

// Breakdown Pemasukan per Kategori
$stmt_in_cats = $pdo->prepare("
    SELECT k.nama_kategori, k.warna, k.ikon, SUM(t.jumlah) as total_jumlah
    FROM transaksi t
    JOIN kategori k ON t.id_kategori = k.id
    $where AND t.tipe = 'pemasukan'
    GROUP BY k.id
    ORDER BY total_jumlah DESC
");
$stmt_in_cats->execute($params);
$in_categories = $stmt_in_cats->fetchAll();
?>

<!-- Distinct Light Header for Report History Page (BuildWithAngga Style) -->
<div class="page-light-header">
  <div class="header-nav-row">
    <a href="index.php" class="back-btn"><i class="bi bi-chevron-left"></i></a>
    <h2 class="page-nav-title">Report History</h2>
    <a href="export.php?<?= http_build_query($_GET) ?>" class="icon-link-btn" title="Unduh CSV">
      <i class="bi bi-download"></i>
    </a>
  </div>
  <p class="page-nav-sub">History of your transaction & breakdown</p>

  <!-- Filter Pills -->
  <div class="filter-pills" style="margin-top: 14px; margin-bottom: 0;">
    <a href="laporan.php?periode=all" class="pill <?= ($periode === 'all') ? 'active' : '' ?>">All Time</a>
    <a href="laporan.php?periode=today" class="pill <?= ($periode === 'today') ? 'active' : '' ?>">Today</a>
    <a href="laporan.php?periode=yesterday" class="pill <?= ($periode === 'yesterday') ? 'active' : '' ?>">Yesterday</a>
    <a href="laporan.php?periode=month" class="pill <?= ($periode === 'month') ? 'active' : '' ?>">This Month</a>
  </div>
</div>

<div class="content-area" style="padding-top: 16px;">

  <!-- Money In vs Money Out Circular Cards (BuildWithAngga Report History Mockup) -->
  <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 20px;">
    <!-- Money In Card -->
    <div class="card-box" style="margin-bottom: 0; padding: 16px; position: relative; overflow: hidden;">
      <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 800; text-transform: uppercase;">Money In</div>
      <div style="font-size: 1.1rem; font-weight: 800; color: var(--text-dark); margin-top: 4px;">
        <?= formatRupiah($tot_in) ?>
      </div>

      <!-- Donut Circle Chart Graphic -->
      <div style="display: flex; align-items: center; justify-content: center; margin-top: 16px; margin-bottom: 8px;">
        <div style="width: 76px; height: 76px; border-radius: 50%; background: conic-gradient(#10b981 0% <?= $in_percent ?>%, #e2e8f0 <?= $in_percent ?>% 100%); display: flex; align-items: center; justify-content: center;">
          <div style="width: 54px; height: 54px; border-radius: 50%; background: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 0.72rem; font-weight: 800; color: #059669;">
            <?= $in_percent ?>%
          </div>
        </div>
      </div>
    </div>

    <!-- Money Out Card -->
    <div class="card-box" style="margin-bottom: 0; padding: 16px; position: relative; overflow: hidden;">
      <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 800; text-transform: uppercase;">Money Out</div>
      <div style="font-size: 1.1rem; font-weight: 800; color: var(--text-dark); margin-top: 4px;">
        <?= formatRupiah($tot_out) ?>
      </div>

      <!-- Donut Circle Chart Graphic -->
      <div style="display: flex; align-items: center; justify-content: center; margin-top: 16px; margin-bottom: 8px;">
        <div style="width: 76px; height: 76px; border-radius: 50%; background: conic-gradient(#ef4444 0% <?= $out_percent ?>%, #e2e8f0 <?= $out_percent ?>% 100%); display: flex; align-items: center; justify-content: center;">
          <div style="width: 54px; height: 54px; border-radius: 50%; background: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 0.72rem; font-weight: 800; color: #dc2626;">
            <?= $out_percent ?>%
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Net Cash Flow Banner -->
  <div class="card-box" style="display: flex; justify-content: space-between; align-items: center; padding: 14px 16px; margin-bottom: 20px;">
    <div>
      <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 800; text-transform: uppercase;">NET CASH FLOW</div>
      <div style="font-size: 1.15rem; font-weight: 800; color: <?= $net_saldo >= 0 ? 'var(--green-main)' : 'var(--red-main)' ?>; margin-top: 2px;">
        <?= ($net_saldo >= 0 ? '+' : '') . formatRupiah($net_saldo) ?>
      </div>
    </div>
    <div style="background: <?= $net_saldo >= 0 ? 'var(--green-soft)' : 'var(--red-soft)' ?>; color: <?= $net_saldo >= 0 ? '#047857' : '#b91c1c' ?>; padding: 6px 14px; border-radius: var(--radius-pill); font-size: 0.78rem; font-weight: 800;">
      <?= $net_saldo >= 0 ? 'Surplus' : 'Defisit' ?>
    </div>
  </div>

  <!-- Money Out Breakdown -->
  <div class="section-label">
    <span>MONEY OUT BREAKDOWN</span>
  </div>

  <?php if (empty($out_categories)): ?>
    <div class="card-box empty-state">
      <i class="bi bi-inbox"></i>
      <p>Tidak ada pengeluaran pada periode ini.</p>
    </div>
  <?php else: ?>
    <div class="card-box" style="margin-bottom: 20px;">
      <?php foreach ($out_categories as $c): 
        $pct = ($tot_out > 0) ? round(($c['total_jumlah'] / $tot_out) * 100, 1) : 0;
      ?>
        <div style="margin-bottom: 14px;">
          <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.85rem;">
            <span style="font-weight: 700; display: flex; align-items: center; gap: 8px;">
              <i class="bi <?= htmlspecialchars($c['ikon']) ?>" style="color: <?= $c['warna'] ?>;"></i>
              <?= htmlspecialchars($c['nama_kategori']) ?>
            </span>
            <span style="font-weight: 800; color: var(--text-dark);">
              <?= formatRupiah($c['total_jumlah']) ?> <small style="color: var(--text-muted); font-weight: 500;">(<?= $pct ?>%)</small>
            </span>
          </div>
          <div class="progress-bar-bg">
            <div class="progress-bar-fill" style="width: <?= $pct ?>%; background-color: <?= $c['warna'] ?>;"></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <!-- Money In Breakdown -->
  <div class="section-label">
    <span>MONEY IN BREAKDOWN</span>
  </div>

  <?php if (empty($in_categories)): ?>
    <div class="card-box empty-state">
      <i class="bi bi-inbox"></i>
      <p>Tidak ada pemasukan pada periode ini.</p>
    </div>
  <?php else: ?>
    <div class="card-box">
      <?php foreach ($in_categories as $c): 
        $pct = ($tot_in > 0) ? round(($c['total_jumlah'] / $tot_in) * 100, 1) : 0;
      ?>
        <div style="margin-bottom: 14px;">
          <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.85rem;">
            <span style="font-weight: 700; display: flex; align-items: center; gap: 8px;">
              <i class="bi <?= htmlspecialchars($c['ikon']) ?>" style="color: <?= $c['warna'] ?>;"></i>
              <?= htmlspecialchars($c['nama_kategori']) ?>
            </span>
            <span style="font-weight: 800; color: var(--green-main);">
              <?= formatRupiah($c['total_jumlah']) ?> <small style="color: var(--text-muted); font-weight: 500;">(<?= $pct ?>%)</small>
            </span>
          </div>
          <div class="progress-bar-bg">
            <div class="progress-bar-fill" style="width: <?= $pct ?>%; background-color: <?= $c['warna'] ?>;"></div>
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
