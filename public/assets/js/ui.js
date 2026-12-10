/* PSDA : couche d'interface des espaces connectés.
   Animations d'entrée, transitions, navigation latérale, panneau de notifications, champs flottants.
   Aucune action ne dépend d'une animation : chaque effet est facultatif et respecte prefers-reduced-motion. */
(() => {
  'use strict';
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));
  const root = document.documentElement;
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const store = {
    get: (k, area = localStorage) => { try { return area.getItem(k); } catch (e) { return null; } },
    set: (k, v, area = localStorage) => { try { area.setItem(k, v); } catch (e) { /* private mode */ } },
  };

  /* 1. Staggered entrance -------------------------------------------------- */
  const content = $('#contenu');
  if (content) {
    Array.from(content.children).forEach((el, i) => el.style.setProperty('--i', Math.min(i, 8)));
    $$('.kpis, [data-stagger], .cols, .timeline, .export-grid', content).forEach((group) => {
      Array.from(group.children).forEach((el, i) => el.style.setProperty('--j', Math.min(i, 10)));
    });
    $$('.table tbody', content).forEach((tb) => Array.from(tb.rows).slice(0, 14).forEach((tr, i) => tr.style.setProperty('--j', i)));
    root.classList.add('ui-enter');
    setTimeout(() => root.classList.remove('ui-enter'), 1600);
  }

  /* 2. Page transitions (leave) -------------------------------------------- */
  if (content && !reduced) {
    document.addEventListener('click', (e) => {
      const a = e.target.closest('a[href]');
      if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      if (a.target === '_blank' || a.hasAttribute('download') || a.dataset.noTransition !== undefined) return;
      const url = new URL(a.href, location.href);
      if (url.origin !== location.origin || (url.pathname === location.pathname && url.search === location.search)) return;
      if (/\/(export|documents)\//.test(url.pathname) || /\/(factures|certificats)\/[^/]+$|\/carte$|\/fichier$/.test(url.pathname) || /imprimer/.test(url.search)) return;
      e.preventDefault();
      root.classList.add('ui-leave');
      setTimeout(() => { location.href = a.href; }, 170);
    });
    window.addEventListener('pageshow', () => root.classList.remove('ui-leave'));
  }

  /* 3. Sidebar: sliding indicator and collapse ----------------------------- */
  const nav = $('[data-side-nav]');
  const indicator = nav && $('.side__indicator', nav);
  const placeIndicator = (animate) => {
    const active = nav && $('a.is-active', nav);
    if (!indicator) return;
    if (!active) { indicator.style.opacity = '0'; return; }
    indicator.classList.toggle('no-anim', !animate);
    indicator.style.transform = `translateY(${active.offsetTop}px)`;
    indicator.style.height = active.offsetHeight + 'px';
    indicator.style.opacity = '1';
    store.set('psda-nav-y', String(active.offsetTop), sessionStorage);
    store.set('psda-nav-h', String(active.offsetHeight), sessionStorage);
  };
  if (indicator) {
    const prevY = store.get('psda-nav-y', sessionStorage);
    const prevH = store.get('psda-nav-h', sessionStorage);
    if (prevY !== null && !reduced) {
      indicator.classList.add('no-anim');
      indicator.style.transform = `translateY(${prevY}px)`;
      indicator.style.height = (prevH || 40) + 'px';
      indicator.style.opacity = '1';
      requestAnimationFrame(() => requestAnimationFrame(() => placeIndicator(true)));
    } else {
      placeIndicator(false);
    }
    $('a.is-active', nav)?.scrollIntoView({ block: 'nearest' });
    window.addEventListener('resize', () => placeIndicator(false));
  }

  const collapseBtn = $('[data-side-collapse]');
  if (collapseBtn) {
    const sync = () => {
      const c = root.classList.contains('side-collapsed');
      collapseBtn.setAttribute('aria-label', c ? 'Agrandir le menu' : 'Réduire le menu');
      collapseBtn.title = c ? 'Agrandir le menu' : 'Réduire le menu';
      collapseBtn.setAttribute('aria-expanded', String(!c));
    };
    sync();
    collapseBtn.addEventListener('click', () => {
      root.classList.add('side-anim');
      root.classList.toggle('side-collapsed');
      store.set('psda-side', root.classList.contains('side-collapsed') ? 'collapsed' : 'expanded');
      sync();
      setTimeout(() => { root.classList.remove('side-anim'); placeIndicator(false); window.dispatchEvent(new Event('resize')); }, 420);
    });
  }

  /* 4. Notification panel -------------------------------------------------- */
  const panel = $('#npanel');
  const pscrim = $('.npanel__scrim');
  const bell = $('[data-npanel-open]');
  if (panel && bell) {
    let lastFocus = null;
    const open = () => {
      lastFocus = document.activeElement;
      panel.hidden = false; pscrim.hidden = false;
      requestAnimationFrame(() => requestAnimationFrame(() => { panel.classList.add('is-open'); pscrim.classList.add('is-open'); }));
      bell.setAttribute('aria-expanded', 'true');
      document.body.classList.add('is-locked');
      setTimeout(() => $('[data-npanel-close]', panel)?.focus(), reduced ? 0 : 120);
    };
    const close = () => {
      panel.classList.remove('is-open'); pscrim.classList.remove('is-open');
      bell.setAttribute('aria-expanded', 'false');
      document.body.classList.remove('is-locked');
      setTimeout(() => { panel.hidden = true; pscrim.hidden = true; }, reduced ? 0 : 380);
      (lastFocus || bell).focus?.({ preventScroll: true });
    };
    bell.addEventListener('click', () => (panel.classList.contains('is-open') ? close() : open()));
    $$('[data-npanel-close]').forEach((b) => b.addEventListener('click', close));
    document.addEventListener('keydown', (e) => {
      if (!panel.classList.contains('is-open')) return;
      if (e.key === 'Escape') { close(); return; }
      if (e.key === 'Tab') {
        const f = $$('a[href], button:not([disabled])', panel).filter((x) => x.offsetParent !== null);
        if (!f.length) return;
        if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
        else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
      }
    });
    $('[data-read-all]', panel)?.addEventListener('click', async (e) => {
      const btn = e.currentTarget;
      btn.classList.add('is-loading');
      try {
        await window.PSDA.post(btn.dataset.readAll);
        $$('.is-unread').forEach((n) => n.classList.remove('is-unread'));
        $$('[data-mark-read]').forEach((b) => b.remove());
        $$('[data-bell-count], [data-unread-count]').forEach((c) => { c.hidden = true; });
        btn.remove();
        window.PSDA.toast('Toutes les notifications sont marquées comme lues.', 'success', 3000);
      } catch (err) { btn.classList.remove('is-loading'); window.PSDA.toast(err.message, 'error'); }
    });
  }

  /* 5. Floating labels and comfortable text areas -------------------------- */
  const FLOAT = 'input:not([type=checkbox]):not([type=radio]):not([type=file]):not([type=hidden]):not([type=range]):not([type=color]), textarea, select';
  $$('.field').forEach((field) => {
    if (field.closest('.filters, [data-no-float]')) return;
    const label = $(':scope > label', field);
    const control = $(':scope > ' + FLOAT.split(', ').join(', :scope > '), field);
    if (!label || !control || label.compareDocumentPosition(control) & Node.DOCUMENT_POSITION_PRECEDING) return;
    field.classList.add('field--float');
    if (control.tagName === 'TEXTAREA') field.classList.add('field--area');
    const always = control.tagName === 'SELECT' || control.placeholder || /^(date|time|month|week|datetime-local)$/.test(control.type);
    const sync = () => field.classList.toggle('is-filled', !!always || control.value !== '');
    sync();
    control.addEventListener('input', sync);
    control.addEventListener('change', sync);
    setTimeout(sync, 400); // values restored by the browser (autofill, back navigation)
  });
  $$('textarea').forEach((ta) => {
    if (ta.dataset.noAutosize !== undefined) return;
    const min = ta.offsetHeight || 120;
    const fit = () => { ta.style.height = 'auto'; ta.style.height = Math.max(min, Math.min(ta.scrollHeight + 2, 640)) + 'px'; };
    ta.addEventListener('input', fit);
    if (ta.value) fit();
  });

  /* 6. Added and removed rows ---------------------------------------------- */
  // Before a create or update form is sent, the visible rows are remembered; after the redirect,
  // rows that did not exist before are briefly highlighted.
  const rowKey = (tr) => tr.textContent.replace(/\s+/g, ' ').trim().slice(0, 160);
  const snapKey = 'psda-rows:' + location.pathname;
  const tableRows = () => $$('#contenu .table tbody tr, #contenu .q-card, #contenu .list li');
  document.addEventListener('submit', (e) => {
    const f = e.target;
    if (e.defaultPrevented || !(f instanceof HTMLFormElement) || f.method.toLowerCase() !== 'post') return;
    if (f.dataset.confirm) {
      const label = ((e.submitter && (e.submitter.textContent || e.submitter.getAttribute('aria-label'))) || '') + ' ' + f.dataset.confirm;
      if (/supprim|retir/i.test(label)) f.closest('tr, li, .q-card, .nitem')?.classList.add('is-removing');
      return;
    }
    store.set(snapKey, JSON.stringify(tableRows().map(rowKey)), sessionStorage);
  });
  const snap = store.get(snapKey, sessionStorage);
  if (snap) {
    sessionStorage.removeItem(snapKey);
    let before = [];
    try { before = JSON.parse(snap); } catch (e) { before = []; }
    if (before.length) {
      const known = new Set(before);
      tableRows().filter((r) => !known.has(rowKey(r))).slice(0, 3).forEach((r) => r.classList.add('is-new'));
    }
  }

  /* 7. Tabs: animated underline follows the active tab --------------------- */
  $$('.tabs').forEach((tabs) => {
    const bar = document.createElement('span');
    bar.className = 'tabs__bar';
    tabs.appendChild(bar);
    const place = (a, anim) => {
      if (!a) { bar.style.opacity = '0'; return; }
      bar.classList.toggle('no-anim', !anim);
      bar.style.width = a.offsetWidth + 'px';
      bar.style.transform = `translate(${a.offsetLeft}px, ${a.offsetTop + a.offsetHeight - 2}px)`;
      bar.style.opacity = '1';
    };
    const active = $('a.is-active', tabs);
    place(active, false);
    tabs.classList.add('has-bar');
    $$('a', tabs).forEach((a) => {
      a.addEventListener('mouseenter', () => place(a, true));
      a.addEventListener('focus', () => place(a, true));
    });
    tabs.addEventListener('mouseleave', () => place(active, true));
    window.addEventListener('resize', () => place(active, false));
  });

  /* 8. Wide tables: on tablets and small screens a table that no longer fits
        its column becomes a grid of cards instead of scrolling sideways. --- */
  const cardTables = $$('table.table--stack');
  const fitTables = () => {
    const w = window.innerWidth;
    cardTables.forEach((t) => {
      t.classList.toggle('table--cards', false);
      if (w <= 680 || w > 1500) return;
      const box = t.closest('.table-wrap') || t.parentElement;
      if (!box) return;
      const cs = getComputedStyle(box);
      const room = box.clientWidth - parseFloat(cs.paddingLeft) - parseFloat(cs.paddingRight);
      if (t.getBoundingClientRect().width > room + 2) t.classList.toggle('table--cards', true);
    });
  };
  if (cardTables.length) {
    fitTables();
    let rt;
    window.addEventListener('resize', () => { clearTimeout(rt); rt = setTimeout(fitTables, 120); });
    document.addEventListener('transitionend', (e) => { if (e.target.classList && e.target.classList.contains('dash__main')) fitTables(); });
  }
})();
