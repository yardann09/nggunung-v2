'use strict';
(() => {
  const form = document.querySelector('#checkout-form');
  if (!form) return;
  const button = form.querySelector('button[type="submit"]');
  const status = document.querySelector('#checkout-submit-status');
  form.addEventListener('submit', () => {
    if (!button || button.disabled) return;
    button.disabled = true;
    button.textContent = 'Menyimpan reservasi…';
    if (status) status.textContent = 'Sedang memeriksa stok dan menyimpan booking. Jangan menutup halaman.';
  });
  window.addEventListener('pageshow', () => {
    if (button && button.textContent === 'Menyimpan reservasi…') {
      button.disabled = false;
      button.textContent = 'Buat booking sementara';
    }
  });
})();
