(function () {
  'use strict';

  var bands = [60, 150, 400, 1000, 2400, 6000, 15000];
  var presets = {
    Flat: [0, 0, 0, 0, 0, 0, 0],
    'Bass Boost': [7, 5, 1, 0, 0, 0, 0],
    Pop: [-1, 2, 4, 2, 1, -1, -1],
    Rock: [5, 3, -2, -1, 2, 4, 3],
    Jazz: [3, 2, 1, 2, -1, 2, 3],
    Classical: [3, 2, 0, 0, 0, 2, 3],
    Vocal: [-4, -2, 1, 4, 4, 1, -1],
    Electronic: [5, 3, 0, -2, 1, 3, 4]
  };
  function fadeGains(fraction) {
    var angle = Math.max(0, Math.min(1, fraction)) * Math.PI / 2;
    return [Math.cos(angle), Math.sin(angle)];
  }
  function fadeWindow(seconds, duration, nextDuration, rate) {
    if (![seconds, duration, nextDuration, rate].every(Number.isFinite) || rate <= 0) return 0;
    return Math.max(0, Math.min(seconds, duration / (2 * rate), nextDuration / (2 * rate)));
  }
  function canPreload(network, online) {
    return online && !(network && (network.saveData || /(^|-)2g$/.test(network.effectiveType || '')
      || (network.downlink > 0 && network.downlink < 0.8)));
  }
  function gainsFor(values) {
    return bands.map(function (_, index) {
      var value = Number(values && values[index]);
      return Number.isFinite(value) ? Math.min(12, Math.max(-12, value)) : 0;
    });
  }
  function headroom(values) {
    return Math.pow(10, -values.reduce(function (db, gain) { return db + Math.max(0, gain); }, 0) / 20);
  }
  var targets = { quiet: -18, normal: -14, loud: -11 };
  function inRange(number, min, max) { return Number.isFinite(number) && number >= min && number <= max; }
  function normalizationDb(mode, data) {
    if (!Object.hasOwn(targets, mode) || !data || data.status !== 'analyzed' || !inRange(data.truePeak, -120, 30)) return null;
    var gain;
    if (inRange(data.integrated, -70, 10)) gain = targets[mode] - data.integrated;
    else if (data.replayGain && data.replayGain.reference === -18 && inRange(data.replayGain.gain, -60, 60)) {
      gain = data.replayGain.gain + (targets[mode] + 18);
    } else return null;
    return Math.min(gain, 8, -2 - data.truePeak);
  }
  function mixGains(fraction, protect) {
    var gains = fadeGains(fraction);
    // Equal-power alone adds up to +3 dB on correlated tracks.
    var sum = protect ? Math.max(1, gains[0] + gains[1]) : 1;
    return [gains[0] / sum, gains[1] / sum];
  }

  function attach(first, options) {
    var primary = first, spare = null, staged = null, fade = null, debounce = 0;
    var selections = 0, failed = '', fadeInterrupted = false, disposing = false;
    var originalId = first.id, originalScope = first.dataset.playerScope;
    var events = new EventTarget(), listeners = new Set();
    var Ctx = window.AudioContext || window.webkitAudioContext;
    var context = null, nodes = new Map(), eqAvailable = !!Ctx, recovering = false;
    var visualRequested = false, analyser = null;
    var visualInputs = new Set();
    var quality = new Map();
    var key = options.scope ? 'vb-audio:' + options.scope : null;
    var settings = {};
    try { settings = key ? JSON.parse(localStorage.getItem(key)) || {} : {}; } catch (_) {}
    settings.preload = settings.preload !== false;
    settings.gapless = settings.gapless === true;
    settings.crossfade = Math.min(12, Math.max(0, Math.trunc(Number(settings.crossfade) || 0)));
    settings.preset = Object.hasOwn(presets, settings.preset) || settings.preset === 'Custom' ? settings.preset : 'Flat';
    settings.bands = gainsFor(settings.preset === 'Custom' ? settings.bands : presets[settings.preset]);
    settings.eq = !!settings.eq && eqAvailable;
    settings.normalization = Object.hasOwn(targets, settings.normalization) ? settings.normalization : 'off';

    function store() {
      if (key) { try { localStorage.setItem(key, JSON.stringify(settings)); } catch (_) {} }
    }
    function relay(type, media) {
      media.addEventListener(type, function () {
        if (media === primary) events.dispatchEvent(new Event(type));
      });
    }
    var audio = new Proxy({}, {
      get: function (_, prop) {
        if (prop === 'removeEventListener') return events.removeEventListener.bind(events);
        if (prop === 'addEventListener') return function (name, handler, config) {
          if (!listeners.has(name)) {
            listeners.add(name);
            relay(name, primary);
            if (spare) relay(name, spare);
          }
          events.addEventListener(name, handler, config);
        };
        var value = primary[prop];
        return typeof value === 'function' ? value.bind(primary) : value;
      },
      set: function (_, prop, value) {
        if (prop === 'currentTime') interrupt();
        primary[prop] = value;
        if (prop === 'playbackRate') {
          if (spare) spare.playbackRate = value;
          if (fade) interrupt();
        }
        return true;
      }
    });

    function wire(media) {
      listeners.forEach(function (type) { relay(type, media); });
      media.addEventListener('seeking', function () { if (media === primary) interrupt(); });
      media.addEventListener('pause', function () { if (media === primary && !media.ended && media.paused) interrupt(); });
      media.addEventListener('waiting', function () { if (fade && media === primary && media.readyState < 3) interrupt(); });
      media.addEventListener('error', function () {
        if (!media.error) return;
        if (media === primary) { interrupt(); return; }
        if (media === spare && staged) {
          failed = staged.key;
          interrupt();
        }
      });
    }
    wire(first);
    function newAudio() {
      var media = document.createElement('audio');
      media.preload = 'none';
      media.dataset.playerScope = originalScope || '';
      wire(media);
      return media;
    }
    function standby() {
      if (!spare) {
        spare = newAudio();
        primary.after(spare);
      }
      return spare;
    }
    function recycle(media, completed) {
      if (!media) return;
      if (options.deckEnd) options.deckEnd(media, completed || media.ended ? 1 : 3);
      forgetQuality(media);
      applyTrim(media, true);
      media.pause();
      if (media.hasAttribute('src')) {
        media.removeAttribute('src');
        media.load();
      }
      media.preload = 'none';
      media.muted = false;
      media.volume = options.volume();
    }
    function applyVolume() {
      var volume = options.volume();
      var gains = fade && fade.started ? mixGains(fade.fraction, fade.protect) : [1, 0];
      primary.volume = volume * gains[0];
      if (fade && spare) spare.volume = volume * gains[1];
    }
    function interrupt() {
      clearTimeout(debounce);
      debounce = 0;
      if (fade) {
        fadeInterrupted = true;
        clearInterval(fade.timer);
        fade = null;
        staged = null;
        recycle(spare);
        pruneVisual();
      }
      applyVolume();
    }
    function clearStage() {
      interrupt();
      if (staged) recycle(spare);
      staged = null;
    }
    function candidateKey(candidate) {
      return candidate ? JSON.stringify([candidate.song.id, candidate.url, candidate.fromQueue, candidate.song.queueId || '']) : '';
    }
    function sync() {
      if (recovering || disposing) return;
      if (primary.paused || primary.error || primary.ended || !canPreload(navigator.connection, navigator.onLine)
        || !settings.preload || !options.mayAdvance()) { clearStage(); return; }
      var next = options.peek(), nextKey = candidateKey(next);
      if (staged && nextKey === staged.key) return;
      clearStage();
      if (!next || nextKey === failed || selections >= 4 || !sameOrigin(next.url)
        || !Number.isFinite(primary.duration) || primary.duration <= 0) return;
      var remaining = (primary.duration - primary.currentTime) / primary.playbackRate;
      if (remaining > Math.max(16, settings.crossfade + 8)) return;
      if (nodes.has(primary) && (!context || context.state !== 'running')) return;
      debounce = setTimeout(function () {
        debounce = 0;
        if (disposing || primary.paused || primary.ended || primary.error || !settings.preload || !options.mayAdvance()
          || !canPreload(navigator.connection, navigator.onLine) || candidateKey(options.peek()) !== nextKey) return;
        var media = standby();
        if (nodes.has(media) && !isLocalMedia(next.url)) media = replaceProcessedMedia(media);
        selections++;
        staged = { key: nextKey, next: next };
        media.preload = settings.crossfade || settings.gapless ? 'auto' : 'metadata';
        media.playbackRate = primary.playbackRate;
        media.volume = options.volume();
        media.src = next.url;
        assignQuality(media, next.song, next.url);
      }, 120);
    }
    function changed() {
      if (!options.mayAdvance()) { clearStage(); return; }
      var nextKey = candidateKey(options.peek());
      if (staged && staged.key !== nextKey) clearStage();
      sync();
    }
    function reset() { clearStage(); failed = ''; selections = 0; fadeInterrupted = false; }
    function promote() {
      var old = primary;
      var completed = Boolean(fade?.started && old.duration - old.currentTime <= Math.max(.3, old.playbackRate * .3));
      old.removeAttribute('id');
      primary = spare;
      primary.id = originalId;
      spare = old;
      staged = null;
      if (fade) clearInterval(fade.timer);
      fade = null;
      recycle(old, completed);
      primary.after(old);
      primary.muted = false;
      applyVolume();
      pruneVisual();
      selections = 0;
      failed = '';
      fadeInterrupted = false;
      requestQuality(primary);
      updateQualityUI();
    }
    function reuse(next) {
      if (!settings.preload || (!settings.gapless && !settings.crossfade) || !staged || fade || !spare
        || spare.readyState < 2 || spare.error || staged.key !== candidateKey(next)) return false;
      if ((nodes.has(primary) || (context?.state === 'running' && needsProcessing(spare))) && isLocalMedia(spare.src) && !prepareEq(spare)) return false;
      promote();
      return true;
    }
    function retryOnPrevious(url, song) {
      if (!spare) return false;
      promote();
      load(url, song);
      return true;
    }
    function completeFade() {
      if (!fade || !fade.started || !staged || spare.paused || spare.error || spare.readyState < 2
        || !options.mayAdvance() || staged.key !== candidateKey(options.peek())) return false;
      var next = staged.next;
      promote();
      options.accept(next);
      return true;
    }
    function tickFade() {
      if (!fade || !fade.started) return;
      if (primary.ended) {
        if (!completeFade()) interrupt();
        return;
      }
      if (primary.paused || primary.seeking || spare.paused || spare.readyState < 2
        || !options.mayAdvance() || candidateKey(options.peek()) !== staged.key) { interrupt(); return; }
      fade.fraction = Math.max(0, Math.min(1, (performance.now() - fade.started) / fade.length));
      applyVolume();
      if (fade.fraction >= 1 && !completeFade()) interrupt();
    }
    function update() {
      // Do not keep resetting the short preload debounce on repeated timeupdate events.
      if (!staged && !debounce) sync();
      if (!settings.crossfade || fade || fadeInterrupted || !staged || primary.paused || primary.seeking || primary.readyState < 3
        || !options.mayAdvance() || spare.readyState < 3 || spare.error) return;
      var remaining = (primary.duration - primary.currentTime) / primary.playbackRate;
      var limit = fadeWindow(settings.crossfade, primary.duration, spare.duration, primary.playbackRate);
      if (remaining > limit || remaining < 0.24 || staged.key !== candidateKey(options.peek())) return;
      if ((nodes.has(primary) || (context?.state === 'running' && needsProcessing(spare))) && isLocalMedia(spare.src) && !prepareEq(spare)) return;
      spare.volume = 0;
      if (spare.volume !== 0) { failed = staged.key; clearStage(); return; }
      spare.muted = true;
      var attempt = { fraction: 0, protect: settings.normalization !== 'off' };
      fade = attempt;
      attempt.timer = setInterval(function () {
        if (fade !== attempt) return;
        if (!attempt.started) { if (performance.now() - attempt.requested > 1000) interrupt(); return; }
        tickFade();
      }, 40);
      attempt.requested = performance.now();
      spare.play().then(function () {
        if (fade !== attempt) return;
        if (primary.paused || primary.ended || primary.seeking || !options.mayAdvance()) { interrupt(); return; }
        attempt.length = Math.min(limit, (primary.duration - primary.currentTime) / primary.playbackRate) * 1000;
        if (attempt.length < 120) { interrupt(); return; }
        attempt.started = performance.now();
        if (options.deckStart) options.deckStart(spare, staged.next);
        spare.muted = false;
        applyVolume();
      }).catch(function () { if (fade === attempt) { failed = staged.key; interrupt(); } });
    }

    function sameOrigin(url) {
      try {
        var parsed = new URL(url, location.href);
        return /^https?:$/.test(parsed.protocol) && parsed.origin === location.origin;
      } catch (_) { return false; }
    }
    function isLocalMedia(url) {
      if (!sameOrigin(url)) return false;
      var target = new URL(url, location.href);
      return target.pathname.startsWith(options.mediaPath) && /\.(?:wav|mp3)$/i.test(target.pathname);
    }
    function disconnect(media) {
      var bank = nodes.get(media);
      if (!bank) return;
      visualInputs.delete(bank.trim);
      bank.source.disconnect();
      bank.filters.forEach(function (node) { node.disconnect(); });
      bank.trim.disconnect();
      nodes.delete(media);
    }
    function replaceProcessedMedia(media) {
      if (!nodes.has(media)) return media;
      var active = media === primary;
      var volume = media.volume, speed = media.playbackRate;
      var previous = quality.get(media);
      disconnect(media);
      recycle(media);
      var replacement = newAudio();
      replacement.volume = volume;
      replacement.playbackRate = speed;
      if (active) {
        primary = replacement;
        replacement.id = originalId;
      } else spare = replacement;
      media.replaceWith(replacement);
      if (active && previous) assignQuality(replacement, previous.song, previous.url, previous.data);
      return replacement;
    }
    function nativeFallback() {
      if (recovering) return;
      recovering = true;
      var source = primary.src;
      var position = primary.currentTime;
      var wasPlaying = !primary.paused && !primary.ended;
      interrupt();
      if (spare && nodes.has(spare)) { replaceProcessedMedia(spare); staged = null; }
      if (nodes.has(primary)) {
        // A MediaElementSource cannot be unbound. Restore a native element, paused, on failure.
        var media = replaceProcessedMedia(primary);
        if (source) {
          media.addEventListener('loadedmetadata', function () {
            if (media === primary && media.src === source && Number.isFinite(media.duration)) media.currentTime = Math.min(position, media.duration);
          }, { once: true });
          media.src = source;
        }
        options.nativeFallback();
        if (source && wasPlaying) media.play().catch(function () {});
      }
      recovering = false;
      updateQualityUI();
    }
    function forgetQuality(media) {
      var entry = quality.get(media);
      if (entry && entry.request) entry.request.abort();
      quality.delete(media);
    }
    function assignQuality(media, song, url, data) {
      forgetQuality(media);
      if (song && isLocalMedia(url)) {
        quality.set(media, { song: song, url: url, data: data || null, done: Boolean(data) });
      }
      applyTrim(media, true);
      requestQuality(media);
      if (media === primary) updateQualityUI();
    }
    function requestQuality(media) {
      var entry = quality.get(media);
      if (!options.metadata || !entry || entry.done || entry.request ||
          (settings.normalization === 'off' && (media !== primary || !qualityDetails?.open))) return;
      if (!navigator.onLine) { updateQualityUI(); return; }
      var request = new AbortController();
      entry.request = request;
      var timer = setTimeout(function () { request.abort(); }, 5000);
      request.signal.addEventListener('abort', function () { clearTimeout(timer); }, { once: true });
      Promise.resolve().then(function () { return options.metadata(entry.song, entry.url, request.signal); })
        .then(function (data) { finish(request.signal.aborted ? null : data); }, function () { finish(null); })
        .finally(function () { clearTimeout(timer); });
      function finish(data) {
        if (disposing || quality.get(media) !== entry) return;
        entry.request = null;
        entry.done = Boolean(data);
        entry.data = data || { status: 'unavailable' };
        if (media === primary && settings.normalization !== 'off') ensureEq(false);
        if (media === spare && fade && needsProcessing(spare)) prepareEq(spare);
        applyTrim(media, false);
        if (media === primary) updateQualityUI();
      }
    }
    function deckDb(media) { return normalizationDb(settings.normalization, quality.get(media)?.data); }
    function eqScale() { return headroom(settings.eq ? settings.bands : presets.Flat); }
    function gainScale(media) { return Math.pow(10, (deckDb(media) ?? 0) / 20); }
    function applyTrim(media, immediate) {
      var bank = nodes.get(media);
      if (!bank) return;
      var value = eqScale() * gainScale(media);
      if (value === bank.trimTarget && !immediate && !bank.eqDirty) return;
      var now = context.currentTime;
      bank.trim.gain.cancelScheduledValues(now);
      var hold = bank.eqHold > now;
      var safeValue = hold ? Math.min(eqScale(), bank.eqFloor) * gainScale(media) : value;
      if (immediate || bank.eqDirty) bank.trim.gain.setValueAtTime(safeValue, now);
      else bank.trim.gain.setTargetAtTime(safeValue, now, 0.04);
      if (hold) bank.trim.gain.setTargetAtTime(value, bank.eqHold, 0.04);
      bank.eqDirty = false;
      bank.trimTarget = value;
    }
    function applyEq() {
      nodes.forEach(function (bank, media) {
        var values = settings.eq ? settings.bands : presets.Flat;
        var now = context.currentTime;
        if (bank.eqScale !== eqScale()) {
          bank.eqFloor = Math.min(eqScale(), bank.eqScale, bank.eqHold > now ? bank.eqFloor : 1);
          bank.eqScale = eqScale();
          bank.eqHold = now + 0.18;
          bank.eqDirty = true;
        }
        bank.filters.forEach(function (node, index) { node.gain.setTargetAtTime(values[index], now, 0.025); });
        applyTrim(media, false);
      });
    }
    function needsProcessing(media) { return settings.eq || visualRequested || deckDb(media || primary) !== null; }
    function prepareEq(media) {
      if (!context || context.state !== 'running' || !isLocalMedia(media.src)
        || (media.currentSrc && !isLocalMedia(media.currentSrc))) return false;
      if (nodes.has(media)) return true;
      var bank;
      try {
        var trim = context.createGain();
        var values = settings.eq ? settings.bands : presets.Flat;
        var intended = eqScale() * gainScale(media);
        var initial = !media.paused && !media.muted && media.volume > 0 ? headroom(values) : intended;
        trim.gain.value = initial;
        var filters = bands.map(function (hz, i) {
          var node = context.createBiquadFilter();
          node.type = i === 0 ? 'lowshelf' : i === bands.length - 1 ? 'highshelf' : 'peaking';
          node.frequency.value = Math.min(hz, context.sampleRate / 2 - 1);
          node.Q.value = 0.9;
          node.gain.value = values[i];
          return node;
        });
        var source = context.createMediaElementSource(media);
        bank = { source: source, filters: filters, trim: trim, trimTarget: initial, eqScale: eqScale(), eqHold: 0 };
        nodes.set(media, bank);
        source.connect(filters[0]);
        filters.forEach(function (node, i) { node.connect(filters[i + 1] || trim); });
        trim.connect(context.destination);
        applyTrim(media, false);
        if (visualRequested) window.dispatchEvent(new Event('vibebox:visual-signal'));
        return true;
      } catch (_) {
        eqAvailable = false;
        settings.eq = false;
        if (bank) nativeFallback();
        updateEqUI('Equalizer unavailable in this browser.');
        return false;
      }
    }
    function ensureEq(unlock) {
      if (!eqAvailable || disposing) return;
      var pendingNormalization = settings.normalization !== 'off' && quality.has(primary) && !quality.get(primary).done;
      if (!needsProcessing(primary) && !pendingNormalization && !(fade && spare && needsProcessing(spare))) return;
      if (!isLocalMedia(primary.src || primary.currentSrc)) {
        updateEqUI('Equalizer bypassed for this audio source.');
        return;
      }
      if (!context && unlock) {
        try {
          context = new Ctx();
          context.addEventListener('statechange', function () {
            if (!disposing && context.state !== 'running' && nodes.size) {
              nativeFallback();
              window.dispatchEvent(new Event('vibebox:visual-signal'));
              updateEqUI('Audio processing interrupted. Press Play to resume.');
            }
          });
        } catch (_) { eqAvailable = false; updateEqUI('Equalizer unavailable in this browser.'); return; }
      }
      var media = primary;
      function process() {
        if (media !== primary) return;
        if (needsProcessing(media) && prepareEq(media)) updateEqUI('');
        if (fade && spare && needsProcessing(spare)) prepareEq(spare);
        updateQualityUI();
      }
      if (context && context.state === 'running') {
        process();
      } else if (context && unlock && context.state !== 'closed') {
        updateEqUI('Equalizer waiting for audio permission.');
        context.resume().then(function () {
          process();
        }).catch(function () { updateEqUI('Equalizer bypassed. Audio permission unavailable.'); });
      }
    }
    function releaseVisual(retain) {
      visualInputs.forEach(function (input) { input.disconnect(analyser); });
      visualInputs.clear();
      if (!retain) analyser = null;
    }
    function pruneVisual() {
      if (!analyser) return;
      visualInputs.forEach(function (input) {
        var bank = nodes.get(primary);
        if (bank && input === bank.trim) return;
        input.disconnect(analyser);
        visualInputs.delete(input);
      });
    }
    function visualSignal(active, unlock, retain) {
      visualRequested = active;
      if (!active) { releaseVisual(retain); return null; }
      if (unlock || !nodes.has(primary)) ensureEq(unlock);
      if (disposing || !context || context.state !== 'running' || !nodes.has(primary)) {
        releaseVisual();
        return null;
      }
      if (!analyser) {
        try { analyser = context.createAnalyser(); }
        catch (_) { return null; }
        analyser.minDecibels = -85;
        analyser.maxDecibels = -20;
        analyser.smoothingTimeConstant = 0;
      }
      if (!visualInputs.has(nodes.get(primary).trim)) {
        nodes.get(primary).trim.connect(analyser);
        visualInputs.add(nodes.get(primary).trim);
      }
      if (fade && spare && nodes.has(spare) && !visualInputs.has(nodes.get(spare).trim)) {
        nodes.get(spare).trim.connect(analyser);
        visualInputs.add(nodes.get(spare).trim);
      }
      return analyser;
    }
    function load(url, song) {
      reset();
      if (nodes.has(primary) && (!isLocalMedia(url) || context.state !== 'running')) replaceProcessedMedia(primary);
      if (spare && nodes.has(spare) && (!isLocalMedia(url) || !needsProcessing())) replaceProcessedMedia(spare);
      primary.preload = 'none';
      primary.src = url;
      assignQuality(primary, song, url);
      primary.load();
    }

    var preloadToggle = document.getElementById('np-preload'), gaplessToggle = document.getElementById('np-gapless');
    var fadeSelect = document.getElementById('np-crossfade'), eqToggle = document.getElementById('np-eq');
    var eqPanel = document.getElementById('np-eq-controls'), eqPreset = document.getElementById('np-eq-preset');
    var eqBands = document.getElementById('np-eq-bands'), status = document.getElementById('np-eq-status');
    var normalization = document.getElementById('np-normalization'), qualityStatus = document.getElementById('np-normalization-status');
    var qualityInfo = document.getElementById('np-quality-info'), qualityDetails = normalization?.closest('details');
    var displayedQuality = null;
    function updateQualityUI() {
      if (!normalization) return;
      var entry = quality.get(primary), data = entry?.data;
      var db = deckDb(primary);
      var message = 'Off';
      if (settings.normalization !== 'off') {
        if (!eqAvailable) message = 'Bypassed: Web Audio unavailable';
        else if (!entry) message = 'Bypassed: unsupported source';
        else if (entry.request) message = 'Checking track';
        else if ((!navigator.onLine && db === null) || data?.status === 'offline') message = 'Bypassed: offline audio';
        else if (db === null) message = 'Bypassed: ' + ({
          pending: 'not analyzed', stale: 'outdated analysis', failed: 'analysis failed', unsupported: 'unsupported source',
          unavailable: 'metadata unavailable', analyzed: 'no usable loudness or true peak'
        }[data?.status] || 'metadata unavailable');
        else if (!nodes.has(primary) || context.state !== 'running') message = 'Waiting for audio permission';
        else message = 'Track gain: ' + (db > 0 ? '+' : '') + db.toFixed(1) + ' dB';
      }
      if (qualityStatus.textContent !== message) qualityStatus.textContent = message;
      if (displayedQuality === data) return;
      displayedQuality = data;
      var info = data?.status === 'analyzed' ? [
        ['Codec', typeof data.codec === 'string' && /^[a-z0-9_]{1,32}$/i.test(data.codec) ? data.codec.toUpperCase() : null],
        ['Average bitrate', inRange(data.bitrate, 1, 100000000) ? Math.round(data.bitrate / 1000) + ' kbps' : null],
        ['Sample rate', inRange(data.sampleRate, 1, 768000) ? (data.sampleRate / 1000) + ' kHz' : null],
        ['Channels', inRange(data.channels, 1, 64) ? String(data.channels) : null],
        ['Integrated loudness', inRange(data.integrated, -70, 10) ? data.integrated.toFixed(1) + ' LUFS' : null],
        ['True peak', inRange(data.truePeak, -120, 30) ? data.truePeak.toFixed(1) + ' dBTP' : null],
        ['Loudness range', inRange(data.range, 0, 90) ? data.range.toFixed(1) + ' LU' : null]
      ] : [];
      if (data?.features) {
        var features = data.features;
        var featuresState = ({ analyzed:'Measured (sampled audio)', unknown:'Inconclusive', pending:'Not analyzed',
          stale:'Outdated', failed:'Analysis failed', unsupported:'Unsupported' })[features.status];
        if (featuresState) info.push(['Signal analysis', featuresState]);
        if (features.status === 'analyzed') {
          var formatted = function (key, min, max, unit) {
            return inRange(features[key],min,max) ? Math.round(features[key])+' '+unit : null;
          };
          info.push(['Estimated tempo', formatted('bpm',44,210,'BPM')],
            ['Estimated key', typeof features.key==='string' && /^(?:[A-G]|[ACDFG]#) (?:major|minor)$/.test(features.key) ? features.key : null],
            ['RMS energy', formatted('rmsDbfs',-120,0,'dBFS')],
            ['Spectral centroid', formatted('centroidHz',0,6000,'Hz')],
            ['Spectral bandwidth', formatted('bandwidthHz',0,6000,'Hz')],
            ['85% spectral rolloff', formatted('rolloffHz',0,6000,'Hz')],
            ['Band energy (L / M / H)', ['low','mid','high'].every(function (key) { return inRange(features[key],0,1); })
              ? ['low','mid','high'].map(function (key) { return (features[key]*100).toFixed(0)+'%'; }).join(' / ') : null]);
        }
      }
      qualityInfo.replaceChildren();
      info.forEach(function (pair) {
        if (pair[1] === null) return;
        var label = document.createElement('dt'), value = document.createElement('dd');
        label.textContent = pair[0]; value.textContent = pair[1]; qualityInfo.append(label, value);
      });
      qualityInfo.hidden = !qualityInfo.childElementCount;
    }
    if (normalization) {
      normalization.value = settings.normalization;
      normalization.addEventListener('change', function (event) {
        settings.normalization = Object.hasOwn(targets, normalization.value) ? normalization.value : 'off';
        store();
        requestQuality(primary);
        if (spare && staged) requestQuality(spare);
        if (fade && settings.normalization !== 'off') { fade.protect = true; applyVolume(); }
        if (settings.normalization !== 'off') ensureEq(event.isTrusted || Boolean(navigator.userActivation?.isActive));
        nodes.forEach(function (_, media) { applyTrim(media, false); });
        updateQualityUI();
      });
      qualityDetails.addEventListener('toggle', function () { if (qualityDetails.open) requestQuality(primary); });
      updateQualityUI();
    }
    var sliders = [], outputs = [];
    function updateEqUI(message) {
      if (!eqToggle) return;
      eqToggle.checked = settings.eq;
      eqToggle.disabled = !eqAvailable;
      eqPanel.hidden = !settings.eq;
      eqPreset.value = settings.preset;
      sliders.forEach(function (slider, i) { slider.value = settings.bands[i]; outputs[i].textContent = settings.bands[i] + ' dB'; });
      if (message !== undefined) status.textContent = message;
    }
    function bindControl(input, name, read) {
      if (!input) return;
      input.addEventListener('change', function () { settings[name] = read(input); store(); reset(); sync(); });
    }
    if (preloadToggle) {
      preloadToggle.checked = settings.preload;
      gaplessToggle.checked = settings.gapless;
      fadeSelect.value = String(settings.crossfade);
      bindControl(preloadToggle, 'preload', function (input) { return input.checked; });
      bindControl(gaplessToggle, 'gapless', function (input) { return input.checked; });
      bindControl(fadeSelect, 'crossfade', function (input) { return Number(input.value); });
    }
    if (eqToggle) {
      Object.keys(presets).concat('Custom').forEach(function (name) { eqPreset.add(new Option(name, name)); });
      bands.forEach(function (hz, i) {
        var label = document.createElement('label');
        var name = document.createElement('span');
        name.textContent = hz >= 1000 ? hz / 1000 + ' kHz' : hz + ' Hz';
        var slider = document.createElement('input'), out = document.createElement('output');
        slider.type = 'range'; slider.min = -12; slider.max = 12; slider.step = 1;
        slider.setAttribute('aria-label', name.textContent);
        sliders.push(slider); outputs.push(out);
        slider.addEventListener('input', function () {
          settings.bands[i] = Number(slider.value); settings.preset = 'Custom';
          store(); applyEq(); updateEqUI();
        });
        label.append(name, slider, out); eqBands.append(label);
      });
      eqPreset.addEventListener('change', function () {
        settings.preset = eqPreset.value;
        if (settings.preset !== 'Custom') settings.bands = presets[settings.preset].slice();
        store(); applyEq(); updateEqUI();
      });
      eqToggle.addEventListener('change', function (event) {
        settings.eq = eqAvailable && eqToggle.checked;
        store(); applyEq(); updateEqUI('');
        if (settings.eq) ensureEq(event.isTrusted);
      });
      updateEqUI(eqAvailable ? '' : 'Equalizer unavailable in this browser.');
    }
    window.addEventListener('offline', function () { clearStage(); updateQualityUI(); });
    window.addEventListener('online', function () { requestQuality(primary); sync(); });
    window.addEventListener('vibebox:offline-change', function (event) {
      [primary, spare].forEach(function (media) {
        var entry = quality.get(media);
        if (!entry || event.detail?.url !== entry.url) return;
        // A playing element may still be using a different revision than the saved copy.
        if (entry.request) entry.request.abort();
        quality.set(media, { song: entry.song, url: entry.url, data: { status: 'offline' }, done: true });
        applyTrim(media, false);
      });
      updateQualityUI();
    });
    if (navigator.connection?.addEventListener) navigator.connection.addEventListener('change', sync);
    window.addEventListener('pagehide', function (event) {
      disposing = !event.persisted;
      clearStage();
      if (disposing) { forgetQuality(primary); forgetQuality(spare); }
      if (disposing && context && context.state !== 'closed') {
        releaseVisual();
        Array.from(nodes.keys()).forEach(disconnect);
        context.close().catch(function () {});
      }
    });
    return {
      element: function () { return primary; },
      audio: audio, reset: reset, load: load, update: update, changed: changed, interrupt: interrupt,
      volume: applyVolume, reuse: reuse, finish: completeFade, ensureEq: ensureEq,
      clear: clearStage, retryOnPrevious: retryOnPrevious, visualSignal: visualSignal,
      visualCanStart: function () { return eqAvailable && isLocalMedia(primary.src) && (!context || context.state === 'suspended'); }
    };
  }

  if (typeof module === 'object' && module.exports) module.exports = { fadeGains: fadeGains, fadeWindow: fadeWindow, canPreload: canPreload, headroom: headroom, normalizationDb: normalizationDb, mixGains: mixGains };
  else window.VibeboxAudioEngine = { attach: attach };
})();
