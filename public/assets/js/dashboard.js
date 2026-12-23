/* ==========================================================================
   QLCV - dashboard.js : tải dữ liệu biểu đồ từ API /api/dashboard/charts và vẽ
   ========================================================================== */
(() => {
  'use strict';
  const QLCV = window.QLCV;
  const root = document.getElementById('dash');
  if (!QLCV || !root || !window.QLCVCharts) return;
  const t = QLCV.t;

  const areas = Array.from(root.querySelectorAll('.chart-area[data-chart]'));
  const skeleton = () => areas.forEach((a) => { a.innerHTML = '<div class="skeleton" style="height:230px"></div>'; });

  const draw = (data) => {
    areas.forEach((a) => {
      const type = a.dataset.chart;
      const colors = (a.dataset.colors || '').split(',').filter(Boolean);
      try {
        if (type === 'line' || type === 'bar') {
          const series = a.dataset.series.split(',').map((pair, i) => {
            const [key, label] = pair.split(':');
            return { name: t(label), color: colors[i] || '#4f46e5', data: data[key] || [] };
          });
          window.QLCVCharts[type](a, { dates: data.dates, series });
        } else if (type === 'donut' || type === 'cbar') {
          const src = data[a.dataset.source] || {};
          const items = Object.keys(src).map((k, i) => ({ label: t(a.dataset.prefix + k), value: src[k], color: colors[i] || '#4f46e5' }));
          window.QLCVCharts[type](a, { items });
        } else if (type === 'hbar') {
          const items = (data[a.dataset.source] || []).map((r) => ({ label: r.name, value: r.count, color: r.color }));
          window.QLCVCharts.hbar(a, { items });
        }
      } catch (err) {
        a.innerHTML = '<div class="chart-empty">' + QLCV.esc(t('dash.chart_error')) + '</div>';
      }
    });
  };

  let last = null;
  const load = async () => {
    skeleton();
    try {
      const res = await QLCV.api('/api/dashboard/charts?scope=' + encodeURIComponent(root.dataset.scope) + '&range=' + encodeURIComponent(root.dataset.range));
      last = res.data;
      draw(last);
    } catch (err) {
      areas.forEach((a) => {
        a.innerHTML = '<div class="chart-empty"><span>' + QLCV.esc(err.message) + '</span><button type="button" class="btn btn-sm" data-retry>' + QLCV.esc(t('common.retry')) + '</button></div>';
      });
    }
  };
  root.addEventListener('click', (e) => { if (e.target.closest('[data-retry]')) load(); });
  document.addEventListener('qlcv:charts-resize', () => { if (last) draw(last); });
  load();
})();
