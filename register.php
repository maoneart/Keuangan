<?php
// register.php
require_once __DIR__ . '/config/database.php';

// Jika sudah login, lempar ke beranda
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = sanitize($_POST['nama'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $re_password = $_POST['re_password'] ?? '';

    if (!empty($nama) && !empty($email) && !empty($password)) {
        if ($password !== $re_password) {
            $error = 'Konfirmasi password tidak cocok!';
        } else {
            // Cek apakah email sudah terdaftar
            $stmt_check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt_check->execute([$email]);

            if ($stmt_check->fetch()) {
                $error = 'Email ini sudah terdaftar. Silakan login!';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (nama, email, password) VALUES (?, ?, ?)");
                $stmt->execute([$nama, $email, $hash]);

                $user_id = $pdo->lastInsertId();

                // Auto login
                $_SESSION['user_id'] = $user_id;
                $_SESSION['user_name'] = $nama;
                $_SESSION['user_email'] = $email;

                header('Location: index.php?status=welcome');
                exit;
            }
        }
    } else {
        $error = 'Silakan lengkapi semua kolom pendaftaran.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
  <title>Daftar Akun - MaoneArt Keuangan</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="desktop-bg-wrapper">
  <div class="app-container" style="display: flex; flex-direction: column; justify-content: center; padding-bottom: 0;">
    
    <div style="padding: 30px 24px;">
      <!-- Logo Header -->
      <div style="text-align: center; margin-bottom: 28px;">
        <div style="width: 56px; height: 56px; border-radius: 18px; background: linear-gradient(145deg, #002680 0%, #0047cc 60%, #0056fb 100%); display: inline-flex; align-items: center; justify-content: center; color: #ffffff; font-size: 1.6rem; box-shadow: 0 10px 24px rgba(0, 71, 204, 0.3); margin-bottom: 10px;">
          <i class="bi bi-wallet2"></i>
        </div>
        <h2 style="font-size: 1.5rem; font-weight: 800; color: var(--text-dark); margin-bottom: 4px;">Daftar Akun Baru</h2>
        <p style="font-size: 0.82rem; color: var(--text-muted); font-weight: 500;">Mulai kelola keuangan Anda bersama MaoneArt</p>
      </div>

      <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form action="register.php" method="POST">
        <div class="form-group">
          <label class="form-label">Full Name</label>
          <input type="text" name="nama" class="form-control" placeholder="Contoh: Alexander Hawkins" required value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>">
        </div>

        <div class="form-group">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" class="form-control" placeholder="derderlaxy@example.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>

        <div class="form-group">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" placeholder="••••••••••••" required>
        </div>

        <div class="form-group">
          <label class="form-label">Re-type Password</label>
          <input type="password" name="re_password" class="form-control" placeholder="••••••••••••" required>
        </div>

        <button type="submit" class="btn btn-primary" style="margin-top: 10px; padding: 14px;">
          Sign Up
        </button>
      </form>

      <div style="text-align: center; margin-top: 24px; font-size: 0.85rem; color: var(--text-muted); font-weight: 600;">
        Already Have Account? <a href="login.php" style="color: var(--blue-primary); text-decoration: none; font-weight: 800;">Sign In</a>
      </div>

    </div>

  </div>
</div>

</body>
</html>
