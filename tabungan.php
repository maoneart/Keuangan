<?php
// tabungan.php
require_once __DIR__ . '/config/database.php';
checkAuth();

$pageTitle = "Catatan Tabungan & Target Impian";
require_once __DIR__ . '/includes/header.php';

$user_id = getUserId();
$status_filter = $_GET['status_filter'] ?? 'berlangsung';

// Query Tabungan milik user ini
$sql = "SELECT t.*, 
        (SELECT COUNT(*) FROM setoran_tabungan s WHERE s.id_tabungan = t.id) as total_setoran
        FROM tabungan t 
        WHERE t.id_user = ?";
$params = [$user_id];

if ($status_filter !== 'all') {
    $sql .= " AND t.status = ?";
    $params[] = $status_filter;
}

$sql .= " ORDER BY t.status ASC, t.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tabungan_list = $stmt->fetchAll();

// Total Ringkasan Tabungan
$stmt_tk = $pdo->prepare("SELECT SUM(saldo_terkumpul) as total FROM tabungan WHERE id_user = ?");
$stmt_tk->execute([$user_id]);
$tot_terkumpul = (float)($stmt_tk->fetch()['total'] ?? 0);

$stmt_tg = $pdo->prepare("SELECT SUM(target_jumlah) as total FROM tabungan WHERE id_user = ? AND status = 'berlangsung'");
$stmt_tg->execute([$user_id]);
$tot_target = (float)($stmt_tg->fetch()['total'] ?? 0);
?>

<!-- Light Header for Tabungan Page -->
<div class="page-light-header">
  <div class="header-nav-row">
    <a href="index.php" class="back-btn"><i class="bi bi-chevron-left"></i></a>
    <h2 class="page-nav-title">Savings & Target Goals</h2>
    <button class="icon-link-btn js-open-add-tabungan" style="border: none; cursor: pointer; background: transparent; font-size: 1.2rem;" title="Tambah Target Tabungan">
      <i class="bi bi-plus-circle-fill" style="color: var(--emerald-main, #059669);"></i>
    </button>
  </div>
  <p class="page-nav-sub">Rencanakan target impian & tabung secara berkala</p>
</div>

