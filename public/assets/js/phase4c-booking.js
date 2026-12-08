(() => {
  'use strict';
  document.querySelectorAll('[data-copy-booking]').forEach((button) => {
    button.hidden = false;
    button.addEventListener('click', async () => {
      const code = button.getAttribute('data-copy-booking') || '';
      const feedback = button.parentElement?.querySelector('.p4c-copy-status');
      try {
        if (!navigator.clipboard?.writeText) throw new Error('Clipboard unavailable');
        await navigator.clipboard.writeText(code);
        if (feedback) feedback.textContent = 'Kode tersalin.';
      } catch (_) {
        if (feedback) feedback.textContent = 'Salin manual dengan memilih kode booking.';
        button.parentElement?.querySelector('.p4c-code')?.focus();
      }
    });
  });
  document.querySelectorAll('[data-print-booking]').forEach((button) => {
    button.hidden = false;
    button.addEventListener('click', () => window.print());
  });
  document.querySelectorAll('[data-p4c-submit]').forEach((form) => {
    form.addEventListener('submit', () => {
      if (!form.checkValidity()) return;
      const submit = form.querySelector('button[type="submit"]');
      if (submit) { submit.disabled = true; submit.textContent = 'Memeriksa booking…'; }
      const status = form.querySelector('.p4c-submit-status');
      if (status) status.textContent = 'Memeriksa kode dan kontak.';
    });
  });
})();
