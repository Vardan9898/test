/*
 * Скрытие/показ полей на тестовой странице по значению селекта "Тип".
 *
 * Подключение:
 *   <script src="field-filter.js"></script>      — после <body>, или с defer
 *   либо вставить целиком в DevTools → Console.
 *
 * Логика: показываем только те элементы [name], атрибут name которых
 * содержит выбранное значение как подстроку. Сам управляющий select
 * (name="type_val") из фильтра исключён.
 */
(function () {
    'use strict';

    var sel = document.querySelector('select[name="type_val"]');
    if (!sel) return;

    // Каждый input/button обёрнут в <p> вместе с подписью. Если прятать
    // только сам элемент, рядом останется висеть текст "Поле N".
    // closest('p') — то, что нужно скрывать.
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

    // Синхронизируем стартовое состояние: браузер мог запомнить выбор
    // после reload и нам нужно сразу скрыть лишнее.
    apply(sel.value);
})();
