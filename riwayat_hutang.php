<?php
// riwayat_hutang.php
$pageTitle = "Log Pembayaran Cicilan";
require_once __DIR__ . '/includes/header.php';
checkAuth();

$user_id = getUserId();
$id_hutang = (int)($_GET['id'] ?? 0);

$stmt_h = $pdo->prepare("SELECT * FROM hutang WHERE id = ? AND id_user = ?");
$stmt_h->execute([$id_hutang, $user_id]);
$h = $stmt_h->fetch();

if (!$h) {
    header('Location: hutang.php');
    exit;
}

// Ambil semua log cicilan
$stmt_p = $pdo->prepare("SELECT * FROM pembayaran_hutang WHERE id_hutang = ? ORDER BY tanggal_bayar DESC, id DESC");
$stmt_p->execute([$id_hutang]);
$pembayaran_list = $stmt_p->fetchAll();

$terbayar = $h['total_hutang'] - $h['sisa_hutang'];
$progress = ($h['total_hutang'] > 0) ? round(($terbayar / $h['total_hutang']) * 100) : 0;
?>

<!-- Light Header for Riwayat Hutang -->
<div class="page-light-header">
  <div class="header-nav-row">
    <a href="hutang.php?tipe=<?= $h['tipe'] ?>" class="back-btn"><i class="bi bi-chevron-left"></i></a>
    <h2 class="page-nav-title">Log Cicilan Pembayaran</h2>
    <div></div>
  </div>
  <p class="page-nav-sub">Riwayat pelunasan <?= htmlspecialchars($h['nama_penghutang']) ?></p>
</div>

<div class="content-area" style="padding-top: 16px;">

  <!-- Summary Card Debt Status -->
  <div class="card-box" style="padding: 16px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
      <h3 style="font-size: 1.05rem; font-weight: 800; color: var(--text-dark);"><?= htmlspecialchars($h['nama_penghutang']) ?></h3>
      <span class="pill" style="padding: 4px 10px; font-size: 0.7rem; border: none; background: <?= ($h['status'] === 'lunas') ? 'var(--green-soft)' : 'var(--red-soft)' ?>; color: <?= ($h['status'] === 'lunas') ? '#047857' : '#b91c1c' ?>;">
        <?= ($h['status'] === 'lunas') ? 'LUNAS' : 'Belum Lunas' ?>
      </span>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 12px; margin-bottom: 12px;">
      <div>
        <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 600;">Total Pinjaman</div>
        <div style="font-size: 1rem; font-weight: 800; color: var(--text-dark);"><?= formatRupiah($h['total_hutang']) ?></div>
      </div>
      <div>
        <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 600;">Sisa Tanggungan</div>
        <div style="font-size: 1rem; font-weight: 800; color: <?= ($h['tipe'] === 'hutang') ? 'var(--red-main)' : 'var(--green-main)' ?>;"><?= formatRupiah($h['sisa_hutang']) ?></div>
      </div>
    </div>

    <div class="progress-bar-bg">
      <div class="progress-bar-fill" style="width: <?= $progress ?>%; background-color: <?= ($h['status'] === 'lunas') ? 'var(--green-main)' : 'var(--blue-primary)' ?>;"></div>
    </div>
    <div style="font-size: 0.7rem; color: var(--text-muted); font-weight: 600; text-align: right; margin-top: 4px;">
      Total Terbayar: <?= formatRupiah($terbayar) ?> (<?= $progress ?>%)
    </div>
  </div>

  <!-- History List -->
  <div class="section-label">
    <span>RIWAYAT CICILAN (<?= count($pembayaran_list) ?>)</span>
  </div>

  <?php if (empty($pembayaran_list)): ?>
    <div class="card-box empty-state">
      <i class="bi bi-clock-history"></i>
      <p>Belum ada riwayat pembayaran cicilan.</p>
    </div>
  <?php else: ?>
    <div class="transaction-list">
      <?php foreach ($pembayaran_list as $p): ?>
        <div class="transaction-item">
          <div class="transaction-left">
            <div class="tx-icon-box" style="background-color: var(--green-soft); color: var(--green-main);">
              <i class="bi bi-check-circle-fill"></i>
            </div>
            <div class="tx-details">
              <h4><?= htmlspecialchars($p['keterangan'] ?: 'Pembayaran Cicilan') ?></h4>
              <p><?= formatTanggal($p['tanggal_bayar']) ?></p>
            </div>
          </div>
          <div class="tx-right">
            <div class="tx-val pemasukan">
              +<?= formatRupiah($p['jumlah_bayar']) ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div style="margin-top: 20px;">
    <a href="hutang.php?tipe=<?= $h['tipe'] ?>" class="btn btn-outline">
      &larr; Kembali ke Daftar Hutang
    </a>
  </div>

</div>

<?php 
require_once __DIR__ . '/includes/navbar.php';
require_once __DIR__ . '/includes/footer.php'; 
?>
