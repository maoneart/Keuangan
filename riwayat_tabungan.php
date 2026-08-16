<?php
// riwayat_tabungan.php
$pageTitle = "Log Setoran Tabungan";
require_once __DIR__ . '/includes/header.php';
checkAuth();

$user_id = getUserId();
$id_tabungan = (int)($_GET['id'] ?? 0);

$stmt_t = $pdo->prepare("SELECT * FROM tabungan WHERE id = ? AND id_user = ?");
$stmt_t->execute([$id_tabungan, $user_id]);
$t = $stmt_t->fetch();

if (!$t) {
    header('Location: tabungan.php');
    exit;
}

// Ambil semua log setoran
$stmt_s = $pdo->prepare("SELECT * FROM setoran_tabungan WHERE id_tabungan = ? ORDER BY tanggal_setor DESC, id DESC");
$stmt_s->execute([$id_tabungan]);
$setoran_list = $stmt_s->fetchAll();

$progress = ($t['target_jumlah'] > 0) ? min(100, round(($t['saldo_terkumpul'] / $t['target_jumlah']) * 100)) : 0;
?>

<!-- Light Header for Riwayat Tabungan -->
<div class="page-light-header">
  <div class="header-nav-row">
    <a href="tabungan.php" class="back-btn"><i class="bi bi-chevron-left"></i></a>
    <h2 class="page-nav-title">Log Setoran Tabungan</h2>
    <div></div>
  </div>
  <p class="page-nav-sub">Riwayat tabungan <?= htmlspecialchars($t['nama_tabungan']) ?></p>
</div>

<div class="content-area" style="padding-top: 16px;">

  <!-- Summary Card Tabungan Status -->
  <div class="card-box" style="padding: 16px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
      <h3 style="font-size: 1.05rem; font-weight: 800; color: var(--text-dark);"><?= htmlspecialchars($t['nama_tabungan']) ?></h3>
      <span class="pill" style="padding: 4px 10px; font-size: 0.7rem; border: none; background: <?= ($t['status'] === 'tercapai') ? 'var(--green-soft)' : 'var(--blue-light)' ?>; color: <?= ($t['status'] === 'tercapai') ? '#047857' : 'var(--blue-primary)' ?>;">
        <?= ($t['status'] === 'tercapai') ? 'TERCAPAI 🎉' : 'Berlangsung' ?>
      </span>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 12px; margin-bottom: 12px;">
      <div>
        <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 600;">Saldo Terkumpul</div>
        <div style="font-size: 1rem; font-weight: 800; color: var(--green-main);"><?= formatRupiah($t['saldo_terkumpul']) ?></div>
      </div>
      <div>
        <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 600;">Target Impian</div>
        <div style="font-size: 1rem; font-weight: 800; color: var(--text-dark);"><?= formatRupiah($t['target_jumlah']) ?></div>
      </div>
    </div>

    <div class="progress-bar-bg">
      <div class="progress-bar-fill" style="width: <?= $progress ?>%; background-color: <?= ($t['status'] === 'tercapai') ? 'var(--green-main)' : '#059669' ?>;"></div>
    </div>
    <div style="font-size: 0.7rem; color: var(--text-muted); font-weight: 600; text-align: right; margin-top: 4px;">
      Pencapaian: <?= $progress ?>%
    </div>
  </div>

  <!-- History List -->
  <div class="section-label">
    <span>RIWAYAT SETORAN (<?= count($setoran_list) ?>)</span>
  </div>

  <?php if (empty($setoran_list)): ?>
    <div class="card-box empty-state">
      <i class="bi bi-clock-history"></i>
      <p>Belum ada riwayat setoran tabungan.</p>
    </div>
  <?php else: ?>
    <div class="transaction-list">
      <?php foreach ($setoran_list as $s): ?>
        <div class="transaction-item">
          <div class="transaction-left">
            <div class="tx-icon-box" style="background-color: var(--green-soft); color: var(--green-main);">
              <i class="bi bi-piggy-bank-fill"></i>
            </div>
            <div class="tx-details">
              <h4><?= htmlspecialchars($s['keterangan'] ?: 'Setor Tabungan') ?></h4>
              <p><?= formatTanggal($s['tanggal_setor']) ?></p>
            </div>
          </div>
          <div class="tx-right">
            <div class="tx-val pemasukan">
              +<?= formatRupiah($s['jumlah_setor']) ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div style="margin-top: 20px;">
    <a href="tabungan.php" class="btn btn-outline">
      &larr; Kembali ke Daftar Tabungan
    </a>
  </div>

</div>

<?php 
require_once __DIR__ . '/includes/navbar.php';
require_once __DIR__ . '/includes/footer.php'; 
?>
