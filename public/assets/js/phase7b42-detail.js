/* Fase 7B-4.2: progressive enhancement for real inventory gallery and server-verified quote. */
(() => {
  'use strict';
  const form = document.querySelector('[data-f7p-form]');
  const checkout = document.querySelector('[data-f7d-checkout]');
  const notice = document.querySelector('[data-f7d-outdated]');
  if (form && checkout) {
    const getValues = () => ['start', 'end', 'qty'].map(name => form.elements.namedItem(name)?.value || '').join('|');
    const serverVerified = getValues();
    const verifyChanges = () => {
      const changed = getValues() !== serverVerified;
      checkout.classList.toggle('is-stale', changed);
      checkout.setAttribute('aria-disabled', String(changed));
      if (notice) notice.hidden = !changed;
    };
    form.addEventListener('input', verifyChanges);
    form.addEventListener('change', verifyChanges);
    checkout.addEventListener('click', event => {
      if (checkout.getAttribute('aria-disabled') === 'true') event.preventDefault();
    });
    verifyChanges();
  }

  const dialog = document.getElementById('f7d-image-dialog');
  const featured = document.getElementById('f7p-featured-image');
  const openButton = document.querySelector('[data-f7d-open-image]');
  const closeButton = document.querySelector('[data-f7d-close-image]');
  if (!dialog || !featured || !openButton || !closeButton) return;
  const largeImage = dialog.querySelector('[data-f7d-large-image]');
  openButton.addEventListener('click', () => {
    if (!largeImage) return;
    largeImage.src = featured.currentSrc || featured.src;
    largeImage.alt = featured.alt;
    if (typeof dialog.showModal === 'function') dialog.showModal();
  });
  closeButton.addEventListener('click', () => dialog.close());
  dialog.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
})();
