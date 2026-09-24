(function () {
    var DISMISS_KEY = 'sx-pwa-dismissed';
    var script = document.currentScript;
    var swUrl = script && script.getAttribute('data-sw-url');
    var deferredPrompt = null;

    function isStandalone() {
        return window.matchMedia('(display-mode: standalone)').matches
            || window.matchMedia('(display-mode: minimal-ui)').matches
            || window.navigator.standalone === true;
    }

    function isIos() {
        var ua = window.navigator.userAgent || '';
        var iOS = /iPad|iPhone|iPod/.test(ua);
        var iPadOs = window.navigator.platform === 'MacIntel' && window.navigator.maxTouchPoints > 1;
        return iOS || iPadOs;
    }

    function wasDismissed() {
        return window.localStorage.getItem(DISMISS_KEY) === '1';
    }

    function dismiss() {
        window.localStorage.setItem(DISMISS_KEY, '1');
        hideInstall();
        var hint = document.getElementById('sx-pwa-ios-hint');
        if (hint) {
            hint.hidden = true;
        }
    }

    function hideInstall() {
        document.querySelectorAll('[data-pwa-install]').forEach(function (el) {
            el.hidden = true;
        });
    }

    function showInstall() {
        if (isStandalone() || wasDismissed()) {
            return;
        }
        document.querySelectorAll('[data-pwa-install]').forEach(function (el) {
            el.hidden = false;
        });
    }

    function registerWorker() {
        if (!('serviceWorker' in navigator) || !swUrl) {
            return;
        }
        if (!window.isSecureContext && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') {
            return;
        }
        navigator.serviceWorker.register(swUrl).then(function (reg) {
            if (reg.waiting) {
                reg.waiting.postMessage({ type: 'SKIP_WAITING' });
            }
            reg.addEventListener('updatefound', function () {
                var worker = reg.installing;
                if (!worker) {
                    return;
                }
                worker.addEventListener('statechange', function () {
                    if (worker.state === 'installed' && navigator.serviceWorker.controller) {
                        worker.postMessage({ type: 'SKIP_WAITING' });
                    }
                });
            });
        }).catch(function () {
            // Keep the existing app usable if the worker cannot register (HTTP LAN, etc).
        });
    }

    document.addEventListener('click', function (event) {
        var btn = event.target.closest('[data-pwa-install]');
        if (!btn) {
            return;
        }
        event.preventDefault();
        if (!deferredPrompt) {
            return;
        }
        deferredPrompt.prompt();
        deferredPrompt.userChoice.then(function (choice) {
            deferredPrompt = null;
            if (choice.outcome === 'accepted') {
                hideInstall();
            } else {
                dismiss();
            }
        });
    });

    var iosClose = document.getElementById('sx-pwa-ios-close');
    if (iosClose) {
        iosClose.addEventListener('click', dismiss);
    }

    window.addEventListener('beforeinstallprompt', function (event) {
        event.preventDefault();
        if (isStandalone() || wasDismissed()) {
            return;
        }
        deferredPrompt = event;
        showInstall();
    });

    window.addEventListener('appinstalled', function () {
        deferredPrompt = null;
        hideInstall();
        dismiss();
    });

    if (isStandalone()) {
        hideInstall();
    } else if (isIos() && !wasDismissed()) {
        var hint = document.getElementById('sx-pwa-ios-hint');
        if (hint) {
            hint.hidden = false;
        }
    }

    registerWorker();
})();
