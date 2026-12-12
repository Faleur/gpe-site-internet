/* ==========================================================================
   GPE KINSHASA : comportement du menu principal (méga-menu, tiroir, défilement)
   ========================================================================== */
(function () {
  'use strict';
  const header = document.querySelector('[data-sw-header]');
  if (!header) return;

  const EN = {
    sw_skip: 'Skip to content',
    sw_gpe_title: 'About GPE', sw_gpe_cta: 'Discover GPE',
    sw_about: 'About us', sw_about_d: 'Our history since the Harare agreement, our mission and our governance.',
    sw_teachers: 'Our lecturers', sw_teachers_d: 'The academics and practitioners who train our students.',
    sw_careers: 'Career prospects', sw_careers_d: 'The careers open to GPE graduates.',
    sw_aud_title: 'Students', sw_aud_cta: 'Apply',
    sw_apply: 'Applications', sw_apply_d: 'Timeline, required documents and how to submit your file.',
    sw_admission: 'Admission', sw_admission_d: 'Entry requirements and selection steps.',
    sw_students: 'Our students', sw_students_d: 'Our cohorts and the GPE alumni network.'
  };
  function applyLang(lang) {
    header.querySelectorAll('[data-sw-i18n]').forEach(el => {
      if (!el.dataset.swFr) el.dataset.swFr = el.textContent;
      const k = el.getAttribute('data-sw-i18n');
      el.textContent = (lang === 'en' && EN[k]) ? EN[k] : el.dataset.swFr;
    });
  }
  document.querySelectorAll('[data-lang-btn]').forEach(b => b.addEventListener('click', () => applyLang(b.dataset.langBtn)));
  try { if (localStorage.getItem('gpe_lang') === 'en') applyLang('en'); } catch (e) {}

  /* ---------- Méga-menu ---------- */
  const mega = header.querySelector('.sw-mega');
  const triggers = header.querySelectorAll('.sw-trigger');
  const sideItems = header.querySelectorAll('.sw-mega-side-item');
  const panels = header.querySelectorAll('.sw-mega-panel');
  let current = null;

  function showPanel(id) {
    panels.forEach(p => { p.hidden = p.dataset.swPanelId !== id; });
    sideItems.forEach(s => { const on = s.dataset.swPanel === id; s.classList.toggle('is-active', on); s.setAttribute('aria-selected', on); });
    triggers.forEach(t => { const on = t.dataset.swPanel === id; t.classList.toggle('is-open', on); t.setAttribute('aria-expanded', on); });
  }
  function openMega(id) { current = id; mega.hidden = false; showPanel(id); }
  function closeMega() {
    current = null; mega.hidden = true;
    triggers.forEach(t => { t.classList.remove('is-open'); t.setAttribute('aria-expanded', 'false'); });
  }
  triggers.forEach(t => t.addEventListener('click', e => {
    e.stopPropagation();
    if (current === t.dataset.swPanel) closeMega(); else openMega(t.dataset.swPanel);
  }));
  sideItems.forEach(s => {
    s.addEventListener('click', e => { e.stopPropagation(); openMega(s.dataset.swPanel); });
    s.addEventListener('mouseenter', () => openMega(s.dataset.swPanel));
  });
  mega.addEventListener('click', e => e.stopPropagation());
  document.addEventListener('click', () => { if (current) closeMega(); });

  /* ---------- Tiroir mobile ---------- */
  const burger = header.querySelector('.sw-burger');
  const drawer = header.querySelector('.sw-drawer');
  const mq = window.matchMedia('(max-width: 767px)');
  function setDrawer(open) {
    drawer.hidden = !open;
    burger.setAttribute('aria-expanded', open);
    burger.setAttribute('aria-label', open ? 'Fermer le menu' : 'Ouvrir le menu');
    document.body.style.overflow = (open && mq.matches) ? 'hidden' : '';
    document.body.classList.toggle('sw-menu-open', open);
  }
  burger.addEventListener('click', e => { e.stopPropagation(); setDrawer(drawer.hidden); });
  drawer.addEventListener('click', e => e.stopPropagation());
  document.addEventListener('click', () => { if (!drawer.hidden) setDrawer(false); });
  header.querySelectorAll('.sw-drawer-head').forEach(h => h.addEventListener('click', () => {
    const list = h.nextElementSibling;
    const open = list.hidden;
    list.hidden = !open;
    h.setAttribute('aria-expanded', open);
  }));
  window.matchMedia('(min-width: 1300px)').addEventListener('change', e => { if (e.matches) setDrawer(false); else closeMega(); });

  document.addEventListener('keydown', e => {
    if (e.key !== 'Escape') return;
    if (current) { const t = header.querySelector('.sw-trigger.is-open'); closeMega(); if (t) t.focus(); }
    if (!drawer.hidden) { setDrawer(false); burger.focus(); }
  });

  /* ---------- En-tête au défilement : reste fixé en haut, fine ombre ---------- */
  const onScroll = () => header.classList.toggle('is-scrolled', window.scrollY > 8);
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();
})();
