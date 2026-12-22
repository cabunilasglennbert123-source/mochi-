/* WHAT THIS FILE DOES: Upload page: preview chosen files and upload them one by one with a progress bar. */
/* Upload page: pick, preview, upload one by one with progress, keep working offline. */
(function () {
  'use strict';
  var A = window.LVApp, LV = window.LV, U = window.UPLOAD || {};
  var $ = A.$;
  var ic = function (n) { return '<svg class="ic" aria-hidden="true"><use href="#i-' + n + '"/></svg>'; };

  var input = $('#fileInput'), drop = $('#drop'), queueEl = $('#queue'), grid = $('#queueGrid');
  var startBtn = $('#startBtn'), hint = $('#uploadHint'), title = $('#queueTitle');
  var items = [], uid = 0, busy = false;
  var MAX_FILES = 300;

  /* ---------- picking files ---------- */
  function isImage(f) { return /^image\/(jpeg|png|webp|gif)$/.test(f.type) || /\.(jpe?g|png|webp|gif)$/i.test(f.name); }
  function isVideo(f) { return /^video\//.test(f.type) || /\.(mp4|m4v|mov|webm|3gp)$/i.test(f.name); }
  function isHeic(f) { return /heic|heif/i.test(f.type) || /\.(heic|heif)$/i.test(f.name); }

  function addFiles(files) {
    var skippedHeic = 0, skipped = 0;
    Array.prototype.forEach.call(files, function (f) {
      if (items.length >= MAX_FILES) { skipped++; return; }
      if (isHeic(f)) { skippedHeic++; return; }
      if (!isImage(f) && !isVideo(f)) { skipped++; return; }
      var it = { id: ++uid, file: f, state: 'ready', el: null };
      items.push(it); renderItem(it);
    });
    if (skippedHeic) { $('#heicNote').hidden = false; A.toast(skippedHeic + ' HEIC photo' + (skippedHeic > 1 ? 's' : '') + ' skipped. See the note below.', 'bad', 5000); }
    else if (skipped) A.toast(skipped + ' file' + (skipped > 1 ? 's' : '') + ' skipped (not a supported photo or video).', 'bad');
    refresh();
  }

  /* a still frame from a video: used as its thumbnail and cover */
  function videoPoster(file) {
    return new Promise(function (resolve) {
      var v = document.createElement('video'), url = URL.createObjectURL(file), done = false;
      function fin(b) { if (done) return; done = true; clearTimeout(to); try { URL.revokeObjectURL(url); } catch (e) {} v.removeAttribute('src'); resolve(b || null); }
      var to = setTimeout(function () { fin(null); }, 10000);
      v.muted = true; v.playsInline = true; v.preload = 'metadata';
      v.onloadedmetadata = function () { try { v.currentTime = Math.min(1, (v.duration || 2) / 10); } catch (e) { fin(null); } };
      v.onseeked = function () {
        try {
          if (!v.videoWidth) return fin(null);
          var s = Math.min(1, 1280 / Math.max(v.videoWidth, v.videoHeight));
          var c = document.createElement('canvas'); c.width = Math.round(v.videoWidth * s); c.height = Math.round(v.videoHeight * s);
          c.getContext('2d').drawImage(v, 0, 0, c.width, c.height);
          c.toBlob(function (b) { fin(b); }, 'image/jpeg', .82);
        } catch (e) { fin(null); }
      };
      v.onerror = function () { fin(null); };
      v.src = url; v.load();
    });
  }

  function thumbURL(file) {
    if (window.createImageBitmap) {
      return createImageBitmap(file, { resizeWidth: 220, resizeQuality: 'low' }).then(function (bmp) {
        var c = document.createElement('canvas'); c.width = bmp.width; c.height = bmp.height;
        c.getContext('2d').drawImage(bmp, 0, 0); if (bmp.close) bmp.close();
        return new Promise(function (res) { c.toBlob(function (b) { res(URL.createObjectURL(b)); }, 'image/jpeg', .7); });
      }).catch(function () { return URL.createObjectURL(file); });
    }
    return Promise.resolve(URL.createObjectURL(file));
  }

  function renderItem(it) {
    var d = document.createElement('div');
    d.className = 'q-item'; it.el = d;
    d.innerHTML = '<img alt="" src="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==">' +
      '<button type="button" class="q-x" aria-label="Remove photo">' + ic('x') + '</button><i class="q-bar"></i><span class="q-state" hidden></span>';
    d.querySelector('.q-x').addEventListener('click', function () {
      if (busy) return;
      items = items.filter(function (x) { return x !== it; }); d.remove(); refresh();
    });
    grid.appendChild(d);
    if (isVideo(it.file)) {
      it.video = true;
      var pl = document.createElement('i'); pl.className = 'q-play'; pl.innerHTML = ic('play');
      pl.style.cssText = 'position:absolute;left:6px;top:6px;width:24px;height:24px;border-radius:50%;background:rgba(0,0,0,.5);color:#fff;display:grid;place-items:center;pointer-events:none';
      d.appendChild(pl);
      it.posterP = videoPoster(it.file).then(function (b) {
        it.poster = b;
        if (b) { var im = d.querySelector('img'); im.src = URL.createObjectURL(b); }
        else if (!window.__lvVidWarn) { window.__lvVidWarn = 1; A.toast('This video format has no preview here, so it may not play in every browser. MP4 (H.264) always works.', 'bad', 7000); }
        return b;
      });
      return;
    }
    thumbURL(it.file).then(function (u) { var im = d.querySelector('img'); im.src = u; im.onload = function () { if (u.indexOf('blob:') === 0) setTimeout(function () { URL.revokeObjectURL(u); }, 3000); }; });
  }

  function setState(it, state, text) {
    it.state = state;
    var s = it.el.querySelector('.q-state');
    it.el.classList.remove('done', 'bad', 'dup', 'wait');
    if (state !== 'ready' && state !== 'up') it.el.classList.add(state);
    s.hidden = !text; s.textContent = text || '';
  }

  function refresh() {
    var n = items.filter(function (i) { return i.state === 'ready'; }).length;
    queueEl.hidden = !items.length;
    title.textContent = items.length === 1 ? '1 file' : items.length + ' files';
    startBtn.disabled = busy || !n;
    hint.textContent = busy ? 'Uploading… keep this page open.' : (n ? (navigator.onLine ? 'Ready when you are.' : 'You are offline. Photos will be saved on this device and uploaded when you are back online.') : 'Choose some photos or videos to begin.');
  }

  input.addEventListener('change', function () { addFiles(input.files); input.value = ''; });
  ['dragenter', 'dragover'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('over'); }); });
  ['dragleave', 'drop'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('over'); }); });
  drop.addEventListener('drop', function (e) { if (e.dataTransfer && e.dataTransfer.files) addFiles(e.dataTransfer.files); });
  $('#clearQueue').addEventListener('click', function () { if (busy) return; items = []; grid.innerHTML = ''; refresh(); });
  window.addEventListener('online', refresh); window.addEventListener('offline', refresh);

  /* ---------- options ---------- */
  var albumSel = $('#optAlbum');
  $('#optNewAlbum').addEventListener('click', function () {
    A.prompt('New album', { placeholder: 'Our first trip', ok: 'Create' }).then(function (name) {
      if (!name) return;
      A.api.post('create_album', { name: name }).then(function (r) {
        var o = document.createElement('option'); o.value = r.album.id; o.textContent = r.album.name; albumSel.appendChild(o); albumSel.value = r.album.id;
      }).catch(function (e) { A.toast(e.message, 'bad'); });
    });
  });
  var sealOn = $('#optSealOn'), sealAt = $('#optSealAt'), sealHint = $('#optSealHint');
  function pad(n) { return String(n).padStart(2, '0'); }
  function localISO(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes()); }
  if (sealOn) sealOn.addEventListener('change', function () {
    sealAt.hidden = !sealOn.checked; sealHint.hidden = !sealOn.checked;
    if (sealOn.checked) { sealAt.min = localISO(new Date(Date.now() + 60000)); if (!sealAt.value) { var d = new Date(); d.setDate(d.getDate() + 1); d.setHours(8, 0, 0, 0); sealAt.value = localISO(d); } }
  });

  function meta(file) {
    var m = {
      caption: $('#optCaption').value.trim(), place: $('#optPlace').value.trim(), tags: $('#optTags').value.trim(),
      album_id: albumSel.value || '', last_modified: String(file.lastModified || '')
    };
    var d = $('#optDate').value; if (d) m.taken_at = d + ' 12:00:00';
    if (sealOn && sealOn.checked && sealAt.value) m.unlock_at = sealAt.value;
    return m;
  }

  /* ---------- shrinking photos that exceed the server limit ---------- */
  function shrink(file) {
    var limit = U.maxBytes || 0;
    if (!limit || file.size <= limit * 0.97 || !window.createImageBitmap || file.type === 'image/gif') return Promise.resolve(file);
    var tries = [[3600, .88], [2800, .82], [2000, .78]];
    function attempt(i) {
      return createImageBitmap(file, { imageOrientation: 'from-image' }).then(function (bmp) {
        var s = Math.min(1, tries[i][0] / Math.max(bmp.width, bmp.height));
        var c = document.createElement('canvas'); c.width = Math.round(bmp.width * s); c.height = Math.round(bmp.height * s);
        c.getContext('2d').drawImage(bmp, 0, 0, c.width, c.height); if (bmp.close) bmp.close();
        return new Promise(function (res) { c.toBlob(res, 'image/jpeg', tries[i][1]); });
      }).then(function (blob) {
        if (blob && blob.size <= limit * 0.97) return new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg', lastModified: file.lastModified });
        return i + 1 < tries.length ? attempt(i + 1) : file;
      });
    }
    return attempt(0).catch(function () { return file; });
  }

  /* ---------- sending ---------- */
  function sendOne(it) {
    if (it.video && U.maxBytes && it.file.size > U.maxBytes) {
      return Promise.resolve({ status: 413, json: { error: 'Video is bigger than the server limit (' + Math.floor(U.maxBytes / 1048576) + ' MB).' }, file: it.file, meta: {} });
    }
    return Promise.all([it.video ? it.file : shrink(it.file), it.video ? (it.posterP || Promise.resolve(null)) : null]).then(function (pair) {
      var file = pair[0], poster = pair[1];
      var m = meta(it.file);
      return new Promise(function (resolve) {
        if (!navigator.onLine) return resolve({ net: true, file: file, meta: m, poster: poster });
        var fd = new FormData();
        fd.append('file', file, file.name);
        if (poster) fd.append('poster', poster, 'poster.jpg');
        Object.keys(m).forEach(function (k) { fd.append(k, m[k]); });
        var xhr = new XMLHttpRequest();
        xhr.open('POST', 'api.php?action=upload');
        xhr.setRequestHeader('X-CSRF-Token', LV.csrf);
        xhr.upload.onprogress = function (e) { if (e.lengthComputable) it.el.querySelector('.q-bar').style.width = Math.round(e.loaded / e.total * 100) + '%'; };
        xhr.onload = function () {
          var j = {}; try { j = JSON.parse(xhr.responseText); } catch (e) {}
          if (xhr.status === 401) { location.href = 'login.php'; return; }
          resolve({ status: xhr.status, json: j, file: file, meta: m });
        };
        xhr.onerror = function () { resolve({ net: true, file: file, meta: m, poster: poster }); };
        xhr.send(fd);
      });
    });
  }

  var summary = { added: 0, dup: 0, bad: 0, wait: 0 };
  function run() {
    var todo = items.filter(function (i) { return i.state === 'ready'; });
    if (!todo.length) return;
    busy = true; refresh(); startBtn.disabled = true;
    summary = { added: 0, dup: 0, bad: 0, wait: 0 };
    var pos = 0;
    function worker() {
      if (pos >= todo.length) return Promise.resolve();
      var it = todo[pos++];
      setState(it, 'up', 'Uploading'); it.el.querySelector('.q-state').hidden = false;
      return sendOne(it).then(function (r) {
        if (r.net) {
          return A.queue.add({ type: 'upload', file: r.file, poster: r.poster || null, name: r.file.name, meta: r.meta, ts: Date.now() }).then(function () {
            summary.wait++; setState(it, 'wait', 'Saved here'); A.updateNet();
          }, function () { summary.bad++; setState(it, 'bad', 'Could not save'); });
        }
        if (r.status >= 200 && r.status < 300 && r.json && r.json.ok) {
          if (r.json.duplicate) { summary.dup++; setState(it, 'dup', 'Already added'); }
          else { summary.added++; setState(it, 'done', 'Added'); }
        } else {
          summary.bad++; setState(it, 'bad', (r.json && r.json.error) ? short(r.json.error) : 'Failed');
          it.el.title = (r.json && r.json.error) || 'Upload failed';
        }
        it.el.querySelector('.q-bar').style.width = '100%';
      }).then(worker);
    }
    Promise.all([worker(), worker()]).then(finish);
  }
  function short(s) { return s.length > 26 ? s.slice(0, 24) + '…' : s; }

  function finish() {
    busy = false; refresh();
    var parts = [];
    if (summary.added) parts.push(summary.added + (summary.added === 1 ? ' file added' : ' files added'));
    if (summary.dup) parts.push(summary.dup + ' already in your library');
    if (summary.wait) parts.push(summary.wait + ' saved on this device, will upload when you are back online');
    if (summary.bad) parts.push(summary.bad + ' could not be added (tap a photo to see why)');
    $('#doneTitle').textContent = summary.bad && !summary.added && !summary.wait ? 'Nothing was added' : (summary.wait && !summary.added ? 'Saved for later' : 'All saved');
    $('#doneText').textContent = parts.join(' · ') + '.';
    $('#done').hidden = false;
    $('#done').scrollIntoView({ behavior: 'smooth', block: 'center' });
  }

  startBtn.addEventListener('click', run);
  $('#moreBtn2').addEventListener('click', function () {
    items = items.filter(function (i) { if (i.state !== 'ready') { i.el.remove(); return false; } return true; });
    $('#done').hidden = true; refresh(); window.scrollTo({ top: 0, behavior: 'smooth' });
  });
  window.addEventListener('beforeunload', function (e) { if (busy) { e.preventDefault(); e.returnValue = ''; } });

  // Show anything still waiting from an earlier offline session
  A.queue.all().then(function (all) {
    var n = all.filter(function (x) { return x.type === 'upload'; }).length;
    if (n) { var p = document.createElement('p'); p.className = 'muted small'; p.textContent = n + (n === 1 ? ' photo is' : ' photos are') + ' waiting on this device and will upload when you are online.'; drop.parentNode.insertBefore(p, drop.nextSibling); }
  }).catch(function () {});
  refresh();
})();
