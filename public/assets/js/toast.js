/* ============================================================
   NUR LAB — Global Toast Notifications
   - Small popup slides in from the right side
   - Auto-dismisses after a few seconds (default 4s)
   - Automatically converts existing inline flash/alert boxes
     across the whole project into right-side toasts
   API: window.NurToast.show(message, type, duration)
        window.NurToast.success / error / warning / info
   ============================================================ */
(function () {
    'use strict';

    var DEFAULT_DURATION = 4000;
    var MAX_TOASTS = 4;
    var stackEl = null;

    var ICONS = {
        success: 'fa-circle-check',
        error: 'fa-circle-exclamation',
        warning: 'fa-triangle-exclamation',
        info: 'fa-circle-info'
    };

    function normalizeType(type) {
        type = String(type || 'info').toLowerCase();
        if (type === 'danger' || type === 'fail' || type === 'failed') return 'error';
        if (type === 'ok' || type === 'done') return 'success';
        if (type === 'warn') return 'warning';
        if (type === 'success' || type === 'error' || type === 'warning' || type === 'info') return type;
        return 'info';
    }

    function ensureStack() {
        if (stackEl && document.body && document.body.contains(stackEl)) return stackEl;
        stackEl = document.getElementById('nurToastStack');
        if (!stackEl) {
            stackEl = document.createElement('div');
            stackEl.id = 'nurToastStack';
            stackEl.className = 'nur-toast-stack';
            stackEl.setAttribute('aria-live', 'polite');
            stackEl.setAttribute('aria-atomic', 'false');
            (document.body || document.documentElement).appendChild(stackEl);
        }
        return stackEl;
    }

    function dismissToast(el) {
        if (!el || el.getAttribute('data-nur-closing') === '1') return;
        el.setAttribute('data-nur-closing', '1');
        if (el._nurTimer) {
            clearTimeout(el._nurTimer);
            el._nurTimer = null;
        }
        el.classList.remove('is-in');
        el.classList.add('is-out');
        setTimeout(function () {
            if (el.parentNode) el.parentNode.removeChild(el);
        }, 400);
    }

    function show(message, type, duration) {
        message = String(message == null ? '' : message).replace(/\s+/g, ' ').trim();
        if (!message) return null;

        type = normalizeType(type);
        var ms = parseInt(duration, 10);
        if (!ms || ms < 800) ms = DEFAULT_DURATION;

        var host = ensureStack();
        while (host.children.length >= MAX_TOASTS) {
            host.removeChild(host.firstElementChild);
        }

        var toast = document.createElement('div');
        toast.className = 'nur-toast type-' + type;
        toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
        toast.style.setProperty('--nur-toast-duration', ms + 'ms');

        var icon = document.createElement('span');
        icon.className = 'nur-toast-icon';
        icon.innerHTML = '<i class="fas ' + (ICONS[type] || ICONS.info) + '"></i>';

        var body = document.createElement('div');
        body.className = 'nur-toast-body';
        body.textContent = message;

        var close = document.createElement('button');
        close.type = 'button';
        close.className = 'nur-toast-close';
        close.setAttribute('aria-label', 'Close notification');
        close.innerHTML = '<i class="fas fa-xmark"></i>';
        close.addEventListener('click', function () { dismissToast(toast); });

        var bar = document.createElement('span');
        bar.className = 'nur-toast-progress';

        toast.appendChild(icon);
        toast.appendChild(body);
        toast.appendChild(close);
        toast.appendChild(bar);
        host.appendChild(toast);

        requestAnimationFrame(function () {
            requestAnimationFrame(function () {
                toast.classList.add('is-in');
            });
        });

        var startedAt = Date.now();
        var remaining = ms;

        function scheduleDismiss() {
            startedAt = Date.now();
            toast._nurTimer = setTimeout(function () {
                dismissToast(toast);
            }, remaining);
        }
        scheduleDismiss();

        toast.addEventListener('mouseenter', function () {
            if (toast.getAttribute('data-nur-closing') === '1') return;
            clearTimeout(toast._nurTimer);
            remaining -= (Date.now() - startedAt);
            if (remaining < 600) remaining = 600;
            toast.classList.add('is-paused');
        });
        toast.addEventListener('mouseleave', function () {
            if (toast.getAttribute('data-nur-closing') === '1') return;
            toast.classList.remove('is-paused');
            scheduleDismiss();
        });

        return toast;
    }

    /* ---------- Auto-convert inline flash notifications ---------- */

    var SELECTORS = [
        '.alert.alert-success',
        '.alert.alert-danger',
        '.alert.alert-error',
        '.alert:not(.alert-success):not(.alert-danger):not(.alert-error):not(.alert-warning):not(.alert-info)',
        '.alert-box.alert-success',
        '.alert-box.alert-error',
        '.cm-flash',
        '.ps-alert',
        '.ao-alert',
        '.bl-alert',
        '.svc-alert',
        '.sw-alert',
        '.seo-alert',
        '.v7-alert-success',
        '.v7-alert-error',
        '.flash-msg.success',
        '.flash-msg.error',
        '.up-alert.success',
        '.up-alert.error',
        '.up-alert.info'
    ];

    var EXCLUDE_SELECTOR = [
        '#sab-warning',
        '#processing-status',
        '#drive-delete-status',
        '#index-output',
        '#index-result',
        '#result',
        '#output',
        '.modal',
        '.svc-modal',
        '.nur-toast-stack',
        '[data-keep-inline]'
    ].join(', ');

    function isExcluded(el) {
        if (!el || !el.closest) return true;
        if (el.closest(EXCLUDE_SELECTOR)) return true;
        // Keep persistent notices that contain links inline (e.g. profile completion notice)
        if (el.classList.contains('up-alert') && el.classList.contains('info') && el.querySelector('a')) return true;
        return false;
    }

    function isVisible(el) {
        try {
            var cs = window.getComputedStyle(el);
            if (cs.display === 'none' || cs.visibility === 'hidden' || cs.opacity === '0') return false;
        } catch (e) {}
        return true;
    }

    function detectType(el) {
        var cls = (el.className && typeof el.className === 'string' ? el.className : '').toLowerCase();
        var style = (el.getAttribute('style') || '').toLowerCase();

        if (/success|is-success|alert-success/.test(cls)) return 'success';
        if (/error|danger|is-error|is-danger|alert-danger|alert-error/.test(cls)) return 'error';
        if (/warning|is-warning|alert-warning/.test(cls)) return 'warning';
        if (/info|is-info|alert-info/.test(cls)) return 'info';
        if (style.indexOf('--success-rgb') !== -1) return 'success';
        if (style.indexOf('--danger-rgb') !== -1) return 'error';
        if (style.indexOf('--warning-rgb') !== -1) return 'warning';
        if (el.classList.contains('alert')) return 'error';
        return 'info';
    }

    function isInlineFlash(el) {
        if (!el || el.tagName !== 'DIV') return false;
        var style = (el.getAttribute('style') || '').toLowerCase();
        if (!style) return false;
        if (!/background[^;]*(--success-rgb|--danger-rgb)/.test(style)) return false;
        if (!/padding/.test(style) || !/border-radius/.test(style)) return false;
        if (/(^|;)\s*(width|height)\s*:/.test(style)) return false;
        if (isExcluded(el)) return false;
        return true;
    }

    function matchesFlash(el) {
        if (!el || el.nodeType !== 1) return false;
        if (isInlineFlash(el)) return true;
        for (var i = 0; i < SELECTORS.length; i++) {
            try {
                if (el.matches(SELECTORS[i])) return true;
            } catch (e) {}
        }
        return false;
    }

    function convert(el) {
        if (!el || el.getAttribute('data-nur-toast-done') === '1') return;
        if (isExcluded(el)) return;
        if (!isVisible(el)) return;

        var text = (el.textContent || '').replace(/\s+/g, ' ').trim();
        if (!text) return;

        el.setAttribute('data-nur-toast-done', '1');
        var type = detectType(el);
        if (el.parentNode) el.parentNode.removeChild(el);
        show(text, type);
    }

    function scan(root) {
        root = root || document;
        if (!root || !root.querySelectorAll) return;

        var found = [];
        for (var i = 0; i < SELECTORS.length; i++) {
            try {
                var list = root.querySelectorAll(SELECTORS[i]);
                for (var j = 0; j < list.length; j++) {
                    if (found.indexOf(list[j]) === -1) found.push(list[j]);
                }
            } catch (e) {}
        }
        try {
            var inline = root.querySelectorAll('div[style*="--success-rgb"], div[style*="--danger-rgb"]');
            for (var k = 0; k < inline.length; k++) {
                if (found.indexOf(inline[k]) === -1 && isInlineFlash(inline[k])) found.push(inline[k]);
            }
        } catch (e) {}

        for (var n = 0; n < found.length; n++) {
            convert(found[n]);
        }
    }

    function boot() {
        if (!document.body) return;
        scan(document);

        if (window.MutationObserver) {
            var mo = new MutationObserver(function (mutations) {
                for (var i = 0; i < mutations.length; i++) {
                    var added = mutations[i].addedNodes;
                    for (var j = 0; j < added.length; j++) {
                        var node = added[j];
                        if (!node || node.nodeType !== 1) continue;
                        if (node.closest && node.closest('.nur-toast-stack')) continue;
                        if (node.getAttribute && node.getAttribute('data-nur-toast-done') === '1') continue;
                        if (matchesFlash(node)) {
                            convert(node);
                        } else {
                            scan(node);
                        }
                    }
                }
            });
            mo.observe(document.body, { childList: true, subtree: true });
        }
    }

    window.NurToast = {
        show: show,
        success: function (message, duration) { return show(message, 'success', duration); },
        error: function (message, duration) { return show(message, 'error', duration); },
        warning: function (message, duration) { return show(message, 'warning', duration); },
        info: function (message, duration) { return show(message, 'info', duration); },
        dismiss: dismissToast
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
