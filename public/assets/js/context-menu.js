(function () {
  'use strict';

  var menu = null;
  var menuBackdrop = null;
  var targetRow = null;
  var menuOpener = null;
  var closeActiveSort = null;
  var playlistsCache = null;
  var mobileQuery = window.matchMedia('(max-width: 767.98px)');

  document.addEventListener('contextmenu', function (e) {
    var row = e.target.closest('.song-row');
    if (!row || !row.querySelector('.play-btn[data-src]')) return;
    e.preventDefault();
    openMenu(row, e.clientX, e.clientY);
  });

  document.addEventListener('click', function (event) {
    var button = event.target.closest('[data-song-menu]');
    if (!button) return;
    var row = button.closest('.song-row');
    if (!row) return;
    event.stopPropagation();
    menuOpener = button;
    var rect = button.getBoundingClientRect();
    openMenu(row, rect.right, rect.bottom);
  });

  document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') return;
    hideMenu();
    if (closeActiveSort) closeActiveSort();
  });

  function openMenu(row, x, y) {
    targetRow = row;
    if (!menu) {
      menu = document.createElement('div');
      menu.className = 'ctx-menu';
      menu.setAttribute('role', 'menu');
      document.body.appendChild(menu);
      menuBackdrop = document.createElement('div');
      menuBackdrop.className = 'ctx-menu-backdrop';
      menuBackdrop.hidden = true;
      menuBackdrop.addEventListener('click', hideMenu);
      document.body.insertBefore(menuBackdrop, menu);
      document.addEventListener('click', hideMenu);
    }
    buildMenu();
    if (mobileQuery.matches) {
      menu.setAttribute('role', 'dialog');
      menu.setAttribute('aria-modal', 'true');
      menuBackdrop.hidden = false;
    } else {
      menu.setAttribute('role', 'menu');
      menu.removeAttribute('aria-modal');
      positionMenu(x, y);
    }
    menu.classList.add('show');
    var firstControl = menu.querySelector('button');
    if ((mobileQuery.matches || menuOpener) && firstControl) firstControl.focus({ preventScroll: true });
  }

  function hydrateMobileActions(root) {
    if (!mobileQuery.matches) {
      root.querySelectorAll('.song-more-btn').forEach(function (button) { button.remove(); });
      root.querySelectorAll('[data-mobile-play-ready="1"]').forEach(function (target) {
        target.classList.remove('mobile-play-target');
        target.removeAttribute('role');
        target.removeAttribute('tabindex');
        target.removeAttribute('aria-label');
      });
      document.documentElement.classList.remove('mobile-actions-ready');
      return;
    }
    root.querySelectorAll('.song-row[data-song-id]').forEach(function (row) {
      var playButton = row.querySelector('.play-btn');
      var title = row.querySelector('.song-title');
      var label = title ? title.textContent.trim() : 'song';

      [row.querySelector('.s-col-art'), row.querySelector('.s-col-title')].forEach(function (target) {
        if (!target || !playButton) return;
        target.classList.add('mobile-play-target');
        target.setAttribute('role', 'button');
        target.setAttribute('tabindex', '0');
        target.setAttribute('aria-label', 'Play ' + label);
        if (target.dataset.mobilePlayReady === '1') return;
        target.dataset.mobilePlayReady = '1';
        target.addEventListener('click', function (event) {
          if (event.target.closest('a, button, input, form')) return;
          playButton.click();
        });
        target.addEventListener('keydown', function (event) {
          if (event.key !== 'Enter' && event.key !== ' ') return;
          if (event.target.closest('a, button, input, form')) return;
          event.preventDefault();
          playButton.click();
        });
      });

      var button = row.querySelector('.song-more-btn, [data-song-menu]');
      if (!button) {
        button = document.createElement('button');
        button.type = 'button';
        button.className = 'song-more-btn';
        button.setAttribute('aria-label', 'More actions for ' + label);
        button.innerHTML = '<svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="5" cy="12" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="19" cy="12" r="1.5"/></svg>';
        button.addEventListener('click', function (event) {
          event.stopPropagation();
          menuOpener = button;
          var rect = button.getBoundingClientRect();
          openMenu(row, rect.right, rect.bottom);
        });
        row.appendChild(button);
      }
    });
    document.documentElement.classList.add('mobile-actions-ready');
  }

  function hideMenu() {
    if (!menu) return;
    menu.classList.remove('show');
    menu.innerHTML = '';
    if (menuBackdrop) menuBackdrop.hidden = true;
    targetRow = null;
    if (menuOpener && document.contains(menuOpener)) menuOpener.focus({ preventScroll: true });
    menuOpener = null;
  }

  function buildMenu() {
    menu.innerHTML = '';
    if (mobileQuery.matches) addMobileHeader();
    addItem('Play next', function (row) { queueNext(row); });
    addItem('Add to queue', function (row) { queueAppend(row); });
    var favoriteButton = targetRow.querySelector('.fav-btn');
    if (favoriteButton) {
      addItem(favoriteButton.classList.contains('active') ? 'Remove from favorites' : 'Add to favorites', function (row) {
        var button = row.querySelector('.fav-btn');
        if (button) button.click();
      });
    }
    addDivider();
    var sub = addSubmenu('Add to playlist');
    loadPlaylists(sub);
    addDivider();
    var id = targetRow.getAttribute('data-song-id');
    if (id) {
      addItem('Similar Tracks', function () { window.VibeboxPlayer?.discoverSimilar(id); });
      addItem('Song Radio', function () { window.VibeboxPlayer?.radioFrom('song', id); });
      addItem('Artist Radio', function () { window.VibeboxPlayer?.radioFrom('artist', id); });
      addItem('Copy song link', function () {
        var url = BASE_URL + '/songs?id=' + id;
        navigator.clipboard.writeText(url).catch(function () {});
      });
      addItem('Download', function () {
        window.location.href = BASE_URL + '/songs/download?id=' + id;
      });
      if (window.VibeboxOffline && window.VibeboxOffline.supported()) {
        var offlineSong = getSongFromRow(targetRow);
        var offlineButton = addItem('Save offline', function (row) {
          var song = getSongFromRow(row);
          window.VibeboxOffline.toggle(song).then(function (result) {
            showFlash(result.saved ? 'Saved for offline listening' : 'Removed offline copy');
          }).catch(function (error) {
            showFlash(error.message || 'Could not update offline copy', 'error');
          });
        });
        window.VibeboxOffline.isSaved(offlineSong && offlineSong.src).then(function (saved) {
          if (offlineButton.isConnected) offlineButton.textContent = saved ? 'Remove offline copy' : 'Save offline';
        });
      }
    }
    var removeButton = targetRow.querySelector('.playlist-remove-btn');
    if (removeButton) {
      addDivider();
      addItem('Remove from playlist', function () { removeButton.click(); }, 'danger');
    }
    var deleteButton = targetRow.querySelector('.song-del-btn');
    if (deleteButton) {
      addDivider();
      addItem('Delete song', function () { deleteButton.click(); }, 'danger');
    }
  }

  function addMobileHeader() {
    var header = document.createElement('div');
    header.className = 'ctx-song-header';

    var artSource = targetRow.querySelector('.song-art');
    var art = document.createElement('span');
    art.className = 'ctx-song-art';
    if (artSource) {
      art.style.cssText = artSource.style.cssText;
      art.textContent = artSource.textContent;
    }

    var copy = document.createElement('span');
    copy.className = 'ctx-song-copy';
    var title = document.createElement('strong');
    title.textContent = (targetRow.querySelector('.song-title') || {}).textContent || 'Song actions';
    var artist = document.createElement('span');
    artist.textContent = (targetRow.querySelector('.artist-link') || targetRow.querySelector('.song-artist') || {}).textContent || '';
    copy.appendChild(title);
    copy.appendChild(artist);

    var close = document.createElement('button');
    close.type = 'button';
    close.className = 'ctx-close-btn';
    close.setAttribute('aria-label', 'Close song actions');
    close.innerHTML = '<svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18"/><path d="M6 6l12 12"/></svg>';
    close.addEventListener('click', function (event) {
      event.stopPropagation();
      hideMenu();
    });

    header.appendChild(art);
    header.appendChild(copy);
    header.appendChild(close);
    menu.appendChild(header);
  }

  function addItem(text, cb, variant) {
    var btn = document.createElement('button');
    btn.className = 'ctx-item' + (variant ? ' ' + variant : '');
    btn.textContent = text;
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var row = targetRow;
      hideMenu();
      cb(row);
    });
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
    var toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.className = 'ctx-submenu-toggle';
    toggle.textContent = text;
    toggle.setAttribute('aria-expanded', 'false');
    var sub = document.createElement('div');
    sub.className = 'ctx-submenu-wrap';
    wrap.append(toggle, sub);
    toggle.addEventListener('click', function (event) {
      event.stopPropagation();
      toggle.setAttribute('aria-expanded', String(wrap.classList.toggle('open')));
    });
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
        var row = targetRow;
        var pid = p.id;
        hideMenu();
        addToPlaylist(pid, row);
      });
      container.appendChild(btn);
    });
  }

  function queueNext(row) {
    var song = row ? getSongFromRow(row) : null;
    if (!song || !window.VibeboxPlayer) return;
    window.VibeboxPlayer.addToQueue(song, true);
  }

  function queueAppend(row) {
    var song = row ? getSongFromRow(row) : null;
    if (!song || !window.VibeboxPlayer) return;
    window.VibeboxPlayer.addToQueue(song);
  }

  function addToPlaylist(playlistId, row) {
    var songId = row ? row.getAttribute('data-song-id') : null;
    if (!songId) return;
    var fd = new FormData();
    fd.append('_token', getToken());
    fd.append('playlist_id', playlistId);
    fd.append('song_id', songId);
    var request = new AbortController();
    var timeout = setTimeout(function () { request.abort(); }, 15000);
    fetch(BASE_URL + '/playlists/add-song', {
      method: 'POST', body: fd, headers: { Accept: 'application/json' }, signal: request.signal
    })
      .then(async function (response) {
        if (!response.headers.get('Content-Type')?.includes('application/json')) throw new Error('Could not add this song.');
        var result = await response.json();
        if (!response.ok || result.ok !== true) throw new Error(result.error || 'Could not add this song.');
        showFlash('Added to playlist');
      })
      .catch(function (error) {
        showFlash(request.signal.aborted ? 'Request timed out. Check the playlist before retrying.' : error instanceof TypeError ? 'Could not add this song.' : error.message, 'error');
      })
      .finally(function () { clearTimeout(timeout); });
  }

  function getSongFromRow(row) {
    var btn = row.querySelector('.play-btn');
    if (!btn) return null;
    var id = row.getAttribute('data-song-id');
    var titleEl = row.querySelector('.song-title');
    var artistEl = row.querySelector('.artist-link') || row.querySelector('.song-artist');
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

  function showFlash(msg, variant) {
    var tc = document.getElementById('toast-container');
    if (!tc) return;
    var el = document.createElement('div');
    el.className = 'toast-msg ' + (variant === 'error' ? 'toast-error' : 'toast-success');
    el.textContent = msg;
    tc.appendChild(el);
    if (window.setupToast) window.setupToast(el);
  }

  function syncMobileActions() {
    if (!mobileQuery.matches) hideMenu();
    hydrateMobileActions(document);
    initMobileSort(document);
  }

  function initMobileSort(root) {
    var trigger = root.querySelector('[data-mobile-sort-open]');
    var sheet = root.querySelector('#song-sort-options');
    var backdrop = root.querySelector('[data-mobile-sort-backdrop]');
    var close = root.querySelector('[data-mobile-sort-close]');
    if (!trigger || !sheet || !backdrop || !close) return;

    function closeSort() {
      sheet.classList.remove('is-open');
      backdrop.hidden = true;
      trigger.setAttribute('aria-expanded', 'false');
      sheet.setAttribute('aria-hidden', 'true');
    }

    closeActiveSort = closeSort;

    if (!mobileQuery.matches) {
      closeSort();
      return;
    }
    if (trigger.dataset.mobileSortReady === '1') return;
    trigger.dataset.mobileSortReady = '1';
    trigger.addEventListener('click', function () {
      sheet.classList.add('is-open');
      backdrop.hidden = false;
      trigger.setAttribute('aria-expanded', 'true');
      sheet.setAttribute('aria-hidden', 'false');
      var active = sheet.querySelector('.sort-option.active');
      if (active) active.focus({ preventScroll: true });
    });
    close.addEventListener('click', closeSort);
    backdrop.addEventListener('click', closeSort);
    sheet.querySelectorAll('.sort-option').forEach(function (option) {
      option.addEventListener('click', closeSort);
    });
  }

  hydrateMobileActions(document);
  initMobileSort(document);
  window.addEventListener('vibebox:navigated', function () {
    hydrateMobileActions(document);
    initMobileSort(document);
  });
  if (mobileQuery.addEventListener) mobileQuery.addEventListener('change', syncMobileActions);
  else mobileQuery.addListener(syncMobileActions);
})();
