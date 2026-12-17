(function(){
  var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  var fine = matchMedia('(hover:hover) and (pointer:fine)').matches;
  var loader = document.getElementById('loader');
  var ok = window.gsap && window.ScrollTrigger;
  var root = document.documentElement;
  var $ = function(s, c){ return (c||document).querySelector(s); };
  var $$ = function(s, c){ return Array.prototype.slice.call((c||document).querySelectorAll(s)); };

  // ---------- glass header ----------
  var hdr = document.getElementById('hdr');
  function hs(){ if(hdr) hdr.classList.toggle('scrolled', (window.scrollY||root.scrollTop)>30); }
  addEventListener('scroll', hs, {passive:true}); hs();

  // ---------- job list: chips and service cards share one selection ----------
  var picked = [], field = document.getElementById('tasksField'), out = document.getElementById('picked');
  var bar = document.getElementById('pickbar'), barN = document.getElementById('pickn'), barL = document.getElementById('pickl');
  var listSec = document.getElementById('list'), listVisible = false;
  function syncPick(){
    $$('.jobchip').forEach(function(c){ var on = picked.indexOf(c.dataset.t) > -1; c.classList.toggle('on', on); c.setAttribute('aria-pressed', on); });
    $$('.svc').forEach(function(s){ var on = picked.indexOf(s.dataset.job) > -1; s.classList.toggle('on', on); var b = $('.add', s); if(b){ b.setAttribute('aria-pressed', on); $('.lbltxt', b).textContent = on ? 'On your list' : 'Add to my list'; } });
    if(field) field.value = picked.join(' | ');
    if(out) out.textContent = picked.length ? picked.length + ' job' + (picked.length>1?'s':'') + ' on your list' : 'Tap the jobs you need done';
    if(barN){ barN.textContent = picked.length; barL.textContent = picked.length === 1 ? 'job' : 'jobs'; }
    if(bar) bar.classList.toggle('show', picked.length > 0 && !listVisible);
  }
  function toggleJob(name, el){
    var i = picked.indexOf(name); if(i > -1) picked.splice(i,1); else picked.push(name);
    syncPick();
    if(ok && !reduce && el) gsap.fromTo(el, {scale:.95}, {scale:1, duration:.7, ease:'elastic.out(1,.45)'});
  }
  $$('.jobchip').forEach(function(c){ c.addEventListener('click', function(){ toggleJob(c.dataset.t, c); }); });
  $$('[data-add]').forEach(function(b){ b.addEventListener('click', function(){ toggleJob(b.dataset.add, b); }); });
  if(listSec && 'IntersectionObserver' in window){
    new IntersectionObserver(function(es){ listVisible = es[0].isIntersecting; syncPick(); }, {threshold:.15}).observe(listSec);
  }

  // ---------- mobile menu ----------
  var burger = document.getElementById('burger'), menu = document.getElementById('mobileMenu'), lenis;
  if(burger && menu){
    var setMenu = function(open){
      burger.setAttribute('aria-expanded', open); burger.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
      menu.classList.toggle('open', open); if(hdr) hdr.classList.toggle('mo', open);
      document.body.style.overflow = open ? 'hidden' : '';
      if(lenis){ open ? lenis.stop() : lenis.start(); }
    };
    burger.addEventListener('click', function(){ setMenu(burger.getAttribute('aria-expanded') !== 'true'); });
    $$('a', menu).forEach(function(a){ a.addEventListener('click', function(){ setMenu(false); }); });
    addEventListener('keydown', function(e){ if(e.key === 'Escape') setMenu(false); });
    addEventListener('resize', function(){ if(innerWidth >= 1024) setMenu(false); });
  }

  // ---------- FAQ accordion ----------
  $$('.faq').forEach(function(f){
    var q = $('.faq-q', f), a = $('.faq-a', f);
    q.addEventListener('click', function(){
      var open = q.getAttribute('aria-expanded') === 'true';
      q.setAttribute('aria-expanded', !open); f.classList.toggle('open', !open);
      if(ok && !reduce){ gsap.to(a, {height: open ? 0 : 'auto', duration:.6, ease:'power3.inOut', onComplete:function(){ if(window.ScrollTrigger) ScrollTrigger.refresh(); }}); }
      else a.style.height = open ? '0' : 'auto';
    });
  });

  // ---------- water ripples on click (decorative) ----------
  if(!reduce){
    addEventListener('pointerdown', function(e){
      if(e.target.closest && e.target.closest('input,textarea,select')) return;
      var r = document.createElement('i'); r.className = 'ripple'; r.style.left = e.clientX + 'px'; r.style.top = e.clientY + 'px';
      document.body.appendChild(r); setTimeout(function(){ r.remove(); }, 1200);
    }, {passive:true});
  }

  if(!ok || reduce){
    root.classList.add('fallback'); if(loader) loader.remove();
    $$('.sw').forEach(function(x){ x.style.opacity = 1; });
    $$('[data-count]').forEach(function(x){ x.textContent = x.dataset.count; });
    $$('.faq-a').forEach(function(a){ a.style.transition = 'none'; });
    window.__ready = true; return;
  }
  window.__ready = true;
  gsap.registerPlugin(ScrollTrigger);

  // ---------- smooth scroll ----------
  if(window.Lenis){
    lenis = new Lenis({ lerp:.09 });
    lenis.on('scroll', ScrollTrigger.update);
    gsap.ticker.add(function(t){ lenis.raf(t*1000); });
    gsap.ticker.lagSmoothing(0);
    $$('a[href*="#"]').forEach(function(a){
      a.addEventListener('click', function(ev){
        var u = new URL(a.href, location.href);
        if(u.pathname !== location.pathname || !u.hash) return;
        var t = document.querySelector(u.hash);
        if(t){ ev.preventDefault(); lenis.scrollTo(t, {offset:-70, duration:1.5}); }
      });
    });
  }

  // ---------- bubbles in the hero ----------
  var bub = document.getElementById('bubbles');
  if(bub){
    var hh = bub.parentNode.offsetHeight || 700;
    for(var i=0;i<(innerWidth<768?7:14);i++){
      var b = document.createElement('i'); b.className = 'bubble'; var s = 8 + Math.random()*40;
      b.style.width = b.style.height = s + 'px'; b.style.left = (Math.random()*100) + '%'; bub.appendChild(b);
      gsap.to(b, {y: -(hh + 120), duration: 9 + Math.random()*13, delay: Math.random()*9, repeat:-1, ease:'none'});
      gsap.to(b, {x: (Math.random()>.5?1:-1)*(14+Math.random()*30), duration: 2.4+Math.random()*3, repeat:-1, yoyo:true, ease:'sine.inOut'});
    }
  }

  // ---------- intro ----------
  var introRan = false;
  function intro(){
    if(introRan) return; introRan = true;
    // Headline and banner text use CSS animations (they keep running when the tab is throttled and never get stuck hidden).
    $$('[data-words] .w').forEach(function(w, i){ w.style.animationDelay = (i * .05) + 's'; });
    $$('.hero-in').forEach(function(h, i){ h.style.animationDelay = (.3 + i * .12) + 's'; });
    root.classList.add('intro-go');
    var hb = document.getElementById('heroBg');
    if(hb) gsap.fromTo(hb, {scale:1.22}, {scale:1.04, duration:2.6, ease:'power3.out'});
  }
  function afterLoad(){
    if(location.hash && lenis){ var t = document.querySelector(location.hash); if(t) setTimeout(function(){ lenis.scrollTo(t, {offset:-70, immediate:true}); }, 60); }
    ScrollTrigger.refresh();
  }
  if(loader){
    document.body.style.overflow = 'hidden'; if(lenis) lenis.stop();
    var n = {v:0}, num = document.getElementById('loadNum'), fill = document.getElementById('ldFill');
    var done = function(){ document.body.style.overflow = ''; if(lenis) lenis.start(); loader.remove(); intro(); afterLoad(); };
    var tl = gsap.timeline();
    tl.from('#loadName', {yPercent:115, duration:.8, ease:'power4.out'}, 0)
      .to(n, {v:100, duration:1.5, ease:'power2.inOut', onUpdate:function(){ num.textContent = Math.round(n.v) + '%'; fill.setAttribute('y', 124 - 124*n.v/100); }}, .1)
      .to(loader, {clipPath:'inset(0 0 100% 0 round 0 0 4rem 4rem)', duration:1.1, ease:'power4.inOut', onStart:intro, onComplete:done}, '+=.15');
    setTimeout(function(){ if(document.getElementById('loader')) done(); }, 6500);
  } else { intro(); afterLoad(); }

  // ---------- scroll effects ----------
  gsap.to('#level i', {scaleY:1, ease:'none', scrollTrigger:{trigger:document.body, start:'top top', end:'bottom bottom', scrub:.3}});
  if(document.getElementById('heroBg')) gsap.to('#heroBg', {yPercent:9, ease:'none', scrollTrigger:{trigger:'#hero', start:'top top', end:'bottom top', scrub:true}});

  // Reveals use IntersectionObserver plus CSS transitions, so they never depend on a busy animation loop.
  var revealed = function(el){ setTimeout(function(){ el.classList.add('done'); }, 1500); };
  var io = ('IntersectionObserver' in window) ? new IntersectionObserver(function(es){
    es.forEach(function(en){ if(en.isIntersecting){ en.target.classList.add('in'); revealed(en.target); io.unobserve(en.target); } });
  }, {rootMargin:'0px 0px -6% 0px', threshold:0.01}) : null;
  $$('[data-rise],[data-mask]').forEach(function(el){ if(io) io.observe(el); else { el.classList.add('in', 'done'); } });
  // Backup for the observer: anything on screen or already scrolled past gets revealed (also runs on a short timer).
  function sweep(){ var left = $$('[data-rise]:not(.in),[data-mask]:not(.in)'); left.forEach(function(el){ var r = el.getBoundingClientRect(); if(r.top < innerHeight * .94){ el.classList.add('in'); revealed(el); } }); return left.length; }
  addEventListener('scroll', sweep, {passive:true}); addEventListener('resize', sweep);
  var sw = setInterval(function(){ if(!sweep()) clearInterval(sw); }, 500);

  $$('[data-parallax]').forEach(function(el){
    gsap.fromTo(el, {y:0}, {y:-(parseFloat(el.dataset.parallax)||40), ease:'none', scrollTrigger:{trigger:el.closest('section')||el.parentNode, start:'top bottom', end:'bottom top', scrub:true}});
  });
  $$('[data-zoom]').forEach(function(el){
    gsap.fromTo(el, {scale:1.25}, {scale:1, ease:'none', scrollTrigger:{trigger:el.parentNode, start:'top bottom', end:'bottom top', scrub:true}});
  });
  $$('.scrub').forEach(function(p){
    gsap.to($$('.sw', p), {opacity:1, stagger:.05, ease:'none', scrollTrigger:{trigger:p, start:'top 82%', end:'bottom 55%', scrub:true}});
  });
  $$('[data-count]').forEach(function(el){
    var to = parseFloat(el.dataset.count); if(isNaN(to)) return;
    el.textContent = '0';
    var co = new IntersectionObserver(function(es){ es.forEach(function(en){ if(!en.isIntersecting) return; co.disconnect();
      var t0 = Date.now(), iv = setInterval(function(){ var p = Math.min(1, (Date.now()-t0)/1600); el.textContent = Math.round(to*(1-Math.pow(1-p,3))); if(p>=1){ clearInterval(iv); el.textContent = el.dataset.count; } }, 40);
    }); }, {threshold:0.3}); co.observe(el);
  });
  if($('.band-text')) gsap.fromTo('.band-text', {scale:.7, opacity:.25}, {scale:1, opacity:1, ease:'none', scrollTrigger:{trigger:'#band', start:'top 80%', end:'center center', scrub:.5}});

  // water filling the "why" pipe and the process pipe
  if($('#whyFill')){
    gsap.to('#whyFill', {scaleY:1, ease:'none', scrollTrigger:{trigger:'.pipeline', start:'top 65%', end:'bottom 60%', scrub:.4}});
    $$('.why').forEach(function(w){ ScrollTrigger.create({trigger:w, start:'top 62%', onEnter:function(){ w.classList.add('on'); }, onLeaveBack:function(){ w.classList.remove('on'); }}); });
  }
  if($('#proFill')){
    var mm = gsap.matchMedia();
    mm.add('(min-width:1024px)', function(){ gsap.fromTo('#proFill', {scaleX:0, scaleY:1}, {scaleX:1, ease:'none', scrollTrigger:{trigger:'#process .relative', start:'top 75%', end:'top 25%', scrub:.4}}); });
    mm.add('(max-width:1023px)', function(){ gsap.fromTo('#proFill', {scaleY:0, scaleX:1}, {scaleY:1, ease:'none', scrollTrigger:{trigger:'#process .relative', start:'top 70%', end:'bottom 70%', scrub:.4}}); });
  }

  // ---------- pointer effects ----------
  if(fine){
    var cur = document.getElementById('cursor');
    if(cur){
      var cx = gsap.quickTo(cur, 'x', {duration:.45, ease:'power3'}), cy = gsap.quickTo(cur, 'y', {duration:.45, ease:'power3'});
      addEventListener('mousemove', function(ev){ cx(ev.clientX); cy(ev.clientY); });
      $$('a,button,.jobchip,.svc,.tile').forEach(function(a){
        a.addEventListener('mouseenter', function(){ cur.classList.add('big'); });
        a.addEventListener('mouseleave', function(){ cur.classList.remove('big'); });
      });
    }
    $$('[data-magnet]').forEach(function(m){
      m.addEventListener('mousemove', function(ev){ var r = m.getBoundingClientRect(); gsap.to(m, {x:(ev.clientX-r.left-r.width/2)*.28, y:(ev.clientY-r.top-r.height/2)*.35, duration:.3}); });
      m.addEventListener('mouseleave', function(){ gsap.to(m, {x:0, y:0, duration:.8, ease:'elastic.out(1,.4)'}); });
    });
    // glass cards lean toward the pointer
    $$('.svc,.pcard').forEach(function(t){
      t.addEventListener('mousemove', function(ev){ var r = t.getBoundingClientRect(); gsap.to(t, {rotateY:((ev.clientX-r.left)/r.width-.5)*6, rotateX:-((ev.clientY-r.top)/r.height-.5)*6, transformPerspective:900, duration:.5}); });
      t.addEventListener('mouseleave', function(){ gsap.to(t, {rotateX:0, rotateY:0, duration:.8, ease:'power3.out'}); });
    });
  }
  addEventListener('load', function(){ ScrollTrigger.refresh(); });
  if(document.fonts && document.fonts.ready) document.fonts.ready.then(function(){ ScrollTrigger.refresh(); });
})();
