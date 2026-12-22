/* WHAT THIS FILE DOES: Settings page: theme buttons and the other settings actions. */
(function () {
  'use strict';
  var A = window.LVApp;
  var $ = A.$;

  /* theme */
  function paintThemes() {
    var t = A.currentTheme();
    A.$$('.theme-opt').forEach(function (b) { b.classList.toggle('on', b.dataset.theme === t); b.setAttribute('aria-pressed', b.dataset.theme === t ? 'true' : 'false'); });
  }
  A.$$('.theme-opt').forEach(function (b) { b.addEventListener('click', function () { A.setTheme(b.dataset.theme); paintThemes(); }); });
  paintThemes();

  /* offline support status */
  var swState = $('#swState');
  function showSW() {
    if (!('serviceWorker' in navigator)) { swState.textContent = 'Not supported here'; return; }
    if (!A.secure) { swState.textContent = 'Needs https'; $('#httpsHint').hidden = false; return; }
    navigator.serviceWorker.getRegistration().then(function (r) {
      swState.textContent = r && (r.active || r.waiting) ? 'On' : 'Starting…';
      if (!(r && r.active)) setTimeout(showSW, 1200);
    });
  }
  showSW();
  A.updateNet();

  /* install */
  var inst = $('#installBtn');
  function offerInstall() { if (window.__lvInstall) inst.hidden = false; }
  offerInstall();
  document.addEventListener('lv:installable', offerInstall);
  inst.addEventListener('click', function () {
    var p = window.__lvInstall; if (!p) return;
    p.prompt(); p.userChoice.then(function () { window.__lvInstall = null; inst.hidden = true; });
  });
  var ua = navigator.userAgent;
  var ios = /iPad|iPhone|iPod/.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  var standalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone;
  if (ios && !standalone) $('#iosHint').hidden = false;

  /* save hearts for offline */
  var msg = $('#offlineMsg');
  $('#offlineFavs').addEventListener('click', function () {
    var btn = this;
    if (!A.secure || !('serviceWorker' in navigator)) { msg.textContent = 'Offline copies need a secure (https) address.'; return; }
    if (!navigator.onLine) { msg.textContent = 'Connect to the internet first.'; return; }
    btn.disabled = true; msg.textContent = 'Finding your hearts…';
    var all = [];
    (function page(off) {
      return A.api.get('photos', { fav: 1, limit: 300, offset: off }).then(function (r) {
        all = all.concat(r.photos);
        return r.more ? page(off + 300) : all;
      });
    })(0).then(function (photos) {
      if (!photos.length) { msg.textContent = 'You have not hearted any photos yet.'; btn.disabled = false; return; }
      var done = 0, pos = 0;
      function next() {
        if (pos >= photos.length) return Promise.resolve();
        var p = photos[pos++];
        return fetch('media.php?id=' + p.id + '&s=medium', { credentials: 'same-origin' })
          .then(function () { return fetch('media.php?id=' + p.id + '&s=thumb', { credentials: 'same-origin' }); })
          .catch(function () {})
          .then(function () { done++; msg.textContent = 'Saved ' + done + ' of ' + photos.length + '…'; })
          .then(next);
      }
      return Promise.all([next(), next(), next()]).then(function () {
        // keep the list itself and the page too
        return fetch('gallery.php?fav=1', { credentials: 'same-origin' }).then(function () { return A.api.get('photos', { fav: 1, limit: 90, offset: 0 }); }).catch(function () {});
      }).then(function () { msg.textContent = 'Done. ' + photos.length + (photos.length === 1 ? ' photo is' : ' photos are') + ' ready offline.'; btn.disabled = false; });
    }).catch(function (e) { msg.textContent = e.message; btn.disabled = false; });
  });

  /* clear */
  $('#clearCache').addEventListener('click', function () {
    A.confirm('Clear offline copies?', 'Photos and pages saved on this device are removed. Anything still waiting to sync is kept.', { ok: 'Clear' }).then(function (yes) {
      if (!yes) return;
      var swr = A.sw();
      if (swr && swr.active) swr.active.postMessage({ type: 'clear' });
      if (window.caches) caches.keys().then(function (ks) { return Promise.all(ks.filter(function (k) { return k.indexOf('lv-') === 0; }).map(function (k) { return caches.delete(k); })); }).then(function () { msg.textContent = 'Offline copies cleared.'; });
    });
  });
})();
