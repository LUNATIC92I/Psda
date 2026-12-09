/* Espaces connectés : menu latéral et graphiques Chart.js */
(() => {
  'use strict';
  const side = document.getElementById('side');
  const scrim = document.querySelector('.side__scrim');
  document.querySelectorAll('[data-side-toggle]').forEach(b => b.addEventListener('click', () => {
    const open = !side.classList.contains('is-open');
    side.classList.toggle('is-open', open);
    scrim.classList.toggle('is-open', open);
    document.querySelector('.dash__burger')?.setAttribute('aria-expanded', String(open));
  }));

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
    Chart.defaults.font.family = '"Times New Roman", Times, serif';
    Chart.defaults.font.size = 13;
    Chart.defaults.color = p.text;
    Chart.defaults.borderColor = p.line;
    document.querySelectorAll('canvas[data-chart]').forEach(cv => {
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
      charts.push(new Chart(cv, cfg));
    });
  };
  build();
  document.addEventListener('psda:theme', () => setTimeout(build, 50));
})();