<div class="content-area" style="padding-top: 16px;">

  <!-- Notifications & Balance Error Alerts -->
  <?php if (isset($_GET['status'])): ?>
    <?php if ($_GET['status'] === 'success_add'): ?>
      <div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> Target tabungan impian berhasil dibuat!</div>
    <?php elseif ($_GET['status'] === 'success_setor'): ?>
      <div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> Setoran tabungan berhasil & saldo impian bertambah!</div>
    <?php elseif ($_GET['status'] === 'success_delete'): ?>
      <div class="alert alert-success"><i class="bi bi-trash-fill"></i> Target tabungan berhasil dihapus.</div>
    <?php elseif ($_GET['status'] === 'error_saldo'): ?>
      <div class="alert alert-danger" style="flex-direction: column; align-items: flex-start; gap: 4px;">
        <div style="font-weight: 800;"><i class="bi bi-x-circle-fill"></i> Setoran Ditolak! Saldo Kas Tidak Mencukupi</div>
        <div style="font-size: 0.78rem;">
          Saldo kas Anda saat ini <strong><?= formatRupiah($_GET['saldo'] ?? 0) ?></strong>. 
          Anda tidak dapat menabung sebesar <strong><?= formatRupiah($_GET['disetor'] ?? 0) ?></strong> sebelum menambah saldo pemasukan kas.
        </div>
      </div>
    <?php endif; ?>
  <?php endif; ?>

  <!-- Summary Cards Side-by-Side -->
  <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 18px;">
    <div class="card-box" style="margin-bottom: 0; padding: 14px; background: #ffffff;">
      <div style="font-size: 0.7rem; color: var(--text-muted); font-weight: 800; text-transform: uppercase;">Total Tabungan Terkumpul</div>
      <div style="font-size: 1.1rem; font-weight: 800; color: var(--green-main); margin-top: 4px;">
        <?= formatRupiah($tot_terkumpul) ?>
      </div>
      <div style="font-size: 0.7rem; color: var(--text-muted); margin-top: 4px;">Dana Terkumpul</div>
    </div>

    <div class="card-box" style="margin-bottom: 0; padding: 14px; background: #ffffff;">
      <div style="font-size: 0.7rem; color: var(--text-muted); font-weight: 800; text-transform: uppercase;">Target Tabungan Aktif</div>
      <div style="font-size: 1.1rem; font-weight: 800; color: var(--blue-primary); margin-top: 4px;">
        <?= formatRupiah($tot_target) ?>
      </div>
      <div style="font-size: 0.7rem; color: var(--text-muted); margin-top: 4px;">Impian Berlangsung</div>
    </div>
  </div>

  <!-- Status Filter Pills -->
  <div class="filter-pills">
    <a href="tabungan.php?status_filter=berlangsung" class="pill <?= ($status_filter === 'berlangsung') ? 'active' : '' ?>">Berlangsung</a>
    <a href="tabungan.php?status_filter=tercapai" class="pill <?= ($status_filter === 'tercapai') ? 'active' : '' ?>">Tercapai 🎉</a>
    <a href="tabungan.php?status_filter=all" class="pill <?= ($status_filter === 'all') ? 'active' : '' ?>">Semua Target</a>
  </div>

  <!-- Section Label -->
  <div class="section-label">
    <span>TARGET TABUNGAN IMPIAN</span>
    <a href="#" class="js-open-add-tabungan">+ Buat Target Baru</a>
  </div>

  <?php if (empty($tabungan_list)): ?>
    <div class="card-box empty-state">
      <i class="bi bi-piggy-bank"></i>
      <p>Belum ada target tabungan impian.</p>
    </div>
  <?php else: ?>
    <div style="display: flex; flex-direction: column; gap: 12px; margin-bottom: 24px;">
      <?php foreach ($tabungan_list as $t): 
        $progress = ($t['target_jumlah'] > 0) ? min(100, round(($t['saldo_terkumpul'] / $t['target_jumlah']) * 100)) : 0;
      ?>
        <div class="card-box" style="margin-bottom: 0; padding: 16px; position: relative;">
          
          <!-- Top Row Header Card -->
          <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px;">
            <div>
              <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 4px;">
                <span class="pill" style="padding: 2px 8px; font-size: 0.68rem; border: none; background: <?= ($t['status'] === 'tercapai') ? 'var(--green-soft)' : 'var(--blue-light)' ?>; color: <?= ($t['status'] === 'tercapai') ? '#047857' : 'var(--blue-primary)' ?>; font-weight: 700;">
                  <?= ($t['status'] === 'tercapai') ? 'TERCAPAI 🎉' : 'Berlangsung' ?>
                </span>
              </div>
              <h4 style="font-size: 0.95rem; font-weight: 800; color: var(--text-dark); margin-bottom: 2px;">
                <?= htmlspecialchars($t['nama_tabungan']) ?>
              </h4>
              <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 500;">
                Target Selesai: <?= $t['tenggat_waktu'] ? formatTanggal($t['tenggat_waktu']) : 'Tanpa Batas Waktu' ?>
              </div>
            </div>
          </div>

          <!-- Terkumpul & Target Info -->
          <div style="display: flex; justify-content: space-between; align-items: baseline; margin-top: 10px; margin-bottom: 6px;">
            <div style="font-size: 0.95rem; font-weight: 800; color: var(--green-main);">
              <?= formatRupiah($t['saldo_terkumpul']) ?>
            </div>
            <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">
              Target: <?= formatRupiah($t['target_jumlah']) ?>
            </div>
          </div>

          <!-- Progress Bar Tabungan -->
          <div class="progress-bar-bg">
            <div class="progress-bar-fill" style="width: <?= $progress ?>%; background-color: <?= ($t['status'] === 'tercapai') ? 'var(--green-main)' : '#059669' ?>;"></div>
          </div>
          <div style="font-size: 0.7rem; color: var(--text-muted); font-weight: 600; text-align: right; margin-top: 4px;">
            Terkumpul <?= $progress ?>%
          </div>

          <?php if (!empty($t['keterangan'])): ?>
            <div style="font-size: 0.75rem; color: var(--text-body); background: #f8fafc; padding: 8px; border-radius: 8px; margin-top: 8px;">
              <i class="bi bi-info-circle"></i> <?= htmlspecialchars($t['keterangan']) ?>
            </div>
          <?php endif; ?>

          <!-- Action Buttons -->
          <div style="display: flex; gap: 8px; margin-top: 14px; padding-top: 12px; border-top: 1px dashed var(--border-light);">
            <?php if ($t['status'] !== 'tercapai'): ?>
              <button class="btn btn-primary js-setor-modal" 
                data-id="<?= $t['id'] ?>"
                data-nama="<?= htmlspecialchars($t['nama_tabungan']) ?>"
                data-terkumpul="<?= (int)$t['saldo_terkumpul'] ?>"
                data-target="<?= (int)$t['target_jumlah'] ?>"
                style="padding: 8px 14px; font-size: 0.78rem; background: linear-gradient(135deg, #059669 0%, #047857 100%);">
                <i class="bi bi-plus-circle"></i> Setor Tabungan
              </button>
            <?php endif; ?>

            <a href="riwayat_tabungan.php?id=<?= $t['id'] ?>" class="btn btn-outline" style="padding: 8px 12px; font-size: 0.78rem; width: auto; text-decoration: none;">
              <i class="bi bi-clock-history"></i> Log Setoran (<?= $t['total_setoran'] ?>)
            </a>

            <button class="btn-sm-action del" onclick="confirmDelete('proses_tabungan.php?aksi=hapus&id=<?= $t['id'] ?>', 'Target <?= htmlspecialchars($t['nama_tabungan']) ?>')" style="padding: 8px 10px;">
              <i class="bi bi-trash"></i>
            </button>
          </div>

        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

</div>

