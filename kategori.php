<?php
// kategori.php
require_once __DIR__ . '/config/database.php';
checkAuth();

$pageTitle = "Kelola Kategori";
require_once __DIR__ . '/includes/header.php';

$user_id = getUserId();
$tab = $_GET['tab'] ?? 'pengeluaran';

// Ambil data kategori (Gabungkan kategori global id_user IS NULL & kategori privat user)
$stmt = $pdo->prepare("
    SELECT k.*, COUNT(t.id) as total_tx 
    FROM kategori k 
    LEFT JOIN transaksi t ON k.id = t.id_kategori AND t.id_user = ?
    WHERE (k.id_user IS NULL OR k.id_user = ?) AND k.tipe = ? 
    GROUP BY k.id 
    ORDER BY k.nama_kategori ASC
");
$stmt->execute([$user_id, $user_id, $tab]);
$categories_list = $stmt->fetchAll();

$preset_icons = [
  'bi-wallet2', 'bi-briefcase', 'bi-graph-up-arrow', 'bi-gift',
  'bi-cup-hot', 'bi-cart3', 'bi-fuel-pump', 'bi-lightning-charge',
  'bi-controller', 'bi-heart-pulse', 'bi-journal-bookmark', 'bi-house-door',
  'bi-piggy-bank', 'bi-car-front', 'bi-bag-check', 'bi-three-dots'
];
?>

<!-- Distinct Light Header for Category Page (BuildWithAngga Form Style) -->
<div class="page-light-header">
  <div class="header-nav-row">
    <a href="index.php" class="back-btn"><i class="bi bi-chevron-left"></i></a>
    <h2 class="page-nav-title">Category Management</h2>
    <button class="icon-link-btn js-open-cat-modal" style="border: none; cursor: pointer; background: transparent; font-size: 1.2rem;" title="Tambah Kategori">
      <i class="bi bi-plus-circle-fill" style="color: var(--blue-primary);"></i>
    </button>
  </div>
  <p class="page-nav-sub">Manage & organize your expense & income categories</p>

  <!-- Segmented Tab Switcher (Pengeluaran vs Pemasukan) -->
  <div class="type-toggle" style="margin-top: 14px; margin-bottom: 0; background: #ffffff; border: 1px solid var(--border-light);">
    <a href="kategori.php?tab=pengeluaran" class="type-btn pengeluaran <?= ($tab === 'pengeluaran') ? 'active' : '' ?>" style="text-decoration: none; display: block;">
      Pengeluaran
    </a>
    <a href="kategori.php?tab=pemasukan" class="type-btn pemasukan <?= ($tab === 'pemasukan') ? 'active' : '' ?>" style="text-decoration: none; display: block;">
      Pemasukan
    </a>
  </div>
</div>

<div class="content-area" style="padding-top: 16px;">

  <!-- Notifications -->
  <?php if (isset($_GET['status'])): ?>
    <?php if ($_GET['status'] === 'success_add'): ?>
      <div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> Kategori berhasil ditambahkan.</div>
    <?php elseif ($_GET['status'] === 'success_edit'): ?>
      <div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> Kategori berhasil diperbarui.</div>
    <?php elseif ($_GET['status'] === 'success_delete'): ?>
      <div class="alert alert-success"><i class="bi bi-trash-fill"></i> Kategori berhasil dihapus.</div>
    <?php elseif ($_GET['status'] === 'error_used'): ?>
      <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill"></i> Kategori tidak dapat dihapus karena masih digunakan dalam transaksi.</div>
    <?php endif; ?>
  <?php endif; ?>

  <!-- Section Label -->
  <div class="section-label">
    <span><?= strtoupper($tab) ?> CATEGORIES</span>
    <a href="#" class="js-open-cat-modal">+ Add New</a>
  </div>

  <div class="category-grid-2col">
    <?php foreach ($categories_list as $cat): ?>
      <div class="category-card-item">
        <div class="tx-icon-box" style="background-color: <?= $cat['warna'] ?>15; color: <?= $cat['warna'] ?>; width: 38px; height: 38px; font-size: 1.1rem;">
          <i class="bi <?= htmlspecialchars($cat['ikon']) ?>"></i>
        </div>
        <div class="cat-item-info">
          <h5><?= htmlspecialchars($cat['nama_kategori']) ?></h5>
          <span><?= $cat['total_tx'] ?> Transaksi</span>
        </div>
        <?php if ($cat['id_user'] !== NULL): ?>
          <div style="display: flex; flex-direction: column; gap: 2px;">
            <button class="btn-sm-action js-edit-cat"
              data-id="<?= $cat['id'] ?>"
              data-nama="<?= htmlspecialchars($cat['nama_kategori']) ?>"
              data-tipe="<?= $cat['tipe'] ?>"
              data-ikon="<?= htmlspecialchars($cat['ikon']) ?>"
              data-warna="<?= $cat['warna'] ?>"
              title="Edit">
              <i class="bi bi-pencil-square"></i>
            </button>
            <button class="btn-sm-action del" onclick="confirmDelete('proses_kategori.php?aksi=hapus&id=<?= $cat['id'] ?>', '<?= htmlspecialchars($cat['nama_kategori']) ?>')" title="Hapus">
              <i class="bi bi-trash"></i>
            </button>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>

</div>

<!-- Modal Tambah / Edit Kategori Bottom Sheet -->
<div class="modal-overlay" id="catModal">
  <div class="modal-sheet">
    <div class="modal-handle-bar"></div>
    <div class="modal-header">
      <h3 class="modal-title" id="catModalTitle">Tambah Kategori Baru</h3>
      <button class="modal-close js-close-cat">&times;</button>
    </div>
    
    <form id="catForm" action="proses_kategori.php?aksi=tambah" method="POST">
      <input type="hidden" name="id" id="cat_id">

      <div class="form-group">
        <label class="form-label">Tipe Transaksi</label>
        <select name="tipe" id="cat_tipe" class="form-select" required>
          <option value="pengeluaran" <?= ($tab === 'pengeluaran') ? 'selected' : '' ?>>Pengeluaran</option>
          <option value="pemasukan" <?= ($tab === 'pemasukan') ? 'selected' : '' ?>>Pemasukan</option>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label">Nama Kategori</label>
        <input type="text" name="nama_kategori" id="cat_nama" class="form-control" placeholder="Contoh: Zakat, Pulsa, Internet" required>
      </div>

      <div class="form-group">
        <label class="form-label">Pilih Ikon</label>
        <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-top: 6px;">
          <?php foreach ($preset_icons as $ic): ?>
            <label style="cursor: pointer;">
              <input type="radio" name="ikon" value="<?= $ic ?>" class="cat-icon-radio" style="display:none;" required>
              <span class="icon-picker-item" style="display: inline-flex; width: 36px; height: 36px; border: 1px solid var(--border-light); border-radius: 10px; align-items: center; justify-content: center; font-size: 1.1rem; color: var(--text-dark);">
                <i class="bi <?= $ic ?>"></i>
              </span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Warna Label</label>
        <input type="color" name="warna" id="cat_warna" class="form-control" value="#0047cc" style="height: 42px; padding: 4px; cursor: pointer;">
      </div>

      <div style="display: flex; gap: 10px; margin-top: 20px;">
        <button type="button" class="btn btn-outline js-close-cat">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Kategori</button>
      </div>
    </form>
  </div>
</div>

<style>
.cat-icon-radio:checked + .icon-picker-item {
  background: var(--blue-soft);
  border-color: var(--blue-primary) !important;
  color: var(--blue-primary);
  box-shadow: 0 0 0 2px var(--blue-light);
}
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const catModal = document.getElementById('catModal');
  const catForm = document.getElementById('catForm');
  const catModalTitle = document.getElementById('catModalTitle');
  const openBtns = document.querySelectorAll('.js-open-cat-modal');
  const closeBtns = document.querySelectorAll('.js-close-cat');
  const editBtns = document.querySelectorAll('.js-edit-cat');

  openBtns.forEach(b => b.addEventListener('click', () => {
    catForm.action = 'proses_kategori.php?aksi=tambah';
    catModalTitle.innerText = 'Tambah Kategori Baru';
    catForm.reset();
    document.getElementById('cat_id').value = '';
    catModal.classList.add('active');
  }));

  editBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      catForm.action = 'proses_kategori.php?aksi=edit';
      catModalTitle.innerText = 'Edit Kategori';
      document.getElementById('cat_id').value = btn.dataset.id;
      document.getElementById('cat_nama').value = btn.dataset.nama;
      document.getElementById('cat_tipe').value = btn.dataset.tipe;
      document.getElementById('cat_warna').value = btn.dataset.warna;

      const radios = catForm.querySelectorAll('input[name="ikon"]');
      radios.forEach(r => {
        if (r.value === btn.dataset.ikon) r.checked = true;
      });

      catModal.classList.add('active');
    });
  });

  closeBtns.forEach(b => b.addEventListener('click', () => catModal.classList.remove('active')));
});
</script>

<?php 
require_once __DIR__ . '/includes/navbar.php';
require_once __DIR__ . '/includes/footer.php'; 
?>
