/**
 * Announcements: load the active announcements into the placeholder(s) and handle "dismiss".
 * Part of assets/js/production.js (inc/js-bundle); announcements.php adds it with the ionic_bundle_scripts filter.
 *
 * The settings come from the placeholder's data attributes (printed by announcements.php), so no inline script is needed:
 *   data-ajax       admin-ajax.php URL
 *   data-nonce      ion_announcements_nonce
 *   data-version    announcements version (changes when an announcement is saved, so cached responses refresh)
 *   data-duration   minutes a dismiss lasts
 * No placeholder on the page (announcements off, homepage-only on another page, or dismissed): the script does nothing.
 */
(function () {
  'use strict';

  var SELECTOR = '#ion-announcements-placeholder, .ion-announcements-placeholder-manual';
  var COOKIE = 'ion_announcements_dismissed';

  function isDismissed() {
    return document.cookie.split(';').some(function (part) {
      return part.trim() === COOKIE + '=true';
    });
  }

  function removeAll(selector) {
    document.querySelectorAll(selector).forEach(function (el) {
      if (el.parentNode) el.parentNode.removeChild(el);
    });
  }

  function dismiss(minutes) {
    var expires = new Date(Date.now() + minutes * 60 * 1000);
    document.cookie = COOKIE + '=true; expires=' + expires.toUTCString() + '; path=/; SameSite=Lax';
    document.querySelectorAll('.ion-announcements-container').forEach(function (box) {
      box.style.transition = 'all 0.3s ease-out';
      box.style.opacity = '0';
      box.style.maxHeight = '0';
      box.style.paddingTop = '0';
      box.style.paddingBottom = '0';
      box.style.marginTop = '0';
      box.style.marginBottom = '0';
      setTimeout(function () {
        if (box.parentNode) box.parentNode.removeChild(box);
      }, 300);
    });
  }

  function load() {
    var placeholders = document.querySelectorAll(SELECTOR);
    if (!placeholders.length) return;

    if (isDismissed()) {
      removeAll(SELECTOR);
      return;
    }

    var settings = placeholders[0].dataset;
    if (!settings.ajax) return;
    var minutes = parseInt(settings.duration, 10) || 10;

    var data = new FormData();
    data.append('action', 'load_ion_announcements');
    data.append('nonce', settings.nonce || '');
    data.append('v', settings.version || '1');

    fetch(settings.ajax, { method: 'POST', body: data, credentials: 'same-origin' })
      .then(function (response) { return response.json(); })
      .then(function (result) {
        if (!result || !result.success || !result.data || !result.data.html) {
          removeAll(SELECTOR);
          return;
        }
        placeholders.forEach(function (placeholder) {
          var temp = document.createElement('div');
          temp.innerHTML = result.data.html;
          var box = temp.firstElementChild;
          if (box && placeholder.parentNode) placeholder.parentNode.replaceChild(box, placeholder);
        });
        document.querySelectorAll('.ion-announcements-container .btn-close-announcement').forEach(function (button) {
          button.addEventListener('click', function () { dismiss(minutes); });
        });
      })
      .catch(function (error) {
        if (window.console) console.error('Announcements:', error);
        removeAll(SELECTOR);
      });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', load);
  } else {
    load();
  }

  // Back/forward cache: a page restored after a dismiss should not show the announcements again.
  window.addEventListener('pageshow', function (event) {
    if (event.persisted && isDismissed()) {
      removeAll('.ion-announcements-container, ' + SELECTOR);
    }
  });
})();
