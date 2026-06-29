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

  var queue = [];
  var currentSong = null;
  var shuffle = localStorage.getItem('vibebox-shuffle') === 'true';
  var repeat = localStorage.getItem('vibebox-repeat') || 'none';
  var volume = parseFloat(localStorage.getItem('vibebox-volume')) || 1;
  var isPlaying = false;

  audio.volume = Math.min(volume, 1);

  function updateShuffleUI() { if (btnShuffle) btnShuffle.style.color = shuffle ? '#8b5cf6' : ''; }
  function updateRepeatUI() {
    if (!btnRepeat) return;
    if (repeat === 'one') btnRepeat.textContent = '🔂';
    else if (repeat === 'all') btnRepeat.textContent = '🔁';
    else btnRepeat.textContent = '🔁';
    btnRepeat.style.color = repeat !== 'none' ? '#8b5cf6' : '';
  }

  updateShuffleUI();
  updateRepeatUI();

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
    if (art) art.textContent = song.initials || '?';
    if (title) title.textContent = song.title;
    if (artist) artist.textContent = song.artist;
    if (btnPlay) btnPlay.textContent = '⏸';
    isPlaying = true;
    document.querySelectorAll('.song-row.playing').forEach(function (r) { r.classList.remove('playing'); });
    if (song.rowEl) song.rowEl.classList.add('playing');
    trackPlay(song.id);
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
      isPlaying = true;
    } else {
      audio.pause();
      if (btnPlay) btnPlay.textContent = '▶';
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
    } else if (currentSong) {
      var all = document.querySelectorAll('.song-row[data-song-id]');
      var idx = Array.from(all).indexOf(currentSong.rowEl);
      if (idx < all.length - 1) next = getSongData(all[idx + 1]);
      else if (repeat === 'all' && all.length > 0) next = getSongData(all[0]);
    }
    if (next) playSong(next);
    else { if (btnPlay) btnPlay.textContent = '▶'; isPlaying = false; }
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
      title: titleEl ? titleEl.textContent : '',
      artist: artistEl ? artistEl.textContent : '',
      initials: artEl ? artEl.textContent : '?',
      rowEl: row,
    };
  }

  function addToQueue(song) {
    queue.push(song);
    renderQueue();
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
      });
      item.addEventListener('click', function (e) {
        if (e.target.tagName !== 'BUTTON') {
          playSong(s);
        }
      });
      queueList.appendChild(item);
    });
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

  // Progress
  function updateProgress() {
    if (!audio.duration || !progressFilled || !currentTime || !duration) return;
    var pct = (audio.currentTime / audio.duration) * 100;
    progressFilled.style.width = pct + '%';
    currentTime.textContent = formatTime(audio.currentTime);
    duration.textContent = formatTime(audio.duration);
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
  audio.addEventListener('play', function () { if (btnPlay) btnPlay.textContent = '⏸'; isPlaying = true; });
  audio.addEventListener('pause', function () { if (btnPlay) btnPlay.textContent = '▶'; isPlaying = false; });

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
    }
  });

  // Expose global API
  window.VibeboxPlayer = {
    play: playSong,
    toggle: togglePlay,
    next: nextSong,
    prev: prevSong,
    addToQueue: addToQueue,
    getQueue: function () { return queue; },
    clearQueue: function () { queue = []; renderQueue(); },
    getCurrentSong: function () { return currentSong; },
  };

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
