(function () {
  'use strict';

  var menu = null;
  var targetRow = null;
  var playlistsCache = null;

  document.addEventListener('contextmenu', function (e) {
    var row = e.target.closest('.song-row');
    if (!row) return;
    e.preventDefault();
    targetRow = row;
    if (!menu) {
      menu = document.createElement('div');
      menu.className = 'ctx-menu';
      document.body.appendChild(menu);
      document.addEventListener('click', hideMenu);
      document.addEventListener('keydown', function (ev) {
        if (ev.code === 'Escape') hideMenu();
      });
    }
    buildMenu();
    positionMenu(e.clientX, e.clientY);
    menu.classList.add('show');
  });

  function hideMenu() {
    if (!menu) return;
    menu.classList.remove('show');
    menu.innerHTML = '';
    targetRow = null;
  }

  function buildMenu() {
    menu.innerHTML = '';
    addItem('Play next', function () { queueNext(); });
    addItem('Add to queue', function () { queueAppend(); });
    addDivider();
    var sub = addSubmenu('Add to playlist');
    loadPlaylists(sub);
    addDivider();
    var id = targetRow.getAttribute('data-song-id');
    if (id) {
      addItem('Copy song link', function () {
        var url = BASE_URL + '/songs?id=' + id;
        navigator.clipboard.writeText(url).catch(function () {});
      });
      addItem('Download', function () {
        window.location.href = BASE_URL + '/songs/download?id=' + id;
      });
    }
  }

  function addItem(text, cb) {
    var btn = document.createElement('button');
    btn.className = 'ctx-item';
    btn.textContent = text;
    btn.addEventListener('click', function (e) { e.stopPropagation(); hideMenu(); cb(); });
    menu.appendChild(btn);
    return btn;
  }

  function addDivider() {
    var div = document.createElement('div');
    div.className = 'ctx-divider';
    menu.appendChild(div);
  }

  function addSubmenu(text) {
    var wrap = document.createElement('div');
    wrap.className = 'ctx-item ctx-submenu';
    wrap.textContent = text;
    var sub = document.createElement('div');
    sub.className = 'ctx-submenu-wrap';
    wrap.appendChild(sub);
    menu.appendChild(wrap);
    return sub;
  }

  function loadPlaylists(container) {
    if (playlistsCache) {
      renderPlaylists(container, playlistsCache);
      return;
    }
    fetch(BASE_URL + '/playlists/json')
      .then(function (r) { return r.json(); })
      .then(function (data) {
        playlistsCache = data;
        renderPlaylists(container, data);
      })
      .catch(function () {
        var el = document.createElement('div');
        el.className = 'ctx-item';
        el.textContent = 'Failed to load';
        container.appendChild(el);
      });
  }

  function renderPlaylists(container, playlists) {
    if (!playlists || playlists.length === 0) {
      var el = document.createElement('div');
      el.className = 'ctx-item';
      el.textContent = 'No playlists';
      container.appendChild(el);
      return;
    }
    playlists.forEach(function (p) {
      var btn = document.createElement('button');
      btn.className = 'ctx-item';
      btn.textContent = p.name;
      btn.addEventListener('click', function (e) {
        e.stopPropagation();
        hideMenu();
        addToPlaylist(p.id);
      });
      container.appendChild(btn);
    });
  }

  function queueNext() {
    var song = getSongFromRow(targetRow);
    if (!song || !window.VibeboxPlayer) return;
    var q = window.VibeboxPlayer.getQueue();
    q.unshift(song);
    window.VibeboxPlayer.renderQueue();
    if (window.VibeboxPlayer.saveQueue) window.VibeboxPlayer.saveQueue();
  }

  function queueAppend() {
    var song = getSongFromRow(targetRow);
    if (!song || !window.VibeboxPlayer) return;
    window.VibeboxPlayer.addToQueue(song);
  }

  function addToPlaylist(playlistId) {
    var songId = targetRow.getAttribute('data-song-id');
    if (!songId) return;
    var fd = new FormData();
    fd.append('_token', getToken());
    fd.append('playlist_id', playlistId);
    fd.append('song_id', songId);
    fetch(BASE_URL + '/playlists/add-song', { method: 'POST', body: fd })
      .then(function () {
        showFlash('Added to playlist');
      })
      .catch(function () {});
  }

  function getSongFromRow(row) {
    var btn = row.querySelector('.play-btn');
    if (!btn) return null;
    var id = row.getAttribute('data-song-id');
    var titleEl = row.querySelector('.song-title');
    var artistEl = row.querySelector('.song-artist');
    var artEl = row.querySelector('.song-art');
    return {
      id: id,
      src: btn.getAttribute('data-src'),
      cover: btn.getAttribute('data-cover') || '',
      title: titleEl ? titleEl.textContent : '',
      artist: artistEl ? artistEl.textContent : '',
      initials: artEl ? artEl.textContent : '?',
      rowEl: row,
    };
  }

  function positionMenu(x, y) {
    var mw = 200;
    var mh = menu.offsetHeight || 260;
    var vw = window.innerWidth;
    var vh = window.innerHeight;
    var left = Math.min(x, vw - mw - 8);
    var top = Math.min(y, vh - mh - 8);
    menu.style.left = Math.max(8, left) + 'px';
    menu.style.top = Math.max(8, top) + 'px';
  }

  function getToken() {
    return window.CSRF_TOKEN || '';
  }

  function showFlash(msg) {
    var tc = document.getElementById('toast-container');
    if (!tc) return;
    var el = document.createElement('div');
    el.className = 'toast-msg toast-success';
    el.textContent = msg;
    tc.appendChild(el);
    if (window.setupToast) window.setupToast(el);
  }
})();
