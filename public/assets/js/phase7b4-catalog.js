/* Progressive enhancement only: catalog filtering and booking validation remain server-side. */
(() => {
  const advanced = document.querySelector('.f7c41-advanced');
  const filterForm = document.querySelector('.f7c41-filter-form');
  if (advanced) {
    advanced.addEventListener('keydown', event => {
      if (event.key === 'Escape' && advanced.open) {
        advanced.open = false;
        advanced.querySelector('summary')?.focus();
      }
    });
    if (filterForm) {
      filterForm.addEventListener('submit', event => {
        if (!filterForm.checkValidity()) return;
        const submitter = event.submitter || filterForm.querySelector('button[type="submit"]');
        if (!submitter) return;
        submitter.disabled = true;
        submitter.dataset.originalText = submitter.textContent;
        submitter.textContent = 'Mencari…';
      });
      window.addEventListener('pageshow', () => {
        filterForm.querySelectorAll('button[data-filter-submit]').forEach(button => {
          button.disabled = false;
          if (button.dataset.originalText) button.textContent = button.dataset.originalText;
        });
      });
    }
  }

  const featured = document.getElementById('f7p-featured-image');
  document.querySelectorAll('[data-gallery-src]').forEach(button => {
    button.addEventListener('click', () => {
      if (!featured) return;
      featured.src = button.dataset.gallerySrc;
      featured.alt = button.dataset.galleryAlt || '';
      document.querySelectorAll('[data-gallery-src]').forEach(other => {
        other.classList.remove('is-active');
        other.setAttribute('aria-pressed', 'false');
      });
      button.classList.add('is-active');
      button.setAttribute('aria-pressed', 'true');
    });
  });

  const rentalForm = document.querySelector('[data-f7p-form]');
  if (rentalForm) {
    const start = rentalForm.querySelector('#detail-start');
    const end = rentalForm.querySelector('#detail-end');
    const qty = rentalForm.querySelector('#detail-qty');
    const submit = rentalForm.querySelector('button[type=submit]');
    const plusDays = (date, days) => {
      const d = new Date(date + 'T00:00:00Z');
      d.setUTCDate(d.getUTCDate() + days);
      return d.toISOString().slice(0, 10);
    };
    const validate = () => {
      if (start.value) {
        end.min = start.value;
        end.max = plusDays(start.value, 29);
      }
      const bad = start.value && end.value && (end.value < start.value || end.value > end.max);
      end.setCustomValidity(bad ? 'Durasi sewa harus 1–30 hari inklusif.' : '');
      submit.disabled = !(start.validity.valid && end.validity.valid && qty.validity.valid);
    };
    start.addEventListener('input', validate);
    end.addEventListener('input', validate);
    qty.addEventListener('input', validate);
    validate();
    rentalForm.addEventListener('submit', () => { submit.disabled = true; submit.textContent = 'Memeriksa…'; });
    window.addEventListener('pageshow', () => { submit.textContent = 'Periksa stok & estimasi'; validate(); });
  }
})();
