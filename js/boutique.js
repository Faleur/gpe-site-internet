/* GPE : compteur du panier (toutes les pages), lien de l'application, onglets et filtres des cours en ligne */
(function () {
  'use strict';
  var m = document.cookie.match(/(?:^|; )gpe_panier=(\d+)/), n = m ? +m[1] : 0;
  document.querySelectorAll('[data-cart-count]').forEach(function (b) { b.textContent = n; b.hidden = !n; });

  // Tant que l'administrateur n'a pas indiqué de lien, le bouton reste « Bientôt disponible »
  var app = document.querySelector('[data-app]');
  if (app && window.fetch) fetch((window.GPE_BASE || '') + 'api/application.php').then(function (r) { return r.ok ? r.json() : {}; }).then(function (d) {
    if (!d.lien || !/^https:\/\//.test(d.lien)) return;
    var a = document.createElement('a');
    a.className = app.className; a.href = d.lien; a.rel = 'noopener'; a.target = '_blank'; a.innerHTML = app.innerHTML;
    a.querySelector('small').textContent = 'Disponible maintenant';
    a.querySelector('strong').textContent = 'Télécharger';
    app.replaceWith(a);
  }).catch(function () {});

  // Filtres : application immédiate
  var f = document.querySelector('.shop-filters');
  if (f) f.addEventListener('change', function (e) { if (e.target.tagName === 'SELECT') f.submit(); });

  // Libellé du bouton de paiement selon le moyen choisi
  var pay = document.querySelector('button[data-especes]');
  if (pay) document.querySelectorAll('input[name="moyen"]').forEach(function (r) {
    r.addEventListener('change', function () { pay.textContent = r.value === 'especes' ? pay.dataset.especes : pay.dataset.ligne; });
  });

  // Onglets (sans JavaScript, tous les panneaux restent lisibles)
  document.querySelectorAll('[data-tabs]').forEach(function (box) {
    var tabs = [].slice.call(box.querySelectorAll('[role="tab"]'));
    function show(t, focus) {
      tabs.forEach(function (x) {
        var on = x === t;
        x.setAttribute('aria-selected', on); x.tabIndex = on ? 0 : -1;
        document.getElementById(x.getAttribute('aria-controls')).hidden = !on;
      });
      if (focus) t.focus();
    }
    tabs.forEach(function (t, i) {
      t.addEventListener('click', function () { show(t); });
      t.addEventListener('keydown', function (e) {
        var d = { ArrowRight: 1, ArrowLeft: -1 }[e.key];
        if (d) { e.preventDefault(); show(tabs[(i + d + tabs.length) % tabs.length], true); }
      });
    });
    show(tabs[0]);
  });
})();
