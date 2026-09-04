<?php
// transaksi.php
require_once __DIR__ . '/config/database.php';
checkAuth();

$pageTitle = "Daftar Transaksi";
require_once __DIR__ . '/includes/header.php';

$user_id = getUserId();
$tipe = $_GET['tipe'] ?? 'semua';
$kategori = $_GET['kategori'] ?? '';
$q = trim($_GET['q'] ?? '');

// Filter Periode Bulan (Format: 'YYYY-MM', default: bulan sekarang)
$selected_month = $_GET['bulan'] ?? date('Y-m');
$month_parts = explode('-', $selected_month);
$filter_year = $month_parts[0] ?? date('Y');
$filter_month = $month_parts[1] ?? date('m');

$month_names = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
    '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
    '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];
$period_label = ($month_names[$filter_month] ?? 'Bulan') . ' ' . $filter_year;

// Build SQL query
$sql = "SELECT t.*, k.nama_kategori, k.ikon, k.warna 
        FROM transaksi t 
        JOIN kategori k ON t.id_kategori = k.id 
        WHERE t.id_user = ?";
$params = [$user_id];

if ($selected_month !== 'all') {
    $sql .= " AND MONTH(t.tanggal) = ? AND YEAR(t.tanggal) = ?";
    $params[] = $filter_month;
    $params[] = $filter_year;
}

