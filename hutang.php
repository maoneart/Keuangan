<?php
// hutang.php
require_once __DIR__ . '/config/database.php';
checkAuth();

$pageTitle = "Catatan Hutang & Piutang";
require_once __DIR__ . '/includes/header.php';

$user_id = getUserId();
$tipe = $_GET['tipe'] ?? 'hutang';
$status = $_GET['status_filter'] ?? 'belum_lunas';

// Query Hutang milik user ini
$sql = "SELECT h.*, 
        (SELECT COUNT(*) FROM pembayaran_hutang p WHERE p.id_hutang = h.id) as total_cicilan
        FROM hutang h 
        WHERE h.id_user = ? AND h.tipe = ?";
$params = [$user_id, $tipe];

if ($status !== 'all') {
    $sql .= " AND h.status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY h.status ASC, h.tanggal_pinjam DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$hutang_list = $stmt->fetchAll();

// Ambil riwayat pembayaran bulan ini untuk cek status aman/terbayar
$stmt_pm = $pdo->prepare("
    SELECT id_hutang, SUM(jumlah_bayar) as paid_month 
    FROM pembayaran_hutang 
    WHERE MONTH(tanggal_bayar) = MONTH(CURRENT_DATE()) AND YEAR(tanggal_bayar) = YEAR(CURRENT_DATE())
    GROUP BY id_hutang
");
$stmt_pm->execute();
$monthly_payments = $stmt_pm->fetchAll(PDO::FETCH_KEY_PAIR);

// Total Ringkasan Hutang Saya
$stmt_h = $pdo->prepare("SELECT SUM(sisa_hutang) as total FROM hutang WHERE id_user = ? AND tipe = 'hutang' AND status = 'belum_lunas'");
$stmt_h->execute([$user_id]);
$tot_hutang = (float)($stmt_h->fetch()['total'] ?? 0);

// Total Ringkasan Piutang Saya
$stmt_p = $pdo->prepare("SELECT SUM(sisa_hutang) as total FROM hutang WHERE id_user = ? AND tipe = 'piutang' AND status = 'belum_lunas'");
$stmt_p->execute([$user_id]);
$tot_piutang = (float)($stmt_p->fetch()['total'] ?? 0);

function getIkonKategoriHutang($kategori) {
    switch ($kategori) {
        case 'Kartu Kredit': return 'bi-credit-card-2-front-fill';
        case 'Pinjaman Bank': return 'bi-bank2';
        case 'Leasing / Kendaraan': return 'bi-car-front-fill';
        case 'Pinjaman Online': return 'bi-phone-fill';
        case 'Perorangan / Teman': return 'bi-person-fill';
        default: return 'bi-box-seam-fill';
    }
}
?>

<!-- Light Header for Hutang Page -->
<div class="page-light-header">
  <div class="header-nav-row">
    <a href="index.php" class="back-btn"><i class="bi bi-chevron-left"></i></a>
    <h2 class="page-nav-title">Debt & Credit Manager</h2>
    <button class="icon-link-btn js-open-add-hutang" style="border: none; cursor: pointer;" title="Tambah Catatan Hutang">
      <i class="bi bi-plus-circle-fill"></i>
    </button>
  </div>
  <p class="page-nav-sub">Catat cicilan, tenor, jatuh tempo & pelunasan</p>

  <!-- Segmented Tab Switcher -->
  <div class="type-toggle" style="margin-top: 14px; margin-bottom: 0; background: #ffffff; border: 1px solid var(--border-light);">
    <a href="hutang.php?tipe=hutang&status_filter=<?= $status ?>" class="type-btn pengeluaran <?= ($tipe === 'hutang') ? 'active' : '' ?>" style="text-decoration: none; display: block;">
      Hutang Saya
    </a>
    <a href="hutang.php?tipe=piutang&status_filter=<?= $status ?>" class="type-btn pemasukan <?= ($tipe === 'piutang') ? 'active' : '' ?>" style="text-decoration: none; display: block;">
      Piutang (Di Orang)
    </a>
  </div>
</div>

<div class="content-area" style="padding-top: 16px;">

  <!-- Notifications & Balance Error Alerts -->
  <?php if (isset($_GET['status'])): ?>
    <?php if ($_GET['status'] === 'success_add'): ?>
      <div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> Catatan cicilan & hutang berhasil disimpan!</div>
    <?php elseif ($_GET['status'] === 'success_bayar'): ?>
      <div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> Pembayaran cicilan berhasil dicatat & sisa hutang diperbarui!</div>
    <?php elseif ($_GET['status'] === 'success_delete'): ?>
      <div class="alert alert-success"><i class="bi bi-trash-fill"></i> Data berhasil dihapus.</div>
    <?php elseif ($_GET['status'] === 'error_saldo'): ?>
      <div class="alert alert-danger" style="flex-direction: column; align-items: flex-start; gap: 4px;">
        <div style="font-weight: 800;"><i class="bi bi-x-circle-fill"></i> Pembayaran Ditolak! Saldo Tidak Mencukupi</div>
        <div style="font-size: 0.78rem;">
          Saldo kas Anda saat ini <strong><?= formatRupiah($_GET['saldo'] ?? 0) ?></strong>. 
          Anda tidak dapat membayar cicilan sebesar <strong><?= formatRupiah($_GET['dibayar'] ?? 0) ?></strong> sebelum menambah saldo pemasukan.
        </div>
      </div>
    <?php endif; ?>
  <?php endif; ?>

  <!-- Summary Cards Side-by-Side -->
  <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 18px;">
    <div class="card-box" style="margin-bottom: 0; padding: 14px; background: #ffffff;">
      <div style="font-size: 0.7rem; color: var(--text-muted); font-weight: 800; text-transform: uppercase;">Total Hutang Saya</div>
      <div style="font-size: 1.1rem; font-weight: 800; color: var(--red-main); margin-top: 4px;">
        <?= formatRupiah($tot_hutang) ?>
      </div>
      <div style="font-size: 0.7rem; color: var(--text-muted); margin-top: 4px;">Kartu Kredit, Leasing, dll</div>
    </div>

    <div class="card-box" style="margin-bottom: 0; padding: 14px; background: #ffffff;">
      <div style="font-size: 0.7rem; color: var(--text-muted); font-weight: 800; text-transform: uppercase;">Total Piutang Saya</div>
      <div style="font-size: 1.1rem; font-weight: 800; color: var(--green-main); margin-top: 4px;">
        <?= formatRupiah($tot_piutang) ?>
      </div>
      <div style="font-size: 0.7rem; color: var(--text-muted); margin-top: 4px;">Uang di Orang Lain</div>
    </div>
  </div>

  <!-- Status Filter Pills -->
  <div class="filter-pills">
    <a href="hutang.php?tipe=<?= $tipe ?>&status_filter=belum_lunas" class="pill <?= ($status === 'belum_lunas') ? 'active' : '' ?>">Belum Lunas</a>
    <a href="hutang.php?tipe=<?= $tipe ?>&status_filter=lunas" class="pill <?= ($status === 'lunas') ? 'active' : '' ?>">Lunas</a>
    <a href="hutang.php?tipe=<?= $tipe ?>&status_filter=all" class="pill <?= ($status === 'all') ? 'active' : '' ?>">Semua Data</a>
  </div>

  <!-- Section Label -->
  <div class="section-label">
    <span>DAFTAR <?= strtoupper($tipe) ?></span>
    <a href="#" class="js-open-add-hutang">+ Catat <?= ucfirst($tipe) ?></a>
  </div>

  <?php if (empty($hutang_list)): ?>
    <div class="card-box empty-state">
      <i class="bi bi-journal-check"></i>
      <p>Tidak ada catatan <?= htmlspecialchars($tipe) ?>.</p>
    </div>
  <?php else: ?>
    <div style="display: flex; flex-direction: column; gap: 12px; margin-bottom: 24px;">
      <?php foreach ($hutang_list as $h): 
        $terbayar = $h['total_hutang'] - $h['sisa_hutang'];
        $progress = ($h['total_hutang'] > 0) ? round(($terbayar / $h['total_hutang']) * 100) : 0;
        $kat_nama = $h['kategori_hutang'] ?: 'Kartu Kredit';
        $kat_icon = getIkonKategoriHutang($kat_nama);

        $paid_this_month = (float)($monthly_payments[$h['id']] ?? 0);
        $has_paid_this_month = ($paid_this_month > 0);
        $is_lunas = ($h['status'] === 'lunas' || $h['sisa_hutang'] <= 0);

        $due_day = (int)($h['jatuh_tempo_hari'] ?? 0);
        $tenor = (int)($h['tenor_bulan'] ?? 0);
        $cicilan_bln = (float)($h['cicilan_per_bulan'] ?? 0);
        if ($tenor > 0 && $cicilan_bln <= 0 && $h['total_hutang'] > 0) {
            $cicilan_bln = round($h['total_hutang'] / $tenor, 2);
        }

        $today_day = (int)date('j');
        $is_overdue = false;
        $is_due_soon = false;
        $days_left = 0;

        if (!$is_lunas && !$has_paid_this_month) {
            if ($due_day > 0) {
                if ($today_day > $due_day) {
                    $is_overdue = true;
                } elseif (($due_day - $today_day) <= 3) {
                    $is_due_soon = true;
                    $days_left = $due_day - $today_day;
                }
            } elseif (!empty($h['tenggat_waktu'])) {
                $today = date('Y-m-d');
                if ($today > $h['tenggat_waktu']) {
                    $is_overdue = true;
                }
            }
        }
      ?>
        <div class="card-box" style="margin-bottom: 0; padding: 16px; position: relative;">
          
          <!-- Top Row Header Card -->
          <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px;">
            <div>
              <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 4px; flex-wrap: wrap;">
                <span class="pill" style="padding: 2px 8px; font-size: 0.68rem; border: none; background: var(--blue-light); color: var(--blue-primary); font-weight: 700;">
                  <i class="bi <?= $kat_icon ?>"></i> <?= htmlspecialchars($kat_nama) ?>
                </span>
                
                <!-- Smart Billing Status Badge -->
                <?php if ($is_lunas): ?>
                  <span class="badge-status badge-status-lunas">
                    <i class="bi bi-check-circle-fill"></i> Lunas
                  </span>
                <?php elseif ($has_paid_this_month): ?>
                  <span class="badge-status badge-status-aman">
                    <i class="bi bi-patch-check-fill"></i> Bulan Ini Aman ✅
                  </span>
                <?php elseif ($is_overdue): ?>
                  <span class="badge-status badge-status-overdue">
                    <i class="bi bi-exclamation-triangle-fill"></i> Lewat Jatuh Tempo ⚠️
                  </span>
                <?php elseif ($is_due_soon): ?>
                  <span class="badge-status badge-status-due-soon">
                    <i class="bi bi-clock-history"></i> Jatuh Tempo <?= ($days_left == 0) ? 'Hari Ini!' : 'H-' . $days_left ?> ⏳
                  </span>
                <?php else: ?>
                  <span class="badge-status badge-status-unpaid">
                    <i class="bi bi-calendar3"></i> Belum Lunas
                  </span>
                <?php endif; ?>
              </div>

              <h4 style="font-size: 0.98rem; font-weight: 800; color: var(--text-dark); margin-bottom: 2px;">
                <?= htmlspecialchars($h['nama_penghutang']) ?>
              </h4>

              <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 500;">
                Tgl Pinjam: <?= formatTanggal($h['tanggal_pinjam']) ?>
                <?php if ($due_day > 0): ?>
                  &bull; <strong>Jatuh Tempo: Tiap tgl <?= $due_day ?></strong>
                <?php elseif (!empty($h['tenggat_waktu'])): ?>
                  &bull; Jatuh Tempo: <?= formatTanggal($h['tenggat_waktu']) ?>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <!-- Total & Sisa Info -->
          <div style="display: flex; justify-content: space-between; align-items: baseline; margin-top: 10px; margin-bottom: 6px;">
            <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">
              Total: <?= formatRupiah($h['total_hutang']) ?>
            </div>
            <div style="font-size: 1.05rem; font-weight: 800; color: <?= ($h['tipe'] === 'hutang') ? 'var(--red-main)' : 'var(--green-main)' ?>;">
              Sisa: <?= formatRupiah($h['sisa_hutang']) ?>
            </div>
          </div>

          <!-- Progress Bar Pelunasan -->
          <div class="progress-bar-bg">
            <div class="progress-bar-fill" style="width: <?= $progress ?>%; background-color: <?= ($is_lunas) ? 'var(--green-main)' : 'var(--blue-primary)' ?>;"></div>
          </div>
          <div style="font-size: 0.7rem; color: var(--text-muted); font-weight: 600; text-align: right; margin-top: 4px;">
            Terbayar <?= formatRupiah($terbayar) ?> (<?= $progress ?>%)
          </div>

          <!-- Installment & Due Date Banner -->
          <?php if ($tenor > 0 || $cicilan_bln > 0): ?>
            <div class="installment-banner">
              <i class="bi bi-calculator-fill" style="color: var(--blue-primary);"></i>
              <div>
                <strong>Cicilan: <?= formatRupiah($cicilan_bln) ?> / bln</strong>
                <?php if ($tenor > 0): ?> &bull; Tenor <?= $tenor ?> bln <?php endif; ?>
                <?php if (!empty($h['tenggat_waktu'])): ?> (Lunas: <?= date('M Y', strtotime($h['tenggat_waktu'])) ?>) <?php endif; ?>
              </div>
            </div>
          <?php endif; ?>

          <!-- Reactive Alerts -->
          <?php if (!$is_lunas && $has_paid_this_month): ?>
            <div class="alert-banner-safe">
              <i class="bi bi-shield-check"></i>
              <div>Tagihan bulan ini sudah dibayar (<?= formatRupiah($paid_this_month) ?>). Tagihan berikutnya tgl <?= $due_day ?: 15 ?> bulan depan.</div>
            </div>
          <?php elseif (!$is_lunas && $is_overdue): ?>
            <div class="alert-banner-overdue">
              <i class="bi bi-exclamation-octagon-fill"></i>
              <div>Perhatian! Sudah lewat tanggal jatuh tempo (tgl <?= $due_day ?: 'akhir' ?>) dan belum ada pembayaran bulan ini.</div>
            </div>
          <?php endif; ?>

          <?php if (!empty($h['keterangan'])): ?>
            <div style="font-size: 0.75rem; color: var(--text-body); background: #f8fafc; padding: 8px; border-radius: 8px; margin-top: 8px;">
              <i class="bi bi-info-circle"></i> <?= htmlspecialchars($h['keterangan']) ?>
            </div>
          <?php endif; ?>

          <!-- Action Buttons -->
          <div style="display: flex; gap: 8px; margin-top: 14px; padding-top: 12px; border-top: 1px dashed var(--border-light);">
            <?php if (!$is_lunas): ?>
              <button class="btn btn-primary js-bayar-modal" 
                data-id="<?= $h['id'] ?>"
                data-nama="<?= htmlspecialchars($h['nama_penghutang']) ?>"
                data-sisa="<?= (int)$h['sisa_hutang'] ?>"
                data-cicilan="<?= (int)$cicilan_bln ?>"
                data-tipe="<?= $h['tipe'] ?>"
                style="padding: 8px 14px; font-size: 0.78rem;">
                <i class="bi bi-cash-stack"></i> Bayar Cicilan
              </button>
            <?php endif; ?>

            <a href="riwayat_hutang.php?id=<?= $h['id'] ?>" class="btn btn-outline" style="padding: 8px 12px; font-size: 0.78rem; width: auto; text-decoration: none;">
              <i class="bi bi-clock-history"></i> Log (<?= $h['total_cicilan'] ?>)
            </a>

            <button class="btn-sm-action del" onclick="confirmDelete('proses_hutang.php?aksi=hapus&id=<?= $h['id'] ?>', 'Catatan <?= htmlspecialchars($h['nama_penghutang']) ?>')" style="padding: 8px 10px;">
              <i class="bi bi-trash"></i>
            </button>
          </div>

        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

</div>

<!-- Floating Action Button (+ Catat Hutang / Piutang) Identik APK -->
<div style="position: fixed; bottom: 76px; right: 20px; z-index: 999;">
  <button type="button" class="js-open-add-hutang" style="background: <?= ($tipe === 'hutang') ? 'linear-gradient(135deg, #dc2626 0%, #b91c1c 100%)' : 'linear-gradient(135deg, #059669 0%, #047857 100%)' ?>; color: #ffffff; border: none; border-radius: 9999px; padding: 12px 20px; display: flex; align-items: center; gap: 8px; font-weight: 800; font-size: 0.85rem; box-shadow: 0 8px 24px rgba(0, 0, 0, 0.25); cursor: pointer;">
    <i class="bi bi-plus-lg" style="font-size: 1.1rem; font-weight: 900;"></i>
    <span>Catat <?= ($tipe === 'hutang') ? 'Hutang' : 'Piutang' ?></span>
  </button>
</div>

<!-- Modal Tambah Hutang Bottom Sheet -->
<div class="modal-overlay" id="addHutangModal">
  <div class="modal-sheet">
    <div class="modal-handle-bar"></div>
    <div class="modal-header">
      <h3 class="modal-title">Tambah Catatan Hutang / Piutang</h3>
      <button class="modal-close js-close-add-hutang">&times;</button>
    </div>
    
    <form action="proses_hutang.php?aksi=tambah" method="POST" id="formAddHutang">
      <div class="form-group">
        <label class="form-label">Tipe Catatan</label>
        <select name="tipe" class="form-select" required>
          <option value="hutang" <?= ($tipe === 'hutang') ? 'selected' : '' ?>>Hutang Saya (Saya Pinjam / Punya Tanggungan)</option>
          <option value="piutang" <?= ($tipe === 'piutang') ? 'selected' : '' ?>>Piutang (Orang Lain Pinjam ke Saya)</option>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label">Kategori Hutang / Pinjaman</label>
        <select name="kategori_hutang" class="form-select" required>
          <option value="Kartu Kredit">💳 Kartu Kredit (BCA, Mandiri, BRI, dll)</option>
          <option value="Pinjaman Bank">🏦 Pinjaman Bank (KPR, KTA, Kur, dll)</option>
          <option value="Leasing / Kendaraan">🛵 Leasing / Kendaraan (Motor / Mobil)</option>
          <option value="Pinjaman Online">📱 Pinjaman Online (Pinjol / Paylater)</option>
          <option value="Perorangan / Teman">👤 Perorangan / Teman / Keluarga</option>
          <option value="Lainnya">📦 Lain-lain</option>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label">Nama Kreditur / Debitur / Bank</label>
        <input type="text" name="nama_penghutang" class="form-control" placeholder="Contoh: Cicilan Motor Vario, Bank Mandiri, Budi" required>
      </div>

      <div class="form-group">
        <label class="form-label">Total Pinjaman / Pokok Hutang (Rp)</label>
        <input type="text" name="total_hutang" id="add_total_hutang" class="form-control js-currency" placeholder="0" required style="font-size: 1.15rem; font-weight: 800;">
      </div>

      <!-- Mode Cicilan & Tenor Toggle -->
      <div style="background: #f8fafc; border: 1px solid var(--border-light); border-radius: var(--radius-sm); padding: 12px; margin-bottom: 14px;">
        <label style="display: flex; align-items: center; gap: 8px; font-size: 0.82rem; font-weight: 700; cursor: pointer; color: var(--text-dark);">
          <input type="checkbox" id="toggleInstallmentMode" checked style="width: 18px; height: 18px; accent-color: var(--blue-primary);">
          Aktifkan Mode Cicilan & Tenor Otomatis
        </label>

        <div id="installmentInputsSection" style="margin-top: 12px;">
          <div class="form-group" style="margin-bottom: 6px;">
            <label class="form-label" style="font-size: 0.75rem;">Tenor Pinjaman (Jumlah Bulan)</label>
            <input type="number" name="tenor_bulan" id="add_tenor_bulan" class="form-control" placeholder="Contoh: 33" min="1" max="360" value="12">
          </div>

          <!-- Quick Chips Tenor -->
          <div class="tenor-chips-grid">
            <span class="tenor-chip" data-tenor="6">6 Bln</span>
            <span class="tenor-chip" data-tenor="12">12 Bln</span>
            <span class="tenor-chip" data-tenor="24">24 Bln</span>
            <span class="tenor-chip" data-tenor="33">33 Bln</span>
            <span class="tenor-chip" data-tenor="36">36 Bln</span>
            <span class="tenor-chip" data-tenor="48">48 Bln</span>
          </div>

          <div class="form-group" style="margin-bottom: 6px;">
            <label class="form-label" style="font-size: 0.75rem;">Tanggal Jatuh Tempo Tagihan (Tiap Tanggal 1 - 31)</label>
            <input type="number" name="jatuh_tempo_hari" id="add_due_day" class="form-control" placeholder="Contoh: 15" min="1" max="31" value="15">
          </div>

          <!-- Live Glassmorphic Simulation Box -->
          <div class="installment-simulation-box" id="simulationBox">
            <div style="font-size: 0.72rem; color: var(--blue-primary); font-weight: 800; text-transform: uppercase;">
              <i class="bi bi-calculator-fill"></i> Hasil Kalkulasi Cicilan
            </div>
            <div style="display: flex; justify-content: space-between; align-items: baseline; margin-top: 6px;">
              <div style="font-size: 0.78rem; color: var(--text-muted); font-weight: 600;">Cicilan Per Bulan:</div>
              <div style="font-size: 1.05rem; font-weight: 800; color: var(--blue-primary);" id="simCicilanDisplay">Rp 0 / bln</div>
            </div>
            <div style="display: flex; justify-content: space-between; align-items: baseline; margin-top: 4px;">
              <div style="font-size: 0.78rem; color: var(--text-muted); font-weight: 600;">Estimasi Lunas:</div>
              <div style="font-size: 0.85rem; font-weight: 700; color: var(--green-main);" id="simLunasDisplay">-</div>
            </div>
            <input type="hidden" name="cicilan_per_bulan" id="add_cicilan_per_bulan" value="0">
          </div>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Tanggal Pinjam / Akad</label>
        <input type="date" name="tanggal_pinjam" id="add_tanggal_pinjam" class="form-control" value="<?= date('Y-m-d') ?>" required>
      </div>

      <div class="form-group">
        <label class="form-label">Tenggat Akhir Pelunasan (Opsional)</label>
        <input type="date" name="tenggat_waktu" id="add_tenggat_waktu" class="form-control">
      </div>

      <div class="form-group">
        <label class="form-label">Keterangan / Catatan Tambahan</label>
        <input type="text" name="keterangan" class="form-control" placeholder="Contoh: Cicilan motor Vario 160cc">
      </div>

      <div style="display: flex; gap: 10px; margin-top: 20px;">
        <button type="button" class="btn btn-outline js-close-add-hutang">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Catatan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Bayar Cicilan Bottom Sheet -->
<div class="modal-overlay" id="bayarModal">
  <div class="modal-sheet">
    <div class="modal-handle-bar"></div>
    <div class="modal-header">
      <h3 class="modal-title">Bayar Cicilan / Tagihan</h3>
      <button class="modal-close js-close-bayar">&times;</button>
    </div>
    
    <form action="proses_hutang.php?aksi=bayar" method="POST">
      <input type="hidden" name="id_hutang" id="bayar_id_hutang">
      
      <div style="background: var(--blue-soft); padding: 12px 14px; border-radius: var(--radius-sm); margin-bottom: 16px;">
        <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;" id="bayar_nama_display">Hutang Ke: -</div>
        <div style="font-size: 1rem; font-weight: 800; color: var(--blue-primary); margin-top: 2px;" id="bayar_sisa_display">Sisa Tagihan: Rp 0</div>
      </div>

      <div class="form-group">
        <label class="form-label">Jumlah Pembayaran (Rp)</label>
        <input type="text" name="jumlah_bayar" id="bayar_jumlah_input" class="form-control js-currency" placeholder="0" required style="font-size: 1.2rem; font-weight: 800;">
        <div id="quickPayBox" style="margin-top: 6px; display: none;">
          <button type="button" id="btnPay1xInstallment" class="btn btn-outline" style="padding: 4px 10px; font-size: 0.74rem; width: auto;">
            ⚡ Bayar 1x Cicilan (<span id="quickInstallmentText">Rp 0</span>)
          </button>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Tanggal Bayar</label>
        <input type="date" name="tanggal_bayar" class="form-control" value="<?= date('Y-m-d') ?>" required>
      </div>

      <div class="form-group">
        <label class="form-label">Catatan Pembayaran</label>
        <input type="text" name="keterangan" class="form-control" placeholder="Contoh: Bayar cicilan via transfer">
      </div>

      <div style="margin-bottom: 16px;">
        <label style="display: flex; align-items: center; gap: 8px; font-size: 0.8rem; font-weight: 600; cursor: pointer;">
          <input type="checkbox" name="catat_transaksi" value="1" checked style="width: 18px; height: 18px; accent-color: var(--blue-primary);">
          Otomatis catat pembayaran ini ke arus kas transaksi (Pengeluaran/Pemasukan)
        </label>
      </div>

      <div style="display: flex; gap: 10px; margin-top: 20px;">
        <button type="button" class="btn btn-outline js-close-bayar">Batal</button>
        <button type="submit" class="btn btn-primary">Konfirmasi Pembayaran</button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const addModal = document.getElementById('addHutangModal');
  const openAddBtns = document.querySelectorAll('.js-open-add-hutang');
  const closeAddBtns = document.querySelectorAll('.js-close-add-hutang');

  openAddBtns.forEach(b => b.addEventListener('click', (e) => {
    e.preventDefault();
    addModal.classList.add('active');
    updateSimulation();
  }));
  closeAddBtns.forEach(b => b.addEventListener('click', () => addModal.classList.remove('active')));

  const toggleInstallment = document.getElementById('toggleInstallmentMode');
  const installmentSection = document.getElementById('installmentInputsSection');
  const totalHutangInput = document.getElementById('add_total_hutang');
  const tenorInput = document.getElementById('add_tenor_bulan');
  const dueDayInput = document.getElementById('add_due_day');
  const tglPinjamInput = document.getElementById('add_tanggal_pinjam');
  const tenggatInput = document.getElementById('add_tenggat_waktu');
  const simCicilan = document.getElementById('simCicilanDisplay');
  const simLunas = document.getElementById('simLunasDisplay');
  const cicilanHidden = document.getElementById('add_cicilan_per_bulan');

  function updateSimulation() {
    if (!toggleInstallment.checked) {
      installmentSection.style.display = 'none';
      return;
    }
    installmentSection.style.display = 'block';

    const rawTotal = totalHutangInput.value.replace(/\D/g, '');
    const total = parseFloat(rawTotal) || 0;
    const tenor = parseInt(tenorInput.value, 10) || 0;
    const startDate = new Date(tglPinjamInput.value || Date.now());

    if (total > 0 && tenor > 0) {
      const perBln = Math.round(total / tenor);
      simCicilan.innerText = 'Rp ' + perBln.toLocaleString('id-ID') + ' / bln';
      cicilanHidden.value = perBln;

      const endDate = new Date(startDate);
      endDate.setMonth(endDate.getMonth() + tenor);
      const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
      simLunas.innerText = months[endDate.getMonth()] + ' ' + endDate.getFullYear();

      // Auto update tenggat waktu jika kosong
      const yyyy = endDate.getFullYear();
      const mm = String(endDate.getMonth() + 1).padStart(2, '0');
      const dd = String(Math.min(endDate.getDate(), parseInt(dueDayInput.value, 10) || 15)).padStart(2, '0');
      tenggatInput.value = `${yyyy}-${mm}-${dd}`;
    } else {
      simCicilan.innerText = 'Rp 0 / bln';
      simLunas.innerText = '-';
      cicilanHidden.value = '0';
    }
  }

  if (toggleInstallment) {
    toggleInstallment.addEventListener('change', updateSimulation);
  }
  if (totalHutangInput) totalHutangInput.addEventListener('input', updateSimulation);
  if (tenorInput) tenorInput.addEventListener('input', updateSimulation);
  if (dueDayInput) dueDayInput.addEventListener('input', updateSimulation);
  if (tglPinjamInput) tglPinjamInput.addEventListener('change', updateSimulation);

  // Quick Chips Tenor
  document.querySelectorAll('.tenor-chip').forEach(chip => {
    chip.addEventListener('click', () => {
      document.querySelectorAll('.tenor-chip').forEach(c => c.classList.remove('active'));
      chip.classList.add('active');
      tenorInput.value = chip.dataset.tenor;
      updateSimulation();
    });
  });

  // Modal Bayar
  const bayarModal = document.getElementById('bayarModal');
  const openBayarBtns = document.querySelectorAll('.js-bayar-modal');
  const closeBayarBtns = document.querySelectorAll('.js-close-bayar');
  const quickPayBox = document.getElementById('quickPayBox');
  const btnPay1x = document.getElementById('btnPay1xInstallment');
  const quickInstallmentText = document.getElementById('quickInstallmentText');

  openBayarBtns.forEach(b => b.addEventListener('click', () => {
    document.getElementById('bayar_id_hutang').value = b.dataset.id;
    document.getElementById('bayar_nama_display').innerText = (b.dataset.tipe === 'hutang' ? 'Hutang Ke: ' : 'Piutang Dari: ') + b.dataset.nama;
    document.getElementById('bayar_sisa_display').innerText = 'Sisa: Rp ' + parseInt(b.dataset.sisa).toLocaleString('id-ID');
    
    const cicilan = parseInt(b.dataset.cicilan, 10) || 0;
    if (cicilan > 0 && cicilan < parseInt(b.dataset.sisa, 10)) {
      quickPayBox.style.display = 'block';
      quickInstallmentText.innerText = 'Rp ' + cicilan.toLocaleString('id-ID');
      btnPay1x.onclick = () => {
        document.getElementById('bayar_jumlah_input').value = cicilan.toLocaleString('id-ID');
      };
      document.getElementById('bayar_jumlah_input').value = cicilan.toLocaleString('id-ID');
    } else {
      quickPayBox.style.display = 'none';
      document.getElementById('bayar_jumlah_input').value = parseInt(b.dataset.sisa).toLocaleString('id-ID');
    }

    bayarModal.classList.add('active');
  }));

  closeBayarBtns.forEach(b => b.addEventListener('click', () => bayarModal.classList.remove('active')));
});
</script>

<?php 
require_once __DIR__ . '/includes/navbar.php';
require_once __DIR__ . '/includes/footer.php'; 
?>
