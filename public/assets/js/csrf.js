/**
 * CSRF helper for nur-lab.com
 * Reads the CI4 CSRF cookie and attaches the token to POST forms and
 * same-origin fetch / XMLHttpRequest calls.
 */
(function () {
    'use strict';

    var COOKIE_NAME = 'csrf_cookie_name';
    var FIELD_NAME = 'csrf_test_name';
    var HEADER_NAME = 'X-CSRF-TOKEN';

    function readCookie(name) {
        var parts = document.cookie ? document.cookie.split('; ') : [];
        for (var i = 0; i < parts.length; i++) {
            var idx = parts[i].indexOf('=');
            if (idx === -1) continue;
            var key = parts[i].substring(0, idx);
            if (key === name) {
                try {
                    return decodeURIComponent(parts[i].substring(idx + 1));
                } catch (e) {
                    return parts[i].substring(idx + 1);
                }
            }
        }
        return '';
    }

    function getToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        if (meta && meta.getAttribute('content')) {
            return meta.getAttribute('content');
        }
        return readCookie(COOKIE_NAME);
    }

    function isSameOrigin(url) {
        try {
            var u = new URL(url, window.location.href);
            return u.origin === window.location.origin;
        } catch (e) {
            return true;
        }
    }

    function isUnsafeMethod(method) {
        method = (method || 'GET').toUpperCase();
        return method !== 'GET' && method !== 'HEAD' && method !== 'OPTIONS';
    }

    function injectIntoForm(form) {
        if (!form || !form.tagName || form.tagName.toLowerCase() !== 'form') return;
        var method = (form.getAttribute('method') || 'GET').toUpperCase();
        if (method !== 'POST') return;
        var token = getToken();
        if (!token) return;

        var existing = form.querySelector('input[name="' + FIELD_NAME + '"]');
        if (existing) {
            existing.value = token;
            return;
        }
        var input = document.createElement('input');
        input.type = 'hidden';
        input.name = FIELD_NAME;
        input.value = token;
        form.appendChild(input);
    }

    function injectAllForms(root) {
        var forms = (root || document).querySelectorAll('form');
        for (var i = 0; i < forms.length; i++) injectIntoForm(forms[i]);
    }

    // Patch fetch
    var nativeFetch = window.fetch;
    if (typeof nativeFetch === 'function') {
        window.fetch = function (input, init) {
            init = init || {};
            var url = typeof input === 'string' ? input : (input && input.url) || '';
            var method = init.method || (input && input.method) || 'GET';
            if (isUnsafeMethod(method) && isSameOrigin(url)) {
                var token = getToken();
                if (token) {
                    try {
                        var headers = new Headers(init.headers || (input && input.headers) || undefined);
                        if (!headers.has(HEADER_NAME)) headers.set(HEADER_NAME, token);
                        init.headers = headers;
                    } catch (e) {
                        init.headers = init.headers || {};
                        init.headers[HEADER_NAME] = token;
                    }
                }
            }
            return nativeFetch.call(window, input, init);
        };
    }

    // Patch XMLHttpRequest
    if (window.XMLHttpRequest && window.XMLHttpRequest.prototype) {
        var nativeOpen = XMLHttpRequest.prototype.open;
        var nativeSend = XMLHttpRequest.prototype.send;
        XMLHttpRequest.prototype.open = function (method, url) {
            this.__csrfMethod = method;
            this.__csrfUrl = url;
            return nativeOpen.apply(this, arguments);
        };
        XMLHttpRequest.prototype.send = function () {
            try {
                if (isUnsafeMethod(this.__csrfMethod) && isSameOrigin(this.__csrfUrl)) {
                    var token = getToken();
                    if (token) this.setRequestHeader(HEADER_NAME, token);
                }
            } catch (e) { /* ignore */ }
            return nativeSend.apply(this, arguments);
        };
    }

    // Capture-phase submit listener catches dynamically submitted forms
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (form && form.tagName && form.tagName.toLowerCase() === 'form') {
            injectIntoForm(form);
        }
    }, true);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { injectAllForms(document); });
    } else {
        injectAllForms(document);
    }

    // Expose for inline scripts if needed
    window.nurLabCsrf = { getToken: getToken, injectAllForms: injectAllForms };
})();
