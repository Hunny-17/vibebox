(function () {
  'use strict';

  var pageSize = 40;
  var sequence = 0;
  function makeId() {
    return window.crypto && crypto.randomUUID ? crypto.randomUUID() : Date.now().toString(36) + '-' + (++sequence);
  }

  function normalize(text) {
    return String(text || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
  }

  function element(tag, className, text) {
    var node = document.createElement(tag);
    if (className) node.className = className;
    if (text) node.textContent = text;
    return node;
  }

  function button(action, text, className) {
    var node = element('button', className, text);
    node.type = 'button';
    node.dataset.queueAction = action;
    return node;
  }

  function attach(actions) {
    var count = document.getElementById('np-queue-count');
    var views = Array.from(document.querySelectorAll('[data-queue-surface]'), makeView);

    function makeView(host) {
      var np = host.id === 'np-queue-list';
      var view = { host: host, list: element('div', 'vb-queue-rows'), limit: pageSize };
      var now = element('div', 'vb-queue-context'), context = now.cloneNode();
      now.append(element('strong', '', 'Now Playing'), element('span', '', 'Nothing playing'));
      context.append(element('strong', '', 'Playback Context'), element('span', '', 'No playback context'));
      view.now = now.lastChild;
      view.context = context.lastChild;
      var heading = element('div', 'vb-queue-tools');
      view.clear = button('confirm', 'Clear queue');
      heading.append(element('strong', '', 'Up Next'), view.clear);
      view.search = element('input', 'vb-queue-search');
      view.search.type = 'search';
      view.search.placeholder = 'Search the queue';
      view.search.setAttribute('aria-label', 'Search the queue');
      view.confirm = element('div', 'vb-queue-confirm');
      view.confirm.hidden = true;
      view.confirm.append(element('span', '', 'Clear all queued entries?'), button('clear', 'Clear'), button('cancel', 'Cancel'));
      view.status = element('span', 'vb-queue-status');
      view.status.setAttribute('role', 'status');
      view.more = button('more', 'Show more', 'vb-queue-more');
      view.list.setAttribute('role', 'list');
      view.list.setAttribute('aria-label', 'Up Next');
      host.append(now, heading, view.search, view.confirm, view.status, view.list, view.more, context);

      view.search.addEventListener('input', function () {
        view.limit = pageSize;
        view.list.scrollTop = 0;
        draw(view);
      });
      host.addEventListener('click', function (event) {
        var control = event.target.closest('[data-queue-action]');
        if (!control || !host.contains(control)) return;
        var row = control.closest('[data-queue-id]');
        switch (control.dataset.queueAction) {
          case 'confirm': view.confirm.hidden = false; view.confirm.querySelector('[data-queue-action="cancel"]').focus(); break;
          case 'cancel': view.confirm.hidden = true; view.clear.focus(); break;
          case 'clear':
            views.forEach(function (item) { item.confirm.hidden = true; });
            actions.clear(); view.search.focus(); break;
          case 'more': {
            var first = view.limit;
            view.limit += pageSize;
            draw(view);
            var reveal = view.list.children[first];
            if (reveal) reveal.querySelector('button').focus();
            break;
          }
          case 'play': actions.play(row.dataset.queueId); view.search.focus({ preventScroll: true }); break;
          case 'remove': {
            var adjacent = row.nextElementSibling || row.previousElementSibling;
            actions.remove(row.dataset.queueId);
            var target = adjacent && Array.from(view.list.children).find(function (node) {
              return node.dataset.queueId === adjacent.dataset.queueId;
            });
            (target ? target.querySelector('[data-queue-action="remove"]') : view.search).focus({ preventScroll: true });
            break;
          }
        }
      });
      host.addEventListener('change', function (event) {
        var control = event.target;
        if (!control.matches('[data-queue-move]') || !control.value || view.search.value.trim()) return;
        var id = control.closest('[data-queue-id]').dataset.queueId;
        actions.move(id, control.value);
        var row = Array.from(view.list.children).find(function (node) { return node.dataset.queueId === id; });
        (row && row.querySelector('[data-queue-move]:not(:disabled)') || view.search).focus();
      });
      host.addEventListener('dragstart', function (event) {
        var row = event.target.closest('[data-queue-id]');
        if (!row || !row.draggable || !event.dataTransfer) return;
        // Keep drag ownership local; ignore text or files dragged in from elsewhere.
        view.dragId = row.dataset.queueId;
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', view.dragId);
      });
      function unmark() {
        if (view.dropRow) delete view.dropRow.dataset.queueDrop;
        view.dropRow = null;
      }
      host.addEventListener('dragover', function (event) {
        var row = event.target.closest('[data-queue-id]');
        if (!view.dragId || !row || row.dataset.queueId === view.dragId || view.search.value.trim()) { unmark(); return; }
        event.preventDefault();
        event.dataTransfer.dropEffect = 'move';
        if (view.dropRow !== row) unmark();
        view.dropRow = row;
        var rect = row.getBoundingClientRect();
        row.dataset.queueDrop = event.clientY < rect.top + rect.height / 2 ? 'before' : 'after';
      });
      host.addEventListener('dragleave', function (event) {
        if (view.dropRow && !view.dropRow.contains(event.relatedTarget)) unmark();
      });
      host.addEventListener('drop', function (event) {
        var row = event.target.closest('[data-queue-id]');
        if (!row || row !== view.dropRow || !view.dragId || view.search.value.trim()) return;
        event.preventDefault();
        actions.move(view.dragId, row.dataset.queueDrop, row.dataset.queueId);
        view.dragId = null;
        unmark();
      });
      host.addEventListener('dragend', function () { view.dragId = null; unmark(); });
      view.prefix = np ? 'np-queue-item' : 'queue-item';
      return view;
    }

    function draw(view) {
      var queue = actions.items(), query = normalize(view.search.value.trim()), filtering = Boolean(query);
      var matches = filtering ? queue.filter(function (song) {
        return normalize(song.title + ' ' + song.artist).includes(query);
      }) : queue;
      var fragment = document.createDocumentFragment();
      view.clear.disabled = !queue.length;
      if (!queue.length) view.confirm.hidden = true;
      view.status.textContent = filtering ? matches.length + ' matches. Reordering is unavailable while searching.'
        : matches.length ? '' : 'No queued tracks';
      matches.slice(0, view.limit).forEach(function (song, index) {
        var item = element('div', view.prefix + ' vb-queue-row');
        item.dataset.queueId = song.queueId;
        item.setAttribute('role', 'listitem');
        item.draggable = !filtering && queue.length > 1;
        var label = song.title || 'Untitled track';
        var play = button('play', '', 'vb-queue-track');
        play.setAttribute('aria-label', 'Play ' + label);
        play.append(element('span', view.prefix + '-title', label), element('span', view.prefix + '-artist', song.artist));
        var move = element('select', 'vb-queue-move');
        move.setAttribute('aria-label', 'Reorder ' + label);
        move.dataset.queueMove = '';
        move.disabled = filtering || queue.length < 2;
        [['', 'Move'], ['top', 'Move to Top'], ['up', 'Move Up'], ['down', 'Move Down']].forEach(function (option) {
          var choice = element('option', '', option[1]);
          choice.value = option[0];
          choice.disabled = (index === 0 && ['top', 'up'].includes(option[0])) || (index === queue.length - 1 && option[0] === 'down');
          move.append(choice);
        });
        var remove = button('remove', '', view.prefix + '-remove player-btn');
        remove.title = 'Remove from queue';
        remove.setAttribute('aria-label', 'Remove from queue');
        remove.innerHTML = '<svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>';
        item.append(play, move, remove);
        fragment.append(item);
      });
      var scroll = view.list.scrollTop;
      view.list.replaceChildren(fragment);
      view.list.scrollTop = scroll;
      view.more.hidden = matches.length <= view.limit;
    }

    function sync() {
      var track = actions.current(), context = actions.context(), length = actions.items().length;
      if (count) count.textContent = length + (length === 1 ? ' song' : ' songs');
      views.forEach(function (view) {
        view.now.textContent = track ? track.title : 'Nothing playing';
        view.context.textContent = context.length ? context.length + (context.length === 1 ? ' track' : ' tracks') : 'No playback context';
      });
    }
    function render() { views.forEach(draw); sync(); }
    render();
    return { render: render, sync: sync };
  }

  window.VibeboxQueue = { attach: attach, makeId: makeId };
})();
