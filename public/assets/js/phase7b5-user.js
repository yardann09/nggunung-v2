(() => {
  'use strict';
  // Native user-account disclosure: keyboard Escape and pointer-outside closing.
  const userAccount = document.getElementById('f7u-user-account');
  if (userAccount) {
    const trigger = userAccount.querySelector('summary');
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && userAccount.open) {
        userAccount.open = false;
        trigger?.focus();
      }
    });
    document.addEventListener('click', (event) => {
      if (userAccount.open && !userAccount.contains(event.target)) userAccount.open = false;
    });
  }
  // Forms that change booking status: prevent a repeated click on one submission,
  // without touching server-side idempotency/CSRF protections.
  document.querySelectorAll('form[data-f7u-submit]:not(#checkout-form)').forEach((form) => {
    const button = form.querySelector('button[type="submit"]');
    const status = form.querySelector('[data-f7u-submit-status]');
    if (!button) return;
    const label = button.dataset.defaultLabel || button.textContent.trim();
    form.addEventListener('submit', () => {
      if (!form.checkValidity() || button.disabled) return;
      button.disabled = true;
      button.textContent = 'Memproses simulasi…';
      if (status) status.textContent = 'Sedang memeriksa status pembayaran. Jangan kirim ulang.';
    });
    window.addEventListener('pageshow', () => {
      if (button.textContent === 'Memproses simulasi…') {
        button.disabled = false;
        button.textContent = label;
        if (status) status.textContent = 'Belum ada uang yang ditagihkan.';
      }
    });
  });
})();
