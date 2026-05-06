/*
 * Visit tracker. Подключение:
 *   <script src="/tracker.js" data-endpoint="https://example.com/api/track" defer></script>
 *
 * IP и город определяются на сервере по запросу — браузеру это не доверяем.
 * SPA-навигация в этой версии не отслеживается (см. README, лимитация).
 */
(function () {
    'use strict';

    var script = document.currentScript;
    var endpoint = script && script.getAttribute('data-endpoint');
    if (!endpoint) return;

    function send() {
        var payload = {
            page_url: location.href,
            referrer: document.referrer || null,
            language: navigator.language || null,
            screen: window.innerWidth + 'x' + window.innerHeight
        };

        var body = JSON.stringify(payload);
        var headers = { type: 'application/json' };

        // sendBeacon не блокирует unload и не показывает в Network ничего
        // полезного — для счётчика этого достаточно, и переживает пользователя,
        // ушедшего со страницы. Fallback нужен потому что в Firefox с
        // некоторыми расширениями beacon отключают.
        if (navigator.sendBeacon && navigator.sendBeacon(endpoint, new Blob([body], headers))) {
            return;
        }

        fetch(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: body,
            keepalive: true,
            credentials: 'omit',
            mode: 'cors'
        }).catch(function () { /* счётчик не должен ронять страницу */ });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', send);
    } else {
        send();
    }
})();
