/* ==========================================================================
   QLCV - notifications.js : chuông thông báo (tải khi mở, đánh dấu đã đọc)
   ========================================================================== */
(() => {
  'use strict';
  const QLCV = window.QLCV;
  const dd = document.getElementById('notif-dropdown');
  if (!QLCV || !dd) return;
  const t = QLCV.t;
  const list = document.getElementById('notif-list');

  const render = (items) => {
    if (!items.length) {
      list.innerHTML = '<div class="empty-state" style="padding:var(--sp-5)">' + QLCV.icon('check') + '<p>' + QLCV.esc(t('js.notif_empty')) + '</p></div>';
      return;
    }
    list.innerHTML = items.map((n) =>
      '<a class="notif-item' + (n.read ? '' : ' unread') + '" href="' + QLCV.esc(n.link) + '" data-id="' + n.id + '">' +
      '<div>' + QLCV.esc(n.text) + '</div><div class="t">' + QLCV.esc(n.time) + '</div></a>').join('');
  };

  const load = async () => {
    list.innerHTML = '<div class="loading-box"><span class="spinner"></span></div>';
    try {
      const res = await QLCV.api('/api/notifications');
      render(res.items);
      QLCV.setBadge('notif', res.unread);
    } catch (err) {
      list.innerHTML = '<div class="alert alert-danger" style="margin:var(--sp-3)">' + QLCV.esc(err.message) + '</div>';
    }
  };
  dd.addEventListener('dropdown:open', load);

  list.addEventListener('click', async (e) => {
    const a = e.target.closest('a.notif-item');
    if (!a) return;
    e.preventDefault();
    try { await QLCV.api('/notifications/' + a.dataset.id + '/read', { method: 'POST' }); } catch (err) { /* vẫn chuyển trang */ }
    location.href = a.getAttribute('href');
  });

  document.getElementById('notif-read-all').addEventListener('click', async () => {
    try {
      await QLCV.api('/notifications/read-all', { method: 'POST' });
      QLCV.setBadge('notif', 0);
      list.querySelectorAll('.unread').forEach((n) => n.classList.remove('unread'));
    } catch (err) { QLCV.toast(err.message, { type: 'error' }); }
  });
})();
