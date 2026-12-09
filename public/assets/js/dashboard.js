/* Espaces connectés : menu latéral et graphiques Chart.js */
(() => {
  'use strict';
  const side = document.getElementById('side');
  const scrim = document.querySelector('.side__scrim');
  const burger = document.querySelector('.dash__burger');
  const setSide = (open) => {
    side.classList.toggle('is-open', open);
    scrim.classList.toggle('is-open', open);
    burger?.setAttribute('aria-expanded', String(open));
    document.body.classList.toggle('is-locked', open);
    if (open) side.querySelector('.side__nav a')?.focus({ preventScroll: true });
    else if (document.activeElement && side.contains(document.activeElement)) burger?.focus({ preventScroll: true });
  };
  document.querySelectorAll('[data-side-toggle]').forEach(b => b.addEventListener('click', () => setSide(!side.classList.contains('is-open'))));
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && side.classList.contains('is-open')) setSide(false); });
  side.querySelectorAll('.side__nav a').forEach(a => a.addEventListener('click', () => { if (side.classList.contains('is-open')) setSide(false); }));
  window.matchMedia('(min-width: 901px)').addEventListener('change', (m) => { if (m.matches) setSide(false); });

  document.querySelectorAll('[data-progress-bar]').forEach(b => {
    const w = b.dataset.progressBar; b.style.width = '0%';
    requestAnimationFrame(() => setTimeout(() => { b.style.width = w + '%'; }, 120));
  });

  if (!window.Chart) return;
  const css = (v) => getComputedStyle(document.documentElement).getPropertyValue(v).trim();
  const charts = [];
  const palette = () => ({ ink: document.documentElement.dataset.theme === 'dark' ? '#C9B48C' : '#14263D', bronze: '#A98752', green: '#3F6B5A', stone: '#B7B2A8', text: css('--muted'), line: css('--line') });
  const build = () => {
    charts.forEach(c => c.destroy()); charts.length = 0;
    const p = palette();
    Chart.defaults.font.family = css('--ui-font') || '"Times New Roman", Times, serif';
    Object.assign(Chart.defaults.plugins.tooltip, { backgroundColor: document.documentElement.dataset.theme === 'dark' ? '#F4F0E7' : '#14263D', titleColor: document.documentElement.dataset.theme === 'dark' ? '#14263D' : '#F4F0E7', bodyColor: document.documentElement.dataset.theme === 'dark' ? '#252525' : '#EAE4D6', borderColor: '#A98752', borderWidth: 1, padding: 12, cornerRadius: 2, displayColors: true, boxPadding: 4, caretSize: 6, titleFont: { weight: '600' } });
    Chart.defaults.plugins.legend.labels.usePointStyle = true;
    Chart.defaults.font.size = 13;
    Chart.defaults.color = p.text;
    Chart.defaults.borderColor = p.line;
    const make = (cv) => {
      Chart.getChart(cv)?.destroy();
      const cfg = JSON.parse(cv.dataset.chart);
      const onDark = !!cv.closest('.panel--ink, .panel--green');
      const colors = onDark ? [p.bronze, '#F4F0E7', p.stone] : [p.ink, p.bronze, p.green, p.stone];
      cfg.data.datasets.forEach((ds, i) => {
        const c = colors[i % colors.length];
        if (cfg.type === 'doughnut') { ds.backgroundColor = [p.ink, p.bronze, p.green, p.stone, '#8E3B2E']; ds.borderColor = css('--surface'); ds.borderWidth = 2; }
        else if (cfg.type === 'line') { ds.borderColor = c; ds.backgroundColor = c + '22'; ds.fill = i === 0; ds.tension = .3; ds.pointRadius = 3; ds.pointBackgroundColor = c; ds.borderWidth = 1.6; }
        else { ds.backgroundColor = c; ds.borderColor = c; ds.borderWidth = 0; ds.maxBarThickness = 26; }
      });
      const money = cv.dataset.money === '1';
      const allZero = cfg.data.datasets.every((ds) => ds.data.every((v) => !Number(v)));
      const fmtMoney = (v) => (v >= 1e6 ? (v / 1e6).toLocaleString('fr-FR', { maximumFractionDigits: 1 }) + ' M' : v >= 1e3 ? (v / 1e3).toLocaleString('fr-FR') + ' k' : String(v));
      const tickColor = onDark ? 'rgba(244,240,231,.7)' : undefined;
      const gridColor = onDark ? 'rgba(244,240,231,.12)' : undefined;
      cfg.options = Object.assign({
        responsive: true, maintainAspectRatio: false,
        animation: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 900 },
        plugins: { legend: { display: cfg.type === 'doughnut' || cfg.data.datasets.length > 1, position: 'bottom', labels: { boxWidth: 10, boxHeight: 10 } },
          tooltip: { callbacks: money ? { label: (ctx) => `${ctx.dataset.label || ''} ${Number(ctx.parsed.y ?? ctx.parsed).toLocaleString('fr-FR')} FCFA` } : {} } },
        scales: cfg.type === 'doughnut' ? {} : {
          x: { grid: { display: false }, ticks: { color: tickColor } },
          y: { beginAtZero: true, suggestedMax: allZero ? (money ? 1080000 : 5) : undefined, grid: { color: gridColor }, ticks: { precision: 0, color: tickColor, callback: money ? fmtMoney : undefined } },
        },
      }, cfg.options || {});
      if (cfg.type === 'doughnut') cfg.options.cutout = '72%';
      if (cfg.type !== 'doughnut') cfg.options.interaction = { mode: 'index', intersect: false };
      charts.push(new Chart(cv, cfg));
      cv.closest('.chart-box')?.classList.add('is-drawn');
    };
    /* Charts are drawn when they scroll into view, so their entrance animation is actually seen. */
    const canvases = Array.from(document.querySelectorAll('canvas[data-chart]'));
    if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches || drawnOnce) { canvases.forEach(make); return; }
    const io = new IntersectionObserver((entries) => entries.forEach((en) => { if (en.isIntersecting) { io.unobserve(en.target); make(en.target); } }), { threshold: .25 });
    canvases.forEach((cv) => io.observe(cv));
    drawnOnce = true;
  };
  let drawnOnce = false;
  build();
  document.addEventListener('psda:theme', () => setTimeout(build, 50));
})();
