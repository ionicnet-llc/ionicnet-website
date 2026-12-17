/* IonicNet Accordions – Smooth, Accessible, Hash-Aware
   Works with any number of accordion groups (.ion-Accordion) on one page:
   - opening a tab only closes the other tabs in the same group
   - Open all / Close all buttons (.ion-acc-expand / .ion-acc-collapse, or the older
     #expandAll / #collapseAll) only affect their own group
   - #hash links match the tab ID without case, so older links like #Museum-Passes
     still open the tab now called #museum-passes */
(function () {
  'use strict';

  if (!document.querySelector('.ion-accordion-btn')) return; /* production.js loads in the footer, so the page is already there */

  function reducedMotion() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  }

  /* -------------------------------------------------
     GLOBAL STATE & CONFIG
  ------------------------------------------------- */
  var accordionBulkAction = false;
  var initialHashLoad = true;
  var SCROLL_OFFSET = 150;
  var EXPAND = '.ion-acc-expand, #expandAll';
  var COLLAPSE = '.ion-acc-collapse, #collapseAll';

  if ('scrollRestoration' in history) {
    history.scrollRestoration = 'manual';
  }

  if (window.location.hash) {
    window.scrollTo(0, 0);
  }

  /* -------------------------------------------------
     HELPERS
  ------------------------------------------------- */
  function groupOf(btn) {
    return btn.closest('.ion-Accordion') || document;
  }

  function buttonsIn(group) {
    return Array.prototype.slice.call(group.querySelectorAll('.ion-accordion-btn'));
  }

  function getScrollOffset(btn) {
    var group = btn ? btn.closest('.ion-Accordion') : null;
    if (group && group.hasAttribute('data-scroll-offset')) {
      return parseInt(group.getAttribute('data-scroll-offset'), 10);
    }
    return SCROLL_OFFSET;
  }

  function scrollToAccordion(btn, smooth) {
    if (!btn) return;
    var pos = btn.getBoundingClientRect().top + window.pageYOffset - getScrollOffset(btn);
    window.scrollTo({ top: pos, behavior: smooth && !reducedMotion() ? 'smooth' : 'auto' });
  }

  function clearHash() {
    history.replaceState(null, document.title, window.location.pathname + window.location.search);
  }

  /* Find the accordion button for a #hash: exact ID first, then without case */
  function findButton(hash) {
    var id = (hash || '').replace(/^#/, '');
    if (!id) return null;
    try { id = decodeURIComponent(id); } catch (err) { /* keep raw */ }
    var btn = document.getElementById(id);
    if (btn && btn.classList.contains('ion-accordion-btn')) return btn;
    var lower = id.toLowerCase();
    var all = document.querySelectorAll('.ion-accordion-btn');
    for (var i = 0; i < all.length; i++) {
      if (all[i].id && all[i].id.toLowerCase() === lower) return all[i];
    }
    return null;
  }

  /* Keep each group's Open all / Close all buttons in step with its tabs */
  function syncBulkButtons(group) {
    if (!group || group === document) return;
    var btns = buttonsIn(group);
    var open = btns.filter(function (b) { return b.getAttribute('aria-expanded') === 'true'; }).length;
    group.querySelectorAll(EXPAND).forEach(function (b) { b.disabled = btns.length > 0 && open === btns.length; });
    group.querySelectorAll(COLLAPSE).forEach(function (b) { b.disabled = open === 0; });
  }

  function syncAllBulkButtons() {
    document.querySelectorAll('.ion-Accordion').forEach(syncBulkButtons);
  }

  /* -------------------------------------------------
     HEIGHT-BASED ANIMATION
  ------------------------------------------------- */
  function openPanel(panel) {
    if (reducedMotion()) { panel.style.height = 'auto'; return; } /* no animation, so no transitionend */
    panel.classList.add('is-collapsing');
    panel.style.height = '0px';
    panel.offsetHeight; /* force reflow */
    panel.style.height = panel.scrollHeight + 'px';
    panel.addEventListener('transitionend', function handler(e) {
      if (e.propertyName === 'height') {
        panel.classList.remove('is-collapsing');
        panel.style.height = 'auto';
        panel.removeEventListener('transitionend', handler);
      }
    });
  }

  function closePanel(panel) {
    if (reducedMotion()) { panel.style.height = ''; return; }
    panel.classList.add('is-collapsing');
    panel.style.height = panel.scrollHeight + 'px';
    panel.offsetHeight; /* force reflow */
    panel.style.height = '0px';
    panel.addEventListener('transitionend', function handler(e) {
      if (e.propertyName === 'height') {
        panel.classList.remove('is-collapsing');
        panel.style.height = '';
        panel.removeEventListener('transitionend', handler);
      }
    });
  }

  /* -------------------------------------------------
     CORE TOGGLE
  ------------------------------------------------- */
  function toggleAccordion(btn, expand, updateHash, shouldScroll, callback) {
    if (!btn) return;

    var panel = document.getElementById(btn.getAttribute('aria-controls'));
    if (!panel) return;

    var isOpen = btn.getAttribute('aria-expanded') === 'true';

    if (expand) {
      if (!isOpen) {
        btn.classList.add('ion-btn-opened');
        panel.classList.add('ion-panel-opened');
        btn.setAttribute('aria-expanded', 'true');
        openPanel(panel);
      }

      if (updateHash && !accordionBulkAction) {
        history.replaceState(null, '', '#' + btn.id);
      }

      if (callback) {
        setTimeout(callback, 10);
      } else if (shouldScroll && !accordionBulkAction && !initialHashLoad) {
        setTimeout(function () { scrollToAccordion(btn, true); }, 350);
      }
    } else {
      if (isOpen) {
        btn.classList.remove('ion-btn-opened');
        panel.classList.remove('ion-panel-opened');
        btn.setAttribute('aria-expanded', 'false');
        closePanel(panel);
      }

      if (updateHash && !accordionBulkAction && window.location.hash.substring(1).toLowerCase() === btn.id.toLowerCase()) {
        clearHash();
      }
    }

    syncBulkButtons(groupOf(btn));
  }

  /* Close every tab in a group (or the whole page) except one */
  function closeGroup(group, except) {
    buttonsIn(group || document).forEach(function (btn) {
      if (btn !== except) toggleAccordion(btn, false, false, false);
    });
  }

  function toggleGroup(group, expand) {
    buttonsIn(group || document).forEach(function (btn) {
      toggleAccordion(btn, expand, false, false);
    });
  }

  function bulk(fn) {
    accordionBulkAction = true;
    clearHash();
    fn();
    setTimeout(function () { accordionBulkAction = false; }, 1000);
  }

  function openFromHash(hash, scroll) {
    var btn = findButton(hash);
    if (!btn) return false;
    closeGroup(groupOf(btn), btn);
    if (scroll === 'instant') {
      toggleAccordion(btn, true, false, false, function () { scrollToAccordion(btn, false); });
    } else {
      toggleAccordion(btn, true, false, true);
    }
    return true;
  }

  /* -------------------------------------------------
     INITIAL HASH LOAD
  ------------------------------------------------- */
  document.addEventListener('DOMContentLoaded', function () {
    if (window.location.hash) {
      openFromHash(window.location.hash, 'instant');
    }
    syncAllBulkButtons();
    setTimeout(function () { initialHashLoad = false; }, 500);
  });

  /* -------------------------------------------------
     CLICK HANDLER (tabs + Open all / Close all)
  ------------------------------------------------- */
  document.addEventListener('click', function (e) {
    var expandBtn = e.target.closest(EXPAND);
    var collapseBtn = e.target.closest(COLLAPSE);
    if (expandBtn || collapseBtn) {
      var group = (expandBtn || collapseBtn).closest('.ion-Accordion') || document;
      bulk(function () { toggleGroup(group, !!expandBtn); });
      return;
    }

    var btn = e.target.closest('.ion-accordion-btn');
    if (!btn) return;

    e.preventDefault();
    initialHashLoad = false;

    if (btn.getAttribute('aria-expanded') === 'true') {
      toggleAccordion(btn, false, true, false);
      return;
    }

    closeGroup(groupOf(btn), btn);
    toggleAccordion(btn, true, true, true);
  });

  /* -------------------------------------------------
     KEYBOARD SUPPORT
  ------------------------------------------------- */
  document.addEventListener('keydown', function (e) {
    if (e.target.classList && e.target.classList.contains('ion-accordion-btn') && e.key === ' ') {
      e.preventDefault();
      e.target.click();
    }
  });

  /* Ctrl/Cmd + F opens every tab on the page so the browser can find text inside them */
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && (e.key === 'f' || e.key === 'F')) {
      bulk(function () { toggleGroup(document, e.key === 'f'); });
    }
  });

  /* -------------------------------------------------
     BROWSER NAVIGATION
  ------------------------------------------------- */
  function onNavigate() {
    if (initialHashLoad) return;
    if (window.location.hash) {
      openFromHash(window.location.hash, 'smooth');
    } else {
      closeGroup(document, null);
    }
  }

  window.addEventListener('hashchange', onNavigate);
  window.addEventListener('popstate', onNavigate);
})();
