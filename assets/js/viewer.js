/* WHAT THIS FILE DOES: The full-screen photo viewer: swipe, double-tap to heart, captions, notes, details. */
/* Full-screen photo viewer: swipe, double-tap heart, captions, notes, details. */
(function () {
  'use strict';
  var A = window.LVApp, LV = window.LV;
  var ic = function (n, c) { return '<svg class="ic ' + (c || '') + '" aria-hidden="true"><use href="#i-' + n + '"/></svg>'; };

  var root = null, list = [], idx = 0, opts = {}, albumsCache = null, sheetOpen = false;
  var lastTap = 0, token = 0;

  function cur() { return list[idx]; }
  function src(p, s) { return 'media.php?id=' + p.id + '&s=' + s; }

  function build() {
    root = document.createElement('div');
    root.className = 'viewer';
    root.setAttribute('role', 'dialog');
    root.setAttribute('aria-modal', 'true');
    root.setAttribute('aria-label', 'Photo viewer');
    root.innerHTML =
      '<div class="v-top">' +
        '<button class="icon-btn" data-a="close" aria-label="Close">' + ic('x') + '</button>' +
        '<span class="v-count" aria-live="polite"></span>' +
        '<div class="v-actions">' +
          '<button class="icon-btn v-fav" data-a="fav" aria-label="Heart this photo">' + ic('heart') + '</button>' +
          '<button class="icon-btn" data-a="notes" aria-label="Notes on this photo">' + ic('comment') + '</button>' +
          '<button class="icon-btn" data-a="info" aria-label="Details">' + ic('info') + '</button>' +
        '</div>' +
      '</div>' +
      '<div class="v-stage">' +
        '<button class="v-nav prev" data-a="prev" aria-label="Previous photo">' + ic('left') + '</button>' +
        '<div class="v-track"><img class="v-img" alt="" draggable="false"></div>' +
        '<button class="v-nav next" data-a="next" aria-label="Next photo">' + ic('right') + '</button>' +
        '<div class="v-burst">' + ic('heart') + '</div>' +
      '</div>' +
      '<div class="v-bottom"><p class="v-caption" data-a="info" role="button" tabindex="0"></p><div class="v-meta"></div></div>' +
      '<div class="v-sheet" hidden></div>';
    document.body.appendChild(root);
    root.addEventListener('click', onClick);
    bindTouch(root.querySelector('.v-stage'));
  }

  function open(photos, i, o) {
    list = photos.slice();
    idx = Math.max(0, Math.min(i || 0, list.length - 1));
    opts = o || {};
    if (!list.length) return;
    if (!root) build();
    document.body.style.overflow = 'hidden';
    history.pushState({ lvViewer: true }, '');
    window.addEventListener('popstate', onPop);
    document.addEventListener('keydown', onKey);
    show();
  }

  function close(fromPop) {
    if (!root) return;
    var cv = root.querySelector('.v-vid'); if (cv) { cv.pause(); cv.removeAttribute('src'); cv.load(); }
    root.remove(); root = null; sheetOpen = false;
    document.body.style.overflow = '';
    window.removeEventListener('popstate', onPop);
    document.removeEventListener('keydown', onKey);
    if (!fromPop && history.state && history.state.lvViewer) history.back();
  }
  function onPop() { close(true); }

  function show() {
    var p = cur(); if (!p) return;
    var my = ++token;
    var img = root.querySelector('.v-img');
    img.style.transform = ''; img.style.opacity = '1';
    img.alt = p.caption || '';
    var oldV = root.querySelector('.v-vid');
    if (oldV) { oldV.pause(); oldV.removeAttribute('src'); oldV.load(); oldV.remove(); }
    img.src = src(p, 'thumb'); // already cached from the grid, shows instantly
    var hi = new Image();
    hi.onload = function () { if (my === token && root) img.src = hi.src; };
    hi.src = src(p, 'medium');
    if (p.video) {
      var vid = document.createElement('video');
      vid.className = 'v-vid'; vid.controls = true; vid.playsInline = true; vid.preload = 'metadata';
      vid.poster = src(p, 'medium'); vid.src = src(p, 'full');
      vid.style.cssText = 'position:absolute;inset:0;width:100%;height:100%;object-fit:contain;background:transparent;z-index:1';
      // touches on the player's control bar belong to the player, not to the swipe gesture
      var onCtl = false;
      vid.addEventListener('touchstart', function (e) { var r = vid.getBoundingClientRect(); onCtl = e.touches[0].clientY > r.bottom - 72; if (onCtl) e.stopPropagation(); }, { passive: true });
      ['touchmove', 'touchend'].forEach(function (n) { vid.addEventListener(n, function (e) { if (onCtl) e.stopPropagation(); }, { passive: true }); });
      vid.addEventListener('dblclick', function (e) { e.stopPropagation(); });
      vid.addEventListener('error', function () { A.toast('This video can’t play in this browser. Tap ⓘ and use “Download original”.', 'bad', 6000); });
      root.querySelector('.v-track').appendChild(vid);
    }
    // warm the neighbours
    [idx + 1, idx - 1].forEach(function (j) { if (list[j]) { var n = new Image(); n.src = src(list[j], 'medium'); } });

    root.querySelector('.v-count').textContent = (idx + 1) + ' / ' + list.length;
    root.querySelector('.v-caption').textContent = p.caption || '';
    paintFav();
    var meta = [];
    meta.push('<span>' + A.esc(A.fmtDate(p.taken)) + '</span>');
    if (p.place) meta.push('<span>' + ic('pin') + ' ' + A.esc(p.place) + '</span>');
    if (p.favs >= 2) meta.push('<span class="both">Loved by both</span>');
    if (p.locked) meta.push('<span class="tag-lock">' + ic('gift') + ' Surprise until ' + A.esc(A.fmtDateTime(p.unlock)) + '</span>');
    root.querySelector('.v-meta').innerHTML = meta.join('');
    root.querySelector('.prev').style.visibility = idx > 0 ? '' : 'hidden';
    root.querySelector('.next').style.visibility = idx < list.length - 1 ? '' : 'hidden';
    if (sheetOpen) renderSheet();
    if (idx >= list.length - 3 && opts.more) opts.more().then(function (extra) { if (extra && extra.length && root) { list = list.concat(extra); root.querySelector('.v-count').textContent = (idx + 1) + ' / ' + list.length; root.querySelector('.next').style.visibility = ''; } });
  }

  function paintFav() {
    var p = cur(), b = root.querySelector('.v-fav');
    b.classList.toggle('on', !!p.fav);
    b.setAttribute('aria-pressed', p.fav ? 'true' : 'false');
  }

  function go(d) {
    var n = idx + d;
    if (n < 0 || n >= list.length) return;
    idx = n; show();
  }

  function burst() {
    var b = root.querySelector('.v-burst');
    b.classList.remove('pop'); void b.offsetWidth; b.classList.add('pop');
  }

  function toggleFav(forceOn) {
    var p = cur();
    var val = forceOn ? true : !p.fav;
    if (val === p.fav) { if (forceOn) burst(); return; }
    p.fav = val; p.favs = Math.max(0, (p.favs || 0) + (val ? 1 : -1));
    paintFav(); if (val) burst(); show_meta_only();
    A.api.post('set_fav', { id: p.id, value: val }, { queue: true }).then(function (r) {
      if (r && r.queued) A.toast('Saved. It will sync when you are back online.');
      if (r && typeof r.favs === 'number') { p.favs = r.favs; if (root && cur() === p) show_meta_only(); }
    }).catch(function (e) { p.fav = !val; p.favs += val ? -1 : 1; if (root) { paintFav(); show_meta_only(); } A.toast(e.message, 'bad'); });
    if (opts.onUpdate) opts.onUpdate(p);
  }
  function show_meta_only() {
    var p = cur(); if (!root || !p) return;
    var m = root.querySelector('.v-meta .both');
    var meta = root.querySelector('.v-meta');
    if (p.favs >= 2 && !m) meta.insertAdjacentHTML('beforeend', '<span class="both">Loved by both</span>');
    if (p.favs < 2 && m) m.remove();
  }

  /* ---------------- sheet: details + notes ---------------- */
  function loadAlbums() {
    if (albumsCache) return Promise.resolve(albumsCache);
    if (window.GALLERY && GALLERY.albums) { albumsCache = GALLERY.albums; }
    return A.api.get('albums').then(function (r) { albumsCache = r.albums; return albumsCache; }, function () { return albumsCache || []; });
  }

  function renderSheet(focusNotes) {
    var p = cur(), sh = root.querySelector('.v-sheet');
    sh.hidden = false; sheetOpen = true;
    sh.innerHTML = '<div class="btn-row" style="justify-content:space-between;margin:-4px 0 6px"><h2 class="h2">Details</h2><button class="icon-btn" data-a="sheetclose" aria-label="Close details">' + ic('x') + '</button></div><p class="muted small" data-s="loading">Loading…</p>';
    var my = token;
    Promise.all([loadAlbums(), A.api.get('photo', { id: p.id }).catch(function (e) { return { error: e }; })]).then(function (res) {
      if (!root || my !== token || cur() !== p) return;
      var albums = res[0], d = res[1];
      var notes = d.notes || [];
      var mine = p.by === LV.me.id;
      var albumOpts = '<option value="">No album</option>' + albums.map(function (a) { return '<option value="' + a.id + '"' + (p.album === a.id ? ' selected' : '') + '>' + A.esc(a.name) + '</option>'; }).join('');
      var who = (d.photo && d.photo.by_name) ? 'Added by ' + A.esc(d.photo.by_name) : '';
      var thread = notes.length ? notes.map(function (n) {
        return '<div class="bub ' + (n.mine ? 'mine' : '') + '">' + A.esc(n.body) + '<small>' + A.esc(n.mine ? 'You' : n.name) + ' · ' + A.esc(A.fmtDateTime(n.created_at)) + (n.sealed ? ' · sealed' : '') + '</small></div>';
      }).join('') : '<p class="muted small">No notes on this photo yet.</p>';
      sh.innerHTML =
        '<div class="btn-row" style="justify-content:space-between;align-items:center;margin:-4px 0 6px"><h2 class="h2">Details</h2><button class="icon-btn" data-a="sheetclose" aria-label="Close details">' + ic('x') + '</button></div>' +
        '<p class="muted small">' + who + (d.error ? ' · offline, showing what is saved' : '') + '</p>' +
        '<form data-s="edit">' +
          '<label class="field"><span>Caption</span><textarea name="caption" rows="2" maxlength="500">' + A.esc(p.caption) + '</textarea></label>' +
          '<label class="field"><span>Place</span><input name="place" maxlength="160" value="' + A.esc(p.place) + '"></label>' +
          '<label class="field"><span>Tags</span><input name="tags" maxlength="300" value="' + A.esc(p.tags) + '"></label>' +
          '<label class="field"><span>Date taken</span><input type="datetime-local" name="taken_at" value="' + A.esc(A.toInputDT(p.taken)) + '"></label>' +
          '<label class="field"><span>Album</span><select name="album_id">' + albumOpts + '</select></label>' +
          (mine && LV.partner ? '<label class="field"><span>Hidden from ' + A.esc(LV.partner.name) + ' until <em>(optional)</em></span><input type="datetime-local" name="unlock_at" value="' + A.esc(p.unlock ? A.toInputDT(p.unlock) : '') + '"></label>' : '') +
          '<button class="btn btn-primary btn-block" type="submit">Save changes</button>' +
        '</form>' +
        '<h3 class="h3" id="vnotes">Notes</h3>' +
        '<div class="thread">' + thread + '</div>' +
        '<form class="send-row" data-s="note"><input name="body" maxlength="2000" placeholder="Write a note about this photo…" autocomplete="off"><button class="btn btn-primary" type="submit" aria-label="Send note">' + ic('send') + '</button></form>' +
        '<div class="btn-row" style="margin-top:22px">' +
          '<a class="btn btn-ghost" href="media.php?id=' + p.id + '&dl=1">' + ic('download') + ' Download original</a>' +
          (p.album ? '<button class="btn btn-ghost" type="button" data-a="cover">Use as album cover</button>' : '') +
          '<button class="btn btn-ghost" type="button" data-a="delete" style="color:var(--danger)">' + ic('trash') + ' Delete</button>' +
        '</div>';
      if (focusNotes) { var el = sh.querySelector('#vnotes'); if (el) el.scrollIntoView({ block: 'start' }); }
    });
  }

  function closeSheet() { var sh = root.querySelector('.v-sheet'); sh.hidden = true; sh.innerHTML = ''; sheetOpen = false; }

  function onSubmit(e) {
    var f = e.target, p = cur();
    if (f.dataset.s === 'edit') {
      e.preventDefault();
      var data = { id: p.id, caption: f.caption.value, place: f.place.value, tags: f.tags.value, album_id: f.album_id.value || 0 };
      if (f.taken_at.value) data.taken_at = f.taken_at.value;
      if (f.unlock_at) data.unlock_at = f.unlock_at.value || '';
      A.api.post('update_photo', data, { queue: true }).then(function (r) {
        if (r.photo) { Object.assign(p, r.photo); }
        else { p.caption = data.caption; p.place = data.place; p.tags = data.tags; p.album = data.album_id ? +data.album_id : null; A.toast('Saved. It will sync when you are back online.'); }
        if (r.photo) A.toast('Saved.');
        if (opts.onUpdate) opts.onUpdate(p);
        if (root) { show(); }
      }).catch(function (er) { A.toast(er.message, 'bad'); });
    }
    if (f.dataset.s === 'note') {
      e.preventDefault();
      var body = f.body.value.trim(); if (!body) return;
      A.api.post('add_note', { photo_id: p.id, body: body }, { queue: true }).then(function (r) {
        f.body.value = '';
        p.notes = (p.notes || 0) + 1;
        if (r.queued) A.toast('Saved. It will send when you are back online.');
        if (opts.onUpdate) opts.onUpdate(p);
        if (root && !r.queued) renderSheet(true);
      }).catch(function (er) { A.toast(er.message, 'bad'); });
    }
  }

  function doDelete() {
    var p = cur();
    A.confirm('Delete this photo?', 'It will be removed for both of you, including the original file. This cannot be undone.', { ok: 'Delete photo', danger: true }).then(function (yes) {
      if (!yes) return;
      A.api.post('delete_photos', { ids: [p.id] }).then(function () {
        list.splice(idx, 1);
        if (opts.onDelete) opts.onDelete(p.id);
        A.toast('Photo deleted.');
        if (!list.length) { close(); return; }
        if (idx >= list.length) idx = list.length - 1;
        closeSheet(); show();
      }).catch(function (er) { A.toast(er.message, 'bad'); });
    });
  }

  function onClick(e) {
    var t = e.target.closest('[data-a]');
    if (!t) return;
    var a = t.dataset.a;
    if (a === 'close') close();
    else if (a === 'prev') go(-1);
    else if (a === 'next') go(1);
    else if (a === 'fav') toggleFav();
    else if (a === 'info') renderSheet();
    else if (a === 'notes') renderSheet(true);
    else if (a === 'sheetclose') closeSheet();
    else if (a === 'delete') doDelete();
    else if (a === 'cover') { var p = cur(); A.api.post('set_cover', { album_id: p.album, photo_id: p.id }).then(function () { A.toast('Album cover updated.'); }).catch(function (er) { A.toast(er.message, 'bad'); }); }
  }
  document.addEventListener('submit', function (e) { if (root && root.contains(e.target)) onSubmit(e); });

  function onKey(e) {
    if (!root) return;
    var typing = /INPUT|TEXTAREA|SELECT/.test((document.activeElement || {}).tagName || '');
    if (e.key === 'Escape') { if (sheetOpen) closeSheet(); else close(); }
    else if (typing) return;
    else if (e.key === 'ArrowLeft') go(-1);
    else if (e.key === 'ArrowRight') go(1);
    else if (e.key === 'f' || e.key === 'h') toggleFav();
  }

  /* ---------------- touch: swipe, double-tap ---------------- */
  function bindTouch(stage) {
    var sx = 0, sy = 0, dx = 0, dy = 0, mode = null, moved = false, startT = 0;
    var track = stage.querySelector('.v-track');
    stage.addEventListener('touchstart', function (e) {
      if (e.touches.length !== 1) { mode = null; return; }
      sx = e.touches[0].clientX; sy = e.touches[0].clientY; dx = dy = 0; mode = null; moved = false; startT = Date.now();
      track.style.transition = 'none';
    }, { passive: true });
    stage.addEventListener('touchmove', function (e) {
      if (e.touches.length !== 1) return;
      dx = e.touches[0].clientX - sx; dy = e.touches[0].clientY - sy;
      if (!mode && (Math.abs(dx) > 8 || Math.abs(dy) > 8)) mode = Math.abs(dx) > Math.abs(dy) ? 'h' : 'v';
      if (mode) moved = true;
      if (mode === 'h') {
        var edge = (dx > 0 && idx === 0) || (dx < 0 && idx === list.length - 1);
        track.style.transform = 'translateX(' + (edge ? dx / 4 : dx) + 'px)';
      } else if (mode === 'v' && dy > 0) {
        track.style.transform = 'translateY(' + dy + 'px) scale(' + (1 - Math.min(dy, 300) / 1400) + ')';
        root.style.background = 'rgba(9,5,8,' + (0.97 - Math.min(dy, 300) / 420) + ')';
      }
    }, { passive: true });
    stage.addEventListener('touchend', function () {
      track.style.transition = 'transform .22s ease';
      root.style.background = '';
      if (mode === 'h' && Math.abs(dx) > 70) {
        var d = dx < 0 ? 1 : -1;
        if ((d === 1 && idx < list.length - 1) || (d === -1 && idx > 0)) {
          track.style.transform = 'translateX(' + (dx < 0 ? -100 : 100) + 'px)'; track.style.opacity = '0';
          setTimeout(function () { track.style.transition = 'none'; track.style.transform = ''; track.style.opacity = ''; go(d); }, 90);
          return;
        }
      }
      if (mode === 'v' && dy > 110) { close(); return; }
      track.style.transform = '';
      if (!moved && Date.now() - startT < 300) { // a tap
        var now = Date.now();
        if (now - lastTap < 320) { toggleFav(true); lastTap = 0; } else lastTap = now;
      }
    });
    stage.addEventListener('dblclick', function (e) { if (e.target.closest('.v-nav')) return; toggleFav(true); });
  }

  window.LVViewer = { open: open, close: close };
})();
