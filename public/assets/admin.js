(function () {
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var form = $('#pf'); if (!form) return;
  var dirty = false, submitting = false;

  // ----- tabs
  function showTab(k) {
    $$('.tabs button').forEach(function (b) { b.classList.toggle('on', b.dataset.tab === k); b.setAttribute('aria-selected', b.dataset.tab === k); });
    $$('.pane').forEach(function (p) { p.classList.toggle('on', p.id === 'p-' + k); });
    $('#tabField').value = k;
  }
  $$('.tabs button').forEach(function (b) { b.addEventListener('click', function () { showTab(b.dataset.tab); history.replaceState(null, '', '#' + b.dataset.tab); }); });
  var h = (location.hash || '#content').slice(1); showTab(['content', 'url', 'seo', 'social', 'advanced'].indexOf(h) > -1 ? h : 'content');

  // ----- counters and SERP preview
  function counters() {
    $$('.cnt[data-for]').forEach(function (c) {
      var el = document.getElementById(c.dataset.for); if (!el) return; var n = el.value.length, m = +c.dataset.max || 0;
      c.textContent = n + (m ? ' / ' + m : ''); c.classList.toggle('over', m && n > m);
    });
    var t = ($('#seo_title').value || $('#h1').value || 'Page title') + (window.SITE.suffix ? ' ' + window.SITE.suffix : '');
    var d = $('#seo_desc').value || 'Add a meta description so Google shows a good snippet.';
    $('#sT').textContent = t.length > 62 ? t.slice(0, 60) + '...' : t;
    $('#sD').textContent = d.length > 162 ? d.slice(0, 160) + '...' : d;
    $('#sU').textContent = window.SITE.base.replace(/^https?:\/\//, '') + (window.SITE.path || '');
    var kw = ($('#focus_kw').value || '').trim().toLowerCase(), ul = $('#kwchk'); ul.innerHTML = '';
    if (kw) {
      var first = ($('.rte') ? $('.rte').textContent : '').toLowerCase();
      [['SEO title', ($('#seo_title').value || '').toLowerCase()], ['H1', $('#h1').value.toLowerCase()], ['first paragraph', first.slice(0, 400)], ['URL', ($('#slug') ? $('#slug').value : window.SITE.path).toLowerCase().replace(/-/g, ' ')]].forEach(function (x) {
        var li = document.createElement('li'), ok = x[1].indexOf(kw) > -1 || (x[0] === 'URL' && x[1].indexOf(kw.replace(/-/g, ' ')) > -1);
        li.textContent = (ok ? 'Found in ' : 'Missing from ') + x[0]; li.style.color = ok ? '#15803d' : '#b45309'; ul.appendChild(li);
      });
    }
  }
  form.addEventListener('input', function () { dirty = true; counters(); });
  counters();

  // ----- sections
  $$('.sec').forEach(function (s) {
    var sh = $('.sh', s);
    function tog() { s.classList.toggle('open'); $('.tg', s).textContent = s.classList.contains('open') ? '-' : '+'; }
    sh.addEventListener('click', function (e) { if (e.target.closest('label,.up,.dn')) return; tog(); });
    $('.up', s).addEventListener('click', function () { var p = s.previousElementSibling; if (p) { s.parentNode.insertBefore(s, p); dirty = true; } });
    $('.dn', s).addEventListener('click', function () { var n = s.nextElementSibling; if (n) { s.parentNode.insertBefore(n, s); dirty = true; } });
    var v = $('.vis', s); if (v) v.addEventListener('change', function () { s.classList.toggle('off', !v.checked); });
  });
  var firstSec = $('.sec'); if (firstSec) { firstSec.classList.add('open'); $('.tg', firstSec).textContent = '-'; }

  // ----- list rows
  function reindex(box) {
    $$('.row2', box).forEach(function (r, i) { var ins = $$('input', r); ins[0].name = box.dataset.name + '[' + i + '][0]'; ins[1].name = box.dataset.name + '[' + i + '][1]'; });
  }
  $$('.rows').forEach(function (box) {
    box.addEventListener('click', function (e) { if (e.target.classList.contains('rm')) { e.target.closest('.row2').remove(); reindex(box); dirty = true; } });
    $('.addrow', box.parentNode).addEventListener('click', function () {
      var d = document.createElement('div'); d.className = 'row2'; d.style.cssText = 'display:flex;gap:8px;margin:6px 0';
      d.innerHTML = '<input type="text" placeholder="' + box.dataset.a + '"><input type="text" placeholder="' + box.dataset.b + '"><button type="button" class="btn g s rm" aria-label="Remove">&times;</button>';
      box.appendChild(d); reindex(box); dirty = true;
    });
  });

  // ----- modals: media and page pickers
  var savedRange = null, activeRte = null, pickTarget = null, mediaCache = null, pageCache = null;
  function modal(id, on) { document.getElementById(id).classList.toggle('on', on); }
  function loadMedia(cb) { if (mediaCache) return cb(mediaCache); fetch('api_media.php').then(function (r) { return r.json(); }).then(function (j) { mediaCache = j; cb(j); }); }
  function openMedia() {
    modal('mediaModal', true);
    loadMedia(function (list) {
      var box = $('#mediaList'); box.innerHTML = '';
      list.forEach(function (m) {
        var d = document.createElement('div'); d.className = 'mi'; d.tabIndex = 0;
        d.innerHTML = '<img loading="lazy" alt=""><div></div>'; $('img', d).src = '/' + m.path; $('div', d).textContent = (m.alt || 'NO ALT TEXT') + ' (' + m.w + 'x' + m.h + ')';
        if (!m.alt && !m.decorative) $('div', d).style.color = '#b45309';
        function pick() { modal('mediaModal', false); if (pickTarget) { pickTarget.value = m.path; dirty = true; counters(); pickTarget = null; } else if (activeRte) insertImg(m); }
        d.addEventListener('click', pick); d.addEventListener('keydown', function (e) { if (e.key === 'Enter') pick(); }); box.appendChild(d);
      });
    });
  }
  $$('.pickimg').forEach(function (b) { b.addEventListener('click', function () { pickTarget = $('input', b.parentNode); activeRte = null; openMedia(); }); });
  $('#mediaClose').addEventListener('click', function () { modal('mediaModal', false); });
  function restore() { if (savedRange) { var s = getSelection(); s.removeAllRanges(); s.addRange(savedRange); } }
  function insertImg(m) {
    activeRte.focus(); restore();
    document.execCommand('insertHTML', false, '<img src="/' + m.path + '" alt="' + (m.alt || '').replace(/"/g, '&quot;') + '">');
  }
  function renderPages(q) {
    var box = $('#pageList'); box.innerHTML = '';
    pageCache.filter(function (p) { return !q || (p.title + ' ' + p.path).toLowerCase().indexOf(q.toLowerCase()) > -1; }).forEach(function (p) {
      var a = document.createElement('div'); a.style.cssText = 'padding:8px 6px;border-bottom:1px solid #eee;cursor:pointer'; a.tabIndex = 0; a.textContent = p.title + ' (' + p.path + ')' + (p.live ? '' : ' [not live]');
      function pick() { modal('pageModal', false); activeRte.focus(); restore(); document.execCommand('createLink', false, 'page:' + p.id); dirty = true; }
      a.addEventListener('click', pick); a.addEventListener('keydown', function (e) { if (e.key === 'Enter') pick(); }); box.appendChild(a);
    });
  }
  $('#pageClose').addEventListener('click', function () { modal('pageModal', false); });
  $('#pageQ').addEventListener('input', function () { renderPages(this.value); });
  $('#lkCancel').addEventListener('click', function () { modal('linkModal', false); });
  $('#lkOk').addEventListener('click', function () {
    var u = $('#lkUrl').value.trim(); if (!/^(https?:\/\/|mailto:|tel:|\/)/.test(u)) { alert('Please enter a full address starting with https://'); return; }
    modal('linkModal', false); activeRte.focus(); restore(); document.execCommand('createLink', false, u);
    var sel = getSelection(), n = sel.anchorNode; var a = n && (n.nodeType === 1 ? n : n.parentNode).closest('a');
    if (!a) { var as = $$('a[href="' + u + '"]', activeRte); a = as[as.length - 1]; }
    if (a) { var rel = []; if ($('#lkNew').checked) { a.target = '_blank'; rel.push('noopener'); } if ($('#lkNo').checked) rel.push('nofollow'); if ($('#lkSp').checked) rel.push('sponsored'); if (rel.length) a.rel = rel.join(' '); }
    dirty = true;
  });

  // ----- rich text
  $$('.rte').forEach(function (rte) {
    var bar = rte.previousElementSibling, ta = rte.nextElementSibling;
    function sync() { ta.value = rte.innerHTML; }
    rte.addEventListener('input', sync); rte.addEventListener('blur', function () { var s = getSelection(); if (s.rangeCount && rte.contains(s.anchorNode)) savedRange = s.getRangeAt(0).cloneRange(); sync(); });
    rte.addEventListener('keyup', function () { var s = getSelection(); if (s.rangeCount && rte.contains(s.anchorNode)) savedRange = s.getRangeAt(0).cloneRange(); });
    rte.addEventListener('paste', function (e) {
      e.preventDefault(); var t = (e.clipboardData || window.clipboardData).getData('text/plain').trim(); if (!t) return;
      var html = t.split(/\n\s*\n/).map(function (p) { return '<p>' + p.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/\n/g, '<br>') + '</p>'; }).join('');
      document.execCommand('insertHTML', false, html);
    });
    $('.fmt', bar).addEventListener('change', function () { rte.focus(); document.execCommand('formatBlock', false, this.value); sync(); dirty = true; });
    $$('button', bar).forEach(function (b) {
      b.addEventListener('mousedown', function (e) { e.preventDefault(); });
      b.addEventListener('click', function () {
        var c = b.dataset.c; activeRte = rte; rte.focus();
        var s = getSelection(); if (s.rangeCount) savedRange = s.getRangeAt(0).cloneRange();
        if (c === 'table') document.execCommand('insertHTML', false, '<table><tbody><tr><th>Heading</th><th>Heading</th></tr><tr><td>Text</td><td>Text</td></tr></tbody></table><p></p>');
        else if (c === 'clean') { document.execCommand('removeFormat'); document.execCommand('formatBlock', false, 'p'); }
        else if (c === 'media') { pickTarget = null; openMedia(); }
        else if (c === 'linkpage') { modal('pageModal', true); $('#pageQ').value = ''; if (pageCache) renderPages(''); else fetch('api_pages.php').then(function (r) { return r.json(); }).then(function (j) { pageCache = j; renderPages(''); }); }
        else if (c === 'linkext') { $('#lkUrl').value = ''; ['lkNew', 'lkNo', 'lkSp'].forEach(function (i) { document.getElementById(i).checked = false; }); modal('linkModal', true); setTimeout(function () { $('#lkUrl').focus(); }, 50); }
        else document.execCommand(c);
        sync(); dirty = true;
      });
    });
  });

  // ----- save, warn, autosave
  form.addEventListener('submit', function () { submitting = true; $$('.rte').forEach(function (r) { r.nextElementSibling.value = r.innerHTML; }); });
  window.addEventListener('beforeunload', function (e) { if (dirty && !submitting) { e.preventDefault(); e.returnValue = ''; } });
  if (+form.dataset.id) setInterval(function () {
    if (!dirty || submitting) return;
    $$('.rte').forEach(function (r) { r.nextElementSibling.value = r.innerHTML; });
    var fd = new FormData(form); fd.delete('action');
    fetch('page_edit.php?autosave=1', { method: 'POST', body: fd }).then(function (r) { return r.json(); }).then(function (j) { if (j.ok) $('#autoMsg').textContent = 'Autosaved ' + j.at; });
  }, 45000);
  var pv = $('#pvPhone'); if (pv) pv.addEventListener('click', function () { $('#phoneFrame').src = window.SITE.href + '?preview=1'; modal('phoneModal', true); });
})();
