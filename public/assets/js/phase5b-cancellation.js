/* Enhancements only: server remains authority for all decisions. */
(() => {
  'use strict';
  document.querySelectorAll('form[data-p5b-submit]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!form.checkValidity()) return;
      const submit = event.submitter || form.querySelector('button[type="submit"]');
      if (!submit || submit.disabled || form.dataset.submitting === 'yes') {
        event.preventDefault();
        return;
      }
      form.dataset.submitting = 'yes';
      form.setAttribute('aria-busy', 'true');
      submit.disabled = true;
      submit.textContent = 'Memproses…';
    });
  });
})();
