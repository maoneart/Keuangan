<?php
// about.php
require_once __DIR__ . '/config/database.php';
checkAuth();

$pageTitle = "Tentang Aplikasi";
require_once __DIR__ . '/includes/header.php';
?>

<!-- Light Header for About Page -->
<div class="page-light-header">
  <div class="header-nav-row">
    <a href="profile.php" class="back-btn"><i class="bi bi-chevron-left"></i></a>
    <h2 class="page-nav-title">About Application</h2>
    <div></div>
  </div>
  <p class="page-nav-sub">System info & application features</p>
</div>

<div class="content-area" style="padding-top: 16px;">

  <!-- App Hero Banner Card -->
  <div class="card-box" style="text-align: center; padding: 28px 18px; background: linear-gradient(135deg, #002680 0%, #0047cc 50%, #0056fb 100%); color: #ffffff;">
    <div style="width: 70px; height: 70px; border-radius: 22px; background: rgba(255, 255, 255, 0.18); backdrop-filter: blur(8px); display: inline-flex; align-items: center; justify-content: center; font-size: 2.2rem; margin-bottom: 12px; border: 1px solid rgba(255, 255, 255, 0.3);">
      <i class="bi bi-wallet2"></i>
    </div>
    <h3 style="font-size: 1.3rem; font-weight: 800; margin-bottom: 2px;">MaoneArt Keuangan</h3>
    <div style="font-size: 0.78rem; opacity: 0.85; font-weight: 600; margin-bottom: 12px;">Pencatatan Keuangan, Cicilan & Arus Kas Cerdas</div>
    <span class="pill" style="padding: 4px 12px; font-size: 0.72rem; border: none; background: rgba(255, 255, 255, 0.25); color: #ffffff; font-weight: 800;">
      Version 1.2.2 (Web & Mobile Sync)
    </span>
  </div>

  <!-- Features Highlights Card -->
  <div class="card-box">
    <div style="font-size: 0.85rem; font-weight: 800; color: var(--text-dark); margin-bottom: 14px;">
      <i class="bi bi-stars" style="color: var(--blue-primary);"></i> Fitur Unggulan Aplikasi
    </div>

    <div style="display: flex; flex-direction: column; gap: 14px;">
      <div style="display: flex; gap: 12px; align-items: flex-start;">
        <div style="width: 36px; height: 36px; border-radius: 10px; background: var(--blue-soft); color: var(--blue-primary); display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0;">
          <i class="bi bi-arrow-left-right"></i>
        </div>
        <div>
          <h5 style="font-size: 0.88rem; font-weight: 800; color: var(--text-dark); margin-bottom: 2px;">Pencatatan Arus Kas Kasih & Keluar</h5>
          <p style="font-size: 0.75rem; color: var(--text-muted); font-weight: 500; margin: 0;">Catat pemasukan & pengeluaran harian dengan kategori berwarna & pencarian presisi.</p>
        </div>
      </div>

      <div style="display: flex; gap: 12px; align-items: flex-start;">
        <div style="width: 36px; height: 36px; border-radius: 10px; background: var(--red-soft); color: var(--red-main); display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0;">
          <i class="bi bi-journal-bookmark-fill"></i>
        </div>
        <div>
          <h5 style="font-size: 0.88rem; font-weight: 800; color: var(--text-dark); margin-bottom: 2px;">Debt & Credit Manager (Kartu Kredit & Bank)</h5>
          <p style="font-size: 0.75rem; color: var(--text-muted); font-weight: 500; margin: 0;">Kelola tagihan kartu kredit, pinjaman bank & teman dengan sistem pelunasan cicilan bertahap.</p>
        </div>
      </div>

      <div style="display: flex; gap: 12px; align-items: flex-start;">
        <div style="width: 36px; height: 36px; border-radius: 10px; background: var(--green-soft); color: var(--green-main); display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0;">
          <i class="bi bi-piggy-bank-fill"></i>
        </div>
        <div>
          <h5 style="font-size: 0.88rem; font-weight: 800; color: var(--text-dark); margin-bottom: 2px;">Savings & Target Goals (Tabungan Impian)</h5>
          <p style="font-size: 0.75rem; color: var(--text-muted); font-weight: 500; margin: 0;">Rencanakan barang/impian impian Anda dengan persentase pencapaian progress bar.</p>
        </div>
      </div>

      <div style="display: flex; gap: 12px; align-items: flex-start;">
        <div style="width: 36px; height: 36px; border-radius: 10px; background: var(--purple-soft, #f3e8ff); color: #7c3aed; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0;">
          <i class="bi bi-shield-lock-fill"></i>
        </div>
        <div>
          <h5 style="font-size: 0.88rem; font-weight: 800; color: var(--text-dark); margin-bottom: 2px;">Multi-User & Keamanan Kas Kebal Minus</h5>
          <p style="font-size: 0.75rem; color: var(--text-muted); font-weight: 500; margin: 0;">Data antar akun terisolasi aman & sistem memvalidasi pengeluaran agar tidak melebih saldo kas.</p>
        </div>
      </div>
    </div>
  </div>

  <!-- Technical Stack Info Card -->
  <div class="card-box" style="margin-bottom: 24px;">
    <div style="font-size: 0.85rem; font-weight: 800; color: var(--text-dark); margin-bottom: 10px;">
      <i class="bi bi-code-slash" style="color: var(--blue-primary);"></i> Technical Architecture
    </div>
    <div style="font-size: 0.78rem; color: var(--text-muted); line-height: 1.6;">
      <strong>Core Backend:</strong> PHP Native (PDO MySQL)<br>
      <strong>Database:</strong> MySQL / MariaDB (Importable via phpMyAdmin)<br>
      <strong>UI Styling:</strong> BuildWithAngga Royal Blue Design System & Bootstrap Icons<br>
      <strong>Typography:</strong> Google Fonts (Plus Jakarta Sans)
    </div>
  </div>

</div>

<?php 
require_once __DIR__ . '/includes/navbar.php';
require_once __DIR__ . '/includes/footer.php'; 
?>
