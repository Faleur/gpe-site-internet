/* GPE Kinshasa · accueil 2026-12-14 : carrousels (zoom, événements), défilement des formations, carte interactive de la RDC */
(function () {
  'use strict';

  /* ---------- Carrousels simples : flèches + avance automatique ---------- */
  document.querySelectorAll('[data-slider]').forEach(box => {
    const slides = [...box.querySelectorAll('.hm-slide')];
    if (!slides.length) return;
    const label = box.querySelector('[data-count-label]');
    const list = box.closest('section') && box.closest('section').querySelector('.hm-ev-list');
    const links = list ? [...list.querySelectorAll('a[data-go]')] : [];
    const dots = [...box.querySelectorAll('[data-dot]')];
    let i = 0, timer;
    const show = n => {
      i = (n + slides.length) % slides.length;
      slides.forEach((s, k) => s.classList.toggle('is-active', k === i));
      if (label) label.textContent = (i + 1) + ' / ' + slides.length;
      links.forEach((a, k) => a.classList.toggle('is-current', k === i));
      dots.forEach((d, k) => d.classList.toggle('is-active', k === i));
    };
    const start = () => { clearInterval(timer); timer = setInterval(() => show(i + 1), parseInt(box.dataset.interval, 10) || 5000); };
    const prev = box.querySelector('[data-prev]'), next = box.querySelector('[data-next]');
    if (prev) prev.addEventListener('click', () => { show(i - 1); start(); });
    if (next) next.addEventListener('click', () => { show(i + 1); start(); });
    links.forEach((a, k) => a.addEventListener('mouseenter', () => { show(k); start(); }));
    dots.forEach((d, k) => d.addEventListener('click', () => { show(k); start(); }));
    show(0); start();
  });

  /* ---------- Cartes de formations : défilement automatique, sans flèches ---------- */
  const track = document.querySelector('[data-track]');
  if (track) {
    const cards = [...track.querySelectorAll('.hm-offer')];
    let idx = 0;
    const step = () => {
      if (!cards.length) return;
      const max = track.scrollWidth - track.clientWidth;
      idx = (track.scrollLeft >= max - 4) ? 0 : idx + 1;
      if (idx >= cards.length) idx = 0;
      const left = Math.min(cards[idx].offsetLeft - cards[0].offsetLeft, max);
      track.scrollTo({ left: idx === 0 ? 0 : left, behavior: 'smooth' });
    };
    let visible = false;
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(es => { visible = es[0].isIntersecting; }, { threshold: .3 }).observe(track);
    } else { visible = true; }
    let paused = false;
    track.addEventListener('mouseenter', () => { paused = true; });
    track.addEventListener('mouseleave', () => { paused = false; });
    track.addEventListener('focusin', () => { paused = true; });
    track.addEventListener('focusout', () => { paused = false; });
    setInterval(() => { if (!paused && visible) step(); }, parseInt(track.dataset.interval, 10) || 3500);
  }

  /* ---------- Carte de l'Afrique : pays du réseau GPE ---------- */
  const afMap = document.getElementById('afMap');
  if (afMap) {
    const afTip = document.getElementById('afTip');
    const btns = [...document.querySelectorAll('[data-af]')];
    const setOn = (c, on) => {
      afMap.querySelectorAll('[data-c="' + CSS.escape(c) + '"]').forEach(p => p.classList.toggle('is-on', on));
      btns.forEach(b => { if (b.dataset.af === c) b.classList.toggle('is-on', on); });
    };
    const tipFor = (p, e) => {
      afTip.querySelector('strong').textContent = p.dataset.fr;
      afTip.querySelector('span').textContent = p.dataset.info;
      const r = afMap.getBoundingClientRect();
      let x, y;
      if (e && e.clientX) { x = e.clientX - r.left + 14; y = e.clientY - r.top - 14; }
      else { const b = p.getBoundingClientRect(); x = b.left - r.left + b.width / 2; y = b.top - r.top + b.height / 2; }
      if (x + 230 > r.width) x -= 250;
      afTip.style.left = x + 'px'; afTip.style.top = y + 'px';
      afTip.classList.add('show');
    };
    afMap.querySelectorAll('.af-c.is-other').forEach(p => {
      p.addEventListener('mouseenter', e => { p.classList.add('is-on'); tipFor(p, e); });
      p.addEventListener('mousemove', e => tipFor(p, e));
      p.addEventListener('mouseleave', () => { p.classList.remove('is-on'); afTip.classList.remove('show'); });
    });
    afMap.querySelectorAll('.af-c.is-net').forEach(p => {
      p.addEventListener('mouseenter', e => { setOn(p.dataset.c, true); tipFor(p, e); });
      p.addEventListener('mousemove', e => tipFor(p, e));
      p.addEventListener('mouseleave', () => { setOn(p.dataset.c, false); afTip.classList.remove('show'); });
      p.addEventListener('focus', () => { setOn(p.dataset.c, true); tipFor(p); });
      p.addEventListener('blur', () => { setOn(p.dataset.c, false); afTip.classList.remove('show'); });
      if (p.classList.contains('is-home')) {
        p.style.cursor = 'pointer';
        p.addEventListener('click', () => { window.location.href = 'a-propos.html#carte-rdc'; });
      }
    });
    afMap.querySelectorAll('.af-lbl').forEach(g => {
      const p = afMap.querySelector('.af-c[data-c="' + CSS.escape(g.dataset.c) + '"]');
      g.addEventListener('mouseenter', () => { setOn(g.dataset.c, true); if (p) tipFor(p); });
      g.addEventListener('mouseleave', () => { setOn(g.dataset.c, false); afTip.classList.remove('show'); });
    });
    btns.forEach(b => {
      const p = afMap.querySelector('.af-c[data-c="' + CSS.escape(b.dataset.af) + '"]');
      b.addEventListener('mouseenter', () => { setOn(b.dataset.af, true); if (p) tipFor(p); });
      b.addEventListener('mouseleave', () => { setOn(b.dataset.af, false); afTip.classList.remove('show'); });
      b.addEventListener('focus', () => { setOn(b.dataset.af, true); if (p) tipFor(p); });
      b.addEventListener('blur', () => { setOn(b.dataset.af, false); afTip.classList.remove('show'); });
      b.addEventListener('click', () => { if (b.dataset.af === 'Dem. Rep. Congo') window.location.href = 'a-propos.html#carte-rdc'; });
    });
  }

  /* ---------- Carte interactive de la RDC (modèle fourni, contenu GPE) ---------- */
  const DATA = window.GPE_MAP;
  const map = document.getElementById('gpe-map');
  if (!DATA || !map) return;
  const svg = document.getElementById('gpeMapSvg');
  const tip = document.getElementById('gmTip');
  const panel = document.getElementById('gmPanel');
  const $ = id => document.getElementById(id);
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  let activePath = null;

  const KIND = { siege: 'Siège du GPE', chantier: 'Grand chantier étudié au GPE' };

  function showTip(name, badge) {
    const info = DATA.prov[name] || {};
    $('gmTipName').textContent = name;
    $('gmTipCap').textContent = info.cap ? 'Chef-lieu : ' + info.cap : '';
    const b = $('gmTipBadge');
    const txt = badge || KIND[info.kind] || '';
    b.textContent = txt; b.hidden = !txt;
    tip.classList.add('show');
  }
  function placeTip(e) {
    const r = map.getBoundingClientRect();
    let x = e.clientX - r.left + 16, y = e.clientY - r.top - 18;
    const w = tip.offsetWidth || 190, h = tip.offsetHeight || 80;
    if (x + w > r.width - 8) x = e.clientX - r.left - w - 12;
    if (y + h > r.height - 8) y = e.clientY - r.top - h - 12;
    if (y < 8) y = e.clientY - r.top + 12;
    tip.style.left = x + 'px'; tip.style.top = y + 'px';
  }

  function openPanel(name) {
    const info = DATA.prov[name] || {};
    const path = svg.querySelector('.prov-path[data-name="' + CSS.escape(name) + '"]');
    if (activePath) activePath.classList.remove('active');
    if (path) { path.classList.add('active'); activePath = path; }
    tip.classList.remove('show');
    $('gmPName').textContent = name;
    $('gmPCap').innerHTML = info.cap ? 'Chef-lieu : <b>' + esc(info.cap) + '</b>' : 'Chef-lieu : —';
    $('gmPArea').textContent = info.area || '—';
    $('gmPPop').textContent = info.pop || '—';
    $('gmPDesc').textContent = info.text || '';
    let h = '';
    const spots = Object.keys(DATA.spots).filter(k => [...svg.querySelectorAll('.city-pin[data-spot="' + k + '"]')].some(p => p.dataset.prov === name));
    if (spots.length) {
      h += '<div class="p-sec-title">' + (info.kind === 'siege' ? 'Nous rendre visite' : 'Grands chantiers') + '</div>';
      h += spots.map(k => '<button type="button" class="p-spot" data-spot-open="' + k + '"><i class="fa fa-location-dot"></i>' + esc(DATA.spots[k].title) + '</button>').join('');
    }
    if (info.parcours && info.parcours.length) {
      h += '<div class="p-sec-title" style="margin-top:14px">Parcours du master liés</div>';
      h += info.parcours.map(p => '<a class="p-parc" href="' + esc(p[0]) + '">' + esc(p[1]) + '<i class="fa fa-angle-right"></i></a>').join('');
    }
    h += '<div class="p-actions"><a class="hm-btn hm-btn-red" href="espace-candidat.html">Candidater</a><a class="hm-btn hm-btn-line" href="contact.html?objet=' + encodeURIComponent('Formation sur commande - ' + name) + '">Formation sur commande</a></div>';
    $('gmPParcours').innerHTML = h;
    panel.classList.add('open');
    document.querySelectorAll('[data-open-prov]').forEach(b => b.classList.toggle('is-current', b.dataset.openProv === name));
  }
  function closePanel() {
    panel.classList.remove('open');
    if (activePath) { activePath.classList.remove('active'); activePath = null; }
    document.querySelectorAll('[data-open-prov]').forEach(b => b.classList.remove('is-current'));
  }

  svg.querySelectorAll('.prov-path').forEach(path => {
    const name = path.dataset.name;
    path.addEventListener('mouseenter', () => { if (activePath !== path) showTip(name); });
    path.addEventListener('mousemove', placeTip);
    path.addEventListener('mouseleave', () => tip.classList.remove('show'));
    path.addEventListener('click', e => { e.stopPropagation(); openPanel(name); });
    path.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openPanel(name); } });
  });
  svg.querySelectorAll('.city-pin').forEach(pin => {
    const spot = DATA.spots[pin.dataset.spot];
    pin.addEventListener('mouseenter', () => showTip(pin.dataset.prov, spot ? spot.title : ''));
    pin.addEventListener('mousemove', placeTip);
    pin.addEventListener('mouseleave', () => tip.classList.remove('show'));
    pin.addEventListener('click', e => { e.stopPropagation(); openPanel(pin.dataset.prov); openModal(pin.dataset.spot); });
    pin.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openPanel(pin.dataset.prov); openModal(pin.dataset.spot); } });
  });
  $('gmPClose').addEventListener('click', closePanel);
  $('gpeMapWrap').addEventListener('click', e => { if (!e.target.closest('.prov-path, .city-pin')) closePanel(); });
  panel.addEventListener('click', e => { const b = e.target.closest('[data-spot-open]'); if (b) openModal(b.dataset.spotOpen); });
  document.querySelectorAll('[data-open-prov]').forEach(b => b.addEventListener('click', () => {
    openPanel(b.dataset.openProv);
    if (window.innerWidth < 1100) map.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }));

  /* Modale (siège / grand chantier) */
  const modal = $('gmModal');
  document.body.appendChild(modal);
  let lastFocus = null;
  function openModal(key) {
    const s = DATA.spots[key];
    if (!s) return;
    lastFocus = document.activeElement;
    $('gmMTitle').textContent = s.title;
    $('gmMSub').textContent = s.sub;
    $('gmMRows').innerHTML = s.rows.map(r => {
      let v = esc(r[2]);
      if (r[0] === 'fa-phone') v = '<a href="tel:' + r[2].replace(/\s+/g, '') + '">' + v + '</a>';
      if (r[0] === 'fa-envelope') v = '<a href="mailto:' + esc(r[2]) + '">' + v + '</a>';
      return '<div class="gm-row"><i class="fa ' + r[0] + '"></i><div><small>' + esc(r[1]) + '</small><span>' + v + '</span></div></div>';
    }).join('');
    $('gmMCtas').innerHTML = s.ctas.map(c => '<a class="hm-btn ' + (c[3] ? 'hm-btn-red' : 'hm-btn-dark') + '" href="' + esc(c[0]) + '"><i class="fa ' + c[2] + '"></i>' + esc(c[1]) + '</a>').join('');
    modal.hidden = false;
    requestAnimationFrame(() => modal.classList.add('active'));
    document.body.style.overflow = 'hidden';
    modal.querySelector('[data-gm-close]').focus();
  }
  function closeModal() {
    if (modal.hidden) return;
    modal.classList.remove('active');
    document.body.style.overflow = '';
    setTimeout(() => { modal.hidden = true; }, 300);
    if (lastFocus) lastFocus.focus();
  }
  modal.addEventListener('click', e => { if (e.target === modal || e.target.closest('[data-gm-close]')) closeModal(); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') { closeModal(); closePanel(); } });
})();
