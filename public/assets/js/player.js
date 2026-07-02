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
  var queueList = document.getElementById('queue-list');
  var btnQueueClose = document.getElementById('btn-queue-close');
  var queueTemplate = document.getElementById('queue-item-template');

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
  var npCurrent = document.getElementById('np-current');
  var npDuration = document.getElementById('np-duration');
  var npQueueList = document.getElementById('np-queue-list');
  var npQueueCount = document.getElementById('np-queue-count');
  var npLyricsBtn = document.getElementById('np-lyrics-btn');
  var npLyricsSection = document.getElementById('np-lyrics-section');
  var npLyricsContent = document.getElementById('np-lyrics-content');
  var playerInfo = document.getElementById('player-info');

  var artBg = '';

  var queue = [];
  var currentSong = null;
  var shuffle = localStorage.getItem('vibebox-shuffle') === 'true';
  var repeat = localStorage.getItem('vibebox-repeat') || 'none';
  var radio = localStorage.getItem('vibebox-radio') === 'true';
  var volume = parseFloat(localStorage.getItem('vibebox-volume')) || 1;
  var isPlaying = false;

  audio.volume = Math.min(volume, 1);

  var speeds = [1, 1.25, 1.5, 1.75, 2, 0.5, 0.75];
  var speedIndex = 0;

  function updateSpeedUI() {
    var text = speeds[speedIndex] + 'x';
    if (btnSpeed) btnSpeed.textContent = text;
    if (npSpeed) npSpeed.textContent = text;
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

  function updateShuffleUI() { if (btnShuffle) btnShuffle.style.color = shuffle ? '#8b5cf6' : ''; }
  function updateRepeatUI() {
    if (!btnRepeat) return;
    if (repeat === 'one') btnRepeat.textContent = '🔂';
    else if (repeat === 'all') btnRepeat.textContent = '🔁';
    else btnRepeat.textContent = '🔁';
    btnRepeat.style.color = repeat !== 'none' ? '#8b5cf6' : '';
  }
  function updateRadioUI() { if (btnRadio) btnRadio.style.color = radio ? '#22c55e' : ''; }

  updateShuffleUI();
  updateRepeatUI();
  updateRadioUI();

  function formatTime(s) {
    if (isNaN(s) || !isFinite(s)) return '0:00';
    var m = Math.floor(s / 60);
    var sec = Math.floor(s % 60);
    return m + ':' + (sec < 10 ? '0' : '') + sec;
  }

  function showBar() { bar.style.display = 'flex'; }

  function playSong(song) {
    currentSong = song;
    audio.src = song.src;
    audio.load();
    audio.play().catch(function () {});
    showBar();
    if (art) {
      if (song.cover) { art.style.backgroundImage = 'url(' + song.cover + ')'; art.style.backgroundSize = 'cover'; art.style.backgroundPosition = 'center'; art.textContent = ''; }
      else { art.style.backgroundImage = ''; art.textContent = song.initials || '?'; }
    }
    if (title) title.textContent = song.title;
    if (artist) artist.textContent = song.artist;
    if (btnPlay) btnPlay.textContent = '⏸';
    isPlaying = true;
    document.querySelectorAll('.song-row.playing').forEach(function (r) { r.classList.remove('playing'); });
    if (song.rowEl) song.rowEl.classList.add('playing');
    trackPlay(song.id);
    updateNowPlaying(song);
    if (song.rowEl) {
      setTimeout(function() { song.rowEl.scrollIntoView({ behavior: 'smooth', block: 'center' }); }, 100);
    }
  }

  function trackPlay(songId) {
    if (!songId) return;
    var fd = new FormData();
    fd.append('song_id', songId);
    fetch(BASE_URL + '/history/track', { method: 'POST', body: fd });
  }

  function togglePlay() {
    if (!currentSong) {
      var first = document.querySelector('.song-row[data-song-id]');
      if (first) { first.querySelector('.play-btn').click(); }
      return;
    }
    if (audio.paused) {
      audio.play().catch(function () {});
      if (btnPlay) btnPlay.textContent = '⏸';
      if (npPlay) npPlay.textContent = '⏸';
      isPlaying = true;
    } else {
      audio.pause();
      if (btnPlay) btnPlay.textContent = '▶';
      if (npPlay) npPlay.textContent = '▶';
      isPlaying = false;
    }
  }

  function nextSong() {
    if (repeat === 'one' && currentSong) {
      audio.currentTime = 0;
      audio.play().catch(function () {});
      return;
    }
    var next = null;
    if (queue.length > 0) {
      next = queue.shift();
      renderQueue();
      saveQueue();
    } else if (currentSong) {
      var all = document.querySelectorAll('.song-row[data-song-id]');
      var idx = Array.from(all).indexOf(currentSong.rowEl);
      if (idx < all.length - 1) next = getSongData(all[idx + 1]);
      else if (repeat === 'all' && all.length > 0) next = getSongData(all[0]);
    }
    if (next) { playSong(next); return; }
    if (radio) { fetchRandom(); return; }
    if (btnPlay) btnPlay.textContent = '▶'; isPlaying = false;
  }

  function fetchRandom() {
    var url = BASE_URL + '/songs/random';
    if (currentSong && currentSong.id) url += '?exclude=' + currentSong.id;
    fetch(url)
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data.error) { if (btnPlay) btnPlay.textContent = '▶'; isPlaying = false; return; }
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
        });
      })
      .catch(function () { if (btnPlay) btnPlay.textContent = '▶'; isPlaying = false; });
  }

  function prevSong() {
    if (audio.currentTime > 3) { audio.currentTime = 0; return; }
    if (!currentSong) return;
    var all = document.querySelectorAll('.song-row[data-song-id]');
    var idx = Array.from(all).indexOf(currentSong.rowEl);
    if (idx > 0) playSong(getSongData(all[idx - 1]));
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
      artist: artistEl ? artistEl.textContent : '',
      initials: artEl ? artEl.textContent : '?',
      rowEl: row,
    };
  }

  function addToQueue(song) {
    queue.push(song);
    renderQueue();
    saveQueue();
  }

  function renderQueue() {
    if (!queueList) return;
    queueList.innerHTML = '';
    queue.forEach(function (s, i) {
      var item = document.createElement('div');
      item.className = 'queue-item';
      item.innerHTML =
        '<span class="queue-item-title">' + escapeHtml(s.title) + '</span>' +
        '<span class="queue-item-artist">' + escapeHtml(s.artist) + '</span>' +
        '<button class="queue-item-remove player-btn" data-idx="' + i + '">✕</button>';
      item.querySelector('.queue-item-remove').addEventListener('click', function () {
        queue.splice(i, 1);
        renderQueue();
        saveQueue();
      });
      item.addEventListener('click', function (e) {
        if (e.target.tagName !== 'BUTTON') {
          playSong(s);
        }
      });
      queueList.appendChild(item);
    });
    renderNpQueue();
  }

  function saveQueue() {
    var data = queue.map(function (s) {
      return { id: s.id, src: s.src, cover: s.cover || '', title: s.title, artist: s.artist, initials: s.initials || '?' };
    });
    localStorage.setItem('vibebox-queue', JSON.stringify(data));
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
      var saved = localStorage.getItem('vibebox-queue');
      if (!saved) return;
      var data = JSON.parse(saved);
      if (!Array.isArray(data) || data.length === 0) return;
      queue = data.map(function (s) {
        return { id: s.id, src: s.src, cover: s.cover || '', title: s.title, artist: s.artist, initials: s.initials || '?', rowEl: resolveRowEl(s.id) };
      });
      renderQueue();
    } catch (e) {}
  }

  function escapeHtml(s) {
    var d = document.createElement('div');
    d.appendChild(document.createTextNode(s || ''));
    return d.innerHTML;
  }

  function toggleQueue() {
    if (!queuePanel) return;
    queuePanel.style.display = queuePanel.style.display === 'none' ? 'block' : 'none';
  }

  if (btnQueueToggle) btnQueueToggle.addEventListener('click', toggleQueue);
  if (btnQueueClose) btnQueueClose.addEventListener('click', toggleQueue);

  // Event listeners
  if (btnPlay) btnPlay.addEventListener('click', togglePlay);
  if (btnNext) btnNext.addEventListener('click', nextSong);
  if (btnPrev) btnPrev.addEventListener('click', prevSong);

  if (btnShuffle) btnShuffle.addEventListener('click', function () {
    shuffle = !shuffle;
    localStorage.setItem('vibebox-shuffle', shuffle);
    updateShuffleUI();
  });

  if (btnRepeat) btnRepeat.addEventListener('click', function () {
    if (repeat === 'none') repeat = 'all';
    else if (repeat === 'all') repeat = 'one';
    else repeat = 'none';
    localStorage.setItem('vibebox-repeat', repeat);
    updateRepeatUI();
  });

  if (btnRadio) btnRadio.addEventListener('click', function () {
    radio = !radio;
    localStorage.setItem('vibebox-radio', radio);
    updateRadioUI();
  });

  // Volume
  function updateVolumeUI() {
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

  // Progress
  function updateProgress() {
    if (!audio.duration || !progressFilled || !currentTime || !duration) return;
    var pct = (audio.currentTime / audio.duration) * 100;
    progressFilled.style.width = pct + '%';
    currentTime.textContent = formatTime(audio.currentTime);
    duration.textContent = formatTime(audio.duration);
    if (npProgressFilled) { npProgressFilled.style.width = pct + '%'; }
    if (npCurrent) npCurrent.textContent = formatTime(audio.currentTime);
    if (npDuration) npDuration.textContent = formatTime(audio.duration);
  }

  if (progress) {
    progress.addEventListener('click', function (e) {
      if (!audio.duration) return;
      var rect = progress.getBoundingClientRect();
      var pct = (e.clientX - rect.left) / rect.width;
      audio.currentTime = pct * audio.duration;
    });
  }

  audio.addEventListener('timeupdate', updateProgress);
  audio.addEventListener('loadedmetadata', updateProgress);
  audio.addEventListener('ended', nextSong);
  audio.addEventListener('play', function () { if (btnPlay) btnPlay.textContent = '⏸'; if (npPlay) npPlay.textContent = '⏸'; isPlaying = true; });
  audio.addEventListener('pause', function () { if (btnPlay) btnPlay.textContent = '▶'; if (npPlay) npPlay.textContent = '▶'; isPlaying = false; });

  // Keyboard shortcuts
  document.addEventListener('keydown', function (e) {
    if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA' || e.target.tagName === 'SELECT') return;
    switch (e.code) {
      case 'Space': e.preventDefault(); togglePlay(); break;
      case 'ArrowRight': if (audio.duration) audio.currentTime = Math.min(audio.currentTime + 5, audio.duration); break;
      case 'ArrowLeft': audio.currentTime = Math.max(audio.currentTime - 5, 0); break;
      case 'ArrowUp': volume = Math.min(1, volume + 0.1); audio.volume = volume; localStorage.setItem('vibebox-volume', volume); updateVolumeUI(); e.preventDefault(); break;
      case 'ArrowDown': volume = Math.max(0, volume - 0.1); audio.volume = volume; localStorage.setItem('vibebox-volume', volume); updateVolumeUI(); e.preventDefault(); break;
      case 'KeyN': nextSong(); break;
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

  // Now-playing overlay
  function updateNowPlaying(song) {
    if (!npTitle) return;
    npTitle.textContent = song.title || '—';
    npArtist.textContent = song.artist || '—';
    if (npArt) {
      if (song.cover) { npArt.style.backgroundImage = 'url(' + song.cover + ')'; npArt.style.backgroundSize = 'cover'; npArt.style.backgroundPosition = 'center'; npArt.textContent = ''; }
      else { npArt.style.backgroundImage = ''; npArt.textContent = song.initials || '?'; }
    }
    if (npArtWrap) {
      if (song.cover) { npArtWrap.style.background = 'transparent'; }
      else {
        var bg = song.rowEl ? song.rowEl.querySelector('.song-art') : null;
        if (bg) { artBg = bg.style.backgroundColor || '#2d1f4e'; }
        else if (!artBg) { artBg = '#2d1f4e'; }
        npArtWrap.style.background = artBg;
      }
    }
    if (npPlay) npPlay.textContent = audio.paused ? '▶' : '⏸';
  }

  function openNowPlaying() {
    if (!npOverlay || !currentSong) return;
    updateNowPlaying(currentSong);
    renderNpQueue();
    npOverlay.style.display = 'flex';
    if (npShuffle) npShuffle.style.color = shuffle ? '#8b5cf6' : '';
    if (npRepeat) {
      if (repeat === 'one') npRepeat.textContent = '🔂';
      else npRepeat.textContent = '🔁';
      npRepeat.style.color = repeat !== 'none' ? '#8b5cf6' : '';
    }
    updateNpVolumeUI();
  }

  function closeNowPlaying() {
    if (npOverlay) npOverlay.style.display = 'none';
  }

  if (playerInfo) playerInfo.addEventListener('click', openNowPlaying);
  if (npClose) npClose.addEventListener('click', closeNowPlaying);
  if (npBackdrop) npBackdrop.addEventListener('click', closeNowPlaying);

  if (npPlay) npPlay.addEventListener('click', togglePlay);
  if (npPrev) npPrev.addEventListener('click', prevSong);
  if (npNext) npNext.addEventListener('click', nextSong);

  if (npShuffle) npShuffle.addEventListener('click', function () {
    shuffle = !shuffle;
    localStorage.setItem('vibebox-shuffle', shuffle);
    updateShuffleUI();
    npShuffle.style.color = shuffle ? '#8b5cf6' : '';
  });

  if (npRepeat) npRepeat.addEventListener('click', function () {
    if (repeat === 'none') repeat = 'all';
    else if (repeat === 'all') repeat = 'one';
    else repeat = 'none';
    localStorage.setItem('vibebox-repeat', repeat);
    updateRepeatUI();
    npRepeat.style.color = repeat !== 'none' ? '#8b5cf6' : '';
    if (repeat === 'one') npRepeat.textContent = '🔂';
    else npRepeat.textContent = '🔁';
  });

  if (npLyricsBtn) npLyricsBtn.addEventListener('click', function () {
    if (!npLyricsSection || !currentSong) return;
    if (npLyricsSection.classList.contains('open')) {
      npLyricsSection.classList.remove('open');
      return;
    }
    fetch(BASE_URL + '/songs/lyrics?id=' + currentSong.id)
      .then(function (r) { return r.json(); })
      .then(function (data) {
        npLyricsContent.textContent = data.lyrics || 'No lyrics available.';
        npLyricsSection.classList.add('open');
      })
      .catch(function () {
        npLyricsContent.textContent = 'Failed to load lyrics.';
        npLyricsSection.classList.add('open');
      });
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

  if (npProgress) {
    npProgress.addEventListener('click', function (e) {
      if (!audio.duration) return;
      var rect = npProgress.getBoundingClientRect();
      audio.currentTime = ((e.clientX - rect.left) / rect.width) * audio.duration;
    });
  }

  function updateNpVolumeUI() {
    if (npVolumeFilled) npVolumeFilled.style.width = (volume * 100) + '%';
    if (npVolume) npVolume.textContent = volume === 0 ? '🔇' : volume < 0.5 ? '🔉' : '🔊';
  }

  function renderNpQueue() {
    if (!npQueueList) return;
    npQueueList.innerHTML = '';
    if (npQueueCount) npQueueCount.textContent = queue.length + ' song' + (queue.length !== 1 ? 's' : '');
    queue.forEach(function (s, i) {
      var item = document.createElement('div');
      item.className = 'np-queue-item';
      item.innerHTML =
        '<span class="np-queue-item-title">' + escapeHtml(s.title) + '</span>' +
        '<span class="np-queue-item-artist">' + escapeHtml(s.artist) + '</span>' +
        '<button class="np-queue-item-remove" data-idx="' + i + '">✕</button>';
      item.querySelector('.np-queue-item-remove').addEventListener('click', function (e) {
        e.stopPropagation();
        queue.splice(i, 1);
        renderNpQueue();
        renderQueue();
      });
      item.addEventListener('click', function (e) {
        if (e.target.tagName !== 'BUTTON') playSong(s);
      });
      npQueueList.appendChild(item);
    });
  }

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

  // Expose global API
  window.VibeboxPlayer = {
    play: playSong,
    toggle: togglePlay,
    next: nextSong,
    prev: prevSong,
    addToQueue: addToQueue,
    getQueue: function () { return queue; },
    clearQueue: function () { queue = []; renderQueue(); saveQueue(); },
    renderQueue: function () { renderQueue(); },
    saveQueue: function () { saveQueue(); },
    getCurrentSong: function () { return currentSong; },
  };

  // Prevent audio cascade on bfcache restore (back/forward navigation)
  window.addEventListener('pageshow', function (e) {
    if (e.persisted && audio) {
      audio.pause();
    }
  });

  // Click play buttons
  document.addEventListener('click', function (e) {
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
    playSong(song);
  });
})();
