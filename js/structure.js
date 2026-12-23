/* GPE Kinshasa · arborescence 2026-12 : filtres du catalogue, sous-navigation, visionneuse photos */
(function () {
  'use strict';

  /* Filtres du catalogue */
  document.querySelectorAll('[data-filters]').forEach(bar => {
    const scope = document.querySelector(bar.dataset.filters);
    bar.querySelectorAll('button').forEach(btn => btn.addEventListener('click', () => {
      bar.querySelectorAll('button').forEach(b => b.classList.toggle('active', b === btn));
      const f = btn.dataset.filter;
      scope.querySelectorAll('[data-cat]').forEach(g => { g.hidden = !(f === 'all' || g.dataset.cat === f); });
    }));
  });

  /* Sous-navigation : lien actif selon la section visible */
  const sub = document.querySelector('.gs-subnav');
  if (sub && 'IntersectionObserver' in window) {
    const links = [...sub.querySelectorAll('a[href^="#"]')];
    const secs = links.map(a => document.querySelector(a.getAttribute('href'))).filter(Boolean);
    const io = new IntersectionObserver(entries => {
      entries.forEach(e => {
        if (e.isIntersecting) links.forEach(a => a.classList.toggle('active', a.getAttribute('href') === '#' + e.target.id));
      });
    }, { rootMargin: '-45% 0px -50% 0px' });
    secs.forEach(s => io.observe(s));
  }

  /* Horaires : jour en cours et statut ouvert / fermé (heure de Kinshasa) */
  document.querySelectorAll('[data-hours]').forEach(box => {
    let day, mins;
    try {
      const parts = new Intl.DateTimeFormat('en-GB', { timeZone: 'Africa/Kinshasa', weekday: 'short', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).formatToParts(new Date());
      const get = t => (parts.find(p => p.type === t) || {}).value;
      day = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].indexOf(get('weekday'));
      mins = parseInt(get('hour'), 10) * 60 + parseInt(get('minute'), 10);
    } catch (e) { const d = new Date(); day = d.getDay(); mins = d.getHours() * 60 + d.getMinutes(); }
    let open = false;
    box.querySelectorAll('li[data-days]').forEach(li => {
      if (!li.dataset.days.split(',').map(Number).includes(day)) return;
      li.classList.add('is-today');
      const r = (li.dataset.open || '').match(/(\d+):(\d+)-(\d+):(\d+)/);
      if (r && mins >= r[1] * 60 + +r[2] && mins < r[3] * 60 + +r[4]) open = true;
    });
    const st = box.querySelector('[data-hours-status]');
    if (st) {
      const en = document.documentElement.lang === 'en';
      st.textContent = open ? (en ? 'Open now' : 'Ouvert en ce moment') : (en ? 'Closed now' : 'Fermé en ce moment');
      st.classList.toggle('is-open', open); st.hidden = false;
    }
  });

  /* Visionneuse de la galerie */
  const items = [...document.querySelectorAll('[data-lightbox]')];
  if (items.length) {
    const lb = document.createElement('div');
    lb.className = 'gs-lightbox';
    lb.setAttribute('role', 'dialog'); lb.setAttribute('aria-label', 'Photo');
    lb.innerHTML = '<button class="gs-lb-close" aria-label="Fermer"><i class="fa fa-xmark"></i></button><button class="gs-lb-prev" aria-label="Précédente"><i class="fa fa-angle-left"></i></button><img alt=""><p></p><button class="gs-lb-next" aria-label="Suivante"><i class="fa fa-angle-right"></i></button>';
    document.body.appendChild(lb);
    const img = lb.querySelector('img'), cap = lb.querySelector('p');
    let i = 0;
    const show = n => { i = (n + items.length) % items.length; img.src = items[i].getAttribute('href'); cap.textContent = items[i].dataset.caption || ''; };
    items.forEach((a, n) => a.addEventListener('click', e => { e.preventDefault(); show(n); lb.classList.add('open'); }));
    lb.querySelector('.gs-lb-close').addEventListener('click', () => lb.classList.remove('open'));
    lb.querySelector('.gs-lb-prev').addEventListener('click', () => show(i - 1));
    lb.querySelector('.gs-lb-next').addEventListener('click', () => show(i + 1));
    lb.addEventListener('click', e => { if (e.target === lb) lb.classList.remove('open'); });
    document.addEventListener('keydown', e => {
      if (!lb.classList.contains('open')) return;
      if (e.key === 'Escape') lb.classList.remove('open');
      if (e.key === 'ArrowLeft') show(i - 1);
      if (e.key === 'ArrowRight') show(i + 1);
    });
  }
})();

/* Médiathèque : galerie par thèmes (2026-12-23) */
(function () {
  var g = document.querySelector('[data-mt-gallery]'); if (!g) return;
  var tabs = document.querySelectorAll('[data-mt-tab]');
  function show(cat) {
    g.querySelectorAll('[data-cat]').forEach(function (f) { f.hidden = f.getAttribute('data-cat') !== cat; });
    tabs.forEach(function (t) { var on = t.getAttribute('data-mt-tab') === cat; t.classList.toggle('is-active', on); t.setAttribute('aria-selected', on ? 'true' : 'false'); });
  }
  tabs.forEach(function (t) { t.addEventListener('click', function () { show(t.getAttribute('data-mt-tab')); }); });
  show(tabs[0].getAttribute('data-mt-tab'));
})();

/* Badge « Powered by Netlify » : on remonte le robot pour éviter le chevauchement (2026-12-23) */
(function () {
  if (document.querySelector('script[src*="/.netlify/scripts/hud"]')) document.documentElement.classList.add('has-nf-badge');
})();
