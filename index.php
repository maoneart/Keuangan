<?php
// index.php
require_once __DIR__ . '/config/database.php';
checkAuth();

$pageTitle = "Beranda";
require_once __DIR__ . '/includes/header.php';

$user_id = getUserId();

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

// Total Pemasukan Keseluruhan
$stmt_in_all = $pdo->prepare("SELECT SUM(jumlah) as total FROM transaksi WHERE id_user = ? AND tipe = 'pemasukan'");
$stmt_in_all->execute([$user_id]);
$total_pemasukan_all = (float)($stmt_in_all->fetch()['total'] ?? 0);

// Total Pengeluaran Keseluruhan
$stmt_out_all = $pdo->prepare("SELECT SUM(jumlah) as total FROM transaksi WHERE id_user = ? AND tipe = 'pengeluaran'");
$stmt_out_all->execute([$user_id]);
$total_pengeluaran_all = (float)($stmt_out_all->fetch()['total'] ?? 0);

// Saldo Kas Saat Ini
$saldo_kas = $total_pemasukan_all - $total_pengeluaran_all;

// Pemasukan Bulan Terpilih
$stmt_in_m = $pdo->prepare("SELECT SUM(jumlah) as total FROM transaksi WHERE id_user = ? AND tipe = 'pemasukan' AND MONTH(tanggal) = ? AND YEAR(tanggal) = ?");
$stmt_in_m->execute([$user_id, $filter_month, $filter_year]);
$pemasukan_bulan = (float)($stmt_in_m->fetch()['total'] ?? 0);

// Pengeluaran Bulan Terpilih
$stmt_out_m = $pdo->prepare("SELECT SUM(jumlah) as total FROM transaksi WHERE id_user = ? AND tipe = 'pengeluaran' AND MONTH(tanggal) = ? AND YEAR(tanggal) = ?");
$stmt_out_m->execute([$user_id, $filter_month, $filter_year]);
$pengeluaran_bulan = (float)($stmt_out_m->fetch()['total'] ?? 0);

