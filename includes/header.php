<?php
// includes/header.php
require_once __DIR__ . '/../config/database.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
  <title><?= isset($pageTitle) ? $pageTitle . ' - MaoneArt Keuangan' : 'MaoneArt Keuangan - Pencatatan Keuangan & Arus Kas Cerdas' ?></title>

  <!-- Google Fonts & Bootstrap Icons CDN -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  
  <!-- Main Stylesheet -->
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>⚡</text></svg>">
</head>
<body>

<div class="desktop-bg-wrapper">
  <div class="app-container">

<?php if (isset($db_error)): ?>
  <div style="padding: 20px;">
    <div class="alert alert-danger" style="flex-direction: column; align-items: flex-start; gap: 10px;">
      <div style="font-weight: 700; font-size: 1rem;"><i class="bi bi-exclamation-triangle-fill"></i> Koneksi Database Gagal</div>
      <p style="font-size: 0.85rem; margin: 0;">
        Pesan Error: <code><?= htmlspecialchars($db_error) ?></code>
      </p>
      <div style="background: #fff; padding: 12px; border-radius: 12px; font-size: 0.8rem; width: 100%; border: 1px solid #fecaca;">
        <strong>Cara Mengatasi:</strong><br>
        1. Buka phpMyAdmin Anda.<br>
        2. Impor file <code>db_keuangan.sql</code> yang berada di root proyek ini.<br>
        3. Refresh halaman ini.
      </div>
    </div>
  </div>
  <?php exit; ?>
<?php endif; ?>
