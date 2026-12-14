(function () {
  'use strict';

  function hydrate() {
    document.querySelectorAll('[data-listen-story]').forEach(function (story) {
      if (story.dataset.ready) return;
      story.dataset.ready = '1';
      var slides = Array.from(story.querySelectorAll('[data-story-slide]'));
      if (slides.length < 2) return;
      var controls = story.querySelector('.listen-story-nav');
      var previous = controls.querySelector('[data-story-step="-1"]');
      var next = controls.querySelector('[data-story-step="1"]');
      var count = controls.querySelector('[data-story-count]');
      var index = 0;
      function show() {
        slides.forEach(function (slide, i) { slide.hidden = i !== index; });
        previous.setAttribute('aria-disabled', String(index === 0));
        next.setAttribute('aria-disabled', String(index === slides.length - 1));
        count.textContent = (index + 1) + ' / ' + slides.length;
      }
      controls.addEventListener('click', function (event) {
        var button = event.target.closest('[data-story-step]');
        if (!button || button.getAttribute('aria-disabled') === 'true') return;
        index += Number(button.dataset.storyStep);
        show();
      });
      controls.hidden = false;
      show();
    });
  }
  window.addEventListener('vibebox:navigated', hydrate);
  hydrate();
  // Direct visits do not yet carry a browser time zone. Upgrade just this route.
  var page = document.querySelector('[data-listening-zone]');
  if (page && window.VibeboxNavigation) {
    var current = new URL(location.href);
    try {
      var zone = Intl.DateTimeFormat().resolvedOptions().timeZone;
      if (!current.searchParams.has('tz') && zone && zone !== page.dataset.listeningZone) {
        current.searchParams.set('tz', zone);
        window.VibeboxNavigation.navigateTo(current, true);
      }
    } catch (error) {}
  }
})();
