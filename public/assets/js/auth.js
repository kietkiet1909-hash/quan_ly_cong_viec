/* ==========================================================================
   QLCV - auth.js : form đăng nhập/đăng ký/đặt lại mật khẩu (hiện mật khẩu, độ mạnh, kiểm tra phía client)
   Lưu ý: server luôn kiểm tra lại toàn bộ dữ liệu.
   ========================================================================== */
(() => {
  'use strict';
  const QLCV = window.QLCV;
  if (!QLCV) return;
  const t = QLCV.t;

  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-toggle-pass]');
    if (!btn) return;
    const input = document.querySelector(btn.getAttribute('data-toggle-pass'));
    if (!input) return;
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.innerHTML = QLCV.icon(show ? 'eye-off' : 'eye');
    btn.setAttribute('aria-label', t(show ? 'js.hide_password' : 'js.show_password'));
  });

  const strength = (v) => {
    let s = 0;
    if (v.length >= 8) s++;
    if (v.length >= 12) s++;
    if (/[a-z]/.test(v) && /[A-Z]/.test(v)) s++;
    if (/\d/.test(v)) s++;
    if (/[^A-Za-z0-9]/.test(v)) s++;
    return Math.min(s, 4);
  };
  document.querySelectorAll('[data-password-meter]').forEach((input) => {
    const bar = input.closest('.form-group').querySelector('.password-meter > span');
    if (!bar) return;
    input.addEventListener('input', () => {
      const s = input.value ? strength(input.value) : 0;
      bar.style.width = (s * 25) + '%';
      bar.style.background = ['var(--danger)', 'var(--danger)', 'var(--warning)', 'var(--info)', 'var(--success)'][s];
    });
  });

  const setError = (input, msg) => {
    const group = input.closest('.form-group');
    if (!group) return;
    group.querySelectorAll('.field-error[data-client]').forEach((n) => n.remove());
    input.classList.toggle('is-invalid', !!msg);
    if (msg) {
      const p = document.createElement('p');
      p.className = 'field-error';
      p.setAttribute('role', 'alert');
      p.setAttribute('data-client', '1');
      p.textContent = msg;
      group.appendChild(p);
    }
  };

  document.querySelectorAll('form[data-auth-form]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      let firstBad = null;
      form.querySelectorAll('input[required]').forEach((input) => {
        let msg = '';
        const v = input.value.trim();
        if (input.type !== 'password' && !v) msg = t('js.required');
        else if (input.type === 'password' && !input.value) msg = t('js.required');
        else if (input.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) msg = t('js.invalid_email');
        else if (input.minLength > 0 && input.value.length < input.minLength && input.name !== 'password_confirmation') msg = t('js.min_length', { n: input.minLength });
        else if (input.pattern && !new RegExp('^(?:' + input.pattern + ')$').test(v)) msg = input.dataset.formatMsg || t('js.invalid_format');
        setError(input, msg);
        if (msg && !firstBad) firstBad = input;
      });
      const pw = form.querySelector('input[name="password"]');
      const pc = form.querySelector('input[name="password_confirmation"]');
      if (pw && pc && !firstBad && pw.value !== pc.value) { setError(pc, t('js.password_mismatch')); firstBad = pc; }
      if (firstBad) { e.preventDefault(); e.stopImmediatePropagation(); firstBad.focus(); }
    }, true);
  });
})();
