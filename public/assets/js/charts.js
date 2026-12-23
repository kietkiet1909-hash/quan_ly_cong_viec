/* ==========================================================================
   QLCV - charts.js : thư viện biểu đồ SVG nhẹ (line, bar, donut, cột danh mục, thanh ngang)
   Không phụ thuộc thư viện bên ngoài; tự co giãn theo khung chứa.
   ========================================================================== */
(() => {
  'use strict';
  const NS = 'http://www.w3.org/2000/svg';
  const QLCV = window.QLCV || { t: (k) => k, fmt: {} };

  const el = (tag, attrs = {}, parent) => {
    const n = document.createElementNS(NS, tag);
    for (const k of Object.keys(attrs)) n.setAttribute(k, attrs[k]);
    if (parent) parent.appendChild(n);
    return n;
  };
  const niceMax = (v) => {
    if (v <= 4) return 4;
    const p = Math.pow(10, Math.floor(Math.log10(v)));
    const f = v / p;
    return (f <= 1 ? 1 : f <= 2 ? 2 : f <= 4 ? 4 : f <= 5 ? 5 : 10) * p;
  };
  const num = (n) => (QLCV.fmt && QLCV.fmt.number ? QLCV.fmt.number(n) : String(n));
  const clear = (c) => { c.innerHTML = ''; };

  const empty = (c) => {
    clear(c);
    c.innerHTML = '<div class="chart-empty"><span>' + QLCV.t('dash.no_data') + '</span></div>';
  };
  const legend = (c, items) => {
    const lg = document.createElement('div');
    lg.className = 'chart-legend';
    items.forEach((i) => {
      const s = document.createElement('span');
      s.innerHTML = '<i style="background:' + i.color + '"></i>' + String(i.label).replace(/</g, '&lt;') + (i.value !== undefined ? ' <b>' + num(i.value) + '</b>' : '');
      lg.appendChild(s);
    });
    c.appendChild(lg);
  };

  const W = 640, H = 260, M = { l: 38, r: 12, t: 14, b: 30 };

  /** Khung trục & lưới dùng chung cho line/bar theo thời gian. */
  const frame = (c, labels, max) => {
    clear(c);
    c.style.position = 'relative';
    const svg = el('svg', { viewBox: '0 0 ' + W + ' ' + H, role: 'img', preserveAspectRatio: 'xMidYMid meet' });
    const grid = el('g', { class: 'chart-grid' }, svg);
    const axis = el('g', { class: 'chart-axis' }, svg);
    const ih = H - M.t - M.b;
    for (let i = 0; i <= 4; i++) {
      const y = M.t + ih - (ih * i) / 4;
      el('line', { x1: M.l, x2: W - M.r, y1: y, y2: y }, grid);
      const tx = el('text', { x: M.l - 6, y: y + 4, 'text-anchor': 'end' }, axis);
      tx.textContent = num(Math.round((max * i) / 4));
    }
    const n = labels.length;
    const every = Math.max(1, Math.ceil(n / 7));
    labels.forEach((lb, i) => {
      if (i % every !== 0 && i !== n - 1) return;
      if (n > 1 && i === n - 1 && (n - 1) % every !== 0 && (n - 1 - ((n - 1) - ((n - 1) % every))) < every / 2) return;
      const x = n === 1 ? (M.l + W - M.r) / 2 : M.l + ((W - M.l - M.r) * i) / (n - 1);
      const tx = el('text', { x, y: H - 8, 'text-anchor': 'middle' }, axis);
      tx.textContent = lb;
    });
    c.appendChild(svg);
    return svg;
  };

  const tooltip = (c) => {
    const tip = document.createElement('div');
    tip.className = 'chart-tooltip';
    tip.hidden = true;
    c.appendChild(tip);
    return tip;
  };

  const attachHover = (c, svg, count, xAt, yTop, render) => {
    const tip = tooltip(c);
    const guide = el('line', { y1: M.t, y2: H - M.b, stroke: 'var(--primary)', 'stroke-opacity': '.35', 'stroke-width': 1, visibility: 'hidden' }, svg);
    const move = (e) => {
      const r = svg.getBoundingClientRect();
      const px = ((e.clientX - r.left) / r.width) * W;
      let best = 0, bd = Infinity;
      for (let i = 0; i < count; i++) { const d = Math.abs(xAt(i) - px); if (d < bd) { bd = d; best = i; } }
      guide.setAttribute('x1', xAt(best)); guide.setAttribute('x2', xAt(best)); guide.setAttribute('visibility', 'visible');
      tip.innerHTML = render(best);
      tip.hidden = false;
      tip.style.left = (xAt(best) / W) * r.width + 'px';
      tip.style.top = (yTop(best) / H) * r.height + 'px';
    };
    svg.addEventListener('pointermove', move);
    svg.addEventListener('pointerdown', move);
    svg.addEventListener('pointerleave', () => { tip.hidden = true; guide.setAttribute('visibility', 'hidden'); });
  };

  const charts = {
    /** series: [{name,color,data[]}], labels: ['2025-01-01',...] */
    line(c, { dates, series }) {
      const total = series.reduce((s, x) => s + x.data.reduce((a, b) => a + b, 0), 0);
      if (!total) return empty(c);
      const max = niceMax(Math.max(...series.flatMap((s) => s.data)));
      const labels = dates.map((d) => QLCV.fmt.shortDate(d + 'T00:00:00'));
      const svg = frame(c, labels, max);
      const n = dates.length, iw = W - M.l - M.r, ih = H - M.t - M.b;
      const xAt = (i) => (n === 1 ? M.l + iw / 2 : M.l + (iw * i) / (n - 1));
      const yAt = (v) => M.t + ih - (ih * v) / max;
      series.forEach((s, si) => {
        const pts = s.data.map((v, i) => [xAt(i), yAt(v)]);
        const d = pts.map((p, i) => (i ? 'L' : 'M') + p[0].toFixed(1) + ' ' + p[1].toFixed(1)).join(' ');
        if (si === 0 && n > 1) el('path', { d: d + ' L' + xAt(n - 1) + ' ' + (M.t + ih) + ' L' + xAt(0) + ' ' + (M.t + ih) + ' Z', fill: s.color, 'fill-opacity': '.09' }, svg);
        el('path', { d, fill: 'none', stroke: s.color, 'stroke-width': 2.4, 'stroke-linejoin': 'round', 'stroke-linecap': 'round' }, svg);
        if (n <= 31) pts.forEach((p) => el('circle', { cx: p[0], cy: p[1], r: 2.6, fill: 'var(--surface)', stroke: s.color, 'stroke-width': 1.6 }, svg));
      });
      attachHover(c, svg, n, xAt, (i) => Math.min(...series.map((s) => yAt(s.data[i]))),
        (i) => '<b>' + QLCV.fmt.date(dates[i] + 'T00:00:00') + '</b>' + series.map((s) => '<span style="color:' + s.color + '">●</span> ' + s.name + ': ' + num(s.data[i])).join('<br>'));
      legend(c, series.map((s) => ({ label: s.name, color: s.color })));
    },

    bar(c, { dates, series }) {
      const total = series.reduce((s, x) => s + x.data.reduce((a, b) => a + b, 0), 0);
      if (!total) return empty(c);
      const max = niceMax(Math.max(...series.flatMap((s) => s.data)));
      const labels = dates.map((d) => QLCV.fmt.shortDate(d + 'T00:00:00'));
      const svg = frame(c, labels, max);
      const n = dates.length, iw = W - M.l - M.r, ih = H - M.t - M.b;
      const slot = iw / n, gap = Math.min(6, slot * 0.25), bw = Math.max(2, (slot - gap) / series.length);
      const xAt = (i) => M.l + slot * i + slot / 2;
      series.forEach((s, si) => s.data.forEach((v, i) => {
        if (!v) return;
        const h = (ih * v) / max;
        el('rect', { x: M.l + slot * i + gap / 2 + bw * si, y: M.t + ih - h, width: bw, height: h, rx: Math.min(3, bw / 2), fill: s.color }, svg);
      }));
      attachHover(c, svg, n, xAt, (i) => M.t + ih - (ih * Math.max(...series.map((s) => s.data[i]))) / max,
        (i) => '<b>' + QLCV.fmt.date(dates[i] + 'T00:00:00') + '</b>' + series.map((s) => '<span style="color:' + s.color + '">●</span> ' + s.name + ': ' + num(s.data[i])).join('<br>'));
      legend(c, series.map((s) => ({ label: s.name, color: s.color })));
    },

    /** items: [{label,value,color}] */
    donut(c, { items }) {
      const total = items.reduce((s, i) => s + i.value, 0);
      if (!total) return empty(c);
      clear(c);
      const wrap = document.createElement('div');
      wrap.className = 'donut-wrap';
      const svg = el('svg', { viewBox: '0 0 160 160', role: 'img' });
      const R = 58, C = 2 * Math.PI * R;
      el('circle', { cx: 80, cy: 80, r: R, fill: 'none', stroke: 'var(--surface-2)', 'stroke-width': 20 }, svg);
      let offset = 0;
      items.forEach((i) => {
        if (!i.value) return;
        const len = (i.value / total) * C;
        const seg = el('circle', { cx: 80, cy: 80, r: R, fill: 'none', stroke: i.color, 'stroke-width': 20, 'stroke-dasharray': len + ' ' + (C - len), 'stroke-dashoffset': -offset, transform: 'rotate(-90 80 80)' }, svg);
        const tt = el('title', {}, seg);
        tt.textContent = i.label + ': ' + num(i.value) + ' (' + Math.round((i.value / total) * 100) + '%)';
        offset += len;
      });
      el('text', { x: 80, y: 86, class: 'donut-center' }, svg).textContent = num(total);
      el('text', { x: 80, y: 102, class: 'donut-sub' }, svg).textContent = QLCV.t('dash.total');
      wrap.appendChild(svg);
      const lg = document.createElement('div');
      lg.className = 'chart-legend';
      lg.style.flexDirection = 'column';
      items.forEach((i) => {
        const s = document.createElement('span');
        s.innerHTML = '<i style="background:' + i.color + '"></i>' + String(i.label).replace(/</g, '&lt;') + ' <b>' + num(i.value) + '</b> <span class="faint">(' + Math.round((i.value / total) * 100) + '%)</span>';
        lg.appendChild(s);
      });
      wrap.appendChild(lg);
      c.appendChild(wrap);
    },

    /** Cột theo danh mục (độ ưu tiên) */
    cbar(c, { items }) {
      const total = items.reduce((s, i) => s + i.value, 0);
      if (!total) return empty(c);
      const max = niceMax(Math.max(...items.map((i) => i.value)));
      const labels = items.map((i) => i.label);
      clear(c);
      const svg = frame(c, labels, max);
      const n = items.length, iw = W - M.l - M.r, ih = H - M.t - M.b, slot = iw / n, bw = Math.min(70, slot * 0.55);
      svg.querySelectorAll('.chart-axis text').forEach((tx) => { if (tx.getAttribute('text-anchor') === 'middle') tx.remove(); });
      items.forEach((i, idx) => {
        const h = (ih * i.value) / max, x = M.l + slot * idx + (slot - bw) / 2;
        el('rect', { x, y: M.t + ih - h, width: bw, height: h, rx: 6, fill: i.color }, svg);
        const v = el('text', { x: x + bw / 2, y: M.t + ih - h - 6, 'text-anchor': 'middle', fill: 'var(--text)', 'font-size': 12, 'font-weight': 600 }, svg);
        v.textContent = num(i.value);
        const l = el('text', { x: x + bw / 2, y: H - 8, 'text-anchor': 'middle', fill: 'var(--text-muted)', 'font-size': 12 }, svg);
        l.textContent = i.label;
      });
    },

    /** Thanh ngang: items [{label,value,color}] */
    hbar(c, { items }) {
      const total = items.reduce((s, i) => s + i.value, 0);
      if (!total) return empty(c);
      clear(c);
      const max = Math.max(...items.map((i) => i.value));
      const box = document.createElement('div');
      box.style.cssText = 'display:flex;flex-direction:column;gap:14px;padding-top:6px';
      items.forEach((i) => {
        const row = document.createElement('div');
        row.innerHTML = '<div class="flex justify-between text-sm" style="margin-bottom:4px"><span>' + String(i.label).replace(/</g, '&lt;') + '</span><b>' + num(i.value) + '</b></div>' +
          '<div class="progress"><span style="width:' + Math.max(2, (i.value / max) * 100) + '%;background:' + i.color + '"></span></div>';
        box.appendChild(row);
      });
      c.appendChild(box);
    },
  };

  window.QLCVCharts = charts;
  let resizeT;
  window.addEventListener('resize', () => { clearTimeout(resizeT); resizeT = setTimeout(() => document.dispatchEvent(new CustomEvent('qlcv:charts-resize')), 200); });
})();
