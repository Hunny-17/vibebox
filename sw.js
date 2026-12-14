const IMAGE_CACHE = 'vibebox-images-v15';
const AUDIO_CACHE = 'vibebox-offline-audio-v2';

self.addEventListener('install', function (event) {
  event.waitUntil(self.skipWaiting());
});

function isSongAudio(request) {
  var path = new URL(request.url).pathname;
  return path.indexOf('/uploads/songs/') !== -1;
}

function isUploadImage(request) {
  var path = new URL(request.url).pathname;
  return request.destination === 'image' && path.indexOf('/uploads/') !== -1;
}

function rangeFromCachedResponse(request, cached) {
  var range = request.headers.get('range');
  if (!range) return Promise.resolve(cached);

  return cached.arrayBuffer().then(function (buffer) {
    var size = buffer.byteLength;
    var match = /^bytes=(\d*)-(\d*)$/i.exec(range.trim());
    if (!match || size === 0) return cached;

    var start;
    var end;
    if (match[1] === '') {
      var suffixLength = Math.min(size, Math.max(0, parseInt(match[2] || '0', 10)));
      start = size - suffixLength;
      end = size - 1;
    } else {
      start = parseInt(match[1], 10);
      end = match[2] === '' ? size - 1 : Math.min(size - 1, parseInt(match[2], 10));
    }

    if (!Number.isFinite(start) || !Number.isFinite(end) || start < 0 || start >= size || end < start) {
      return new Response(null, {
        status: 416,
        headers: { 'Content-Range': 'bytes */' + size },
      });
    }

    var headers = new Headers(cached.headers);
    headers.set('Accept-Ranges', 'bytes');
    headers.set('Content-Range', 'bytes ' + start + '-' + end + '/' + size);
    headers.set('Content-Length', String(end - start + 1));
    return new Response(buffer.slice(start, end + 1), {
      status: 206,
      statusText: 'Partial Content',
      headers: headers,
    });
  });
}

function offlineAudioResponse(request) {
  var cacheUrl = new URL(request.url);
  var scope = cacheUrl.searchParams.get('vb-offline');
  if (!scope || !/^\d+$/.test(scope)) return fetch(request);
  return caches.open(AUDIO_CACHE).then(function (cache) {
    return cache.match(request.url).then(function (cached) {
      if (cached) return rangeFromCachedResponse(request, cached);
      return fetch(request);
    });
  });
}

function cachedImageResponse(request) {
  return caches.open(IMAGE_CACHE).then(function (cache) {
    return cache.match(request).then(function (cached) {
      return cached || fetch(request).then(function (response) {
        if (response.status !== 200 || response.type !== 'basic') return response;
        return cache.put(request, response.clone()).then(function () {
          return response;
        }, function () {
          return response;
        });
      });
    });
  });
}

self.addEventListener('fetch', function (event) {
  var request = event.request;
  if (request.method !== 'GET' || new URL(request.url).origin !== self.location.origin) return;
  if (request.mode === 'navigate') {
    event.respondWith(fetch(request).catch(function () {
      return new Response('<!doctype html><html lang="en"><meta charset="utf-8">' +
        '<meta name="viewport" content="width=device-width,initial-scale=1">' +
        '<title>Vibebox offline</title><main><h1>You are offline</h1>' +
        '<p>Reconnect to open your Vibebox library.</p><p><a href="">Try again</a></p></main></html>', {
        status: 200,
        headers: { 'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store' }
      });
    }));
    return;
  }

  if (isSongAudio(request)) {
    event.respondWith(offlineAudioResponse(request));
    return;
  }

  if (request.headers.has('range')) return;
  if (isUploadImage(request)) event.respondWith(cachedImageResponse(request));
});

self.addEventListener('activate', function (event) {
  event.waitUntil(
    caches.keys().then(function (keys) {
      return Promise.all(keys.filter(function (key) {
        return key.indexOf('vibebox-') === 0
          && key !== IMAGE_CACHE
          && key !== AUDIO_CACHE;
      }).map(function (key) { return caches.delete(key); }));
    }).then(function () { return self.clients.claim(); })
  );
});

