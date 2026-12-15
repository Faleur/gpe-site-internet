/* ==========================================================================
   GPE KINSHASA — Script commun à toutes les pages
   Menu mobile, en-tête, FAQ, compteurs, vidéos, formulaires, FR | EN
   ========================================================================== */
(function () {
  'use strict';
  const BASE = window.GPE_BASE || '';

  /* ---------- Textes anglais des éléments communs et des titres (guide C5) ---------- */
  const EN = {
    nav_home: 'Home', nav_gpe: 'About GPE', nav_formations: 'Programmes', nav_admissions: 'Admissions', nav_recherche: 'Research',
    nav_partenaires: 'Partners', nav_alumni: 'Alumni', nav_actualites: 'News', nav_contact: 'Contact',
    btn_candidater: 'Apply', btn_login: 'Log in', btn_espace: 'Applicant portal', btn_ecrire: 'Contact us',
    btn_apply_master: "Apply for the master's", btn_tracks: 'Explore the 10 tracks',
    btn_partner: 'Become a partner', btn_network: 'Join the network', btn_subscribe: 'Subscribe',
    hero_title: 'Training the leaders who will steer <span class="y">tomorrow\'s Congo</span>',
    hero_text: "The University of Kinshasa's school of economic policy: LMD master's degrees, executive certificates and applied research serving the country's major projects.",
    hero_mention: "First master's intake: October 2027",
    video_90: 'GPE in 90 seconds',
    t_inscriptions: 'Open calls and applications', t_30ans: 'Over thirty years of excellence',
    t_fonctions: 'One centre of excellence, four roles', t_master: "One master's degree, ten tracks",
    t_pourqui: 'Who is GPE for?', t_masterclass: 'GPE masterclasses', t_anciens: 'Our alumni are already at the helm',
    t_faq: 'Frequently asked questions', t_newsletter: 'Get calls for applications and our policy briefs',
    h1_gpe: 'A school of excellence, reborn', h1_formations: "One master's, ten tracks, certificates for action",
    h1_admissions: "Join the first intake of the GPE master's", h1_recherche: 'Ideas for decision-makers, labs for action',
    h1_partenaires: 'GPE cannot be reborn alone', h1_alumni: 'A network across fifteen countries',
    h1_actualites: 'News and events', h1_contact: "Let's talk about your project",
    nav_events: 'Events', nav_news: 'News', nav_gpe2: 'GPE', nav_auditeurs: 'Students', nav_blog: 'Blog', nav_media: 'Media library', nav_faq: 'FAQ', nav_ecampus: 'E-Campus',
    f_legal: 'Legal notice', f_privacy: 'Privacy', f_access: 'Getting here', f_question: 'A question?',
    f_app: 'Download the app', f_app_soon: 'Coming soon', nav_shop: 'Online courses', nav_cart: 'Cart'
  };

  function applyLang(lang) {
    document.documentElement.lang = lang;
    document.querySelectorAll('[data-i18n]').forEach(el => {
      const key = el.getAttribute('data-i18n');
      if (!el.dataset.fr) el.dataset.fr = el.innerHTML;
      el.innerHTML = (lang === 'en' && EN[key]) ? EN[key] : el.dataset.fr;
    });
    document.querySelectorAll('[data-lang-btn]').forEach(b => b.classList.toggle('active', b.dataset.langBtn === lang));
    document.querySelectorAll('.lang-dd').forEach(dd => {
      const opt = dd.querySelector('[data-lang-btn="' + lang + '"]');
      const cur = dd.querySelector('.lang-current');
      if (opt && cur) cur.innerHTML = opt.querySelector('img').outerHTML + '<span>' + lang.toUpperCase() + '</span>';
      dd.classList.remove('open'); const t = dd.querySelector('.lang-toggle'); if (t) t.setAttribute('aria-expanded', 'false');
    });
    try { localStorage.setItem('gpe_lang', lang); } catch (e) {}
    if (window.gpeChatbot && typeof window.gpeChatbot.setLanguage === 'function') window.gpeChatbot.setLanguage(lang);
  }
  document.querySelectorAll('[data-lang-btn]').forEach(b => b.addEventListener('click', () => applyLang(b.dataset.langBtn)));
  /* Liste déroulante des langues */
  document.querySelectorAll('.lang-dd .lang-toggle').forEach(t => t.addEventListener('click', e => {
    e.stopPropagation();
    const dd = t.closest('.lang-dd'); const open = dd.classList.toggle('open');
    t.setAttribute('aria-expanded', open);
  }));
  document.addEventListener('click', () => document.querySelectorAll('.lang-dd.open').forEach(dd => dd.classList.remove('open')));
  let saved = 'fr';
  try { saved = localStorage.getItem('gpe_lang') || 'fr'; } catch (e) {}
  if (saved === 'en') applyLang('en');

  /* ---------- En-tête : ombre au défilement ---------- */
  const header = document.querySelector('.header');
  const onScroll = () => header && header.classList.toggle('scrolled', window.scrollY > 30);
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  /* ---------- Menu mobile ---------- */
  const menu = document.querySelector('.mobile-menu');
  document.querySelectorAll('[data-open-menu]').forEach(b => b.addEventListener('click', () => {
    menu.classList.add('open'); document.body.style.overflow = 'hidden';
  }));
  document.querySelectorAll('[data-close-menu]').forEach(b => b.addEventListener('click', () => {
    menu.classList.remove('open'); document.body.style.overflow = '';
  }));
  document.querySelectorAll('.mobile-nav .acc-btn').forEach(btn => btn.addEventListener('click', () => {
    const sub = btn.nextElementSibling;
    const open = sub.classList.toggle('open');
    btn.setAttribute('aria-expanded', open);
    const i = btn.querySelector('i'); if (i) i.style.transform = open ? 'rotate(180deg)' : '';
  }));

  /* ---------- FAQ : onglets + accordéon ---------- */
  document.querySelectorAll('[data-tabs]').forEach(group => {
    const tabs = group.querySelectorAll('.tab');
    tabs.forEach(tab => tab.addEventListener('click', () => {
      tabs.forEach(t => { t.classList.remove('active'); t.setAttribute('aria-selected', 'false'); });
      tab.classList.add('active'); tab.setAttribute('aria-selected', 'true');
      const root = group.closest('section') || document;
      root.querySelectorAll('.faq-panel').forEach(p => p.classList.toggle('active', p.id === tab.dataset.target));
    }));
  });
  document.querySelectorAll('.acc-q').forEach(q => q.addEventListener('click', () => {
    const item = q.closest('.acc-item');
    const panel = item.parentElement;
    const willOpen = !item.classList.contains('open');
    panel.querySelectorAll('.acc-item').forEach(i => { i.classList.remove('open'); i.querySelector('.acc-q').setAttribute('aria-expanded', 'false'); });
    if (willOpen) { item.classList.add('open'); q.setAttribute('aria-expanded', 'true'); }
  }));

  /* ---------- Compteurs animés ---------- */
  const counters = document.querySelectorAll('[data-count]');
  if ('IntersectionObserver' in window && counters.length) {
    const io = new IntersectionObserver(entries => entries.forEach(e => {
      if (!e.isIntersecting) return;
      const el = e.target, target = parseInt(el.dataset.count, 10), start = performance.now();
      const step = t => {
        const p = Math.min((t - start) / 1600, 1);
        el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3)));
        if (p < 1) requestAnimationFrame(step);
      };
      requestAnimationFrame(step); io.unobserve(el);
    }), { threshold: .4 });
    counters.forEach(c => io.observe(c));
  }

  /* ---------- Révélation au défilement ---------- */
  const reveals = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window) {
    const ro = new IntersectionObserver(entries => entries.forEach(e => {
      if (e.isIntersecting) { e.target.classList.add('in'); ro.unobserve(e.target); }
    }), { threshold: .12 });
    reveals.forEach(r => ro.observe(r));
  } else reveals.forEach(r => r.classList.add('in'));

  /* ---------- Carrousel ---------- */
  document.querySelectorAll('[data-carousel]').forEach(car => {
    const slides = [...car.querySelectorAll('.slide')];
    const dots = [...car.querySelectorAll('.cdot, .cbar-dot')];
    const delay = parseInt(car.dataset.interval, 10) || 7000;
    car.style.setProperty('--cdur', delay + 'ms');
    let i = 0, timer = null, paused = false;
    const count = slide => slide.querySelectorAll('[data-to]').forEach(el => {
      const to = parseInt(el.dataset.to, 10), t0 = performance.now(), dur = 1500, wait = 500;
      el.textContent = '0';
      const step = t => {
        const p = Math.min(Math.max(t - t0 - wait, 0) / dur, 1);
        el.textContent = Math.round(to * (1 - Math.pow(1 - p, 3)));
        if (p < 1) requestAnimationFrame(step);
      };
      requestAnimationFrame(step);
    });
    const show = n => {
      const old = slides[i];
      i = (n + slides.length) % slides.length;
      if (old !== slides[i]) {
        old.classList.add('is-leaving');
        setTimeout(() => old.classList.remove('is-leaving'), 750);
      }
      count(slides[i]);
      const cur = car.querySelector('.ccur'); if (cur) cur.textContent = String(i + 1).padStart(2, '0');
      const bar = car.querySelector('.cbar'); if (bar) { bar.classList.remove('run'); void bar.offsetWidth; bar.classList.add('run'); }
      slides.forEach((s, k) => { s.classList.toggle('is-active', k === i); s.setAttribute('aria-hidden', k === i ? 'false' : 'true'); });
      dots.forEach((d, k) => {
        d.classList.remove('is-active');
        if (k === i) { void d.offsetWidth; d.classList.add('is-active'); }
      });
      restart();
    };
    const restart = () => { clearTimeout(timer); if (!paused) timer = setTimeout(() => show(i + 1), delay); };
    dots.forEach((d, k) => d.addEventListener('click', () => show(k)));
    const prev = car.querySelector('[data-prev]'), next = car.querySelector('[data-next]');
    if (prev) prev.addEventListener('click', () => show(i - 1));
    if (next) next.addEventListener('click', () => show(i + 1));
    const pause = v => { paused = v; car.classList.toggle('is-paused', v); if (v) clearTimeout(timer); else restart(); };
    car.addEventListener('keydown', e => { if (e.key === 'ArrowLeft') show(i - 1); if (e.key === 'ArrowRight') show(i + 1); });
    let x0 = null;
    car.addEventListener('touchstart', e => { x0 = e.touches[0].clientX; }, { passive: true });
    car.addEventListener('touchend', e => {
      if (x0 === null) return; const dx = e.changedTouches[0].clientX - x0;
      if (Math.abs(dx) > 50) show(dx < 0 ? i + 1 : i - 1); x0 = null;
    });
    document.addEventListener('visibilitychange', () => { if (document.hidden) clearTimeout(timer); else restart(); });
    count(slides[0]);
    const bar0 = car.querySelector('.cbar'); if (bar0) bar0.classList.add('run');
    restart();
  });

  /* ---------- Vidéos : lecture au clic ---------- */
  const modal = document.getElementById('videoModal');
  document.querySelectorAll('[data-video]').forEach(btn => btn.addEventListener('click', () => {
    if (!modal) return;
    const id = btn.dataset.video;
    const box = modal.querySelector('.modal-content');
    if (id) {
      box.innerHTML = '<div class="ratio"><iframe src="https://www.youtube-nocookie.com/embed/' + id +
        '?autoplay=1&rel=0&modestbranding=1" title="Vidéo GPE" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe></div>';
    } else {
      box.innerHTML = '<div class="modal-note"><strong>' + (btn.dataset.title || 'Vidéo') +
        '</strong><br>Cette vidéo sera bientôt en ligne sur la chaîne YouTube du GPE.</div>';
    }
    modal.classList.add('open');
  }));
  if (modal) {
    const close = () => { modal.classList.remove('open'); modal.querySelector('.modal-content').innerHTML = ''; };
    modal.querySelector('.modal-close').addEventListener('click', close);
    modal.addEventListener('click', e => { if (e.target === modal) close(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
  }

  /* ---------- Ouvrir l'assistant depuis un lien ---------- */
  document.querySelectorAll('[data-open-chat]').forEach(a => a.addEventListener('click', e => {
    const btn = document.getElementById('chatOpenBtn');
    if (btn) { e.preventDefault(); btn.click(); }
  }));

  /* ---------- Formulaires reliés à l'API (WampServer) ---------- */
  document.querySelectorAll('form[data-api]').forEach(form => {
    form.addEventListener('submit', async e => {
      e.preventDefault();
      const msg = form.querySelector('.form-msg');
      const btn = form.querySelector('button[type="submit"]');
      const data = Object.fromEntries(new FormData(form).entries());
      form.querySelectorAll('input[type="checkbox"]').forEach(c => { data[c.name] = c.checked; });
      const consent = form.querySelector('[name="consentement"]');
      if (consent && !consent.checked) {
        msg.className = 'form-msg err'; msg.textContent = 'Merci de cocher la case de consentement.'; return;
      }
      btn.disabled = true;
      try {
        const res = await fetch(BASE + 'api/' + form.dataset.api + '.php', {
          method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data)
        });
        const json = await res.json();
        msg.className = 'form-msg ' + (json.success ? 'ok' : 'err');
        let text = json.message || (json.success ? 'Merci, votre demande est enregistrée.' : 'Une erreur est survenue.');
        if (json.success && json.data && json.data.numero_dossier) text += ' Numéro de dossier : ' + json.data.numero_dossier;
        msg.textContent = text;
        if (json.success) form.reset();
      } catch (err) {
        msg.className = 'form-msg err';
        msg.textContent = "Envoi impossible pour le moment. Vérifiez que WampServer est démarré, ou écrivez à contact@gpekinshasa.cd.";
      }
      btn.disabled = false;
    });
  });

  /* ---------- Lien de parcours pré-rempli (espace candidat) ---------- */
  const params = new URLSearchParams(window.location.search);
  const p = params.get('parcours');
  const sel = document.querySelector('select[name="parcours_numero"]');
  if (p && sel) sel.value = p;

  /* ---------- Objet pré-rempli (formulaire de contact) ---------- */
  const o = params.get('objet');
  const objSel = document.querySelector('select[name="objet"]');
  if (o && objSel && Array.from(objSel.options).some(opt => opt.value === o)) objSel.value = o;
})();
