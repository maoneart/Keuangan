<?php
// transaksi.php
require_once __DIR__ . '/config/database.php';
checkAuth();

$pageTitle = "Daftar Transaksi";
require_once __DIR__ . '/includes/header.php';

$user_id = getUserId();
$tipe = $_GET['tipe'] ?? '';
$kategori = $_GET['kategori'] ?? '';
$q = trim($_GET['q'] ?? '');
$periode = $_GET['periode'] ?? 'all';

// Build SQL query
$sql = "SELECT t.*, k.nama_kategori, k.ikon, k.warna 
        FROM transaksi t 
        JOIN kategori k ON t.id_kategori = k.id 
        WHERE t.id_user = ?";
$params = [$user_id];

if (!empty($tipe)) {
    $sql .= " AND t.tipe = ?";
    $params[] = $tipe;
}

if (!empty($kategori)) {
    $sql .= " AND t.id_kategori = ?";
    $params[] = $kategori;
}

if (!empty($q)) {
    $sql .= " AND (t.keterangan LIKE ? OR k.nama_kategori LIKE ?)";
    $params[] = "%$q%";
    $params[] = "%$q%";
}

if ($periode === 'today') {
    $sql .= " AND DATE(t.tanggal) = CURDATE()";
} elseif ($periode === 'yesterday') {
    $sql .= " AND DATE(t.tanggal) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
} elseif ($periode === 'month') {
    $sql .= " AND MONTH(t.tanggal) = MONTH(CURDATE()) AND YEAR(t.tanggal) = YEAR(CURDATE())";
}

$sql .= " ORDER BY t.tanggal DESC, t.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// Fetch categories for filter dropdown
$stmt_c = $pdo->prepare("SELECT * FROM kategori WHERE id_user IS NULL OR id_user = ? ORDER BY nama_kategori ASC");
$stmt_c->execute([$user_id]);
$categories = $stmt_c->fetchAll();
?>

<!-- Distinct Light Header for Transactions Page (BuildWithAngga Style) -->
<div class="page-light-header">
  <div class="header-nav-row">
    <a href="index.php" class="back-btn"><i class="bi bi-chevron-left"></i></a>
    <h2 class="page-nav-title">Transaction History</h2>
    <a href="export.php?<?= http_build_query($_GET) ?>" class="icon-link-btn" title="Export CSV">
      <i class="bi bi-download"></i>
    </a>
  </div>
  <p class="page-nav-sub">History & details of your transactions</p>

  <!-- Time Filter Pills -->
  <div class="filter-pills" style="margin-top: 14px; margin-bottom: 0;">
    <a href="transaksi.php?<?= http_build_query(array_merge($_GET, ['periode' => 'all'])) ?>" class="pill <?= ($periode === 'all') ? 'active' : '' ?>">All Time</a>
    <a href="transaksi.php?<?= http_build_query(array_merge($_GET, ['periode' => 'today'])) ?>" class="pill <?= ($periode === 'today') ? 'active' : '' ?>">Today</a>
    <a href="transaksi.php?<?= http_build_query(array_merge($_GET, ['periode' => 'yesterday'])) ?>" class="pill <?= ($periode === 'yesterday') ? 'active' : '' ?>">Yesterday</a>
    <a href="transaksi.php?<?= http_build_query(array_merge($_GET, ['periode' => 'month'])) ?>" class="pill <?= ($periode === 'month') ? 'active' : '' ?>">This Month</a>
  </div>
</div>

