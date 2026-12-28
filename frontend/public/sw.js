/* Swaad E Punjab — app service worker.
 * Pages: always fresh from the internet; if there is no internet, the last copy or the offline screen.
 * Built files (/_next/static) never change once built → kept on the phone for speed.
 * Photos/logo: shown from the phone, refreshed in the background.
 * Orders, payments and the menu API are NEVER cached (they come from backend.swaadepunjab.com, untouched here).
 */
const VERSION = 'sp-v1';
const PAGES = `${VERSION}-pages`;
const STATIC = `${VERSION}-static`;
const IMAGES = `${VERSION}-images`;
const OFFLINE = '/offline.html';

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(PAGES).then((c) => c.addAll([OFFLINE, '/brand/icon-192.png', '/brand/logo.webp'])).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => !k.startsWith(VERSION)).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

async function trim(cacheName, max) {
  const c = await caches.open(cacheName);
  const keys = await c.keys();
  for (let i = 0; i < keys.length - max; i++) await c.delete(keys[i]);
}

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return; // API, Razorpay, Google: straight to the internet

  // Pages: internet first
  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req)
        .then((res) => {
          if (res.ok) {
            const copy = res.clone();
            caches.open(PAGES).then((c) => c.put(req, copy)).then(() => trim(PAGES, 30));
          }
          return res;
        })
        .catch(async () => (await caches.match(req)) || (await caches.match(OFFLINE)))
    );
    return;
  }

  // Built JS/CSS (file names change on every deploy)
  if (url.pathname.startsWith('/_next/static/')) {
    event.respondWith(
      caches.match(req).then((hit) => hit || fetch(req).then((res) => {
        if (res.ok) { const copy = res.clone(); caches.open(STATIC).then((c) => c.put(req, copy)).then(() => trim(STATIC, 150)); }
        return res;
      }))
    );
    return;
  }

  // Logo / icons / images on our own site
  if (url.pathname.startsWith('/brand/') || /\.(png|jpe?g|webp|svg|gif|ico)$/i.test(url.pathname)) {
    event.respondWith(
      caches.open(IMAGES).then(async (c) => {
        const hit = await c.match(req);
        const net = fetch(req).then((res) => { if (res.ok) c.put(req, res.clone()).then(() => trim(IMAGES, 80)); return res; }).catch(() => hit);
        return hit || net;
      })
    );
  }
});
