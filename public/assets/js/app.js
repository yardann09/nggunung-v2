const root = document.documentElement;
root.classList.add("has-js");
const theme = document.querySelector('#theme-toggle');
const drawerTheme = document.querySelector('#drawer-theme-toggle');
function themeLabel() {
    const isDark = root.dataset.theme === 'dark';
    const nextTheme = isDark ? 'terang' : 'gelap';
    if (theme) {
        theme.textContent = 'Tema ' + nextTheme;
        theme.setAttribute('aria-label', 'Aktifkan tema ' + nextTheme);
    }
    if (drawerTheme) {
        drawerTheme.setAttribute('aria-label', 'Aktifkan tema ' + nextTheme);
        drawerTheme.querySelector('.f7p-theme-current').textContent = 'Tema ' + (isDark ? 'gelap' : 'terang');
        drawerTheme.querySelector('.f7p-theme-switch').textContent = 'Ganti ke ' + nextTheme;
    }
}
function switchTheme() {
    root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
    try { localStorage.setItem('nggunung-v2-theme', root.dataset.theme); } catch (_) {}
    themeLabel();
}
themeLabel();
theme?.addEventListener('click', switchTheme);
drawerTheme?.addEventListener('click', switchTheme);
// Public drawer, separate from the role-based Staff/Admin workspace drawer.
const menu = document.querySelector('#menu-toggle');
const nav = document.querySelector('#main-nav');
const publicBackdrop = document.querySelector('#public-nav-backdrop');
const publicClose = document.querySelector('#public-nav-close');
const narrow = matchMedia('(max-width: 980px)');
let publicPreviousFocus = null;
function closeMenu(restoreFocus = false) {
    if (!menu || !nav) return;
    const wasOpen = menu.getAttribute('aria-expanded') === 'true';
    nav.classList.remove('open');
    document.body.classList.remove('f7p-drawer-open');
    menu.setAttribute('aria-expanded', 'false');
    menu.setAttribute('aria-label', 'Buka menu navigasi');
    if (publicBackdrop) publicBackdrop.hidden = true;
    if (narrow.matches) {
        nav.setAttribute('inert', '');
        nav.setAttribute('aria-hidden', 'true');
    }
    if (restoreFocus && wasOpen && publicPreviousFocus && publicPreviousFocus.isConnected) publicPreviousFocus.focus();
}
function openMenu() {
    if (!menu || !nav || !narrow.matches) return;
    publicPreviousFocus = document.activeElement;
    nav.removeAttribute('inert');
    nav.removeAttribute('aria-hidden');
    nav.classList.add('open');
    document.body.classList.add('f7p-drawer-open');
    menu.setAttribute('aria-expanded', 'true');
    menu.setAttribute('aria-label', 'Tutup menu navigasi');
    if (publicBackdrop) publicBackdrop.hidden = false;
    (publicClose || nav.querySelector('a'))?.focus();
}
function layoutMenu() {
    if (!menu || !nav) return;
    closeMenu(false);
    menu.hidden = !narrow.matches;
    if (!narrow.matches) {
        nav.removeAttribute('inert');
        nav.removeAttribute('aria-hidden');
    }
}
if (menu && nav) {
    layoutMenu();
    narrow.addEventListener('change', layoutMenu);
    menu.addEventListener('click', () => {
        if (menu.getAttribute('aria-expanded') === 'true') closeMenu(true);
        else openMenu();
    });
    publicClose?.addEventListener('click', () => closeMenu(true));
    publicBackdrop?.addEventListener('click', () => closeMenu(true));
    nav.addEventListener('click', e => { if (e.target.closest('a')) closeMenu(); });
    document.addEventListener('keydown', e => {
        if (menu.getAttribute('aria-expanded') !== 'true') return;
        if (e.key === 'Escape') { e.preventDefault(); closeMenu(true); return; }
        if (e.key === 'Tab') {
            const focusable = Array.from(nav.querySelectorAll('button:not([disabled]), a[href]'))
                .filter(el => !el.hidden && el.getClientRects().length);
            if (!focusable.length) return;
            const first = focusable[0], last = focusable[focusable.length - 1];
            if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        }
    });
}
const header = document.querySelector('#site-header');
const updateHeader = () => header.classList.toggle('scrolled', scrollY > 24);
addEventListener('scroll',updateHeader,{passive:true}); updateHeader();
const form = document.querySelector('[data-date-form]');
if (form) {
    const start=form.querySelector('#start'), end=form.querySelector('#end'), msg=form.querySelector('#date-feedback'), submit=form.querySelector('button');
    const reduce=matchMedia('(prefers-reduced-motion: reduce)');
    const difference=(a,b)=>Math.round((Date.parse(b)-Date.parse(a))/86400000)+1;
    const plus=(d,n)=>new Date(Date.parse(d)+n*86400000).toISOString().slice(0,10);
    function validate() {
        end.min=start.value || start.min; end.max=start.value ? plus(start.value,29) : plus(start.max,29);
        const days=start.value&&end.value?difference(start.value,end.value):0;
        end.setCustomValidity(start.value&&end.value&&(days<1||days>30)?'Pilih durasi 1–30 hari.':'');
        const valid=start.validity.valid&&end.validity.valid;
        msg.textContent=valid?`${days} hari sewa. Harga dihitung termasuk tanggal mulai dan selesai.`:(start.value&&end.value?'Periksa rentang tanggal. Durasi 1–30 hari.':'Harga dihitung per hari, termasuk tanggal mulai dan selesai.');
        submit.disabled=!valid;
    }
    start.addEventListener('input',validate); end.addEventListener('input',validate); validate();
    form.addEventListener('submit',()=>{submit.disabled=true;submit.textContent='Memuat…';});
    addEventListener('pageshow',()=>{submit.textContent='Cek Ketersediaan';validate();});
    document.querySelector('#plan-rental')?.addEventListener('click',e=>{e.preventDefault();form.scrollIntoView({behavior:reduce.matches?'auto':'smooth',block:'center'});start.focus({preventScroll:true});});
}
