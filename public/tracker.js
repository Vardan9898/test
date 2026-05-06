/*
 * Visit tracker. Usage:
 *   <script src="/tracker.js" data-endpoint="https://example.com/api/track" defer></script>
 *
 * IP and city are determined server-side from the request — never trusted
 * from the client. SPA navigation is not tracked in this version (see
 * README, "Limitations").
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

        // sendBeacon survives unload and adds nothing useful to Network —
        // exactly what a counter wants. The fetch fallback covers Firefox
        // setups where extensions disable Beacon.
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
        }).catch(function () { /* a counter must never break the host page */ });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', send);
    } else {
        send();
    }
})();
