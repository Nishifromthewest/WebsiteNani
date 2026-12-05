/* Kill-switch: the old CMS registered a caching service worker. Browsers that
   still have it will fetch this file, which clears all caches and unregisters
   itself. Safe to delete this file after a few months. */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (e) => {
  e.waitUntil(
    caches.keys().then((keys) => Promise.all(keys.map((k) => caches.delete(k))))
      .then(() => self.registration.unregister())
      .then(() => self.clients.matchAll())
      .then((clients) => clients.forEach((c) => c.navigate(c.url)))
  );
});
