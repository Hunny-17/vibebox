(function () {
  'use strict';

  var audio = document.getElementById('player-audio');
  if (!audio) return;

  var bar = document.getElementById('player-bar');
  var art = document.getElementById('player-art');
  var title = document.getElementById('player-title');
  var artist = document.getElementById('player-artist');
  var btnPlay = document.getElementById('btn-play');
  var btnPrev = document.getElementById('btn-prev');
  var btnNext = document.getElementById('btn-next');
  var btnShuffle = document.getElementById('btn-shuffle');
  var btnRepeat = document.getElementById('btn-repeat');
  var btnRadio = document.getElementById('btn-radio');
  var btnSpeed = document.getElementById('btn-speed');
  var npSpeed = document.getElementById('np-speed');
  var btnVolume = document.getElementById('btn-volume');
  var btnQueueToggle = document.getElementById('btn-queue');
  var progress = document.getElementById('player-progress');
  var progressFilled = document.getElementById('player-progress-filled');
  var currentTime = document.getElementById('player-current');
  var duration = document.getElementById('player-duration');
  var volumeSlider = document.getElementById('player-volume-slider');
  var volumeFilled = document.getElementById('player-volume-filled');
  var queuePanel = document.getElementById('queue-panel');
  var btnQueueClose = document.getElementById('btn-queue-close');

  var npOverlay = document.getElementById('now-playing');
  var npBackdrop = document.getElementById('np-backdrop');
  var npArtWrap = document.getElementById('np-art-wrap');
  var npArt = document.getElementById('np-art');
  var npTitle = document.getElementById('np-title');
  var npArtist = document.getElementById('np-artist');
  var npPlay = document.getElementById('np-play');
  var npPrev = document.getElementById('np-prev');
  var npNext = document.getElementById('np-next');
  var npShuffle = document.getElementById('np-shuffle');
  var npRepeat = document.getElementById('np-repeat');
  var npClose = document.getElementById('np-close');
  var npVolume = document.getElementById('np-volume');
  var npVolumeSlider = document.getElementById('np-volume-slider');
  var npVolumeFilled = document.getElementById('np-volume-filled');
  var npProgress = document.getElementById('np-progress');
  var npProgressFilled = document.getElementById('np-progress-filled');
  var miniProgressFilled = document.getElementById('player-mini-played');
  var npCurrent = document.getElementById('np-current');
  var npDuration = document.getElementById('np-duration');
  var npLyricsBtn = document.getElementById('np-lyrics-btn');
  var npLyricsSection = document.getElementById('np-lyrics-section');
  var npLyricsContent = document.getElementById('np-lyrics-content');
  var playerInfo = document.getElementById('player-info');

  var artBg = '';

  var queue = [];
  var currentSong = null;
  var shuffle = localStorage.getItem('vibebox-shuffle') === 'true';
  var repeat = localStorage.getItem('vibebox-repeat') || 'none';
  var radio = false;
  var savedVolume = parseFloat(localStorage.getItem('vibebox-volume'));
  var volume = Number.isFinite(savedVolume) ? Math.min(1, Math.max(0, savedVolume)) : 1;
  var isPlaying = false;
  var playHistory = [];
  var shufflePool = null;
  var contextIndex = -1;
  var fixedContextOrder = false;
  var radioRequest = null;
  var playedForRadio = [];
  var autoSteps = 0;
  var lyricsRequest = null;
  var playerScope = audio.dataset.playerScope;
  var radioKey = playerScope ? 'vb-radio:' + playerScope : null;
  try { radio = Boolean(radioKey && localStorage.getItem(radioKey) === 'true'); } catch (error) {}
  var queueKey = playerScope ? 'vibebox-queue:' + playerScope : null;
  var stateKey = playerScope ? 'vb_state:' + playerScope : null;
  var autoplayKey = playerScope ? 'vb-autoplay:' + playerScope : null;
  var autoplayControl = document.getElementById('np-autoplay');
  var autoplay = false;
  try { autoplay = Boolean(autoplayKey && localStorage.getItem(autoplayKey) === '1'); } catch (error) {}
  if (autoplayControl) {
    autoplayControl.checked = autoplay;
    autoplayControl.addEventListener('change',function () {
      autoplay=autoplayControl.checked;
      autoSteps=0;
      cancelRadio();
      try { if (autoplayKey) localStorage.setItem(autoplayKey,autoplay?'1':'0'); } catch (error) {}
    });
  }
  var playbackContext = [];
  var queueView = window.VibeboxQueue && window.VibeboxQueue.attach({
    items: function () { return queue; },
    current: function () { return currentSong; },
    context: function () { return playbackContext; },
    play: function (id) { takeQueueEntry(id, true); },
    remove: function (id) { takeQueueEntry(id, false); },
    move: moveQueueEntry,
    clear: clearQueue
  });
  var experience;
  var playRequestId = 0;
  var playAttemptId = 0;
  var buffering = null;
  var bufferStatus = document.getElementById('player-buffer-status');
  var npBufferStatus = document.getElementById('np-buffer-status');
  var lastStateSave = 0;
  var contextSource = 0;
  var playbackData = playerScope && window.VibeboxPlaybackData && window.VibeboxPlaybackData.attach({base: BASE_URL, csrf: CSRF_TOKEN});
  function activeDeck() { return engine ? engine.element() : audio; }
  function sourceFor(options) {
    return options.source ?? (options.fromQueue ? 1 : contextSource);
  }
  var engine = window.VibeboxAudioEngine && window.VibeboxAudioEngine.attach(audio, {
    scope: playerScope,
    volume: function () { return volume; },
    deckStart: function (media, next) { if (playbackData) playbackData.bind(media, next.song, sourceFor(next), true); },
    deckEnd: function (media, outcome) { if (playbackData) playbackData.end(media, outcome); },
    mediaPath: new URL(BASE_URL + '/public/uploads/songs/', location.href).pathname,
    metadata: async function (song, url, signal) {
      if (!song || !/^\d+$/.test(String(song.id))) return null;
      if (window.VibeboxOffline && await window.VibeboxOffline.isSaved(song.src)) return { status: 'offline' };
      if (signal.aborted) return null;
      var res = await fetch(BASE_URL + '/songs/audio-quality?id=' + encodeURIComponent(song.id),
        { signal: signal, cache: 'no-store', headers: { Accept: 'application/json' } });
      if (!res.ok) return null;
      var data = await res.json();
      if ((data.status==='analyzed' || data.features?.status==='analyzed') &&
          decodeURIComponent(new URL(url).pathname.split('/').pop()) !== data.source) {
        return { status: 'stale' };
      }
      return data;
    },
    peek: function () {
      var plan = nextPlan(true, false);
      return plan && { song: plan.song, fromQueue: plan.fromQueue, source: plan.source, url: playbackUrl(plan.song.src) };
    },
    accept: function (next) {
      nextPlan(true, true);
      playSong(next.song, { fromQueue: next.fromQueue, handedOff: true, source: next.source });
    },
    mayAdvance: function () { return !clip && (!extras || !extras.blocksAdvance()); },
    nativeFallback: function () {
      if (playbackData && currentSong) playbackData.bind(activeDeck(), currentSong, 6);
      ++playAttemptId;
      listenTick = null;
      setBuffering(false);
      updatePlayUI(false);
    }
  });
  if (engine) audio = engine.audio;
  var motion = window.VibeboxMotion && window.VibeboxMotion.attach(audio, engine, {
    scope: playerScope, logoutUrl: new URL(BASE_URL + '/logout', location.href).href
  });
  var extras = window.VibeboxPlayerExtras && window.VibeboxPlayerExtras.attach(audio, {
    scope: playerScope,
    logoutUrl: new URL(BASE_URL + '/logout', location.href).href,
    sleepChanged: function () { if (engine) engine.changed(); },
    pause: function () {
      ++playAttemptId;
      cancelRadio();
      if (engine) engine.reset();
      audio.pause();
      setBuffering(false);
      updatePlayUI(false);
    }
  });

  audio.volume = Math.min(volume, 1);

  var speeds = [1, 1.25, 1.5, 1.75, 2, 0.5, 0.75];
  var speedIndex = 0;

  var playIcon = document.getElementById('play-icon');
  var pauseIcon = document.getElementById('pause-icon');

  function iconMarkup(name) {
    if (name === 'pause') {
      return '<svg class="ui-icon ui-icon-fill" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 4h4v16H6z"/><path d="M14 4h4v16h-4z"/></svg>';
    }
    if (name === 'play') {
      return '<svg class="ui-icon ui-icon-fill" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>';
    }
    if (name === 'close') {
      return '<svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18"/><path d="M6 6l12 12"/></svg>';
    }
    return '';
  }

  function updatePlayUI(playing) {
    if (playIcon) playIcon.style.display = playing ? 'none' : '';
    if (pauseIcon) pauseIcon.style.display = playing ? '' : 'none';
    if (npPlay) npPlay.innerHTML = iconMarkup(playing ? 'pause' : 'play');
    isPlaying = playing;
  }

  function updateSpeedUI() {
    var text = speeds[speedIndex] + 'x';
    var isDefault = speeds[speedIndex] === 1;
    if (btnSpeed) {
      btnSpeed.textContent = text;
      btnSpeed.style.color = isDefault ? '' : '#22c55e';
      btnSpeed.style.borderColor = isDefault ? '' : '#22c55e';
    }
    if (npSpeed) {
      npSpeed.textContent = text;
      npSpeed.style.color = isDefault ? '' : '#22c55e';
    }
  }

  function cycleSpeed() {
    speedIndex = (speedIndex + 1) % speeds.length;
    audio.playbackRate = speeds[speedIndex];
    localStorage.setItem('vibebox-speed', speeds[speedIndex]);
    updateSpeedUI();
  }

  var savedSpeed = parseFloat(localStorage.getItem('vibebox-speed'));
  if (savedSpeed && speeds.indexOf(savedSpeed) !== -1) {
    speedIndex = speeds.indexOf(savedSpeed);
    audio.playbackRate = savedSpeed;
    updateSpeedUI();
  }

  if (btnSpeed) btnSpeed.addEventListener('click', cycleSpeed);
  if (npSpeed) npSpeed.addEventListener('click', cycleSpeed);

  function repeatButtonMarkup() {
    return '<svg class="repeat-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.15" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 2.5 21 6l-4 3.5"/><path d="M3 11V9a3 3 0 0 1 3-3h15"/><path d="m7 21.5-4-3.5 4-3.5"/><path d="M21 13v2a3 3 0 0 1-3 3H3"/></svg><span class="repeat-one-badge" aria-hidden="true">1</span>';
  }

  function setToggleState(btn, active) {
    if (!btn) return;
    btn.classList.toggle('is-active', !!active);
    btn.style.color = '';
    btn.setAttribute('aria-pressed', active ? 'true' : 'false');
  }

  function syncRepeatButton(btn) {
    if (!btn) return;
    if (!btn.querySelector('.repeat-icon')) btn.innerHTML = repeatButtonMarkup();
    btn.dataset.repeat = repeat;
    setToggleState(btn, repeat !== 'none');
  }

  function updateShuffleUI() {
    setToggleState(btnShuffle, shuffle);
    setToggleState(npShuffle, shuffle);
    if (btnShuffle) btnShuffle.title = shuffle ? 'Shuffle on' : 'Shuffle off';
    if (npShuffle) npShuffle.title = shuffle ? 'Shuffle on' : 'Shuffle off';
  }
  function updateRepeatUI() {
    syncRepeatButton(btnRepeat);
    syncRepeatButton(npRepeat);
    var label = repeat === 'one' ? 'Repeat one' : (repeat === 'all' ? 'Repeat all' : 'Repeat off');
    if (btnRepeat) btnRepeat.title = label;
    if (npRepeat) npRepeat.title = label;
  }
  function updateRadioUI() { setToggleState(btnRadio, radio); }

  updateShuffleUI();
  updateRepeatUI();
  updateRadioUI();

  function formatTime(s) {
    if (isNaN(s) || !isFinite(s)) return '0:00';
    var m = Math.floor(s / 60);
    var sec = Math.floor(s % 60);
    return m + ':' + (sec < 10 ? '0' : '') + sec;
  }

  function hydrateVisibleDurations(root) {
    var scope = root || document;
    var rows = scope.querySelectorAll ? scope.querySelectorAll('.song-row') : [];
    Array.prototype.forEach.call(rows, function (row) {
      var durationEl = row.querySelector('.s-col-dur');
      var playBtn = row.querySelector('.play-btn[data-src]');
      if (!durationEl || !playBtn || durationEl.textContent.trim() !== '--:--') return;

      var src = playBtn.getAttribute('data-src');
      if (!src) return;
      var probe = document.createElement('audio');
      probe.preload = 'metadata';
      probe.addEventListener('loadedmetadata', function () {
        if (isFinite(probe.duration) && probe.duration > 0) {
          durationEl.textContent = formatTime(probe.duration);
        }
        probe.removeAttribute('src');
        probe.load();
      }, { once: true });
      probe.addEventListener('error', function () {
        probe.removeAttribute('src');
        probe.load();
      }, { once: true });
      probe.src = src;
    });
  }

  function showBar() {
    bar.style.display = 'flex';
    document.body.classList.add('vibebox-player-visible');
  }

  function setBuffering(active) {
    if (!active) {
      if (!buffering) return;
      clearTimeout(buffering.shimmer);
      clearTimeout(buffering.message);
      buffering = null;
      bar.classList.remove('is-buffering');
      if (npOverlay) npOverlay.classList.remove('is-buffering');
      if (bufferStatus) bufferStatus.textContent = '';
      if (npBufferStatus) npBufferStatus.textContent = '';
      return;
    }
    if (buffering || !currentSong || !navigator.onLine || !isWaitingForAudio()) return;

    var pending = { track: playRequestId };
    buffering = pending;
    function stillWaiting() {
      if (buffering !== pending || pending.track !== playRequestId) return false;
      if (navigator.onLine && isWaitingForAudio()) return true;
      setBuffering(false);
      return false;
    }
    pending.shimmer = setTimeout(function () {
      if (!stillWaiting()) return;
      bar.classList.add('is-buffering');
      if (npOverlay) npOverlay.classList.add('is-buffering');
    }, 250);
    pending.message = setTimeout(function () {
      if (!stillWaiting()) return;
      if (bufferStatus) bufferStatus.textContent = 'Buffering\u2026';
      if (npBufferStatus) npBufferStatus.textContent = 'Buffering\u2026';
    }, 2000);
  }

  function isWaitingForAudio() {
    // Media events are queued on the shared element; use its current state, not the event alone.
    return !audio.paused && !audio.ended && !audio.error
      && audio.readyState < HTMLMediaElement.HAVE_FUTURE_DATA;
  }

  function requestPlayback(preloaded) {
    var track = playRequestId;
    var attempt = ++playAttemptId;
    var play = audio.play();
    if (engine) engine.ensureEq(Boolean(navigator.userActivation && navigator.userActivation.isActive));
    setBuffering(true);
    play.then(function () {
      if (track !== playRequestId || attempt !== playAttemptId || audio.paused) return;
      if (!isWaitingForAudio()) setBuffering(false);
      updatePlayUI(true);
      if (engine) engine.update();
    }).catch(function () {
      if (track !== playRequestId || attempt !== playAttemptId) return;
      if (preloaded && engine && currentSong && engine.retryOnPrevious(playbackUrl(currentSong.src), currentSong)) {
        requestPlayback(false);
        return;
      }
      setBuffering(false);
      updatePlayUI(!audio.paused);
    });
  }

  function syncMediaSession(song) {
    if (!('mediaSession' in navigator) || !song) return;
    try {
      var artwork = song.cover ? [{ src: song.cover, sizes: '512x512' }] : [];
      navigator.mediaSession.metadata = new MediaMetadata({
        title: song.title || 'Vibebox',
        artist: song.artist || '',
        album: 'Vibebox',
        artwork: artwork
      });
    } catch (e) {}
  }

  function playbackUrl(src) {
    return window.VibeboxOffline ? window.VibeboxOffline.playbackUrl(src) : new URL(src, location.href).href;
  }

  var clip = null, clipTimer;
  function monitorClip() {
    clearTimeout(clipTimer);
    if (!clip || audio.paused || audio.seeking) return;
    var remaining = clip.end - audio.currentTime;
    if (remaining <= 0) {
      var end = clip.end;
      clip = null;
      audio.pause();
      audio.currentTime = end;
    } else {
      clipTimer = setTimeout(monitorClip, Math.max(12, remaining * 1000 / (audio.playbackRate || 1)));
    }
  }
  ['playing','seeked','ratechange','pause','error'].forEach(function (event) {
    audio.addEventListener(event, function () {
      if (clip && event === 'playing' && !audio.seeking && clip.start > audio.currentTime + .1) {
        // A server without byte ranges can silently restart a highlight at zero.
        clip = null;
        audio.pause();
        window.dispatchEvent(new Event('vibebox:clip-unavailable'));
      }
      if (clip && (event === 'error' || (event === 'seeked' &&
          (audio.currentTime < clip.start - .1 || audio.currentTime > clip.end + .1)))) clip = null;
      monitorClip();
    });
  });

  function playSong(song, options) {
    if (!song || !song.src) return;
    options = options || {};
    clearTimeout(clipTimer);
    clip = options.clipEnd > options.startAt ? {start:options.startAt, end:options.clipEnd} : null;
    if (playbackData && !options.handedOff && !options.preloaded) {
      playbackData.end(activeDeck(), audio.ended ? 1 : (options.automatic ? 3 : 2));
    }
    cancelRadio();
    if (!options.fromAutoplay && options.automatic !== true && !options.handedOff && !options.preloaded) autoSteps = 0;
    playedForRadio = playedForRadio.filter(function (id) { return id !== String(song.id); });
    playedForRadio.push(String(song.id));
    if (playedForRadio.length > 12) playedForRadio.shift();
    var keepLyricsOpen = npLyricsSection && !npLyricsSection.hidden;
    var idx = playbackContext.findIndex(function (item) { return String(item.id) === String(song.id); });
    if (!options.fromQueue && !options.preserveContext && idx >= 0) contextIndex = idx;
    if (currentSong && String(currentSong.id) !== String(song.id) && options.recordHistory !== false) {
      playHistory.push({
        id: currentSong.id,
        src: currentSong.src,
        cover: currentSong.cover || '',
        title: currentSong.title,
        artist: currentSong.artist,
        initials: currentSong.initials || '?'
      });
      if (playHistory.length > 100) playHistory.shift();
    }
    song.rowEl = resolveRowEl(song.id) || song.rowEl || null;
    currentSong = song;
    syncMediaSession(song);
    setBuffering(false);
    var requestId = ++playRequestId;
    listenTicket = null;
    listenTracked = false;
    listenStarted = false;
    listenRetryAt = 0;
    listenedSeconds = 0;
    listenTick = null;
    if (!options.handedOff && !options.preloaded) {
      var source = playbackUrl(song.src);
      if (engine) engine.load(source, song);
      else { audio.src = source; audio.load(); }
    }
    if (playbackData) playbackData.bind(activeDeck(), song, sourceFor(options), options.handedOff);
    updateProgress();
    if (extras) extras.track(song, false);
    if (keepLyricsOpen) loadLyrics();
    var startAt = Math.max(0, Number(options.startAt) || 0);
    if (startAt > 0) {
      audio.addEventListener('loadedmetadata', function resumeAt() {
        if (requestId === playRequestId && Number.isFinite(audio.duration) &&
            (!options.resumeDuration || (Math.abs(audio.duration - options.resumeDuration) <= Math.max(2, audio.duration * .02) && startAt < audio.duration - 5))) {
          if (clip && (!audio.seekable.length || audio.seekable.end(audio.seekable.length-1)<startAt)) {
            clip=null;
            audio.pause();
            window.dispatchEvent(new Event('vibebox:clip-unavailable'));
            return;
          }
          audio.currentTime = Math.min(startAt, audio.duration);
        }
      }, {once:true});
    }
    if (options.handedOff) {
      updatePlayUI(true);
      startListenTracking(song.id);
      if (motion) motion.sync();
    } else requestPlayback(options.preloaded);
    showBar();
    saveState();
    if (art && !extras) {
      if (song.cover) { art.style.backgroundImage = 'url(' + song.cover + ')'; art.style.backgroundSize = 'cover'; art.style.backgroundPosition = 'center'; art.textContent = ''; }
      else { art.style.backgroundImage = ''; art.textContent = song.initials || '?'; }
    }
    swapTrackText(title, song.title);
    swapTrackText(artist, song.artist);
    document.querySelectorAll('.song-row.playing').forEach(function (r) { r.classList.remove('playing'); });
    if (song.rowEl) song.rowEl.classList.add('playing');
    updateNowPlaying(song);
    if (queueView) queueView.sync();
    if (experience) experience.sync();
  }

  var listenTicket = null;
  var listenThreshold = 30;
  var listenTracked = false;
  var listenStarted = false;
  var listenRetryAt = 0;
  var listenedSeconds = 0;
  var listenTick = null;
  var historyDisabled = false;

  function startListenTracking(songId) {
    if (historyDisabled || listenStarted || !songId || !playerScope || performance.now() < listenRetryAt) return;
    listenStarted = true;
    var generation = playRequestId;
    listenThreshold = 30;
    var fd = new FormData();
    fd.append('song_id', songId);
    fd.append('_token', CSRF_TOKEN);
    fetch(BASE_URL + '/history/start', { method: 'POST', body: fd })
      .then(function (response) { return response.ok ? response.json() : null; })
      .then(function (data) {
        if (generation !== playRequestId) return;
        if (data?.disabled) { historyDisabled = true; return; }
        if (!data || !data.ticket) throw new Error('No listen ticket');
        listenTicket = data.ticket;
        listenThreshold = Number(data.threshold) || 30;
      }).catch(function () {
        if (generation !== playRequestId) return;
        listenStarted = false;
        listenRetryAt = performance.now() + 5000;
      });
  }

  function maybeTrackPlay() {
    if (audio.paused || audio.seeking || audio.readyState < 2) { listenTick = null; return; }
    var now = performance.now();
    if (listenTick !== null) listenedSeconds += Math.min(0.5, (now - listenTick) / 1000);
    listenTick = now;
    if (!listenStarted && currentSong) startListenTracking(currentSong.id);
    if (listenTracked || !listenTicket || !currentSong || listenedSeconds < listenThreshold || now < listenRetryAt) return;
    var generation = playRequestId;
    listenTracked = true;
    var fd = new FormData();
    fd.append('song_id', currentSong.id);
    fd.append('ticket', listenTicket);
    fd.append('_token', CSRF_TOKEN);
    fetch(BASE_URL + '/history/track', { method: 'POST', body: fd })
      .then(function (response) {
        if (response.status >= 500 || response.status === 425 || response.status === 429) throw new Error('Listen write failed');
      }).catch(function () {
        if (generation !== playRequestId) return;
        listenTracked = false;
        listenRetryAt = performance.now() + 5000;
      });
  }

  function togglePlay() {
    cancelRadio();
    if (!currentSong) {
      var first = document.querySelector('.song-row[data-song-id]');
      if (first) { first.querySelector('.play-btn').click(); }
      return;
    }
    if (audio.paused) {
      if (audio.error && navigator.onLine) audio.load();
      requestPlayback();
    } else {
      ++playAttemptId;
      if (engine) engine.interrupt();
      audio.pause();
      setBuffering(false);
      updatePlayUI(false);
      isPlaying = false;
    }
  }

  function visibleSongRows() {
    return Array.from(document.querySelectorAll('.song-row[data-song-id]')).filter(function (row) {
      return row.querySelector('.play-btn[data-src]');
    });
  }

  function songSnapshot(song) {
    if (!song) return null;
    return {
      id: song.id,
      src: song.src,
      cover: song.cover || '',
      title: song.title || '',
      artist: song.artist || '',
      initials: song.initials || '?',
    };
  }

  function setPlaybackContext(rowsOrSongs) {
    contextSource = 0;
    fixedContextOrder = false;
    var seen = new Set();
    playbackContext = Array.prototype.map.call(rowsOrSongs || [], function (item) {
      return item && item.nodeType === 1 ? getSongData(item) : songSnapshot(item);
    }).filter(function (song) {
      if (!song || !song.id || !song.src || seen.has(String(song.id))) return false;
      seen.add(String(song.id));
      return true;
    });
    contextIndex = playbackContext.findIndex(function (song) {
      return currentSong && String(song.id) === String(currentSong.id);
    });
    shufflePool = null;
    if (queueView) queueView.sync();
  }

  function activePlaybackContext() {
    if (playbackContext.length > 0) {
      return playbackContext.map(songSnapshot).filter(Boolean);
    }
    var rows = visibleSongRows();
    setPlaybackContext(rows);
    return playbackContext.map(songSnapshot).filter(Boolean);
  }

  function shuffledSong(songs, consume) {
    var validIds = songs.map(function (song) { return String(song.id); });
    if (shufflePool === null || (shufflePool.length === 0 && repeat === 'all')) {
      shufflePool = validIds.filter(function (id) {
        return !currentSong || String(id) !== String(currentSong.id);
      });
      for (var i = shufflePool.length - 1; i > 0; i--) {
        var j = Math.floor(Math.random() * (i + 1));
        var temp = shufflePool[i];
        shufflePool[i] = shufflePool[j];
        shufflePool[j] = temp;
      }
    }
    shufflePool = shufflePool.filter(function (id) {
      return !currentSong || String(id) !== String(currentSong.id);
    });
    if (shufflePool.length === 0 && repeat === 'all' && songs.length === 1) return songSnapshot(songs[0]);
    var nextId = consume ? shufflePool.shift() : shufflePool[0];
    var index = songs.findIndex(function (song) { return String(song.id) === String(nextId); });
    return index >= 0 ? songSnapshot(songs[index]) : null;
  }

  function nextPlan(isAutomatic, consume) {
    if (isAutomatic === true && repeat === 'one' && currentSong) return null;
    var next = null;
    if (queue.length > 0) {
      next = consume ? queue.shift() : queue[0];
      if (consume) {
        renderQueue();
        saveQueue(true);
      }
      return { song: next, fromQueue: true };
    } else if (currentSong) {
      var all = activePlaybackContext();
      var idx = contextIndex;
      if (shuffle && !fixedContextOrder && all.length > 0) next = shuffledSong(all, consume);
      else if (idx >= 0 && idx < all.length - 1) next = songSnapshot(all[idx + 1]);
      else if (idx < 0 && all.length > 0) next = songSnapshot(all[0]);
      else if (repeat === 'all' && all.length > 0) return { song: songSnapshot(all[0]), fromQueue: false, source: 4 };
    }
    return next ? { song: next, fromQueue: false } : null;
  }

  function nextSong(isAutomatic) {
    cancelRadio();
    if (engine && isAutomatic !== true) engine.clear();
    if (isAutomatic === true && repeat === 'one' && currentSong) {
      if (playbackData) playbackData.bind(activeDeck(), currentSong, 4);
      audio.currentTime = 0;
      requestPlayback();
      return;
    }
    var plan = nextPlan(isAutomatic, false);
    if (plan) {
      var preloaded = engine && isAutomatic === true && engine.reuse({
        song: plan.song, fromQueue: plan.fromQueue, url: playbackUrl(plan.song.src)
      });
      nextPlan(isAutomatic, true);
      playSong(plan.song, { fromQueue: plan.fromQueue, preloaded: preloaded, automatic: isAutomatic === true, source: plan.source });
      return;
    }
    if (extras && extras.blocksAdvance()) return;
    if (radio) { fetchRandom(isAutomatic === true); return; }
    if (isAutomatic === true && autoplay && autoSteps < 10 && currentSong) { fetchRecommendations('autoplay', currentSong.id); return; }
    updatePlayUI(!audio.paused && !audio.ended);
  }

  function cancelRadio() {
    if (radioRequest) radioRequest.abort();
    radioRequest = null;
  }

  function fetchRandom(automatic) {
    if (automatic && autoSteps >= 10) return;
    var request = new AbortController();
    radioRequest = request;
    var url = BASE_URL + '/songs/random';
    url += '?' + new URLSearchParams({exclude:currentSong?.id || '', recent:playedForRadio.join(',')});
    var timer = setTimeout(function () { request.abort(); },8000);
    fetch(url, { signal: request.signal })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (data) {
        if (radioRequest !== request || !radio || !data || data.error || (extras && extras.blocksAdvance())) return;
        if (automatic) autoSteps++;
        var all = document.querySelectorAll('.song-row[data-song-id]');
        var row = null;
        for (var i = 0; i < all.length; i++) {
          if (all[i].getAttribute('data-song-id') === String(data.id)) { row = all[i]; break; }
        }
        playSong({
          id: data.id,
          src: data.src,
          title: data.title,
          artist: data.artist,
          initials: data.title ? data.title.charAt(0).toUpperCase() : '?',
          rowEl: row,
        }, {source: 3, fromAutoplay:automatic});
      })
      .catch(function () {})
      .finally(function () {
        clearTimeout(timer);
        if (radioRequest === request) {
          radioRequest = null;
          updatePlayUI(!audio.paused && !audio.ended);
        }
      });
  }

  function fetchRecommendations(mode, id) {
    cancelRadio();
    if (!playerScope || !navigator.onLine || !id || (mode === 'autoplay' && extras && extras.blocksAdvance())) return;
    var request = new AbortController();
    radioRequest = request;
    var timer = setTimeout(function () { request.abort(); },8000);
    var pendingIds=queue.map(function (song) { return String(song.id); });
    var exclusions=mode==='autoplay' ? playedForRadio.concat(pendingIds).slice(0,24) : [];
    var params = new URLSearchParams({mode:mode,song:String(id),exclude:exclusions.join(',')});
    fetch(BASE_URL+'/recommendations/radio?'+params, {signal:request.signal,cache:'no-store',redirect:'error'})
      .then(function (res) { return res.ok ? res.json() : null; })
      .then(function (data) {
        if (radioRequest !== request || request.signal.aborted) return;
        if (!data?.tracks?.length) { if (mode!=='autoplay') showToast('No related tracks available'); return; }
        if (mode === 'autoplay') {
          if (!autoplay || !audio.ended || queue.length || autoSteps >= 10 || (extras && extras.blocksAdvance())) return;
          autoSteps++;
          playSong(data.tracks[0],{source:3,fromAutoplay:true,fromQueue:true});
        } else {
          window.VibeboxPlayer.playSnapshot(data.tracks,false,undefined,3);
        }
      }).catch(function () {})
      .finally(function () {
        clearTimeout(timer);
        if (radioRequest === request) { radioRequest=null; updatePlayUI(!audio.paused && !audio.ended); }
      });
  }

  function prevSong() {
    cancelRadio();
    if (engine) engine.clear();
    if (audio.currentTime > 3) { audio.currentTime = 0; return; }
    if (!currentSong) return;
    if (playHistory.length > 0) {
      playSong(playHistory.pop(), { recordHistory: false });
      return;
    }
    var all = activePlaybackContext();
    var idx = all.findIndex(function (song) { return String(song.id) === String(currentSong.id); });
    if (idx > 0) playSong(songSnapshot(all[idx - 1]), { recordHistory: false });
    else if (repeat === 'all' && all.length > 0) playSong(songSnapshot(all[all.length - 1]), { recordHistory: false });
  }

  function getSongData(row) {
    if (!row) return null;
    var id = row.getAttribute('data-song-id');
    var srcEl = row.querySelector('.play-btn');
    if (!srcEl) return null;
    var artEl = row.querySelector('.song-art');
    var titleEl = row.querySelector('.song-title');
    var artistEl = row.querySelector('.song-artist');
    return {
      id: id,
      src: srcEl.getAttribute('data-src'),
      cover: srcEl.getAttribute('data-cover') || '',
      title: titleEl ? titleEl.textContent : '',
      artist: srcEl.dataset.artist || (artistEl ? artistEl.textContent.trim() : ''),
      initials: artEl ? artEl.textContent : '?',
      rowEl: row,
    };
  }

  function addToQueue(song, playNext) {
    if (!song || !song.src || !window.VibeboxQueue) return;
    var entry = Object.assign({}, song, { queueId: window.VibeboxQueue.makeId() });
    if (playNext === true) queue.unshift(entry);
    else queue.push(entry);
    renderQueue();
    saveQueue();
    showBar();
    showToast(song.title + (playNext === true ? ' will play next' : ' added to queue'));
  }

  function showToast(msg) {
    var container = document.getElementById('toast-container');
    if (!container) return;
    var el = document.createElement('div');
    el.className = 'toast-msg toast-success';
    el.textContent = msg;
    container.appendChild(el);
    setTimeout(function () { if (el.parentNode) el.remove(); }, 3000);
    el.addEventListener('click', function () { el.remove(); });
  }

  function renderQueue() {
    if (queueView) queueView.render();
  }

  function queueIndex(id) {
    return queue.findIndex(function (song) { return song.queueId === id; });
  }

  function takeQueueEntry(id, play) {
    var index = queueIndex(id);
    if (index < 0) return;
    var song = queue.splice(index, 1)[0];
    renderQueue();
    saveQueue();
    if (play) playSong(song, { fromQueue: true });
  }

  function moveQueueEntry(id, direction, target) {
    var from = queueIndex(id), to;
    if (from < 0) return;
    if (direction === 'top') to = 0;
    else if (direction === 'up') to = from - 1;
    else if (direction === 'down') to = from + 1;
    else if (direction === 'before' || direction === 'after') {
      var other = queueIndex(target);
      if (other < 0 || other === from) return;
      to = other + (direction === 'after' ? 1 : 0) - (from < other ? 1 : 0);
    }
    if (to === undefined || from === to || to < 0 || to >= queue.length) return;
    queue.splice(to, 0, queue.splice(from, 1)[0]);
    renderQueue();
    saveQueue();
  }

  function clearQueue() {
    cancelRadio();
    queue = [];
    renderQueue();
    saveQueue();
  }


  function saveQueue(consuming) {
    if (engine && !consuming) {
      engine.interrupt();
      engine.changed();
    }
    if (!queueKey) return;
    var data = queue.map(function (s) {
      return { queueId: s.queueId, id: s.id, src: s.src, cover: s.cover || '', title: s.title, artist: s.artist, initials: s.initials || '?' };
    });
    localStorage.setItem(queueKey, JSON.stringify(data));
  }

  function resolveRowEl(id) {
    var all = document.querySelectorAll('.song-row[data-song-id]');
    for (var i = 0; i < all.length; i++) {
      if (all[i].getAttribute('data-song-id') === String(id)) return all[i];
    }
    return null;
  }

  function loadQueue() {
    try {
      var saved = queueKey && localStorage.getItem(queueKey);
      if (!saved) return;
      var data = JSON.parse(saved);
      if (!Array.isArray(data) || data.length === 0) return;
      var seen = new Set(), migrated = false;
      queue = data.filter(function (s) { return s && s.id && s.src; }).map(function (s) {
        var id = s.queueId;
        if (typeof id !== 'string' || !id || seen.has(id)) { id = window.VibeboxQueue.makeId(); migrated = true; }
        seen.add(id);
        return Object.assign({}, s, { queueId: id, rowEl: null });
      });
      renderQueue();
      if (migrated) saveQueue(true);
    } catch (e) {}
  }

  function toggleQueue() {
    if (!queuePanel) return;
    var open = queuePanel.style.display === 'none';
    queuePanel.style.display = open ? 'block' : 'none';
    if (btnQueueToggle) btnQueueToggle.setAttribute('aria-expanded', String(open));
    if (open && btnQueueClose) btnQueueClose.focus();
    if (!open && btnQueueToggle) btnQueueToggle.focus();
  }

  if (btnQueueToggle) btnQueueToggle.addEventListener('click', toggleQueue);
  if (btnQueueClose) btnQueueClose.addEventListener('click', toggleQueue);

  // Event listeners
  if (btnPlay) btnPlay.addEventListener('click', togglePlay);
  if (btnNext) btnNext.addEventListener('click', function () { nextSong(false); });
  if (btnPrev) btnPrev.addEventListener('click', prevSong);

  function toggleShuffle() {
    shuffle = !shuffle;
    shufflePool = null;
    localStorage.setItem('vibebox-shuffle', shuffle);
    updateShuffleUI();
    if (engine) { engine.interrupt(); engine.changed(); }
  }

  function cycleRepeat() {
    if (repeat === 'none') repeat = 'all';
    else if (repeat === 'all') repeat = 'one';
    else repeat = 'none';
    localStorage.setItem('vibebox-repeat', repeat);
    updateRepeatUI();
    if (engine) { engine.interrupt(); engine.changed(); }
  }

  if (btnShuffle) btnShuffle.addEventListener('click', toggleShuffle);
  if (btnRepeat) btnRepeat.addEventListener('click', cycleRepeat);

  if (btnRadio) btnRadio.addEventListener('click', function () {
    radio = !radio;
    if (!radio) cancelRadio();
    try { if (radioKey) localStorage.setItem(radioKey,String(radio)); } catch (error) {}
    updateRadioUI();
  });

  // Volume
  function updateVolumeUI() {
    if (engine) engine.volume();
    [volumeSlider, npVolumeSlider].forEach(function (slider) {
      if (slider) slider.setAttribute('aria-valuenow', Math.round(volume * 100));
    });
    if (volumeFilled) volumeFilled.style.width = (volume * 100) + '%';
    if (btnVolume) btnVolume.textContent = volume === 0 ? '🔇' : volume < 0.5 ? '🔉' : '🔊';
  }

  if (volumeSlider) {
    volumeSlider.addEventListener('click', function (e) {
      var rect = volumeSlider.getBoundingClientRect();
      volume = Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width));
      audio.volume = volume;
      localStorage.setItem('vibebox-volume', volume);
      updateVolumeUI();
    });
  }

  if (btnVolume) btnVolume.addEventListener('click', function () {
    volume = volume > 0 ? 0 : 1;
    audio.volume = volume;
    localStorage.setItem('vibebox-volume', volume);
    updateVolumeUI();
  });

  updateVolumeUI();

  // Restore queue
  loadQueue();

  function saveState() {
    if (!currentSong || !stateKey) return;
    try {
      var data = JSON.stringify({
        id: currentSong.id,
        src: currentSong.src,
        cover: currentSong.cover || '',
        title: currentSong.title,
        artist: currentSong.artist,
        initials: currentSong.initials || '?',
        playing: !audio.paused,
        context: playbackContext.map(songSnapshot),
        contextIndex: contextIndex,
        fixedContextOrder: fixedContextOrder,
      });
      localStorage.setItem(stateKey, data);
    } catch (e) {}
  }

  function restoreState() {
    try {
      var raw = stateKey && localStorage.getItem(stateKey);
      if (!raw) return;
      var s = JSON.parse(raw);
      if (!s || !s.src) return;
      showBar();
      if (art && !extras) {
        art.textContent = s.initials || '?';
        if (s.cover) { art.style.backgroundImage = 'url(' + s.cover + ')'; art.style.backgroundSize = 'cover'; art.style.backgroundPosition = 'center'; art.textContent = ''; }
      }
      if (title) title.textContent = s.title;
      if (artist) artist.textContent = s.artist;
      currentSong = { id: s.id, src: s.src, cover: s.cover, title: s.title, artist: s.artist, initials: s.initials, rowEl: resolveRowEl(s.id) };
      setPlaybackContext(Array.isArray(s.context) ? s.context : []);
      fixedContextOrder = Boolean(s.fixedContextOrder);
      if (Number.isInteger(s.contextIndex) && s.contextIndex >= -1 && s.contextIndex < playbackContext.length) contextIndex = s.contextIndex;
      var source = playbackUrl(s.src);
      if (engine) engine.load(source, currentSong);
      else { audio.src = source; audio.load(); }
      updateProgress();
      if (extras) extras.track(currentSong, true);
      if (playbackData) playbackData.bind(activeDeck(), currentSong, 6);
      if ('time' in s) saveState();
      updateNowPlaying(currentSong);
      updatePlayUI(false);
    } catch (e) {}
  }

  audio.addEventListener('timeupdate', function () {
    maybeTrackPlay();
    if (engine) engine.update();
    var now = Date.now();
    if (now - lastStateSave >= 1000) {
      lastStateSave = now;
      saveState();
    }
  });
  audio.addEventListener('play', function () { saveState(); });
  audio.addEventListener('pause', function () { saveState(); });
  window.addEventListener('pagehide', function () { saveState(); });

  restoreState();

  // Progress
  function updateProgress() {
    var length = Number.isFinite(audio.duration) && audio.duration > 0 && !audio.error ? audio.duration : 0;
    var position = length ? Math.max(0, Math.min(length, audio.currentTime || 0)) : 0;
    [progress, npProgress].forEach(function (slider) {
      if (!slider) return;
      slider.setAttribute('aria-valuemax', Math.ceil(length));
      slider.setAttribute('aria-valuenow', Math.floor(position));
      slider.setAttribute('aria-valuetext', formatTime(position));
    });
    var pct = length ? position / length : 0;
    [progressFilled, npProgressFilled].forEach(function (fill) {
      if (fill) fill.style.width = (pct * 100) + '%';
    });
    if (miniProgressFilled) miniProgressFilled.style.transform = 'scaleX(' + pct + ')';
    [currentTime, npCurrent].forEach(function (label) { if (label) label.textContent = formatTime(position); });
    [duration, npDuration].forEach(function (label) { if (label) label.textContent = formatTime(length); });
  }

  [progress, npProgress].forEach(function (slider) {
    if (!slider) return;
    slider.addEventListener('click', function (e) {
      if (!Number.isFinite(audio.duration) || audio.duration <= 0) return;
      var rect = slider.getBoundingClientRect();
      if (!rect.width) return;
      audio.currentTime = Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width)) * audio.duration;
    });
  });

  ['timeupdate', 'loadedmetadata', 'durationchange', 'seeking', 'emptied', 'error'].forEach(function (type) {
    audio.addEventListener(type, updateProgress);
  });
  audio.addEventListener('waiting', function () { listenTick = null; setBuffering(true); });
  audio.addEventListener('stalled', function () { setBuffering(true); });
  audio.addEventListener('canplay', function () {
    if (audio.readyState >= HTMLMediaElement.HAVE_FUTURE_DATA) setBuffering(false);
  });
  audio.addEventListener('playing', function () {
    if (audio.paused || audio.error || (audio.currentSrc && audio.currentSrc !== audio.src)
      || audio.readyState < HTMLMediaElement.HAVE_FUTURE_DATA) return;
    setBuffering(false);
    if (currentSong) startListenTracking(currentSong.id);
    if (engine) engine.ensureEq(false);
    if (engine) engine.update();
  });
  audio.addEventListener('seeking', function () { listenTick = null; });
  audio.addEventListener('ended', function () {
    if (!audio.ended) return;
    setBuffering(false);
    if (clip) {
      clearTimeout(clipTimer);
      clip = null;
      if (playbackData) playbackData.end(activeDeck(), 1);
      updatePlayUI(false);
      return;
    }
    if (extras && extras.onEnd()) return;
    if (engine && engine.finish()) return;
    if (playbackData) playbackData.end(activeDeck(), 1);
    nextSong(true);
  });
  audio.addEventListener('play', function () {
    if (audio.paused) return;
    updatePlayUI(true);
    setBuffering(true);
  });
  audio.addEventListener('pause', function () {
    if (!audio.paused) return;
    if (!audio.ended) cancelRadio();
    listenTick = null;
    setBuffering(false);
    updatePlayUI(false);
  });
  audio.addEventListener('error', function () {
    if (!audio.error) return;
    setBuffering(false);
    updatePlayUI(false);
    showToast(navigator.onLine ? 'This song could not be played' : 'Playback stopped because you are offline');
  });
  window.addEventListener('offline', function () { setBuffering(false); });
  window.addEventListener('online', function () { setBuffering(true); });

  // Keyboard shortcuts
  document.addEventListener('keydown', function (e) {
    if (e.defaultPrevented) return;
    if (e.code === 'Escape' && extras && extras.closeSettings(true)) return;
    if (e.code === 'Escape' && experience && experience.escape()) return;
    if (e.code === 'Escape' && queuePanel && queuePanel.style.display !== 'none') { toggleQueue(); return; }
    if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA' || e.target.tagName === 'SELECT') return;
    if (e.target.closest('#np-lyrics-content, #np-settings') && e.code !== 'Escape') return;
    if (e.code === 'Space' && e.target.closest('a, button, [role="button"], [role="slider"]')) return;
    switch (e.code) {
      case 'Space': e.preventDefault(); togglePlay(); break;
      case 'ArrowRight': if (audio.duration) audio.currentTime = Math.min(audio.currentTime + 5, audio.duration); break;
      case 'ArrowLeft': audio.currentTime = Math.max(audio.currentTime - 5, 0); break;
      case 'ArrowUp': volume = Math.min(1, volume + 0.1); audio.volume = volume; localStorage.setItem('vibebox-volume', volume); updateVolumeUI(); e.preventDefault(); break;
      case 'ArrowDown': volume = Math.max(0, volume - 0.1); audio.volume = volume; localStorage.setItem('vibebox-volume', volume); updateVolumeUI(); e.preventDefault(); break;
      case 'KeyN': nextSong(false); break;
      case 'KeyP': prevSong(); break;
      case 'KeyM': if (btnVolume) btnVolume.click(); e.preventDefault(); break;
      case 'Escape': if (helpOpen) { closeHelp(); } else { closeNowPlaying(); } break;
      case 'Slash': if (e.key !== '?') {
        var si = document.querySelector('.search-input');
        if (si) { e.preventDefault(); si.focus(); }
        break;
      } e.preventDefault(); toggleHelp(); break;
      case 'KeyF': if (e.ctrlKey) { e.preventDefault(); var si = document.querySelector('.search-input'); if (si) si.focus(); } break;
    }
  });

  document.addEventListener('submit',function (event) {
    if (!(event.target instanceof HTMLFormElement)) return;
    var action = new URL(event.target.getAttribute('action') || location.href, location.href);
    if (action.origin === location.origin && /\/(?:logout|logout-all)$/.test(action.pathname)) cancelRadio();
  },true);
  window.addEventListener('pagehide',cancelRadio);
  document.getElementById('np-sleep')?.addEventListener('change',cancelRadio);

  // Now-playing overlay
  function swapTrackText(element, value) {
    if (!element || element.textContent === value) return;
    element.textContent = value;
    if (window.VibeboxPlayerExtras) window.VibeboxPlayerExtras.fadeUpdate(element);
  }

  function updateNowPlaying(song) {
    if (!npTitle) return;
    swapTrackText(npTitle, song.title || '—');
    swapTrackText(npArtist, song.artist || '—');
    if (song.artist && playerScope) npArtist.href = BASE_URL + '/artists/view?name=' + encodeURIComponent(song.artist);
    else npArtist.removeAttribute('href');
    if (npArtWrap && !extras) {
      if (song.cover) {
        npArtWrap.style.backgroundImage = 'url(' + song.cover + ')';
        npArtWrap.style.backgroundSize = 'cover';
        npArtWrap.style.backgroundPosition = 'center';
        npArt.textContent = '';
      } else {
        npArtWrap.style.backgroundImage = '';
        var bg = song.rowEl ? song.rowEl.querySelector('.song-art') : null;
        if (bg && bg.style.backgroundImage) {
          npArtWrap.style.background = bg.style.backgroundColor || bg.style.background || '#2d1f4e';
        } else {
          npArtWrap.style.background = artBg || '#2d1f4e';
        }
        npArt.textContent = song.initials || '?';
      }
    }
    updatePlayUI(!audio.paused);
  }

  function openNowPlaying() {
    if (!npOverlay || !currentSong) return;
    updateNowPlaying(currentSong);
    if (queueView) queueView.sync();
    npOverlay.style.display = 'flex';
    if (experience) experience.opened();
    if (motion) motion.open(Boolean(navigator.userActivation && navigator.userActivation.isActive));
    if (extras) extras.reopen();
    if (bufferStatus) bufferStatus.setAttribute('aria-hidden', 'true');
    if (npShuffle) npShuffle.style.color = shuffle ? '#8b5cf6' : '';
    if (npRepeat) {
      npRepeat.style.color = repeat !== 'none' ? '#8b5cf6' : '';
    }
    updateNpVolumeUI();
    syncRepeatButton(npRepeat);
    if (npClose) npClose.focus();
  }

  function closeNowPlaying() {
    if (!npOverlay || npOverlay.style.display === 'none') return;
    npOverlay.style.display = 'none';
    if (experience) experience.closed();
    if (motion) motion.close();
    if (extras) extras.closeSettings(false);
    if (bufferStatus) bufferStatus.removeAttribute('aria-hidden');
    if (playerInfo) playerInfo.focus();
  }

  if (playerInfo) playerInfo.addEventListener('click', openNowPlaying);
  document.getElementById('np-discover-similar')?.addEventListener('click',function () {
    if (currentSong) window.VibeboxPlayer.discoverSimilar(currentSong.id);
  });
  if (playerInfo) playerInfo.addEventListener('keydown', function (event) {
    if (event.target === playerInfo && (event.key === 'Enter' || event.key === ' ')) {
      event.preventDefault();
      openNowPlaying();
    }
  });
  if (npOverlay) npOverlay.addEventListener('keydown', function (event) {
    if (event.key !== 'Tab') return;
    var controls = Array.from(npOverlay.querySelectorAll('button:not([disabled]), a[href], input:not([disabled]), select:not([disabled]), summary, [tabindex="0"]'))
      .filter(function (control) { return control.getClientRects().length > 0; });
    var first = controls[0], last = controls[controls.length - 1];
    if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
    else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
  });

  [progress, npProgress, volumeSlider, npVolumeSlider].forEach(function (slider) {
    if (!slider) return;
    slider.addEventListener('keydown', function (event) {
      var isVolume = slider === volumeSlider || slider === npVolumeSlider;
      var max = isVolume ? 1 : audio.duration;
      if (!Number.isFinite(max) || max <= 0) return;
      var value = isVolume ? volume : audio.currentTime;
      var step = isVolume ? 0.05 : 5;
      switch (event.key) {
        case 'ArrowUp': case 'ArrowRight': value += step; break;
        case 'ArrowDown': case 'ArrowLeft': value -= step; break;
        case 'Home': value = 0; break;
        case 'End': value = max; break;
        default: return;
      }
      event.preventDefault();
      event.stopPropagation();
      value = Math.min(max, Math.max(0, value));
      if (isVolume) {
        audio.volume = volume = value;
        localStorage.setItem('vibebox-volume', volume);
        updateVolumeUI();
        updateNpVolumeUI();
      } else {
        audio.currentTime = value;
        updateProgress();
      }
    });
  });
  if (npClose) npClose.addEventListener('click', closeNowPlaying);
  if (npArtist) npArtist.addEventListener('click', closeNowPlaying);
  if (npBackdrop) npBackdrop.addEventListener('click', closeNowPlaying);

  if (npPlay) npPlay.addEventListener('click', togglePlay);
  if (npPrev) npPrev.addEventListener('click', prevSong);
  if (npNext) npNext.addEventListener('click', function () { nextSong(false); });

  if (npShuffle) npShuffle.addEventListener('click', toggleShuffle);
  if (npRepeat) npRepeat.addEventListener('click', cycleRepeat);

  function resetLyrics() {
    if (lyricsRequest) lyricsRequest.abort();
    lyricsRequest = null;
    if (npLyricsSection) {
      npLyricsSection.hidden = true;
      npLyricsSection.classList.remove('open');
    }
    if (npLyricsBtn) npLyricsBtn.setAttribute('aria-expanded', 'false');
    renderLyrics('', 'No lyrics available.');
  }

  function renderLyrics(text, fallback) {
    if (extras) extras.setLyrics(text, fallback);
    else if (npLyricsContent) npLyricsContent.textContent = text || fallback;
  }

  function loadLyrics() {
    if (lyricsRequest) lyricsRequest.abort();
    var request = new AbortController();
    var track = playRequestId;
    lyricsRequest = request;
    npLyricsSection.hidden = false;
    npLyricsSection.classList.add('open');
    npLyricsBtn.setAttribute('aria-expanded', 'true');
    renderLyrics('', 'Loading lyrics...');
    fetch(BASE_URL + '/songs/lyrics?id=' + encodeURIComponent(currentSong.id), { signal: request.signal })
      .then(function (r) { if (!r.ok) throw new Error('Lyrics request failed'); return r.json(); })
      .then(function (data) {
        if (lyricsRequest !== request || track !== playRequestId) return;
        renderLyrics(data.lyrics, 'No lyrics available.');
      })
      .catch(function () {
        if (lyricsRequest === request && track === playRequestId) renderLyrics('', 'Failed to load lyrics.');
      });
  }
  if (npLyricsBtn) npLyricsBtn.addEventListener('click', function () {
    if (!npLyricsSection || !currentSong) return;
    if (experience && experience.focusMode() === 'lyrics') { npLyricsContent.focus(); return; }
    if (npLyricsSection.hidden) loadLyrics();
    else resetLyrics();
  });

  if (npVolume) npVolume.addEventListener('click', function () {
    volume = volume > 0 ? 0 : 1;
    audio.volume = volume;
    localStorage.setItem('vibebox-volume', volume);
    updateVolumeUI();
    updateNpVolumeUI();
  });

  if (npVolumeSlider) {
    npVolumeSlider.addEventListener('click', function (e) {
      var rect = npVolumeSlider.getBoundingClientRect();
      volume = Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width));
      audio.volume = volume;
      localStorage.setItem('vibebox-volume', volume);
      updateVolumeUI();
      updateNpVolumeUI();
    });
  }

  function updateNpVolumeUI() {
    if (npVolumeFilled) npVolumeFilled.style.width = (volume * 100) + '%';
    if (npVolume) npVolume.textContent = volume === 0 ? '🔇' : volume < 0.5 ? '🔉' : '🔊';
  }

  experience = window.VibeboxPlayerExperience && window.VibeboxPlayerExperience.attach(audio, {
    scope: playerScope,
    logoutUrl: new URL(BASE_URL + '/logout', location.href).href,
    track: function () { return currentSong; },
    current: formatTime,
    open: openNowPlaying,
    close: closeNowPlaying,
    lyrics: function () { if (currentSong && npLyricsSection.hidden) loadLyrics(); },
    visualizer: function () { if (motion) motion.showDefault(); },
    prev: prevSong,
    next: function () { nextSong(false); },
    toggle: togglePlay
  });


  // Help modal
  var helpOpen = false;

  function toggleHelp() {
    if (helpOpen) { closeHelp(); return; }
    openHelp();
  }

  function openHelp() {
    var existing = document.getElementById('help-modal');
    if (existing) { existing.classList.add('show'); document.getElementById('help-modal-backdrop').classList.add('show'); helpOpen = true; return; }
    var backdrop = document.createElement('div');
    backdrop.className = 'help-modal-backdrop show';
    backdrop.id = 'help-modal-backdrop';
    var modal = document.createElement('div');
    modal.className = 'help-modal show';
    modal.id = 'help-modal';
    var content = document.createElement('div');
    content.className = 'help-modal-content';
    content.innerHTML =
      '<h2 style="margin:0 0 16px;font-size:1.1rem;font-weight:600">Keyboard Shortcuts</h2>' +
      '<div class="help-grid">' +
        '<span class="help-key">Space</span><span class="help-action">Play / Pause</span>' +
        '<span class="help-key">→</span><span class="help-action">Next song</span>' +
        '<span class="help-key">←</span><span class="help-action">Previous song</span>' +
        '<span class="help-key">N</span><span class="help-action">Next song</span>' +
        '<span class="help-key">P</span><span class="help-action">Previous song</span>' +
        '<span class="help-key">M</span><span class="help-action">Mute / Unmute</span>' +
        '<span class="help-key">?</span><span class="help-action">Toggle this help</span>' +
        '<span class="help-key">Esc</span><span class="help-action">Close now‑playing or this help</span>' +
      '</div>' +
      '<button id="help-close-btn" style="margin-top:16px;padding:6px 20px;background:var(--gradient);color:#fff;border:none;border-radius:var(--radius-btn);cursor:pointer;font-family:inherit;font-weight:600;font-size:0.8125rem">Got it</button>';
    modal.appendChild(content);
    document.body.appendChild(backdrop);
    document.body.appendChild(modal);
    helpOpen = true;
    backdrop.addEventListener('click', closeHelp);
    document.getElementById('help-close-btn').addEventListener('click', closeHelp);
  }

  function closeHelp() {
    var modal = document.getElementById('help-modal');
    var backdrop = document.getElementById('help-modal-backdrop');
    if (modal) modal.classList.remove('show');
    if (backdrop) backdrop.classList.remove('show');
    helpOpen = false;
  }

  if ('mediaSession' in navigator) {
    try {
      navigator.mediaSession.setActionHandler('play', function () { if (audio.paused) togglePlay(); });
      navigator.mediaSession.setActionHandler('pause', function () { if (!audio.paused) togglePlay(); });
      navigator.mediaSession.setActionHandler('previoustrack', prevSong);
      navigator.mediaSession.setActionHandler('nexttrack', function () { nextSong(false); });
      navigator.mediaSession.setActionHandler('seekbackward', function (details) {
        audio.currentTime = Math.max(0, audio.currentTime - (details.seekOffset || 10));
      });
      navigator.mediaSession.setActionHandler('seekforward', function (details) {
        audio.currentTime = Math.min(audio.duration || Infinity, audio.currentTime + (details.seekOffset || 10));
      });
      navigator.mediaSession.setActionHandler('seekto', function (details) {
        if (typeof details.seekTime === 'number') audio.currentTime = details.seekTime;
      });
    } catch (e) {}
  }

  // Expose global API
  window.VibeboxPlayer = {
    media: audio,
    releaseClip: function () { clip = null; clearTimeout(clipTimer); },
    play: playSong,
    toggle: togglePlay,
    next: nextSong,
    prev: prevSong,
    addToQueue: addToQueue,
    appendSnapshot: function (songs) {
      var added = 0;
      songs.slice(0,200).forEach(function (song) {
        if (!song || !song.id || !song.src || !window.VibeboxQueue) return;
        queue.push(Object.assign({}, song, {queueId: window.VibeboxQueue.makeId()}));
        added++;
      });
      if (added) {
        renderQueue();
        saveQueue(true);
        if (engine) engine.changed();
        showBar();
      }
      return added;
    },
    radioFrom: fetchRecommendations,
    discoverSimilar: function (id) {
      if (!/^[1-9]\d*$/.test(String(id))) return;
      var url=new URL(BASE_URL+'/discover?view=similar&song='+encodeURIComponent(id),location.href);
      closeNowPlaying();
      if (window.VibeboxNavigation) window.VibeboxNavigation.navigateTo(url,false);
      else location.href=url.href;
    },
    playSnapshot: function (songs, randomOrder, startId, source) {
      setPlaybackContext(songs.slice(0,200));
      if (!playbackContext.length) return;
      contextSource = source || 2;
      if (randomOrder) {
        for (var i=playbackContext.length-1;i>0;i--) {
          var j=Math.floor(Math.random()*(i+1));
          var entry=playbackContext[i];
          playbackContext[i]=playbackContext[j];
          playbackContext[j]=entry;
        }
        fixedContextOrder=true;
      }
      var first = playbackContext.find(function (song) { return String(song.id) === String(startId); }) || playbackContext[0];
      playSong(songSnapshot(first), {source:contextSource});
    },
    getQueue: function () { return queue; },
    clearQueue: clearQueue,
    renderQueue: function () { renderQueue(); },
    saveQueue: function () { saveQueue(); },
    getCurrentSong: function () { return currentSong; },
    setContext: setPlaybackContext,
    playList: function (rows, randomOrder) {
      setPlaybackContext(rows);
      contextSource = 2;
      if (!playbackContext.length) return;
      if (randomOrder) {
        for (var i = playbackContext.length - 1; i > 0; i--) {
          var j = Math.floor(Math.random() * (i + 1));
          var song = playbackContext[i];
          playbackContext[i] = playbackContext[j];
          playbackContext[j] = song;
        }
        fixedContextOrder = true;
      }
      var ids = new Set(playbackContext.map(function (song) { return String(song.id); }));
      queue = queue.filter(function (song) { return !ids.has(String(song.id)); });
      renderQueue();
      saveQueue();
      playSong(songSnapshot(playbackContext[0]), {source: 2});
    },
    hydrateDurations: hydrateVisibleDurations,
  };

  hydrateVisibleDurations(document);
  window.addEventListener('vibebox:navigated', function () {
    hydrateVisibleDurations(document);
    if (engine) engine.changed();
  });

  // Prevent audio cascade on bfcache restore (back/forward navigation)
  window.addEventListener('pageshow', function (e) {
    if (e.persisted && audio) {
      if (engine) engine.clear();
      audio.pause();
    }
  });

  // Click play buttons
  document.addEventListener('click', function (e) {
    var queueButton = e.target.closest('[data-queue-add]');
    if (queueButton) {
      var queuedSong = getSongData(queueButton.closest('.song-row'));
      if (queuedSong) addToQueue(queuedSong);
      return;
    }
    var recent = e.target.closest('[data-recent-play]');
    var resume = e.target.closest('[data-resume-play]');
    if (resume) {
      playSong({id: resume.dataset.songId, src: resume.dataset.src, title: resume.dataset.title,
        artist: resume.dataset.artist, cover: resume.dataset.cover}, {startAt: Number(resume.dataset.position) / 1000,
        resumeDuration: Number(resume.dataset.duration) / 1000, source: 5, preserveContext: true});
      return;
    }
    if (recent) {
      setPlaybackContext(visibleSongRows());
      playSong({ id: recent.dataset.songId, src: recent.dataset.src, title: recent.dataset.title,
        artist: recent.dataset.artist, cover: recent.dataset.cover, initials: recent.dataset.initials });
      return;
    }
    var btn = e.target.closest('.play-btn');
    if (!btn) return;
    e.preventDefault();
    var row = btn.closest('.song-row');
    if (!row) return;
    var song = getSongData(row);
    if (!song) return;
    if (currentSong && row === currentSong.rowEl && !audio.paused) {
      audio.pause();
      return;
    }
    setPlaybackContext(visibleSongRows());
    playSong(song);
  });
})();
