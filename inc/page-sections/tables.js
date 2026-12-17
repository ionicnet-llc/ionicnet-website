/*!
 * IonicNet Responsive Tables v1.0
 * Turns content tables with 3+ columns into stacked cards on small screens.
 * No classes needed in the editor. Opt out with class="ion-table-no-stack".
 * Vanilla JS, no dependencies.
 */
(function () {
    'use strict';

    var MIN_COLUMNS = 3;
    var OPT_OUT = 'ion-table-no-stack';
    var DONE = 'data-ion-table';

    // Content tables only: inside <main> when the theme has one, otherwise the whole page
    function getTables(root) {
        var scope = root || document.querySelector('main') || document.body;
        return scope.querySelectorAll('.ion-ps-table table'); // only Page Sections tables: other tables on the site stay as they are
    }

    function hasMergedCells(table) {
        var cells = table.querySelectorAll('th, td');
        for (var i = 0; i < cells.length; i++) {
            if (cells[i].colSpan > 1 || cells[i].rowSpan > 1) { return true; }
        }
        return false;
    }

    function allHeaderCells(row) {
        if (!row || !row.cells.length) { return false; }
        for (var i = 0; i < row.cells.length; i++) {
            if (row.cells[i].tagName !== 'TH') { return false; }
        }
        return true;
    }

    // Header row: the single <thead> row, or a first row made only of <th>
    function getHeaderRow(table) {
        if (table.tHead) {
            return table.tHead.rows.length === 1 ? table.tHead.rows[0] : null;
        }
        var first = table.rows[0];
        return allHeaderCells(first) ? first : null;
    }

    function isEmptyCell(cell) {
        if (cell.textContent.replace(/ /g, ' ').trim() !== '') { return false; }
        return !cell.querySelector('img, svg, input, select, textarea, button, iframe, video, audio, object');
    }

    // Complex tables keep their layout and scroll sideways instead of stacking
    function wrapForScroll(table) {
        var parent = table.parentNode;
        if (parent.classList && parent.classList.contains('ion-table-responsive')) { return; }
        var wrap = document.createElement('div');
        var caption = table.caption ? table.caption.textContent.trim() : '';
        wrap.className = 'ion-table-responsive';
        wrap.setAttribute('role', 'region');
        wrap.setAttribute('tabindex', '0');
        wrap.setAttribute('aria-label', caption || 'Scrollable table');
        parent.insertBefore(wrap, table);
        wrap.appendChild(table);
        table.setAttribute(DONE, 'scroll');
    }

    function stackTable(table, headerRow) {
        var labels = [];
        var i, j, row, cell, group, label, value;

        for (i = 0; i < headerRow.cells.length; i++) {
            labels.push(headerRow.cells[i].textContent.replace(/\s+/g, ' ').trim());
        }

        // Explicit roles keep table semantics for screen readers once CSS sets display:block
        table.setAttribute('role', 'table');
        for (i = 0; i < table.children.length; i++) {
            group = table.children[i];
            if (/^(THEAD|TBODY|TFOOT)$/.test(group.tagName)) { group.setAttribute('role', 'rowgroup'); }
        }

        for (i = 0; i < table.rows.length; i++) {
            row = table.rows[i];
            row.setAttribute('role', 'row');

            if (row === headerRow) {
                row.classList.add('ion-table-head-row');
                for (j = 0; j < row.cells.length; j++) {
                    row.cells[j].setAttribute('role', 'columnheader');
                }
                continue;
            }

            for (j = 0; j < row.cells.length; j++) {
                cell = row.cells[j];
                cell.setAttribute('role', cell.tagName === 'TH' ? 'rowheader' : 'cell');

                if (isEmptyCell(cell)) { cell.classList.add('ion-td-empty'); }

                // Wrap the cell's content so the card layout can place it beside the label
                value = document.createElement('span');
                value.className = 'ion-td-value';
                while (cell.firstChild) { value.appendChild(cell.firstChild); }
                cell.appendChild(value);

                // Visible label for sighted users only; screen readers already hear the real column header
                if (labels[j]) {
                    label = document.createElement('span');
                    label.className = 'ion-td-label';
                    label.setAttribute('aria-hidden', 'true');
                    label.textContent = labels[j];
                    cell.insertBefore(label, cell.firstChild);
                }
            }
        }

        table.classList.add('ion-table-stack');
        table.setAttribute(DONE, 'stack');
    }

    function processTable(table) {
        if (table.hasAttribute(DONE) || table.classList.contains(OPT_OUT)) { return; }

        // Skip nested tables and tables that contain tables (old layout markup)
        if (table.querySelector('table') || (table.parentNode && table.parentNode.closest('table'))) { return; }

        // No headers = likely a layout table from migrated content: leave it alone
        var headerRow = getHeaderRow(table);
        if (!headerRow || headerRow.cells.length < MIN_COLUMNS) { return; }

        if (hasMergedCells(table)) {
            wrapForScroll(table);
            return;
        }

        stackTable(table, headerRow);
    }

    function init(root) {
        var tables = getTables(root);
        for (var i = 0; i < tables.length; i++) { processTable(tables[i]); }
    }

    // For content loaded later (AJAX, tabs): window.ionStackTables(containerElement)
    window.ionStackTables = init;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { init(); });
    } else {
        init();
    }
})();
