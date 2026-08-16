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
  <p class="page-nav-sub">Catat kartu kredit, bank, pinjaman & pelunasan</p>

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
      <div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> Catatan berhasil ditambahkan!</div>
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
      <div style="font-size: 0.7rem; color: var(--text-muted); margin-top: 4px;">Kartu Kredit, Bank, dll</div>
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
      ?>
        <div class="card-box" style="margin-bottom: 0; padding: 16px; position: relative;">
          
          <!-- Top Row Header Card -->
          <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px;">
            <div>
              <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 4px;">
                <span class="pill" style="padding: 2px 8px; font-size: 0.68rem; border: none; background: var(--blue-light); color: var(--blue-primary); font-weight: 700;">
                  <i class="bi <?= $kat_icon ?>"></i> <?= htmlspecialchars($kat_nama) ?>
                </span>
                <span class="pill" style="padding: 2px 8px; font-size: 0.68rem; border: none; background: <?= ($h['status'] === 'lunas') ? 'var(--green-soft)' : 'var(--red-soft)' ?>; color: <?= ($h['status'] === 'lunas') ? '#047857' : '#b91c1c' ?>;">
                  <?= ($h['status'] === 'lunas') ? 'LUNAS' : 'Belum Lunas' ?>
                </span>
              </div>
              <h4 style="font-size: 0.95rem; font-weight: 800; color: var(--text-dark); margin-bottom: 2px;">
                <?= htmlspecialchars($h['nama_penghutang']) ?>
              </h4>
              <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 500;">
                Tgl Pinjam: <?= formatTanggal($h['tanggal_pinjam']) ?>
                <?= $h['tenggat_waktu'] ? ' &bull; Jatuh Tempo: ' . formatTanggal($h['tenggat_waktu']) : '' ?>
              </div>
            </div>
          </div>

          <!-- Total & Sisa Info -->
          <div style="display: flex; justify-content: space-between; align-items: baseline; margin-top: 10px; margin-bottom: 6px;">
            <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">
              Total: <?= formatRupiah($h['total_hutang']) ?>
            </div>
            <div style="font-size: 1rem; font-weight: 800; color: <?= ($h['tipe'] === 'hutang') ? 'var(--red-main)' : 'var(--green-main)' ?>;">
              Sisa: <?= formatRupiah($h['sisa_hutang']) ?>
            </div>
          </div>

          <!-- Progress Bar Pelunasan -->
          <div class="progress-bar-bg">
            <div class="progress-bar-fill" style="width: <?= $progress ?>%; background-color: <?= ($h['status'] === 'lunas') ? 'var(--green-main)' : 'var(--blue-primary)' ?>;"></div>
          </div>
          <div style="font-size: 0.7rem; color: var(--text-muted); font-weight: 600; text-align: right; margin-top: 4px;">
            Terbayar <?= formatRupiah($terbayar) ?> (<?= $progress ?>%)
          </div>

          <?php if (!empty($h['keterangan'])): ?>
            <div style="font-size: 0.75rem; color: var(--text-body); background: #f8fafc; padding: 8px; border-radius: 8px; margin-top: 8px;">
              <i class="bi bi-info-circle"></i> <?= htmlspecialchars($h['keterangan']) ?>
            </div>
          <?php endif; ?>

          <!-- Action Buttons -->
          <div style="display: flex; gap: 8px; margin-top: 14px; padding-top: 12px; border-top: 1px dashed var(--border-light);">
            <?php if ($h['status'] !== 'lunas'): ?>
              <button class="btn btn-primary js-bayar-modal" 
                data-id="<?= $h['id'] ?>"
                data-nama="<?= htmlspecialchars($h['nama_penghutang']) ?>"
                data-sisa="<?= (int)$h['sisa_hutang'] ?>"
                data-tipe="<?= $h['tipe'] ?>"
                style="padding: 8px 14px; font-size: 0.78rem;">
                <i class="bi bi-cash-stack"></i> Bayar Cicilan
              </button>
            <?php endif; ?>

            <a href="riwayat_hutang.php?id=<?= $h['id'] ?>" class="btn btn-outline" style="padding: 8px 12px; font-size: 0.78rem; width: auto; text-decoration: none;">
              <i class="bi bi-clock-history"></i> Log Cicilan (<?= $h['total_cicilan'] ?>)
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

