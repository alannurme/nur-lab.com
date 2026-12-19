/* ============================================================
   NUR LAB — Global Toast Notifications + Custom Dialogs
   - Small popup slides in from the right side
   - Auto-dismisses after a few seconds (default 4s)
   - Automatically converts existing inline flash/alert boxes
     across the whole project into right-side toasts
   - Replaces native browser confirm() / alert() / prompt()
     popups with styled in-page dialog popups
   API: window.NurToast.show(message, type, duration)
        window.NurToast.success / error / warning / info
        window.NurDialog.confirm(message, opts) -> Promise<boolean>
        window.NurDialog.alert(message, opts)   -> Promise<true>
        window.NurDialog.prompt(message, defaultValue, opts) -> Promise<string|null>
   ============================================================ */
(function () {
    'use strict';

    if (window.__nurUiBooted) return;
    window.__nurUiBooted = true;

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

    /* ---------- Safe HTML content helpers (preserve links, drop icons) ---------- */

    function sanitizeInto(target, node) {
        if (!node || !node.childNodes) return;
        for (var i = 0; i < node.childNodes.length; i++) {
            var child = node.childNodes[i];
            if (child.nodeType === 3) {
                var t = (child.nodeValue || '').replace(/\s+/g, ' ');
                if (t) target.appendChild(document.createTextNode(t));
            } else if (child.nodeType === 1) {
                var tag = child.tagName.toLowerCase();
                if (tag === 'script' || tag === 'style' || tag === 'i' || tag === 'svg' || tag === 'button' || tag === 'noscript') continue;
                if (tag === 'br') { target.appendChild(document.createElement('br')); continue; }
                if (tag === 'a') {
                    var href = (child.getAttribute('href') || '').trim();
                    if (/^(https?:|mailto:|tel:|\/|#)/i.test(href)) {
                        var a = document.createElement('a');
                        a.setAttribute('href', href);
                        a.textContent = (child.textContent || '').replace(/\s+/g, ' ').trim();
                        var tgt = child.getAttribute('target');
                        if (tgt) {
                            a.setAttribute('target', tgt);
                            a.setAttribute('rel', 'noopener noreferrer');
                        }
                        target.appendChild(a);
                    } else {
                        sanitizeInto(target, child);
                    }
                    continue;
                }
                sanitizeInto(target, child);
            }
        }
    }

    function trimNode(root) {
        var first = root.firstChild;
        while (first && first.nodeType === 3 && !first.nodeValue.replace(/\s+/g, '')) {
            var next = first.nextSibling;
            root.removeChild(first);
            first = next;
        }
        if (first && first.nodeType === 3) {
            first.nodeValue = first.nodeValue.replace(/^\s+/, '');
        }
        var last = root.lastChild;
        while (last && last.nodeType === 3 && !last.nodeValue.replace(/\s+/g, '')) {
            var prev = last.previousSibling;
            root.removeChild(last);
            last = prev;
        }
        if (last && last.nodeType === 3) {
            last.nodeValue = last.nodeValue.replace(/\s+$/, '');
        }
    }

    function elementToFragment(el) {
        var frag = document.createDocumentFragment();
        sanitizeInto(frag, el);
        trimNode(frag);
        return frag;
    }

    /* ---------- Toasts ---------- */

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
        var isNode = !!(message && typeof message === 'object' && message.nodeType);
        var contentEl = null;

        if (isNode) {
            contentEl = document.createElement('div');
            sanitizeInto(contentEl, message);
            trimNode(contentEl);
            if (!contentEl.textContent.replace(/\s+/g, '') && !contentEl.querySelector('a')) return null;
        } else {
            message = String(message == null ? '' : message).replace(/\s+/g, ' ').trim();
            if (!message) return null;
        }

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
        if (contentEl) {
            while (contentEl.firstChild) body.appendChild(contentEl.firstChild);
        } else {
            body.textContent = message;
        }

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

    /* ---------- Custom Confirm / Alert / Prompt Dialog ---------- */

    var dialogEls = null;
    var dialogPending = null;
    var dialogLastFocus = null;
    var bypassInlineConfirm = false;
    var allowNextConfirm = false;

    var DIALOG_ICONS = {
        danger: 'fa-triangle-exclamation',
        warning: 'fa-triangle-exclamation',
        info: 'fa-circle-info',
        success: 'fa-circle-check'
    };

    function ensureDialog() {
        if (dialogEls && document.body && document.body.contains(dialogEls.overlay)) return dialogEls;

        var overlay = document.createElement('div');
        overlay.className = 'nur-dialog-overlay';
        overlay.id = 'nurDialogOverlay';
        overlay.setAttribute('aria-hidden', 'true');
        overlay.innerHTML =
            '<div class="nur-dialog" role="alertdialog" aria-modal="true" aria-labelledby="nurDialogTitle" aria-describedby="nurDialogMessage">' +
                '<div class="nur-dialog-head">' +
                    '<span class="nur-dialog-icon" aria-hidden="true"><i class="fas fa-triangle-exclamation"></i></span>' +
                    '<div class="nur-dialog-content">' +
                        '<h3 class="nur-dialog-title" id="nurDialogTitle"></h3>' +
                        '<div class="nur-dialog-message" id="nurDialogMessage"></div>' +
                    '</div>' +
                '</div>' +
                '<input type="text" class="nur-dialog-input" id="nurDialogInput" autocomplete="off" />' +
                '<div class="nur-dialog-actions">' +
                    '<button type="button" class="nur-dialog-btn nur-dialog-cancel" id="nurDialogCancel">Cancel</button>' +
                    '<button type="button" class="nur-dialog-btn nur-dialog-ok" id="nurDialogOk">OK</button>' +
                '</div>' +
            '</div>';
        (document.body || document.documentElement).appendChild(overlay);

        var els = {
            overlay: overlay,
            icon: overlay.querySelector('.nur-dialog-icon i'),
            title: overlay.querySelector('.nur-dialog-title'),
            message: overlay.querySelector('.nur-dialog-message'),
            input: overlay.querySelector('.nur-dialog-input'),
            cancel: overlay.querySelector('.nur-dialog-cancel'),
            ok: overlay.querySelector('.nur-dialog-ok')
        };

        els.cancel.addEventListener('click', function () { closeDialog(false); });
        els.ok.addEventListener('click', function () { closeDialog(true); });
        overlay.addEventListener('mousedown', function (e) {
            if (e.target === overlay) closeDialog(false);
        });
        overlay.addEventListener('keydown', function (e) {
            if (!dialogPending) return;
            if (e.key === 'Enter' || e.keyCode === 13) {
                if (e.target === els.cancel) return;
                e.preventDefault();
                e.stopPropagation();
                closeDialog(true);
            }
        });

        dialogEls = els;
        return els;
    }

    function closeDialog(confirmed) {
        if (!dialogPending) return;
        var pending = dialogPending;
        dialogPending = null;
        var els = dialogEls;
        var value;
        if (pending.mode === 'prompt') {
            value = confirmed ? els.input.value : null;
        } else if (pending.mode === 'confirm') {
            value = !!confirmed;
        } else {
            value = true;
        }
        els.overlay.classList.remove('is-in');
        els.overlay.setAttribute('aria-hidden', 'true');
        document.documentElement.classList.remove('nur-dialog-open');
        if (dialogLastFocus && typeof dialogLastFocus.focus === 'function') {
            try { dialogLastFocus.focus(); } catch (e) {}
        }
        dialogLastFocus = null;
        pending.resolve(value);
    }

    function openDialog(opts) {
        opts = opts || {};
        var mode = opts.mode || 'alert';
        var els = ensureDialog();

        if (dialogPending) {
            closeDialog(false);
        }

        var tone = opts.tone || (opts.danger ? 'danger' : (mode === 'confirm' ? 'danger' : 'warning'));
        if (opts.danger || tone === 'error' || tone === 'danger') tone = 'danger';
        if (tone !== 'danger' && tone !== 'warning' && tone !== 'info' && tone !== 'success') tone = 'warning';

        els.overlay.setAttribute('data-tone', tone);
        els.icon.className = 'fas ' + (DIALOG_ICONS[tone] || DIALOG_ICONS.warning);
        els.title.textContent = opts.title || (mode === 'confirm' ? 'Confirm Action' : mode === 'prompt' ? 'Enter Value' : 'Notice');

        els.message.innerHTML = '';
        if (opts.message && typeof opts.message === 'object' && opts.message.nodeType) {
            sanitizeInto(els.message, opts.message);
            trimNode(els.message);
        } else {
            els.message.textContent = String(opts.message == null ? '' : opts.message).replace(/\s+/g, ' ').trim();
        }

        var isPrompt = mode === 'prompt';
        els.overlay.classList.toggle('has-input', isPrompt);
        els.input.value = isPrompt ? String(opts.defaultValue == null ? '' : opts.defaultValue) : '';
        els.input.setAttribute('aria-label', opts.inputLabel || 'Input');

        var showCancel = opts.showCancel !== false && mode !== 'alert';
        els.cancel.hidden = !showCancel;
        els.cancel.textContent = opts.cancelLabel || 'Cancel';
        els.ok.textContent = opts.confirmLabel || (mode === 'confirm' ? 'Confirm' : 'OK');

        dialogLastFocus = document.activeElement;

        return new Promise(function (resolve) {
            dialogPending = { resolve: resolve, mode: mode };
            els.overlay.setAttribute('aria-hidden', 'false');
            document.documentElement.classList.add('nur-dialog-open');
            void els.overlay.offsetWidth;
            els.overlay.classList.add('is-in');

            setTimeout(function () {
                if (!dialogPending) return;
                try {
                    if (isPrompt) {
                        els.input.focus();
                        els.input.select();
                    } else if (tone === 'danger' && showCancel) {
                        els.cancel.focus();
                    } else {
                        els.ok.focus();
                    }
                } catch (e) {}
            }, 30);
        });
    }

    function copyOpts(opts) {
        var o = {};
        if (opts && typeof opts === 'object') {
            for (var k in opts) {
                if (Object.prototype.hasOwnProperty.call(opts, k)) o[k] = opts[k];
            }
        }
        return o;
    }

    window.NurDialog = {
        open: openDialog,
        confirm: function (message, opts) {
            var o = copyOpts(opts);
            o.mode = 'confirm';
            o.message = message;
            if (o.danger == null && !o.tone) o.tone = 'danger';
            if (!o.title) o.title = 'Confirm Action';
            if (!o.confirmLabel) o.confirmLabel = 'Confirm';
            return openDialog(o);
        },
        alert: function (message, opts) {
            var o = copyOpts(opts);
            o.mode = 'alert';
            o.message = message;
            o.showCancel = false;
            if (!o.tone) o.tone = 'warning';
            if (!o.title) o.title = 'Notice';
            if (!o.confirmLabel) o.confirmLabel = 'OK';
            return openDialog(o);
        },
        prompt: function (message, defaultValue, opts) {
            var o = copyOpts(opts);
            o.mode = 'prompt';
            o.message = message;
            o.defaultValue = defaultValue;
            if (!o.tone) o.tone = 'info';
            if (!o.title) o.title = 'Enter Value';
            if (!o.confirmLabel) o.confirmLabel = 'OK';
            return openDialog(o);
        }
    };

    // Escape always closes the active dialog (capture phase so background modals stay open)
    document.addEventListener('keydown', function (e) {
        if (!dialogPending) return;
        if (e.key === 'Escape' || e.key === 'Esc' || e.keyCode === 27) {
            e.preventDefault();
            e.stopPropagation();
            if (e.stopImmediatePropagation) e.stopImmediatePropagation();
            closeDialog(false);
        }
    }, true);

    /* ---------- Replace native browser dialogs ---------- */

    function guessAlertTone(message) {
        var s = String(message == null ? '' : message).toLowerCase();
        if (/\b(fail|failed|error|unable|cannot|can't|invalid|denied|wrong|missing|not found|please select|please enter|required)\b/.test(s)) return 'error';
        if (/\b(success|successfully|copied|saved|removed|deleted|updated|created|sent|connected|revoked|disconnected|done)\b/.test(s)) return 'success';
        return 'warning';
    }

    window.alert = function (message) {
        try {
            var tone = guessAlertTone(message);
            var title = tone === 'success' ? 'Success' : (tone === 'error' ? 'Error' : 'Notice');
            window.NurDialog.alert(message, { tone: tone, title: title });
        } catch (e) {}
    };

    window.confirm = function (message) {
        if (allowNextConfirm) {
            allowNextConfirm = false;
            return true;
        }
        try { window.NurDialog.confirm(message, { danger: true }); } catch (e) {}
        return false;
    };

    window.prompt = function (message, defaultValue) {
        try { window.NurDialog.prompt(message, defaultValue); } catch (e) {}
        return null;
    };

    /* ---------- Intercept inline onsubmit / onclick confirm() attributes ---------- */

    var CONFIRM_ATTR_RE = /(?:^|[^\w$.])confirm\s*\(/i;

    function extractConfirmMessage(attr) {
        if (!attr) return '';
        var m = attr.match(/confirm\s*\(\s*(['"])((?:\\.|(?!\1)[\s\S])*?)\1/i);
        if (!m) return '';
        var s = m[2];
        s = s.replace(/\\n/g, ' ').replace(/\\r/g, ' ').replace(/\\t/g, ' ');
        s = s.replace(/\\(['"\\])/g, '$1');
        return s.replace(/\s+/g, ' ').trim();
    }

    function replayInlineConfirm(el) {
        bypassInlineConfirm = true;
        allowNextConfirm = true;
        try {
            if (el && typeof el.click === 'function') el.click();
        } finally {
            bypassInlineConfirm = false;
            allowNextConfirm = false;
        }
    }

    // onclick="return confirm('...')" on links / buttons
    document.addEventListener('click', function (e) {
        if (bypassInlineConfirm) return;
        var target = e.target && e.target.closest ? e.target.closest('[onclick]') : null;
        if (!target) return;
        var onclick = target.getAttribute('onclick') || '';
        if (!CONFIRM_ATTR_RE.test(onclick)) return;

        e.preventDefault();
        if (e.stopImmediatePropagation) e.stopImmediatePropagation();
        e.stopPropagation();

        var msg = extractConfirmMessage(onclick) || 'Are you sure you want to continue?';
        window.NurDialog.confirm(msg, { danger: true }).then(function (ok) {
            if (!ok) return;
            replayInlineConfirm(target);
        });
    }, true);

    // onsubmit="return confirm('...')" on forms
    document.addEventListener('submit', function (e) {
        if (bypassInlineConfirm) return;
        var form = e.target;
        if (!form || !form.tagName || form.tagName.toLowerCase() !== 'form') return;
        var onsubmit = form.getAttribute('onsubmit') || '';
        if (!CONFIRM_ATTR_RE.test(onsubmit)) return;

        e.preventDefault();
        if (e.stopImmediatePropagation) e.stopImmediatePropagation();
        e.stopPropagation();

        var submitter = e.submitter || null;
        var msg = extractConfirmMessage(onsubmit) || 'Are you sure you want to continue?';
        window.NurDialog.confirm(msg, { danger: true }).then(function (ok) {
            if (!ok) return;

            bypassInlineConfirm = true;
            allowNextConfirm = true;
            try {
                if (typeof form.requestSubmit === 'function') {
                    try {
                        form.requestSubmit(submitter || undefined);
                    } catch (err) {
                        fallbackSubmit(form, submitter);
                    }
                } else {
                    fallbackSubmit(form, submitter);
                }
            } finally {
                bypassInlineConfirm = false;
                allowNextConfirm = false;
            }
        });
    }, true);

    function fallbackSubmit(form, submitter) {
        if (window.nurLabCsrf && window.nurLabCsrf.injectAllForms) {
            try { window.nurLabCsrf.injectAllForms(form); } catch (e) {}
        }
        if (submitter && submitter.name) {
            var hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = submitter.name;
            hidden.value = submitter.value || '';
            form.appendChild(hidden);
        }
        HTMLFormElement.prototype.submit.call(form);
    }

    /* ---------- Auto-convert inline flash notifications ---------- */

    var SELECTORS = [
        '.alert.alert-success',
        '.alert.alert-danger',
        '.alert.alert-error',
        '.alert.alert-warning',
        '.alert.alert-info',
        '.alert:not(.alert-success):not(.alert-danger):not(.alert-error):not(.alert-warning):not(.alert-info)',
        '.alert-box.alert-success',
        '.alert-box.alert-error',
        '.alert-box.alert-warning',
        '.alert-box.alert-info',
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
        '.up-alert.info',
        '.up-alert.warning',
        '.svc-order-error'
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
        '.nur-toast-stack',
        '.nur-dialog-overlay',
        '[data-keep-inline]'
    ].join(', ');

    function isExcluded(el) {
        if (!el || !el.closest) return true;
        if (el.closest(EXCLUDE_SELECTOR)) return true;
        return false;
    }

    function isVisible(el) {
        try {
            if (!el.getClientRects || el.getClientRects().length === 0) return false;
            var cs = window.getComputedStyle(el);
            if (cs.display === 'none' || cs.visibility === 'hidden' || cs.opacity === '0') return false;
        } catch (e) {}
        return true;
    }

    function detectType(el) {
        var cls = (el.className && typeof el.className === 'string' ? el.className : '').toLowerCase();
        var style = (el.getAttribute('style') || '').toLowerCase();

        if (/\bsvc-order-error\b/.test(cls) && /\bis-info\b/.test(cls)) return 'warning';
        if (/\bup-alert\b/.test(cls) && /\binfo\b/.test(cls)) return 'warning';
        if (/success|is-success|alert-success/.test(cls)) return 'success';
        if (/warning|is-warning|alert-warning/.test(cls)) return 'warning';
        if (/error|danger|is-error|is-danger|alert-danger|alert-error/.test(cls)) return 'error';
        if (/info|is-info|alert-info/.test(cls)) return 'info';
        if (style.indexOf('--success-rgb') !== -1) return 'success';
        if (style.indexOf('--danger-rgb') !== -1) return 'error';
        if (style.indexOf('--warning-rgb') !== -1) return 'warning';
        if (style.indexOf('--info-rgb') !== -1) return 'info';
        if (el.classList.contains('alert')) return 'error';
        return 'info';
    }

    function isInlineFlash(el) {
        if (!el || el.tagName !== 'DIV') return false;
        var style = (el.getAttribute('style') || '').toLowerCase();
        if (!style) return false;
        if (!/background[^;]*(--success-rgb|--danger-rgb|--warning-rgb|--info-rgb)/.test(style)) return false;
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
        var hasLink = !!el.querySelector('a[href]');
        var frag = hasLink ? elementToFragment(el) : null;
        if (el.parentNode) el.parentNode.removeChild(el);
        if (hasLink) show(frag, type);
        else show(text, type);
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
            var inline = root.querySelectorAll('div[style*="--success-rgb"], div[style*="--danger-rgb"], div[style*="--warning-rgb"], div[style*="--info-rgb"]');
            for (var k = 0; k < inline.length; k++) {
                if (found.indexOf(inline[k]) === -1 && isInlineFlash(inline[k])) found.push(inline[k]);
            }
        } catch (e) {}

        for (var n = 0; n < found.length; n++) {
            convert(found[n]);
        }
    }

    var pendingRoots = [];
    var scanScheduled = false;

    function scheduleScan(root) {
        if (root && pendingRoots.indexOf(root) === -1) pendingRoots.push(root);
        if (scanScheduled) return;
        scanScheduled = true;
        var raf = window.requestAnimationFrame || function (fn) { return setTimeout(fn, 16); };
        raf(function () {
            scanScheduled = false;
            var roots = pendingRoots.slice();
            pendingRoots.length = 0;
            for (var i = 0; i < roots.length; i++) scan(roots[i]);
        });
    }

    function boot() {
        if (!document.body) return;
        scan(document);

        if (window.MutationObserver) {
            var mo = new MutationObserver(function (mutations) {
                for (var i = 0; i < mutations.length; i++) {
                    var m = mutations[i];
                    if (m.type === 'attributes') {
                        var t = m.target;
                        if (!t || t.nodeType !== 1) continue;
                        if (t.closest && t.closest('.nur-toast-stack, .nur-dialog-overlay')) continue;
                        if (t.matches && t.matches('.modal, .svc-modal, .svc-order-modal, .up-modal, [role="dialog"]')) {
                            scheduleScan(t);
                        }
                        continue;
                    }
                    var added = m.addedNodes;
                    for (var j = 0; j < added.length; j++) {
                        var node = added[j];
                        if (!node || node.nodeType !== 1) continue;
                        if (node.closest && node.closest('.nur-toast-stack, .nur-dialog-overlay')) continue;
                        if (node.getAttribute && node.getAttribute('data-nur-toast-done') === '1') continue;
                        if (matchesFlash(node)) {
                            convert(node);
                        } else {
                            scan(node);
                        }
                    }
                }
            });
            mo.observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['class', 'style', 'hidden'] });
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
