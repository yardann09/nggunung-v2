// Progressive enhancement for the existing native <details> disclosures.
// Both Staff/Admin and User must support Escape and outside click.
(() => {
  'use strict';
  const detailsList = Array.from(document.querySelectorAll('#workspace-account, #f7u-user-account'));
  if (!detailsList.length) return;
  const menuToggle = document.getElementById('menu-toggle');
  const close = (details, returnFocus = false) => {
    if (!details.open) return;
    details.open = false;
    if (returnFocus) details.querySelector('summary')?.focus();
  };
  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    const active = detailsList.find((details) => details.open);
    if (!active) return;
    event.preventDefault();
    close(active, true);
  });
  document.addEventListener('click', (event) => {
    for (const details of detailsList) {
      if (details.open && !details.contains(event.target)) close(details);
    }
  });
  for (const details of detailsList) {
    details.addEventListener('focusout', (event) => {
      if (event.relatedTarget && !details.contains(event.relatedTarget)) close(details);
    });
  }
  menuToggle?.addEventListener('click', () => {
    for (const details of detailsList) close(details);
  });
})();
