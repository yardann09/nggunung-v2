// Auth page only: accessible password visibility and one-submit feedback.
document.querySelectorAll('[data-password-toggle]').forEach(button => {
  const input = document.getElementById(button.dataset.passwordToggle);
  if (!(input instanceof HTMLInputElement)) return;
  button.addEventListener('click', () => {
    const revealed = input.type === 'password';
    input.type = revealed ? 'text' : 'password';
    button.textContent = revealed ? 'Tutup' : 'Lihat';
    button.setAttribute('aria-pressed', String(revealed));
    button.setAttribute('aria-label', `${revealed ? 'Sembunyikan' : 'Tampilkan'} ${input.id === 'password_confirm' ? 'konfirmasi kata sandi' : 'kata sandi'}`);
  });
});
document.querySelectorAll('form[data-auth-form]').forEach(form => {
  const submit = form.querySelector('button[type="submit"]');
  if (!submit) return;
  form.addEventListener('submit', () => {
    // Server validates all inputs; do not change auth, CSRF, or redirect logic.
    submit.disabled = true;
    submit.textContent = 'Memproses…';
  });
  window.addEventListener('pageshow', () => {
    // Restore submit if Back/Forward Cache brings back the previous form.
    submit.disabled = false;
    submit.textContent = submit.dataset.originalText || (form.action.includes('register') ? 'Buat akun' : 'Masuk');
  });
  submit.dataset.originalText = submit.textContent;
});
