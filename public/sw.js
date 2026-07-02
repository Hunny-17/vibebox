const CACHE = 'vibebox-v1';

self.addEventListener('install', function (e) {
  e.waitUntil(
    caches.open(CACHE).then(function (c) {
      return c.addAll([
        '/vibebox/assets/css/style.css',
        '/vibebox/assets/js/player.js',
        '/vibebox/assets/js/context-menu.js',
      ]);
    })
  );
});

self.addEventListener('fetch', function (e) {
  if (e.request.url.startsWith(self.location.origin + '/vibebox/uploads/')) {
    e.respondWith(
      caches.open(CACHE).then(function (c) {
        return c.match(e.request).then(function (r) {
          return r || fetch(e.request).then(function (res) {
            c.put(e.request, res.clone());
            return res;
          });
        });
      })
    );
    return;
  }

  if (e.request.mode === 'navigate') return;

  e.respondWith(
    caches.match(e.request).then(function (r) {
      return r || fetch(e.request).catch(function () {
        return new Response('', { status: 503 });
      });
    })
  );
});

self.addEventListener('activate', function (e) {
  e.waitUntil(
    caches.keys().then(function (keys) {
      return Promise.all(keys.filter(function (k) { return k !== CACHE; }).map(function (k) { return caches.delete(k); }));
    })
  );
});
