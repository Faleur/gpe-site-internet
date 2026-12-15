/* Espace GPE : petites interactions */
(function () {
  var dirty = false;
  // Confirmation avant les actions destructrices
  document.addEventListener('submit', function (e) {
    var f = e.target, b = e.submitter;
    var msg = (b && b.dataset.confirm) || f.dataset.confirm;
    if (msg && !f._ok) { e.preventDefault(); e.stopPropagation(); ask(f, b, msg); return; }
    f._ok = false;
    dirty = false;
  }, true);

  // Fenêtre de confirmation commune (déconnexion, suppressions…)
  var dlg;
  function ask(f, b, msg) {
    var d = (b && b.dataset.confirm) ? b.dataset : f.dataset;
    if (!window.HTMLDialogElement) { if (window.confirm(msg)) send(f, b); return; }
    if (!dlg) {
      dlg = document.createElement('dialog');
      dlg.className = 'ask';
      dlg.setAttribute('aria-labelledby', 'ask-t'); dlg.setAttribute('aria-describedby', 'ask-m');
      dlg.innerHTML = '<h2 id="ask-t"></h2><p id="ask-m"></p><div class="ask-btns"><button type="button" class="btn btn-line" autofocus>Annuler</button><button type="button" class="btn btn-dark"></button></div>';
      document.body.appendChild(dlg);
      dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
      dlg.querySelector('.btn-line').addEventListener('click', function () { dlg.close(); });
    }
    dlg.querySelector('h2').textContent = d.titre || 'Confirmer cette action';
    dlg.querySelector('p').textContent = msg;
    var ok = dlg.querySelector('.btn-dark');
    ok.textContent = d.ok || 'Confirmer';
    ok.onclick = function () { dlg.close(); send(f, b); };
    dlg.showModal();
  }
  function send(f, b) {
    f._ok = true;
    if (f.requestSubmit) f.requestSubmit(b || undefined); else f.submit();
  }

  // Lignes de tableau cliquables (sauf sur les liens, boutons et formulaires)
  document.addEventListener('click', function (e) {
    var tr = e.target.closest('tr[data-href]');
    if (!tr || e.target.closest('a, button, form, input, select, textarea')) return;
    window.location.href = tr.dataset.href;
  });

  var on = document.querySelector('.side-nav a.on');
  if (on) on.parentNode.scrollTop = Math.max(0, on.offsetTop - on.parentNode.clientHeight / 2 - on.parentNode.offsetTop);

  // Fermer le menu mobile avec Échap
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') document.body.classList.remove('nav-open');
  });

  // Les alertes de succès disparaissent d'elles-mêmes
  document.querySelectorAll('.alert-ok').forEach(function (a) {
    if (a.classList.contains('keep') || /mot de passe provisoire/i.test(a.textContent)) return; // à garder visible
    setTimeout(function () { a.style.transition = 'opacity .5s'; a.style.opacity = '0'; setTimeout(function () { a.remove(); }, 500); }, 6000);
  });

  // Feuille de cotes : total en direct, contrôle 0 à 20, passage à la ligne avec Entrée
  var sheet = document.getElementById('sheet');
  if (sheet) {
    var poids = JSON.parse(sheet.dataset.poids);
    var read = function (i) {
      var v = i.value.trim().replace(',', '.');
      if (v === '' || v.toUpperCase() === 'ND') return null;
      return /^\d+(\.\d+)?$/.test(v) && +v <= 20 ? +v : NaN;
    };
    var total = function (tr) {
      var s = 0, w = 0, nd = false;
      tr.querySelectorAll('input.cote').forEach(function (i) {
        var v = read(i), bad = v !== v;
        i.classList.toggle('bad', bad);
        if (v === null || bad) { nd = true; return; }
        s += v * poids[i.dataset.k]; w += poids[i.dataset.k];
      });
      tr.querySelector('.tot').textContent = nd || !w ? 'ND' : String(Math.round(s / w * 100) / 100).replace('.', ',');
    };
    sheet.addEventListener('input', function (e) { if (e.target.matches('input.cote')) { dirty = true; total(e.target.closest('tr')); } });
    sheet.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter' || !e.target.matches('input.cote')) return;
      e.preventDefault();
      var same = Array.prototype.slice.call(sheet.querySelectorAll('input.cote[data-k="' + e.target.dataset.k + '"]'));
      var next = same[same.indexOf(e.target) + 1];
      if (next) { next.focus(); next.select(); }
    });
    window.addEventListener('beforeunload', function (e) { if (dirty) e.preventDefault(); });
  }
})();
