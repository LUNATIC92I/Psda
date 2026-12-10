/*
 * PSDA lesson editor: a small rich text editor on top of a textarea.
 * Without JavaScript the textarea stays usable. The HTML produced is cleaned again on the server.
 */
(function () {
  'use strict';

  var TOOLS = [
    ['p', 'Paragraphe', 'fa-solid fa-paragraph'],
    ['h2', 'Titre de section', 'fa-solid fa-heading'],
    ['h3', 'Sous-titre', 'sub'],
    ['|'],
    ['bold', 'Gras', 'fa-solid fa-bold'],
    ['italic', 'Italique', 'fa-solid fa-italic'],
    ['underline', 'Souligné', 'fa-solid fa-underline'],
    ['|'],
    ['ul', 'Liste à puces', 'fa-solid fa-list-ul'],
    ['ol', 'Liste numérotée', 'fa-solid fa-list-ol'],
    ['quote', 'Citation', 'fa-solid fa-quote-left'],
    ['hr', 'Séparateur', 'fa-solid fa-minus'],
    ['|'],
    ['link', 'Insérer un lien', 'fa-solid fa-link'],
    ['unlink', 'Retirer le lien', 'fa-solid fa-link-slash'],
    ['table', 'Insérer un tableau', 'fa-solid fa-table'],
    ['image', 'Insérer une image', 'fa-regular fa-image'],
    ['|'],
    ['undo', 'Annuler', 'fa-solid fa-rotate-left'],
    ['redo', 'Rétablir', 'fa-solid fa-rotate-right'],
    ['source', 'Afficher le code HTML', 'fa-solid fa-code']
  ];

  function el(tag, cls, attrs) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (attrs) Object.keys(attrs).forEach(function (k) { n.setAttribute(k, attrs[k]); });
    return n;
  }

  function notify(msg, type) {
    if (window.PSDA && typeof window.PSDA.toast === 'function') window.PSDA.toast(msg, type || 'error');
    else window.alert(msg);
  }

  function init(box) {
    var ta = box.querySelector('textarea');
    if (!ta || box.dataset.ready) return;
    box.dataset.ready = '1';
    var disabled = ta.disabled || !!ta.closest('fieldset[disabled]');
    var bar = el('div', 'rte__bar', { role: 'toolbar', 'aria-label': 'Mise en forme' });
    var area = el('div', 'rte__area prose', { contenteditable: disabled ? 'false' : 'true', role: 'textbox', 'aria-multiline': 'true', 'aria-label': 'Contenu de la leçon' });
    area.innerHTML = ta.value;
    var file = el('input', 'sr-only', { type: 'file', accept: 'image/jpeg,image/png,image/webp', tabindex: '-1', 'aria-hidden': 'true' });
    var sourceMode = false;

    TOOLS.forEach(function (t) {
      if (t[0] === '|') { bar.appendChild(el('span', 'rte__sep', { 'aria-hidden': 'true' })); return; }
      var b = el('button', 'rte__btn', { type: 'button', 'data-cmd': t[0], title: t[1], 'aria-label': t[1] });
      if (t[2] === 'sub') { b.textContent = 'T'; b.classList.add('rte__btn--sub'); }
      else b.appendChild(el('i', t[2], { 'aria-hidden': 'true' }));
      if (disabled) b.disabled = true;
      bar.appendChild(b);
    });

    ta.hidden = true;
    box.insertBefore(bar, ta);
    box.insertBefore(area, ta);
    box.appendChild(file);

    function sync() { if (!sourceMode) ta.value = area.innerHTML; }
    area.addEventListener('input', sync);
    area.addEventListener('blur', sync);
    var form = ta.form;
    if (form) form.addEventListener('submit', function () { if (sourceMode) area.innerHTML = ta.value; sync(); });

    function exec(cmd, val) { area.focus(); document.execCommand(cmd, false, val); sync(); }

    function insertHtml(html) { area.focus(); document.execCommand('insertHTML', false, html); sync(); }

    function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }

    bar.addEventListener('mousedown', function (e) { if (e.target.closest('.rte__btn')) e.preventDefault(); });
    bar.addEventListener('click', function (e) {
      var b = e.target.closest('.rte__btn');
      if (!b || b.disabled) return;
      var cmd = b.getAttribute('data-cmd');
      if (sourceMode && cmd !== 'source') return;
      switch (cmd) {
        case 'p': exec('formatBlock', '<p>'); break;
        case 'h2': exec('formatBlock', '<h2>'); break;
        case 'h3': exec('formatBlock', '<h3>'); break;
        case 'quote': exec('formatBlock', '<blockquote>'); break;
        case 'bold': case 'italic': case 'underline': case 'undo': case 'redo': case 'unlink': exec(cmd); break;
        case 'ul': exec('insertUnorderedList'); break;
        case 'ol': exec('insertOrderedList'); break;
        case 'hr': exec('insertHorizontalRule'); break;
        case 'link': {
          var url = window.prompt('Adresse du lien (https://…)', 'https://');
          if (!url) return;
          if (!/^(https?:\/\/|mailto:|\/)/i.test(url)) { notify('Adresse invalide : elle doit commencer par https://'); return; }
          var sel = window.getSelection();
          if (sel && String(sel).length) exec('createLink', url);
          else insertHtml('<a href="' + esc(url) + '">' + esc(url) + '</a>');
          break;
        }
        case 'table': {
          var rows = parseInt(window.prompt('Nombre de lignes (hors en-tête)', '3'), 10);
          var cols = parseInt(window.prompt('Nombre de colonnes', '3'), 10);
          if (!(rows > 0 && rows < 40 && cols > 0 && cols < 12)) return;
          var h = '<table><thead><tr>';
          for (var c = 0; c < cols; c++) h += '<th>Titre</th>';
          h += '</tr></thead><tbody>';
          for (var r = 0; r < rows; r++) { h += '<tr>'; for (var k = 0; k < cols; k++) h += '<td>&nbsp;</td>'; h += '</tr>'; }
          insertHtml(h + '</tbody></table><p><br></p>');
          break;
        }
        case 'image': file.click(); break;
        case 'source': {
          sourceMode = !sourceMode;
          if (sourceMode) { ta.value = area.innerHTML; ta.hidden = false; area.hidden = true; ta.focus(); }
          else { area.innerHTML = ta.value; ta.hidden = true; area.hidden = false; area.focus(); }
          b.setAttribute('aria-pressed', sourceMode ? 'true' : 'false');
          b.classList.toggle('is-on', sourceMode);
          break;
        }
      }
    });

    file.addEventListener('change', function () {
      var f = file.files && file.files[0];
      if (!f) return;
      if (f.size > 5 * 1024 * 1024) { notify('Image trop volumineuse (5 Mo maximum).'); file.value = ''; return; }
      var token = form ? form.querySelector('input[name="_csrf"]') : null;
      var fd = new FormData();
      fd.append('image', f);
      fd.append('owner_type', box.getAttribute('data-owner-type'));
      fd.append('owner_id', box.getAttribute('data-owner-id'));
      if (token) fd.append('_csrf', token.value);
      box.classList.add('is-busy');
      fetch(box.getAttribute('data-upload'), { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' } })
        .then(function (r) { return r.json().catch(function () { return { ok: false, error: 'Réponse inattendue du serveur.' }; }); })
        .then(function (res) {
          if (!res.ok) { notify(res.error || 'Image non téléversée.'); return; }
          var alt = window.prompt('Description de l’image (texte alternatif)', res.alt || '') || '';
          insertHtml('<figure><img src="' + esc(res.url) + '" alt="' + esc(alt) + '"><figcaption>' + esc(alt) + '</figcaption></figure><p><br></p>');
          notify('Image insérée. Enregistrez la leçon pour la conserver.', 'success');
        })
        .catch(function () { notify('Connexion impossible : image non téléversée.'); })
        .then(function () { box.classList.toggle('is-busy', false); file.value = ''; });
    });

    area.addEventListener('paste', function (e) {
      var data = e.clipboardData;
      if (!data) return;
      var html = data.getData('text/html');
      if (!html) return;
      e.preventDefault();
      var doc = new DOMParser().parseFromString(html, 'text/html');
      doc.querySelectorAll('script,style,meta,link,iframe,object,embed,img').forEach(function (n) { n.parentNode.removeChild(n); });
      doc.querySelectorAll('*').forEach(function (n) {
        for (var i = n.attributes.length - 1; i >= 0; i--) {
          var name = n.attributes[i].name;
          if (!(n.tagName === 'A' && name === 'href')) n.removeAttribute(name);
        }
      });
      insertHtml(doc.body.innerHTML);
    });
  }

  function boot() { document.querySelectorAll('[data-rte]').forEach(init); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