<!-- Modal Tambah Target Tabungan Bottom Sheet -->
<div class="modal-overlay" id="addTabunganModal">
  <div class="modal-sheet">
    <div class="modal-handle-bar"></div>
    <div class="modal-header">
      <h3 class="modal-title">Buat Target Tabungan Impian</h3>
      <button class="modal-close js-close-add-tabungan">&times;</button>
    </div>
    
    <form action="proses_tabungan.php?aksi=tambah" method="POST">
      <div class="form-group">
        <label class="form-label">Nama Impian / Barang Target</label>
        <input type="text" name="nama_tabungan" class="form-control" placeholder="Contoh: Beli Laptop Baru, DP Rumah, Liburan Bali" required>
      </div>

      <div class="form-group">
        <label class="form-label">Target Jumlah Tabungan (Rp)</label>
        <input type="text" name="target_jumlah" class="form-control js-currency" placeholder="0" required style="font-size: 1.15rem; font-weight: 800;">
      </div>

      <div class="form-group">
        <label class="form-label">Target Selesai / Tenggat Waktu (Opsional)</label>
        <input type="date" name="tenggat_waktu" class="form-control">
      </div>

      <div class="form-group">
        <label class="form-label">Keterangan / Catatan Alasan</label>
        <input type="text" name="keterangan" class="form-control" placeholder="Contoh: Tabung dari menyisihkan 10% gaji">
      </div>

      <div style="display: flex; gap: 10px; margin-top: 20px;">
        <button type="button" class="btn btn-outline js-close-add-tabungan">Batal</button>
        <button type="submit" class="btn btn-primary" style="background: linear-gradient(135deg, #059669 0%, #047857 100%);">Simpan Target Impian</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Setor Tabungan Bottom Sheet -->
<div class="modal-overlay" id="setorModal">
  <div class="modal-sheet">
    <div class="modal-handle-bar"></div>
    <div class="modal-header">
      <h3 class="modal-title">Setor Tabungan</h3>
      <button class="modal-close js-close-setor">&times;</button>
    </div>
    
    <form action="proses_tabungan.php?aksi=setor" method="POST">
      <input type="hidden" name="id_tabungan" id="setor_id_tabungan">
      
      <div style="background: var(--green-soft); padding: 12px 14px; border-radius: var(--radius-sm); margin-bottom: 16px;">
        <div style="font-size: 0.75rem; color: #047857; font-weight: 600;" id="setor_nama_display">Target: -</div>
        <div style="font-size: 1rem; font-weight: 800; color: #047857; margin-top: 2px;" id="setor_info_display">Terkumpul: Rp 0 / Target: Rp 0</div>
      </div>

      <div class="form-group">
        <label class="form-label">Jumlah Uang Disetorkan (Rp)</label>
        <input type="text" name="jumlah_setor" class="form-control js-currency" placeholder="0" required style="font-size: 1.2rem; font-weight: 800;">
      </div>

      <div class="form-group">
        <label class="form-label">Tanggal Setor</label>
        <input type="date" name="tanggal_setor" class="form-control" value="<?= date('Y-m-d') ?>" required>
      </div>

      <div class="form-group">
        <label class="form-label">Catatan Setoran</label>
        <input type="text" name="keterangan" class="form-control" placeholder="Contoh: Sisihan bonus bulanan">
      </div>

      <div style="display: flex; gap: 10px; margin-top: 20px;">
        <button type="button" class="btn btn-outline js-close-setor">Batal</button>
        <button type="submit" class="btn btn-primary" style="background: linear-gradient(135deg, #059669 0%, #047857 100%);">Konfirmasi Setoran</button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const addModal = document.getElementById('addTabunganModal');
  const openAddBtns = document.querySelectorAll('.js-open-add-tabungan');
  const closeAddBtns = document.querySelectorAll('.js-close-add-tabungan');

  openAddBtns.forEach(b => b.addEventListener('click', (e) => {
    e.preventDefault();
    addModal.classList.add('active');
  }));
  closeAddBtns.forEach(b => b.addEventListener('click', () => addModal.classList.remove('active')));

  const setorModal = document.getElementById('setorModal');
  const openSetorBtns = document.querySelectorAll('.js-setor-modal');
  const closeSetorBtns = document.querySelectorAll('.js-close-setor');

  openSetorBtns.forEach(b => b.addEventListener('click', () => {
    document.getElementById('setor_id_tabungan').value = b.dataset.id;
    document.getElementById('setor_nama_display').innerText = 'Target: ' + b.dataset.nama;
    document.getElementById('setor_info_display').innerText = 'Terkumpul: Rp ' + parseInt(b.dataset.terkumpul).toLocaleString('id-ID') + ' / Target: Rp ' + parseInt(b.dataset.target).toLocaleString('id-ID');
    setorModal.classList.add('active');
  }));

  closeSetorBtns.forEach(b => b.addEventListener('click', () => setorModal.classList.remove('active')));
});
</script>

<?php 
require_once __DIR__ . '/includes/navbar.php';
require_once __DIR__ . '/includes/footer.php'; 
?>
