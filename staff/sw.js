/* NANI team app: service worker for /staff/.
   Only the offline page is cached. Staff pages hold personal data (clock, HACCP, orders),
   so they are never stored on the phone: every page is always fetched fresh from the server. */
const CACHE = 'nani-team-v1';
self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(CACHE).then((c) => c.addAll(['offline.html'])).then(() => self.skipWaiting()));
});
self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k))))
    .then(() => self.clients.claim()));
});
self.addEventListener('fetch', (e) => {
  if (e.request.mode !== 'navigate') return;
  e.respondWith(fetch(e.request).catch(() => caches.match('offline.html')));
});
