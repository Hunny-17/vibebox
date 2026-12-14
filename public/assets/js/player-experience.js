(function () {
  'use strict';

  function attach(audio, actions) {
    var overlay = document.getElementById('now-playing');
    var mode = document.getElementById('np-focus-mode');
    if (!overlay || !mode) return null;
    var full = document.getElementById('np-motion-fullscreen');
    var settings = document.getElementById('np-settings');
    var handle = document.getElementById('np-drag-handle');
    var queueToggle = document.getElementById('np-queue-toggle');
    var queueList = document.getElementById('np-queue-list');
    var mini = document.getElementById('player-info');
    var gestures = document.getElementById('np-gestures');
    var narrow = matchMedia('(max-width: 767.98px)');
    var settingsKey = actions.scope ? 'vb-player-preferences:' + actions.scope : null;
    var idle = 0, fallback = false, fullEpoch = 0, floatEpoch = 0, floating = null, opening = false;
    var visible = function () { return overlay.style.display !== 'none'; };

    function prefs() {
      try { return settingsKey ? JSON.parse(localStorage.getItem(settingsKey)) || {} : {}; }
      catch (error) { return {}; }
    }
    function setGestures() {
      document.documentElement.toggleAttribute('data-player-gestures', gestures.checked);
    }
    gestures.checked = prefs().gestures !== false;
    setGestures();
    gestures.addEventListener('change', function () {
      setGestures();
      if (settingsKey) {
        try { localStorage.setItem(settingsKey, JSON.stringify(Object.assign(prefs(), { gestures: gestures.checked }))); }
        catch (error) {}
      }
    });

    function wake() {
      clearTimeout(idle);
      idle = 0;
      overlay.removeAttribute('data-chrome-idle');
      if (!visible() || !overlay.hasAttribute('data-immersive')) return;
      idle = setTimeout(function () {
        idle = 0;
        if (visible() && !overlay.contains(document.activeElement) && settings.hidden && queueList.hidden) {
          overlay.setAttribute('data-chrome-idle', '');
        }
      }, 3600);
    }
    function queueOpen(on) {
      queueList.hidden = !on;
      queueToggle.setAttribute('aria-expanded', String(on));
      wake();
    }
    function applyFocus(activate) {
      overlay.dataset.focus = mode.value;
      if (mode.value === 'lyrics') actions.lyrics();
      if (mode.value === 'visualizer' && activate) actions.visualizer();
      wake();
    }
    function fullState() {
      var active = fallback || document.fullscreenElement === overlay;
      var wasActive = overlay.hasAttribute('data-immersive');
      overlay.toggleAttribute('data-immersive', active);
      full.setAttribute('aria-pressed', String(active));
      full.title = active ? 'Exit immersive view' : 'Immersive fullscreen';
      full.setAttribute('aria-label', full.title);
      if (active && !wasActive) queueOpen(false);
      wake();
    }
    function endFull() {
      ++fullEpoch;
      fallback = false;
      if (document.fullscreenElement === overlay) document.exitFullscreen().catch(function () {});
      fullState();
    }
    full.addEventListener('click', async function (event) {
      if (overlay.hasAttribute('data-immersive')) { endFull(); return; }
      var request = ++fullEpoch;
      try {
        if (!event.isTrusted || !document.fullscreenEnabled || !overlay.requestFullscreen) throw new Error('Unavailable');
        await overlay.requestFullscreen();
        if ((!visible() || request !== fullEpoch) && document.fullscreenElement === overlay) endFull();
      } catch (error) {
        if (visible() && request === fullEpoch) { fallback = true; fullState(); }
      }
    });
    document.addEventListener('fullscreenchange', fullState);
    mode.addEventListener('change', function () { applyFocus(true); });
    queueToggle.addEventListener('click', function () { queueOpen(queueList.hidden); });
    narrow.addEventListener('change', function () { queueOpen(!narrow.matches && !overlay.hasAttribute('data-immersive')); });
    queueOpen(!narrow.matches);
    ['pointermove', 'pointerdown', 'keydown', 'focusin', 'focusout'].forEach(function (type) {
      overlay.addEventListener(type, function (event) {
        // Moving the pointer alone must not take focus from a keyboard user.
        if (type === 'pointerdown' && !event.target.closest('button, a, input, select, summary, [tabindex]') &&
            overlay.contains(document.activeElement)) document.activeElement.blur();
        wake();
      }, { passive: true });
    });
    handle.addEventListener('click', function () { actions.close(); });

    function swipe(target, axis, done, allowControl) {
      var start = null, suppressClickUntil = 0;
      function cancel() { start = null; }
      target.addEventListener('pointerdown', function (event) {
        suppressClickUntil = 0;
        if (event.pointerType !== 'touch' || !event.isPrimary || !gestures.checked ||
            (!allowControl && event.target.closest('button, a, input, select, [role="slider"]'))) { cancel(); return; }
        start = { id: event.pointerId, x: event.clientX, y: event.clientY };
      }, { passive: true });
      // A second finger can start outside the gesture surface while zooming.
      document.addEventListener('pointerdown', function (event) {
        if (start && event.pointerType === 'touch' && !event.isPrimary) cancel();
      }, { passive: true, capture: true });
      function offset(event) {
        var dx = event.clientX - start.x, dy = event.clientY - start.y;
        return axis === 'x' ? [dx, dy] : [dy, dx];
      }
      target.addEventListener('pointermove', function (event) {
        if (!start || event.pointerId !== start.id || start.locked) return;
        var delta = offset(event), main = Math.abs(delta[0]), cross = Math.abs(delta[1]);
        if (Math.max(main, cross) < 12) return;
        if (cross >= main * 0.75) cancel();
        else start.locked = true;
      }, { passive: true });
      target.addEventListener('pointerup', function (event) {
        if (!start || event.pointerId !== start.id) return;
        var delta = offset(event);
        cancel();
        if (!gestures.checked || Math.abs(delta[0]) < 44 || Math.abs(delta[1]) >= Math.abs(delta[0]) * 0.75) return;
        suppressClickUntil = performance.now() + 350;
        done(delta[0]);
      }, { passive: true });
      target.addEventListener('pointercancel', cancel, { passive: true });
      target.addEventListener('lostpointercapture', cancel, { passive: true });
      target.addEventListener('click', function (event) {
        if (event.detail && performance.now() < suppressClickUntil) {
          event.preventDefault();
          event.stopImmediatePropagation();
          suppressClickUntil = 0;
        }
      }, true);
    }
    swipe(document.getElementById('np-art-wrap'), 'x', function (dx) { if (dx < 0) actions.next(); else actions.prev(); });
    swipe(mini, 'y', function (dy) { if (dy < 0) actions.open(); });
    swipe(handle, 'y', function (dy) { if (dy > 0) actions.close(); }, true);

    function disposeFloat(restoreFocus) {
      ++floatEpoch;
      opening = false;
      if (!floating) return;
      var old = floating;
      floating = null;
      old.dispose();
      if (restoreFocus && !visible()) mini.focus({ preventScroll: true });
    }
    function mountFloat(pip) {
      var doc = pip ? pip.document : document;
      var root = doc.importNode(document.getElementById('vb-floating-template').content, true).firstElementChild;
      var observer = null, abort = new AbortController();
      var play = root.querySelector('[data-float-action="toggle"]');
      var seek = root.querySelector('input');
      var buffered = root.querySelector('[data-float-buffer]');
      var time = root.querySelector('[data-float-time]');
      var image = root.querySelector('img');
      var initial = root.querySelector('[data-float-initial]');
      var title = root.querySelector('[data-float-title]');
      var artist = root.querySelector('[data-float-artist]');
      var lastTrack, lastRanges, lastPlaying;
      if (pip) {
        doc.title = 'Vibebox';
        doc.body.classList.add('vb-pip-document');
        var sourceStyle = document.querySelector('[data-player-styles]');
        // Reuse the loaded same-origin sheet; the PiP document need not fetch it again.
        try {
          var style = doc.createElement('style');
          style.textContent = Array.from(sourceStyle.sheet.cssRules, function (rule) { return rule.cssText; }).join('\n');
          doc.head.append(style);
        } catch (error) {
          var link = doc.createElement('link');
          link.rel = 'stylesheet';
          link.href = sourceStyle.href;
          doc.head.append(link);
        }
        function theme() { doc.documentElement.dataset.theme = document.documentElement.dataset.theme || 'dark'; }
        theme();
        observer = new MutationObserver(theme);
        observer.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
        pip.addEventListener('pagehide', function () { disposeFloat(false); }, { signal: abort.signal });
      }
      doc.body.append(root);

      function sync() {
        var song = actions.track();
        if (!song) return;
        if (song !== lastTrack) {
          title.textContent = song.title;
          artist.textContent = song.artist;
          initial.textContent = song.initials || '?';
          initial.hidden = Boolean(song.cover);
          image.hidden = !song.cover;
          if (song.cover) image.src = new URL(song.cover, location.href).href;
          else image.removeAttribute('src');
          lastTrack = song;
        }
        var playing = !audio.paused && !audio.ended;
        if (playing !== lastPlaying) {
          play.setAttribute('aria-label', playing ? 'Pause' : 'Play');
          play.querySelector('path').setAttribute('d', playing ? 'M6 5h4v14H6zM14 5h4v14h-4z' : 'M8 5v14l11-7z');
          lastPlaying = playing;
        }
        var length = Number.isFinite(audio.duration) && audio.duration > 0 && !audio.error ? audio.duration : 0;
        var position = length ? Math.min(length, audio.currentTime || 0) : 0;
        seek.max = String(length);
        seek.disabled = !length;
        seek.value = String(position);
        seek.setAttribute('aria-valuetext', actions.current(position));
        time.textContent = actions.current(position) + ' / ' + actions.current(length);
        var ranges = [], source = document.querySelector('[data-player-setting="buffered"]').checked && audio.buffered;
        if (length && source) {
          for (var i = 0; i < source.length; i++) ranges.push([source.start(i) * 100 / length, source.end(i) * 100 / length]);
        }
        var rangeKey = JSON.stringify(ranges);
        if (rangeKey !== lastRanges) {
          buffered.replaceChildren.apply(buffered, ranges.map(function (range) {
            var span = doc.createElement('i');
            span.style.left = range[0] + '%';
            span.style.width = (range[1] - range[0]) + '%';
            return span;
          }));
          lastRanges = rangeKey;
        }
      }
      image.addEventListener('error', function () { image.hidden = true; initial.hidden = false; });
      root.addEventListener('click', function (event) {
        var button = event.target.closest('[data-float-action]');
        if (!button) return;
        switch (button.dataset.floatAction) {
          case 'open': disposeFloat(false); if (pip) window.focus(); actions.open(); break;
          case 'close': disposeFloat(!pip); break;
          case 'toggle': actions.toggle(); sync(); break;
          case 'next': actions.next(); break;
          case 'prev': actions.prev(); break;
        }
      });
      seek.addEventListener('input', function () { audio.currentTime = Number(seek.value); });
      var events = ['timeupdate', 'progress', 'loadedmetadata', 'durationchange', 'seeked', 'playing', 'pause', 'ended', 'emptied', 'error'];
      events.forEach(function (type) { audio.addEventListener(type, sync); });
      floating = {
        pip: pip,
        sync: sync,
        dispose: function () {
          abort.abort();
          events.forEach(function (type) { audio.removeEventListener(type, sync); });
          if (observer) observer.disconnect();
          root.remove();
          if (pip && !pip.closed) pip.close();
        }
      };
      sync();
      root.querySelector('[data-float-action="close"]').focus({ preventScroll: true });
    }
    document.getElementById('np-floating').addEventListener('click', async function (event) {
      if (!event.isTrusted || opening || !actions.track()) return;
      disposeFloat(false);
      opening = true;
      var request = ++floatEpoch;
      var pip = null;
      if (window.documentPictureInPicture) {
        try { pip = await window.documentPictureInPicture.requestWindow({ width: 340, height: 240 }); }
        catch (error) {}
      }
      if (request !== floatEpoch || !visible()) { if (pip) pip.close(); if (request === floatEpoch) opening = false; return; }
      opening = false;
      actions.close();
      mountFloat(pip);
    });
    window.addEventListener('pagehide', function () { disposeFloat(false); clearTimeout(idle); });
    function onLogout(event) {
      var target = event.target.closest('a[href], form[action]');
      if (target && (target.href || target.action) === actions.logoutUrl) disposeFloat(false);
    }
    document.addEventListener('submit', onLogout, true);
    document.addEventListener('click', onLogout, true);

    return {
      opened: function () { disposeFloat(false); applyFocus(false); },
      closed: function () { endFull(); },
      focusMode: function () { return mode.value; },
      sync: function () { if (floating) floating.sync(); },
      escape: function () {
        if (fallback) { endFull(); return true; }
        if (document.fullscreenElement === overlay) { endFull(); return true; }
        if (!visible() && floating && !floating.pip) { disposeFloat(true); return true; }
        if (visible()) { actions.close(); return true; }
        return false;
      }
    };
  }

  window.VibeboxPlayerExperience = { attach: attach };
})();
