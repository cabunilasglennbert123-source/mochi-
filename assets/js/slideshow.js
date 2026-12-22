/* WHAT THIS FILE DOES: Slideshow page: fading photos, shuffle, music, and keeping the screen awake. */
/* Slideshow: Ken Burns crossfade, shuffle, your own music, screen stays awake. */
(function () {
  'use strict';
  var A = window.LVApp;
  var $ = A.$;
  var show = $('#show'), setup = $('#setup'), stage = $('#stage'), layers = [$('#layerA'), $('#layerB')];
  var cap = $('#showCap'), bar = $('#showBar'), audio = $('#audio');
  var list = [], i = 0, active = 0, playing = true, secs = 6, timer = null, started = 0, uiTimer = null, wake = null, kb = 0;

  var vid = document.createElement('video'), musicWasOn = false, vidErr = 0;
  vid.playsInline = true; vid.hidden = true; vid.preload = 'auto';
  vid.style.cssText = 'position:absolute;inset:0;width:100%;height:100%;object-fit:contain;background:#000;z-index:2';
  stage.insertBefore(vid, stage.firstChild);
  function stopVideo() {
    if (vid.hidden) return;
    vid.pause(); vid.onended = vid.onerror = vid.onplaying = null; vid.removeAttribute('src'); vid.load(); vid.hidden = true;
    if (musicWasOn && audio.src) audio.play().catch(function () {});
    musicWasOn = false;
  }
  function playVideo(p) {
    clearTimeout(timer); cancelAnimationFrame(schedule.raf); bar.style.width = '0%';
    if (!audio.paused) { musicWasOn = true; audio.pause(); }
    vid.hidden = false; vid.controls = false;
    vid.onended = function () { if (playing) go(1); };
    vid.onerror = function () { if (++vidErr > 5) { vidErr = 0; setPlaying(false); A.toast('These videos can’t play in this browser.', 'bad'); return; } go(1); };
    vid.onplaying = function () { vidErr = 0; };
    vid.src = 'media.php?id=' + p.id + '&s=full';
    caption(p);
    var pr = vid.play();
    if (pr && pr.catch) pr.catch(function () { vid.controls = true; }); // browser wants a tap first
  }

  var musicFile = $('#musicFile');
  musicFile.addEventListener('change', function () {
    if (musicFile.files[0]) { if (audio.dataset.url) URL.revokeObjectURL(audio.dataset.url); audio.dataset.url = URL.createObjectURL(musicFile.files[0]); audio.src = audio.dataset.url; }
  });

  function shuffle(a) { for (var k = a.length - 1; k > 0; k--) { var j = Math.floor(Math.random() * (k + 1)); var t = a[k]; a[k] = a[j]; a[j] = t; } return a; }

  function fetchAll(src) {
    var p = { limit: 600 };
    if (src === 'favorites') p.fav = 1;
    else if (src === 'both') p.both = 1;
    else if (src.indexOf('album:') === 0) p.album = src.slice(6);
    var out = [];
    function page(offset) {
      p.offset = offset;
      return A.api.get('photos', p).then(function (r) {
        out = out.concat(r.photos);
        return r.more && out.length < 3000 ? page(offset + 600) : out;
      });
    }
    return page(0);
  }

  $('#goBtn').addEventListener('click', function () {
    var btn = this; btn.disabled = true; $('#setupMsg').textContent = 'Loading photos and videos…';
    var src = $('#srcSel').value; secs = +$('#secSel').value || 6;
    var order = $('#orderSel').value;
    fetchAll(src).then(function (all) {
      if (!all.length) { $('#setupMsg').textContent = 'No photos to show here yet.'; btn.disabled = false; return; }
      all = all.filter(function (p) { return !p.locked || true; });
      if (order === 'shuffle') list = shuffle(all.slice());
      else if (order === 'old') list = all.slice().reverse();
      else list = all.slice();
      begin();
    }).catch(function (e) { $('#setupMsg').textContent = e.offline ? 'You are offline, and this selection is not saved on this device.' : e.message; btn.disabled = false; });
  });

  function begin() {
    setup.hidden = true; stage.hidden = false; show.dataset.state = 'play';
    stage.style.setProperty('--dur', (secs + 2) + 's');
    i = 0; active = 0; playing = true;
    if (audio.src) audio.play().catch(function () {});
    if (document.documentElement.requestFullscreen) document.documentElement.requestFullscreen().catch(function () {});
    if (navigator.wakeLock) navigator.wakeLock.request('screen').then(function (l) { wake = l; }).catch(function () {});
    showUI();
    display(true);
  }

  function url(p) { return 'media.php?id=' + p.id + '&s=medium'; }

  function display(first) {
    var p = list[i];
    stopVideo();
    if (p.video) { playVideo(p); return; }
    var next = 1 - active, cur = layers[active], nx = layers[next];
    var img = new Image();
    img.onload = function () {
      nx.style.backgroundImage = 'url("' + url(p) + '")';
      nx.className = 'layer ' + (kb++ % 2 ? 'kb-b' : 'kb-a');
      void nx.offsetWidth;
      nx.classList.add('on');
      if (!first) cur.classList.remove('on');
      active = next;
      caption(p);
      started = Date.now();
      schedule();
      var n = list[(i + 1) % list.length]; if (n) { var pre = new Image(); pre.src = url(n); }
    };
    img.onerror = function () { i = (i + 1) % list.length; display(first); };
    img.src = url(p);
  }

  function caption(p) {
    var d = A.fmtDate(p.taken);
    cap.innerHTML = (p.caption ? '<strong>' + A.esc(p.caption) + '</strong>' : '') + '<span>' + A.esc(d) + (p.place ? ' · ' + A.esc(p.place) : '') + '</span>';
  }

  function schedule() {
    clearTimeout(timer);
    cancelAnimationFrame(schedule.raf);
    if (!playing) return;
    var total = secs * 1000;
    var step = function () {
      var k = Math.min(1, (Date.now() - started) / total);
      bar.style.width = (k * 100) + '%';
      if (k < 1 && playing) schedule.raf = requestAnimationFrame(step);
    };
    step();
    timer = setTimeout(function () { go(1); }, total);
  }

  function go(d) { i = (i + d + list.length) % list.length; display(false); }

  function setPlaying(on) {
    playing = on;
    $('#sPlay').innerHTML = '<svg class="ic" aria-hidden="true"><use href="#i-' + (on ? 'pause' : 'play') + '"/></svg>';
    $('#sPlay').setAttribute('aria-label', on ? 'Pause' : 'Play');
    if (!vid.hidden) { if (on) vid.play().catch(function () {}); else vid.pause(); return; }
    if (on) { started = Date.now(); schedule(); } else { clearTimeout(timer); }
  }

  function showUI() {
    stage.classList.add('ui');
    clearTimeout(uiTimer);
    uiTimer = setTimeout(function () { stage.classList.remove('ui'); }, 3200);
  }
  ['mousemove', 'touchstart', 'click'].forEach(function (ev) { stage.addEventListener(ev, showUI, { passive: true }); });

  $('#sPlay').addEventListener('click', function (e) { e.stopPropagation(); setPlaying(!playing); });
  $('#sPrev').addEventListener('click', function (e) { e.stopPropagation(); go(-1); });
  $('#sNext').addEventListener('click', function (e) { e.stopPropagation(); go(1); });
  $('#sMusic').addEventListener('click', function (e) {
    e.stopPropagation();
    if (!audio.src) { A.toast('Choose a music file on the start screen first.'); return; }
    if (audio.paused) audio.play().catch(function () {}); else audio.pause();
  });
  $('#sFull').addEventListener('click', function (e) {
    e.stopPropagation();
    if (document.fullscreenElement) document.exitFullscreen(); else if (document.documentElement.requestFullscreen) document.documentElement.requestFullscreen().catch(function () {});
  });
  $('#sExit').addEventListener('click', function (e) { e.stopPropagation(); exit(); });

  function exit() {
    clearTimeout(timer); audio.pause(); vid.pause();
    if (document.fullscreenElement) document.exitFullscreen().catch(function () {});
    if (wake) wake.release().catch(function () {});
    location.href = 'gallery.php';
  }

  document.addEventListener('keydown', function (e) {
    if (stage.hidden) return;
    if (e.key === 'ArrowRight') go(1);
    else if (e.key === 'ArrowLeft') go(-1);
    else if (e.key === ' ') { e.preventDefault(); setPlaying(!playing); }
    else if (e.key === 'Escape') exit();
    else if (e.key === 'f') $('#sFull').click();
    showUI();
  });

  // Swipe on touch screens
  var sx = 0;
  stage.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; }, { passive: true });
  stage.addEventListener('touchend', function (e) {
    var dx = (e.changedTouches[0].clientX - sx);
    if (Math.abs(dx) > 60) go(dx < 0 ? 1 : -1);
  });
  document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible' && wake === null && !stage.hidden && navigator.wakeLock) navigator.wakeLock.request('screen').then(function (l) { wake = l; }).catch(function () {}); });
})();
