/* WHAT THIS FILE DOES: Albums page: the "New album" button. */
(function () {
  'use strict';
  var A = window.LVApp;
  var btn = document.getElementById('newAlbum');
  if (!btn) return;
  btn.addEventListener('click', function () {
    A.prompt('New album', { placeholder: 'Our first trip', ok: 'Create' }).then(function (name) {
      if (!name) return;
      A.api.post('create_album', { name: name }).then(function (r) {
        location.href = 'gallery.php?album=' + r.album.id;
      }).catch(function (e) { A.toast(e.message, 'bad'); });
    });
  });
})();