<div class="content-area" style="padding-top: 16px;">

  <!-- Alerts -->
  <?php if (isset($_GET['status'])): ?>
    <?php if ($_GET['status'] === 'success_edit'): ?>
      <div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> Transaksi berhasil diperbarui.</div>
    <?php elseif ($_GET['status'] === 'success_delete'): ?>
      <div class="alert alert-success"><i class="bi bi-trash-fill"></i> Transaksi berhasil dihapus.</div>
    <?php endif; ?>
  <?php endif; ?>

  <!-- Search & Category Filters Card -->
  <div class="card-box" style="padding: 14px; margin-bottom: 16px;">
    <form action="transaksi.php" method="GET">
      <input type="hidden" name="periode" value="<?= htmlspecialchars($periode) ?>">
      <input type="hidden" name="tipe" value="<?= htmlspecialchars($tipe) ?>">

      <div style="display: flex; gap: 8px; margin-bottom: 10px;">
        <input type="text" name="q" class="form-control" placeholder="Cari transaksi..." value="<?= htmlspecialchars($q) ?>">
        <button type="submit" class="btn btn-primary" style="width: auto; padding: 0 16px; border-radius: var(--radius-sm);">
          <i class="bi bi-search"></i>
        </button>
      </div>

      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
        <select name="kategori" class="form-select" onchange="this.form.submit()">
          <option value="">Semua Kategori</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>" <?= ($kategori == $cat['id']) ? 'selected' : '' ?>>
              <?= htmlspecialchars($cat['nama_kategori']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <select name="tipe" class="form-select" onchange="this.form.submit()">
          <option value="">Semua Tipe</option>
          <option value="pemasukan" <?= ($tipe === 'pemasukan') ? 'selected' : '' ?>>Pemasukan</option>
          <option value="pengeluaran" <?= ($tipe === 'pengeluaran') ? 'selected' : '' ?>>Pengeluaran</option>
        </select>
      </div>
    </form>
  </div>

  <!-- Transaction Items List -->
  <div class="section-label">
    <span>TRANSACTIONS</span>
    <span><?= count($transactions) ?> Total</span>
  </div>

  <?php if (empty($transactions)): ?>
    <div class="card-box empty-state">
      <i class="bi bi-search"></i>
      <p>Tidak ada transaksi ditemukan.</p>
    </div>
  <?php else: ?>
    <div class="transaction-list">
      <?php foreach ($transactions as $tx): ?>
        <div class="transaction-item">
          <div class="transaction-left">
            <div class="tx-icon-box" style="background-color: <?= $tx['warna'] ?>15; color: <?= $tx['warna'] ?>;">
              <i class="bi <?= htmlspecialchars($tx['ikon']) ?>"></i>
            </div>
            <div class="tx-details">
              <h4><?= htmlspecialchars($tx['keterangan'] ?: $tx['nama_kategori']) ?></h4>
              <p><?= formatTanggal($tx['tanggal']) ?> &bull; <?= htmlspecialchars($tx['nama_kategori']) ?></p>
            </div>
          </div>
          <div class="tx-right">
            <div class="tx-val <?= $tx['tipe'] ?>">
              <?= ($tx['tipe'] == 'pemasukan' ? '+' : '-') . formatRupiah($tx['jumlah']) ?>
            </div>
            <div class="tx-actions">
              <button class="btn-sm-action js-edit-tx" 
                data-id="<?= $tx['id'] ?>"
                data-tanggal="<?= $tx['tanggal'] ?>"
                data-tipe="<?= $tx['tipe'] ?>"
                data-kategori="<?= $tx['id_kategori'] ?>"
                data-jumlah="<?= (int)$tx['jumlah'] ?>"
                data-keterangan="<?= htmlspecialchars($tx['keterangan']) ?>"
                title="Edit">
                <i class="bi bi-pencil-square"></i>
              </button>
              <button class="btn-sm-action del" onclick="confirmDelete('proses_transaksi.php?aksi=hapus&id=<?= $tx['id'] ?>', 'Transaksi Rp <?= number_format($tx['jumlah'],0,',','.') ?>')" title="Hapus">
                <i class="bi bi-trash"></i>
              </button>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

</div>

<!-- Modal Edit Transaksi Bottom Sheet -->
<div class="modal-overlay" id="editModal">
  <div class="modal-sheet">
    <div class="modal-handle-bar"></div>
    <div class="modal-header">
      <h3 class="modal-title">Edit Transaksi</h3>
      <button class="modal-close js-close-edit">&times;</button>
    </div>
    
    <form action="proses_transaksi.php?aksi=edit" method="POST">
      <input type="hidden" name="id" id="edit_id">
      
      <div class="type-toggle">
        <button type="button" class="type-btn type-btn-edit pengeluaran active" data-value="pengeluaran">
          <i class="bi bi-arrow-down-circle-fill"></i> Pengeluaran
        </button>
        <button type="button" class="type-btn type-btn-edit pemasukan" data-value="pemasukan">
          <i class="bi bi-arrow-up-circle-fill"></i> Pemasukan
        </button>
      </div>
      <input type="hidden" name="tipe" id="edit_tipe">

      <div class="form-group">
        <label class="form-label">Jumlah (Rp)</label>
        <input type="text" name="jumlah" id="edit_jumlah" class="form-control js-currency" required style="font-size: 1.15rem; font-weight: 800;">
      </div>

      <div class="form-group">
        <label class="form-label">Kategori</label>
        <select name="id_kategori" id="edit_id_kategori" class="form-select" required>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>" data-tipe="<?= $cat['tipe'] ?>">
              <?= htmlspecialchars($cat['nama_kategori']) ?> (<?= ucfirst($cat['tipe']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label">Tanggal</label>
        <input type="date" name="tanggal" id="edit_tanggal" class="form-control" required>
      </div>

      <div class="form-group">
        <label class="form-label">Keterangan / Catatan</label>
        <input type="text" name="keterangan" id="edit_keterangan" class="form-control">
      </div>

      <div style="display: flex; gap: 10px; margin-top: 20px;">
        <button type="button" class="btn btn-outline js-close-edit">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const editModal = document.getElementById('editModal');
  const closeBtns = document.querySelectorAll('.js-close-edit');
  const editBtns = document.querySelectorAll('.js-edit-tx');
  
  editBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      document.getElementById('edit_id').value = btn.dataset.id;
      document.getElementById('edit_tanggal').value = btn.dataset.tanggal;
      document.getElementById('edit_tipe').value = btn.dataset.tipe;
      document.getElementById('edit_jumlah').value = parseInt(btn.dataset.jumlah).toLocaleString('id-ID');
      document.getElementById('edit_keterangan').value = btn.dataset.keterangan;
      
      const catSelect = document.getElementById('edit_id_kategori');
      catSelect.value = btn.dataset.kategori;

      const toggleBtns = document.querySelectorAll('.type-btn-edit');
      toggleBtns.forEach(tb => {
        tb.classList.remove('active');
        if (tb.dataset.value === btn.dataset.tipe) tb.classList.add('active');
      });

      editModal.classList.add('active');
    });
  });

  closeBtns.forEach(b => b.addEventListener('click', () => editModal.classList.remove('active')));

  const toggleBtns = document.querySelectorAll('.type-btn-edit');
  toggleBtns.forEach(tb => {
    tb.addEventListener('click', () => {
      const val = tb.dataset.value;
      document.getElementById('edit_tipe').value = val;
      toggleBtns.forEach(b => b.classList.remove('active'));
      tb.classList.add('active');
    });
  });
});
</script>

<?php 
require_once __DIR__ . '/includes/navbar.php';
require_once __DIR__ . '/includes/footer.php'; 
?>
