<?php
// profile.php
require_once __DIR__ . '/config/database.php';
checkAuth();

$pageTitle = "Profil Saya";
require_once __DIR__ . '/includes/header.php';

$user_id = getUserId();
$stmt_u = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt_u->execute([$user_id]);
$user = $stmt_u->fetch();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = sanitize($_POST['nama'] ?? '');
    $new_pass = $_POST['new_password'] ?? '';

    if (!empty($nama)) {
        if (!empty($new_pass)) {
            $hash = password_hash($new_pass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET nama = ?, password = ? WHERE id = ?");
            $stmt->execute([$nama, $hash, $user_id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET nama = ? WHERE id = ?");
            $stmt->execute([$nama, $user_id]);
        }

        $_SESSION['user_name'] = $nama;
        $user['nama'] = $nama;
        $success = 'Profil berhasil diperbarui!';
    } else {
        $error = 'Nama tidak boleh kosong.';
    }
}

// User Stats
$stmt_cnt_tx = $pdo->prepare("SELECT COUNT(*) FROM transaksi WHERE id_user = ?");
$stmt_cnt_tx->execute([$user_id]);
$count_tx = $stmt_cnt_tx->fetchColumn();

$stmt_cnt_hut = $pdo->prepare("SELECT COUNT(*) FROM hutang WHERE id_user = ?");
$stmt_cnt_hut->execute([$user_id]);
$count_hut = $stmt_cnt_hut->fetchColumn();

$stmt_cnt_tab = $pdo->prepare("SELECT COUNT(*) FROM tabungan WHERE id_user = ?");
$stmt_cnt_tab->execute([$user_id]);
$count_tab = $stmt_cnt_tab->fetchColumn();
?>

<!-- Light Header for Profile Page -->
<div class="page-light-header">
  <div class="header-nav-row">
    <a href="index.php" class="back-btn"><i class="bi bi-chevron-left"></i></a>
    <h2 class="page-nav-title">User Profile</h2>
    <a href="logout.php" class="icon-link-btn" style="background: var(--red-soft); color: var(--red-main);" title="Keluar / Sign Out">
      <i class="bi bi-box-arrow-right"></i>
    </a>
  </div>
  <p class="page-nav-sub">Manage your account & credentials</p>
</div>

<div class="content-area" style="padding-top: 16px;">

  <!-- User Card Header -->
  <div class="card-box" style="text-align: center; padding: 24px 16px;">
    <div style="width: 72px; height: 72px; border-radius: 50%; background: var(--blue-soft); border: 3px solid var(--blue-primary); display: inline-flex; align-items: center; justify-content: center; font-size: 2.2rem; color: var(--blue-primary); margin-bottom: 10px; box-shadow: var(--shadow-card);">
      <i class="bi bi-person-fill"></i>
    </div>
    <h3 style="font-size: 1.2rem; font-weight: 800; color: var(--text-dark); margin-bottom: 2px;">
      <?= htmlspecialchars($user['nama']) ?>
    </h3>
    <p style="font-size: 0.8rem; color: var(--text-muted); font-weight: 500; margin-bottom: 14px;">
      <?= htmlspecialchars($user['email']) ?>
    </p>
    <div style="font-size: 0.72rem; color: var(--text-muted); background: #f8fafc; display: inline-block; padding: 4px 12px; border-radius: 20px; border: 1px solid var(--border-light);">
      Member since <?= formatTanggal($user['created_at']) ?>
    </div>
  </div>

  <!-- User Quick Stats Grid -->
  <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 18px;">
    <div class="card-box" style="margin-bottom: 0; padding: 12px 8px; text-align: center;">
      <div style="font-size: 1.15rem; font-weight: 800; color: var(--blue-primary);"><?= $count_tx ?></div>
      <div style="font-size: 0.68rem; color: var(--text-muted); font-weight: 700; text-transform: uppercase;">Transaksi</div>
    </div>
    <div class="card-box" style="margin-bottom: 0; padding: 12px 8px; text-align: center;">
      <div style="font-size: 1.15rem; font-weight: 800; color: var(--red-main);"><?= $count_hut ?></div>
      <div style="font-size: 0.68rem; color: var(--text-muted); font-weight: 700; text-transform: uppercase;">Hutang</div>
    </div>
    <div class="card-box" style="margin-bottom: 0; padding: 12px 8px; text-align: center;">
      <div style="font-size: 1.15rem; font-weight: 800; color: var(--green-main);"><?= $count_tab ?></div>
      <div style="font-size: 0.68rem; color: var(--text-muted); font-weight: 700; text-transform: uppercase;">Tabungan</div>
    </div>
  </div>

  <!-- About App Link Card -->
  <a href="about.php" class="card-box" style="display: flex; justify-content: space-between; align-items: center; text-decoration: none; padding: 14px 16px; margin-bottom: 18px;">
    <div style="display: flex; align-items: center; gap: 12px;">
      <div style="width: 36px; height: 36px; border-radius: 10px; background: var(--blue-soft); color: var(--blue-primary); display: flex; align-items: center; justify-content: center; font-size: 1.1rem;">
        <i class="bi bi-info-circle-fill"></i>
      </div>
      <div>
        <div style="font-size: 0.88rem; font-weight: 800; color: var(--text-dark);">About Application</div>
        <div style="font-size: 0.72rem; color: var(--text-muted);">App version, features & system info</div>
      </div>
    </div>
    <i class="bi bi-chevron-right" style="color: var(--text-muted); font-weight: 700;"></i>
  </a>

  <!-- Notifications -->
  <?php if (!empty($success)): ?>
    <div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($success) ?></div>
  <?php endif; ?>
  <?php if (!empty($error)): ?>
    <div class="alert alert-danger"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <!-- Edit Profile Form Card -->
  <div class="card-box">
    <div style="font-size: 0.85rem; font-weight: 800; color: var(--text-dark); margin-bottom: 14px;">
      Edit Profile Credentials
    </div>

    <form action="profile.php" method="POST">
      <div class="form-group">
        <label class="form-label">Full Name</label>
        <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($user['nama']) ?>" required>
      </div>

      <div class="form-group">
        <label class="form-label">Email Address (Read-only)</label>
        <input type="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" readonly style="background: #f1f5f9; color: var(--text-muted);">
      </div>

      <div class="form-group">
        <label class="form-label">New Password (Biarkan kosong jika tidak diubah)</label>
        <input type="password" name="new_password" class="form-control" placeholder="••••••••••••">
      </div>

      <button type="submit" class="btn btn-primary" style="margin-top: 10px;">
        Simpan Perubahan
      </button>
    </form>
  </div>

  <!-- Sign Out Button -->
  <div style="margin-top: 20px; margin-bottom: 24px;">
    <a href="logout.php" class="btn btn-outline" style="color: var(--red-main); border-color: var(--red-soft); text-decoration: none;">
      <i class="bi bi-box-arrow-right"></i> Sign Out / Keluar Akun
    </a>
  </div>

</div>

<?php 
require_once __DIR__ . '/includes/navbar.php';
require_once __DIR__ . '/includes/footer.php'; 
?>
