/* ==========================================================================
   QLCV - tasks.js : đổi trạng thái, kéo-thả bảng Kanban, checklist, chọn người được giao
   ========================================================================== */
(() => {
  'use strict';
  const QLCV = window.QLCV;
  if (!QLCV) return;
  const t = QLCV.t;

  /* ---------- Đổi trạng thái bằng <select> ---------- */
  document.querySelectorAll('[data-status-select]').forEach((sel) => {
    sel.dataset.prev = sel.value;
    sel.addEventListener('change', async () => {
      sel.disabled = true;
      try {
        const res = await QLCV.api('/tasks/' + sel.dataset.task + '/status', { method: 'POST', body: { status: sel.value } });
        sel.dataset.prev = sel.value;
        QLCV.toast(res.message || t('js.saved'), { type: 'success', duration: 2500 });
      } catch (err) {
        sel.value = sel.dataset.prev;
        QLCV.toast(err.message, { type: 'error' });
      } finally { sel.disabled = false; }
    });
  });

  /* ---------- Kanban kéo-thả ---------- */
  const board = document.getElementById('board');
  if (board) {
    let dragging = null;
    const recount = () => board.querySelectorAll('.board-col').forEach((c) => {
      const n = c.querySelectorAll('.board-card').length;
      const el = c.querySelector('.count');
      if (el) el.textContent = n;
    });
    board.addEventListener('dragstart', (e) => {
      const card = e.target.closest('.board-card');
      if (!card || card.dataset.movable !== '1') { e.preventDefault(); return; }
      dragging = card;
      card.classList.add('dragging');
      e.dataTransfer.effectAllowed = 'move';
      e.dataTransfer.setData('text/plain', card.dataset.task);
    });
    board.addEventListener('dragend', () => {
      if (dragging) dragging.classList.remove('dragging');
      dragging = null;
      board.querySelectorAll('.drag-over').forEach((c) => c.classList.remove('drag-over'));
    });
    board.querySelectorAll('.board-col').forEach((col) => {
      col.addEventListener('dragover', (e) => { if (dragging) { e.preventDefault(); col.classList.add('drag-over'); } });
      col.addEventListener('dragleave', (e) => { if (!col.contains(e.relatedTarget)) col.classList.remove('drag-over'); });
      col.addEventListener('drop', async (e) => {
        e.preventDefault();
        col.classList.remove('drag-over');
        if (!dragging) return;
        const card = dragging;
        const fromCol = card.closest('.board-col');
        const toStatus = col.dataset.status;
        if (fromCol === col) return;
        const nextSibling = card.nextElementSibling;
        col.insertBefore(card, col.querySelector('.board-add'));
        recount();
        try {
          const res = await QLCV.api('/tasks/' + card.dataset.task + '/status', { method: 'POST', body: { status: toStatus } });
          QLCV.toast(res.message || t('js.saved'), { type: 'success', duration: 2000 });
        } catch (err) {
          fromCol.insertBefore(card, nextSibling || fromCol.querySelector('.board-add'));
          recount();
          QLCV.toast(err.message, { type: 'error' });
        }
      });
    });
  }

  /* ---------- Checklist ---------- */
  const ck = document.getElementById('checklist');
  if (ck) {
    const id = ck.dataset.task;
    const can = ck.dataset.can === '1';
    const list = document.getElementById('ck-list');
    const form = document.getElementById('ck-form');
    const render = (items) => {
      const done = items.filter((i) => Number(i.is_done) === 1).length;
      list.innerHTML = items.map((i) =>
        '<li class="' + (Number(i.is_done) ? 'done' : '') + '" data-id="' + i.id + '">' +
        '<input type="checkbox" class="ck-toggle"' + (Number(i.is_done) ? ' checked' : '') + (can ? '' : ' disabled') + ' aria-label="' + QLCV.esc(i.content) + '">' +
        '<span class="ck-text">' + QLCV.esc(i.content) + '</span>' +
        (can ? '<button type="button" class="btn btn-ghost btn-icon ck-del" aria-label="' + QLCV.esc(t('common.delete')) + '">' + QLCV.icon('x') + '</button>' : '') + '</li>').join('');
      document.getElementById('ck-summary').textContent = done + '/' + items.length;
      document.getElementById('ck-progress').style.width = (items.length ? Math.round(done * 100 / items.length) : 0) + '%';
      document.getElementById('ck-empty').hidden = items.length > 0;
    };
    const call = async (path) => {
      try { render((await QLCV.api(path, { method: 'POST' })).items); }
      catch (err) { QLCV.toast(err.message, { type: 'error' }); }
    };
    list.addEventListener('click', (e) => {
      const li = e.target.closest('li');
      if (!li) return;
      if (e.target.closest('.ck-del')) call('/tasks/' + id + '/checklist/' + li.dataset.id + '/delete');
    });
    list.addEventListener('change', (e) => {
      const li = e.target.closest('li');
      if (li && e.target.classList.contains('ck-toggle')) call('/tasks/' + id + '/checklist/' + li.dataset.id + '/toggle');
    });
    if (form) {
      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const input = document.getElementById('ck-input');
        const content = input.value.trim();
        if (!content) { input.focus(); return; }
        try {
          render((await QLCV.api('/tasks/' + id + '/checklist', { method: 'POST', body: { content } })).items);
          input.value = '';
          input.focus();
        } catch (err) { QLCV.toast(err.message, { type: 'error' }); }
      });
    }
  }

  /* ---------- Form công việc: chọn dự án -> danh sách người được giao ---------- */
  const proj = document.querySelector('[data-project-select]');
  const assignee = document.querySelector('[data-assignee-select]');
  if (proj && assignee) {
    proj.addEventListener('change', async () => {
      const prev = assignee.value;
      assignee.disabled = true;
      let members = [];
      try {
        if (proj.value) members = (await QLCV.api('/api/projects/' + proj.value + '/members')).members;
        else if (QLCV.config.user) members = [{ id: QLCV.config.user.id, name: QLCV.config.user.name }];
      } catch (err) { QLCV.toast(err.message, { type: 'error' }); }
      assignee.innerHTML = '<option value="">' + QLCV.esc(t('js.unassigned')) + '</option>' +
        members.map((m) => '<option value="' + m.id + '">' + QLCV.esc(m.name) + '</option>').join('');
      assignee.value = members.some((m) => String(m.id) === prev) ? prev : (QLCV.config.user ? String(QLCV.config.user.id) : '');
      if (assignee.value !== String(QLCV.config.user && QLCV.config.user.id) && !members.some((m) => String(m.id) === assignee.value)) assignee.value = '';
      assignee.disabled = false;
    });
  }

  const tf = document.querySelector('form[data-task-form]');
  if (tf) {
    tf.addEventListener('submit', (e) => {
      const title = tf.querySelector('#title');
      if (!title.value.trim()) {
        e.preventDefault();
        e.stopImmediatePropagation();
        title.classList.add('is-invalid');
        title.focus();
        QLCV.toast(t('js.required'), { type: 'error' });
      }
    }, true);
  }
})();
