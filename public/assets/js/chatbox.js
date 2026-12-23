/* ==========================================================================
   QLCV - chatbox.js : Chatbox (widget nổi + trang /chat)
   Cơ chế cập nhật: AJAX polling có kiểm soát (không phải WebSocket):
   - chỉ hỏi tin mới hơn after_id của hội thoại đang mở, không tải lại toàn bộ lịch sử;
   - 3s khi đang mở & tab hiển thị, 15s khi đóng, 30s khi tab bị ẩn; tự giãn thời gian khi lỗi mạng.
   ========================================================================== */
(() => {
  'use strict';
  const QLCV = window.QLCV;
  const root = document.getElementById('chatbox');
  if (!QLCV || !root || !QLCV.config.user) return;

  const cfg = QLCV.config;
  const cc = cfg.chat || {};
  const t = QLCV.t;
  const esc = QLCV.esc;
  const $ = (id) => document.getElementById(id);
  const mode = root.dataset.mode;
  const isStaff = root.dataset.staff === '1';
  const SS = 'qlcv_chat_state';

  const el = {
    fab: $('chat-fab'), panes: $('chat-panes'), list: $('chat-list'), search: $('chat-search'),
    newBtn: $('chat-new-btn'), newBox: $('chat-new'), userSearch: $('chat-user-search'), userResults: $('chat-user-results'),
    supportForm: $('chat-support-form'), supportSubject: $('chat-support-subject'),
    soundBtn: $('chat-sound-btn'), desktopBtn: $('chat-desktop-btn'),
    empty: $('chat-thread-empty'), thread: $('chat-thread'), title: $('chat-thread-title'), sub: $('chat-thread-sub'), avatar: $('chat-thread-avatar'),
    back: $('chat-back'), archive: $('chat-archive-btn'), supportBar: $('chat-support-bar'),
    msgs: $('chat-messages'), notice: $('chat-notice'), form: $('chat-form'), input: $('chat-input'),
    attachBtn: $('chat-attach-btn'), fileInput: $('chat-file-input'), files: $('chat-files'), sendBtn: $('chat-send-btn'),
  };

  const st = {
    open: mode === 'page', tab: 'active', q: '', convs: [], current: null, messages: [], lastId: 0, firstId: 0, hasMore: false,
    peerRead: 0, notified: -1, listVersion: '', files: [], queue: Promise.resolve(), fail: 0, timer: null, inflight: false,
    soundOn: !!cfg.user.sound, desktopOn: localStorage.getItem('qlcv_chat_desktop') === '1' && 'Notification' in window && Notification.permission === 'granted',
    loadingOlder: false, offline: false, userSearchT: null, searchT: null,
  };

  /* ---------------- tiện ích ---------------- */
  const crcTable = (() => { const t2 = []; for (let n = 0; n < 256; n++) { let c = n; for (let k = 0; k < 8; k++) c = c & 1 ? 0xEDB88320 ^ (c >>> 1) : c >>> 1; t2[n] = c >>> 0; } return t2; })();
  const crc32 = (s) => { const b = new TextEncoder().encode(s); let c = 0xFFFFFFFF; for (const x of b) c = crcTable[(c ^ x) & 0xFF] ^ (c >>> 8); return (c ^ 0xFFFFFFFF) >>> 0; };
  const PALETTE = ['#4f46e5', '#0891b2', '#059669', '#d97706', '#dc2626', '#7c3aed', '#db2777', '#0d9488'];
  const initials = (name) => {
    const p = String(name || '?').replace(/\([^)]*\)/g, '').trim().split(/\s+/);
    if (!p[0]) return '?';
    return (Array.from(p[0])[0] + (p.length > 1 ? Array.from(p[p.length - 1])[0] : '')).toUpperCase();
  };
  const avatar = (name, size = '', online = null) =>
    '<span class="avatar ' + size + '" style="background:' + PALETTE[crc32(String(name)) % PALETTE.length] + '" aria-hidden="true">' + esc(initials(name)) +
    (online === null ? '' : '<span class="presence' + (online ? ' online' : '') + '"></span>') + '</span>';
  const linkify = (s) => esc(s).replace(/(https?:\/\/[^\s<]+)/g, '<a href="$1" target="_blank" rel="noopener noreferrer nofollow">$1</a>');
  const uuid = () => (crypto.randomUUID ? crypto.randomUUID() : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => { const r = Math.random() * 16 | 0; return (c === 'x' ? r : (r & 3 | 8)).toString(16); }));
  const debounce = (fn, ms) => { let h; return (...a) => { clearTimeout(h); h = setTimeout(() => fn(...a), ms); }; };
  const nearBottom = () => el.msgs.scrollHeight - el.msgs.scrollTop - el.msgs.clientHeight < 80;
  const toBottom = () => { el.msgs.scrollTop = el.msgs.scrollHeight; };
  const visible = () => !document.hidden && st.open;
  const saveState = () => { if (mode !== 'widget') return; try { sessionStorage.setItem(SS, JSON.stringify({ open: st.open, conv: st.current ? st.current.id : 0 })); } catch (e) { /* bỏ qua */ } };

  const notice = (msg, err = true) => {
    el.notice.hidden = !msg;
    el.notice.textContent = msg || '';
    el.notice.classList.toggle('err', err);
  };

  /* ---------------- âm thanh & thông báo trình duyệt ---------------- */
  let audioCtx = null;
  const beep = () => {
    if (!st.soundOn) return;
    try {
      audioCtx = audioCtx || new (window.AudioContext || window.webkitAudioContext)();
      const now = audioCtx.currentTime;
      [660, 880].forEach((f, i) => {
        const o = audioCtx.createOscillator(), g = audioCtx.createGain();
        o.type = 'sine'; o.frequency.value = f;
        g.gain.setValueAtTime(0.0001, now + i * 0.12);
        g.gain.exponentialRampToValueAtTime(0.12, now + i * 0.12 + 0.02);
        g.gain.exponentialRampToValueAtTime(0.0001, now + i * 0.12 + 0.18);
        o.connect(g); g.connect(audioCtx.destination);
        o.start(now + i * 0.12); o.stop(now + i * 0.12 + 0.2);
      });
    } catch (e) { /* trình duyệt chặn âm thanh */ }
  };
  const syncToggles = () => {
    el.soundBtn.setAttribute('aria-pressed', st.soundOn ? 'true' : 'false');
    el.soundBtn.querySelector('.s-on').hidden = !st.soundOn;
    el.soundBtn.querySelector('.s-off').hidden = st.soundOn;
    el.desktopBtn.setAttribute('aria-pressed', st.desktopOn ? 'true' : 'false');
    el.desktopBtn.classList.toggle('btn-soft', st.desktopOn);
    if (!('Notification' in window)) el.desktopBtn.hidden = true;
  };
  el.soundBtn.addEventListener('click', async () => {
    st.soundOn = !st.soundOn;
    syncToggles();
    if (st.soundOn) beep();
    try { await QLCV.api('/api/preferences', { method: 'POST', body: { chat_sound: st.soundOn } }); } catch (e) { /* giữ trạng thái cục bộ */ }
  });
  el.desktopBtn.addEventListener('click', async () => {
    if (!('Notification' in window)) return;
    if (st.desktopOn) { st.desktopOn = false; localStorage.setItem('qlcv_chat_desktop', '0'); syncToggles(); return; }
    let perm = Notification.permission;
    if (perm === 'default') perm = await Notification.requestPermission();
    st.desktopOn = perm === 'granted';
    localStorage.setItem('qlcv_chat_desktop', st.desktopOn ? '1' : '0');
    if (perm === 'denied') QLCV.toast(t('chat.desktop_denied'), { type: 'warning' });
    syncToggles();
  });

  /* ---------------- danh sách hội thoại ---------------- */
  const convItem = (c) =>
    '<button type="button" class="chat-item' + (st.current && st.current.id === c.id ? ' active' : '') + (c.unread > 0 ? ' unread' : '') + '" data-conv="' + c.id + '">' +
    avatar(c.title, '', c.type === 'direct' ? c.online : null) +
    '<span class="info"><span class="name"><span>' + esc(c.title) + '</span><time>' + esc(c.last_message_at ? QLCV.fmt.relative(c.last_message_at) : '') + '</time></span>' +
    '<span class="prev"><span>' + (c.type === 'support' ? '<span class="badge conv-' + esc(c.status) + '">' + esc(t('conv.status.' + c.status)) + '</span> ' : '') + esc(c.preview || c.subtitle || t('chat.no_messages')) + '</span>' +
    (c.unread > 0 ? '<span class="chat-unread">' + (c.unread > 99 ? '99+' : c.unread) + '</span>' : '') + '</span></span></button>';

  const renderList = (convs) => {
    st.convs = convs;
    if (!convs.length) {
      el.list.innerHTML = '<div class="chat-empty">' + QLCV.icon('message') + '<b>' + esc(t(st.tab === 'archived' ? 'chat.no_archived' : 'chat.no_convs')) + '</b><span>' + esc(t('chat.no_convs_hint')) + '</span></div>';
      return;
    }
    el.list.innerHTML = convs.map(convItem).join('');
  };

  const loadList = async () => {
    try {
      const res = await QLCV.api('/api/chat/conversations?archived=' + (st.tab === 'archived' ? 1 : 0));
      renderList(res.conversations);
      QLCV.setBadge('chat', res.unread_total);
    } catch (err) {
      if (!st.convs.length) el.list.innerHTML = '<div class="chat-empty"><b>' + esc(err.message) + '</b><button class="btn btn-sm" type="button" data-retry-list>' + esc(t('common.retry')) + '</button></div>';
    }
  };

  const runSearch = async (q) => {
    if (q.length < 2) { loadList(); return; }
    el.list.innerHTML = '<div class="chat-loading"><span class="spinner"></span></div>';
    try {
      const res = await QLCV.api('/api/chat/search?q=' + encodeURIComponent(q));
      let html = '';
      if (res.conversations.length) html += '<div class="chat-section-title">' + esc(t('chat.search_convs')) + '</div>' + res.conversations.map(convItem).join('');
      if (res.messages.length) {
        html += '<div class="chat-section-title">' + esc(t('chat.search_msgs')) + '</div>' + res.messages.map((m) =>
          '<button type="button" class="chat-item" data-conv="' + m.conversation_id + '">' + avatar(m.sender_name) + '<span class="info"><span class="name"><span>' + esc(m.sender_name) + '</span><time>' + esc(QLCV.fmt.relative(m.created_at)) + '</time></span><span class="prev"><span>' + esc(m.snippet) + '</span></span></span></button>').join('');
      }
      el.list.innerHTML = html || '<div class="chat-empty"><b>' + esc(t('chat.search_none')) + '</b></div>';
    } catch (err) { el.list.innerHTML = '<div class="chat-empty"><b>' + esc(err.message) + '</b></div>'; }
  };

  /* ---------------- hiển thị tin nhắn ---------------- */
  const attachmentHtml = (a) => {
    if (a.is_image) {
      return '<a class="attach-img" href="' + esc(a.url) + '" target="_blank" rel="noopener"><img src="' + esc(a.url) + '" alt="' + esc(a.name) + '" loading="lazy"></a>';
    }
    return '<a class="attach-file" href="' + esc(a.url) + '?download=1" download>' + QLCV.icon('file') + '<span><span class="nm">' + esc(a.name) + '</span><small>' + esc(QLCV.fmt.bytes(a.size)) + '</small></span>' + QLCV.icon('download') + '</a>';
  };

  const msgHtml = (m, prev, isLastMine) => {
    const cont = prev && prev.sender_id === m.sender_id && !m.pending && !prev.pending && (new Date(m.created_at) - new Date(prev.created_at)) < 300000 && QLCV.fmt.sameDay(m.created_at, prev.created_at);
    let html = '';
    if (!prev || !QLCV.fmt.sameDay(m.created_at, prev.created_at)) html += '<div class="chat-day">' + esc(QLCV.fmt.dayLabel(m.created_at)) + '</div>';
    const showName = !m.mine && !cont && st.current && st.current.type === 'support';
    let body;
    if (m.deleted) body = '<div class="bubble deleted">' + esc(t('chat.message_deleted')) + '</div>';
    else {
      body = '';
      if (m.body) body += '<div class="bubble' + (m.pending ? ' pending' : '') + (m.failed ? ' failed' : '') + '">' + linkify(m.body) + '</div>';
      if (m.attachments && m.attachments.length) body += '<div class="attach">' + m.attachments.map(attachmentHtml).join('') + '</div>';
      if (!m.body && !(m.attachments && m.attachments.length)) body = '<div class="bubble pending">…</div>';
    }
    let status = '';
    if (m.mine) {
      if (m.failed) status = '<span style="color:var(--danger)">' + esc(t('chat.failed')) + '</span> <button type="button" style="opacity:1" data-retry="' + esc(m.client_uuid) + '">' + esc(t('chat.retry')) + '</button>';
      else if (m.pending) status = esc(t('chat.sending'));
      else if (isLastMine) status = esc(t(st.peerRead >= m.id ? 'chat.seen' : 'chat.sent'));
    }
    const canRecall = !m.pending && !m.failed && !m.deleted && (m.mine || cfg.user.role === 'admin');
    html += '<div class="msg' + (m.mine ? ' mine' : '') + (cont ? ' cont' : '') + '" data-id="' + esc(m.id) + '">' +
      (showName ? '<div class="sender">' + esc(m.sender_name) + '</div>' : '') + body +
      '<div class="msg-meta"><span>' + esc(QLCV.fmt.time(m.created_at)) + '</span>' + (status ? '<span>' + status + '</span>' : '') +
      (canRecall ? '<button type="button" data-recall="' + m.id + '" aria-label="' + esc(t('chat.recall')) + '">' + esc(t('chat.recall')) + '</button>' : '') + '</div></div>';
    return html;
  };

  const renderMessages = (keep = false) => {
    const oldH = el.msgs.scrollHeight, oldTop = el.msgs.scrollTop;
    const stick = nearBottom();
    let lastMineIdx = -1;
    st.messages.forEach((m, i) => { if (m.mine && !m.pending && !m.failed && !m.deleted) lastMineIdx = i; });
    let html = '';
    if (st.hasMore) html += '<button type="button" class="btn btn-sm btn-ghost chat-more" data-older>' + esc(t('chat.load_older')) + '</button>';
    st.messages.forEach((m, i) => { html += msgHtml(m, st.messages[i - 1], i === lastMineIdx); });
    if (!st.messages.length) html = '<div class="chat-empty">' + QLCV.icon('message') + '<span>' + esc(t('chat.say_hello')) + '</span></div>';
    el.msgs.innerHTML = html;
    if (keep) el.msgs.scrollTop = oldTop + (el.msgs.scrollHeight - oldH);
    else if (stick) toBottom();
    else el.msgs.scrollTop = oldTop;
  };

  /* ---------------- tiêu đề & thanh hỗ trợ ---------------- */
  const renderHeader = (c) => {
    el.title.textContent = c.title;
    el.sub.textContent = c.type === 'direct' ? (c.online ? t('chat.online') : c.subtitle) : t('chat.support_label') + ' · ' + c.subtitle;
    el.avatar.innerHTML = avatar(c.title, '', c.type === 'direct' ? c.online : null);
    el.archive.setAttribute('data-tooltip', t(st.tab === 'archived' ? 'chat.unarchive' : 'chat.archive'));
    if (c.type !== 'support') { el.supportBar.hidden = true; return; }
    let h = '<span class="badge conv-' + esc(c.status) + '">' + esc(t('conv.status.' + c.status)) + '</span>';
    if (c.can_manage) {
      h += '<button class="btn btn-sm btn-soft" type="button" data-support="claim">' + esc(t('chat.claim')) + '</button>';
      h += c.status === 'closed'
        ? '<button class="btn btn-sm" type="button" data-support="reopen">' + esc(t('chat.reopen')) + '</button>'
        : '<button class="btn btn-sm" type="button" data-support="close">' + esc(t('chat.close_ticket')) + '</button>';
    } else if (c.is_owner && c.status !== 'closed') {
      h += '<button class="btn btn-sm" type="button" data-support="close">' + esc(t('chat.close_ticket')) + '</button>';
    }
    el.supportBar.innerHTML = h;
    el.supportBar.hidden = false;
  };

  /* ---------------- mở hội thoại ---------------- */
  const showThread = (on) => {
    el.empty.hidden = on;
    el.thread.hidden = !on;
    el.panes.dataset.view = on ? 'thread' : 'list';
  };

  const openConversation = async (id, opts = {}) => {
    if (!st.open) setOpen(true);
    st.current = { id, type: 'direct' };
    st.messages = []; st.lastId = 0; st.firstId = 0; st.hasMore = false; st.peerRead = 0;
    showThread(true);
    el.title.textContent = '…'; el.sub.textContent = ''; el.avatar.innerHTML = '';
    el.msgs.innerHTML = '<div class="chat-loading"><span class="spinner"></span></div>';
    el.supportBar.hidden = true;
    notice('');
    el.list.querySelectorAll('.chat-item').forEach((b) => b.classList.toggle('active', Number(b.dataset.conv) === id));
    try {
      const res = await QLCV.api('/api/chat/conversations/' + id + '/messages?limit=30');
      if (!st.current || st.current.id !== id) return;
      st.current = res.conversation;
      st.messages = res.messages;
      st.hasMore = res.has_more;
      st.peerRead = res.peer_read_id;
      st.lastId = st.messages.length ? st.messages[st.messages.length - 1].id : 0;
      st.firstId = st.messages.length ? st.messages[0].id : 0;
      renderHeader(st.current);
      renderMessages();
      toBottom();
      saveState();
      loadList();
      poll(true);
      if (!opts.noFocus && !('ontouchstart' in window)) el.input.focus();
    } catch (err) {
      st.current = null;
      showThread(false);
      QLCV.toast(err.message, { type: 'error' });
      saveState();
    }
  };

  const loadOlder = async () => {
    if (!st.current || !st.hasMore || st.loadingOlder) return;
    st.loadingOlder = true;
    try {
      const res = await QLCV.api('/api/chat/conversations/' + st.current.id + '/messages?limit=30&before_id=' + st.firstId);
      st.messages = res.messages.concat(st.messages);
      st.hasMore = res.has_more;
      st.firstId = st.messages[0].id;
      renderMessages(true);
    } catch (err) { QLCV.toast(err.message, { type: 'error' }); }
    st.loadingOlder = false;
  };
  el.msgs.addEventListener('scroll', () => { if (el.msgs.scrollTop < 40) loadOlder(); });

  /* ---------------- gửi tin nhắn ---------------- */
  const renderFiles = () => {
    el.files.innerHTML = st.files.map((f, i) => '<span class="chat-file-chip"><span>' + esc(f.name) + '</span><button type="button" data-rmfile="' + i + '" aria-label="' + esc(t('common.remove')) + '">×</button></span>').join('');
  };
  el.attachBtn.addEventListener('click', () => el.fileInput.click());
  el.fileInput.addEventListener('change', () => {
    for (const f of Array.from(el.fileInput.files)) {
      const ext = (f.name.split('.').pop() || '').toLowerCase();
      if (st.files.length >= cc.maxFiles) { QLCV.toast(t('chat.err_too_many_files', { n: cc.maxFiles }), { type: 'warning' }); break; }
      if (!cc.allowedExt.includes(ext)) { QLCV.toast(t('chat.err_file_type') + ' (' + f.name + ')', { type: 'warning' }); continue; }
      if (f.size > cc.maxFileMb * 1048576) { QLCV.toast(t('chat.err_file_size', { mb: cc.maxFileMb }) + ' (' + f.name + ')', { type: 'warning' }); continue; }
      st.files.push(f);
    }
    el.fileInput.value = '';
    renderFiles();
  });
  el.files.addEventListener('click', (e) => {
    const b = e.target.closest('[data-rmfile]');
    if (b) { st.files.splice(Number(b.dataset.rmfile), 1); renderFiles(); }
  });

  const autoGrow = () => { el.input.style.height = 'auto'; el.input.style.height = Math.min(el.input.scrollHeight, 120) + 'px'; };
  el.input.addEventListener('input', autoGrow);
  el.input.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); el.form.requestSubmit(); }
  });

  const mergeMessages = (incoming) => {
    let changed = false;
    incoming.forEach((m) => {
      const byId = st.messages.findIndex((x) => x.id === m.id);
      if (byId >= 0) { st.messages[byId] = m; changed = true; return; }
      const byUuid = m.client_uuid ? st.messages.findIndex((x) => x.client_uuid === m.client_uuid && (x.pending || x.failed)) : -1;
      if (byUuid >= 0) st.messages[byUuid] = m; else st.messages.push(m);
      changed = true;
    });
    st.messages.sort((a, b) => (a.pending ? 1 : 0) - (b.pending ? 1 : 0) || (typeof a.id === 'number' && typeof b.id === 'number' ? a.id - b.id : 0));
    const real = st.messages.filter((m) => typeof m.id === 'number');
    if (real.length) { st.lastId = Math.max(st.lastId, real[real.length - 1].id); st.firstId = real[0].id; }
    return changed;
  };

  const sendPayload = (conv, p) => {
    st.queue = st.queue.then(async () => {
      const fd = new FormData();
      fd.append('body', p.body);
      fd.append('client_uuid', p.uuid);
      p.files.forEach((f) => fd.append('files[]', f));
      try {
        const res = await QLCV.api('/api/chat/conversations/' + conv + '/messages', { method: 'POST', body: fd });
        if (st.current && st.current.id === conv) { mergeMessages([res.message]); renderMessages(); toBottom(); }
        loadList();
      } catch (err) {
        const m = st.messages.find((x) => x.client_uuid === p.uuid);
        if (m) { m.pending = false; m.failed = true; m.payload = p; }
        if (st.current && st.current.id === conv) renderMessages();
        QLCV.toast(err.message, { type: 'error' });
      }
    });
  };

  el.form.addEventListener('submit', (e) => {
    e.preventDefault();
    if (!st.current) return;
    const body = el.input.value.trim();
    if (!body && !st.files.length) return;
    const p = { body, uuid: uuid(), files: st.files.slice() };
    mergeMessages([{
      id: 'tmp-' + p.uuid, conversation_id: st.current.id, sender_id: cfg.user.id, sender_name: cfg.user.name, mine: true, body, deleted: false,
      created_at: new Date().toISOString(), client_uuid: p.uuid, pending: true,
      attachments: p.files.map((f) => ({ id: 0, name: f.name, size: f.size, is_image: false, url: '#' })),
    }]);
    el.input.value = ''; autoGrow();
    st.files = []; renderFiles();
    renderMessages(); toBottom();
    sendPayload(st.current.id, p);
  });

  el.msgs.addEventListener('click', async (e) => {
    if (e.target.closest('[data-older]')) { loadOlder(); return; }
    const retry = e.target.closest('[data-retry]');
    if (retry) {
      const m = st.messages.find((x) => x.client_uuid === retry.dataset.retry);
      if (m && m.payload) { m.failed = false; m.pending = true; renderMessages(); sendPayload(st.current.id, m.payload); }
      return;
    }
    const rec = e.target.closest('[data-recall]');
    if (rec && await QLCV.confirm(t('chat.recall_confirm'), { okText: t('chat.recall') })) {
      try {
        await QLCV.api('/api/chat/messages/' + rec.dataset.recall + '/delete', { method: 'POST' });
        const m = st.messages.find((x) => x.id === Number(rec.dataset.recall));
        if (m) { m.deleted = true; m.body = null; m.attachments = []; }
        renderMessages();
        loadList();
      } catch (err) { QLCV.toast(err.message, { type: 'error' }); }
    }
  });

  /* ---------------- thao tác hội thoại ---------------- */
  el.supportBar.addEventListener('click', async (e) => {
    const b = e.target.closest('[data-support]');
    if (!b || !st.current) return;
    b.disabled = true;
    try {
      const res = await QLCV.api('/api/chat/conversations/' + st.current.id + '/support', { method: 'POST', body: { action: b.dataset.support } });
      QLCV.toast(res.message, { type: 'success', duration: 2500 });
      openConversation(st.current.id, { noFocus: true });
    } catch (err) { QLCV.toast(err.message, { type: 'error' }); b.disabled = false; }
  });

  el.archive.addEventListener('click', async () => {
    if (!st.current) return;
    try {
      await QLCV.api('/api/chat/conversations/' + st.current.id + '/archive', { method: 'POST', body: { archived: st.tab !== 'archived' } });
      QLCV.toast(t(st.tab === 'archived' ? 'chat.unarchived' : 'chat.archived'), { type: 'success', duration: 2000 });
      closeThread();
      loadList();
    } catch (err) { QLCV.toast(err.message, { type: 'error' }); }
  });

  const closeThread = () => { st.current = null; showThread(false); saveState(); el.list.querySelectorAll('.active').forEach((b) => b.classList.remove('active')); };
  el.back.addEventListener('click', () => { closeThread(); loadList(); });

  el.list.addEventListener('click', (e) => {
    if (e.target.closest('[data-retry-list]')) { loadList(); return; }
    const b = e.target.closest('[data-conv]');
    if (b) openConversation(Number(b.dataset.conv));
  });

  el.search.addEventListener('input', debounce(() => { st.q = el.search.value.trim(); runSearch(st.q); }, 300));
  root.querySelectorAll('[data-list-tab]').forEach((b) => b.addEventListener('click', () => {
    st.tab = b.dataset.listTab;
    root.querySelectorAll('[data-list-tab]').forEach((x) => x.classList.toggle('active', x === b));
    el.search.value = ''; st.q = '';
    loadList();
  }));

  /* ---------------- tạo hội thoại mới ---------------- */
  el.newBtn.addEventListener('click', () => {
    el.newBox.hidden = !el.newBox.hidden;
    if (!el.newBox.hidden) { el.userSearch.focus(); searchUsers(''); }
  });
  root.querySelectorAll('[data-new-tab]').forEach((b) => b.addEventListener('click', () => {
    root.querySelectorAll('[data-new-tab]').forEach((x) => x.classList.toggle('active', x === b));
    root.querySelectorAll('[data-new-panel]').forEach((p) => { p.hidden = p.dataset.newPanel !== b.dataset.newTab; });
  }));
  const searchUsers = async (q) => {
    el.userResults.innerHTML = '<div class="chat-loading"><span class="spinner"></span></div>';
    try {
      const res = await QLCV.api('/api/chat/users?q=' + encodeURIComponent(q));
      el.userResults.innerHTML = res.users.length ? res.users.map((u) =>
        '<button type="button" class="chat-item" data-user="' + u.id + '">' + avatar(u.name, '', u.online) + '<span class="info"><span class="name"><span>' + esc(u.name) + '</span></span><span class="prev"><span>@' + esc(u.username) + ' · ' + esc(t('role.' + u.role)) + '</span></span></span></button>').join('')
        : '<div class="muted text-sm" style="padding:var(--sp-2)">' + esc(t('chat.no_users')) + '</div>';
    } catch (err) { el.userResults.innerHTML = '<div class="field-error">' + esc(err.message) + '</div>'; }
  };
  el.userSearch.addEventListener('input', debounce(() => searchUsers(el.userSearch.value.trim()), 250));
  el.userResults.addEventListener('click', async (e) => {
    const b = e.target.closest('[data-user]');
    if (!b) return;
    try {
      const res = await QLCV.api('/api/chat/conversations', { method: 'POST', body: { type: 'direct', user_id: Number(b.dataset.user) } });
      el.newBox.hidden = true;
      openConversation(res.conversation_id);
    } catch (err) { QLCV.toast(err.message, { type: 'error' }); }
  });
  if (el.supportForm) el.supportForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const subject = el.supportSubject.value.trim();
    if (!subject) { el.supportSubject.focus(); return; }
    try {
      const res = await QLCV.api('/api/chat/conversations', { method: 'POST', body: { type: 'support', subject } });
      el.supportSubject.value = '';
      el.newBox.hidden = true;
      openConversation(res.conversation_id);
    } catch (err) { QLCV.toast(err.message, { type: 'error' }); }
  });

  /* ---------------- polling ---------------- */
  const interval = () => {
    let base = document.hidden ? cc.pollHidden : (st.open ? cc.pollActive : cc.pollIdle);
    if (st.fail > 0) base = Math.min(60000, base * Math.pow(2, Math.min(st.fail, 4)));
    return base;
  };
  const schedule = () => { clearTimeout(st.timer); st.timer = setTimeout(() => poll(false), interval()); };

  const handleIncoming = (list) => {
    list.forEach((m) => {
      const viewing = st.open && !document.hidden && st.current && st.current.id === m.conversation_id;
      if (viewing) return;
      beep();
      QLCV.toast(m.preview, { type: 'info', title: m.sender_name, duration: 6000, onClick: () => openConversation(m.conversation_id) });
      if (st.desktopOn && document.hidden && 'Notification' in window && Notification.permission === 'granted') {
        try { const n = new Notification(m.sender_name, { body: m.preview, tag: 'qlcv-' + m.conversation_id }); n.onclick = () => { window.focus(); openConversation(m.conversation_id); n.close(); }; } catch (e) { /* bỏ qua */ }
      }
    });
  };

  const poll = async (now) => {
    if (st.inflight) return;
    st.inflight = true;
    clearTimeout(st.timer);
    const ctl = new AbortController();
    const to = setTimeout(() => ctl.abort(), 12000);
    try {
      const q = new URLSearchParams({ notified_id: String(st.notified) });
      if (st.current) { q.set('conversation_id', st.current.id); q.set('after_id', st.lastId); if (visible()) q.set('mark_read', '1'); }
      const res = await QLCV.api('/api/chat/poll?' + q.toString(), { signal: ctl.signal });
      if (st.fail > 0 || st.offline) { st.fail = 0; st.offline = false; notice(''); }
      QLCV.setBadge('chat', res.unread_total);
      QLCV.setBadge('notif', res.notif_unread);
      if (st.notified < 0) st.notified = res.max_id; else { handleIncoming(res.incoming || []); st.notified = Math.max(st.notified, res.max_id); }
      if (res.conversation_lost) { closeThread(); }
      if (st.current && res.messages) {
        st.peerRead = res.peer_read_id ?? st.peerRead;
        const fresh = res.messages.filter((m) => !st.messages.some((x) => x.id === m.id && !m.deleted && x.deleted === m.deleted && x.body === m.body));
        const statusChanged = res.conversation_status && res.conversation_status !== st.current.status;
        if (fresh.length) {
          const stick = nearBottom();
          mergeMessages(fresh);
          renderMessages();
          if (stick) toBottom();
        } else if (res.messages.length === 0) renderMessages(true);
        const gone = st.messages.filter((m) => !m.deleted && (res.recalled || []).includes(m.id));
        if (gone.length) { gone.forEach((m) => { m.deleted = true; m.body = null; m.attachments = []; }); renderMessages(true); }
        if (statusChanged) { st.current.status = res.conversation_status; renderHeader(st.current); }
      }
      if (res.list_version !== st.listVersion) { st.listVersion = res.list_version; if (st.open && !st.q) loadList(); }
    } catch (err) {
      if (err.name === 'AbortError' || err.network) {
        st.fail++; st.offline = true;
        if (st.open && st.current) notice(t('chat.offline'));
      }
    } finally { clearTimeout(to); st.inflight = false; schedule(); }
  };

  document.addEventListener('visibilitychange', () => { if (!document.hidden) poll(true); else schedule(); });
  window.addEventListener('online', () => { st.fail = 0; poll(true); });
  window.addEventListener('offline', () => { st.offline = true; if (st.open && st.current) notice(t('chat.offline')); });

  /* ---------------- mở / đóng widget ---------------- */
  const setOpen = (on) => {
    st.open = on;
    root.classList.toggle('is-open', on || mode === 'page');
    el.fab.setAttribute('aria-expanded', on ? 'true' : 'false');
    saveState();
    if (on) { loadList(); poll(true); }
    else schedule();
  };
  if (mode === 'widget') {
    el.fab.addEventListener('click', () => { setOpen(true); });
    root.querySelectorAll('#chat-close-btn, [data-chat-close]').forEach((b) => b.addEventListener('click', () => { setOpen(false); el.fab.focus(); }));
    root.addEventListener('keydown', (e) => { if (e.key === 'Escape' && st.open && !e.defaultPrevented) { setOpen(false); el.fab.focus(); } });
  }

  /* ---------------- khởi tạo ---------------- */
  syncToggles();
  showThread(false);
  const startConv = Number(root.dataset.open) || Number(new URLSearchParams(location.search).get('c')) || 0;
  let saved = null;
  try { saved = JSON.parse(sessionStorage.getItem(SS) || 'null'); } catch (e) { /* bỏ qua */ }
  if (mode === 'page') {
    loadList();
    if (startConv) openConversation(startConv, { noFocus: true });
    else poll(true);
  } else if (saved && saved.open) {
    setOpen(true);
    if (saved.conv) openConversation(saved.conv, { noFocus: true });
  } else poll(true);
  // Cho phép mở chat từ nơi khác trên trang: QLCV.chat.open(id)
  QLCV.chat = { open: (id) => (id ? openConversation(id) : setOpen(true)) };
})();
