/**
 * IonicNet Page Sections - editor helper (vanilla JS).
 * Table layout: shows only as many heading and cell columns as the "Columns" choice.
 * Show switches: a section or item set to Hide is dimmed and marked Hidden.
 * Runs on load, when the choice changes, and when ACF adds a section or row.
 */
(function () {
  'use strict';

  function applyColumns(layout) {
    var checked = layout.querySelector('.acf-field[data-name="ps_columns"] input:checked');
    var count = checked ? parseInt(checked.value, 10) : 3;
    for (var i = 1; i <= 6; i++) {
      var hide = i > count;
      layout.querySelectorAll('[data-name="h_' + i + '"], [data-name="c_' + i + '"]').forEach(function (el) {
        el.style.display = hide ? 'none' : '';
      });
    }
  }

  function applyAll(root) {
    (root || document).querySelectorAll('.layout[data-layout="table"]').forEach(applyColumns);
    if (root && root.closest) {
      var parent = root.closest('.layout[data-layout="table"]');
      if (parent) applyColumns(parent);
    }
  }

  document.addEventListener('change', function (e) {
    if (!e.target.closest('.acf-field[data-name="ps_columns"]')) return;
    var layout = e.target.closest('.layout[data-layout="table"]');
    if (layout) applyColumns(layout);
  });

  if (window.acf && typeof window.acf.addAction === 'function') {
    window.acf.addAction('ready', function () { applyAll(document); });
    window.acf.addAction('append', function ($el) { applyAll($el && $el[0] ? $el[0] : document); });
  } else {
    document.addEventListener('DOMContentLoaded', function () { applyAll(document); });
  }

  /* Show switches (11/28/26): a section or item set to Hide is dimmed in the editor and marked Hidden. */
  var hiddenCss = document.createElement('style');
  hiddenCss.textContent = '.layout.ion-ps-is-hidden > .acf-fields { opacity: .55; } .layout.ion-ps-is-hidden > .acf-fc-layout-handle::after { content: "Hidden"; display: inline-block; margin-left: 8px; padding: 0 8px; background: #b32d2e; color: #fff; border-radius: 3px; font-weight: 600; } .acf-row.ion-ps-is-hidden > td:not(.acf-row-handle) { opacity: .55; } .acf-row.ion-ps-is-hidden > td.acf-row-handle.order { background: #f6dada !important; }';
  document.head.appendChild(hiddenCss);

  var SHOW = '.acf-field[data-name="ps_section_show"], .acf-field[data-name="ps_show"]';

  function markShow(field) {
    var box = field.querySelector('input[type="checkbox"]');
    var target = field.getAttribute('data-name') === 'ps_section_show' ? field.closest('.layout') : field.closest('.acf-row');
    if (box && target) target.classList.toggle('ion-ps-is-hidden', !box.checked);
  }

  function markAll(root) {
    (root || document).querySelectorAll(SHOW).forEach(markShow);
  }

  document.addEventListener('change', function (e) {
    var field = e.target.closest && e.target.closest(SHOW);
    if (field) markShow(field);
  });

  if (window.acf && typeof window.acf.addAction === 'function') {
    window.acf.addAction('ready', function () { markAll(document); });
    window.acf.addAction('append', function ($el) { markAll($el && $el[0] ? $el[0] : document); });
  } else {
    document.addEventListener('DOMContentLoaded', function () { markAll(document); });
  }
})();