<!-- Modal Tambah Hutang Bottom Sheet -->
<div class="modal-overlay" id="addHutangModal">
  <div class="modal-sheet">
    <div class="modal-handle-bar"></div>
    <div class="modal-header">
      <h3 class="modal-title">Tambah Catatan Hutang / Piutang</h3>
      <button class="modal-close js-close-add-hutang">&times;</button>
    </div>
    
    <form action="proses_hutang.php?aksi=tambah" method="POST">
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
          <option value="Perorangan / Teman">👤 Perorangan / Teman / Keluarga</option>
          <option value="Leasing / Kendaraan">🛵 Leasing / Kendaraan (Motor / Mobil)</option>
          <option value="Pinjaman Online">📱 Pinjaman Online (Pinjol / Paylater)</option>
          <option value="Lainnya">📦 Lain-lain</option>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label">Nama Kartu Kredit / Bank / Orang</label>
        <input type="text" name="nama_penghutang" class="form-control" placeholder="Contoh: Kartu Kredit BCA Visa, Mandiri KPR, Budi" required>
      </div>

      <div class="form-group">
        <label class="form-label">Total Pinjaman / Tagihan (Rp)</label>
        <input type="text" name="total_hutang" class="form-control js-currency" placeholder="0" required style="font-size: 1.15rem; font-weight: 800;">
      </div>

      <div class="form-group">
        <label class="form-label">Tanggal Pinjam / Tagihan</label>
        <input type="date" name="tanggal_pinjam" class="form-control" value="<?= date('Y-m-d') ?>" required>
      </div>

      <div class="form-group">
        <label class="form-label">Jatuh Tempo (Opsional)</label>
        <input type="date" name="tenggat_waktu" class="form-control">
      </div>

      <div class="form-group">
        <label class="form-label">Keterangan / Catatan Tambahan</label>
        <input type="text" name="keterangan" class="form-control" placeholder="Contoh: Limit tagihan bulan ini, pinjaman usaha">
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
      </div>

      <div class="form-group">
        <label class="form-label">Tanggal Bayar</label>
        <input type="date" name="tanggal_bayar" class="form-control" value="<?= date('Y-m-d') ?>" required>
      </div>

      <div class="form-group">
        <label class="form-label">Catatan Pembayaran</label>
        <input type="text" name="keterangan" class="form-control" placeholder="Contoh: Bayar tagihan dari gaji bulanan">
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
  }));
  closeAddBtns.forEach(b => b.addEventListener('click', () => addModal.classList.remove('active')));

  const bayarModal = document.getElementById('bayarModal');
  const openBayarBtns = document.querySelectorAll('.js-bayar-modal');
  const closeBayarBtns = document.querySelectorAll('.js-close-bayar');

  openBayarBtns.forEach(b => b.addEventListener('click', () => {
    document.getElementById('bayar_id_hutang').value = b.dataset.id;
    document.getElementById('bayar_nama_display').innerText = (b.dataset.tipe === 'hutang' ? 'Hutang Ke: ' : 'Piutang Dari: ') + b.dataset.nama;
    document.getElementById('bayar_sisa_display').innerText = 'Sisa: Rp ' + parseInt(b.dataset.sisa).toLocaleString('id-ID');
    document.getElementById('bayar_jumlah_input').value = parseInt(b.dataset.sisa).toLocaleString('id-ID');
    bayarModal.classList.add('active');
  }));

  closeBayarBtns.forEach(b => b.addEventListener('click', () => bayarModal.classList.remove('active')));
});
</script>

<?php 
require_once __DIR__ . '/includes/navbar.php';
require_once __DIR__ . '/includes/footer.php'; 
?>
