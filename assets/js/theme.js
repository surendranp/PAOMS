/* Modern Steel theme: menu, motion, filters, lightbox, forms. Works on the front end and inside the Elementor editor preview. */
(function () {
  'use strict';
  var C = window.MS_CONFIG || {};
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches || !!C.editor;
  var fine = matchMedia('(pointer:fine)').matches;
  var hasGsap = typeof gsap !== 'undefined';
  var root = document.documentElement;
  var MS = window.MS = window.MS || { mx: 0, my: 0, ready: false, queue: [] };
  MS.whenReady = function (fn) { MS.ready ? fn() : MS.queue.push(fn); };
  MS.release = function () { if (MS.ready) return; MS.ready = true; MS.queue.splice(0).forEach(function (f) { try { f(); } catch (e) { console.error(e); } }); };

  if (reduce) root.classList.add('reduce');
  if (hasGsap && !reduce) { root.classList.add('ms-js'); gsap.registerPlugin(ScrollTrigger); }
  var animate = hasGsap && !reduce;

  /* ---------- pointer (3D parallax + cursor) ---------- */
  addEventListener('pointermove', function (e) { MS.mx = (e.clientX / innerWidth - .5) * 2; MS.my = (e.clientY / innerHeight - .5) * 2; }, { passive: true });

  /* ---------- smooth scroll ---------- */
  var lenis = null;
  if (animate && C.smooth && typeof Lenis !== 'undefined') {
    lenis = new Lenis({ lerp: 0.09, smoothWheel: true }); window.__lenis = lenis;
    lenis.on('scroll', ScrollTrigger.update); gsap.ticker.add(function (t) { lenis.raf(t * 1000); }); gsap.ticker.lagSmoothing(0);
  }
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[href^="#"]'); if (!a || a.getAttribute('href').length < 2) return;
    var t = null; try { t = $(a.getAttribute('href')); } catch (er) {} if (!t) return;
    e.preventDefault(); lenis ? lenis.scrollTo(t, { duration: 1.4 }) : t.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth' });
  });

  /* ---------- nav + progress bar ---------- */
  var nav = $('.nav');
  if (nav) { var onS = function () { nav.classList.toggle('solid', scrollY > 60); }; addEventListener('scroll', onS, { passive: true }); onS(); }
  var bar = $('#bar');
  if (bar && animate) gsap.to(bar, { scaleX: 1, ease: 'none', scrollTrigger: { start: 0, end: 'max', scrub: .2 } });

  /* ---------- full-screen menu ---------- */
  var btn = $('.menu-btn'), menu = $('#menu');
  if (btn && menu) {
    var links = function () { return $$('li a', menu); };
    var openM = function () {
      menu.classList.add('open'); document.body.classList.add('menu-open'); btn.setAttribute('aria-expanded', 'true'); btn.textContent = 'Close';
      if (lenis) lenis.stop();
      if (animate) { gsap.fromTo(links(), { yPercent: 110 }, { yPercent: 0, duration: .9, stagger: .02, ease: 'power4.out', clearProps: 'transform' }); gsap.fromTo('.menu h2, .menu .foot', { opacity: 0 }, { opacity: 1, duration: .8, delay: .2 }); }
      if (links()[0]) links()[0].focus({ preventScroll: true });
    };
    var closeM = function () { menu.classList.remove('open'); document.body.classList.remove('menu-open'); btn.setAttribute('aria-expanded', 'false'); btn.textContent = 'Menu'; if (lenis) lenis.start(); };
    btn.addEventListener('click', function () { menu.classList.contains('open') ? closeM() : openM(); });
    var mc = $('.menu-close', menu); if (mc) mc.addEventListener('click', function () { closeM(); btn.focus(); });
    menu.addEventListener('click', function (e) { if (e.target === menu || e.target.classList.contains('cols')) closeM(); });
    addEventListener('keydown', function (e) { if (e.key === 'Escape' && menu.classList.contains('open')) { closeM(); btn.focus(); } });
    menu.addEventListener('click', function (e) { var a = e.target.closest('a'); if (a && (a.getAttribute('href') || '').charAt(0) === '#') closeM(); });
  }

  /* ---------- lightbox ---------- */
  var lb = $('#lb');
  if (lb) {
    var lbi = $('img', lb);
    var closeL = function () { lb.classList.remove('open'); document.body.classList.remove('menu-open'); if (lenis) lenis.start(); };
    document.addEventListener('click', function (e) {
      var b = e.target.closest('[data-lb]');
      if (b) { lbi.src = b.dataset.lb; lbi.alt = b.dataset.alt || ''; lb.classList.add('open'); document.body.classList.add('menu-open'); if (lenis) lenis.stop(); }
      else if (e.target.closest('#lb')) closeL();
    });
    addEventListener('keydown', function (e) { if (e.key === 'Escape') closeL(); });
  }

  /* ---------- city filter (delegated) ---------- */
  document.addEventListener('click', function (e) {
    var ch = e.target.closest('button.chip[data-city]'); if (!ch) return;
    var scope = ch.closest('.wrap') || document, chips = $$('button.chip[data-city]', scope), cards = $$('.pc', scope), n = 0, v = ch.dataset.city;
    chips.forEach(function (c) { c.classList.toggle('on', c === ch); c.setAttribute('aria-pressed', c === ch); });
    cards.forEach(function (c) { var show = v === 'all' || c.dataset.city === v; c.classList.toggle('hide', !show); if (show) n++; });
    var cnt = $('.ms-count', scope); if (cnt) cnt.textContent = n;
    if (window.ScrollTrigger) ScrollTrigger.refresh();
  });

  /* ---------- contact forms ---------- */
  document.addEventListener('submit', function (e) {
    var f = e.target.closest && e.target.closest('.ms-form'); if (!f) return;
    e.preventDefault();
    var d = {}; new FormData(f).forEach(function (v, k) { d[k] = v; });
    var msg = $('.ms-form-msg', f);
    if (!d.name || (!d.phone && !d.email)) { if (msg) { msg.className = 'ms-form-msg'; msg.textContent = 'Please add your name and a phone number.'; } return; }
    if (f.dataset.mode === 'mail') {
      var fd = new FormData(f); fd.append('action', 'ms_contact'); fd.append('nonce', C.nonce);
      if (msg) { msg.className = 'ms-form-msg'; msg.textContent = 'Sending...'; }
      fetch(C.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
        if (msg) { msg.className = 'ms-form-msg' + (j.success ? ' ok' : ''); msg.textContent = j.success ? 'Thank you! We will call you back soon.' : ((j.data && j.data.msg) || 'Could not send. Please use WhatsApp.'); }
        if (j.success) f.reset();
      }).catch(function () { if (msg) msg.textContent = 'Network error. Please use WhatsApp.'; });
      return;
    }
    var t = "Hi Modern Steel Innovation, I'm " + (d.name || '(name)') + (d.city ? ' from ' + d.city : '') + '.' + (d.type ? ' I need: ' + d.type + '.' : '') + (d.msg ? ' ' + d.msg : '') + ' My number: ' + (d.phone || '(phone)');
    window.open('https://wa.me/' + C.whatsapp + '?text=' + encodeURIComponent(t), '_blank', 'noopener');
  });

  /* ---------- cursor ---------- */
  if (fine && animate && C.cursor) {
    document.body.classList.add('has-cur');
    var dot = $('.cur'), ring = $('#curR');
    if (dot && ring) {
      var dx = gsap.quickTo(dot, 'x', { duration: .08 }), dy = gsap.quickTo(dot, 'y', { duration: .08 });
      var rx = gsap.quickTo(ring, 'x', { duration: .45, ease: 'power3' }), ry = gsap.quickTo(ring, 'y', { duration: .45, ease: 'power3' });
      addEventListener('pointermove', function (e) { dx(e.clientX); dy(e.clientY); rx(e.clientX); ry(e.clientY); }, { passive: true });
      document.addEventListener('pointerover', function (e) { var t = e.target.closest('[data-cursor]'); if (t) { ring.classList.add('big'); ring.textContent = t.dataset.cursor; } else { ring.classList.remove('big'); ring.textContent = ''; } });
    }
  }

  /* ---------- page transitions (orange curtains) ---------- */
  if (animate && C.transitions) {
    var pa = document.createElement('div'), pb = document.createElement('div'); pa.className = 'pt a'; pb.className = 'pt b'; document.body.append(pa, pb);
    var covered = false; try { covered = sessionStorage.getItem('ms_pt') === '1'; } catch (er) {}
    if (covered) {
      pa.style.display = pb.style.display = 'block'; gsap.set([pa, pb], { scaleY: 1 });
      gsap.to([pa, pb], { scaleY: 0, duration: .8, ease: 'power3.inOut', delay: .08, onComplete: function () { pa.style.display = pb.style.display = 'none'; } });
      try { sessionStorage.removeItem('ms_pt'); } catch (er) {}
    }
    addEventListener('pageshow', function (e) { if (e.persisted) pa.style.display = pb.style.display = 'none'; });
    document.addEventListener('click', function (e) {
      var l = e.target.closest('a[href]');
      if (!l || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      if (l.target && l.target !== '_self') return;
      var h = l.getAttribute('href'); if (!h || h.charAt(0) === '#' || /^(mailto:|tel:|javascript:)/i.test(h) || l.hasAttribute('download')) return;
      var u; try { u = new URL(l.href, location.href); } catch (er) { return; }
      if (u.origin !== location.origin || /\/wp-admin|\/wp-login|\.(pdf|zip|jpg|png)$/i.test(u.pathname)) return;
      if (u.pathname === location.pathname && u.search === location.search) return;
      e.preventDefault(); pa.style.display = pb.style.display = 'block'; gsap.set([pa, pb], { scaleY: 0 });
      try { sessionStorage.setItem('ms_pt', '1'); } catch (er) {}
      gsap.to([pa, pb], { scaleY: 1, duration: .55, ease: 'power3.inOut', onComplete: function () { location.href = l.href; } });
    });
  }

  /* ---------- helpers ---------- */
  var scramble = function (el) {
    var fin = el.dataset.t || el.textContent; el.dataset.t = fin; var set = '!<>-_/[]{}=+*^?#01', f = 0;
    (function run() { el.textContent = fin.split('').map(function (c, i) { return c === ' ' ? ' ' : (i < f / 2 ? c : set[(Math.random() * set.length) | 0]); }).join(''); if (f++ < fin.length * 2 + 6) requestAnimationFrame(run); else el.textContent = fin; })();
  };
  var splitChars = function (el) {
    var t = el.textContent; el.textContent = '';
    t.split('').forEach(function (ch) { var s = document.createElement('span'); s.className = 'c'; s.textContent = ch === ' ' ? ' ' : ch; el.appendChild(s); });
    return $$('.c', el);
  };
  var once = function (el, key) { if (el.dataset[key]) return false; el.dataset[key] = '1'; return true; };

  /* ---------- 3D hero: scroll progress, captions, gauge, intro ---------- */
  var heroes = [];
  function initHero(el) {
    if (!once(el, 'msHero')) return;
    var h = { el: el, ride: el.dataset.ride === '1', p: 0, e: 0, split: .2 };
    el.__ms = h; heroes.push(h);
    var clk = $('[data-clock]', el);
    if (clk) { var tick = function () { clk.textContent = new Date().toLocaleTimeString('en-GB', { timeZone: 'Asia/Kolkata', hour: '2-digit', minute: '2-digit' }); }; tick(); setInterval(tick, 20000); }
    var c1 = $('.ch', el), c2 = $('.ch.out', el);
    if (animate && c1) {
      var a = splitChars(c1), b = c2 ? splitChars(c2) : [], ser = $('.mega .serif', el);
      gsap.set(a.concat(b), { yPercent: 115 }); if (ser) gsap.set(ser, { yPercent: 60, opacity: 0 });
      var rest = $$('.hero-row > *, .hud', el); gsap.set(rest, { opacity: 0 });
      MS.whenReady(function () {
        gsap.to(a.concat(b), { yPercent: 0, duration: 1.25, stagger: .035, ease: 'power4.out' });
        if (ser) gsap.to(ser, { yPercent: 0, opacity: 1, duration: 1.1, ease: 'power4.out', delay: .25 });
        gsap.to(rest, { opacity: 1, duration: 1, stagger: .1, ease: 'power2.out', delay: .4 });
      });
    }
  }
  var caps = [[.24, .44], [.48, .70], [.74, .94]];
  var clamp = function (x) { return Math.min(1, Math.max(0, x)); };
  function updateHeroes() {
    heroes.forEach(function (h) {
      var r = h.el.getBoundingClientRect(), vh = innerHeight;
      h.visible = r.bottom > -50 && r.top < vh + 50;
      if (!h.visible) return;
      var heroEl = $('.ms-hero', h.el), total = Math.max(1, r.height - vh);
      if (h.ride && !reduce) {
        h.p = clamp(-r.top / total); h.split = clamp((heroEl ? heroEl.offsetHeight : vh) / total) || .2; if (h.split < .05) h.split = .05;
        $$('.cap', h.el).forEach(function (c, i) {
          var w = caps[i] || [.24, .44], m = w[1] - w[0], fi = clamp((h.p - w[0]) / (m * .25)), fo = clamp((w[1] - h.p) / (m * .25)), v = Math.min(fi, fo);
          c.style.opacity = v; c.style.transform = 'translateY(' + ((1 - v) * 40) + 'px)';
        });
        var a = clamp((h.p - h.split) / (1 - h.split)), gi = $('.gauge .t i', h.el), gp = $('[data-gp]', h.el);
        if (gi) gi.style.width = (a * 100) + '%'; if (gp) gp.textContent = String(Math.round(a * 100)).padStart(2, '0') + '%';
      } else { h.p = clamp(-r.top / Math.max(1, r.height)); }
    });
  }
  addEventListener('scroll', updateHeroes, { passive: true }); addEventListener('resize', updateHeroes);
  MS.heroes = heroes; MS.update = updateHeroes;

  /* ---------- blueprint svg ---------- */
  function initBlueprint(el) {
    if (!once(el, 'msBp')) return;
    var svg = $('.bpsvg', el); if (!svg) return; var NS = 'http://www.w3.org/2000/svg';
    var mk = function (n, a) { var e = document.createElementNS(NS, n); for (var k in a) e.setAttribute(k, a[k]); svg.appendChild(e); return e; };
    var n = 11, gx = 56, ry = 34, x0 = 130, y0 = 500, pd = 'M' + x0 + ',' + y0;
    for (var i = 0; i < n; i++) pd += ' L' + (x0 + i * gx) + ',' + (y0 - (i + 1) * ry) + ' L' + (x0 + (i + 1) * gx) + ',' + (y0 - (i + 1) * ry);
    var xe = x0 + n * gx, ye = y0 - n * ry;
    mk('path', { d: pd, class: 'd', pathLength: 1 }); mk('line', { x1: x0, y1: y0 + 14, x2: xe, y2: ye + 14, class: 'd', pathLength: 1 }); mk('line', { x1: x0, y1: y0 + 14, x2: x0, y2: y0 - 10, class: 'd', pathLength: 1 });
    for (var j = 0; j <= n; j++) mk('line', { x1: x0 + j * gx + 4, y1: y0 - j * ry, x2: x0 + j * gx + 4, y2: y0 - j * ry - 150, class: 't', pathLength: 1 });
    mk('line', { x1: x0 + 4, y1: y0 - 150, x2: xe + 4, y2: ye - 150, class: 'd', pathLength: 1 }); mk('line', { x1: xe + 60, y1: y0, x2: xe + 60, y2: ye, class: 't', pathLength: 1 });
    mk('line', { x1: x0, y1: y0 + 60, x2: xe, y2: y0 + 60, class: 't', pathLength: 1 }); mk('line', { x1: x0, y1: y0 + 46, x2: x0, y2: y0 + 74, class: 't', pathLength: 1 });
    mk('line', { x1: xe, y1: y0 + 46, x2: xe, y2: y0 + 74, class: 't', pathLength: 1 }); mk('line', { x1: 40, y1: y0, x2: 960, y2: y0, class: 't', pathLength: 1 });
    [['STRINGER', x0 + 3 * gx, y0 - 3 * ry + 44], ['HANDRAIL', x0 + 6 * gx, y0 - 150 - 6 * ry - 14], ['BALUSTER', x0 + 2 * gx - 10, y0 - 2 * ry - 160], ['TREAD', x0 + 8 * gx, y0 - 8 * ry + 22], ['RISE', xe + 72, (y0 + ye) / 2], ['RUN', (x0 + xe) / 2 - 12, y0 + 84]]
      .forEach(function (t) { var e = mk('text', { x: t[1], y: t[2] }); e.textContent = t[0]; });
    if (animate) {
      gsap.set($$('.d, .t', svg), { strokeDasharray: 1, strokeDashoffset: 1 });
      var tl = gsap.timeline({ scrollTrigger: { trigger: el, start: 'top 60%', end: 'bottom 70%', scrub: .6 } });
      tl.to($$('.d, .t', svg), { strokeDashoffset: 0, stagger: .05, ease: 'none', duration: 1 }); tl.to($$('text', svg), { opacity: 1, stagger: .1, duration: .5 }, '-=.6');
    }
  }

  /* ---------- per-widget init (idempotent) ---------- */
  function init(scope) {
    scope = scope || document;
    var q = function (s) { return $$(s, scope).concat(scope.matches && scope.matches(s) ? [scope] : []); };
    q('.ms-3d').forEach(initHero);
    if (q('.ms-3d').length) document.dispatchEvent(new Event('ms:scan'));
    q('.ms-bp').forEach(initBlueprint);
    q('img[referrerpolicy]').forEach(function (img) { if (!once(img, 'msImg')) return; img.addEventListener('error', function () { (img.closest('figure,.tile,.pfig button') || img.parentNode).classList.add('noimg'); }); });
    q('.prow .th').forEach(function (i) { i.addEventListener('error', function () { i.style.visibility = 'hidden'; }); });

    if (!animate) {
      q('.nums b').forEach(function (b) { b.innerHTML = (+b.dataset.to).toLocaleString('en-IN') + '<em>' + (b.dataset.s || '') + '</em>'; });
      q('.ms-stmt p').forEach(function (p) { p.innerHTML = p.textContent.replace(/\*/g, ''); });
      updateHeroes(); return;
    }

    /* page hero intro + parallax */
    q('.ph-hero').forEach(function (h) {
      if (!once(h, 'msPh')) return;
      gsap.from($$('.ln > span', h), { yPercent: 115, duration: 1.2, stagger: .1, ease: 'power4.out', delay: .15 });
      gsap.from($$('.crumb, .lead, .ph-meta', h), { y: 30, opacity: 0, duration: 1, stagger: .1, ease: 'power3.out', delay: .4 });
      var bg = $('.bg', h); if (bg) gsap.to(bg, { yPercent: 14, ease: 'none', scrollTrigger: { trigger: h, start: 'top top', end: 'bottom top', scrub: true } });
    });
    /* generic reveals */
    q('[data-r]').forEach(function (el) { if (once(el, 'msR')) gsap.from(el, { y: 50, opacity: 0, duration: 1, ease: 'power3.out', scrollTrigger: { trigger: el, start: 'top 90%', once: true } }); });
    var pcs = q('.pc').filter(function (el) { return once(el, 'msPc'); });
    if (pcs.length) ScrollTrigger.batch(pcs, { start: 'top 94%', once: true, onEnter: function (b) { gsap.fromTo(b, { y: 70, opacity: 0 }, { y: 0, opacity: 1, stagger: .07, duration: .9, ease: 'power3.out' }); } });
    q('.tcard').forEach(function (el, i) { if (once(el, 'msTc')) gsap.from(el, { y: 60, opacity: 0, duration: .9, delay: i * .06, ease: 'power3.out', scrollTrigger: { trigger: el, start: 'top 94%', once: true } }); });
    q('.cta-band h2 .ln > span, .ms-contact .ct-h .ln > span').forEach(function (el) { if (once(el, 'msCta')) gsap.from(el, { yPercent: 110, duration: 1.1, ease: 'power4.out', scrollTrigger: { trigger: el, start: 'top 90%', once: true } }); });
    q('.tile').forEach(function (t, i) {
      if (!once(t, 'msTile')) return;
      gsap.from(t, { y: 70, opacity: 0, duration: 1, delay: (i % 3) * .08, ease: 'power3.out', scrollTrigger: { trigger: t, start: 'top 92%', once: true } });
      if (fine) t.addEventListener('pointermove', function (e) { var r = t.getBoundingClientRect(); t.style.setProperty('--mx', (e.clientX - r.left) + 'px'); t.style.setProperty('--my', (e.clientY - r.top) + 'px'); });
      var im = $('img', t); if (im) gsap.fromTo(im, { yPercent: -5 }, { yPercent: 5, ease: 'none', scrollTrigger: { trigger: t, start: 'top bottom', end: 'bottom top', scrub: true } });
    });
    q('.mag').forEach(function (el) {
      if (!fine || !once(el, 'msMag')) return;
      var qx = gsap.quickTo(el, 'x', { duration: .5, ease: 'power3' }), qy = gsap.quickTo(el, 'y', { duration: .5, ease: 'power3' });
      el.addEventListener('pointermove', function (e) { var r = el.getBoundingClientRect(); qx((e.clientX - r.left - r.width / 2) * .3); qy((e.clientY - r.top - r.height / 2) * .4); });
      el.addEventListener('pointerleave', function () { qx(0); qy(0); });
    });
    q('[data-scramble]').forEach(function (el) { if (once(el, 'msSc')) { el.dataset.t = el.textContent; ScrollTrigger.create({ trigger: el, start: 'top 92%', once: true, onEnter: function () { scramble(el); } }); } });
    q('.big').forEach(function (b) { if (once(b, 'msBig')) gsap.fromTo(b, { yPercent: 40 }, { yPercent: 8, ease: 'none', scrollTrigger: { trigger: b.closest('footer') || b, start: 'top bottom', end: 'bottom bottom', scrub: true } }); });

    /* counters */
    q('.nums b').forEach(function (b) {
      if (!once(b, 'msNum')) return; var to = +b.dataset.to, s = b.dataset.s || '', o = { v: 0 };
      gsap.to(o, { v: to, duration: 2.2, ease: 'power3.out', scrollTrigger: { trigger: b, start: 'top 90%', once: true }, onUpdate: function () { b.innerHTML = Math.round(o.v).toLocaleString('en-IN') + '<em>' + s + '</em>'; } });
    });
    /* statement */
    q('.ms-stmt p[data-stmt]').forEach(function (p) {
      if (!once(p, 'msSt')) return;
      p.innerHTML = p.textContent.trim().split(/\s+/).map(function (w) { var s = w.indexOf('*') > -1; return '<span class="w' + (s ? ' s' : '') + '">' + w.replace(/\*/g, '') + '</span>'; }).join(' ');
      gsap.to($$('.w', p), { opacity: 1, stagger: .1, ease: 'none', scrollTrigger: { trigger: p.closest('.ms-stmt'), start: 'top 75%', end: 'bottom 60%', scrub: true } });
    });
    /* steps */
    q('.pr').forEach(function (r) { if (once(r, 'msPr')) ScrollTrigger.create({ trigger: r, start: 'top 62%', end: 'bottom 62%', toggleClass: { targets: r, className: 'on' } }); });
    /* marquee */
    q('.mq-in').forEach(function (m) {
      if (!once(m, 'msMq')) return;
      var tw = gsap.to(m, { xPercent: -50, repeat: -1, duration: +m.dataset.speed || 36, ease: 'none' }), dir = 1, ts = 1, vel = 0;
      if (lenis) lenis.on('scroll', function (e) { vel = e.velocity; if (Math.abs(vel) > .2) dir = vel > 0 ? 1 : -1; });
      gsap.ticker.add(function () { var target = dir * (1 + Math.min(Math.abs(vel), 24) * .35); ts += (target - ts) * .08; tw.timeScale(ts); vel *= .94; });
    });
    /* stacked panels */
    q('.ms-fam').forEach(function (sec) {
      if (!once(sec, 'msFam')) return;
      var panels = $$('.panel', sec), sticky = sec.classList.contains('is-sticky');
      panels.forEach(function (p, i) {
        var fig = $('figure', p), img = $('img', p);
        gsap.from(fig, { clipPath: 'inset(0 0 100% 0)', duration: 1.3, ease: 'power4.out', scrollTrigger: { trigger: p, start: 'top 70%' }, clearProps: 'clipPath' });
        if (img) gsap.fromTo(img, { yPercent: -6 }, { yPercent: 6, ease: 'none', scrollTrigger: { trigger: p, start: 'top bottom', end: 'bottom top', scrub: true } });
        gsap.from($$('.tx > *', p), { y: 50, opacity: 0, stagger: .1, duration: 1, ease: 'power3.out', scrollTrigger: { trigger: p, start: 'top 65%' } });
        if (sticky && panels[i + 1] && matchMedia('(min-width:981px)').matches) gsap.to($('.in', p), { scale: .9, opacity: .25, ease: 'none', scrollTrigger: { trigger: panels[i + 1], start: 'top bottom', end: 'top top', scrub: true } });
      });
    });
    /* project rows: reveal + hover preview */
    q('.ms-proj').forEach(function (sec) {
      if (!once(sec, 'msProj')) return;
      var rows = $$('.prow', sec);
      gsap.fromTo(rows, { y: 60, clipPath: 'inset(0 0 100% 0)' }, { y: 0, clipPath: 'inset(0 0 0% 0)', stagger: .08, duration: 1, ease: 'power3.out', scrollTrigger: { trigger: sec.querySelector('.plist'), start: 'top 88%' }, clearProps: 'clipPath' });
      var pv = $('.pv', sec); if (!pv || !fine) return; var pvi = $('img', pv);
      gsap.set(pv, { xPercent: -50, yPercent: -50, scale: .6, rotate: -4, opacity: 0 });
      var px = 0, py = 0, tx = 0, ty = 0; addEventListener('pointermove', function (e) { tx = e.clientX; ty = e.clientY; }, { passive: true });
      gsap.ticker.add(function () { px += (tx - px) * .14; py += (ty - py) * .14; pv.style.left = px + 'px'; pv.style.top = py + 'px'; });
      rows.forEach(function (r) {
        r.addEventListener('pointerenter', function () { pvi.src = r.dataset.img; gsap.to(pv, { opacity: 1, scale: 1, rotate: 0, duration: .5, ease: 'power3.out', overwrite: true }); });
        r.addEventListener('pointerleave', function () { gsap.to(pv, { opacity: 0, scale: .6, rotate: -4, duration: .35, ease: 'power3.in', overwrite: true }); });
      });
    });
    q('.ms-w .ph h2').forEach(function (h) { if (once(h, 'msPhh')) gsap.from(h, { yPercent: 40, opacity: 0, duration: 1.1, ease: 'power4.out', scrollTrigger: { trigger: h, start: 'top 88%' } }); });
    q('.pfig button').forEach(function (b) { if (once(b, 'msPf')) gsap.fromTo(b, { clipPath: 'inset(0 0 100% 0)' }, { clipPath: 'inset(0 0 0% 0)', duration: 1.2, ease: 'power4.out', delay: .2, clearProps: 'clipPath' }); });
    updateHeroes();
    if (window.ScrollTrigger) ScrollTrigger.refresh();
  }
  MS.init = init;

  /* ---------- preloader (front page) ---------- */
  var pre = $('#pre');
  function runPre() {
    var pn = $('#pn'), pl = $('#pl'), o = { v: 0 };
    var upd = function () { pn.textContent = String(Math.round(o.v)).padStart(3, '0'); gsap.set(pl, { scaleX: o.v / 100 }); };
    var ct1 = document.createElement('div'), ct2 = document.createElement('div'); ct1.className = 'curtain'; ct2.className = 'curtain'; ct1.style.top = '0'; ct2.style.bottom = '0'; document.body.append(ct1, ct2);
    var quick = false; try { quick = !!sessionStorage.getItem('ms_v'); sessionStorage.setItem('ms_v', '1'); } catch (er) {}
    if (lenis) lenis.stop();
    gsap.to(o, { v: 88, duration: quick ? .6 : 1.6, ease: 'power2.out', onUpdate: upd });
    var t0 = performance.now(), done = false;
    var finish = function () {
      if (done) return; done = true;
      gsap.to(o, { v: 100, duration: .4, ease: 'power2.out', onUpdate: upd, onComplete: function () {
        ct1.style.display = ct2.style.display = 'block'; gsap.set([ct1, ct2], { scaleY: 0 }); gsap.set(ct1, { transformOrigin: '50% 0%' }); gsap.set(ct2, { transformOrigin: '50% 100%' });
        gsap.timeline({ onComplete: function () { pre.remove(); ct1.remove(); ct2.remove(); if (lenis) lenis.start(); MS.release(); ScrollTrigger.refresh(); } })
          .to([ct1, ct2], { scaleY: 1, duration: .6, ease: 'power3.inOut' }).set(pre, { display: 'none' }).call(function () { MS.release(); }).to([ct1, ct2], { scaleY: 0, duration: .8, ease: 'power3.inOut' });
      } });
    };
    var wait = setInterval(function () { var el = performance.now() - t0; if ((el > (quick ? 500 : 1500) && (MS.glReady !== false)) || el > 5000) { clearInterval(wait); finish(); } }, 100);
  }

  function boot() {
    if ($('.ms-3d[data-gl="1"]')) MS.glReady = false;
    init(document);
    if (pre && animate) runPre(); else { if (pre) pre.remove(); MS.release(); }
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
