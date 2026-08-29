/* assets/js/app.js */

document.addEventListener('DOMContentLoaded', () => {
  // Toggle Modal Tambah Transaksi
  const openModalBtns = document.querySelectorAll('.js-open-modal');
  const closeModalBtns = document.querySelectorAll('.js-close-modal');
  const modalOverlay = document.getElementById('transactionModal');

  openModalBtns.forEach(btn => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      const type = btn.getAttribute('data-type') || 'pengeluaran';
      selectTransactionType(type);
      if (modalOverlay) modalOverlay.classList.add('active');
    });
  });

  closeModalBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      if (modalOverlay) modalOverlay.classList.remove('active');
    });
  });

  if (modalOverlay) {
    modalOverlay.addEventListener('click', (e) => {
      if (e.target === modalOverlay) {
        modalOverlay.classList.remove('active');
      }
    });
  }

  // Type Selector Toggle in Modal (Pemasukan / Pengeluaran)
  const typeBtns = document.querySelectorAll('.type-btn-toggle');
  const typeInput = document.getElementById('modal_tipe');

  typeBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      const selectedType = btn.getAttribute('data-value');
      selectTransactionType(selectedType);
    });
  });

  function selectTransactionType(type) {
    if (!typeInput) return;
    typeInput.value = type;

    typeBtns.forEach(b => {
      b.classList.remove('active');
      if (b.getAttribute('data-value') === type) {
        b.classList.add('active');
      }
    });

    // Filter Kategori Dropdown sesuai tipe
    const categorySelect = document.getElementById('modal_id_kategori');
    if (categorySelect) {
      const options = categorySelect.querySelectorAll('option');
      let firstVisibleOption = null;

      options.forEach(opt => {
        const optType = opt.getAttribute('data-tipe');
        if (!optType || optType === type) {
          opt.style.display = 'block';
          if (!firstVisibleOption && optType) firstVisibleOption = opt.value;
        } else {
          opt.style.display = 'none';
        }
      });

      if (firstVisibleOption) {
        categorySelect.value = firstVisibleOption;
      }
    }
  }

  // Format Currency Input otomatis jika diperlukan
  const currencyInputs = document.querySelectorAll('.js-currency');
  currencyInputs.forEach(input => {
    input.addEventListener('input', (e) => {
      let val = e.target.value.replace(/\D/g, '');
      if (val) {
        e.target.value = parseInt(val, 10).toLocaleString('id-ID');
      } else {
        e.target.value = '';
      }
    });
  });
});

/**
 * ============================================================
 * MAONEART GLASSMORPHISM MODAL SYSTEM (Standard)
 * ============================================================
 */

function ensureModalContainer() {
  let modalContainer = document.getElementById('maoneartModalContainer');
  if (!modalContainer) {
    modalContainer = document.createElement('div');
    modalContainer.id = 'maoneartModalContainer';
    modalContainer.className = 'maoneart-modal-backdrop';
    document.body.appendChild(modalContainer);
  }
  return modalContainer;
}

/**
 * Custom Confirm Modal (100% Symmetrical 2-Column Action Buttons)
 */
function showConfirmModal(options = {}) {
  const {
    title = 'Konfirmasi Tindakan',
    message = 'Apakah Anda yakin ingin melanjutkan?',
    confirmText = 'Ya, Lanjutkan',
    cancelText = 'Batal',
    isDanger = true,
    icon = 'bi-exclamation-triangle-fill',
    onConfirm = null
  } = options;

  const container = ensureModalContainer();
  const iconClass = isDanger ? 'danger' : 'info';
  const confirmBtnClass = isDanger ? 'danger' : 'primary';

  container.innerHTML = `
    <div class="maoneart-modal-card">
      <div class="maoneart-modal-icon-box ${iconClass}">
        <i class="bi ${icon}"></i>
      </div>
      <h3 class="maoneart-modal-title">${title}</h3>
      <p class="maoneart-modal-message">${message}</p>
      <div class="maoneart-modal-actions">
        <button type="button" class="maoneart-modal-btn cancel" id="maoneartModalCancel">
          ${cancelText}
        </button>
        <button type="button" class="maoneart-modal-btn ${confirmBtnClass}" id="maoneartModalConfirm">
          ${confirmText}
        </button>
      </div>
    </div>
  `;

  // Tampilkan Modal
  setTimeout(() => container.classList.add('active'), 10);

  const close = () => {
    container.classList.remove('active');
  };

  const cancelBtn = container.querySelector('#maoneartModalCancel');
  const confirmBtn = container.querySelector('#maoneartModalConfirm');

  cancelBtn.onclick = () => {
    close();
  };

  confirmBtn.onclick = () => {
    close();
    if (typeof onConfirm === 'function') {
      onConfirm();
    }
  };

  container.onclick = (e) => {
    if (e.target === container) {
      close();
    }
  };
}

/**
 * Custom Alert Modal
 */
function showAlertModal(options = {}) {
  const {
    title = 'Informasi',
    message = '',
    buttonText = 'Mengerti',
    icon = 'bi-info-circle-fill',
    type = 'info' // info, success, danger
  } = options;

  const container = ensureModalContainer();
  const iconClass = type;
  const btnClass = type === 'danger' ? 'danger' : 'primary';

  container.innerHTML = `
    <div class="maoneart-modal-card">
      <div class="maoneart-modal-icon-box ${iconClass}">
        <i class="bi ${icon}"></i>
      </div>
      <h3 class="maoneart-modal-title">${title}</h3>
      <p class="maoneart-modal-message">${message}</p>
      <div style="width: 100%;">
        <button type="button" class="maoneart-modal-btn ${btnClass}" id="maoneartAlertOk">
          ${buttonText}
        </button>
      </div>
    </div>
  `;

  setTimeout(() => container.classList.add('active'), 10);

  const close = () => {
    container.classList.remove('active');
  };

  const okBtn = container.querySelector('#maoneartAlertOk');
  okBtn.onclick = close;

  container.onclick = (e) => {
    if (e.target === container) close();
  };
}

/**
 * Konfirmasi Hapus Data via MaoneArt Modal
 */
function confirmDelete(url, itemTitle) {
  showConfirmModal({
    title: 'Hapus Data?',
    message: `Apakah Anda yakin ingin menghapus <strong>"${itemTitle}"</strong>? Tindakan ini tidak dapat dibatalkan.`,
    confirmText: 'Hapus',
    cancelText: 'Batal',
    isDanger: true,
    icon: 'bi-trash-fill',
    onConfirm: () => {
      window.location.href = url;
    }
  });
}

