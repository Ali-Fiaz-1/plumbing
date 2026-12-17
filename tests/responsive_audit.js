// Responsive audit. Paste this whole file into the browser console (or run it with a browser tool) on any page of the running site,
// after setting the window to the width you want to test (320, 375, 414, 600, 768, 820, 1024, 1280, 1536, 1920).
// It reveals every animated block first, then reports (or "OK" when clean):
//   beyond      elements poking out of the viewport with nothing clipping them
//   clipped     text cut off by an ancestor with overflow hidden
//   selfOverflow  boxes whose own text runs outside them
//   wrapped     buttons, pills and chips whose label breaks onto two lines (FAQ questions are allowed to wrap)
//   small       tap targets under 44 px high
//   asym        full width blocks with different left and right space
//   svc / svcUneven  service cards: columns, equal widths, equal gaps, equal left and right space
//   hscroll     sideways scroll
//   broken      images that failed to load
(async () => {
  const sleep = ms => new Promise(r => setTimeout(r, ms));
  document.documentElement.classList.add('fallback'); const ld = document.getElementById('loader'); if (ld) ld.remove();
  document.querySelectorAll('[data-rise],[data-mask]').forEach(e => e.classList.add('in', 'done'));
  document.querySelectorAll('.w,.hero-in').forEach(e => { e.style.animation = 'none'; e.style.transform = 'none'; e.style.opacity = 1; });
  await sleep(400);
  const W = document.documentElement.clientWidth, out = { W, page: location.pathname, sw: document.documentElement.scrollWidth };
  const vis = e => { const r = e.getBoundingClientRect(); const cs = getComputedStyle(e); return r.width > 0 && r.height > 0 && cs.visibility !== 'hidden' && cs.display !== 'none' && parseFloat(cs.opacity) > 0.05; };
  const clipAnc = e => { let p = e.parentElement; while (p && p !== document.body && p !== document.documentElement) { const o = getComputedStyle(p); if (o.overflowX !== 'visible' || o.overflowY !== 'visible') return p; p = p.parentElement; } return null; };
  const skip = e => e.tagName === 'OPTION' || e.closest('#loader,#mobileMenu:not(.open),.marquee,#cursor,svg,.caustics,.bubble,.sr-only,#pickbar,.wave,.waves,#level,.ripple,.drop');
  const nm = e => e.tagName.toLowerCase() + (e.id ? '#' + e.id : '') + '.' + (e.className && e.className.baseVal === undefined ? e.className : '').toString().split(' ').filter(Boolean).slice(0, 3).join('.');
  out.beyond = [...document.querySelectorAll('body *')].filter(e => vis(e) && !skip(e)).filter(e => { const r = e.getBoundingClientRect(); return (r.right > W + 1 || r.left < -1) && !clipAnc(e) && getComputedStyle(e).position !== 'fixed'; }).slice(0, 8).map(e => nm(e) + ' L' + Math.round(e.getBoundingClientRect().left) + ' R' + Math.round(e.getBoundingClientRect().right));
  const textEls = [...document.querySelectorAll('body *')].filter(e => vis(e) && !skip(e) && [...e.childNodes].some(n => n.nodeType === 3 && n.textContent.trim().length > 1));
  out.clipped = [];
  for (const e of textEls) {
    const a = clipAnc(e); if (!a) continue;
    if (a.closest('.marquee') || a.classList.contains('word-wrap') || a.classList.contains('faq-a') || a.classList.contains('faq-wrap')) continue;
    const ar = a.getBoundingClientRect(), r = e.getBoundingClientRect(), o = getComputedStyle(a);
    if (o.overflowX === 'auto' || o.overflowX === 'scroll') continue;
    if (r.right > ar.right + 2 || r.left < ar.left - 2 || (r.bottom > ar.bottom + 2 && o.overflowY !== 'visible') || r.top < ar.top - 2) out.clipped.push(nm(e) + ' "' + e.textContent.trim().slice(0, 25) + '" in ' + nm(a));
  }
  out.clipped = out.clipped.slice(0, 8);
  out.selfOverflow = [...document.querySelectorAll('a,button,span,h1,h2,h3,p,li,label,div')].filter(e => vis(e) && !skip(e) && getComputedStyle(e).overflowX !== 'visible' && getComputedStyle(e).overflowX !== 'auto' && !e.closest('.word-wrap,.marquee') && e.clientWidth > 0).filter(e => {
    const tw = document.createTreeWalker(e, NodeFilter.SHOW_TEXT); let n, bad = false; const er = e.getBoundingClientRect();
    while (n = tw.nextNode()) { if (!n.textContent.trim() || n.parentElement.tagName === 'OPTION') continue; const rg = document.createRange(); rg.selectNodeContents(n); const r = rg.getBoundingClientRect(); if (r.right > er.right + 1 || r.left < er.left - 1 || r.bottom > er.bottom + 2 || r.top < er.top - 2) bad = true; }
    return bad;
  }).slice(0, 6).map(nm);
  const btnSel = '.btn,.hbtn,button,.jobchip,.cityp,.soc,.navlinks a,.mlink,input[type=submit],a[class*="rounded-full"],.pickbtn,[class*="btn"]';
  out.wrapped = [...new Set([...document.querySelectorAll(btnSel)])].filter(e => vis(e) && !skip(e) && e.id !== 'burger' && !e.classList.contains('faq-q')).filter(e => {
    const tops = new Set(); const tw = document.createTreeWalker(e, NodeFilter.SHOW_TEXT); let n;
    while (n = tw.nextNode()) { if (!n.textContent.trim()) continue; const rg = document.createRange(); rg.selectNodeContents(n); [...rg.getClientRects()].filter(r => r.width > 1).forEach(r => tops.add(Math.round(r.top / 8))); }
    const ts = [...tops]; return Math.max(...ts) - Math.min(...ts) >= 2;
  }).slice(0, 10).map(e => nm(e) + ' "' + e.textContent.trim().slice(0, 30) + '" h' + Math.round(e.getBoundingClientRect().height));
  out.small = [...document.querySelectorAll('a,button,input:not([type=hidden]),select,textarea,summary')].filter(e => vis(e) && !skip(e) && e.getBoundingClientRect().height < 43.5).slice(0, 8).map(e => nm(e) + ' h' + Math.round(e.getBoundingClientRect().height) + ' "' + (e.textContent || '').trim().slice(0, 15) + '"');
  const sv = [...document.querySelectorAll('.svc')].filter(vis);
  if (sv.length) {
    const rs = sv.map(e => e.getBoundingClientRect()); const lefts = [...new Set(rs.map(r => Math.round(r.left)))].sort((a, b) => a - b); const rights = [...new Set(rs.map(r => Math.round(r.right)))].sort((a, b) => a - b);
    const widths = [...new Set(rs.map(r => Math.round(r.width)))]; const rows = {}; rs.forEach(r => { const k = Math.round(r.top); (rows[k] = rows[k] || []).push(r); });
    const hs = Object.values(rows).map(a => [...new Set(a.map(r => Math.round(r.height)))].length); const gaps = [];
    Object.values(rows).forEach(a => { a.sort((x, y) => x.left - y.left); for (let i = 1; i < a.length; i++) gaps.push(Math.round(a[i].left - a[i - 1].right)); });
    out.svc = { n: sv.length, cols: lefts.length, leftGap: lefts[0], rightGap: Math.round(W - rights[rights.length - 1]), widths, rowHeightVariants: Math.max(...hs), gaps: [...new Set(gaps)] };
  }
  out.asym = [...document.querySelectorAll('main > section, main > div, footer')].filter(vis).map(e => { const r = e.getBoundingClientRect(); return { n: nm(e), l: Math.round(r.left), r: Math.round(W - r.right) }; }).filter(x => Math.abs(x.l - x.r) > 2).slice(0, 6);
  out.broken = [...document.images].filter(i => vis(i) && i.complete && i.naturalWidth === 0).length;
  const bad = {};
  for (const k of ['beyond', 'clipped', 'selfOverflow', 'wrapped', 'small', 'asym']) if (out[k] && out[k].length) bad[k] = out[k];
  if (out.sw > W + 1) bad.hscroll = out.sw; if (out.broken) bad.broken = out.broken;
  if (out.svc && (Math.abs(out.svc.leftGap - out.svc.rightGap) > 2 || out.svc.widths.length > 1 || out.svc.rowHeightVariants > 1)) bad.svcUneven = out.svc;
  return JSON.stringify({ W, p: out.page, issues: Object.keys(bad).length ? bad : 'OK', svcCols: out.svc && out.svc.cols });
})()
