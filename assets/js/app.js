/* WHAT THIS FILE DOES: The core JavaScript every page uses: small helpers, popup dialogs, light/dark theme, the offline queue, and service worker setup. */
/* Mochi core: helpers, dialogs, theme, offline queue, service worker. */
(function () {
  'use strict';
  var LV = window.LV || {};
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  /* ---------------- theme ---------------- */
  function hex(h, s, l) {
    s /= 100; l /= 100;
    var a = s * Math.min(l, 1 - l);
    var f = function (n) { var k = (n + h / 30) % 12, c = l - a * Math.max(Math.min(k - 3, 9 - k, 1), -1); return Math.round(255 * c).toString(16).padStart(2, '0'); };
    return '#' + f(0) + f(8) + f(4);
  }
  function paintMeta() {
    var m = document.querySelector('meta[name=theme-color]');
    if (!m) return;
    var h = currentHue();
    m.content = currentTheme() === 'safelight' ? hex(h, 30, 9) : hex(h, 78, 94);
  }
  function setTheme(t) {
    t = t === 'safelight' ? 'safelight' : 'soft';
    try { localStorage.setItem('lv-theme', t); } catch (e) {}
    document.documentElement.dataset.theme = t;
    paintMeta();
  }
  function currentTheme() { return document.documentElement.dataset.theme === 'safelight' ? 'safelight' : 'soft'; }
  /* the colour the person picked (0-360); every theme is tinted by it */
  function setHue(h) {
    h = Math.max(0, Math.min(360, Math.round(+h) || 0));
    try { localStorage.setItem('lv-hue', String(h)); } catch (e) {}
    document.documentElement.style.setProperty('--h', h);
    paintMeta();
  }
  function currentHue() {
    var h = parseInt(document.documentElement.style.getPropertyValue('--h'), 10);
    return h >= 0 && h <= 360 ? h : 340;
  }

  /* ---------------- toast ---------------- */
  function toast(msg, kind, ms) {
    var box = $('#toasts');
    if (!box) return;
    var t = document.createElement('div');
    t.className = 'toast' + (kind === 'bad' ? ' bad' : '');
    t.textContent = msg;
    box.appendChild(t);
    setTimeout(function () { t.style.transition = 'opacity .3s'; t.style.opacity = '0'; setTimeout(function () { t.remove(); }, 320); }, ms || 3200);
  }

  /* ---------------- dialogs ---------------- */
  function makeDialog(title, bodyHTML) {
    var d = document.createElement('dialog');
    d.className = 'lv-dialog';
    var h = document.createElement('h2'); h.textContent = title;
    var f = document.createElement('form'); f.method = 'dialog';
    f.appendChild(h);
    f.insertAdjacentHTML('beforeend', bodyHTML);
    d.appendChild(f);
    document.body.appendChild(d);
    return { d: d, f: f };
  }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

  function prompt(title, o) {
    o = o || {};
    return new Promise(function (resolve) {
      var x = makeDialog(title, '<label class="field"><input type="text" name="v" maxlength="' + (o.max || 120) + '" placeholder="' + esc(o.placeholder || '') + '" value="' + esc(o.value || '') + '" required></label>' +
        '<div class="row"><button type="button" class="btn btn-ghost" data-x>Cancel</button><button class="btn btn-primary" type="submit">' + esc(o.ok || 'Save') + '</button></div>');
      var done = false;
      x.f.addEventListener('submit', function () { done = true; resolve(x.f.v.value.trim() || null); });
      x.d.addEventListener('close', function () { if (!done) resolve(null); x.d.remove(); });
      x.f.querySelector('[data-x]').onclick = function () { x.d.close(); };
      x.d.showModal();
      setTimeout(function () { x.f.v.focus(); x.f.v.select(); }, 30);
    });
  }
  function confirmBox(title, text, o) {
    o = o || {};
    return new Promise(function (resolve) {
      var x = makeDialog(title, (text ? '<p>' + esc(text) + '</p>' : '') +
        '<div class="row"><button type="button" class="btn btn-ghost" data-x>' + esc(o.cancel || 'Cancel') + '</button><button class="btn ' + (o.danger ? 'btn-danger' : 'btn-primary') + '" type="submit">' + esc(o.ok || 'OK') + '</button></div>');
      var done = false;
      x.f.addEventListener('submit', function () { done = true; resolve(true); });
      x.d.addEventListener('close', function () { if (!done) resolve(false); x.d.remove(); });
      x.f.querySelector('[data-x]').onclick = function () { x.d.close(); };
      x.d.showModal();
    });
  }
  /** options: [{value,label}] → resolves the chosen value (string) or null */
  function choose(title, options, o) {
    o = o || {};
    return new Promise(function (resolve) {
      var opts = options.map(function (op) { return '<option value="' + esc(op.value) + '"' + (String(op.value) === String(o.value) ? ' selected' : '') + '>' + esc(op.label) + '</option>'; }).join('');
      var x = makeDialog(title, '<label class="field"><select name="v">' + opts + '</select></label>' +
        '<div class="row"><button type="button" class="btn btn-ghost" data-x>Cancel</button><button class="btn btn-primary" type="submit">' + esc(o.ok || 'Choose') + '</button></div>');
      var done = false;
      x.f.addEventListener('submit', function () { done = true; resolve(x.f.v.value); });
      x.d.addEventListener('close', function () { if (!done) resolve(null); x.d.remove(); });
      x.f.querySelector('[data-x]').onclick = function () { x.d.close(); };
      x.d.showModal();
    });
  }

  /* ---------------- offline queue (IndexedDB) ---------------- */
  var Q = (function () {
    var dbp;
    function open() {
      if (dbp) return dbp;
      dbp = new Promise(function (res, rej) {
        if (!window.indexedDB) return rej(new Error('no idb'));
        var r = indexedDB.open('lovevault', 1);
        r.onupgradeneeded = function () { r.result.createObjectStore('queue', { keyPath: 'id', autoIncrement: true }); };
        r.onsuccess = function () { res(r.result); };
        r.onerror = function () { rej(r.error); };
      });
      return dbp;
    }
    function run(mode, fn) {
      return open().then(function (db) {
        return new Promise(function (res, rej) {
          var t = db.transaction('queue', mode), s = t.objectStore('queue'), req = fn(s);
          t.oncomplete = function () { res(req ? req.result : undefined); };
          t.onerror = function () { rej(t.error); };
          t.onabort = function () { rej(t.error); };
        });
      });
    }
    return {
      add: function (item) { return run('readwrite', function (s) { return s.add(item); }); },
      all: function () { return run('readonly', function (s) { return s.getAll(); }); },
      remove: function (id) { return run('readwrite', function (s) { return s.delete(id); }); },
      count: function () { return run('readonly', function (s) { return s.count(); }).catch(function () { return 0; }); }
    };
  })();

  function updateNet() {
    var pill = $('#netPill'), txt = $('#netText');
    var off = !navigator.onLine;
    Q.count().then(function (n) {
      var qs = $('#queueState'); if (qs) qs.textContent = n === 1 ? '1 change' : n + ' changes';
      if (!pill) return;
      if (off) { pill.hidden = false; txt.textContent = n ? 'Offline · ' + n + ' waiting' : 'Offline'; }
      else if (n) { pill.hidden = false; txt.textContent = 'Syncing ' + n; }
      else pill.hidden = true;
    });
  }

  var flushing = false;
  function flush() {
    if (flushing || !navigator.onLine) return Promise.resolve();
    flushing = true;
    return Q.all().then(function (items) {
      if (!items.length) return;
      return fetch('api.php?action=csrf', { credentials: 'same-origin' }).then(function (r) {
        if (r.status === 401) { toast('Log in again to send what you saved offline.', 'bad', 5000); return null; }
        return r.json();
      }).then(function (j) {
        if (!j || !j.csrf) return;
        LV.csrf = j.csrf;
        var sent = 0;
        var step = function (i) {
          if (i >= items.length) return;
          var it = items[i], req;
          if (it.type === 'upload') {
            var fd = new FormData();
            fd.append('file', it.file, it.name || 'photo.jpg');
            if (it.poster) fd.append('poster', it.poster, 'poster.jpg');
            Object.keys(it.meta || {}).forEach(function (k) { fd.append(k, it.meta[k]); });
            req = fetch('api.php?action=upload', { method: 'POST', headers: { 'X-CSRF-Token': LV.csrf }, body: fd, credentials: 'same-origin' });
          } else {
            req = fetch('api.php?action=' + encodeURIComponent(it.action), { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': LV.csrf }, body: JSON.stringify(it.data || {}), credentials: 'same-origin' });
          }
          return req.then(function (r) {
            if (r.status === 401 || r.status === 403 || r.status >= 500) return; // try again later
            sent++;
            return Q.remove(it.id).then(function () { return step(i + 1); });
          }, function () { /* network dropped: stop, keep the rest */ });
        };
        return step(0).then(function () {
          if (sent) { toast(sent === 1 ? 'Synced 1 saved change.' : 'Synced ' + sent + ' saved changes.'); document.dispatchEvent(new CustomEvent('lv:synced', { detail: { sent: sent } })); }
        });
      });
    }).catch(function () {}).then(function () { flushing = false; updateNet(); });
  }

  /* ---------------- API ---------------- */
  function netError() { var e = new Error('You are offline.'); e.offline = true; return e; }

  function get(action, params) {
    var qs = ['action=' + encodeURIComponent(action)];
    Object.keys(params || {}).forEach(function (k) {
      var v = params[k];
      if (v !== undefined && v !== null && v !== '' && v !== false) qs.push(encodeURIComponent(k) + '=' + encodeURIComponent(v === true ? 1 : v));
    });
    return fetch('api.php?' + qs.join('&'), { credentials: 'same-origin' }).then(function (r) {
      if (r.status === 401) { location.href = 'login.php'; throw new Error('Please log in again.'); }
      return r.json().then(function (j) {
        if (!r.ok) { var e = new Error(j.error || 'Something went wrong.'); e.offline = !!j.offline; throw e; }
        return j;
      }, function () { throw new Error('Unexpected response from the server.'); });
    }, function () { throw netError(); });
  }

  function post(action, data, o) {
    o = o || {};
    var body = JSON.stringify(data || {});
    function enqueue() {
      return Q.add({ type: 'api', action: action, data: data || {}, ts: Date.now() }).then(function () {
        updateNet(); return { queued: true };
      });
    }
    if (o.queue && !navigator.onLine) return enqueue();
    function send(retry) {
      return fetch('api.php?action=' + encodeURIComponent(action), {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': LV.csrf }, body: body
      }).then(function (r) {
        if (r.status === 401) { location.href = 'login.php'; throw new Error('Please log in again.'); }
        return r.json().then(function (j) {
          if (r.status === 403 && !retry) {
            return fetch('api.php?action=csrf', { credentials: 'same-origin' }).then(function (c) { return c.json(); }).then(function (c) { LV.csrf = c.csrf; return send(true); });
          }
          if (!r.ok) throw new Error(j.error || 'Something went wrong.');
          return j;
        });
      }, function () {
        if (o.queue) return enqueue();
        throw netError();
      });
    }
    return send(false);
  }

  /* ---------------- format helpers ---------------- */
  var MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
  function parseDT(s) { // "YYYY-MM-DD HH:MM:SS" as local time
    var m = /^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2}))?/.exec(s || '');
    return m ? new Date(+m[1], +m[2] - 1, +m[3], +(m[4] || 0), +(m[5] || 0)) : null;
  }
  function fmtDate(s) { var d = parseDT(s); return d ? MONTHS[d.getMonth()].slice(0, 3) + ' ' + d.getDate() + ', ' + d.getFullYear() : ''; }
  function fmtDateTime(s) {
    var d = parseDT(s); if (!d) return '';
    var h = d.getHours(), ap = h >= 12 ? 'pm' : 'am'; h = h % 12 || 12;
    return fmtDate(s) + ' · ' + h + ':' + String(d.getMinutes()).padStart(2, '0') + ' ' + ap;
  }
  function toInputDT(s) { var d = parseDT(s); if (!d) return ''; var p = function (n) { return String(n).padStart(2, '0'); }; return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate()) + 'T' + p(d.getHours()) + ':' + p(d.getMinutes()); }
  function monthKey(s) { return (s || '').slice(0, 7); }
  function monthLabel(key) { var p = key.split('-'); return { m: MONTHS[+p[1] - 1] || '', y: p[0] }; }

  /* ---------------- more sheet, theme button ---------------- */
  function initChrome() {
    var more = $('#moreBtn'), sheet = $('#moreSheet'), back = $('#moreBack');
    function toggle(show) { if (!sheet) return; sheet.hidden = !show; back.hidden = !show; }
    if (more) more.addEventListener('click', function () { toggle(sheet.hidden); });
    if (back) back.addEventListener('click', function () { toggle(false); });
    var tb = $('#themeBtn');
    if (tb) tb.addEventListener('click', function () { setTheme(currentTheme() === 'safelight' ? 'soft' : 'safelight'); toggle(false); });
  }

  /* ---------------- service worker ---------------- */
  var secure = location.protocol === 'https:' || location.hostname === 'localhost' || location.hostname === '127.0.0.1';
  var swReg = null;
  function initSW() {
    if (!('serviceWorker' in navigator) || !secure) return Promise.resolve(null);
    return navigator.serviceWorker.register('sw.js').then(function (r) { swReg = r; return r; }, function () { return null; });
  }
  window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); window.__lvInstall = e; document.dispatchEvent(new Event('lv:installable')); });

  /* ---------------- boot ---------------- */
  initChrome();
  updateNet();
  window.addEventListener('online', function () { updateNet(); flush(); });
  window.addEventListener('offline', updateNet);
  if (!$('body.public')) { initSW().then(function () { flush(); }); }

  window.LVApp = {
    $: $, $$: $$, esc: esc, toast: toast, prompt: prompt, confirm: confirmBox, choose: choose,
    api: { get: get, post: post }, queue: Q, flush: flush, updateNet: updateNet,
    setTheme: setTheme, currentTheme: currentTheme, setHue: setHue, currentHue: currentHue, secure: secure, sw: function () { return swReg; },
    fmtDate: fmtDate, fmtDateTime: fmtDateTime, toInputDT: toInputDT, monthKey: monthKey, monthLabel: monthLabel, parseDT: parseDT
  };
})();