if (!empty($tipe) && $tipe !== 'semua') {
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

$sql .= " ORDER BY t.tanggal DESC, t.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// Fetch categories for category filter
$stmt_c = $pdo->prepare("SELECT * FROM kategori WHERE id_user IS NULL OR id_user = ? ORDER BY nama_kategori ASC");
$stmt_c->execute([$user_id]);
$categories = $stmt_c->fetchAll();
?>

<!-- Header Transaksi (Identik AppBar Flutter APK) -->
<div class="page-light-header" style="background: #ffffff; border-bottom: 1px solid var(--border-light); padding: 18px 20px;">
  <div class="header-nav-row" style="margin-bottom: 0;">
    <a href="index.php" class="back-btn"><i class="bi bi-chevron-left"></i></a>
    <h2 class="page-nav-title" style="font-size: 1.15rem; font-weight: 800; color: var(--text-dark); margin: 0;">
      Daftar Transaksi
    </h2>
    
    <!-- Month Picker Chip in Header -->
    <button type="button" id="btnOpenMonthPicker" style="background: var(--blue-soft); border: 1px solid var(--border-light); border-radius: 12px; padding: 6px 12px; display: flex; align-items: center; gap: 6px; color: var(--blue-primary); font-size: 0.76rem; font-weight: 800; cursor: pointer;">
      <i class="bi bi-calendar-month-fill" style="font-size: 0.85rem;"></i>
      <span><?= htmlspecialchars($period_label) ?></span>
      <i class="bi bi-chevron-down" style="font-size: 0.65rem; opacity: 0.8;"></i>
    </button>
  </div>
</div>

<div class="content-area" style="padding-top: 16px; padding-bottom: 90px;">

  <!-- Alerts -->
  <?php if (isset($_GET['status'])): ?>
    <?php if ($_GET['status'] === 'success_add'): ?>
      <div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> Transaksi berhasil ditambahkan.</div>
    <?php elseif ($_GET['status'] === 'success_edit'): ?>
      <div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> Transaksi berhasil diperbarui.</div>
    <?php elseif ($_GET['status'] === 'success_delete'): ?>
      <div class="alert alert-success"><i class="bi bi-trash-fill"></i> Transaksi berhasil dihapus.</div>
    <?php endif; ?>
  <?php endif; ?>

  <!-- Search Box & Filter Chips (Identik Flutter APK) -->
  <div style="margin-bottom: 16px;">
    <!-- Search Bar -->
    <form action="transaksi.php" method="GET" style="margin-bottom: 10px;">
      <input type="hidden" name="bulan" value="<?= htmlspecialchars($selected_month) ?>">
      <input type="hidden" name="tipe" value="<?= htmlspecialchars($tipe) ?>">
      <?php if (!empty($kategori)): ?>
        <input type="hidden" name="kategori" value="<?= htmlspecialchars($kategori) ?>">
      <?php endif; ?>

      <div style="position: relative; display: flex; align-items: center;">
        <i class="bi bi-search" style="position: absolute; left: 14px; color: var(--text-muted); font-size: 0.95rem;"></i>
        <input type="text" name="q" class="form-control" placeholder="Cari transaksi atau keterangan..." value="<?= htmlspecialchars($q) ?>" style="padding-left: 40px; padding-right: 36px; border-radius: 14px; background: #ffffff; border: 1px solid var(--border-light); font-size: 0.84rem;">
        <?php if (!empty($q)): ?>
          <a href="transaksi.php?bulan=<?= urlencode($selected_month) ?>&tipe=<?= urlencode($tipe) ?>" style="position: absolute; right: 12px; color: var(--text-muted); text-decoration: none; font-size: 1.1rem;">
            <i class="bi bi-x-circle-fill"></i>
          </a>
        <?php endif; ?>
      </div>
    </form>

    <!-- Type Filter Chips: Semua, Pemasukan (+), Pengeluaran (-) -->
    <div style="display: flex; gap: 8px; overflow-x: auto; padding-bottom: 4px; scrollbar-width: none;">
      <a href="transaksi.php?bulan=<?= urlencode($selected_month) ?>&tipe=semua<?= !empty($q) ? '&q=' . urlencode($q) : '' ?>" class="pill <?= ($tipe === 'semua' || empty($tipe)) ? 'active' : '' ?>" style="padding: 6px 14px; font-size: 0.76rem; border-radius: 12px; text-decoration: none;">
        Semua
      </a>
      <a href="transaksi.php?bulan=<?= urlencode($selected_month) ?>&tipe=pemasukan<?= !empty($q) ? '&q=' . urlencode($q) : '' ?>" class="pill <?= ($tipe === 'pemasukan') ? 'active' : '' ?>" style="padding: 6px 14px; font-size: 0.76rem; border-radius: 12px; text-decoration: none; <?= ($tipe === 'pemasukan') ? 'background: #059669; color: #ffffff; border-color: #059669;' : 'color: #059669;' ?>">
        Pemasukan (+)
      </a>
      <a href="transaksi.php?bulan=<?= urlencode($selected_month) ?>&tipe=pengeluaran<?= !empty($q) ? '&q=' . urlencode($q) : '' ?>" class="pill <?= ($tipe === 'pengeluaran') ? 'active' : '' ?>" style="padding: 6px 14px; font-size: 0.76rem; border-radius: 12px; text-decoration: none; <?= ($tipe === 'pengeluaran') ? 'background: #dc2626; color: #ffffff; border-color: #dc2626;' : 'color: #dc2626;' ?>">
        Pengeluaran (-)
      </a>
    </div>
  </div>

  <!-- Transaction Items List -->
  <div style="display: flex; justify-content: space-between; align-items: center; padding: 0 2px; margin-bottom: 10px;">
    <span style="font-size: 0.72rem; font-weight: 800; color: var(--text-muted); letter-spacing: 0.8px; text-transform: uppercase;">
      DAFTAR TRANSAKSI
    </span>
    <span style="font-size: 0.72rem; font-weight: 700; color: var(--text-muted);">
      <?= count($transactions) ?> Total
    </span>
  </div>

  <?php if (empty($transactions)): ?>
    <div class="card-box empty-state" style="padding: 36px 16px; text-align: center;">
      <i class="bi bi-receipt" style="font-size: 2.5rem; color: var(--text-muted);"></i>
      <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 8px;">Tidak ada transaksi ditemukan pada periode ini.</p>
    </div>
  <?php else: ?>
    <div style="display: flex; flex-direction: column; gap: 8px;">
      <?php foreach ($transactions as $tx): ?>
        <div class="card-box" style="margin-bottom: 0; padding: 12px 14px; display: flex; justify-content: space-between; align-items: center; border-radius: 16px; border: 1px solid var(--border-light);">
          <div style="display: flex; align-items: center; gap: 12px; flex: 1; min-width: 0;">
            <div style="width: 42px; height: 42px; border-radius: 14px; background-color: <?= $tx['warna'] ?>18; color: <?= $tx['warna'] ?>; display: flex; align-items: center; justify-content: center; font-size: 1.25rem; flex-shrink: 0;">
              <i class="bi <?= htmlspecialchars($tx['ikon']) ?>"></i>
            </div>
            <div style="flex: 1; min-width: 0;">
              <h4 style="font-size: 0.9rem; font-weight: 800; color: var(--text-dark); margin: 0 0 2px 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                <?= htmlspecialchars($tx['keterangan'] ?: $tx['nama_kategori']) ?>
              </h4>
              <p style="font-size: 0.72rem; color: var(--text-muted); margin: 0; font-weight: 500;">
                <?= formatTanggal($tx['tanggal']) ?> &bull; <?= htmlspecialchars($tx['nama_kategori']) ?>
              </p>
            </div>
          </div>
          <div style="display: flex; align-items: center; gap: 10px; margin-left: 10px;">
            <div style="font-size: 0.92rem; font-weight: 900; color: <?= ($tx['tipe'] == 'pemasukan') ? '#059669' : '#dc2626' ?>; white-space: nowrap;">
              <?= ($tx['tipe'] == 'pemasukan' ? '+' : '-') . formatRupiah($tx['jumlah']) ?>
            </div>
            <button type="button" class="btn-sm-action del" onclick="confirmDelete('proses_transaksi.php?aksi=hapus&id=<?= $tx['id'] ?>', 'Transaksi <?= htmlspecialchars($tx['keterangan'] ?: $tx['nama_kategori']) ?>')" style="width: 28px; height: 28px; border-radius: 8px; padding: 0;" title="Hapus Transaksi">
              <i class="bi bi-trash"></i>
            </button>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

</div>

<!-- Floating Action Button (+ Catat Transaksi) Identik APK -->
<div style="position: fixed; bottom: 76px; right: 20px; z-index: 999;">
  <button type="button" class="js-open-modal" data-type="pengeluaran" style="background: linear-gradient(135deg, #002680 0%, #0047cc 60%, #0056fb 100%); color: #ffffff; border: none; border-radius: 9999px; padding: 12px 20px; display: flex; align-items: center; gap: 8px; font-weight: 800; font-size: 0.85rem; box-shadow: 0 8px 24px rgba(0, 71, 204, 0.4); cursor: pointer;">
    <i class="bi bi-plus-lg" style="font-size: 1.1rem; font-weight: 900;"></i>
    <span>Catat Transaksi</span>
  </button>
</div>

<!-- ==================== MODAL PILIH PERIODE BULAN (Glassmorphic) ==================== -->
<div class="modal-overlay" id="monthPickerModal">
  <div class="modal-sheet" style="max-width: 380px;">
    <div class="modal-handle-bar"></div>
    <div class="modal-header">
      <h3 class="modal-title" style="font-size: 1.05rem; font-weight: 800; display: flex; align-items: center; gap: 8px;">
        <i class="bi bi-calendar-month-fill" style="color: var(--blue-primary);"></i>
        Pilih Periode Bulan
      </h3>
      <button class="modal-close js-close-month-picker">&times;</button>
    </div>

    <!-- Year Navigation Row -->
    <div style="display: flex; justify-content: space-between; align-items: center; background: #f1f5f9; padding: 8px 12px; border-radius: 14px; margin-bottom: 14px;">
      <button type="button" id="btnPrevYear" style="width: 34px; height: 34px; border-radius: 10px; background: #ffffff; border: 1px solid var(--border-light); color: var(--text-dark); display: flex; align-items: center; justify-content: center; cursor: pointer;">
        <i class="bi bi-chevron-left" style="font-weight: 800;"></i>
      </button>
      <span id="pickerYearDisplay" style="font-weight: 800; font-size: 1.15rem; color: var(--text-dark);"><?= $filter_year ?></span>
      <button type="button" id="btnNextYear" style="width: 34px; height: 34px; border-radius: 10px; background: #ffffff; border: 1px solid var(--border-light); color: var(--text-dark); display: flex; align-items: center; justify-content: center; cursor: pointer;">
        <i class="bi bi-chevron-right" style="font-weight: 800;"></i>
      </button>
    </div>

    <!-- 12 Months Grid -->
    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-bottom: 18px;" id="monthsGridContainer">
      <!-- Injected via JS -->
    </div>

    <!-- Symmetrical 2-Column Action Buttons -->
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
      <button type="button" id="btnPickCurrentMonth" class="btn btn-outline" style="padding: 10px; font-size: 0.82rem;">
        Bulan Sekarang
      </button>
      <button type="button" class="btn btn-primary js-close-month-picker" style="padding: 10px; font-size: 0.82rem;">
        Tutup
      </button>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const modal = document.getElementById('monthPickerModal');
  const btnOpen = document.getElementById('btnOpenMonthPicker');
  const closeBtns = document.querySelectorAll('.js-close-month-picker');
  const yearDisplay = document.getElementById('pickerYearDisplay');
  const gridContainer = document.getElementById('monthsGridContainer');
  const btnPrev = document.getElementById('btnPrevYear');
  const btnNext = document.getElementById('btnNextYear');
  const btnNow = document.getElementById('btnPickCurrentMonth');

  let currentYear = parseInt(<?= json_encode($filter_year) ?>, 10) || new Date().getFullYear();
  const activeMonthKey = <?= json_encode($selected_month) ?>;
  const currentType = <?= json_encode($tipe) ?>;
  const currentQuery = <?= json_encode($q) ?>;

  const months = [
    { code: '01', name: 'Januari', short: 'Jan' },
    { code: '02', name: 'Februari', short: 'Feb' },
    { code: '03', name: 'Maret', short: 'Mar' },
    { code: '04', name: 'April', short: 'Apr' },
    { code: '05', name: 'Mei', short: 'Mei' },
    { code: '06', name: 'Juni', short: 'Jun' },
    { code: '07', name: 'Juli', short: 'Jul' },
    { code: '08', name: 'Agustus', short: 'Agu' },
    { code: '09', name: 'September', short: 'Sep' },
    { code: '10', name: 'Oktober', short: 'Okt' },
    { code: '11', name: 'November', short: 'Nov' },
    { code: '12', name: 'Desember', short: 'Des' }
  ];

  function renderMonths() {
    yearDisplay.innerText = currentYear;
    gridContainer.innerHTML = '';

    months.forEach(m => {
      const monthKey = `${currentYear}-${m.code}`;
      const isActive = (monthKey === activeMonthKey);
      
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'btn';
      btn.style.cssText = `
        padding: 12px 6px;
        font-size: 0.84rem;
        font-weight: 800;
        border-radius: 12px;
        cursor: pointer;
        transition: all 0.15s ease;
        ${isActive ? 'background: linear-gradient(135deg, #002680 0%, #0047cc 100%); color: #ffffff; box-shadow: 0 4px 12px rgba(0, 71, 204, 0.3); border: none;' : 'background: #f8fafc; color: #334155; border: 1px solid #e2e8f0;'}
      `;
      btn.innerText = m.short;
      btn.title = `${m.name} ${currentYear}`;

      btn.addEventListener('click', () => {
        let url = `transaksi.php?bulan=${monthKey}&tipe=${encodeURIComponent(currentType)}`;
        if (currentQuery) url += `&q=${encodeURIComponent(currentQuery)}`;
        window.location.href = url;
      });

      gridContainer.appendChild(btn);
    });
  }

  if (btnOpen) {
    btnOpen.addEventListener('click', (e) => {
      e.preventDefault();
      renderMonths();
      if (modal) modal.classList.add('active');
    });
  }

  closeBtns.forEach(b => {
    b.addEventListener('click', () => {
      if (modal) modal.classList.remove('active');
    });
  });

  if (modal) {
    modal.addEventListener('click', (e) => {
      if (e.target === modal) modal.classList.remove('active');
    });
  }

  if (btnPrev) {
    btnPrev.addEventListener('click', () => {
      currentYear--;
      renderMonths();
    });
  }

  if (btnNext) {
    btnNext.addEventListener('click', () => {
      currentYear++;
      renderMonths();
    });
  }

  if (btnNow) {
    btnNow.addEventListener('click', () => {
      const now = new Date();
      const mm = String(now.getMonth() + 1).padStart(2, '0');
      const yyyy = now.getFullYear();
      let url = `transaksi.php?bulan=${yyyy}-${mm}&tipe=${encodeURIComponent(currentType)}`;
      if (currentQuery) url += `&q=${encodeURIComponent(currentQuery)}`;
      window.location.href = url;
    });
  }
});
</script>

<?php 
require_once __DIR__ . '/includes/navbar.php';
require_once __DIR__ . '/includes/footer.php'; 
?>
