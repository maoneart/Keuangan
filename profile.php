<?php
// profile.php
require_once __DIR__ . '/config/database.php';
checkAuth();

$pageTitle = "Pengaturan & Akun";
require_once __DIR__ . '/includes/header.php';

$user_id = getUserId();
$stmt_u = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt_u->execute([$user_id]);
$user = $stmt_u->fetch();

$success = '';
$error = '';

// Ambil Gemini API Key dari app_settings
$stmt_k = $pdo->query("SELECT key_value FROM app_settings WHERE key_name = 'gemini_api_key' LIMIT 1");
$gemini_key = $stmt_k ? $stmt_k->fetchColumn() : '';
if ($gemini_key === false) $gemini_key = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'edit_profile';

    if ($action === 'save_api_key') {
        $key_val = trim($_POST['gemini_api_key'] ?? '');
        $stmt_save = $pdo->prepare("INSERT INTO app_settings (key_name, key_value) VALUES ('gemini_api_key', ?) ON DUPLICATE KEY UPDATE key_value = VALUES(key_value)");
        $stmt_save->execute([$key_val]);
        $gemini_key = $key_val;
        $success = 'Gemini AI API Key berhasil disimpan ke database!';
    } elseif ($action === 'edit_profile') {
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
            $success = 'Profil pengguna berhasil diperbarui!';
        } else {
            $error = 'Nama tidak boleh kosong.';
        }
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
    <h2 class="page-nav-title">Pengaturan & Akun</h2>
    <a href="logout.php" class="icon-link-btn" style="background: var(--red-soft); color: var(--red-main);" title="Keluar / Sign Out">
      <i class="bi bi-box-arrow-right"></i>
    </a>
  </div>
  <p class="page-nav-sub">Kelola akun, Gemini API Key, laporan & reset data</p>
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
      Terdaftar sejak <?= formatTanggal($user['created_at']) ?>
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

  <!-- Notifications -->
  <?php if (!empty($success)): ?>
    <div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($success) ?></div>
  <?php endif; ?>
  <?php if (!empty($error)): ?>
    <div class="alert alert-danger"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <!-- Gemini AI API Key Setting Card -->
  <div class="card-box" style="margin-bottom: 18px;">
    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 10px;">
      <i class="bi bi-robot" style="color: var(--blue-primary); font-size: 1.2rem;"></i>
      <div style="font-size: 0.88rem; font-weight: 800; color: var(--text-dark);">
        Integrasi Google Gemini AI
      </div>
    </div>
    <p style="font-size: 0.74rem; color: var(--text-muted); margin-bottom: 12px; line-height: 1.4;">
      Digunakan untuk asisten pintar AI di aplikasi Android & sinkronisasi otomatis. Tersimpan di database phpMyAdmin (`app_settings`).
    </p>

    <form action="profile.php" method="POST">
      <input type="hidden" name="action" value="save_api_key">
      <div class="form-group" style="margin-bottom: 10px;">
        <label class="form-label" style="font-size: 0.75rem;">Gemini API Key</label>
        <input type="text" name="gemini_api_key" class="form-control" value="<?= htmlspecialchars($gemini_key) ?>" placeholder="AIzaSy..." style="font-family: monospace; font-size: 0.8rem;">
      </div>
      <button type="submit" class="btn btn-primary" style="padding: 10px 16px; font-size: 0.8rem;">
        <i class="bi bi-key-fill"></i> Simpan API Key
      </button>
    </form>
  </div>

  <!-- Cloud API & Database Setting Card -->
  <div class="card-box" style="margin-bottom: 18px;">
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px;">
      <div style="display: flex; align-items: center; gap: 8px;">
        <i class="bi bi-cloud-check-fill" style="color: #059669; font-size: 1.25rem;"></i>
        <div style="font-size: 0.88rem; font-weight: 800; color: var(--text-dark);">
          Cloud Database & REST API
        </div>
      </div>
      <span style="font-size: 0.68rem; font-weight: 700; background: #ecfdf5; color: #059669; padding: 2px 8px; border-radius: 999px; border: 1px solid #a7f3d0;">
        ONLINE
      </span>
    </div>
    <p style="font-size: 0.74rem; color: var(--text-muted); margin-bottom: 12px; line-height: 1.4;">
      Database MySQL terhubung di cloud server <b>JagoanHosting</b> (<code style="font-size: 0.72rem; color: #059669;">maonear1_keuangan</code>) dengan endpoint REST API aktif 24/7.
    </p>
    <div style="background: #f8fafc; border: 1px solid var(--border-light); border-radius: 8px; padding: 10px; margin-bottom: 12px;">
      <div style="font-size: 0.68rem; color: var(--text-muted); margin-bottom: 3px; font-weight: 600;">ENDPOINT URL</div>
      <div style="font-family: monospace; font-size: 0.75rem; color: var(--blue-primary); word-break: break-all; font-weight: 700;">
        https://api.maoneart.my.id/keuangan/
      </div>
    </div>
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
      <button type="button" id="btnTestCloudApi" class="btn btn-outline" style="padding: 9px 12px; font-size: 0.75rem; color: #059669; border-color: #059669; background: #ffffff;">
        <i class="bi bi-broadcast-pin"></i> Tes Cloud API
      </button>
      <a href="https://api.maoneart.my.id/keuangan/" target="_blank" class="btn btn-outline" style="padding: 9px 12px; font-size: 0.75rem; color: var(--blue-primary); border-color: var(--blue-primary); text-decoration: none; text-align: center; background: #ffffff; display: flex; align-items: center; justify-content: center; gap: 4px;">
        <i class="bi bi-box-arrow-up-right"></i> Buka API Docs
      </a>
    </div>
  </div>

  <!-- Quick Menu Links -->
  <div class="card-box" style="padding: 6px 16px; margin-bottom: 18px;">
    <a href="laporan.php" style="display: flex; justify-content: space-between; align-items: center; text-decoration: none; padding: 12px 0; border-bottom: 1px solid var(--border-light);">
      <div style="display: flex; align-items: center; gap: 10px;">
        <div style="width: 32px; height: 32px; border-radius: 8px; background: var(--blue-soft); color: var(--blue-primary); display: flex; align-items: center; justify-content: center;">
          <i class="bi bi-pie-chart-fill"></i>
        </div>
        <div style="font-size: 0.84rem; font-weight: 700; color: var(--text-dark);">Laporan & Analitik Kas</div>
      </div>
      <i class="bi bi-chevron-right" style="color: var(--text-muted); font-size: 0.85rem;"></i>
    </a>

    <a href="kategori.php" style="display: flex; justify-content: space-between; align-items: center; text-decoration: none; padding: 12px 0; border-bottom: 1px solid var(--border-light);">
      <div style="display: flex; align-items: center; gap: 10px;">
        <div style="width: 32px; height: 32px; border-radius: 8px; background: var(--green-soft); color: var(--green-main); display: flex; align-items: center; justify-content: center;">
          <i class="bi bi-tags-fill"></i>
        </div>
        <div style="font-size: 0.84rem; font-weight: 700; color: var(--text-dark);">Kelola Kategori Transaksi</div>
      </div>
      <i class="bi bi-chevron-right" style="color: var(--text-muted); font-size: 0.85rem;"></i>
    </a>

    <a href="about.php" style="display: flex; justify-content: space-between; align-items: center; text-decoration: none; padding: 12px 0;">
      <div style="display: flex; align-items: center; gap: 10px;">
        <div style="width: 32px; height: 32px; border-radius: 8px; background: var(--blue-light); color: var(--blue-accent); display: flex; align-items: center; justify-content: center;">
          <i class="bi bi-info-circle-fill"></i>
        </div>
        <div style="font-size: 0.84rem; font-weight: 700; color: var(--text-dark);">Tentang MaoneArt Keuangan</div>
      </div>
      <i class="bi bi-chevron-right" style="color: var(--text-muted); font-size: 0.85rem;"></i>
    </a>
  </div>

  <!-- Edit Profile Form Card -->
  <div class="card-box" style="margin-bottom: 18px;">
    <div style="font-size: 0.85rem; font-weight: 800; color: var(--text-dark); margin-bottom: 14px;">
      Edit Akun & Profil
    </div>

    <form action="profile.php" method="POST">
      <input type="hidden" name="action" value="edit_profile">
      <div class="form-group">
        <label class="form-label">Nama Lengkap</label>
        <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($user['nama']) ?>" required>
      </div>

      <div class="form-group">
        <label class="form-label">Alamat Email (Read-only)</label>
        <input type="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" readonly style="background: #f1f5f9; color: var(--text-muted);">
      </div>

      <div class="form-group">
        <label class="form-label">Password Baru (Biarkan kosong jika tidak diubah)</label>
        <input type="password" name="new_password" class="form-control" placeholder="••••••••••••">
      </div>

      <button type="submit" class="btn btn-primary" style="margin-top: 10px;">
        Simpan Profil
      </button>
    </form>
  </div>

  <!-- Reset Database Card (Danger Zone) -->
  <div class="card-box" style="border: 1px solid #fecaca; background: #fff5f5; margin-bottom: 24px;">
    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
      <i class="bi bi-exclamation-triangle-fill" style="color: var(--red-main); font-size: 1.1rem;"></i>
      <div style="font-size: 0.85rem; font-weight: 800; color: var(--red-main);">
        Zona Berbahaya (Reset Data)
      </div>
    </div>
    <p style="font-size: 0.74rem; color: #7f1d1d; margin-bottom: 14px; line-height: 1.4;">
      Mengosongkan seluruh data transaksi, hutang piutang, dan tabungan di database phpMyAdmin. Kategori dan API Key akan tetap tersimpan aman.
    </p>

    <button type="button" id="btnTriggerResetWeb" class="btn btn-outline" style="color: var(--red-main); border-color: var(--red-main); background: #ffffff; width: 100%;">
      <i class="bi bi-trash3-fill"></i> Kosongkan Seluruh Data (Reset)
    </button>
  </div>

  <!-- Sign Out Button -->
  <div style="margin-bottom: 24px;">
    <a href="logout.php" class="btn btn-outline" style="color: var(--text-muted); border-color: var(--border-light); text-decoration: none;">
      <i class="bi bi-box-arrow-right"></i> Sign Out / Keluar Akun
    </a>
  </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const btnReset = document.getElementById('btnTriggerResetWeb');
  if (btnReset) {
    btnReset.addEventListener('click', () => {
      showConfirmModal({
        title: 'Kosongkan Seluruh Data?',
        message: 'Seluruh data catatan transaksi, hutang piutang, dan tabungan di database phpMyAdmin akan di-reset dari nol (0).\n\nKategori dan pengaturan API Key akan tetap tersimpan.',
        confirmText: 'Ya, Kosongkan',
        cancelText: 'Batal',
        isDanger: true,
        icon: 'bi-trash3-fill',
        onConfirm: async () => {
          try {
            const res = await fetch('api/reset.php', { method: 'POST' });
            const data = await res.json();
            if (data.status === 'success') {
              showAlertModal({
                title: 'Berhasil Direset!',
                message: 'Seluruh data transaksi dan catatan keuangan telah dibersihkan ke 0. 🧹',
                type: 'success',
                onClose: () => { window.location.reload(); }
              });
            } else {
              showAlertModal({
                title: 'Gagal Mereset',
                message: data.message || 'Terjadi kesalahan saat mereset database.',
                type: 'error'
              });
            }
          } catch (err) {
            showAlertModal({
              title: 'Error Koneksi',
              message: 'Tidak dapat terhubung ke endpoint reset: ' + err,
              type: 'error'
            });
          }
        }
      });
    });
  const btnTestCloud = document.getElementById('btnTestCloudApi');
  if (btnTestCloud) {
    btnTestCloud.addEventListener('click', async () => {
      btnTestCloud.disabled = true;
      btnTestCloud.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Menghubungkan...';
      try {
        const res = await fetch('https://api.maoneart.my.id/keuangan/status.php');
        const data = await res.json();
        if (data.status === 'connected') {
          showAlertModal({
            title: 'Cloud Database Terhubung!',
            message: `Koneksi ke server JagoanHosting berhasil!\n\n` +
                     `• Status: Online 24/7\n` +
                     `• Database: ${data.database}\n` +
                     `• Transaksi: ${data.counts.transaksi}\n` +
                     `• Hutang: ${data.counts.hutang}\n` +
                     `• Tabungan: ${data.counts.tabungan}\n` +
                     `• Kategori: ${data.counts.kategori}\n` +
                     `• Waktu Server: ${data.server_time}`,
            type: 'success'
          });
        } else {
          showAlertModal({
            title: 'Respon Cloud Bermasalah',
            message: data.message || 'Server merespon tetapi status tidak connected.',
            type: 'warning'
          });
        }
      } catch (err) {
        showAlertModal({
          title: 'Koneksi Cloud Gagal',
          message: 'Gagal terhubung ke https://api.maoneart.my.id/keuangan/status.php: ' + err.message,
          type: 'error'
        });
      } finally {
        btnTestCloud.disabled = false;
        btnTestCloud.innerHTML = '<i class="bi bi-broadcast-pin"></i> Tes Cloud API';
      }
    });
  }
});
</script>

<?php 
require_once __DIR__ . '/includes/navbar.php';
require_once __DIR__ . '/includes/footer.php'; 
?>
