/* Swaad E Punjab Admin app — service worker.
 * Admin pages hold customer and money data, so NOTHING from the admin is stored on the device.
 * The only thing kept is a small "No internet" screen, shown when the connection drops.
 */
const VERSION = 'spadmin-v1';
const OFFLINE = '/admin-offline.html';

self.addEventListener('install', (event) => {
  event.waitUntil(caches.open(VERSION).then((c) => c.addAll([OFFLINE, '/admin-app/admin-icon-192.png'])).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => k.startsWith('spadmin-') && k !== VERSION).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET' || req.mode !== 'navigate') return; // everything else: straight to the server
  event.respondWith(fetch(req).catch(() => caches.match(OFFLINE)));
});
