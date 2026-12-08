try {
    const saved = localStorage.getItem('nggunung-v2-theme');
    if (saved === 'dark' || saved === 'light') document.documentElement.dataset.theme = saved;
} catch (_) { /* Storage may be unavailable in private browsing. */ }
