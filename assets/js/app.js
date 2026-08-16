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
 * Konfirmasi Hapus Data
 */
function confirmDelete(url, itemTitle) {
  if (confirm(`Apakah Anda yakin ingin menghapus "${itemTitle}"?`)) {
    window.location.href = url;
  }
}
