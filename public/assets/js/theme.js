// Applied before first paint to avoid a flash of the wrong theme or sidebar width.
(function () {
  try {
    var t = localStorage.getItem('psda-theme');
    if (!t) t = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    document.documentElement.setAttribute('data-theme', t);
    if (localStorage.getItem('psda-side') === 'collapsed' && window.matchMedia('(min-width: 901px)').matches) {
      document.documentElement.classList.add('side-collapsed');
    }
  } catch (e) {}
})();
