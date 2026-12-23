/* ==========================================================================
   QLCV - language.js : định dạng ngày/giờ/số theo ngôn ngữ hiện tại (Intl)
   ========================================================================== */
(() => {
  'use strict';
  const QLCV = window.QLCV;
  if (!QLCV) return;
  const locale = QLCV.config.locale || 'vi-VN';

  const parse = (v) => (v instanceof Date ? v : new Date(v));
  const mk = (opts) => new Intl.DateTimeFormat(locale, opts);
  const fDate = mk({ year: 'numeric', month: '2-digit', day: '2-digit' });
  const fShort = mk({ month: 'short', day: 'numeric' });
  const fTime = mk({ hour: '2-digit', minute: '2-digit' });
  const fDateTime = mk({ year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit' });
  const fNum = new Intl.NumberFormat(locale);

  QLCV.fmt = {
    date: (v) => fDate.format(parse(v)),
    shortDate: (v) => fShort.format(parse(v)),
    time: (v) => fTime.format(parse(v)),
    datetime: (v) => fDateTime.format(parse(v)),
    number: (n) => fNum.format(n),
    sameDay: (a, b) => parse(a).toDateString() === parse(b).toDateString(),
    /** Nhãn ngày cho cuộc trò chuyện: Hôm nay / Hôm qua / ngày đầy đủ */
    dayLabel(v) {
      const d = parse(v), now = new Date();
      if (d.toDateString() === now.toDateString()) return QLCV.t('time.today');
      const y = new Date(now); y.setDate(now.getDate() - 1);
      if (d.toDateString() === y.toDateString()) return QLCV.t('time.yesterday');
      return fDate.format(d);
    },
    relative(v) {
      const diff = Math.max(0, (Date.now() - parse(v).getTime()) / 1000);
      if (diff < 60) return QLCV.t('time.now');
      if (diff < 3600) return QLCV.t('time.minutes', { n: Math.floor(diff / 60) });
      if (diff < 86400) return QLCV.t('time.hours', { n: Math.floor(diff / 3600) });
      if (diff < 86400 * 7) return QLCV.t('time.days', { n: Math.floor(diff / 86400) });
      return fDate.format(parse(v));
    },
    bytes(n) {
      if (n < 1024) return n + ' B';
      if (n < 1048576) return (n / 1024).toFixed(1) + ' KB';
      return (n / 1048576).toFixed(1) + ' MB';
    },
  };

  // <time data-format="datetime|date|time|relative" datetime="...">
  document.querySelectorAll('time[data-format]').forEach((el) => {
    const fn = QLCV.fmt[el.dataset.format];
    if (fn && el.getAttribute('datetime')) el.textContent = fn(el.getAttribute('datetime'));
  });
})();
