/* WHAT THIS FILE DOES: Photos page: draws the timeline grid, filters, endless scrolling, and selecting many photos. */
/* Photos page: timeline grid, filters, infinite scroll, selection. */
(function () {
  'use strict';
  var A = window.LVApp, LV = window.LV, G = window.GALLERY || {};
  var $ = A.$;
  var ic = function (n, c) { return '<svg class="ic ' + (c || '') + '" aria-hidden="true"><use href="#i-' + n + '"/></svg>'; };

  var tl = $('#timeline'), sentinel = $('#sentinel'), empty = $('#emptyState'), countLine = $('#countLine');
  var state = {
    q: new URLSearchParams(location.search).get('q') || '',
    fav: !!G.fav, both: !!G.both, album: G.album || '', place: G.place || '', month: G.month || ''
  };
  var photos = [], more = false, loading = false, gen = 0, selecting = false, selected = {};
  var densities = ['3', '2', '4', '6'];
  var density = '3';
  try { density = localStorage.getItem('lv-density') || '3'; } catch (e) {}
  tl.dataset.density = density;

  /* ---------- tiles ---------- */
  function tileHTML(p) {
    var b = '';
    if (p.fav) b += '<span class="badge ' + (p.favs >= 2 ? 'both' : 'fav') + '">' + ic('heart', 'filled') + (p.favs >= 2 ? ic('heart', 'filled') : '') + '</span>';
    if (p.notes) b += '<span class="badge">' + ic('comment') + p.notes + '</span>';
    if (p.locked) b += '<span class="badge lock">' + ic('gift') + '</span>';
    var vb = p.video ? '<span style="position:absolute;top:7px;right:7px;width:26px;height:26px;border-radius:50%;background:rgba(0,0,0,.5);color:#fff;display:grid;place-items:center;pointer-events:none">' + ic('play') + '</span>' : '';
    return '<img loading="lazy" decoding="async" alt="' + A.esc(p.caption) + '" src="media.php?id=' + p.id + '&s=thumb">' +
      vb + '<span class="badges">' + b + '</span><span class="tick">' + ic('check') + '</span>';
  }
  function makeTile(p) {
    var t = document.createElement('button');
    t.type = 'button'; t.className = 'tile'; t.dataset.id = p.id;
    t.setAttribute('aria-label', (p.caption || 'Photo') + ', ' + A.fmtDate(p.taken));
    paintTile(t, p);
    var img = t.querySelector('img');
    if (img.complete) img.classList.add('in'); else img.addEventListener('load', function () { img.classList.add('in'); });
    img.addEventListener('error', function () { img.classList.add('in'); });
    return t;
  }
  function paintTile(t, p) {
    t.innerHTML = tileHTML(p);
    t.classList.toggle('has-badge', !!(p.fav || p.notes || p.locked));
    t.classList.toggle('sel', !!selected[p.id]);
    var img = t.querySelector('img');
    if (img) { if (img.complete) img.classList.add('in'); else img.addEventListener('load', function () { img.classList.add('in'); }); }
  }

  var lastKey = null, grid = null;
  function append(list) {
    list.forEach(function (p) {
      var key = A.monthKey(p.taken);
      if (key !== lastKey) {
        lastKey = key;
        var ml = A.monthLabel(key);
        var h = document.createElement('div');
        h.className = 'roll';
        h.innerHTML = '<h2>' + A.esc(ml.m) + '</h2><span>' + A.esc(ml.y) + '</span>';
        tl.appendChild(h);
        grid = document.createElement('div'); grid.className = 'grid'; tl.appendChild(grid);
      }
      grid.appendChild(makeTile(p));
    });
  }
  function renderAll() {
    tl.innerHTML = ''; lastKey = null; grid = null;
    append(photos);
    status();
  }
  function status() {
    var n = photos.length;
    empty.hidden = n > 0 || loading;
    if (!n && !loading) {
      var filtered = state.q || state.fav || state.both || state.place || state.album;
      $('#emptyTitle').textContent = filtered ? 'Nothing matches' : 'No photos yet';
      $('#emptyText').textContent = filtered ? 'Try a different search or clear the filters.' : 'Add your first photos and they will appear here, grouped by month.';
    }
    countLine.textContent = n ? (n + (more ? '+' : '')) + (n === 1 && !more ? ' photo' : ' photos') : (loading ? 'Loading…' : '');
  }

  /* ---------- loading ---------- */
  function params(offset) {
    return { limit: 90, offset: offset, q: state.q, fav: state.fav, both: state.both, album: state.album, place: state.place, month: state.month };
  }
  function load(reset) {
    if (loading) return Promise.resolve([]);
    if (reset) { photos = []; more = false; gen++; tl.innerHTML = ''; lastKey = null; grid = null; }
    loading = true; status();
    var my = gen;
    return A.api.get('photos', params(photos.length)).then(function (r) {
      if (my !== gen) return [];
      loading = false; more = r.more;
      photos = photos.concat(r.photos);
      append(r.photos); status(); watch();
      return r.photos;
    }, function (e) {
      loading = false; status();
      if (e.offline) countLine.textContent = 'Offline. This view has not been saved on this device yet.';
      else A.toast(e.message, 'bad');
      return [];
    });
  }

  var io = null;
  function watch() {
    if (!('IntersectionObserver' in window)) return;
    if (!io) io = new IntersectionObserver(function (en) { if (en[0].isIntersecting && more && !loading) load(false); }, { rootMargin: '900px' });
    io.disconnect(); if (more) io.observe(sentinel);
  }

  /* ---------- filters ---------- */
  function syncURL() {
    var p = new URLSearchParams();
    if (G.album) p.set('album', G.album);
    else if (state.album) p.set('album', state.album);
    if (state.fav) p.set('fav', 1);
    if (state.both) p.set('both', 1);
    if (state.place) p.set('place', state.place);
    if (state.q) p.set('q', state.q);
    var qs = p.toString();
    history.replaceState(history.state, '', location.pathname + (qs ? '?' + qs : ''));
  }
  function applyFilters() { syncURL(); load(true); }

  var qEl = $('#q'), timer;
  if (qEl) qEl.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(function () { state.q = qEl.value.trim(); applyFilters(); }, 320); });
  document.querySelectorAll('.seg [data-f]').forEach(function (b) {
    b.addEventListener('click', function () {
      state.fav = b.dataset.f === 'fav'; state.both = b.dataset.f === 'both';
      document.querySelectorAll('.seg [data-f]').forEach(function (x) { x.classList.toggle('on', x === b); });
      applyFilters();
    });
  });
  var albumSel = $('#albumSel');
  if (albumSel) { albumSel.value = state.album || ''; albumSel.addEventListener('change', function () { state.album = albumSel.value; applyFilters(); }); }
  var placeSel = $('#placeSel');
  if (placeSel) placeSel.addEventListener('change', function () { state.place = placeSel.value; applyFilters(); });
  $('#densityBtn').addEventListener('click', function () {
    density = densities[(densities.indexOf(density) + 1) % densities.length];
    tl.dataset.density = density;
    try { localStorage.setItem('lv-density', density); } catch (e) {}
  });
  if (new URLSearchParams(location.search).get('focus') === 'search' && qEl) setTimeout(function () { qEl.focus(); }, 50);

  /* ---------- viewer ---------- */
  function viewerOpts() {
    return {
      onUpdate: function (p) {
        var t = tl.querySelector('.tile[data-id="' + p.id + '"]'); if (t) paintTile(t, p);
        if (p.album !== undefined && state.album && String(p.album || '') !== String(state.album)) { /* moved out of this album: keep until reload */ }
      },
      onDelete: function (id) {
        photos = photos.filter(function (p) { return p.id !== id; });
        renderAll();
      },
      more: function () { return more && !loading ? load(false) : Promise.resolve([]); }
    };
  }
  function openAt(id) {
    var i = photos.findIndex(function (p) { return p.id === id; });
    if (i < 0) return;
    LVViewer.open(photos, i, viewerOpts());
  }

  /* ---------- selection ---------- */
  var selbar = $('#selbar');
  function selIds() { return Object.keys(selected).map(Number); }
  function setSelecting(on) {
    selecting = on; document.body.classList.toggle('selecting', on);
    selbar.hidden = !on; if (!on) { selected = {}; tl.querySelectorAll('.tile.sel').forEach(function (t) { t.classList.remove('sel'); }); }
    updateSel();
  }
  function updateSel() { var n = selIds().length; $('#selCount').textContent = n === 1 ? '1 selected' : n + ' selected'; }
  function toggleSel(t) {
    var id = +t.dataset.id;
    if (selected[id]) { delete selected[id]; t.classList.remove('sel'); } else { selected[id] = 1; t.classList.add('sel'); }
    updateSel();
  }
  $('#selectBtn').addEventListener('click', function () { setSelecting(!selecting); });
  $('#selCancel').addEventListener('click', function () { setSelecting(false); });
  $('#selFav').addEventListener('click', function () {
    var ids = selIds(); if (!ids.length) return;
    A.api.post('fav_photos', { ids: ids, value: true }, { queue: true }).then(function (r) {
      ids.forEach(function (id) { var p = photos.find(function (x) { return x.id === id; }); if (p && !p.fav) { p.fav = true; p.favs++; var t = tl.querySelector('.tile[data-id="' + id + '"]'); if (t) paintTile(t, p); } });
      A.toast(r.queued ? 'Saved. It will sync when you are back online.' : 'Hearted ' + ids.length + (ids.length === 1 ? ' photo.' : ' photos.'));
      setSelecting(false);
    }).catch(function (e) { A.toast(e.message, 'bad'); });
  });
  $('#selAlbum').addEventListener('click', function () {
    var ids = selIds(); if (!ids.length) return;
    var opts = [{ value: '0', label: 'No album' }].concat((G.albums || []).map(function (a) { return { value: String(a.id), label: a.name }; }));
    A.choose('Move to album', opts, { ok: 'Move' }).then(function (v) {
      if (v === null) return;
      A.api.post('move_photos', { ids: ids, album_id: +v }).then(function () {
        A.toast('Moved ' + ids.length + (ids.length === 1 ? ' photo.' : ' photos.'));
        setSelecting(false); load(true);
      }).catch(function (e) { A.toast(e.message, 'bad'); });
    });
  });
  $('#selDel').addEventListener('click', function () {
    var ids = selIds(); if (!ids.length) return;
    A.confirm('Delete ' + (ids.length === 1 ? 'this photo' : ids.length + ' photos') + '?', 'They will be removed for both of you, including the original files. This cannot be undone.', { ok: 'Delete', danger: true }).then(function (yes) {
      if (!yes) return;
      A.api.post('delete_photos', { ids: ids }).then(function (r) {
        photos = photos.filter(function (p) { return ids.indexOf(p.id) < 0; });
        A.toast('Deleted ' + r.deleted + (r.deleted === 1 ? ' photo.' : ' photos.'));
        setSelecting(false); renderAll();
      }).catch(function (e) { A.toast(e.message, 'bad'); });
    });
  });

  var pressTimer = null, longPressed = false;
  tl.addEventListener('pointerdown', function (e) {
    var t = e.target.closest('.tile'); if (!t) return;
    longPressed = false;
    pressTimer = setTimeout(function () { longPressed = true; if (!selecting) setSelecting(true); toggleSel(t); if (navigator.vibrate) navigator.vibrate(10); }, 480);
  });
  ['pointerup', 'pointerleave', 'pointercancel', 'pointermove'].forEach(function (ev) { tl.addEventListener(ev, function () { clearTimeout(pressTimer); }); });
  tl.addEventListener('contextmenu', function (e) { if (e.target.closest('.tile')) e.preventDefault(); });
  tl.addEventListener('click', function (e) {
    var t = e.target.closest('.tile'); if (!t) return;
    if (longPressed) { longPressed = false; return; }
    if (selecting) toggleSel(t); else openAt(+t.dataset.id);
  });

  /* ---------- album menu ---------- */
  var am = $('#albumMenu');
  if (am) am.addEventListener('click', function () {
    A.choose(G.albumName || 'Album', [{ value: 'rename', label: 'Rename album' }, { value: 'delete', label: 'Delete album (photos are kept)' }], { ok: 'Continue' }).then(function (v) {
      if (v === 'rename') {
        A.prompt('Rename album', { value: G.albumName, ok: 'Save' }).then(function (name) {
          if (!name) return;
          A.api.post('rename_album', { id: G.album, name: name }).then(function () { location.reload(); }).catch(function (e) { A.toast(e.message, 'bad'); });
        });
      } else if (v === 'delete') {
        A.confirm('Delete this album?', 'The photos stay in your library. Only the album is removed.', { ok: 'Delete album', danger: true }).then(function (yes) {
          if (!yes) return;
          A.api.post('delete_album', { id: G.album }).then(function () { location.href = 'albums.php'; }).catch(function (e) { A.toast(e.message, 'bad'); });
        });
      }
    });
  });

  /* ---------- deep link to one photo ---------- */
  var openId = +(new URLSearchParams(location.search).get('open') || 0);
  if (openId) {
    A.api.get('photo', { id: openId }).then(function (r) { LVViewer.open([r.photo], 0, {}); }).catch(function (e) { A.toast(e.message, 'bad'); });
  }

  document.addEventListener('lv:synced', function () { load(true); });
  load(true);
})();
