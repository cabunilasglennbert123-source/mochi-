/* WHAT THIS FILE DOES: Notes page: the form, and the "seal until a date" option. */
(function () {
  'use strict';
  var A = window.LVApp;
  var form = document.getElementById('composeForm');
  var sealOn = document.getElementById('sealOn'), sealAt = document.getElementById('sealAt'), sealHint = document.getElementById('sealHint');

  function pad(n) { return String(n).padStart(2, '0'); }
  function localISO(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes()); }

  sealOn.addEventListener('change', function () {
    sealAt.hidden = !sealOn.checked; sealHint.hidden = !sealOn.checked;
    if (sealOn.checked) {
      var min = new Date(Date.now() + 60000); sealAt.min = localISO(min);
      if (!sealAt.value) { var d = new Date(); d.setDate(d.getDate() + 1); d.setHours(8, 0, 0, 0); sealAt.value = localISO(d); }
      sealAt.focus();
    }
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var body = document.getElementById('noteBody').value.trim();
    if (!body) return;
    var data = { body: body };
    if (sealOn.checked) {
      if (!sealAt.value || new Date(sealAt.value).getTime() <= Date.now()) { A.toast('Pick a time in the future to seal the note.', 'bad'); return; }
      data.unlock_at = sealAt.value;
    }
    var btn = form.querySelector('button[type=submit]'); btn.disabled = true;
    A.api.post('add_note', data, { queue: true }).then(function (r) {
      if (r.queued) { A.toast('Saved. It will send when you are back online.'); btn.disabled = false; form.reset(); sealAt.hidden = true; sealHint.hidden = true; }
      else location.reload();
    }).catch(function (er) { btn.disabled = false; A.toast(er.message, 'bad'); });
  });

  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-del]'); if (!b) return;
    A.confirm('Delete this note?', 'It will be removed for both of you.', { ok: 'Delete', danger: true }).then(function (yes) {
      if (!yes) return;
      A.api.post('delete_note', { id: +b.dataset.del }).then(function () {
        var n = document.getElementById('n' + b.dataset.del); if (n) n.remove();
      }).catch(function (er) { A.toast(er.message, 'bad'); });
    });
  });

  // Live countdowns on sealed notes
  var cds = Array.prototype.slice.call(document.querySelectorAll('.countdown[data-ts]'));
  function tick() {
    var now = Date.now() / 1000, reload = false;
    cds.forEach(function (c) {
      var s = Math.round(+c.dataset.ts - now);
      if (s <= 0) { c.textContent = 'Opening…'; reload = true; return; }
      var d = Math.floor(s / 86400), h = Math.floor(s % 86400 / 3600), m = Math.floor(s % 3600 / 60), sec = s % 60;
      c.textContent = (d ? d + 'd ' : '') + (d || h ? h + 'h ' : '') + m + 'm' + (d ? '' : ' ' + sec + 's');
    });
    if (reload) setTimeout(function () { location.reload(); }, 1200);
  }
  if (cds.length) { tick(); setInterval(tick, 1000); }
})();
