/*
 * Hide/show fields on the test page based on the "Type" select value.
 *
 * Usage:
 *   <script src="field-filter.js"></script>      after <body>, or with defer
 *   or paste the whole file into DevTools → Console.
 *
 * Rule: only [name] elements whose name attribute contains the selected
 * value (as a substring) stay visible. The controlling select itself
 * (name="type_val") is excluded from the filter.
 */
(function () {
    'use strict';

    var sel = document.querySelector('select[name="type_val"]');
    if (!sel) return;

    // Each input/button is wrapped in a <p> together with its label.
    // Hiding only the element would leave the label text dangling,
    // so the closest <p> is the right unit to toggle.
    var rows = [].slice.call(document.querySelectorAll('[name]'))
        .filter(function (el) { return el !== sel; })
        .map(function (el) {
            return {
                row: el.closest('p') || el,
                name: el.getAttribute('name') || ''
            };
        });

    function apply(value) {
        var needle = String(value);
        for (var i = 0; i < rows.length; i++) {
            rows[i].row.hidden = rows[i].name.indexOf(needle) === -1;
        }
    }

    sel.addEventListener('change', function (e) { apply(e.target.value); });

    // Sync the initial state: the browser may restore a previous selection
    // after reload, and we want the irrelevant fields hidden right away.
    apply(sel.value);
})();
