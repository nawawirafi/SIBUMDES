/**
 * SIBUMDES Kabupaten Polewali Mandar — Interaksi Antarmuka Vanilla JS (ES6+)
 * Bebas dependensi eksternal & bebas fungsi debug (NaRa Flow v3.0).
 */
document.addEventListener('DOMContentLoaded', () => {
  const formatRupiah = (angka) => {
    const nilai = Number.isFinite(angka) ? Math.round(angka) : 0;
    return 'Rp ' + nilai.toLocaleString('id-ID');
  };

  // 1. Toggle Menu Navigasi Mobile
  const btnNav = document.getElementById('btn-nav-toggle');
  const navMenu = document.getElementById('nav-utama');
  if (btnNav && navMenu) {
    btnNav.addEventListener('click', () => {
      const sedangTerbuka = navMenu.classList.toggle('is-open');
      btnNav.setAttribute('aria-expanded', sedangTerbuka ? 'true' : 'false');
    });
  }

  // 2. Tutup Notifikasi Toast / Flash
  document.querySelectorAll('[data-dismiss-toast]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const toast = document.getElementById('flash-toast');
      if (toast) {
        toast.remove();
      }
    });
  });

  // 3. Pengisian Cepat Akun Uji Multi-Peran pada Halaman Masuk
  document.querySelectorAll('[data-demo-email]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const emailInput = document.getElementById('email');
      const passInput = document.getElementById('kata_sandi');
      if (emailInput && passInput) {
        emailInput.value = btn.getAttribute('data-demo-email') || '';
        passInput.value = btn.getAttribute('data-demo-pass') || '';
        emailInput.focus();
      }
    });
  });

  // 4. Kondisional Pilihan Desa pada Form Registrasi Warga vs Pembeli
  const selectPeran = document.getElementById('peran');
  if (selectPeran) {
    const targetSelector = selectPeran.getAttribute('data-toggle-desa-target');
    const panelDesa = targetSelector ? document.querySelector(targetSelector) : null;
    const sinkronPeran = () => {
      if (!panelDesa) {
        return;
      }
      if (selectPeran.value === 'warga') {
        panelDesa.removeAttribute('hidden');
      } else {
        panelDesa.setAttribute('hidden', 'hidden');
      }
    };
    selectPeran.addEventListener('change', sinkronPeran);
    sinkronPeran();
  }

  // 5. Kondisional Atribut Ternak & Estimasi Tanggal Panen pada Form Produk Warga
  const selectKategori = document.getElementById('kategori');
  const selectPenawaran = document.getElementById('jenis_penawaran');
  const selectSatuan = document.getElementById('satuan');
  const panelTernak = document.getElementById('panel-atribut-ternak');
  const panelPanen = document.getElementById('panel-estimasi-panen');

  if (selectKategori && panelTernak) {
    const sinkronKategori = () => {
      if (selectKategori.value === 'ternak') {
        panelTernak.removeAttribute('hidden');
        if (selectSatuan && selectSatuan.value === 'kg') {
          selectSatuan.value = 'ekor';
        }
      } else {
        panelTernak.setAttribute('hidden', 'hidden');
      }
    };
    selectKategori.addEventListener('change', sinkronKategori);
  }

  if (selectPenawaran && panelPanen) {
    const sinkronPenawaran = () => {
      if (selectPenawaran.value === 'pre_order') {
        panelPanen.removeAttribute('hidden');
      } else {
        panelPanen.setAttribute('hidden', 'hidden');
      }
    };
    selectPenawaran.addEventListener('change', sinkronPenawaran);
  }

  // 6. Pratinjau Harga Tayang Real-Time pada Panel Kurasi Margin Admin BUMDes
  document.querySelectorAll('input[data-base-price]').forEach((inputMargin) => {
    const hargaDasar = parseFloat(inputMargin.getAttribute('data-base-price') || '0');
    const selectorPreview = inputMargin.getAttribute('data-target-preview');
    const elPreview = selectorPreview ? document.querySelector(selectorPreview) : null;

    if (elPreview) {
      inputMargin.addEventListener('input', () => {
        const margin = parseFloat(inputMargin.value || '0');
        const total = hargaDasar + (Number.isFinite(margin) && margin >= 0 ? margin : 0);
        elPreview.textContent = formatRupiah(total);
      });
    }
  });

  // 7. Kalkulator Real-Time Total & DP pada Formulir Checkout Pembeli
  const formCheckout = document.getElementById('form-checkout');
  if (formCheckout) {
    const hargaSatuan = parseFloat(formCheckout.getAttribute('data-unit-price') || '0');
    const persenDp = parseFloat(formCheckout.getAttribute('data-dp-percent') || '30');
    const inputJumlah = document.getElementById('jumlah');
    const selectBayar = document.getElementById('metode_pembayaran');
    const elTotal = document.getElementById('calc-total');
    const elDpRow = document.getElementById('calc-dp-row');
    const elDp = document.getElementById('calc-dp');

    const hitungCheckout = () => {
      const jml = Math.max(1, parseInt(inputJumlah ? inputJumlah.value : '1', 10) || 1);
      const total = hargaSatuan * jml;
      if (elTotal) {
        elTotal.textContent = formatRupiah(total);
      }
      if (elDpRow && selectBayar) {
        if (selectBayar.value === 'dp_ternak_preorder') {
          elDpRow.removeAttribute('hidden');
          if (elDp) {
            elDp.textContent = formatRupiah(total * (persenDp / 100));
          }
        } else {
          elDpRow.setAttribute('hidden', 'hidden');
        }
      }
    };

    if (inputJumlah) {
      inputJumlah.addEventListener('input', hitungCheckout);
    }
    if (selectBayar) {
      selectBayar.addEventListener('change', hitungCheckout);
    }
  }

  // 8. Dialog Modal Konfirmasi Aksi Sensitif (data-confirm)
  const modal = document.getElementById('modal-konfirmasi');
  const modalPesan = document.getElementById('modal-pesan');
  const btnBatal = document.getElementById('btn-modal-batal');
  const btnLanjut = document.getElementById('btn-modal-lanjut');
  let formTertunda = null;

  const tutupModal = () => {
    if (!modal) {
      return;
    }
    modal.setAttribute('hidden', 'hidden');
    modal.setAttribute('aria-hidden', 'true');
    formTertunda = null;
  };

  document.querySelectorAll('button[data-confirm]').forEach((btn) => {
    btn.addEventListener('click', (event) => {
      const pesan = btn.getAttribute('data-confirm') || 'Apakah Anda yakin ingin melanjutkan?';
      const parentForm = btn.closest('form');
      if (!parentForm) {
        return;
      }

      if (!modal || !modalPesan || !btnLanjut) {
        if (!window.confirm(pesan)) {
          event.preventDefault();
        }
        return;
      }

      event.preventDefault();
      formTertunda = parentForm;
      modalPesan.textContent = pesan;
      modal.removeAttribute('hidden');
      modal.setAttribute('aria-hidden', 'false');
      btnLanjut.focus();
    });
  });

  if (btnBatal) {
    btnBatal.addEventListener('click', tutupModal);
  }
  if (btnLanjut) {
    btnLanjut.addEventListener('click', () => {
      if (formTertunda) {
        const target = formTertunda;
        tutupModal();
        target.submit();
      }
    });
  }
  if (modal) {
    modal.addEventListener('click', (e) => {
      if (e.target === modal) {
        tutupModal();
      }
    });
  }
});
