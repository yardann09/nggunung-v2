/*
 * Parallax ringan untuk gambar hero Beranda.
 * - Hanya desktop (lebar > 800 px) dan hanya gambar hero; elemen lain tidak bergerak.
 * - Mati otomatis bila pengguna memilih "kurangi gerakan" (prefers-reduced-motion).
 * - Berhenti menghitung saat hero tidak terlihat; tanpa library.
 */
(function () {
  'use strict';
  var hero = document.querySelector('.f7-hero');
  var art = hero && hero.querySelector('.hero-art');
  if (!hero || !art || !window.matchMedia || !window.requestAnimationFrame) return;

  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
  var wide = window.matchMedia('(min-width: 801px)');
  var RATE = 0.18;          // gambar bergerak 18% dari jarak scroll
  var visible = true;
  var ticking = false;

  function enabled() { return wide.matches && !reduce.matches; }

  function update() {
    ticking = false;
    if (!enabled()) { art.style.transform = ''; return; }
    var y = Math.min(window.scrollY, hero.offsetHeight);
    art.style.transform = 'translate3d(0,' + (y * RATE).toFixed(1) + 'px,0)';
  }

  function onScroll() {
    if (!visible || ticking) return;
    ticking = true;
    window.requestAnimationFrame(update);
  }

  if ('IntersectionObserver' in window) {
    new IntersectionObserver(function (entries) {
      visible = entries[0].isIntersecting;
      if (visible) onScroll();
    }).observe(hero);
  }

  window.addEventListener('scroll', onScroll, { passive: true });
  var onChange = function () { update(); };
  [reduce, wide].forEach(function (mq) {
    if (mq.addEventListener) mq.addEventListener('change', onChange);
    else if (mq.addListener) mq.addListener(onChange);
  });
  art.classList.add('is-parallax');
  update();
})();
