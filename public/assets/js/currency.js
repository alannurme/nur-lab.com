/**
 * Visitor currency auto-conversion + manual currency switcher.
 *
 * Default/base currency is BDT. The admin can enable location-based auto
 * detection and save fixed exchange rates (fetched via API). This script asks
 * /api/currency for the visitor's currency + fixed rate and converts every
 * BDT price shown on public pages into the selected/local currency.
 *
 * Visitors and logged-in users can also pick a currency manually from the
 * top bar switcher; the choice is saved in localStorage + cookie.
 */
(function () {
    'use strict';

    var cfg = window.NUR_CURRENCY || {};
    var page = String(cfg.page || '');
    var skipPages = ['payment_result', 'payment-return', 'payment_return'];
    if (skipPages.indexOf(page) !== -1) {
        return;
    }
    if (String(window.location.pathname || '').toLowerCase().indexOf('payment') !== -1) {
        return;
    }
    if (document.body && document.body.hasAttribute('data-no-currency')) {
        return;
    }

    var STORAGE_KEY = 'nur_currency';
    var COOKIE_NAME = 'nur_currency';
    var apiBase = String(cfg.apiUrl || '/api/currency');

    var state = {
        base: 'BDT',
        baseSymbol: '৳',
        code: 'BDT',
        symbol: '৳',
        rate: 1,
        rates: {},
        symbols: {},
        autoDetect: false,
        manual: false,
        loaded: false
    };

    var urlOverride = getUrlOverride();
    var applying = false;
    var scheduled = false;
    var observer = null;
    var symbolChars = ['৳'];
    var priceRegex = null;
    var convertedNodes = new Map();
    var convertedParents = new Map();

    function escapeRegExp(str) {
        return String(str).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }

    function readCookie(name) {
        var parts = String(document.cookie || '').split(';');
        for (var i = 0; i < parts.length; i++) {
            var part = parts[i].trim();
            if (part.indexOf(name + '=') === 0) {
                try {
                    return decodeURIComponent(part.slice(name.length + 1));
                } catch (e) {
                    return part.slice(name.length + 1);
                }
            }
        }
        return '';
    }

    function getStoredCode() {
        var code = '';
        try {
            code = localStorage.getItem(STORAGE_KEY) || '';
        } catch (e) {
            code = '';
        }
        if (!code) {
            code = readCookie(COOKIE_NAME);
        }
        code = String(code || '').toUpperCase().trim();
        return /^[A-Z]{3}$/.test(code) ? code : '';
    }

    function setStoredCode(code) {
        code = String(code || '').toUpperCase().trim();
        var valid = /^[A-Z]{3}$/.test(code);
        try {
            if (valid) localStorage.setItem(STORAGE_KEY, code);
            else localStorage.removeItem(STORAGE_KEY);
        } catch (e) {
            // ignore storage errors
        }
        try {
            if (valid) {
                document.cookie = COOKIE_NAME + '=' + encodeURIComponent(code) + '; path=/; max-age=31536000; SameSite=Lax';
            } else {
                document.cookie = COOKIE_NAME + '=; path=/; max-age=0; SameSite=Lax';
            }
        } catch (e) {
            // ignore cookie errors
        }
    }

    function getUrlOverride() {
        try {
            var params = new URLSearchParams(window.location.search || '');
            var code = String(params.get('currency') || '').toUpperCase().trim();
            return /^[A-Z]{3}$/.test(code) ? code : '';
        } catch (e) {
            return '';
        }
    }

    function buildApiUrl(code) {
        try {
            var u = new URL(apiBase, window.location.href);
            if (code) u.searchParams.set('currency', code);
            else u.searchParams.delete('currency');
            return u.toString();
        } catch (e) {
            return apiBase;
        }
    }

    function formatMoney(amount) {
        var decimals = Math.abs(amount) >= 1000 ? 0 : 2;
        var formatted = Number(amount).toLocaleString('en-US', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals
        });
        var sym = String(state.symbol || state.code || '').trim();
        if (/[A-Za-z]$/.test(sym)) {
            return sym + ' ' + formatted;
        }
        return sym + formatted;
    }

    function convertText(text) {
        if (!text || !hasPriceSymbol(text)) {
            return text;
        }
        return text.replace(priceRegex, function (match, num) {
            var bdt = parseFloat(String(num).replace(/,/g, ''));
            if (!isFinite(bdt)) {
                return match;
            }
            var converted = bdt * state.rate;
            if (!isFinite(converted)) {
                return match;
            }
            return formatMoney(converted);
        });
    }

    function hasPriceSymbol(text) {
        for (var i = 0; i < symbolChars.length; i++) {
            if (text.indexOf(symbolChars[i]) !== -1) {
                return true;
            }
        }
        return false;
    }

    function shouldSkipElement(el) {
        if (!el || !el.closest) {
            return true;
        }
        return !!el.closest('script,style,noscript,textarea,input,select,option,code,pre,[data-no-currency],.nur-chat-root,.currency-switcher');
    }

    function rebuildRegex() {
        symbolChars = ['৳'];
        if (state.baseSymbol && symbolChars.indexOf(state.baseSymbol) === -1) {
            symbolChars.push(state.baseSymbol);
        }
        var symbolPattern = symbolChars.map(escapeRegExp).join('|');
        priceRegex = new RegExp('(?:' + symbolPattern + ')\\s*([0-9][0-9,]*(?:\\.[0-9]+)?)', 'g');
    }

    function setOriginalTitle(parent, original) {
        if (!parent || convertedParents.has(parent)) {
            return;
        }
        var trimmed = (parent.textContent || '').trim();
        if (parent.getAttribute('title') || trimmed.length === 0 || trimmed.length > 48) {
            return;
        }
        var added = 'Original: ' + original.trim() + ' ' + state.base;
        convertedParents.set(parent, { prev: null, added: added });
        parent.setAttribute('title', added);
    }

    function restoreConverted() {
        convertedNodes.forEach(function (entry, node) {
            if (node && node.isConnected && node.nodeValue === entry.converted) {
                node.nodeValue = entry.original;
            }
        });
        convertedNodes.clear();
        convertedParents.forEach(function (entry, parent) {
            if (parent && parent.isConnected && parent.getAttribute('title') === entry.added) {
                if (entry.prev === null) {
                    parent.removeAttribute('title');
                } else {
                    parent.setAttribute('title', entry.prev);
                }
            }
        });
        convertedParents.clear();
    }

    function convertDom() {
        if (!document.body || !priceRegex) {
            return;
        }
        var walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT, {
            acceptNode: function (node) {
                if (!node.nodeValue || !hasPriceSymbol(node.nodeValue)) {
                    return NodeFilter.FILTER_REJECT;
                }
                if (shouldSkipElement(node.parentElement)) {
                    return NodeFilter.FILTER_REJECT;
                }
                return NodeFilter.FILTER_ACCEPT;
            }
        });

        var nodes = [];
        while (walker.nextNode()) {
            nodes.push(walker.currentNode);
        }

        for (var i = 0; i < nodes.length; i++) {
            var node = nodes[i];
            var original = node.nodeValue;
            var converted = convertText(original);
            if (converted !== original) {
                node.nodeValue = converted;
                convertedNodes.set(node, { original: original, converted: converted });
                setOriginalTitle(node.parentElement, original);
            }
        }
    }

    function applyIncremental() {
        if (!document.body) {
            return;
        }
        if (!state.code || state.code === state.base || !state.rate || state.rate === 1 || !priceRegex) {
            return;
        }
        if (observer) {
            observer.disconnect();
        }
        applying = true;
        try {
            convertedNodes.forEach(function (entry, node) {
                if (!node || !node.isConnected) {
                    convertedNodes.delete(node);
                }
            });

            var walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT, {
                acceptNode: function (node) {
                    if (!node.nodeValue) {
                        return NodeFilter.FILTER_REJECT;
                    }
                    if (!convertedNodes.has(node) && !hasPriceSymbol(node.nodeValue)) {
                        return NodeFilter.FILTER_REJECT;
                    }
                    if (shouldSkipElement(node.parentElement)) {
                        return NodeFilter.FILTER_REJECT;
                    }
                    return NodeFilter.FILTER_ACCEPT;
                }
            });

            var nodes = [];
            while (walker.nextNode()) {
                nodes.push(walker.currentNode);
            }

            for (var i = 0; i < nodes.length; i++) {
                var node = nodes[i];
                var current = node.nodeValue || '';
                var entry = convertedNodes.get(node);
                var original;
                if (entry) {
                    if (current === entry.converted) {
                        continue;
                    }
                    convertedNodes.delete(node);
                    if (!hasPriceSymbol(current)) {
                        continue;
                    }
                    original = current;
                } else {
                    if (!hasPriceSymbol(current)) {
                        continue;
                    }
                    original = current;
                }
                var converted = convertText(original);
                if (converted !== original) {
                    node.nodeValue = converted;
                    convertedNodes.set(node, { original: original, converted: converted });
                    setOriginalTitle(node.parentElement, original);
                }
            }
        } finally {
            applying = false;
            if (observer) {
                observer.takeRecords();
                observer.observe(document.body, {
                    childList: true,
                    subtree: true,
                    characterData: true
                });
            }
        }
    }

    function applyAll() {
        if (!document.body) {
            return;
        }
        if (observer) {
            observer.disconnect();
            observer = null;
        }
        applying = true;
        try {
            restoreConverted();
            if (state.code && state.code !== state.base && state.rate && state.rate !== 1 && priceRegex) {
                convertDom();
            }
        } finally {
            applying = false;
            if (state.code && state.code !== state.base && state.rate && state.rate !== 1) {
                startObserver();
            }
        }
    }

    function scheduleApply() {
        if (applying || scheduled) {
            return;
        }
        scheduled = true;
        window.setTimeout(function () {
            scheduled = false;
            applyIncremental();
        }, 60);
    }

    function startObserver() {
        if (observer || !document.body || typeof MutationObserver === 'undefined') {
            return;
        }
        observer = new MutationObserver(function () {
            scheduleApply();
        });
        observer.observe(document.body, {
            childList: true,
            subtree: true,
            characterData: true
        });
    }

    function getOptionForCode(code) {
        var options = document.querySelectorAll('[data-currency-switcher] .currency-option[data-currency-code]');
        for (var i = 0; i < options.length; i++) {
            if (String(options[i].getAttribute('data-currency-code') || '').toUpperCase() === code) {
                return options[i];
            }
        }
        return null;
    }

    function updateSwitcherUI() {
        var roots = document.querySelectorAll('[data-currency-switcher]');
        for (var i = 0; i < roots.length; i++) {
            var root = roots[i];
            var symEl = root.querySelector('[data-currency-trigger-symbol]');
            var codeEl = root.querySelector('[data-currency-trigger-code]');
            if (symEl) symEl.textContent = state.symbol || state.code || state.baseSymbol;
            if (codeEl) codeEl.textContent = state.code || state.base;
            var trigger = root.querySelector('[data-currency-trigger]');
            if (trigger) {
                trigger.setAttribute('title', 'Currency: ' + state.code + (state.manual ? ' (manual)' : ' (auto)'));
            }
            var options = root.querySelectorAll('.currency-option');
            for (var j = 0; j < options.length; j++) {
                var opt = options[j];
                var isAuto = opt.getAttribute('data-currency-auto') === '1';
                var code = String(opt.getAttribute('data-currency-code') || '').toUpperCase();
                var active = isAuto ? !state.manual : (state.manual && code === state.code);
                opt.classList.toggle('active', active);
                opt.setAttribute('aria-selected', active ? 'true' : 'false');
            }
        }
    }

    function updateSwitcherImmediate(code) {
        var option = getOptionForCode(code);
        if (!option) {
            return false;
        }
        state.code = code;
        state.symbol = String(option.getAttribute('data-currency-symbol') || code);
        state.manual = true;
        updateSwitcherUI();
        return true;
    }

    function filterOptions(root, query) {
        query = String(query || '').trim().toLowerCase();
        var autoOption = root.querySelector('.currency-option-auto');
        if (autoOption) {
            autoOption.hidden = query !== '';
        }
        var options = root.querySelectorAll('.currency-option');
        var visible = 0;
        for (var i = 0; i < options.length; i++) {
            var opt = options[i];
            if (opt.getAttribute('data-currency-auto') === '1') {
                continue;
            }
            if (!query) {
                opt.hidden = false;
                visible++;
                continue;
            }
            var hay = (
                String(opt.getAttribute('data-currency-code') || '') + ' ' +
                String(opt.getAttribute('data-currency-name') || '') + ' ' +
                String(opt.getAttribute('data-currency-symbol') || '')
            ).toLowerCase();
            var match = hay.indexOf(query) !== -1;
            opt.hidden = !match;
            if (match) {
                visible++;
            }
        }
        var empty = root.querySelector('[data-currency-empty]');
        if (empty) {
            empty.hidden = visible > 0 || !query;
        }
    }

    function closeAllSwitchers() {
        var roots = document.querySelectorAll('[data-currency-switcher].open');
        for (var i = 0; i < roots.length; i++) {
            roots[i].classList.remove('open');
            var trigger = roots[i].querySelector('[data-currency-trigger]');
            if (trigger) {
                trigger.setAttribute('aria-expanded', 'false');
            }
            var search = roots[i].querySelector('[data-currency-search]');
            if (search) {
                search.value = '';
            }
            filterOptions(roots[i], '');
        }
    }

    function fetchCurrency(code) {
        var requestCode = String(code || '').toUpperCase().trim();
        if (!/^[A-Z]{3}$/.test(requestCode)) {
            requestCode = '';
        }
        var url = buildApiUrl(requestCode);
        fetch(url, {
            method: 'GET',
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin'
        })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data || !data.success) {
                    return;
                }
                state.base = String(data.base || 'BDT').toUpperCase();
                state.baseSymbol = String(data.base_symbol || '৳');
                state.autoDetect = !!data.auto_detect;
                state.rates = data.rates || {};
                state.symbols = data.symbols || {};

                var returnedCode = String(data.visitor_currency || state.base).toUpperCase();
                var rate = parseFloat(data.visitor_rate);
                if (!isFinite(rate) || rate <= 0) {
                    rate = 1;
                }

                if (requestCode && returnedCode !== requestCode) {
                    // Requested currency is not available in fixed rates; fall back.
                    if (requestCode === getStoredCode()) {
                        setStoredCode('');
                    }
                    state.manual = false;
                } else if (requestCode) {
                    state.manual = true;
                } else {
                    state.manual = false;
                }

                state.code = returnedCode;
                state.symbol = String(data.visitor_symbol || state.symbols[returnedCode] || returnedCode);
                state.rate = returnedCode === state.base ? 1 : rate;
                state.loaded = true;

                rebuildRegex();
                updateSwitcherUI();
                applyAll();
            })
            .catch(function () {
                // Keep default BDT prices if API fails.
            });
    }

    function selectCurrency(code) {
        code = String(code || '').toUpperCase().trim();
        closeAllSwitchers();

        if (!/^[A-Z]{3}$/.test(code)) {
            setStoredCode('');
            urlOverride = '';
            state.manual = false;
            fetchCurrency('');
            return;
        }

        if (state.loaded && state.rates && !state.rates[code]) {
            setStoredCode('');
            urlOverride = '';
            state.manual = false;
            fetchCurrency('');
            return;
        }

        setStoredCode(code);
        urlOverride = '';

        var symbol = (state.symbols && state.symbols[code]) || code;
        var option = getOptionForCode(code);
        if (option) {
            symbol = String(option.getAttribute('data-currency-symbol') || symbol);
        }

        state.code = code;
        state.symbol = symbol;
        state.manual = true;
        state.rate = (state.rates && state.rates[code]) ? (parseFloat(state.rates[code]) || 1) : 1;

        rebuildRegex();
        updateSwitcherUI();
        applyAll();
        fetchCurrency(code);
    }

    function bindSwitchers() {
        var roots = document.querySelectorAll('[data-currency-switcher]');
        for (var i = 0; i < roots.length; i++) {
            (function (root) {
                var trigger = root.querySelector('[data-currency-trigger]');
                var search = root.querySelector('[data-currency-search]');
                if (!trigger) {
                    return;
                }
                trigger.addEventListener('click', function (e) {
                    e.stopPropagation();
                    var willOpen = !root.classList.contains('open');
                    closeAllSwitchers();
                    if (willOpen) {
                        root.classList.add('open');
                        trigger.setAttribute('aria-expanded', 'true');
                        if (search) {
                            search.value = '';
                            filterOptions(root, '');
                            window.setTimeout(function () { search.focus(); }, 30);
                        }
                    }
                });

                var options = root.querySelectorAll('.currency-option');
                for (var j = 0; j < options.length; j++) {
                    options[j].addEventListener('click', function (e) {
                        e.stopPropagation();
                        var isAuto = this.getAttribute('data-currency-auto') === '1';
                        var code = String(this.getAttribute('data-currency-code') || '').toUpperCase();
                        selectCurrency(isAuto ? '' : code);
                    });
                }

                if (search) {
                    search.addEventListener('input', function () {
                        filterOptions(root, this.value);
                    });
                    search.addEventListener('keydown', function (e) {
                        if (e.key === 'Enter') {
                            e.preventDefault();
                            var first = root.querySelector('.currency-option:not([hidden]):not([data-currency-auto])');
                            if (first) {
                                selectCurrency(String(first.getAttribute('data-currency-code') || '').toUpperCase());
                            }
                        } else if (e.key === 'Escape') {
                            closeAllSwitchers();
                            trigger.focus();
                        }
                    });
                }
            })(roots[i]);
        }

        document.addEventListener('click', function (e) {
            var openRoots = document.querySelectorAll('[data-currency-switcher].open');
            for (var k = 0; k < openRoots.length; k++) {
                if (!openRoots[k].contains(e.target)) {
                    closeAllSwitchers();
                    break;
                }
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                var openRoots = document.querySelectorAll('[data-currency-switcher].open');
                if (openRoots.length) {
                    closeAllSwitchers();
                }
            }
        });

        window.addEventListener('storage', function (e) {
            if (e.key !== STORAGE_KEY) {
                return;
            }
            var code = getStoredCode();
            if (code) {
                selectCurrency(code);
            } else {
                state.manual = false;
                fetchCurrency('');
            }
        });
    }

    function init() {
        var stored = getStoredCode();
        var initialCode = urlOverride || stored;
        if (initialCode) {
            updateSwitcherImmediate(initialCode);
        } else {
            updateSwitcherUI();
        }
        bindSwitchers();
        fetchCurrency(initialCode || '');
    }

    window.NurCurrency = {
        state: state,
        refresh: function () { applyAll(); },
        select: selectCurrency
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
