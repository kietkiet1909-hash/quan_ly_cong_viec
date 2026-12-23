/* ==========================================================================
   QLCV - main.js : nền tảng JavaScript (i18n, API, toast, modal, dropdown, theme, sidebar)
   ========================================================================== */
(() => {
  'use strict';

  const cfgEl = document.getElementById('app-config');
  const cfg = cfgEl ? JSON.parse(cfgEl.textContent) : { baseUrl: '', i18n: {}, lang: 'vi', locale: 'vi-VN', csrf: '' };
  const QLCV = (window.QLCV = { config: cfg });

  /* ---------- i18n ---------- */
  QLCV.t = (key, params) => {
    let s = Object.prototype.hasOwnProperty.call(cfg.i18n, key) ? cfg.i18n[key] : key;
    if (params) for (const k of Object.keys(params)) s = s.split(':' + k).join(String(params[k]));
    return s;
  };
  const t = QLCV.t;

  QLCV.url = (path) => cfg.baseUrl + '/' + String(path).replace(/^\//, '');
  QLCV.esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  QLCV.icon = (name) => {
    const paths = {
      x: '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
      check: '<polyline points="20 6 9 17 4 12"/>',
      alert: '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
      file: '<path d="M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><polyline points="13 2 13 9 20 9"/>',
      download: '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
      eye: '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
      'eye-off': '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/>',
      message: '<path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>',
      trash: '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>',
      plus: '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
    };
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + (paths[name] || paths.file) + '</svg>';
  };

  /* ---------- API (fetch) ---------- */
  QLCV.api = async (path, opts = {}) => {
    const { method = 'GET', body = null, signal } = opts;
    const headers = { Accept: 'application/json', 'X-CSRF-Token': cfg.csrf, 'X-Requested-With': 'XMLHttpRequest' };
    let payload;
    if (body instanceof FormData) payload = body;
    else if (body) { headers['Content-Type'] = 'application/json'; payload = JSON.stringify(body); }
    let res;
    try {
      res = await fetch(QLCV.url(path), { method, headers, body: payload, credentials: 'same-origin', signal });
    } catch (e) {
      if (e.name === 'AbortError') throw e;
      const err = new Error(t('js.network_error'));
      err.network = true;
      throw err;
    }
    let data = null;
    try { data = await res.json(); } catch (e) { /* không phải JSON */ }
    if (res.status === 401) { location.href = QLCV.url('/login'); throw new Error(t('js.session_expired')); }
    if (!res.ok || !data || data.ok === false) {
      const err = new Error((data && data.message) || t('js.error_generic'));
      err.status = res.status;
      err.errors = (data && data.errors) || {};
      throw err;
    }
    return data;
  };

  /* ---------- Toast ---------- */
  QLCV.toast = (message, opts = {}) => {
    const root = document.getElementById('toast-root');
    if (!root) return null;
    const { type = 'info', title = '', duration = 4500, onClick = null } = opts;
    const el = document.createElement('div');
    el.className = 'toast ' + type + (onClick ? ' toast-click' : '');
    el.setAttribute('role', type === 'error' ? 'alert' : 'status');
    el.innerHTML = '<div class="toast-body">' + (title ? '<div class="toast-title">' + QLCV.esc(title) + '</div>' : '') + '<div>' + QLCV.esc(message) + '</div></div>' +
      '<button type="button" class="btn btn-ghost btn-sm" aria-label="' + QLCV.esc(t('common.close')) + '">' + QLCV.icon('x') + '</button>';
    const close = () => { el.classList.add('leaving'); setTimeout(() => el.remove(), 250); };
    el.querySelector('button').addEventListener('click', (e) => { e.stopPropagation(); close(); });
    if (onClick) el.addEventListener('click', () => { onClick(); close(); });
    root.appendChild(el);
    while (root.children.length > 4) root.firstElementChild.remove();
    if (duration > 0) setTimeout(close, duration);
    return el;
  };

  /* ---------- Modal xác nhận ---------- */
  QLCV.confirm = (message, opts = {}) => new Promise((resolve) => {
    const { title = t('js.confirm_title'), okText = t('common.confirm'), danger = true } = opts;
    const prev = document.activeElement;
    const back = document.createElement('div');
    back.className = 'modal-backdrop';
    back.innerHTML = '<div class="modal" role="alertdialog" aria-modal="true" aria-labelledby="m-title" aria-describedby="m-msg">' +
      '<h3 id="m-title">' + QLCV.esc(title) + '</h3><p id="m-msg" class="muted mb-0">' + QLCV.esc(message) + '</p>' +
      '<div class="modal-actions"><button type="button" class="btn" data-no>' + QLCV.esc(t('common.cancel')) + '</button>' +
      '<button type="button" class="btn ' + (danger ? 'btn-danger' : 'btn-primary') + '" data-yes>' + QLCV.esc(okText) + '</button></div></div>';
    const done = (v) => { document.removeEventListener('keydown', onKey, true); back.remove(); if (prev && prev.focus) prev.focus(); resolve(v); };
    const onKey = (e) => {
      if (e.key === 'Escape') { e.preventDefault(); done(false); }
      if (e.key === 'Tab') {
        const f = back.querySelectorAll('button');
        const first = f[0], last = f[f.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
      }
    };
    back.addEventListener('click', (e) => { if (e.target === back) done(false); });
    back.querySelector('[data-no]').addEventListener('click', () => done(false));
    back.querySelector('[data-yes]').addEventListener('click', () => done(true));
    document.addEventListener('keydown', onKey, true);
    document.body.appendChild(back);
    back.querySelector('[data-no]').focus();
  });

  /* ---------- Huy hiệu số lượng ---------- */
  QLCV.setBadge = (name, n) => {
    n = Math.max(0, parseInt(n, 10) || 0);
    document.querySelectorAll('[data-badge="' + name + '"]').forEach((el) => {
      el.textContent = n > 99 ? '99+' : String(n);
      if (!el.hasAttribute('data-badge-plain')) el.hidden = n <= 0;
    });
    document.dispatchEvent(new CustomEvent('qlcv:badge', { detail: { name, count: n } }));
  };

  /* ---------- Dropdown ---------- */
  const closeDropdowns = (except) => document.querySelectorAll('[data-dropdown].open').forEach((d) => {
    if (d !== except) { d.classList.remove('open'); const b = d.querySelector('[data-dropdown-toggle]'); if (b) b.setAttribute('aria-expanded', 'false'); }
  });
  document.addEventListener('click', (e) => {
    const toggle = e.target.closest('[data-dropdown-toggle]');
    if (toggle) {
      const dd = toggle.closest('[data-dropdown]');
      const open = !dd.classList.contains('open');
      closeDropdowns(dd);
      dd.classList.toggle('open', open);
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open) dd.dispatchEvent(new CustomEvent('dropdown:open'));
      return;
    }
    if (!e.target.closest('[data-dropdown]')) closeDropdowns(null);
  });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeDropdowns(null); });

  /* ---------- Theme ---------- */
  const setCookie = (name, value) => { document.cookie = name + '=' + value + '; path=/; max-age=31536000; SameSite=Lax'; };
  const applyTheme = (theme, save = true) => {
    document.documentElement.setAttribute('data-theme', theme);
    setCookie('qlcv_theme', theme);
    if (save && cfg.user) QLCV.api('/api/preferences', { method: 'POST', body: { theme } }).catch(() => {});
  };
  QLCV.applyTheme = applyTheme;
  document.addEventListener('click', (e) => {
    if (e.target.closest('[data-theme-toggle]')) {
      applyTheme(document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark');
    }
  });

  /* ---------- Sidebar ---------- */
  if (localStorage.getItem('qlcv_sidebar') === 'collapsed') document.body.classList.add('sidebar-collapsed');
  document.addEventListener('click', (e) => {
    if (e.target.closest('[data-sidebar-toggle]')) document.body.classList.toggle('sidebar-open');
    else if (e.target.closest('[data-sidebar-close]')) document.body.classList.remove('sidebar-open');
    else if (e.target.closest('[data-sidebar-collapse]')) {
      const c = document.body.classList.toggle('sidebar-collapsed');
      localStorage.setItem('qlcv_sidebar', c ? 'collapsed' : 'expanded');
    } else if (e.target.closest('.sidebar .nav-link')) document.body.classList.remove('sidebar-open');
    if (e.target.closest('[data-history-back]')) history.back();
  });

  /* ---------- Form: xác nhận, trạng thái loading, tự gửi bộ lọc ---------- */
  document.addEventListener('submit', async (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;
    const msg = form.getAttribute('data-confirm');
    if (msg && !form.__confirmed) {
      e.preventDefault();
      if (await QLCV.confirm(msg)) { form.__confirmed = true; form.requestSubmit ? form.requestSubmit(e.submitter || undefined) : form.submit(); }
      return;
    }
    if (e.defaultPrevented) return;
    const btn = e.submitter || form.querySelector('button[type="submit"]');
    if (btn && !form.hasAttribute('data-autosubmit')) { btn.classList.add('is-loading'); setTimeout(() => btn.classList.remove('is-loading'), 8000); }
  });
  // Quay lại từ bfcache: bỏ trạng thái loading
  window.addEventListener('pageshow', () => document.querySelectorAll('.is-loading').forEach((b) => b.classList.remove('is-loading')));

  let autoTimer;
  document.addEventListener('change', (e) => {
    const form = e.target.closest && e.target.closest('form[data-autosubmit]');
    if (form && e.target.matches('select, input[type="checkbox"], input[type="date"]')) { clearTimeout(autoTimer); autoTimer = setTimeout(() => form.requestSubmit(), 150); }
  });

  /* ---------- Tùy chọn trong hồ sơ ---------- */
  document.addEventListener('change', async (e) => {
    const el = e.target;
    try {
      if (el.matches('[data-pref-theme]')) applyTheme(el.value);
      else if (el.matches('[data-pref-sound]')) { await QLCV.api('/api/preferences', { method: 'POST', body: { chat_sound: el.checked } }); cfg.user.sound = el.checked; QLCV.toast(t('js.saved'), { type: 'success' }); }
      else if (el.matches('[data-pref-language]')) { await QLCV.api('/api/preferences', { method: 'POST', body: { language: el.value } }); location.reload(); }
    } catch (err) { QLCV.toast(err.message, { type: 'error' }); }
  });

  /* ---------- Thông báo flash từ server ---------- */
  const flashEl = document.getElementById('flash-data');
  if (flashEl) {
    try { (JSON.parse(flashEl.textContent) || []).forEach((f) => QLCV.toast(f.message, { type: f.type === 'danger' ? 'error' : f.type, duration: f.type === 'error' ? 7000 : 4500 })); } catch (e) { /* bỏ qua */ }
  }
})();
