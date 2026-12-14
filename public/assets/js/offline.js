(function () {
  'use strict';

  var AUDIO_CACHE = 'vibebox-offline-audio-v2';
  var audio = document.getElementById('player-audio');
  var scope = audio && audio.dataset.playerScope;

  function supported() {
    return Boolean(scope && 'caches' in window && 'serviceWorker' in navigator);
  }

  function normalizedUrl(url) {
    var target = new URL(url, window.location.origin);
    if (scope && target.origin === window.location.origin && target.pathname.includes('/uploads/songs/')) {
      target.searchParams.set('vb-offline', scope);
    }
    return target.href;
  }

  function isSaved(url) {
    if (!supported() || !url) return Promise.resolve(false);
    return caches.open(AUDIO_CACHE).then(function (cache) {
      return cache.match(normalizedUrl(url)).then(Boolean);
    });
  }

  function storageCanFit(response) {
    if (!navigator.storage || !navigator.storage.estimate) return Promise.resolve(true);
    var bytes = parseInt(response.headers.get('content-length') || '0', 10);
    if (!bytes) return Promise.resolve(true);
    return navigator.storage.estimate().then(function (estimate) {
      var quota = Number(estimate.quota || 0);
      var usage = Number(estimate.usage || 0);
      return quota === 0 || quota - usage > bytes * 1.15;
    });
  }

  function save(song) {
    if (!supported()) return Promise.reject(new Error('Offline storage is not supported on this device.'));
    if (!song || !song.src) return Promise.reject(new Error('Song source is missing.'));
    var url = normalizedUrl(song.src);

    return fetch(url, { credentials: 'same-origin' }).then(function (response) {
      if (response.status !== 200 || !response.headers.get('Content-Type')?.startsWith('audio/')) {
        throw new Error('The song could not be downloaded.');
      }
      return storageCanFit(response).then(function (canFit) {
        if (!canFit) throw new Error('There is not enough device storage for this song.');
        return caches.open(AUDIO_CACHE).then(function (cache) {
          return cache.put(url, response.clone());
        });
      });
    }).then(function () {
      window.dispatchEvent(new CustomEvent('vibebox:offline-change', { detail: { url: url, saved: true } }));
      return { saved: true };
    });
  }

  function remove(song) {
    if (!supported() || !song || !song.src) return Promise.resolve({ saved: false });
    var url = normalizedUrl(song.src);
    return caches.open(AUDIO_CACHE).then(function (cache) {
      return cache.delete(url);
    }).then(function () {
      window.dispatchEvent(new CustomEvent('vibebox:offline-change', { detail: { url: url, saved: false } }));
      return { saved: false };
    });
  }

  function toggle(song) {
    return isSaved(song && song.src).then(function (saved) {
      return saved ? remove(song) : save(song);
    });
  }

  window.VibeboxOffline = {
    supported: supported,
    isSaved: isSaved,
    save: save,
    remove: remove,
    toggle: toggle,
    playbackUrl: normalizedUrl,
  };
})();
