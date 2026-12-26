(function () {
  'use strict';

  if (window.VibeboxNavigation) return;

  var pageController = null;
  var navigationRequest = null;
  var submitting = false;
  var viewRevision = 0;
  var allowedSections = [
    '/songs',
    '/albums',
    '/artists',
    '/charts',
    '/favorites',
    '/playlists',
    '/history',
    '/listening',
    '/library',
    '/home',
    '/discover',
    '/community',
    '/search',
    '/recommendations/settings',
    '/profile',
    '/admin'
  ];

  function normalizePath(pathname) {
    var base = '';
    try {
      base = new URL(BASE_URL, location.origin).pathname.replace(/\/$/, '');
    } catch (e) {}
    if (base && pathname.indexOf(base + '/') === 0) return pathname.slice(base.length);
    if (base && pathname === base) return '/';
    return pathname;
  }

  function isSoftNavigable(url) {
    if (url.origin !== location.origin) return false;
    var path = normalizePath(url.pathname);
    if (path === '/' || path === '') return true;
    if (path.indexOf('/logout') === 0) return false;
    if (path.indexOf('/songs/download') === 0) return false;
    if (path === '/playlists/export') return false;
    if (path.indexOf('/share/') === 0) return false;
    if (path.indexOf('/public/') === 0) return false;
    return allowedSections.some(function (prefix) {
      return path === prefix || path.indexOf(prefix + '/') === 0;
    });
  }

  function shouldHandleClick(e) {
    if (e.defaultPrevented || e.button !== 0) return false;
    if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return false;
    var link = e.target.closest('a[href]');
    if (!link) return false;
    if (link.closest('#song-listing, .mood-bar') && !link.classList.contains('song-dl-btn')) {
      var destination = new URL(link.href, location.href);
      if (destination.origin === location.origin && normalizePath(destination.pathname) === '/songs'
          && (link.getAttribute('href').indexOf('?') === 0 || destination.searchParams.has('page') || destination.searchParams.has('sort') || destination.searchParams.has('mood'))) return false;
    }
    if (link.target && link.target !== '_self') return false;
    if (link.hasAttribute('download') || link.hasAttribute('data-no-pjax')) return false;
    var href = link.getAttribute('href');
    if (!href || href.indexOf('javascript:') === 0 || href.indexOf('mailto:') === 0) return false;
    var url = new URL(href, location.href);
    if (url.hash && url.pathname === location.pathname && url.search === location.search) return false;
    return isSoftNavigable(url);
  }

  function setupToasts(root) {
    root.querySelectorAll('.toast-msg').forEach(function (toast) {
      if (toast.dataset.toastReady) return;
      toast.dataset.toastReady = '1';
      toast.addEventListener('click', function () { toast.remove(); });
      toast.addEventListener('animationend', function (e) {
        if (e.animationName === 'toastOut' && toast.parentNode) toast.remove();
      });
    });
  }

  function setupThemeToggle(root) {
    var btn = root.querySelector('#theme-toggle');
    if (!btn || btn.dataset.themeReady) return;
    var label = btn.querySelector('span');
    var syncLabel = function (theme) {
      if (label) label.textContent = theme === 'light' ? 'Dark mode' : 'Light mode';
      btn.setAttribute('aria-label', theme === 'light' ? 'Switch to dark mode' : 'Switch to light mode');
    };
    btn.dataset.themeReady = '1';
    syncLabel(document.documentElement.getAttribute('data-theme'));
    btn.addEventListener('click', function () {
      var html = document.documentElement;
      var next = html.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
      html.setAttribute('data-theme', next);
      localStorage.setItem('vibebox-theme', next);
      syncLabel(next);
    });
  }

  function setupTooltips(root) {
    if (!window.bootstrap || !bootstrap.Tooltip) return;
    root.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
      if (bootstrap.Tooltip.getInstance && bootstrap.Tooltip.getInstance(el)) return;
      new bootstrap.Tooltip(el);
    });
  }

  function hydratePage(root) {
    var skeleton = root.querySelector('#skeleton');
    if (skeleton) skeleton.style.display = 'none';
    setupToasts(root);
    setupThemeToggle(root);
    setupTooltips(root);
    setupFormGuards(root);
  }

  function submitButtons(form) {
    return Array.prototype.slice.call(form.querySelectorAll('button[type="submit"], input[type="submit"]'));
  }

  function setFormSubmitting(form, active, submitter) {
    if (!form) return;
    form.setAttribute('aria-busy', active ? 'true' : 'false');
    form.classList.toggle('is-submitting', !!active);
    submitButtons(form).forEach(function (button) {
      if (active) {
        if (!button.dataset.wasDisabled) button.dataset.wasDisabled = button.disabled ? '1' : '0';
        button.disabled = true;
        button.classList.add('is-submitting');
      } else {
        button.disabled = button.dataset.wasDisabled === '1';
        delete button.dataset.wasDisabled;
        button.classList.remove('is-submitting');
      }
    });
    if (submitter) submitter.classList.toggle('is-submitting', !!active);
  }

  function setupFormGuards(root) {
    root.querySelectorAll('form').forEach(function (form) {
      if (form.dataset.submitGuardReady) return;
      form.dataset.submitGuardReady = '1';
      form.addEventListener('submit', function (event) {
        if (event.defaultPrevented || form.matches('[data-soft-submit]')) return;
        var method = (form.method || 'GET').toUpperCase();
        if (method === 'GET' || form.hasAttribute('data-allow-repeat')) return;
        if (form.dataset.submitting === '1') {
          event.preventDefault();
          return;
        }
        if (!form.checkValidity()) return;
        form.dataset.submitting = '1';
        // Native form serialization happens after the submit event.
        form.setAttribute('aria-busy', 'true');
        form.classList.add('is-submitting');
        window.setTimeout(function () {
          if (!form.isConnected) return;
          form.dataset.submitting = '0';
          form.removeAttribute('aria-busy');
          form.classList.remove('is-submitting');
        }, 15000);
      });
    });
  }

  function runPageScripts(doc) {
    if (pageController) pageController.abort();
    pageController = new AbortController();

    var originalAdd = EventTarget.prototype.addEventListener;
    EventTarget.prototype.addEventListener = function (type, listener, options) {
      if (this === document || this === window) {
        if (options == null) options = { signal: pageController.signal };
        else if (typeof options === 'boolean') options = { capture: options, signal: pageController.signal };
        else if (!options.signal) {
          var copy = {};
          for (var key in options) copy[key] = options[key];
          copy.signal = pageController.signal;
          options = copy;
        }
      }
      return originalAdd.call(this, type, listener, options);
    };

    try {
      doc.body.querySelectorAll('script:not([src])').forEach(function (oldScript) {
        var code = oldScript.textContent || '';
        if (!code.trim()) return;
        if (code.indexOf('var BASE_URL') !== -1 && code.indexOf('CSRF_TOKEN') !== -1) return;
        var script = document.createElement('script');
        script.text = code;
        document.body.appendChild(script);
        script.remove();
      });
    } finally {
      EventTarget.prototype.addEventListener = originalAdd;
    }
  }

  function showNavigationState(active) {
    document.documentElement.classList.toggle('is-soft-navigating', !!active);
  }

  function renderPage(html, url, replace) {
    var doc = new DOMParser().parseFromString(html, 'text/html');
    var nextLayout = doc.querySelector('.app-layout');
    var currentLayout = document.querySelector('.app-layout');
    // The persistent player and local preferences belong to the original document's account.
    if (!nextLayout || !currentLayout || doc.documentElement.dataset.signatureAccount !== document.documentElement.dataset.signatureAccount) {
      if (replace) location.replace(url.href);
      else location.assign(url.href);
      return;
    }

    viewRevision++;
    window.dispatchEvent(new Event('vibebox:dispose-page'));
    currentLayout.replaceWith(document.importNode(nextLayout, true));
    document.title = doc.title || document.title;
    if (replace) history.replaceState({ vibebox: true }, '', url.href);
    else history.pushState({ vibebox: true }, '', url.href);

    hydratePage(document);
    runPageScripts(doc);
    window.dispatchEvent(new CustomEvent('vibebox:navigated', { detail: { url: url.href } }));
  }

  function navigateTo(url, replace) {
    var path = normalizePath(url.pathname);
    if (!url.searchParams.has('tz') && (path === '/history' || path === '/listening' || path === '/listening/wrapped')) {
      try { url.searchParams.set('tz', Intl.DateTimeFormat().resolvedOptions().timeZone); } catch (e) {}
    }
    if (navigationRequest) navigationRequest.abort();
    var revision = ++viewRevision;
    showNavigationState(true);

    var requestController = new AbortController();
    navigationRequest = requestController;
    var requestTimeout = window.setTimeout(function () {
      requestController.abort();
    }, 12000);

    return fetch(url.href, {
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-Vibebox-Navigation': '1' },
      signal: requestController.signal
    })
      .then(function (response) {
        if (!response.ok) throw new Error('Navigation failed');
        return response.text().then(function (html) {
          if (revision === viewRevision) renderPage(html, new URL(response.url || url.href), replace);
        });
      })
      .catch(function () {
        if (revision === viewRevision) location.href = url.href;
      })
      .finally(function () {
        window.clearTimeout(requestTimeout);
        if (navigationRequest === requestController) {
          navigationRequest = null;
          showNavigationState(submitting);
        }
      });
  }

  function showClientToast(message, type) {
    var container = document.getElementById('toast-container');
    if (!container) return;
    var toast = document.createElement('div');
    toast.className = 'toast-msg toast-' + (type || 'error');
    toast.textContent = message;
    container.appendChild(toast);
    setupToasts(container);
  }

  function submitSoftForm(form, submitter, url) {
    if (submitting || navigationRequest) return;

    var payload = submitter ? new FormData(form, submitter) : new FormData(form);
    var revision = viewRevision;
    var requestController = new AbortController();
    var timeout = window.setTimeout(function () { requestController.abort(); }, 30000);
    submitting = true;
    showNavigationState(true);
    var scrollPosition = { x: window.scrollX, y: window.scrollY };
    submitter = submitter || form.querySelector('[type="submit"]');
    var wasDisabled = submitter ? submitter.disabled : false;
    form.dataset.submitting = '1';
    setFormSubmitting(form, true, submitter);

    fetch(url.href, {
      method: ((submitter && submitter.getAttribute('formmethod')) || form.method || 'POST').toUpperCase(),
      body: payload,
      signal: requestController.signal,
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-Vibebox-Navigation': '1' }
    })
      .then(function (response) {
        if (!response.ok) throw new Error('Form submission failed');
        return response.text().then(function (html) {
          if (revision !== viewRevision) return;
          renderPage(html, new URL(response.url || url.href), false);
          window.requestAnimationFrame(function () {
            window.scrollTo(scrollPosition.x, scrollPosition.y);
          });
        });
      })
      .catch(function () {
        showClientToast(requestController.signal.aborted
          ? 'The request timed out. Check whether the change was saved before retrying.'
          : 'The request could not be completed. Check the result before retrying.', 'error');
      })
      .finally(function () {
        window.clearTimeout(timeout);
        submitting = false;
        showNavigationState(!!navigationRequest);
        if (form.isConnected) {
          form.dataset.submitting = '0';
          setFormSubmitting(form, false, submitter);
        }
        if (submitter && submitter.isConnected) submitter.disabled = wasDisabled;
      });
  }

  window.addToQueue = window.addToQueue || function (id, src, cover, title, artist, initials, row) {
    if (!window.VibeboxPlayer) return;
    window.VibeboxPlayer.addToQueue({
      id: id,
      src: src,
      cover: cover || '',
      title: title,
      artist: artist,
      initials: initials || '?',
      rowEl: row || null
    });
  };

  window.copyShareLink = window.copyShareLink || function (id) {
    var url = BASE_URL + '/songs?id=' + id;
    if (navigator.clipboard) navigator.clipboard.writeText(url).catch(function () {});
  };

  window.playAllVisible = function () {
    if (window.VibeboxPlayer) window.VibeboxPlayer.playList(document.querySelectorAll('.song-row[data-song-id]'), false);
  };

  window.shuffleAllVisible = function () {
    if (window.VibeboxPlayer) window.VibeboxPlayer.playList(document.querySelectorAll('.song-row[data-song-id]'), true);
  };

  document.addEventListener('click', function (e) {
    if (!shouldHandleClick(e)) return;
    e.preventDefault();
    var link = e.target.closest('a[href]');
    var target = new URL(link.href);
    var drawer = link.matches('[data-discover-drawer],[data-soft-drawer]') && link.closest('.offcanvas.show, .offcanvas.showing');
    var instance = drawer && window.bootstrap?.Offcanvas.getInstance(drawer);
    if (instance) {
      drawer.addEventListener('hidden.bs.offcanvas', function () { navigateTo(target, false); }, { once:true });
      instance.hide();
      return;
    }
    navigateTo(target, false);
  });

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!e.defaultPrevented && form instanceof HTMLFormElement && form.matches('.listen-period-form')) {
      e.preventDefault();
      var target = new URL(form.action);
      target.search = new URLSearchParams(new FormData(form)).toString();
      navigateTo(target, false);
      return;
    }
    if (!(form instanceof HTMLFormElement) || !form.matches('[data-soft-submit]')) return;
    if (e.defaultPrevented) return;
    var submitter = e.submitter || null;
    var url = new URL((submitter && submitter.getAttribute('formaction')) || form.action || location.href, location.href);
    if (!isSoftNavigable(url)) return;
    e.preventDefault();
    submitSoftForm(form, submitter, url);
  });

  window.addEventListener('popstate', function () {
    var url = new URL(location.href);
    if (isSoftNavigable(url)) navigateTo(url, true);
  });

  window.addEventListener('offline', function () {
    showClientToast('You are offline. Playback and saved pages may still work.', 'error');
  });
  window.addEventListener('online', function () {
    showClientToast('Connection restored.', 'success');
  });

  hydratePage(document);
  history.replaceState({ vibebox: true }, '', location.href);
  window.VibeboxNavigation = { navigateTo: navigateTo };
})();
