/* =========================================================
   GPE · Animations au défilement (texte, images, parallaxe)
   Fichier local, sans dépendance externe.
   ========================================================= */
(function () {
  'use strict';
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reduce || !('IntersectionObserver' in window)) return;

  var root = document.documentElement;
  root.classList.add('fx');

  /* ---------- 1. Titres : apparition mot par mot ---------- */
  var SKIP = 'i, svg, img, br, .fx-w, [data-count]';
  function splitWords(el) {
    var n = 0;
    (function walk(node) {
      Array.prototype.slice.call(node.childNodes).forEach(function (c) {
        if (c.nodeType === 3) {
          if (!c.textContent.trim()) return;
          var frag = document.createDocumentFragment();
          c.textContent.split(/(\s+)/).forEach(function (part) {
            if (!part) return;
            if (/^\s+$/.test(part)) { frag.appendChild(document.createTextNode(part)); return; }
            var w = document.createElement('span'); w.className = 'fx-w';
            var wi = document.createElement('span'); wi.className = 'fx-wi';
            wi.textContent = part;
            wi.style.transitionDelay = (n++ * 60) + 'ms';
            w.appendChild(wi); frag.appendChild(w);
          });
          c.parentNode.replaceChild(frag, c);
        } else if (c.nodeType === 1 && !c.matches(SKIP)) walk(c);
      });
    })(el);
    el.classList.add('fx-split');
    return n;
  }

  var titles = document.querySelectorAll('main .h2, .sec .h2, .cta-photo-text h2, .newsletter h2, .page-hero h1, .banner h1');
  titles.forEach(function (t) { if (!t.closest('.carousel')) { splitWords(t); t.setAttribute('data-fx', 'split'); } });

  /* ---------- 2. Textes et blocs : glissements ---------- */
  function tag(sel, kind, delay) {
    document.querySelectorAll(sel).forEach(function (el) {
      if (el.closest('.carousel') || el.hasAttribute('data-fx')) return;
      el.setAttribute('data-fx', kind);
      if (delay) el.style.setProperty('--fx-d', delay + 'ms');
    });
  }
  tag('.eyebrow', 'left', 0);
  tag('.sec-head .lead, .sec-head p, .split-text > p, .cta-photo-text p', 'up', 260);
  tag('.sec-head .btn-row, .mc-side, .cta-photo-text .btn-row, .cta-photo-text .cbtn', 'up', 380);
  tag('.check-list li, .about li', 'left', 0);
  tag('.rounded-media, .cta-photo-img', 'clip', 0);

  /* listes à puces : décalage progressif */
  document.querySelectorAll('.check-list, .about ul').forEach(function (ul) {
    Array.prototype.forEach.call(ul.children, function (li, i) { li.style.setProperty('--fx-d', (150 + i * 110) + 'ms'); });
  });

  /* ---------- 3. Cartes en grille : cascade ---------- */
  var groups = new Map();
  document.querySelectorAll('.reveal').forEach(function (el) {
    var p = el.parentElement;
    if (!groups.has(p)) groups.set(p, []);
    groups.get(p).push(el);
  });
  groups.forEach(function (els) {
    if (els.length < 2) return;
    els.forEach(function (el, i) {
      el.classList.add('fx-card');
      el.style.transitionDelay = ((i % 5) * 110) + 'ms';
      /* on retire le délai une fois l'entrée finie, pour garder des survols vifs */
      var clear = function () { el.style.transitionDelay = ''; };
      var mo = new MutationObserver(function () {
        if (el.classList.contains('in')) { setTimeout(clear, 1300 + (i % 5) * 110); mo.disconnect(); }
      });
      mo.observe(el, { attributes: true, attributeFilter: ['class'] });
    });
  });

  /* ---------- Observateur commun ---------- */
  var io = new IntersectionObserver(function (entries) {
    entries.forEach(function (e) {
      if (e.isIntersecting) { e.target.classList.add('fx-in'); io.unobserve(e.target); }
    });
  }, { threshold: 0.18, rootMargin: '0px 0px -6% 0px' });
  /* un élément « rideau » est invisible pour l'observateur : on observe son parent */
  var clipIo = new IntersectionObserver(function (entries) {
    entries.forEach(function (e) {
      if (!e.isIntersecting) return;
      e.target.querySelectorAll(':scope > [data-fx="clip"]').forEach(function (c) { c.classList.add('fx-in'); });
      clipIo.unobserve(e.target);
    });
  }, { threshold: 0.15 });
  document.querySelectorAll('[data-fx]').forEach(function (el) {
    if (el.getAttribute('data-fx') === 'clip') clipIo.observe(el.parentElement);
    else io.observe(el);
  });

  /* ---------- 4. Parallaxe + barre de progression ---------- */
  var bar = document.createElement('div');
  bar.className = 'fx-progress'; bar.setAttribute('aria-hidden', 'true');
  document.body.appendChild(bar);

  var layers = [];
  document.querySelectorAll('.sec-bg img').forEach(function (img) { layers.push({ el: img, box: img.closest('section'), amp: 70, base: 'scale(1.14)' }); });

  var ticking = false;
  function update() {
    ticking = false;
    var vh = window.innerHeight;
    var max = document.documentElement.scrollHeight - vh;
    bar.style.transform = 'scaleX(' + (max > 0 ? Math.min(1, window.scrollY / max) : 0) + ')';
    for (var i = 0; i < layers.length; i++) {
      var L = layers[i], r = L.box.getBoundingClientRect();
      if (r.bottom < -100 || r.top > vh + 100) continue;
      var p = (r.top + r.height / 2 - vh / 2) / (vh / 2 + r.height / 2); /* -1 → 1 */
      L.el.style.transform = 'translate3d(0,' + (p * L.amp).toFixed(1) + 'px,0) ' + L.base;
    }
  }
  function onScroll() { if (!ticking) { ticking = true; requestAnimationFrame(update); } }
  window.addEventListener('scroll', onScroll, { passive: true });
  window.addEventListener('resize', onScroll);
  update();
})();
