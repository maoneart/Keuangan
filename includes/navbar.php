<?php
// includes/navbar.php
$current_page = basename($_SERVER['PHP_SELF']);
$navbar_user_id = getUserId();

// Ambil kategori untuk modal (Hanya milik user ini dan kategori global)
$stmt_cat = $pdo->prepare("SELECT * FROM kategori WHERE id_user IS NULL OR id_user = ? ORDER BY nama_kategori ASC");
$stmt_cat->execute([$navbar_user_id]);
$all_categories = $stmt_cat->fetchAll();
?>

<!-- Bottom Navigation Bar (5 Utama: Beranda, Transaksi, Chat AI, Laporan, Pengaturan) -->
<nav class="dock-nav">
  <a href="index.php" class="dock-item <?= ($current_page == 'index.php') ? 'active' : '' ?>">
    <i class="bi bi-house-door<?= ($current_page == 'index.php') ? '-fill' : '' ?>"></i>
    <span>Beranda</span>
  </a>

  <a href="transaksi.php" class="dock-item <?= ($current_page == 'transaksi.php') ? 'active' : '' ?>">
    <i class="bi bi-receipt<?= ($current_page == 'transaksi.php') ? '-cutoff' : '' ?>"></i>
    <span>Transaksi</span>
  </a>

  <a href="ai_chat.php" class="dock-item ai-item <?= ($current_page == 'ai_chat.php') ? 'active' : '' ?>">
    <i class="bi bi-stars"></i>
    <span>Chat AI</span>
  </a>

  <a href="laporan.php" class="dock-item <?= ($current_page == 'laporan.php') ? 'active' : '' ?>">
    <i class="bi bi-bar-chart<?= ($current_page == 'laporan.php') ? '-fill' : '' ?>"></i>
    <span>Laporan</span>
  </a>

  <a href="profile.php" class="dock-item <?= ($current_page == 'profile.php' || $current_page == 'about.php') ? 'active' : '' ?>">
    <i class="bi bi-gear<?= ($current_page == 'profile.php' || $current_page == 'about.php') ? '-fill' : '' ?>"></i>
    <span>Pengaturan</span>
  </a>
</nav>

<!-- Modal Input Transaksi Bottom Sheet -->
<div class="modal-overlay" id="transactionModal">
  <div class="modal-sheet">
    <div class="modal-handle-bar"></div>
    <div class="modal-header">
      <h3 class="modal-title">Tambah Transaksi</h3>
      <button class="modal-close js-close-modal">&times;</button>
    </div>
    
    <form action="proses_transaksi.php?aksi=tambah" method="POST">
      <input type="hidden" name="tipe" id="modal_tipe" value="pengeluaran">
      
      <!-- Type Toggle -->
      <div class="type-toggle">
        <button type="button" class="type-btn type-btn-toggle pengeluaran active" data-value="pengeluaran">
          <i class="bi bi-arrow-down-circle-fill"></i> Pengeluaran
        </button>
        <button type="button" class="type-btn type-btn-toggle pemasukan" data-value="pemasukan">
          <i class="bi bi-arrow-up-circle-fill"></i> Pemasukan
        </button>
      </div>

      <div class="form-group">
        <label class="form-label">Jumlah (Rp)</label>
        <input type="text" name="jumlah" class="form-control js-currency" placeholder="0" required autocomplete="off" style="font-size: 1.15rem; font-weight: 800;">
      </div>

      <div class="form-group">
        <label class="form-label">Kategori</label>
        <select name="id_kategori" id="modal_id_kategori" class="form-select" required>
          <?php foreach ($all_categories as $cat): ?>
            <option value="<?= $cat['id'] ?>" data-tipe="<?= $cat['tipe'] ?>">
              <?= htmlspecialchars($cat['nama_kategori']) ?> (<?= ucfirst($cat['tipe']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label">Tanggal</label>
        <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
      </div>

      <div class="form-group">
        <label class="form-label">Keterangan / Catatan</label>
        <input type="text" name="keterangan" class="form-control" placeholder="Contoh: Makan siang, Gaji, dll">
      </div>

      <div style="display: flex; gap: 10px; margin-top: 20px;">
        <button type="button" class="btn btn-outline js-close-modal">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Transaksi</button>
      </div>
    </form>
  </div>
</div>