// 6 Transaksi Terbaru
$stmt_recent = $pdo->prepare("
    SELECT t.*, k.nama_kategori, k.ikon, k.warna 
    FROM transaksi t 
    JOIN kategori k ON t.id_kategori = k.id 
    WHERE t.id_user = ? AND MONTH(t.tanggal) = ? AND YEAR(t.tanggal) = ?
    ORDER BY t.tanggal DESC, t.id DESC 
    LIMIT 6
");
$stmt_recent->execute([$user_id, $filter_month, $filter_year]);
$recent_transactions = $stmt_recent->fetchAll();

// Jika di bulan terpilih belum ada transaksi, fallback tampilkan transaksi terbaru keseluruhan
if (empty($recent_transactions)) {
    $stmt_recent_all = $pdo->prepare("
        SELECT t.*, k.nama_kategori, k.ikon, k.warna 
        FROM transaksi t 
        JOIN kategori k ON t.id_kategori = k.id 
        WHERE t.id_user = ?
        ORDER BY t.tanggal DESC, t.id DESC 
        LIMIT 6
    ");
    $stmt_recent_all->execute([$user_id]);
    $recent_transactions = $stmt_recent_all->fetchAll();
}

// 8 Kategori Unggulan (App Features)
$stmt_features = $pdo->prepare("SELECT * FROM kategori WHERE id_user IS NULL OR id_user = ? ORDER BY id ASC LIMIT 8");
$stmt_features->execute([$user_id]);
$feature_categories = $stmt_features->fetchAll();

$pastel_colors = [
    '#D1FAE5', '#FEF3C7', '#EDE9FE', '#FCE7F3',
    '#DBEAFE', '#CCFBF1', '#E0E7FF', '#F1F5F9'
];
?>

<!-- ==================== 1. ROYAL BLUE HEADER BANNER (Identik Flutter APK) ==================== -->
<div class="app-header" style="background: linear-gradient(135deg, #002680 0%, #0047cc 50%, #0056fb 100%); border-radius: 0 0 32px 32px; padding: 20px 20px 24px 20px; box-shadow: 0 12px 28px rgba(0, 71, 204, 0.25);">
  
  <!-- Row 1: Logo, App Title & Month Picker Chip -->
  <div style="display: flex; justify-content: space-between; align-items: center;">
    <div style="display: flex; align-items: center; gap: 10px;">
      <div style="width: 38px; height: 38px; border-radius: 12px; background: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 1.25rem; color: var(--blue-primary); box-shadow: 0 4px 10px rgba(0,0,0,0.15);">
        <i class="bi bi-wallet2"></i>
      </div>
      <div>
        <h4 style="font-size: 1rem; font-weight: 800; color: #ffffff; margin: 0; line-height: 1.2;">MaoneArt Keuangan</h4>
        <p style="font-size: 0.72rem; color: rgba(255,255,255,0.75); margin: 0; font-weight: 500;">Catatan Keuangan Cerdas</p>
      </div>
    </div>

    <!-- Month Switcher Chip (Klik untuk buka modal pemilih bulan) -->
    <button type="button" id="btnOpenMonthPicker" style="background: rgba(255, 255, 255, 0.18); backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,0.25); border-radius: 12px; padding: 6px 12px; display: flex; align-items: center; gap: 6px; color: #ffffff; font-size: 0.75rem; font-weight: 700; cursor: pointer; transition: background 0.15s ease;">
      <i class="bi bi-calendar-month-fill" style="font-size: 0.85rem;"></i>
      <span><?= htmlspecialchars($period_label) ?></span>
      <i class="bi bi-chevron-down" style="font-size: 0.65rem; opacity: 0.8;"></i>
    </button>
  </div>

  <!-- Row 2: Total Balance & Income/Expense Pills -->
  <div style="margin-top: 20px;">
    <div style="font-size: 0.75rem; color: rgba(255,255,255,0.75); font-weight: 600; text-transform: uppercase; letter-spacing: 0.4px;">
      Total Balance &bull; Saldo Kas
    </div>
    <div style="font-size: 2rem; font-weight: 900; color: #ffffff; letter-spacing: -0.5px; margin-top: 2px;">
      <?= formatRupiah($saldo_kas) ?>
    </div>

    <!-- Quick Income & Expense Pills -->
    <div style="display: flex; gap: 8px; margin-top: 12px;">
      <!-- Pemasukan Pill -->
      <div style="background: rgba(255, 255, 255, 0.18); backdrop-filter: blur(8px); border-radius: 12px; padding: 6px 12px; display: flex; align-items: center; gap: 6px;">
        <i class="bi bi-arrow-down-short" style="color: #6ee7b7; font-size: 1.1rem; font-weight: 800;"></i>
        <span style="font-size: 0.78rem; font-weight: 800; color: #ffffff;"><?= formatRupiah($pemasukan_bulan) ?></span>
      </div>

      <!-- Pengeluaran Pill -->
      <div style="background: rgba(255, 255, 255, 0.18); backdrop-filter: blur(8px); border-radius: 12px; padding: 6px 12px; display: flex; align-items: center; gap: 6px;">
        <i class="bi bi-arrow-up-short" style="color: #fca5a5; font-size: 1.1rem; font-weight: 800;"></i>
        <span style="font-size: 0.78rem; font-weight: 800; color: #ffffff;"><?= formatRupiah($pengeluaran_bulan) ?></span>
      </div>
    </div>
  </div>

  <!-- Row 3: 4 Glassmorphic Action Buttons (Top Up, Bayar, Hutang, Tabungan) -->
  <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-top: 22px;">
    <!-- Top Up -->
    <button type="button" class="glass-action-item js-open-modal" data-type="pemasukan" style="background: rgba(255,255,255,0.16); backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.22); border-radius: 18px; padding: 12px 6px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px; cursor: pointer;">
      <div style="width: 38px; height: 38px; border-radius: 12px; background: rgba(16, 185, 129, 0.25); color: #10b981; display: flex; align-items: center; justify-content: center; font-size: 1.15rem;">
        <i class="bi bi-arrow-down-circle-fill"></i>
      </div>
      <span style="font-size: 0.75rem; font-weight: 800; color: #ffffff;">Top Up</span>
    </button>

    <!-- Bayar -->
    <button type="button" class="glass-action-item js-open-modal" data-type="pengeluaran" style="background: rgba(255,255,255,0.16); backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.22); border-radius: 18px; padding: 12px 6px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px; cursor: pointer;">
      <div style="width: 38px; height: 38px; border-radius: 12px; background: rgba(244, 63, 94, 0.25); color: #f43f5e; display: flex; align-items: center; justify-content: center; font-size: 1.15rem;">
        <i class="bi bi-arrow-up-circle-fill"></i>
      </div>
      <span style="font-size: 0.75rem; font-weight: 800; color: #ffffff;">Bayar</span>
    </button>

    <!-- Hutang -->
    <a href="hutang.php" class="glass-action-item" style="background: rgba(255,255,255,0.16); backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.22); border-radius: 18px; padding: 12px 6px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px; text-decoration: none;">
      <div style="width: 38px; height: 38px; border-radius: 12px; background: rgba(245, 158, 11, 0.25); color: #f59e0b; display: flex; align-items: center; justify-content: center; font-size: 1.15rem;">
        <i class="bi bi-journal-bookmark-fill"></i>
      </div>
      <span style="font-size: 0.75rem; font-weight: 800; color: #ffffff;">Hutang</span>
    </a>

    <!-- Tabungan -->
    <a href="tabungan.php" class="glass-action-item" style="background: rgba(255,255,255,0.16); backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.22); border-radius: 18px; padding: 12px 6px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px; text-decoration: none;">
      <div style="width: 38px; height: 38px; border-radius: 12px; background: rgba(6, 182, 212, 0.25); color: #06b6d4; display: flex; align-items: center; justify-content: center; font-size: 1.15rem;">
        <i class="bi bi-piggy-bank-fill"></i>
      </div>
      <span style="font-size: 0.75rem; font-weight: 800; color: #ffffff;">Tabungan</span>
    </a>
  </div>

</div>

<!-- ==================== 2. MAIN BODY CONTENT ==================== -->
<div class="content-area" style="padding-top: 20px; padding-bottom: 84px;">

  <!-- Notification Alerts -->
  <?php if (isset($_GET['status'])): ?>
    <?php if ($_GET['status'] === 'welcome'): ?>
      <div class="alert alert-success"><i class="bi bi-person-check-fill"></i> Selamat datang kembali, <strong><?= htmlspecialchars(getUserName()) ?></strong>!</div>
    <?php elseif ($_GET['status'] === 'success_add'): ?>
      <div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> Transaksi baru berhasil dicatat!</div>
    <?php elseif ($_GET['status'] === 'error_saldo'): ?>
      <div class="alert alert-danger" style="flex-direction: column; align-items: flex-start; gap: 4px;">
        <div style="font-weight: 800;"><i class="bi bi-x-circle-fill"></i> Pengeluaran Gagal Ditambahkan!</div>
        <div style="font-size: 0.78rem;">
          Saldo kas Anda saat ini <strong><?= formatRupiah($_GET['saldo'] ?? 0) ?></strong>. 
          Pengeluaran sebesar <strong><?= formatRupiah($_GET['dibayar'] ?? 0) ?></strong> melebihi saldo kas yang tersedia.
        </div>
      </div>
    <?php endif; ?>
  <?php endif; ?>

  <!-- APP FEATURES SECTION (8 Categories Grid) -->
  <div style="display: flex; justify-content: space-between; align-items: center; padding: 0 4px; margin-bottom: 12px;">
    <span style="font-size: 0.75rem; font-weight: 800; color: var(--text-muted); letter-spacing: 1.1px; text-transform: uppercase;">
      APP FEATURES
    </span>
    <a href="kategori.php" style="font-size: 0.75rem; font-weight: 800; color: var(--blue-primary); text-decoration: none;">
      See All
    </a>
  </div>

  <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 24px;">
    <?php 
      $idx = 0;
      foreach ($feature_categories as $cat): 
        $bg_pastel = $pastel_colors[$idx % count($pastel_colors)];
        $idx++;
    ?>
      <a href="transaksi.php?kategori=<?= $cat['id'] ?>" class="card-box" style="margin-bottom: 0; padding: 10px 4px; text-decoration: none; text-align: center; display: flex; flex-direction: column; align-items: center; justify-content: center; border-radius: 16px; border: 1px solid var(--border-light); box-shadow: var(--shadow-subtle);">
        <div style="width: 42px; height: 42px; border-radius: 12px; background: <?= $bg_pastel ?>; color: <?= $cat['warna'] ?>; display: flex; align-items: center; justify-content: center; font-size: 1.25rem; margin-bottom: 6px;">
          <i class="bi <?= htmlspecialchars($cat['ikon']) ?>"></i>
        </div>
        <span style="font-size: 0.68rem; font-weight: 700; color: var(--text-dark); max-width: 90%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
          <?= htmlspecialchars($cat['nama_kategori']) ?>
        </span>
      </a>
    <?php endforeach; ?>
  </div>

  <!-- LAST TRANSACTION SECTION -->
  <div style="display: flex; justify-content: space-between; align-items: center; padding: 0 4px; margin-bottom: 12px;">
    <span style="font-size: 0.75rem; font-weight: 800; color: var(--text-muted); letter-spacing: 1.1px; text-transform: uppercase;">
      LAST TRANSACTION
    </span>
    <a href="transaksi.php" style="font-size: 0.75rem; font-weight: 800; color: var(--blue-primary); text-decoration: none;">
      See All
    </a>
  </div>

  <?php if (empty($recent_transactions)): ?>
    <div class="card-box empty-state" style="padding: 28px 16px; text-align: center;">
      <i class="bi bi-receipt" style="font-size: 2.2rem; color: var(--text-muted);"></i>
      <p style="font-size: 0.84rem; color: var(--text-muted); margin-top: 6px;">Belum ada catatan transaksi pada periode <?= htmlspecialchars($period_label) ?>.</p>
    </div>
  <?php else: ?>
    <div class="transaction-list" style="display: flex; flex-direction: column; gap: 8px;">
      <?php foreach ($recent_transactions as $tx): ?>
        <div class="card-box" style="margin-bottom: 0; padding: 12px 14px; display: flex; justify-content: space-between; align-items: center; border-radius: 16px; border: 1px solid var(--border-light);">
          <div style="display: flex; align-items: center; gap: 12px;">
            <div style="width: 40px; height: 40px; border-radius: 12px; background-color: <?= $tx['warna'] ?>15; color: <?= $tx['warna'] ?>; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0;">
              <i class="bi <?= htmlspecialchars($tx['ikon']) ?>"></i>
            </div>
            <div>
              <h4 style="font-size: 0.88rem; font-weight: 800; color: var(--text-dark); margin: 0 0 2px 0;">
                <?= htmlspecialchars($tx['keterangan'] ?: $tx['nama_kategori']) ?>
              </h4>
              <p style="font-size: 0.72rem; color: var(--text-muted); margin: 0; font-weight: 500;">
                <?= formatTanggal($tx['tanggal']) ?> &bull; <?= htmlspecialchars($tx['nama_kategori']) ?>
              </p>
            </div>
          </div>
          <div style="font-size: 0.88rem; font-weight: 800; color: <?= ($tx['tipe'] == 'pemasukan') ? '#059669' : '#dc2626' ?>; white-space: nowrap;">
            <?= ($tx['tipe'] == 'pemasukan' ? '+' : '-') . formatRupiah($tx['jumlah']) ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

</div>

<!-- ==================== 3. MODAL PILIH PERIODE BULAN (Glassmorphic) ==================== -->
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
  const activeMonthKey = <?= json_encode($selected_month) ?>; // e.g. "2026-09"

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
        window.location.href = `index.php?bulan=${monthKey}`;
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
      window.location.href = `index.php?bulan=${yyyy}-${mm}`;
    });
  }
});
</script>

<?php 
require_once __DIR__ . '/includes/navbar.php';
require_once __DIR__ . '/includes/footer.php'; 
?>
