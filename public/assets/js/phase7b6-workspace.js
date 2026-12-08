/* Navigasi mobile internal. Tidak memodifikasi data atau izin pengguna. */
(() => {
  'use strict';
  const shell = document.querySelector('[data-f7w-shell]');
  if (!shell) return;
  const open = shell.querySelector('[data-workspace-open]');
  const aside = shell.querySelector('#f7w-sidebar');
  const close = shell.querySelector('[data-workspace-close]');
  const overlay = shell.querySelector('[data-workspace-overlay]');
  let previousFocus = null;
  if (!open || !aside || !close || !overlay) return;
  const mobile = window.matchMedia('(max-width: 1080px)');
  function syncHiddenState() {
    const hidden = mobile.matches && !shell.classList.contains('f7w-menu-open');
    aside.inert = hidden;
    if (hidden) aside.setAttribute('aria-hidden', 'true');
    else aside.removeAttribute('aria-hidden');
  }

  function setOpen(show) {
    shell.classList.toggle('f7w-menu-open', show);
    open.setAttribute('aria-expanded', String(show));
    overlay.hidden = !show;
    syncHiddenState();
    if (show) {
      previousFocus = document.activeElement;
      close.focus();
    } else if (previousFocus && typeof previousFocus.focus === 'function') {
      previousFocus.focus();
    }
  }
  open.addEventListener('click', () => setOpen(!shell.classList.contains('f7w-menu-open')));
  close.addEventListener('click', () => setOpen(false));
  overlay.addEventListener('click', () => setOpen(false));
  document.addEventListener('keydown', (event) => {
    if (!shell.classList.contains('f7w-menu-open')) return;
    if (event.key === 'Escape') { event.preventDefault(); setOpen(false); return; }
    if (event.key !== 'Tab') return;
    const items = [...aside.querySelectorAll('a[href], button:not([disabled])')].filter(el => el.getClientRects().length);
    const first = items[0], last = items.at(-1);
    if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
    else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
  });
  aside.querySelectorAll('nav a').forEach(link => link.addEventListener('click', () => {
    if (shell.classList.contains('f7w-menu-open')) setOpen(false);
  }));
  mobile.addEventListener('change', (event) => {
    if (!event.matches && shell.classList.contains('f7w-menu-open')) setOpen(false);
    syncHiddenState();
  });
  syncHiddenState();
})();
