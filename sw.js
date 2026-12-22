/* Mochi service worker: makes the app open offline and keeps seen photos on the device. */
const VER = 'v1.0.1-cozy8';
const SHELL = 'lv-shell-' + VER;
const PAGES = 'lv-pages-' + VER;
const MEDIA = 'lv-media-' + VER;
const API = 'lv-api-' + VER;
const KEEP = [SHELL, PAGES, MEDIA, API];
const MAX_MEDIA = 900;

const SHELL_ASSETS = [
  'offline.html',
  'assets/css/app.css',
  'assets/js/app.js',
  'assets/js/viewer.js',
  'assets/js/gallery.js',
  'assets/js/home.js',
  'assets/js/upload.js',
  'assets/js/notes.js',
  'assets/js/albums.js',
  'assets/js/slideshow.js',
  'assets/js/settings.js',
  'assets/img/icon-192.png',
  'assets/img/favicon-32.png',
];

self.addEventListener('install', (e) => {
  e.waitUntil(
    caches.open(SHELL)
      .then((c) => Promise.all(SHELL_ASSETS.map((u) => c.add(new Request(u, { cache: 'reload' })).catch(() => null))))
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (e) => {
  e.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => k.startsWith('lv-') && !KEEP.includes(k)).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('message', (e) => {
  const d = e.data || {};
  if (d.type === 'clear') {
    e.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => k.startsWith('lv-')).map((k) => caches.delete(k)))));
  }
  if (d.type === 'skip') self.skipWaiting();
});

function withTimeout(promise, ms) {
  return new Promise((resolve, reject) => {
    const t = setTimeout(() => reject(new Error('timeout')), ms);
    promise.then((v) => { clearTimeout(t); resolve(v); }, (err) => { clearTimeout(t); reject(err); });
  });
}

async function networkFirst(req, cacheName, timeout, fallback) {
  const cache = await caches.open(cacheName);
  try {
    const res = await withTimeout(fetch(req), timeout);
    if (res && res.ok && !res.redirected) cache.put(req, res.clone());
    return res;
  } catch (err) {
    const hit = await cache.match(req);
    if (hit) return hit;
    if (fallback) return fallback();
    throw err;
  }
}

async function trimCache(name, max) {
  const cache = await caches.open(name);
  const keys = await cache.keys();
  if (keys.length > max) {
    for (let i = 0; i < keys.length - max; i++) await cache.delete(keys[i]);
  }
}

self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== location.origin) return;
  const path = url.pathname;

  // Photos: keep the ones you have looked at (never the big originals or downloads).
  if (path.endsWith('/media.php')) {
    if (url.searchParams.get('s') === 'full' || url.searchParams.get('dl')) return;
    e.respondWith((async () => {
      const cache = await caches.open(MEDIA);
      const hit = await cache.match(req);
      if (hit) return hit;
      const res = await fetch(req);
      if (res && res.ok) {
        cache.put(req, res.clone());
        trimCache(MEDIA, MAX_MEDIA);
      }
      return res;
    })());
    return;
  }

  // Data (photo lists, albums...): fresh when online, last copy when offline.
  if (path.endsWith('/api.php')) {
    if (url.searchParams.get('action') === 'csrf') return;
    e.respondWith(networkFirst(req, API, 6000, () =>
      new Response(JSON.stringify({ error: 'You are offline.', offline: true }), { status: 503, headers: { 'Content-Type': 'application/json' } })
    ));
    return;
  }

  // Pages
  if (req.mode === 'navigate') {
    const skip = /\/(login|logout|install|backup)\.php$/.test(path);
    if (skip) {
      e.respondWith(fetch(req).catch(() => caches.match('offline.html')));
      return;
    }
    e.respondWith(networkFirst(req, PAGES, 5000, async () => (await caches.match('offline.html')) || Response.error()));
    return;
  }

  // CSS, JS, icons: show the saved copy immediately, refresh in the background.
  if (path.includes('/assets/')) {
    e.respondWith((async () => {
      const cache = await caches.open(SHELL);
      const hit = await cache.match(req, { ignoreSearch: true });
      const fresh = fetch(req).then((res) => { if (res && res.ok) cache.put(req, res.clone()); return res; }).catch(() => null);
      return hit || (await fresh) || Response.error();
    })());
  }
});
