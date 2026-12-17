/**
 * IonicNet Page Sections - Tabs
 * File: /inc/page-sections/tabs.js
 * Version: 1.1
 * Date: 11/4/26; 1.1 12/10/26: phones (under 768px): no tab buttons; the items work like accordions (first open)
 * Part of production.js (inc/js-bundle). Runs only when a Tabs section is on the page.
 *
 * WAI-ARIA tabs with manual activation:
 *   Arrow keys / Home / End  move focus between tabs (nothing opens yet)
 *   Enter / Space / click    open the tab and move focus to its panel, so a screen reader
 *                            starts reading the content right away
 *   "Next tab: ..." button   at the end of each panel except the last (screen readers, and
 *                            visible when it gets keyboard focus): moves focus to the next tab
 *                            without opening it, so the user hears its name and decides
 *   #tab-id links            open that tab, like accordions (case-insensitive, so older links still work)
 *
 * Everything is inside this function: nothing here is global, so it can't clash with other scripts.
 */
(function () {
  'use strict';

  var SCROLL_OFFSET = 120; // room for the header when scrolling to a tab set
  var PHONE = window.matchMedia ? window.matchMedia('(max-width: 767px)') : null; // same breakpoint as page-sections.css

  function stacked() {
    return !!(PHONE && PHONE.matches);
  }

  /* Phones: an item's title button opens or closes its content */
  function setItem(toggle, open) {
    var inside = document.getElementById(toggle.getAttribute('aria-controls'));
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (inside) inside.hidden = !open;
  }

  /* Phones: every panel shown, no tabpanel role (the tab list is hidden; each panel starts with its title button),
     and only the selected tab's item open (the first, unless another was opened).
     Larger screens: tabs again, every item's content in place, only the selected tab's panel open. */
  function applyLayout() {
    document.querySelectorAll('.ion-ps-tabset').forEach(function (set) {
      var selected = set.querySelector('.ion-ps-tab[aria-selected="true"]') || set.querySelector('.ion-ps-tab');
      set.querySelectorAll('.ion-ps-tabpanel').forEach(function (p) {
        var toggle = p.querySelector('.ion-ps-tab-toggle');
        if (stacked()) {
          p.hidden = false;
          p.removeAttribute('role');
          p.removeAttribute('aria-labelledby');
          p.removeAttribute('tabindex');
          if (toggle) setItem(toggle, !!selected && p.id === 'panel-' + selected.id);
        } else {
          p.setAttribute('role', 'tabpanel');
          p.setAttribute('aria-labelledby', p.id.replace(/^panel-/, ''));
          p.setAttribute('tabindex', '-1');
          var inside = p.querySelector('.ion-ps-tabpanel-inside');
          if (inside) inside.hidden = false;
        }
      });
      if (!stacked() && selected) openTab(selected, {});
    });
  }

  /* Phones: open an item and go to its title (scroll, and focus so a screen reader starts there) */
  function goToItem(tab, smooth) {
    var panel = panelOf(tab);
    var toggle = panel && panel.querySelector('.ion-ps-tab-toggle');
    if (!toggle) return;
    setItem(toggle, true);
    toggle.focus({ preventScroll: true });
    scrollToEl(toggle, smooth);
  }

  function reducedMotion() {
    return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  }

  function scrollToEl(el, smooth) {
    var top = el.getBoundingClientRect().top + window.pageYOffset - SCROLL_OFFSET;
    window.scrollTo({ top: top, behavior: smooth && !reducedMotion() ? 'smooth' : 'auto' });
  }

  function tabsOf(tab) {
    return Array.prototype.slice.call(tab.closest('.ion-ps-tablist').querySelectorAll('.ion-ps-tab'));
  }

  function panelOf(tab) {
    return document.getElementById(tab.getAttribute('aria-controls'));
  }

  /* Open a tab. opts.focus: move focus to the panel. opts.hash: put the tab ID in the address bar. */
  function openTab(tab, opts) {
    opts = opts || {};
    tabsOf(tab).forEach(function (t) {
      var on = t === tab;
      t.setAttribute('aria-selected', on ? 'true' : 'false');
      t.setAttribute('tabindex', on ? '0' : '-1');
      var p = panelOf(t);
      if (p) p.hidden = !on;
    });

    if (opts.hash && tab.id) {
      // replaceState: no history entry per tab, and no hashchange event for other scripts to react to
      history.replaceState(null, '', '#' + tab.id);
    }

    var panel = panelOf(tab);
    if (panel && opts.focus) {
      panel.focus({ preventScroll: true });
      // On small screens the tabs are stacked, so the panel can be below the screen: bring it up.
      var box = panel.getBoundingClientRect();
      if (box.top < 0 || box.top > window.innerHeight - 80) scrollToEl(panel, true);
    }
  }

  /* Find a tab from a #hash, ignoring case. */
  function tabFromHash(hash) {
    var id = '';
    try { id = decodeURIComponent((hash || '').replace(/^#/, '')).toLowerCase(); } catch (e) { return null; }
    if (!id) return null;
    var tabs = document.querySelectorAll('.ion-ps-tabset .ion-ps-tab');
    for (var i = 0; i < tabs.length; i++) {
      if (tabs[i].id.toLowerCase() === id) return tabs[i];
    }
    return null;
  }

  function openFromHash(smooth) {
    var tab = tabFromHash(window.location.hash);
    if (!tab) return false;
    if (stacked()) { goToItem(tab, smooth); return true; }
    openTab(tab, { focus: true });
    scrollToEl(tab.closest('.ion-ps-tabset'), smooth);
    return true;
  }

  document.addEventListener('DOMContentLoaded', function () {
    if (!document.querySelector('.ion-ps-tabset')) return;

    applyLayout();
    if (PHONE) {
      if (PHONE.addEventListener) PHONE.addEventListener('change', applyLayout);
      else if (PHONE.addListener) PHONE.addListener(applyLayout); // older Safari
    }

    /* Clicks: phone title buttons, tabs, "Next tab" buttons, and links to a tab on this page */
    document.addEventListener('click', function (e) {
      var toggle = e.target.closest('.ion-ps-tab-toggle');
      if (toggle) {
        var open = toggle.getAttribute('aria-expanded') !== 'true';
        setItem(toggle, open);
        // Keep the tabs in step, so the item opened last is the open tab on a larger screen
        var panel = toggle.closest('.ion-ps-tabpanel');
        var tab = panel && document.getElementById(panel.id.replace(/^panel-/, ''));
        if (open && tab) tabsOf(tab).forEach(function (t) { t.setAttribute('aria-selected', t === tab ? 'true' : 'false'); t.setAttribute('tabindex', t === tab ? '0' : '-1'); });
        return;
      }

      var tab = e.target.closest('.ion-ps-tab');
      if (tab) {
        openTab(tab, { focus: true, hash: true });
        return;
      }

      var next = e.target.closest('[data-ion-tab-next]');
      if (next) {
        var target = document.getElementById(next.getAttribute('data-ion-tab-next'));
        if (target) target.focus(); // focus only: the user hears the tab name and opens it with Enter
        return;
      }

      // A link to a tab on this same page (also when the address bar already has that #hash)
      var link = e.target.closest('a[href*="#"]');
      if (link && link.pathname === window.location.pathname && link.hostname === window.location.hostname) {
        var linked = tabFromHash(link.hash);
        if (linked) {
          e.preventDefault();
          history.replaceState(null, '', '#' + linked.id);
          if (stacked()) { goToItem(linked, true); return; }
          openTab(linked, { focus: true });
          scrollToEl(linked.closest('.ion-ps-tabset'), true);
        }
      }
    });

    /* Keyboard: move between tabs (manual activation: Enter / Space open, like any button) */
    document.addEventListener('keydown', function (e) {
      var tab = e.target.closest && e.target.closest('.ion-ps-tab');
      if (!tab) return;
      var tabs = tabsOf(tab);
      var i = tabs.indexOf(tab);
      var to = null;
      if (e.key === 'ArrowRight' || e.key === 'ArrowDown') to = (i + 1) % tabs.length;
      else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') to = (i - 1 + tabs.length) % tabs.length;
      else if (e.key === 'Home') to = 0;
      else if (e.key === 'End') to = tabs.length - 1;
      if (to === null) return;
      e.preventDefault();
      tabs[to].focus();
    });

    /* Opened from a link: page.html#tab-id */
    if (window.location.hash) {
      // Run after the accordion script resets the scroll position on hash loads.
      setTimeout(function () { openFromHash(false); }, 50);
    }

    /* Back / forward, or a #hash typed in the address bar */
    window.addEventListener('hashchange', function () { openFromHash(true); });
  });
})();
