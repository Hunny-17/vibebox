(function () {
  'use strict';

  function parseLyrics(text) {
    var lines = String(text || '').trim().split(/\r?\n/);
    var timed = [], plain = [], offset = 0;
    lines.forEach(function (line) {
      var meta = /^\s*\[offset:\s*([+-]?\d+)\s*\]\s*$/i.exec(line);
      if (meta) { offset = Number(meta[1]) / 1000; return; }
      if (/^\s*\[[a-z]+:[^\]]*\]\s*$/i.test(line)) return;
      var stamps = /^\s*(?:\[\d+:\d{2}(?:[.:]\d{1,3})?\])+\s*/.exec(line);
      if (!stamps) { plain.push(line); return; }
      var lyric = line.slice(stamps[0].length).trim();
      stamps[0].replace(/\[(\d+):(\d{2})(?:[.:](\d{1,3}))?\]/g, function (_, min, sec, fraction) {
        if (Number(sec) < 60) timed.push({
          time: Number(min) * 60 + Number(sec) + Number('0.' + (fraction || '0')),
          text: lyric
        });
      });
    });
    timed = timed.filter(function (line) { return Number.isFinite(line.time + offset); })
      .map(function (line) { return { time: Math.max(0, line.time + offset), text: line.text }; })
      .sort(function (a, b) { return a.time - b.time; });
    return { timed: timed, plain: plain.join('\n').trim() };
  }

  function bufferedRanges(ranges, duration) {
    if (!Number.isFinite(duration) || duration <= 0) return [];
    var result = [];
    for (var i = 0; i < ranges.length; i++) {
      var start = Math.max(0, ranges.start(i)), end = Math.min(duration, ranges.end(i));
      if (end > start) result.push([100 * start / duration, 100 * (end - start) / duration]);
    }
    return result;
  }

  function currentLyric(lines, time) {
    var lo = 0, hi = lines.length;
    while (lo < hi) {
      var mid = (lo + hi) >>> 1;
      if (lines[mid].time <= time) lo = mid + 1;
      else hi = mid;
    }
    return lo - 1;
  }

  function sleepExpired(sleep, now) {
    return Boolean(sleep && Number.isFinite(sleep.until) && sleep.until <= now);
  }

  var fades = new WeakMap();
  function fadeUpdate(element) {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !element.animate || !element.getClientRects().length) return;
    var previous = fades.get(element);
    if (previous) previous.cancel();
    fades.set(element, element.animate([{ opacity: 0.86 }, { opacity: 1 }], { duration: 180, easing: 'ease-out' }));
  }

  function attach(audio, options) {
    function byId(id) { return document.getElementById(id); }
    var rail = Array.from(document.querySelectorAll('[data-buffered]'));
    var overlay = byId('now-playing');
    var settingsPanel = byId('np-settings'), settingsButton = byId('np-settings-toggle');
    var sleepSelect = byId('np-sleep'), sleepState = byId('np-sleep-state');
    var sleepRemaining = byId('np-sleep-remaining'), sleepCancel = byId('np-sleep-cancel');
    var lyrics = byId('np-lyrics-content'), follow = byId('np-lyrics-follow');
    var motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    var storageKey = options.scope ? 'vb-player-preferences:' + options.scope : null;
    var sleepKey = options.scope ? 'vb-sleep:' + options.scope : null;
    var defaults = { ambient: true, lyricsFollow: true, buffered: true };
    var settings = Object.assign({}, defaults, read(storageKey));
    var sleep = readSleep();
    var timer, trackId = null, currentCover = '', coverRevision = 0, trackRevision = 0;
    var rangeSignature = '';
    var coverCache = new Map();
    var lines = [], lyricNodes = [], active = -1, manuallyScrolled = false;

    function read(key) {
      try { return key ? JSON.parse(localStorage.getItem(key)) : null; } catch (_) { return null; }
    }
    function save(key, value) {
      if (!key) return;
      try {
        if (value) localStorage.setItem(key, JSON.stringify(value));
        else localStorage.removeItem(key);
      } catch (_) {}
    }
    function readSleep() {
      var value = read(sleepKey);
      if (!value) return null;
      if (value.mode === 'track' && typeof value.track === 'string') return value;
      return ['5','10','15','30','45','60'].includes(value.mode) && Number.isFinite(value.until) ? value : null;
    }

    function paintBuffer(clear) {
      var ranges = !clear && settings.buffered && !audio.error ? bufferedRanges(audio.buffered, audio.duration) : [];
      var signature = JSON.stringify(ranges);
      if (signature === rangeSignature) return;
      rangeSignature = signature;
      rail.forEach(function (layer) {
        layer.replaceChildren.apply(layer, ranges.map(function (range) {
          var segment = document.createElement('span');
          segment.style.left = range[0] + '%';
          segment.style.width = range[1] + '%';
          return segment;
        }));
      });
    }

    function setSettingsOpen(open, restoreFocus) {
      if (!settingsPanel || !settingsButton) return false;
      if (!open && settingsPanel.hidden) return false;
      settingsPanel.hidden = !open;
      settingsButton.setAttribute('aria-expanded', String(open));
      if (restoreFocus) settingsButton.focus();
      return true;
    }
    if (settingsButton) settingsButton.addEventListener('click', function () {
      setSettingsOpen(settingsPanel.hidden);
    });

    function setSleep(value) {
      sleep = value;
      save(sleepKey, value);
      tickSleep();
      if (options.sleepChanged) options.sleepChanged();
    }
    function tickSleep() {
      clearTimeout(timer);
      var now = Date.now();
      var seconds = sleep && Number.isFinite(sleep.until) ? Math.ceil((sleep.until - now) / 1000) : 0;
      if (sleepExpired(sleep, now)) {
        sleep = null;
        save(sleepKey, null);
        if (!audio.paused) options.pause();
      }
      if (sleepSelect) {
        sleepSelect.value = sleep ? sleep.mode : 'off';
        sleepState.hidden = !sleep;
        sleepRemaining.textContent = sleep
          ? (sleep.mode === 'track' ? 'End of current track' : Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0')) : '';
      }
      if (sleep && sleep.until) timer = setTimeout(tickSleep, Math.max(0, Math.min(1000, sleep.until - Date.now())));
    }
    if (sleepSelect) sleepSelect.addEventListener('change', function () {
      var mode = sleepSelect.value;
      if (mode === 'track') setSleep(trackId === null ? null : { mode: mode, track: trackId });
      else setSleep(mode === 'off' ? null : { mode: mode, until: Date.now() + Number(mode) * 60000 });
    });
    if (sleepCancel) sleepCancel.addEventListener('click', function () { setSleep(null); sleepSelect.focus(); });
    document.addEventListener('visibilitychange', tickSleep);
    window.addEventListener('pageshow', tickSleep);
    window.addEventListener('storage', function (event) {
      if (sleepKey && event.key === sleepKey) {
        if (!event.newValue && sleepExpired(sleep, Date.now()) && !audio.paused) options.pause();
        sleep = readSleep();
        tickSleep();
        if (options.sleepChanged) options.sleepChanged();
      }
    });
    document.addEventListener('submit', function (event) {
      if (event.target instanceof HTMLFormElement && event.target.action === options.logoutUrl) setSleep(null);
    });
    tickSleep();

    function dominantColor(image) {
      var canvas = document.createElement('canvas');
      canvas.width = canvas.height = 24;
      var ctx = canvas.getContext('2d', { willReadFrequently: true });
      if (!ctx) return null;
      ctx.drawImage(image, 0, 0, 24, 24);
      var pixels = ctx.getImageData(0, 0, 24, 24).data, buckets = new Map(), winner;
      for (var i = 0; i < pixels.length; i += 4) {
        var r = pixels[i], g = pixels[i + 1], b = pixels[i + 2];
        var max = Math.max(r, g, b), min = Math.min(r, g, b);
        if (pixels[i + 3] < 192 || max < 40 || min > 224) continue;
        var key = (r >> 5) * 64 + (g >> 5) * 8 + (b >> 5);
        var bucket = buckets.get(key) || [0, 0, 0, 0, 0];
        bucket[0] += r; bucket[1] += g; bucket[2] += b; bucket[3]++;
        bucket[4] += 0.6 + (max - min) / 255;
        buckets.set(key, bucket);
        if (!winner || bucket[4] > winner[4]) winner = bucket;
      }
      return winner ? 'rgb(' + winner.slice(0, 3).map(function (n) {
        return Math.round(n / winner[3]);
      }).join(', ') + ')' : null;
    }

    function readCover(url) {
      if (coverCache.has(url)) return coverCache.get(url);
      var task = new Promise(function (resolve) {
        var image = new Image();
        image.onload = function () {
          var color = null;
          if (new URL(url).origin === location.origin) {
            try { color = dominantColor(image); } catch (_) {}
          }
          resolve({ url: url, color: color });
        };
        image.onerror = function () { resolve(null); };
        image.src = url;
      });
      if (coverCache.size >= 48) coverCache.delete(coverCache.keys().next().value);
      coverCache.set(url, task);
      return task;
    }

    function renderAmbient(color) {
      if (overlay) overlay.style.setProperty('--np-cover-color', settings.ambient && color ? color : '#6556a0');
    }

    function refreshAmbient() {
      var revision = ++coverRevision;
      if (!settings.ambient || !currentCover) { renderAmbient(null); return; }
      readCover(currentCover).then(function (cover) {
        if (revision === coverRevision) renderAmbient(cover && cover.color);
      });
    }

    function setCover(song) {
      var surfaces = [byId('player-art'), byId('np-art')].filter(Boolean);
      var revision = ++trackRevision;
      var url = '';
      try {
        var parsed = song.cover && new URL(song.cover, location.href);
        if (parsed && ['http:', 'https:'].includes(parsed.protocol)) url = parsed.href;
      } catch (_) {}
      currentCover = url;
      function paint(cover) {
        if (revision !== trackRevision) return;
        surfaces.forEach(function (surface) {
          var changed = surface.dataset.cover !== (cover ? cover.url : '');
          if (cover) surface.style.backgroundImage = 'url(' + JSON.stringify(cover.url) + ')';
          else surface.style.removeProperty('background-image');
          surface.dataset.cover = cover ? cover.url : '';
          surface.textContent = cover ? '' : (song.initials || '?');
          if (changed) fadeUpdate(surface);
        });
      }
      if (url) readCover(url).then(paint);
      else paint(null);
      refreshAmbient();
    }

    function scrollToLyric() {
      if (!lyrics || active < 0 || !lyricNodes[active] || !lyrics.getClientRects().length) return;
      var box = lyrics.getBoundingClientRect(), row = lyricNodes[active].getBoundingClientRect();
      lyrics.scrollTo({
        top: lyrics.scrollTop + row.top - box.top - (box.height - row.height) / 2,
        behavior: motion.matches ? 'instant' : 'smooth'
      });
    }
    function syncFollow() {
      if (follow) follow.hidden = active < 0 || (!manuallyScrolled && settings.lyricsFollow);
    }
    function followLatest() { manuallyScrolled = false; syncFollow(); scrollToLyric(); }
    function syncLyrics(force) {
      if (!lines.length) return;
      var next = currentLyric(lines, audio.currentTime);
      if (next === active && !force) return;
      if (lyricNodes[active]) {
        lyricNodes[active].classList.remove('is-current');
        lyricNodes[active].removeAttribute('aria-current');
      }
      active = next;
      if (lyricNodes[active]) {
        lyricNodes[active].classList.add('is-current');
        lyricNodes[active].setAttribute('aria-current', 'true');
      }
      syncFollow();
      if (settings.lyricsFollow && !manuallyScrolled) scrollToLyric();
    }
    function stopFollowing() {
      if (!lines.length) return;
      if (!manuallyScrolled) lyrics.scrollTo({ top: lyrics.scrollTop, behavior: 'instant' });
      manuallyScrolled = true;
      syncFollow();
    }
    if (lyrics) {
      ['wheel', 'touchmove'].forEach(function (type) { lyrics.addEventListener(type, stopFollowing, { passive: true }); });
      lyrics.addEventListener('pointerdown', function (event) {
        if (event.target === lyrics) stopFollowing();
      });
      lyrics.addEventListener('keydown', function (event) {
        if (['ArrowUp', 'ArrowDown', 'PageUp', 'PageDown', 'Home', 'End'].includes(event.key)) stopFollowing();
      });
      lyrics.addEventListener('focusin', function (event) {
        if (event.target.classList.contains('np-lyric-line')) stopFollowing();
      });
    }
    if (follow) follow.addEventListener('click', function () {
      followLatest();
      if (follow.hidden && lyrics) lyrics.focus({ preventScroll: true });
    });
    function setLyrics(text, emptyMessage) {
      if (!lyrics) return;
      var parsed = parseLyrics(text);
      lines = parsed.timed;
      lyricNodes = [];
      active = -1;
      manuallyScrolled = false;
      lyrics.textContent = lines.length ? '' : parsed.plain || emptyMessage || 'No lyrics available.';
      lyrics.scrollTop = 0;
      if (lines.length) {
        var fragment = document.createDocumentFragment();
        lines.forEach(function (line) {
          var el = document.createElement(line.text ? 'button' : 'span');
          el.className = 'np-lyric-line';
          if (line.text) {
            el.type = 'button';
            el.textContent = line.text;
            el.addEventListener('click', function () {
              if (!Number.isFinite(audio.duration) || audio.duration <= 0) return;
              audio.currentTime = Math.min(audio.duration, line.time);
              followLatest();
              syncLyrics(true);
            });
          } else el.setAttribute('aria-hidden', 'true');
          lyricNodes.push(el);
          fragment.appendChild(el);
        });
        lyrics.appendChild(fragment);
        syncLyrics(true);
      }
      if (text) fadeUpdate(lyrics);
      syncFollow();
    }

    document.querySelectorAll('[data-player-setting]').forEach(function (input) {
      var name = input.dataset.playerSetting;
      input.checked = settings[name] === true;
      input.addEventListener('change', function () {
        settings[name] = input.checked;
        save(storageKey, Object.assign({}, read(storageKey), { [name]: input.checked }));
        if (name === 'ambient') refreshAmbient();
        if (name === 'buffered') paintBuffer();
        if (name === 'lyricsFollow') {
          if (input.checked) followLatest();
          else stopFollowing();
        }
      });
    });
    ['progress', 'loadedmetadata', 'durationchange', 'seeking', 'seeked', 'playing'].forEach(function (type) {
      audio.addEventListener(type, function () { paintBuffer(); });
    });
    ['emptied', 'error'].forEach(function (type) {
      audio.addEventListener(type, function () {
        if ((type === 'error' && audio.error) || (type === 'emptied' && !audio.readyState)) paintBuffer(true);
      });
    });
    audio.addEventListener('timeupdate', function () {
      syncLyrics();
      if (sleepExpired(sleep, Date.now())) tickSleep();
    });
    audio.addEventListener('seeked', function () { syncLyrics(); });

    return {
      track: function (song, restoring) {
        var previous = trackId;
        trackId = String(song.id);
        if (sleep && sleep.mode === 'track' && (sleep.track !== trackId || (!restoring && previous !== null))) setSleep(null);
        paintBuffer(true);
        setCover(song);
      },
      onEnd: function () {
        if (!sleep || !(sleep.mode === 'track' || sleepExpired(sleep, Date.now()))) return false;
        setSleep(null);
        options.pause();
        return true;
      },
      blocksAdvance: function () { return Boolean(sleep && (sleep.mode === 'track' || sleepExpired(sleep, Date.now()))); },
      reopen: function () { if (settings.lyricsFollow && !manuallyScrolled) syncLyrics(true); },
      closeSettings: function (focus) { return setSettingsOpen(false, focus); },
      setLyrics: setLyrics
    };
  }

  if (typeof module === 'object' && module.exports) module.exports = { parseLyrics: parseLyrics, bufferedRanges: bufferedRanges, currentLyric: currentLyric, sleepExpired: sleepExpired };
  else window.VibeboxPlayerExtras = { attach: attach, fadeUpdate: fadeUpdate };
})();
