(function () {
  'use strict';

  var tiers = [
    { fps: 15, bands: 16, fft: 512, dpr: 1, layers: 1, points: 3 },
    { fps: 30, bands: 32, fft: 1024, dpr: 1.5, layers: 2, points: 4 },
    { fps: 60, bands: 64, fft: 2048, dpr: 2, layers: 3, points: 5 }
  ];
  var levels = { battery: 0, balanced: 1, high: 2 };
  var maxPixels = 1048576;
  function makeLimiter() {
    var deadline = null;
    function take(now, fps) {
      var interval = 1000 / fps;
      if (deadline === null) { deadline = now + interval; return true; }
      if (now + 0.5 < deadline) return false;
      // Keep the original phase when an rAF callback lands late; never replay missed frames.
      deadline += interval * Math.max(1, 1 + Math.floor((now + 0.5 - deadline) / interval));
      return true;
    }
    take.reset = function () { deadline = null; };
    return take;
  }
  function makeAdaptive() {
    var slow = 0, healthy = 0, changedAt = -Infinity, stalled = 0;
    function reset() { slow = healthy = stalled = 0; changedAt = -Infinity; }
    function sample(now, elapsed, work, fps, painted) {
      if (elapsed <= 0) return 0;
      var budget = 1000 / fps;
      var delta = Math.min(elapsed, 100);
      // rAF spacing is uncapped. A skipped paint adds no rendering cost to this sample.
      if (elapsed > budget * 1.6) stalled += delta;
      else stalled = Math.max(0, stalled - delta * 2);
      var expensive = painted && work > Math.min(12, budget * 0.5);
      if (expensive || stalled >= 260) { slow += expensive ? Math.max(delta, budget) : delta; healthy = 0; }
      else if (!painted) { if (!slow) healthy += delta; }
      else if (work <= 6) { healthy += delta; slow = Math.max(0, slow - budget * 0.65); }
      else { healthy = 0; slow = Math.max(0, slow - delta * 0.2); }
      if (now - changedAt < 3500) return 0;
      var next = slow >= 1000 ? -1 : healthy >= 14000 ? 1 : 0;
      if (next) { changedAt = now; slow = healthy = stalled = 0; }
      return next;
    }
    sample.reset = reset;
    return sample;
  }
  function dimensions(w, h, dpr) {
    var ratio = Math.min(dpr, 1920 / w, 1080 / h, Math.sqrt(maxPixels / (w * h)));
    return [Math.max(1, Math.floor(w * ratio)), Math.max(1, Math.floor(h * ratio))];
  }

  function makeSignal() {
    var bins = new Float32Array(1024), values = new Float32Array(64);
    var edges = new Uint16Array(65), fft = 0, count = 0, rate = 0, oldAnalyser;
    var out = { values: values, bass: 0, mid: 0, treble: 0, phase: 0, quiet: true };
    function sample(analyser, tier, smoothing, dt) {
      var sampleRate = analyser.context.sampleRate;
      if (oldAnalyser !== analyser || analyser.fftSize !== tier.fft) {
        oldAnalyser = analyser;
        if (analyser.fftSize !== tier.fft) analyser.fftSize = tier.fft;
      }
      if (fft !== tier.fft || count !== tier.bands || rate !== sampleRate) {
        fft = tier.fft;
        count = tier.bands;
        rate = sampleRate;
        values.fill(0);
        for (var n = 0; n <= count; n++) {
          var hz = 45 * Math.pow(Math.min(15000, rate / 2) / 45, n / count);
          edges[n] = Math.min(fft / 2 - 1, Math.round(hz * fft / rate));
        }
      }
      analyser.getFloatFrequencyData(bins);
      var bass = 0, mid = 0, treble = 0;
      var attack = 1 - Math.exp(-dt / (28 + smoothing * 0.8));
      var release = 1 - Math.exp(-dt / (155 + smoothing * 2.7));
      for (var i = 0; i < count; i++) {
        var db = -Infinity;
        for (var j = edges[i]; j < Math.max(edges[i] + 1, edges[i + 1]); j++) db = Math.max(db, bins[j]);
        var target = Math.min(1, Math.max(0, (db + 76) / 56));
        values[i] += (target - values[i]) * (target > values[i] ? attack : release);
        if (target === 0 && values[i] < 0.002) values[i] = 0;
        if (i < count * 0.31) bass = Math.max(bass, values[i]);
        else if (i < count * 0.68) mid = Math.max(mid, values[i]);
        else treble = Math.max(treble, values[i]);
      }
      out.bass = bass;
      out.mid = mid;
      out.treble = treble;
      out.quiet = bass === 0 && mid === 0 && treble === 0;
      out.phase = (out.phase + dt * 0.00062 * (bass + mid * 0.25)) % (2 * Math.PI);
      return out;
    }
    sample.reset = function () { values.fill(0); out.bass = out.mid = out.treble = out.phase = 0; out.quiet = true; oldAnalyser = null; };
    sample.rest = out;
    return sample;
  }

  function makeRenderer(canvas) {
    var ctx = canvas.getContext('2d');
    if (!ctx) return null;
    var w = 0, h = 0, fills = [];
    function palette(color, light) {
      var ink = light ? '#564488' : '#c9b9f0';
      var colors = [color, light ? '#8067af' : '#9782c6', light ? '#607dac' : '#6885ae'];
      fills = colors.map(function (tint) {
        var gradient = ctx.createLinearGradient(w * 0.03, h * 0.49, w * 0.88, h * 0.91);
        gradient.addColorStop(0, 'transparent');
        gradient.addColorStop(0.43, tint);
        gradient.addColorStop(0.76, ink);
        gradient.addColorStop(1, 'transparent');
        return gradient;
      });
    }
    function draw(preset, data, tier, intensity) {
      ctx.clearRect(0, 0, w, h);
      if (preset === 'spectrum') {
        var step = w * 0.76 / tier.bands, middle = h * 0.76;
        var width = Math.max(1, step * 0.43);
        ctx.fillStyle = fills[0];
        ctx.globalAlpha = 0.23 * intensity;
        ctx.beginPath();
        for (var i = 0; i < tier.bands; i++) {
          var x = w * 0.12 + (i + 0.5) * step;
          var size = h * (0.0015 + Math.pow(data.values[i], 1.45) * 0.13 * intensity);
          if (ctx.roundRect) ctx.roundRect(x - width / 2, middle - size, width, size * 2, Math.min(width / 2, size));
          else ctx.rect(x - width / 2, middle - size, width, size * 2);
        }
        ctx.fill();
      } else for (var layer = 0; layer < tier.layers; layer++) {
        var base = h * (0.69 + layer * 0.065 - data.bass * 0.033 * intensity);
        var amp = h * (0.027 + (data.bass * 0.075 + data.mid * 0.052) * intensity);
        var phase = data.phase + layer * 0.8 + data.treble * 0.13;
        var stepWidth = w / tier.points;
        ctx.beginPath();
        var startY = base + Math.sin(phase) * amp, startSlope = Math.cos(phase);
        ctx.moveTo(0, startY);
        for (var seg = 0; seg < tier.points; seg++) {
          var end = (seg + 1) * stepWidth, angle = phase + (seg + 1) * 5.8 / tier.points;
          var endY = base + Math.sin(angle) * amp, endSlope = Math.cos(angle);
          var tangent = amp * 5.8 / (3 * tier.points);
          ctx.bezierCurveTo(end - stepWidth * 2 / 3, startY + startSlope * tangent,
            end - stepWidth / 3, endY - endSlope * tangent, end, endY);
          startY = endY; startSlope = endSlope;
        }
        if (preset === 'liquid') {
          ctx.globalAlpha = (0.32 - layer * 0.06) * intensity;
          ctx.lineWidth = Math.max(2, h * (0.007 + data.mid * 0.009));
          ctx.strokeStyle = fills[layer];
          ctx.stroke();
        } else {
          ctx.lineTo(w, h);
          ctx.lineTo(0, h);
          ctx.closePath();
          ctx.globalAlpha = (0.22 - layer * 0.045) * intensity;
          ctx.fillStyle = fills[layer];
          ctx.fill();
        }
      }
      ctx.globalAlpha = 1;
    }
    return {
      resize: function (width, height) { canvas.width = w = width; canvas.height = h = height; },
      palette: palette, draw: draw
    };
  }

  function attach(audio, engine, options) {
    var stage = document.getElementById('np-motion-stage'), halo = document.getElementById('np-motion-halo');
    if (!stage || !halo || typeof ResizeObserver !== 'function') return null;
    var overlay = document.getElementById('now-playing');
    var expanded = document.getElementById('np-motion-controls'), status = document.getElementById('np-motion-status');
    var startButton = document.getElementById('np-motion-start');
    var reduced = matchMedia('(prefers-reduced-motion: reduce)'), mobile = matchMedia('(max-width: 767.98px)');
    var key = options.scope ? 'vb-player-preferences:' + options.scope : null;
    function read() { try { return key ? JSON.parse(localStorage.getItem(key)) || {} : {}; } catch (_) { return {}; } }
    var prefs = Object.assign({
      preset: 'off', quality: 'auto', intensity: 65, smoothing: 55, color: true, pause: true
    }, read().motion);
    var visible = false, disposed = false, frame = 0, canvas = null, renderer = null;
    var quality, qualityStep = 0, lastPaint = 0, lastFrame = 0, currentPalette = '';
    var paintTier, limiter = makeLimiter(), adaptive = makeAdaptive();
    var geometry = { width: 0, height: 0 }, resizeNeeded = true, canUseCanvas = true, signal = makeSignal();
    var sceneVisible = false, light = false, tint = '', intensity = 0.65, paintDirty = true, wasQuiet = false;
    var primarySignal = null;
    var life = new AbortController();
    function listen(target, event, fn) { target.addEventListener(event, fn, { signal: life.signal }); }
    function initialTier() {
      if (prefs.quality !== 'auto') return Math.min(mobile.matches ? 1 : 2, levels[prefs.quality] ?? 1);
      return mobile.matches || (navigator.hardwareConcurrency || 4) < 6 ? 1 : 2;
    }
    quality = initialTier();
    function rebuildTier() {
      var base = tiers[quality], economy = tiers[Math.max(0, quality - 1)];
      paintTier = {
        fps: base.fps, layers: qualityStep >= 2 ? Math.max(1, base.layers - 1) : base.layers,
        dpr: qualityStep >= 3 ? economy.dpr : base.dpr,
        bands: qualityStep >= 4 ? economy.bands : base.bands,
        fft: qualityStep >= 4 ? economy.fft : base.fft,
        points: qualityStep >= 4 ? economy.points : base.points,
        glow: quality > 0 && qualityStep < 1
      };
      resizeNeeded = paintDirty = true;
    }
    rebuildTier();
    var resize = new ResizeObserver(function (entries) {
      var rect = entries[0].contentRect;
      if (geometry.width === rect.width && geometry.height === rect.height) return;
      geometry.width = rect.width;
      geometry.height = rect.height;
      resizeNeeded = paintDirty = true;
      if (!frame) refresh(false);
    });
    function updateAppearance() {
      var nextTint = (prefs.color && overlay.style.getPropertyValue('--np-cover-color').trim()) || '#8066bc';
      var nextLight = document.documentElement.dataset.theme === 'light';
      if (tint !== nextTint || light !== nextLight) {
        tint = nextTint; light = nextLight;
        currentPalette = '';
        paintDirty = true;
        halo.style.setProperty('--np-motion-color', tint);
      }
    }
    var theme = new MutationObserver(function () {
      updateAppearance();
      if (!frame && paintDirty) refresh(false);
    });
    // Observe visibility out of band rather than forcing layout from the draw loop.
    var visibility = new ResizeObserver(function (entries) {
      var rect = entries[0].contentRect;
      var next = rect.width > 0 && rect.height > 0;
      if (sceneVisible === next) return;
      sceneVisible = next;
      refresh(false);
    });
    var observed = false;

    function updateStatus(value) { if (status.textContent !== value) status.textContent = value; }
    function setupSurface() {
      var orb = prefs.preset === 'orb';
      stage.hidden = orb;
      halo.hidden = !orb;
      if (!observed) {
        theme.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
        theme.observe(overlay, { attributes: true, attributeFilter: ['style'] });
        observed = true;
      }
      updateAppearance();
      if (!orb && !canvas && canUseCanvas) {
        canvas = document.createElement('canvas');
        renderer = makeRenderer(canvas);
        if (!renderer) { canvas = null; canUseCanvas = false; return; }
        stage.append(canvas);
        resize.observe(stage);
        resizeNeeded = true;
      }
      if (canvas) {
        if (orb) resize.unobserve(stage);
        else resize.observe(stage);
      }
    }
    function releaseCanvas() {
      if (!canvas) return;
      resize.unobserve(stage);
      canvas.width = canvas.height = 1;
      canvas.remove();
      canvas = renderer = null;
      geometry.width = geometry.height = 0;
    }
    function paint(data) {
      var tier = paintTier;
      if (data.quiet && wasQuiet && !paintDirty) return;
      wasQuiet = data.quiet;
      paintDirty = false;
      if (prefs.preset === 'orb') {
        halo.style.opacity = (0.24 + (tier.glow ? data.bass * 0.19 : 0)) * intensity;
        halo.style.transform = 'scale(' + (1 + data.bass * 0.09 * intensity) + ')';
      } else if (renderer) {
        if (resizeNeeded) {
          if (geometry.width <= 0 || geometry.height <= 0) { paintDirty = true; return; }
          var size = dimensions(geometry.width, geometry.height, Math.min(tier.dpr, devicePixelRatio || 1, mobile.matches ? 1.5 : 2));
          if (canvas.width !== size[0] || canvas.height !== size[1]) {
            renderer.resize(size[0], size[1]);
            currentPalette = '';
          }
          resizeNeeded = false;
        }
        if (!currentPalette) { renderer.palette(tint, light); currentPalette = tint; }
        renderer.draw(prefs.preset, data, tier, intensity);
      }
    }
    function adapt(now, elapsed, cost, painted) {
      if (prefs.quality !== 'auto') return;
      var change = adaptive(now, elapsed, cost, tiers[quality].fps, painted);
      if (change < 0) {
        if (quality === 0) return;
        if (qualityStep < 4) qualityStep = prefs.preset === 'orb' ? 4 : qualityStep + 1;
        else { quality--; qualityStep = 0; limiter.reset(); }
      } else if (change > 0) {
        if (qualityStep) qualityStep = prefs.preset === 'orb' ? 0 : qualityStep - 1;
        else if (quality < (mobile.matches ? 1 : 2)) { quality++; qualityStep = 4; limiter.reset(); }
        else return;
      } else return;
      rebuildTier();
    }
    function stop(release) {
      cancelAnimationFrame(frame);
      frame = lastPaint = lastFrame = 0;
      limiter.reset();
      adaptive.reset();
      paintDirty = true;
      primarySignal = null;
      signal.reset();
      if (engine) engine.visualSignal(false, false, !release);
      if (release) {
        releaseCanvas();
        if (observed) { theme.disconnect(); observed = false; }
        stage.hidden = halo.hidden = true;
        currentPalette = '';
      }
    }
    function render(now) {
      frame = 0;
      if (!visible || !sceneVisible || disposed || document.hidden || reduced.matches || (prefs.pause && audio.paused)) { refresh(false); return; }
      var elapsed = lastFrame ? now - lastFrame : 0;
      lastFrame = now;
      var cost = 0;
      var painted = limiter(now, tiers[quality].fps);
      if (painted) {
        var start = performance.now();
        primarySignal = engine && engine.visualSignal(true, false);
        if (!primarySignal) { refresh(false); return; }
        paint(signal(primarySignal, paintTier, prefs.smoothing, Math.min(100, lastPaint ? now - lastPaint : 17)));
        lastPaint = now;
        cost = performance.now() - start;
      }
      adapt(now, elapsed, cost, painted);
      frame = requestAnimationFrame(render);
    }
    function refresh(unlock) {
      var enabled = prefs.preset !== 'off';
      expanded.hidden = !enabled;
      startButton.hidden = true;
      if (!visible || !sceneVisible || disposed || !enabled || document.hidden) {
        stop(true);
        updateStatus('');
        return;
      }
      setupSurface();
      if (reduced.matches || (prefs.pause && audio.paused)) {
        stop(false);
        paint(signal.rest);
        updateStatus(reduced.matches ? 'Reduced motion' : '');
        return;
      }
      primarySignal = engine && engine.visualSignal(true, unlock);
      if (!primarySignal || (!renderer && prefs.preset !== 'orb')) {
        cancelAnimationFrame(frame);
        frame = 0;
        if (primarySignal && engine) engine.visualSignal(false, false);
        signal.reset();
        paint(signal.rest);
        updateStatus('Visualizer unavailable for this audio source.');
        startButton.hidden = !engine || !engine.visualCanStart();
        return;
      }
      updateStatus('');
      if (!frame) frame = requestAnimationFrame(render);
    }
    var controls = ['preset', 'quality', 'intensity', 'smoothing', 'color', 'pause'];
    function savePreference(unlock) {
      if (key) { try { localStorage.setItem(key, JSON.stringify(Object.assign(read(), { motion: prefs }))); } catch (_) {} }
      paintDirty = true;
      refresh(unlock);
    }
    controls.forEach(function (name) {
      var input = document.getElementById('np-motion-' + name);
      if (input.type === 'checkbox') input.checked = prefs[name];
      else input.value = prefs[name];
      if (input.tagName === 'SELECT' && !input.value) { prefs[name] = name === 'preset' ? 'off' : 'auto'; input.value = prefs[name]; }
      listen(input, input.type === 'range' ? 'input' : 'change', function (event) {
        prefs[name] = input.type === 'checkbox' ? input.checked : input.type === 'range' ? Number(input.value) : input.value;
        if (name === 'quality') { quality = initialTier(); qualityStep = 0; adaptive.reset(); limiter.reset(); rebuildTier(); }
        if (name === 'intensity') intensity = Number(prefs.intensity) / 100;
        savePreference(event.isTrusted);
      });
    });
    listen(startButton, 'click', function () { refresh(true); });
    ['play', 'playing', 'pause', 'ended', 'emptied', 'error'].forEach(function (event) {
      audio.addEventListener(event, function () { refresh(false); }, { signal: life.signal });
    });
    // A suspended context can become available after the user-gesture promise resolves.
    listen(window, 'vibebox:visual-signal', function () { queueMicrotask(function () { refresh(false); }); });
    listen(reduced, 'change', function () { refresh(false); });
    intensity = Math.max(0.2, Math.min(1, Number(prefs.intensity) / 100 || 0.65));
    listen(mobile, 'change', function () { quality = initialTier(); qualityStep = 0; adaptive.reset(); limiter.reset(); rebuildTier(); refresh(false); });
    listen(document, 'visibilitychange', function () { refresh(false); });
    listen(document, 'submit', function (event) {
      if (event.target.action === options.logoutUrl) close();
    });
    listen(window, 'pagehide', function (event) {
      close();
      if (!event.persisted) { disposed = true; life.abort(); resize.disconnect(); }
    });
    function close() {
      visible = false;
      visibility.disconnect();
      refresh(false);
    }
    return {
      showDefault: function () {
        if (prefs.preset !== 'off') return;
        document.getElementById('np-motion-preset').value = prefs.preset = 'ambient';
        savePreference(Boolean(navigator.userActivation && navigator.userActivation.isActive));
      },
      open: function (unlock) {
        visible = true;
        sceneVisible = overlay.getClientRects().length > 0;
        visibility.observe(overlay);
        refresh(unlock);
      },
      sync: function () { refresh(false); },
      close: close
    };
  }

  if (typeof module === 'object' && module.exports) module.exports = { makeLimiter: makeLimiter, makeAdaptive: makeAdaptive, dimensions: dimensions, makeSignal: makeSignal, tiers: tiers };
  else window.VibeboxMotion = { attach: attach };
})();
