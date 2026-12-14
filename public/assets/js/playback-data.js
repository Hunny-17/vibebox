(function () {
  'use strict';

  function elapsed(before, now, rate) {
    if (!before || now.ms <= before.ms) return null;
    var wall = now.ms - before.ms, content = now.pos - before.pos;
    if (wall > 2000 || content <= 0 || rate < .25 || rate > 4 || Math.abs(content - wall * rate) > Math.max(90, wall * rate * .26)) return null;
    return {wall: wall, content: content};
  }

  function attach(options) {
    var decks = new Map(), queue = [], grant = null, request = null, attempted = false, inFlight = false;
    var sendAt = 0, stopped = false, failures = 0, consentAt = 0, drain = false;
    var base = new URL(options.base, location.href).href.replace(/\/$/, '');
    var url = function (path) { return base + '/listening/' + path; };
    var needsConsent = function () {
      if (stopped || attempted || request || performance.now() < consentAt || !navigator.onLine || !window.crypto?.getRandomValues) return;
      attempted = true;
      consentAt = performance.now() + 10000;
      var sent = performance.now();
      request = fetch(url('consent'), { cache: 'no-store', headers: { Accept: 'application/json' }, signal: AbortSignal.timeout(5000) })
        .then(function (res) { return res.ok ? res.json() : null; })
        .then(function (data) {
          if (stopped) return;
          if (!data?.enabled) { if (!data) attempted = false; return; }
          grant = { token: data.token, offset: data.now - (sent + performance.now()) / 2, until: performance.now() + 6500000 };
        }).catch(function () { attempted = false; }).finally(function () { request = null; });
    };
    function timestamp() { return Math.round(performance.now() + grant.offset); }
    function id() {
      return Array.from(crypto.getRandomValues(new Uint8Array(16)), function (byte) { return byte.toString(16).padStart(2, '0'); }).join('');
    }
    function emit(deck, outcome) {
      if (!grant || deck.abandoned || (!deck.pending && (!outcome || !deck.seq))) return;
      var part = deck.pending;
      if (queue.length >= 40) { invalidate(deck); return; }
      var end = part ? part.end : Math.max(deck.lastEnd, timestamp());
      queue.push({ id: deck.id, song: deck.song, seq: ++deck.seq, start: part ? part.start : end,
        end: end, content: part ? part.content : 0, position: deck.position || 0,
        duration: deck.duration || 0, source: deck.source, outcome: outcome || 0 });
      deck.lastEnd = end;
      deck.pending = null;
    }
    function invalidate(deck) {
      deck.abandoned = true;
      deck.pending = null;
      deck.previous = null;
    }
    function sample(media, deck) {
      if (!grant || stopped || deck.abandoned) return;
      if (performance.now() > grant.until) { reset(); needsConsent(); return; }
      if (media.paused || media.seeking || media.ended || media.readyState < 3 || !Number.isFinite(media.duration)) {
        deck.previous = null; return;
      }
      var rate = media.playbackRate;
      var duration = Math.round(media.duration * 1000);
      if (duration <= 0 || duration > 86400000) return;
      var point = { ms: timestamp(), pos: Math.max(0, Math.min(duration, Math.round(media.currentTime * 1000))) };
      var before = deck.previous;
      var delta = elapsed(before, point, rate);
      deck.previous = point;
      if (!delta) {
        if (deck.pending && before) emit(deck, 0);
        return;
      }
      if (!deck.id) deck.id = id();
      if (deck.pending && (deck.pending.end !== before.ms || point.ms - deck.pending.start > 15000)) emit(deck, 0);
      if (deck.abandoned) return;
      if (!deck.pending) deck.pending = { start: before.ms, end: before.ms, content: 0 };
      deck.pending.end = point.ms;
      deck.pending.content += delta.content;
      deck.position = point.pos;
      deck.duration = duration;
      if (!sendAt) sendAt = performance.now() + 15000;
      if (performance.now() >= sendAt) flush(false);
    }
    function flush(keepalive) {
      if (!grant || !navigator.onLine || stopped) return;
      if (inFlight) { if (!keepalive) drain = true; return; }
      decks.forEach(function (deck) { emit(deck, 0); });
      if (!queue.length) return;
      var token = grant.token;
      var events = queue.slice(0, 20);
      inFlight = true;
      sendAt = performance.now() + 15000;
      fetch(url('batch'), { method: 'POST', keepalive: keepalive, redirect: 'manual', signal: keepalive ? undefined : AbortSignal.timeout(5000),
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': options.csrf },
        body: JSON.stringify({ grant: token, events: events }) })
        .then(function (res) {
          if (res.type === 'opaqueredirect' || res.status === 403 || res.status === 409 || res.status === 401) {
            reset(); attempted = true; return null;
          }
          if (!res.ok) throw new Error('Batch unavailable');
          return res.json();
        }).then(function (data) {
          if (!data || grant?.token !== token) return;
          if (!Array.isArray(data.results) || data.results.length !== events.length) throw new Error('Missing batch response');
          var rejected = new Set();
          data.results.forEach(function (result, i) {
            if (result !== 'ok' && result !== 'duplicate') rejected.add(events[i].id);
          });
          var sent = new Set(events);
          queue = queue.filter(function (event) { return !sent.has(event) && !rejected.has(event.id); });
          decks.forEach(function (deck) { if (rejected.has(deck.id)) renew(deck); });
          failures = 0;
        }).catch(function () {
          if (grant?.token !== token) return;
          failures++;
          if (failures >= 3 || timestamp() - events[0].start > 110000) { reset(); attempted = true; }
        }).finally(function () {
          inFlight = false;
          if (drain) { drain = false; if (!failures) flush(false); }
        });
    }
    function renew(deck) {
      deck.id = null; deck.previous = null; deck.pending = null; deck.seq = 0; deck.lastEnd = 0; deck.abandoned = false;
    }
    function reset() {
      grant = null; queue = []; attempted = false; failures = 0; sendAt = 0;
      decks.forEach(renew);
    }
    function end(media, outcome) {
      var deck = decks.get(media);
      if (!deck) return;
      deck.cleanup();
      decks.delete(media);
      if (outcome === 1 && deck.duration && media.currentTime * 1000 >= deck.duration - 2000) {
        deck.position = Math.min(deck.duration, Math.round(media.currentTime * 1000));
      }
      emit(deck, outcome);
      if (outcome) flush(false);
    }
    function bind(media, song, source, preserve) {
      if (!media || stopped || !song || !/^[1-9]\d*$/.test(String(song.id))) return;
      var current = decks.get(media);
      if (current && preserve && current.song === Number(song.id)) return;
      if (current) end(media, 3);
      var deck = { song: Number(song.id), source: source, seq: 0, lastEnd: 0 };
      var controller = new AbortController();
      var config = { signal: controller.signal };
      decks.set(media, deck);
      deck.cleanup = function () { controller.abort(); };
      media.addEventListener('timeupdate', function () { if (!grant) needsConsent(); else sample(media, deck); }, config);
      media.addEventListener('playing', function () {
        needsConsent();
        if (grant) sample(media, deck);
      }, config);
      ['seeking', 'waiting', 'ratechange', 'emptied'].forEach(function (type) {
        media.addEventListener(type, function () { deck.previous = null; emit(deck, 0); }, config);
      });
      media.addEventListener('pause', function () { deck.previous = null; flush(false); }, config);
      if (!media.paused) needsConsent();
    }
    window.addEventListener('online', function () { if (!attempted) needsConsent(); flush(false); });
    document.addEventListener('visibilitychange', function () { if (document.hidden) flush(true); });
    window.addEventListener('pagehide', function () { flush(true); reset(); });
    window.addEventListener('pageshow', function (event) {
      if (event.persisted) { consentAt = 0; needsConsent(); }
    });
    document.addEventListener('submit', function (event) {
      if (event.target.action !== base + '/logout' && event.target.action !== base + '/profile/logout-all') return;
      flush(true);
      stopped = true;
      reset();
    }, true);
    window.addEventListener('vibebox:navigated', function () {
      if (!location.pathname.endsWith('/listening/privacy')) return;
      reset();
      needsConsent();
    });
    return { bind: bind, end: end };
  }

  if (typeof module === 'object' && module.exports) module.exports = {elapsed: elapsed};
  else window.VibeboxPlaybackData = {attach: attach};
})();
