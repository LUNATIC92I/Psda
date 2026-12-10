/* PSDA : interactions du site public et des espaces connectés. */
(() => {
  'use strict';
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const hasGsap = typeof window.gsap !== 'undefined' && !reduced;
  const csrf = $('meta[name="csrf-token"]')?.content || '';

  /* Responsive tables: on phones each row becomes a card, every value keeps its column label. */
  $$('table.table:not(.perm-matrix):not([data-no-stack])').forEach((table) => {
    const heads = $$('thead th', table).map((th) => th.textContent.trim());
    if (!heads.length) return;
    table.classList.add('table--stack');
    $$('tbody tr, tfoot tr', table).forEach((tr) => {
      let col = 0;
      Array.from(tr.children).forEach((cell) => {
        const span = parseInt(cell.getAttribute('colspan') || '1', 10);
        if (span === 1 && heads[col]) cell.setAttribute('data-label', heads[col]);
        else cell.classList.add('is-wide');
        if (cell.querySelector('.row-actions, form, .btn')) cell.classList.add('is-wide');
        col += span;
      });
    });
  });

  /* Toasts ------------------------------------------------------------ */
  const ICONS = { success: 'fa-solid fa-circle-check', error: 'fa-solid fa-circle-exclamation', info: 'fa-solid fa-circle-info', warning: 'fa-solid fa-triangle-exclamation' };
  const TITLES = { success: 'Opération réussie', error: 'Action impossible', info: 'Information', warning: 'Attention' };
  const toastZone = () => $('#toasts') || document.body.appendChild(Object.assign(document.createElement('div'), { id: 'toasts', className: 'toast-zone' }));
  const decorate = (t, type, ttl) => {
    if (t.dataset.decorated) return;
    t.dataset.decorated = '1';
    const text = Array.from(t.childNodes).filter(n => n.nodeType === 3 || !n.matches?.('button')).map(n => n.textContent).join('').trim();
    Array.from(t.childNodes).forEach(n => { if (n.nodeType === 3) n.remove(); });
    const body = document.createElement('div');
    body.className = 'toast__body';
    body.innerHTML = `<i class="toast__icon ${ICONS[type] || ICONS.info}" aria-hidden="true"></i><div><strong class="toast__title"></strong><p class="toast__msg"></p></div>`;
    $('.toast__title', body).textContent = TITLES[type] || TITLES.info;
    $('.toast__msg', body).textContent = text;
    t.prepend(body);
    if (ttl) { const bar = document.createElement('span'); bar.className = 'toast__bar'; bar.style.animationDuration = ttl + 'ms'; t.appendChild(bar); }
  };
  const PSDA = window.PSDA = {
    toast(message, type = 'info', ttl = 5000) {
      const t = document.createElement('div');
      t.className = `toast toast--${type}`;
      t.setAttribute('role', type === 'error' ? 'alert' : 'status');
      t.textContent = message;
      const b = document.createElement('button');
      b.type = 'button'; b.setAttribute('aria-label', 'Fermer'); b.innerHTML = '&times;';
      b.addEventListener('click', () => close(t));
      t.appendChild(b);
      decorate(t, type, ttl);
      toastZone().appendChild(t);
      requestAnimationFrame(() => requestAnimationFrame(() => t.classList.add('is-in')));
      if (ttl) armToast(t, ttl);
      return t;
    },
    /* Elegant confirmation; resolves to true or false. Falls back to the browser dialog. */
    confirm(message, { title = 'Confirmer l\'opération', ok = 'Confirmer', cancel = 'Annuler', danger = false } = {}) {
      const d = document.createElement('dialog');
      if (typeof d.showModal !== 'function') return Promise.resolve(window.confirm(message));
      d.className = 'modal confirm' + (danger ? ' confirm--danger' : '');
      d.setAttribute('aria-labelledby', 'confirm-title');
      d.innerHTML = `<div class="confirm__icon" aria-hidden="true"><i class="${danger ? 'fa-solid fa-triangle-exclamation' : 'fa-regular fa-circle-question'}"></i></div>
        <h2 class="confirm__title" id="confirm-title"></h2><p class="confirm__msg"></p>
        <div class="confirm__actions"><button type="button" class="btn btn--small" data-no></button><button type="button" class="btn btn--small btn--solid${danger ? ' btn--danger' : ''}" data-yes></button></div>`;
      $('.confirm__title', d).textContent = title;
      $('.confirm__msg', d).textContent = message;
      $('[data-no]', d).textContent = cancel;
      $('[data-yes]', d).textContent = ok;
      document.body.appendChild(d);
      return new Promise((resolve) => {
        let done = false;
        const finish = (v) => { if (done) return; done = true; d.classList.add('is-closing'); setTimeout(() => { d.close(); d.remove(); }, reduced ? 0 : 180); resolve(v); };
        $('[data-yes]', d).addEventListener('click', () => finish(true));
        $('[data-no]', d).addEventListener('click', () => finish(false));
        d.addEventListener('cancel', (e) => { e.preventDefault(); finish(false); });
        d.addEventListener('click', (e) => { if (e.target === d) finish(false); });
        d.showModal();
        $(danger ? '[data-no]' : '[data-yes]', d).focus();
      });
    },
    async post(url, data = {}) {
      const body = new FormData();
      Object.entries(data).forEach(([k, v]) => body.append(k, v));
      body.append('_csrf', csrf);
      const res = await fetch(url, { method: 'POST', body, headers: { 'X-Requested-With': 'fetch', 'Accept': 'application/json', 'X-CSRF-Token': csrf }, credentials: 'same-origin' });
      const json = await res.json().catch(() => ({}));
      if (!res.ok) throw new Error(json.error || 'La requête a échoué.');
      return json;
    }
  };
  const close = (t) => { if (t.dataset.closing) return; t.dataset.closing = '1'; t.classList.remove('is-in'); t.classList.add('is-out'); setTimeout(() => t.remove(), reduced ? 0 : 450); };
  /* Auto-dismiss pauses while the pointer or keyboard focus is on the toast. */
  function armToast(t, ttl) {
    let left = ttl, start = Date.now(), timer = setTimeout(() => close(t), left);
    const pause = () => { clearTimeout(timer); left -= Date.now() - start; t.classList.add('is-paused'); };
    const resume = () => { start = Date.now(); clearTimeout(timer); timer = setTimeout(() => close(t), Math.max(800, left)); t.classList.remove('is-paused'); };
    t.addEventListener('mouseenter', pause); t.addEventListener('mouseleave', resume);
    t.addEventListener('focusin', pause); t.addEventListener('focusout', resume);
  }
  $$('[data-toast]').forEach((t, i) => {
    const type = (t.className.match(/toast--(\w+)/) || [])[1] || 'info';
    decorate(t, type, 7000);
    setTimeout(() => t.classList.add('is-in'), 250 + i * 140);
    setTimeout(() => armToast(t, 7000), 250 + i * 140);
    t.querySelector('[data-toast-close]')?.addEventListener('click', () => close(t));
  });

  /* Theme ------------------------------------------------------------- */
  const setThemeIcon = () => {
    const dark = document.documentElement.getAttribute('data-theme') === 'dark';
    $$('[data-theme-toggle] i').forEach(i => { i.className = dark ? 'fa-regular fa-sun' : 'fa-regular fa-moon'; });
  };
  setThemeIcon();
  $$('[data-theme-toggle]').forEach(btn => btn.addEventListener('click', () => {
    const next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    const root = document.documentElement;
    if (!reduced) { root.classList.add('theme-anim'); clearTimeout(root._themeT); root._themeT = setTimeout(() => root.classList.remove('theme-anim'), 650); }
    root.setAttribute('data-theme', next);
    try { localStorage.setItem('psda-theme', next); } catch (e) {}
    setThemeIcon();
    document.dispatchEvent(new CustomEvent('psda:theme', { detail: next }));
  }));

  /* Sticky header & mobile menu --------------------------------------- */
  const header = $('#header');
  if (header) {
    const onScroll = () => header.classList.toggle('is-scrolled', window.scrollY > 24);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }
  const burger = $('[data-burger]');
  const mnav = $('#mobile-nav');
  if (burger && mnav) {
    const toggle = (open) => {
      burger.setAttribute('aria-expanded', String(open));
      burger.setAttribute('aria-label', open ? 'Fermer le menu' : 'Ouvrir le menu');
      mnav.classList.toggle('is-open', open);
      document.body.style.overflow = open ? 'hidden' : '';
      if (open && hasGsap) gsap.from($$('a, button', mnav), { y: 24, opacity: 0, duration: .6, stagger: .05, delay: .2, ease: 'power3.out' });
    };
    burger.addEventListener('click', () => toggle(burger.getAttribute('aria-expanded') !== 'true'));
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && mnav.classList.contains('is-open')) toggle(false); });
    $$('a', mnav).forEach(a => a.addEventListener('click', () => toggle(false)));
  }

  /* Intro & hero ------------------------------------------------------ */
  const loader = $('#loader');
  const heroIn = () => {
    if (!hasGsap) return;
    const tl = gsap.timeline({ defaults: { ease: 'power4.out' } });
    tl.from('.reveal-line > span', { yPercent: 110, duration: 1.2, stagger: .12 })
      .from('[data-hero]', { y: 22, opacity: 0, duration: .9, stagger: .1 }, '-=.8')
      .from('[data-hero-frame]', { clipPath: 'inset(0 0 0 100%)', duration: 1.4, ease: 'power3.inOut' }, 0.1)
      .from('[data-hero-frame] img', { scale: 1.15, duration: 2, ease: 'power2.out' }, 0.1)
      .from('.ledger__item', { y: 20, opacity: 0, duration: .8, stagger: .08 }, '-=1.2');
  };
  if (loader) {
    let seen = false;
    try { seen = sessionStorage.getItem('psda-intro') === '1'; sessionStorage.setItem('psda-intro', '1'); } catch (e) {}
    if (seen || !hasGsap) {
      loader.remove();
      heroIn();
    } else {
      const svg = $('svg', loader);
      const strokes = svg ? $$('circle, path, rect', svg) : [];
      strokes.forEach(el => {
        const len = el.getTotalLength ? el.getTotalLength() : 300;
        el.style.strokeDasharray = len; el.style.strokeDashoffset = len;
      });
      const tl = gsap.timeline({ onComplete: () => { loader.remove(); } });
      tl.to(strokes, { strokeDashoffset: 0, duration: 1.3, stagger: .03, ease: 'power2.inOut' })
        .from($$('text', svg), { opacity: 0, duration: .6 }, '-=.6')
        .from('.loader__words', { opacity: 0, y: 8, duration: .6 }, '-=.6')
        .to(loader, { clipPath: 'inset(0 0 100% 0)', duration: .9, ease: 'power4.inOut', delay: .3 })
        .add(heroIn, '-=.5');
    }
  } else if ($('.hero')) {
    heroIn();
  }

  /* Scroll animations ------------------------------------------------- */
  if (window.AOS) {
    AOS.init({ duration: 900, easing: 'ease-out-cubic', once: true, offset: 60, disable: reduced });
  }
  if (hasGsap && window.ScrollTrigger) {
    gsap.registerPlugin(ScrollTrigger);
    $$('.dept__plate img, .objectives__visual img').forEach(img => {
      gsap.fromTo(img, { yPercent: -4, scale: 1.08 }, { yPercent: 4, scale: 1.08, ease: 'none', scrollTrigger: { trigger: img.closest('section, article') || img, scrub: true } });
    });
    $$('.page-head .h1, .page-head .display').forEach(h => gsap.from(h, { y: 30, opacity: 0, duration: 1.1, ease: 'power3.out' }));
  }

  /* Counters ---------------------------------------------------------- */
  const counters = $$('[data-count]');
  if (counters.length && 'IntersectionObserver' in window) {
    const io = new IntersectionObserver(entries => entries.forEach(en => {
      if (!en.isIntersecting) return;
      io.unobserve(en.target);
      const el = en.target; const end = parseInt(el.dataset.count, 10) || 0;
      const fmt = (v) => v.toLocaleString('fr-FR') + (el.dataset.format === 'money' ? '\u00A0FCFA' : '');
      if (reduced || !end) { el.textContent = fmt(end); return; }
      const t0 = performance.now(); const d = end < 10 ? 900 : 1600;
      const step = now => {
        const p = Math.min(1, (now - t0) / d); const eased = 1 - Math.pow(1 - p, 4);
        el.textContent = fmt(Math.round(end * eased));
        if (p < 1) requestAnimationFrame(step);
      };
      requestAnimationFrame(step);
    }), { threshold: .4 });
    counters.forEach(c => io.observe(c));
  }

  /* FAQ accordion ----------------------------------------------------- */
  $$('.faq__q').forEach(q => q.addEventListener('click', () => {
    const open = q.getAttribute('aria-expanded') === 'true';
    $$('.faq__q').forEach(o => o.setAttribute('aria-expanded', 'false'));
    q.setAttribute('aria-expanded', String(!open));
  }));

  /* Modals ------------------------------------------------------------ */
  $$('[data-modal-open]').forEach(btn => btn.addEventListener('click', () => {
    const d = document.getElementById(btn.dataset.modalOpen);
    if (d && d.showModal) d.showModal();
  }));
  $$('dialog.modal').forEach(d => {
    $$('[data-modal-close]', d).forEach(b => b.addEventListener('click', () => d.close()));
    d.addEventListener('click', e => { if (e.target === d) d.close(); });
    // Reopen a form dialog after a failed server-side validation so the errors stay in view.
    if (d.hasAttribute('data-open') && d.showModal) d.showModal();
  });

  /* Filters that apply as soon as a value is chosen ------------------- */
  $$('select[data-autosubmit]').forEach(s => s.addEventListener('change', () => s.form && s.form.submit()));

  /* Question editor: show the fields that match the question type ---- */
  $$('form[data-question-form]').forEach(f => {
    const type = $('[data-question-type]', f);
    if (!type) return;
    const sync = () => {
      $$('[data-for-types]', f).forEach(box => {
        const on = box.dataset.forTypes.split(' ').includes(type.value);
        box.hidden = !on;
        $$('input, textarea', box).forEach(i => { i.disabled = !on; });
      });
      $$('[data-required-choice]', f).forEach(i => { i.required = ['single', 'multiple'].includes(type.value); });
    };
    type.addEventListener('change', sync);
    sync();
  });

  /* Confirmation for destructive actions ------------------------------ */
  /* The form is resubmitted with its original submitter once the user has confirmed. */
  $$('form[data-confirm]').forEach(f => f.addEventListener('submit', e => {
    if (f.dataset.confirmed === '1') { delete f.dataset.confirmed; return; }
    e.preventDefault(); e.stopImmediatePropagation();
    const submitter = e.submitter || null;
    const label = ((submitter && submitter.textContent) || '').trim() || (submitter && submitter.getAttribute('aria-label')) || '';
    const danger = /supprim|révoqu|résili|refus|suspend|annul|retir/i.test(label + ' ' + f.dataset.confirm);
    PSDA.confirm(f.dataset.confirm, { danger, ok: label && label.length < 40 ? label : 'Confirmer', title: danger ? 'Action sensible' : 'Confirmer l\'opération' }).then(ok => {
      if (!ok) return;
      f.dataset.confirmed = '1';
      if (typeof f.requestSubmit === 'function') f.requestSubmit(submitter && submitter.form === f ? submitter : undefined); else f.submit();
    });
  }));

  /* Saving indicator on every POST form; never blocks: the button is restored if the page stays. */
  document.addEventListener('submit', (e) => {
    const f = e.target;
    if (e.defaultPrevented || !(f instanceof HTMLFormElement) || f.method.toLowerCase() !== 'post' || f.target) return;
    const btn = (e.submitter && e.submitter.form === f) ? e.submitter : f.querySelector('[type="submit"]');
    if (!btn || btn.classList.contains('is-loading')) return;
    btn.classList.add('is-loading'); btn.setAttribute('aria-busy', 'true');
    if (!btn.querySelector('.spinner')) btn.insertAdjacentHTML('beforeend', ' <span class="spinner" aria-hidden="true"></span>');
    const restore = () => { btn.classList.remove('is-loading'); btn.removeAttribute('aria-busy'); btn.querySelector('.spinner')?.remove(); };
    setTimeout(restore, 12000);
    window.addEventListener('pageshow', restore, { once: true });
  });

  /* Form validation --------------------------------------------------- */
  const messages = {
    valueMissing: 'Ce champ est obligatoire.',
    typeMismatch: 'Format invalide.',
    patternMismatch: 'Format invalide.',
    tooShort: 'Valeur trop courte.',
    rangeOverflow: 'Valeur trop élevée.',
    rangeUnderflow: 'Valeur trop faible.',
  };
  const fieldOf = (input) => input.closest('.field') || input.closest('.consent-box') || input.parentElement;
  const validateInput = (input) => {
    if (!input.willValidate || input.type === 'hidden') return true;
    const f = fieldOf(input);
    let msg = '';
    if (!input.checkValidity()) {
      const v = input.validity;
      msg = input.dataset.message || Object.keys(messages).map(k => v[k] ? messages[k] : '').find(Boolean) || input.validationMessage;
    }
    if (!msg && input.dataset.match) {
      const other = document.getElementById(input.dataset.match);
      if (other && other.value !== input.value) msg = 'La confirmation ne correspond pas.';
    }
    if (!msg && input.dataset.strength && input.value) {
      if (!(input.value.length >= 10 && /[A-Z]/.test(input.value) && /[a-z]/.test(input.value) && /\d/.test(input.value))) {
        msg = 'Au moins 10 caractères, avec une majuscule, une minuscule et un chiffre.';
      }
    }
    if (!msg && input.type === 'file' && input.files[0]) {
      const max = parseInt(input.dataset.maxSize || '0', 10);
      if (max && input.files[0].size > max) msg = 'Fichier trop volumineux (5 Mo maximum).';
    }
    input.setCustomValidity(msg);
    let err = f.querySelector('.field-error[data-js]');
    if (msg) {
      if (!err) { err = document.createElement('p'); err.className = 'field-error'; err.dataset.js = '1'; f.appendChild(err); }
      err.textContent = msg;
      f.classList.add('is-invalid'); f.classList.remove('is-valid');
      input.setAttribute('aria-invalid', 'true');
    } else {
      err?.remove();
      f.classList.remove('is-invalid');
      if (input.value && input.type !== 'checkbox' && input.type !== 'radio') f.classList.add('is-valid');
      input.removeAttribute('aria-invalid');
    }
    return !msg;
  };
  const validateScope = (scope) => {
    const inputs = $$('input, select, textarea', scope);
    const results = inputs.map(validateInput);
    const firstBad = inputs[results.indexOf(false)];
    if (firstBad) { firstBad.focus({ preventScroll: true }); firstBad.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth', block: 'center' }); }
    return !firstBad;
  };
  $$('form[data-validate]').forEach(form => {
    $$('input, select, textarea', form).forEach(i => {
      i.addEventListener('blur', () => { if (i.value || i.dataset.touched) validateInput(i); i.dataset.touched = '1'; });
      i.addEventListener('input', () => { if (fieldOf(i).classList.contains('is-invalid')) validateInput(i); });
      i.addEventListener('change', () => validateInput(i));
    });
    form.addEventListener('submit', e => {
      if (!validateScope(form)) { e.preventDefault(); PSDA.toast('Certains champs doivent être corrigés.', 'error'); return; }
    });
  });

  /* Multi-step form --------------------------------------------------- */
  $$('[data-steps]').forEach(form => {
    const steps = $$('.form-step', form);
    const tabs = $$('.stepper button', form);
    let idx = Math.max(0, steps.findIndex(s => s.querySelector('.field-error')));
    const show = (i) => {
      idx = i;
      steps.forEach((s, k) => s.classList.toggle('is-active', k === i));
      tabs.forEach((t, k) => t.setAttribute('aria-current', k === i ? 'step' : 'false'));
      $('[data-prev]', form).hidden = i === 0;
      $('[data-next]', form).hidden = i === steps.length - 1;
      $('[data-submit]', form).hidden = i !== steps.length - 1;
      const top = form.getBoundingClientRect().top + window.scrollY - 120;
      if (window.scrollY > top) window.scrollTo({ top, behavior: reduced ? 'auto' : 'smooth' });
    };
    tabs.forEach((t, k) => t.addEventListener('click', () => { if (k < idx || validateScope(steps[idx])) show(k); }));
    $('[data-next]', form).addEventListener('click', () => { if (validateScope(steps[idx])) show(idx + 1); });
    $('[data-prev]', form).addEventListener('click', () => show(idx - 1));
    show(idx);
  });

  /* Notifications (mark read) ----------------------------------------- */
  $$('[data-mark-read]').forEach(btn => btn.addEventListener('click', async () => {
    try {
      await PSDA.post(btn.dataset.markRead);
      const item = btn.closest('[data-notification]');
      item?.classList.remove('is-unread');
      btn.remove();
      $$('[data-unread-count], [data-bell-count]').forEach((c) => { const n = Math.max(0, parseInt(c.textContent, 10) - 1); c.textContent = n; if (!n) c.hidden = true; });
      $$('[data-mark-read="' + CSS.escape(btn.dataset.markRead) + '"]').forEach((other) => { other.closest('[data-notification]')?.classList.remove('is-unread'); other.remove(); });
      PSDA.toast('Notification marquée comme lue.', 'success', 2500);
    } catch (e) { PSDA.toast(e.message, 'error'); }
  }));

  /* Lesson completion -------------------------------------------------- */
  $$('[data-complete-lesson]').forEach(btn => btn.addEventListener('click', async () => {
    btn.classList.add('is-loading');
    try {
      const r = await PSDA.post(btn.dataset.completeLesson);
      btn.outerHTML = '<span class="badge badge--ok">Chapitre terminé</span>';
      $$('[data-progress-bar]').forEach(b => { b.style.width = r.progress + '%'; });
      $$('[data-progress-value]').forEach(v => { v.textContent = r.progress + ' %'; });
      PSDA.toast('Chapitre enregistré comme terminé.', 'success');
    } catch (e) { btn.classList.remove('is-loading'); PSDA.toast(e.message, 'error'); }
  }));

  /* Assessment timer ----------------------------------------------------- */
  const timer = $('[data-timer]');
  if (timer) {
    const end = Date.now() + parseInt(timer.dataset.timer, 10) * 1000;
    const tick = () => {
      const s = Math.max(0, Math.round((end - Date.now()) / 1000));
      timer.textContent = `${String(Math.floor(s / 60)).padStart(2, '0')}:${String(s % 60).padStart(2, '0')}`;
      if (s === 60) PSDA.toast('Il reste une minute.', 'info');
      if (s === 0) { timer.closest('form')?.requestSubmit(); return; }
      setTimeout(tick, 1000);
    };
    tick();
  }

  /* Page transitions -------------------------------------------------- */
  const fade = $('.page-fade');
  if (fade && !reduced) {
    document.addEventListener('click', e => {
      const a = e.target.closest('a[href]');
      if (!a || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || a.target === '_blank' || a.hasAttribute('download')) return;
      const url = new URL(a.href, location.href);
      if (url.origin !== location.origin || url.hash && url.pathname === location.pathname || /\.(pdf|csv|xlsx)$/i.test(url.pathname) || a.dataset.noTransition !== undefined || url.pathname.includes('/export/')) return;
      e.preventDefault();
      fade.classList.add('is-on');
      setTimeout(() => { location.href = a.href; }, 260);
    });
    window.addEventListener('pageshow', () => fade.classList.remove('is-on'));
  }

  /* QR codes (certificates, cards) ------------------------------------ */
  if (window.QRCode) {
    $$('[data-qr]').forEach(el => new QRCode(el, { text: el.dataset.qr, width: parseInt(el.dataset.size || '96', 10), height: parseInt(el.dataset.size || '96', 10), colorDark: '#14263D', colorLight: '#ffffff', correctLevel: QRCode.CorrectLevel.M }));
  }
  $$('[data-print]').forEach(b => b.addEventListener('click', () => window.print()));
})();
