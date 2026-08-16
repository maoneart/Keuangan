<?php
// login.php
require_once __DIR__ . '/config/database.php';

// Jika sudah login, lempar ke beranda
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!empty($email) && !empty($password)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['nama'];
            $_SESSION['user_email'] = $user['email'];
            
            header('Location: index.php');
            exit;
        } else {
            $error = 'Email atau password salah!';
        }
    } else {
        $error = 'Silakan isi email dan password.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
  <title>Sign In - PayWallet Keuangan</title>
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
      <div style="text-align: center; margin-bottom: 32px;">
        <div style="width: 60px; height: 60px; border-radius: 20px; background: linear-gradient(145deg, #002d9c 0%, #0047cc 60%, #0056fb 100%); display: inline-flex; align-items: center; justify-content: center; color: #ffffff; font-size: 1.8rem; box-shadow: 0 10px 24px rgba(0, 71, 204, 0.3); margin-bottom: 12px;">
          <i class="bi bi-wallet2"></i>
        </div>
        <h2 style="font-size: 1.6rem; font-weight: 800; color: var(--text-dark); margin-bottom: 4px;">Welcome Back!</h2>
        <p style="font-size: 0.85rem; color: var(--text-muted); font-weight: 500;">Sign in to continue managing your finances</p>
      </div>

      <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form action="login.php" method="POST">
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" class="form-control" placeholder="example@domain.com" required autocomplete="off" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>

        <div class="form-group">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" placeholder="••••••••" required>
        </div>

        <button type="submit" class="btn btn-primary" style="margin-top: 10px; padding: 14px;">
          Sign In
        </button>
      </form>

      <div style="text-align: center; margin-top: 24px; font-size: 0.85rem; color: var(--text-muted); font-weight: 600;">
        Don't have an account? <a href="register.php" style="color: var(--blue-primary); text-decoration: none; font-weight: 800;">Sign Up</a>
      </div>

      <!-- Quick Demo Account Hint -->
      <div style="background: var(--blue-soft); border: 1px solid var(--blue-light); padding: 12px; border-radius: var(--radius-sm); margin-top: 24px; text-align: center; font-size: 0.78rem; color: var(--blue-primary);">
        <strong>Demo Account:</strong><br>
        Email: <code>user@demo.com</code> &bull; Pass: <code>123456</code>
      </div>

    </div>

  </div>
</div>

</body>
</html>
