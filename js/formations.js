/* GPE · modales des parcours et des certificats (pages Formations). Lien direct : page.html#p3 ou #000000 */
(function () {
 function init() {
  var modal = document.getElementById('foModal');
  if (!modal) return;
  var box = modal.querySelector('.fo-modal-box');
  var content = modal.querySelector('.fo-modal-content');
  var lastFocus = null, current = null;

  function open(id, push) {
    var tpl = document.getElementById('tpl-' + id);
    if (!tpl) return false;
    lastFocus = document.activeElement;
    content.innerHTML = '';
    content.appendChild(tpl.content.cloneNode(true));
    modal.hidden = false;
    document.body.classList.add('fo-modal-lock');
    requestAnimationFrame(function () { modal.classList.add('open'); });
    box.scrollTop = 0;
    box.focus();
    current = id;
    if (push !== false && history.replaceState) history.replaceState(null, '', '#' + id);
    return true;
  }
  function close() {
    if (!current) return;
    modal.classList.remove('open');
    document.body.classList.remove('fo-modal-lock');
    setTimeout(function () { modal.hidden = true; content.innerHTML = ''; }, 220);
    if (history.replaceState) history.replaceState(null, '', location.pathname + location.search);
    current = null;
    if (lastFocus && lastFocus.focus) lastFocus.focus();
  }

  document.addEventListener('click', function (e) {
    var t = e.target.closest('.fo-modal-trigger');
    if (t) { e.preventDefault(); open(t.dataset.modal); }
  });
  modal.querySelector('.fo-modal-close').addEventListener('click', close);
  modal.addEventListener('click', function (e) { if (e.target === modal) close(); });
  document.addEventListener('keydown', function (e) {
    if (!current) return;
    if (e.key === 'Escape') { close(); return; }
    if (e.key === 'Tab') {
      var f = box.querySelectorAll('a[href], button:not([disabled])');
      if (!f.length) return;
      var first = f[0], last = f[f.length - 1];
      if (e.shiftKey && (document.activeElement === first || document.activeElement === box)) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }
  });
  var h = location.hash.slice(1);
  if (/^[pc]\d+$/.test(h)) open(h, false);
 }
 if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
