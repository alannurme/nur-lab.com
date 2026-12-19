/* NUR Chat Widget — works for internal panels and external websites */
(function () {
    'use strict';

    if (window.__nurChatWidgetLoaded) {
        return;
    }
    window.__nurChatWidgetLoaded = true;

    var cfg = window.NurChatConfig || {};
    var cfgReady = cfg.settings ? Promise.resolve(cfg) : fetchExternalConfig(cfg);

    function fetchExternalConfig(baseCfg) {
        if (!baseCfg || baseCfg.mode !== 'external' || !baseCfg.siteKey || !baseCfg.apiBase) {
            return Promise.resolve(null);
        }
        var url = String(baseCfg.apiBase).replace(/\/+$/, '') + '/config?site_key=' + encodeURIComponent(baseCfg.siteKey);
        return fetch(url, { method: 'GET', headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data || !data.success || data.enabled === false) {
                    return null;
                }
                var merged = Object.assign({}, baseCfg, { settings: data.settings || {} });
                return merged;
            })
            .catch(function () { return null; });
    }

    function randomKey(prefix) {
        var s = '';
        try {
            if (window.crypto && window.crypto.getRandomValues) {
                var arr = new Uint8Array(12);
                window.crypto.getRandomValues(arr);
                for (var i = 0; i < arr.length; i++) {
                    s += ('0' + arr[i].toString(16)).slice(-2);
                }
            }
        } catch (e) {}
        if (!s) {
            s = Math.random().toString(36).slice(2) + Date.now().toString(36);
        }
        return prefix + s;
    }

    function storageGet(key) {
        try { return window.localStorage.getItem(key) || ''; } catch (e) { return ''; }
    }

    function storageSet(key, val) {
        try { window.localStorage.setItem(key, val); } catch (e) {}
    }

    function isHexColor(v) {
        return /^#[0-9a-fA-F]{6}$/.test(String(v || ''));
    }

    function init(c) {
        if (!c || !c.settings) {
            return;
        }

        var settings = Object.assign({
            title: 'Support Team',
            assistant_name: 'Support Agent',
            welcome_message: '',
            placeholder: 'এখানে লিখুন...',
            primary_color: '#6c5ce7'
        }, c.settings || {});

        var apiBase = String(c.apiBase || '').replace(/\/+$/, '');
        if (!apiBase) {
            return;
        }

        var mode = c.mode === 'external' ? 'external' : 'internal';
        var area = c.area || 'frontend';
        var siteKey = c.siteKey || '';
        var visitorKey = c.visitorKey || '';
        var visitorName = c.visitorName || '';
        var visitorEmail = c.visitorEmail || '';
        var storageKey = '';
        var isAdminInbox = (mode === 'internal' && area === 'admin');

        if (mode === 'external') {
            storageKey = 'nur_chat_vk_ext_' + siteKey;
            visitorKey = storageGet(storageKey) || randomKey('ext_');
            storageSet(storageKey, visitorKey);
        } else if (area === 'frontend') {
            storageKey = 'nur_chat_vk_frontend';
            visitorKey = storageGet(storageKey) || randomKey('web_');
            storageSet(storageKey, visitorKey);
        } else if (!visitorKey) {
            visitorKey = (area === 'admin' ? 'admin_' : 'user_') + randomKey('');
        }

        var state = {
            open: false,
            sending: false,
            messages: [],
            lastRenderSig: '',
            lastSeenAdminId: 0,
            unread: 0,
            pollTimer: null,
            conversationId: null,
            /* Admin support inbox state */
            adminView: 'inbox',
            adminConvs: [],
            adminConvId: null,
            adminConv: null,
            adminMessages: [],
            adminLastId: 0,
            adminSending: false,
            adminUnread: 0,
            adminAiMessages: [],
            adminAiLoaded: false,
            adminAiSending: false,
            humanNotified: {},
            toastTimer: null
        };

        /* ---------- Build DOM ---------- */
        var root = document.createElement('div');
        root.className = 'nur-chat-root';
        if (isHexColor(settings.primary_color)) {
            root.style.setProperty('--nur-chat-primary', settings.primary_color);
        }

        var launcher = document.createElement('button');
        launcher.type = 'button';
        launcher.className = 'nur-chat-launcher';
        launcher.setAttribute('aria-label', 'Open chat');
        launcher.innerHTML = '<svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>';

        var badge = document.createElement('span');
        badge.className = 'nur-chat-badge';
        badge.hidden = true;
        launcher.appendChild(badge);

        var panel = document.createElement('div');
        panel.className = 'nur-chat-panel';
        panel.hidden = true;
        panel.setAttribute('role', 'dialog');
        panel.setAttribute('aria-label', settings.title);

        var header = document.createElement('div');
        header.className = 'nur-chat-header';

        var backBtn = document.createElement('button');
        backBtn.type = 'button';
        backBtn.className = 'nur-chat-back';
        backBtn.setAttribute('aria-label', 'Back to inbox');
        backBtn.innerHTML = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"></polyline></svg>';
        backBtn.hidden = true;

        var headerInfo = document.createElement('div');
        headerInfo.className = 'nur-chat-header-info';

        var avatar = document.createElement('span');
        avatar.className = 'nur-chat-avatar';
        avatar.textContent = (settings.assistant_name || 'S').trim().charAt(0) || 'S';

        var titleWrap = document.createElement('div');
        titleWrap.style.minWidth = '0';
        var titleEl = document.createElement('div');
        titleEl.className = 'nur-chat-title';
        titleEl.textContent = settings.title || 'Support Team';
        var subtitleEl = document.createElement('div');
        subtitleEl.className = 'nur-chat-subtitle';
        subtitleEl.innerHTML = '<span class="nur-chat-dot"></span><span>Online</span>';
        titleWrap.appendChild(titleEl);
        titleWrap.appendChild(subtitleEl);

        headerInfo.appendChild(avatar);
        headerInfo.appendChild(titleWrap);

        var aiToggleBtn = document.createElement('button');
        aiToggleBtn.type = 'button';
        aiToggleBtn.className = 'nur-chat-ai-toggle';
        aiToggleBtn.hidden = true;
        aiToggleBtn.textContent = 'Pause AI';

        var aiChatBtn = document.createElement('button');
        aiChatBtn.type = 'button';
        aiChatBtn.className = 'nur-chat-ai-btn';
        aiChatBtn.hidden = true;
        aiChatBtn.textContent = 'AI';
        aiChatBtn.title = 'Ask AI about live database';

        var closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'nur-chat-close';
        closeBtn.setAttribute('aria-label', 'Close chat');
        closeBtn.innerHTML = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>';

        if (isAdminInbox) {
            header.appendChild(backBtn);
        }
        header.appendChild(headerInfo);
        if (isAdminInbox) {
            header.appendChild(aiChatBtn);
            header.appendChild(aiToggleBtn);
        }
        header.appendChild(closeBtn);

        var inboxEl = document.createElement('div');
        inboxEl.className = 'nur-chat-inbox';
        inboxEl.hidden = true;

        var messagesEl = document.createElement('div');
        messagesEl.className = 'nur-chat-messages';

        var form = document.createElement('form');
        form.className = 'nur-chat-form';
        form.setAttribute('autocomplete', 'off');

        var input = document.createElement('input');
        input.type = 'text';
        input.className = 'nur-chat-input';
        input.placeholder = settings.placeholder || 'এখানে লিখুন...';
        input.maxLength = 2000;
        input.setAttribute('aria-label', 'Message');

        var sendBtn = document.createElement('button');
        sendBtn.type = 'submit';
        sendBtn.className = 'nur-chat-send';
        sendBtn.setAttribute('aria-label', 'Send message');
        sendBtn.innerHTML = '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"></path></svg>';

        form.appendChild(input);
        form.appendChild(sendBtn);

        panel.appendChild(header);
        if (isAdminInbox) {
            panel.appendChild(inboxEl);
        }
        panel.appendChild(messagesEl);
        panel.appendChild(form);

        var toastEl = null;
        if (isAdminInbox) {
            toastEl = document.createElement('button');
            toastEl.type = 'button';
            toastEl.className = 'nur-chat-toast';
            toastEl.hidden = true;
        }

        root.appendChild(panel);
        if (toastEl) {
            root.appendChild(toastEl);
        }
        root.appendChild(launcher);

        function mount() {
            if (document.body) {
                document.body.appendChild(root);
            } else {
                document.addEventListener('DOMContentLoaded', function () {
                    document.body.appendChild(root);
                });
            }
        }
        mount();

        /* ---------- Rendering ---------- */
        function scrollToBottom() {
            messagesEl.scrollTop = messagesEl.scrollHeight;
        }

        function isNearBottom() {
            return (messagesEl.scrollHeight - messagesEl.scrollTop - messagesEl.clientHeight) < 48;
        }

        function messagesSignature() {
            var last = state.messages.length ? state.messages[state.messages.length - 1] : null;
            return state.messages.length + '|' + (last ? (last.id || 0) + '|' + (last.sender || '') + '|' + (last.message || '') : '');
        }

        function appendLinkified(el, text) {
            text = String(text == null ? '' : text);
            if (!text) {
                return;
            }
            var re = /https?:\/\/[^\s<>"'।॥，。、；：！？（）【】「」『』“”‘’]+/gi;
            var last = 0;
            var matched = false;
            var m;
            while ((m = re.exec(text)) !== null) {
                var start = m.index;
                var raw = m[0];
                var url = raw;
                var trail = '';
                while (/[.,;:!?\)\]\}।॥，。、；：！？）】」』”’]$/.test(url)) {
                    var ch = url.slice(-1);
                    if (ch === ')' && (url.match(/\(/g) || []).length >= (url.match(/\)/g) || []).length) {
                        break;
                    }
                    if (ch === ']' && (url.match(/\[/g) || []).length >= (url.match(/\]/g) || []).length) {
                        break;
                    }
                    trail = ch + trail;
                    url = url.slice(0, -1);
                }
                if (url.length <= 8) {
                    continue;
                }
                matched = true;
                if (start > last) {
                    el.appendChild(document.createTextNode(text.slice(last, start)));
                }
                var a = document.createElement('a');
                a.href = url;
                a.textContent = url;
                a.target = '_blank';
                a.rel = 'noopener noreferrer';
                el.appendChild(a);
                if (trail) {
                    el.appendChild(document.createTextNode(trail));
                }
                last = start + raw.length;
            }
            if (!matched) {
                el.appendChild(document.createTextNode(text));
                return;
            }
            if (last < text.length) {
                el.appendChild(document.createTextNode(text.slice(last)));
            }
        }

        function makeBubble(text, cls) {
            var el = document.createElement('div');
            el.className = 'nur-chat-msg ' + cls;
            appendLinkified(el, text);
            return el;
        }

        function render(forceBottom) {
            var keepScroll = !forceBottom && !isNearBottom();
            var prevScrollTop = messagesEl.scrollTop;

            messagesEl.innerHTML = '';

            if (settings.welcome_message) {
                messagesEl.appendChild(makeBubble(settings.welcome_message, 'is-assistant'));
            }

            for (var i = 0; i < state.messages.length; i++) {
                var m = state.messages[i];
                var cls = m.sender === 'visitor' ? 'is-user' : 'is-assistant';
                messagesEl.appendChild(makeBubble(m.message || '', cls));
            }

            if (state.sending) {
                var typing = document.createElement('div');
                typing.className = 'nur-chat-typing';
                typing.innerHTML = '<span></span><span></span><span></span>';
                messagesEl.appendChild(typing);
            }

            state.lastRenderSig = messagesSignature();
            if (keepScroll) {
                messagesEl.scrollTop = prevScrollTop;
            } else {
                scrollToBottom();
            }
        }

        function updateBadge() {
            var count = isAdminInbox ? state.adminUnread : state.unread;
            if (count > 0 && !state.open) {
                badge.textContent = count > 99 ? '99+' : String(count);
                badge.hidden = false;
            } else {
                badge.hidden = true;
            }
        }

        /* ---------- API ---------- */
        function buildQuery(params) {
            var parts = [];
            for (var k in params) {
                if (Object.prototype.hasOwnProperty.call(params, k) && params[k] !== '' && params[k] !== null && params[k] !== undefined) {
                    parts.push(encodeURIComponent(k) + '=' + encodeURIComponent(params[k]));
                }
            }
            return parts.length ? '?' + parts.join('&') : '';
        }

        function fetchMessages() {
            if (isAdminInbox) {
                return Promise.resolve();
            }
            var url;
            if (mode === 'external') {
                url = apiBase + '/messages' + buildQuery({
                    site_key: siteKey,
                    visitor_key: visitorKey
                });
            } else {
                url = apiBase + '/widget/messages' + buildQuery({
                    area: area,
                    visitor_key: visitorKey
                });
            }

            return fetch(url, { method: 'GET', headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (!data || !data.success) {
                        return;
                    }
                    if (data.visitor_key) {
                        visitorKey = data.visitor_key;
                        if (storageKey) { storageSet(storageKey, visitorKey); }
                    }
                    if (data.conversation_id) {
                        state.conversationId = data.conversation_id;
                    }
                    state.messages = Array.isArray(data.messages) ? data.messages : [];

                    if (state.open) {
                        var maxId = 0;
                        for (var i = 0; i < state.messages.length; i++) {
                            var id = parseInt(state.messages[i].id, 10) || 0;
                            if (id > maxId) { maxId = id; }
                        }
                        state.lastSeenAdminId = maxId;
                        state.unread = 0;
                        if (!isAdminInbox && messagesSignature() !== state.lastRenderSig) {
                            render(false);
                        }
                    } else {
                        var count = 0;
                        var newest = state.lastSeenAdminId;
                        for (var j = 0; j < state.messages.length; j++) {
                            var msg = state.messages[j];
                            var mid = parseInt(msg.id, 10) || 0;
                            if (msg.sender !== 'visitor' && mid > state.lastSeenAdminId) {
                                count++;
                            }
                            if (mid > newest) { newest = mid; }
                        }
                        if (count > 0) {
                            state.unread = count;
                        }
                        updateBadge();
                    }
                })
                .catch(function () {});
        }

        function sendMessage(text) {
            if (state.sending) {
                return;
            }
            text = String(text || '').trim();
            if (!text) {
                return;
            }

            state.sending = true;
            sendBtn.disabled = true;
            input.value = '';

            // Optimistic bubble
            state.messages.push({ id: 0, sender: 'visitor', message: text });
            render(true);

            var url, payload;
            if (mode === 'external') {
                url = apiBase + '/send';
                payload = {
                    site_key: siteKey,
                    visitor_key: visitorKey,
                    message: text,
                    name: visitorName,
                    email: visitorEmail,
                    page_url: window.location.href
                };
            } else {
                url = apiBase + '/widget/send';
                payload = {
                    area: area,
                    visitor_key: visitorKey,
                    message: text,
                    page_url: window.location.href
                };
            }

            fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify(payload)
            })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    state.sending = false;
                    sendBtn.disabled = false;
                    if (data && data.success) {
                        if (data.visitor_key) {
                            visitorKey = data.visitor_key;
                            if (storageKey) { storageSet(storageKey, visitorKey); }
                        }
                        if (data.conversation_id) {
                            state.conversationId = data.conversation_id;
                        }
                        state.messages = Array.isArray(data.messages) ? data.messages : state.messages;
                        var maxId = 0;
                        for (var i = 0; i < state.messages.length; i++) {
                            var id = parseInt(state.messages[i].id, 10) || 0;
                            if (id > maxId) { maxId = id; }
                        }
                        state.lastSeenAdminId = maxId;
                        render(true);
                    } else {
                        state.messages.pop();
                        render(true);
                        messagesEl.appendChild(makeBubble((data && data.error) ? data.error : 'মেসেজ পাঠানো যায়নি। অনুগ্রহ করে আবার চেষ্টা করুন।', 'is-error'));
                        scrollToBottom();
                    }
                    input.focus();
                })
                .catch(function () {
                    state.sending = false;
                    sendBtn.disabled = false;
                    state.messages.pop();
                    render(true);
                    messagesEl.appendChild(makeBubble('মেসেজ পাঠানো যায়নি। অনুগ্রহ করে আবার চেষ্টা করুন।', 'is-error'));
                    scrollToBottom();
                });
        }

        /* ---------- Admin support inbox (admin panel widget) ---------- */
        function adminSourceLabel(source) {
            if (source === 'frontend') { return 'Frontend'; }
            if (source === 'user') { return 'User Panel'; }
            if (source === 'external') { return 'External Site'; }
            if (source === 'admin') { return 'Admin Panel'; }
            return source ? source.charAt(0).toUpperCase() + source.slice(1) : 'Chat';
        }

        function adminSupportList() {
            return state.adminConvs.filter(function (cv) {
                return cv.source !== 'admin' && cv.source !== 'admin_ai';
            });
        }

        function updateHeader() {
            if (!isAdminInbox) {
                return;
            }
            if (state.adminView === 'inbox') {
                titleEl.textContent = 'Support Inbox';
                var list = adminSupportList();
                var unread = 0;
                var humans = 0;
                for (var i = 0; i < list.length; i++) {
                    unread += parseInt(list[i].unread_admin, 10) || 0;
                    if (parseInt(list[i].needs_human, 10) === 1) {
                        humans++;
                    }
                }
                subtitleEl.innerHTML = '<span class="nur-chat-dot"></span><span>' + list.length + ' conversation' + (list.length === 1 ? '' : 's') + (humans > 0 ? ' · ' + humans + ' human' : '') + (unread > 0 ? ' · ' + unread + ' unread' : '') + '</span>';
                backBtn.hidden = true;
                aiToggleBtn.hidden = true;
                aiChatBtn.hidden = false;
            } else if (state.adminView === 'thread') {
                var conv = state.adminConv || {};
                titleEl.textContent = conv.visitor_name || 'Visitor';
                var src = adminSourceLabel(conv.source || '');
                var paused = parseInt(conv.ai_paused, 10) === 1;
                var needs = parseInt(conv.needs_human, 10) === 1;
                subtitleEl.innerHTML = '<span class="nur-chat-dot"></span><span>' + src + (paused ? ' · AI paused' : ' · AI active') + (needs ? ' · Human requested' : '') + '</span>';
                backBtn.hidden = false;
                aiToggleBtn.hidden = false;
                aiChatBtn.hidden = true;
                aiToggleBtn.textContent = paused ? 'Resume AI' : 'Pause AI';
                aiToggleBtn.className = 'nur-chat-ai-toggle' + (paused ? ' is-paused' : '');
            } else if (state.adminView === 'ai') {
                titleEl.textContent = 'AI Assistant';
                subtitleEl.innerHTML = '<span class="nur-chat-dot"></span><span>Live database knowledge</span>';
                backBtn.hidden = false;
                aiToggleBtn.hidden = true;
                aiChatBtn.hidden = true;
            }
        }

        function renderAdminInbox() {
            if (!inboxEl) {
                return;
            }
            inboxEl.innerHTML = '';
            var list = adminSupportList();
            var humans = [];
            for (var h = 0; h < list.length; h++) {
                if (parseInt(list[h].needs_human, 10) === 1) {
                    humans.push(list[h]);
                }
            }
            if (humans.length) {
                var banner = document.createElement('button');
                banner.type = 'button';
                banner.className = 'nur-chat-human-banner';
                var dot = document.createElement('span');
                dot.className = 'nur-chat-human-banner-dot';
                var btxt = document.createElement('span');
                btxt.textContent = humans.length + ' visitor' + (humans.length === 1 ? '' : 's') + ' requested human support — tap to open';
                banner.appendChild(dot);
                banner.appendChild(btxt);
                banner.addEventListener('click', function () { openAdminConversation(humans[0].id); });
                inboxEl.appendChild(banner);
            }
            if (!list.length) {
                var empty = document.createElement('div');
                empty.className = 'nur-chat-inbox-empty';
                empty.textContent = 'No conversations yet. New messages from the website and user panel will appear here.';
                inboxEl.appendChild(empty);
                return;
            }
            for (var i = 0; i < list.length; i++) {
                (function (cv) {
                    var btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'nur-chat-inbox-item' + (parseInt(cv.id, 10) === parseInt(state.adminConvId, 10) ? ' is-active' : '') + (parseInt(cv.needs_human, 10) === 1 ? ' needs-human' : '');

                    var top = document.createElement('div');
                    top.className = 'nur-chat-inbox-top';
                    var nameEl = document.createElement('span');
                    nameEl.className = 'nur-chat-inbox-name';
                    nameEl.textContent = cv.visitor_name || 'Visitor';
                    var timeEl = document.createElement('span');
                    timeEl.className = 'nur-chat-inbox-time';
                    timeEl.textContent = cv.last_time || '';
                    top.appendChild(nameEl);
                    top.appendChild(timeEl);

                    var prev = document.createElement('div');
                    prev.className = 'nur-chat-inbox-preview';
                    prev.textContent = cv.last_message || 'No messages yet';

                    var meta = document.createElement('div');
                    meta.className = 'nur-chat-inbox-meta';
                    var src = document.createElement('span');
                    src.className = 'nur-chat-pill ' + (cv.source || 'frontend');
                    src.textContent = adminSourceLabel(cv.source || '');
                    meta.appendChild(src);

                    if (parseInt(cv.needs_human, 10) === 1) {
                        var hb = document.createElement('span');
                        hb.className = 'nur-chat-pill human';
                        hb.textContent = 'Human Requested';
                        meta.appendChild(hb);
                    }
                    if (parseInt(cv.ai_paused, 10) === 1) {
                        var pb = document.createElement('span');
                        pb.className = 'nur-chat-pill paused';
                        pb.textContent = 'AI Paused';
                        meta.appendChild(pb);
                    }
                    var unread = parseInt(cv.unread_admin, 10) || 0;
                    if (unread > 0) {
                        var ub = document.createElement('span');
                        ub.className = 'nur-chat-pill unread';
                        ub.textContent = unread > 99 ? '99+' : String(unread);
                        meta.appendChild(ub);
                    }

                    btn.appendChild(top);
                    btn.appendChild(prev);
                    btn.appendChild(meta);
                    btn.addEventListener('click', function () { openAdminConversation(cv.id); });
                    inboxEl.appendChild(btn);
                })(list[i]);
            }
        }

        function hideHumanToast() {
            if (state.toastTimer) {
                clearTimeout(state.toastTimer);
                state.toastTimer = null;
            }
            if (toastEl) {
                toastEl.hidden = true;
            }
        }

        function showHumanToast(cv) {
            if (!toastEl || state.open) {
                return;
            }
            var name = cv.visitor_name || 'Visitor';
            var preview = String(cv.handover_summary || cv.last_message || 'Click to open and reply').slice(0, 120);
            toastEl.innerHTML = '';
            var icon = document.createElement('span');
            icon.className = 'nur-chat-toast-icon';
            icon.textContent = '\uD83D\uDD14';
            var body = document.createElement('span');
            body.className = 'nur-chat-toast-body';
            var strong = document.createElement('strong');
            strong.textContent = name + ' requested human support';
            var small = document.createElement('span');
            small.textContent = preview;
            body.appendChild(strong);
            body.appendChild(small);
            toastEl.appendChild(icon);
            toastEl.appendChild(body);
            toastEl.hidden = false;
            toastEl.onclick = function () {
                hideHumanToast();
                openPanel();
                openAdminConversation(cv.id);
            };
            if (state.toastTimer) {
                clearTimeout(state.toastTimer);
            }
            state.toastTimer = setTimeout(hideHumanToast, 12000);
            try {
                if ('Notification' in window && window.Notification.permission === 'granted') {
                    new window.Notification(name + ' requested human support', { body: preview });
                }
            } catch (e) {}
        }

        function fetchAdminConversations() {
            if (!isAdminInbox) {
                return Promise.resolve();
            }
            return fetch(apiBase + '/admin/conversations', {
                method: 'GET',
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (!data || !data.success || !Array.isArray(data.conversations)) {
                        return;
                    }
                    state.adminConvs = data.conversations;
                    var unread = 0;
                    var activeHuman = {};
                    for (var i = 0; i < state.adminConvs.length; i++) {
                        var cv = state.adminConvs[i];
                        if (cv.source === 'admin' || cv.source === 'admin_ai') {
                            continue;
                        }
                        unread += parseInt(cv.unread_admin, 10) || 0;
                        if (parseInt(cv.needs_human, 10) === 1) {
                            var hid = parseInt(cv.id, 10) || 0;
                            activeHuman[hid] = true;
                            if (!state.humanNotified[hid]) {
                                state.humanNotified[hid] = true;
                                showHumanToast(cv);
                            }
                        }
                    }
                    for (var key in state.humanNotified) {
                        if (Object.prototype.hasOwnProperty.call(state.humanNotified, key) && !activeHuman[key]) {
                            delete state.humanNotified[key];
                        }
                    }
                    state.adminUnread = unread;

                    if (state.adminConvId) {
                        for (var j = 0; j < state.adminConvs.length; j++) {
                            if (parseInt(state.adminConvs[j].id, 10) === parseInt(state.adminConvId, 10)) {
                                state.adminConv = state.adminConvs[j];
                                break;
                            }
                        }
                    }

                    if (state.adminView === 'inbox') {
                        renderAdminInbox();
                    }
                    updateHeader();
                    updateBadge();
                })
                .catch(function () {});
        }

        function renderAdminThread(forceBottom) {
            var keepScroll = !forceBottom && !isNearBottom();
            var prevScrollTop = messagesEl.scrollTop;

            messagesEl.innerHTML = '';
            if (!state.adminMessages.length) {
                var empty = document.createElement('div');
                empty.className = 'nur-chat-inbox-empty';
                empty.textContent = 'No messages in this conversation yet.';
                messagesEl.appendChild(empty);
                return;
            }
            for (var i = 0; i < state.adminMessages.length; i++) {
                var m = state.adminMessages[i];
                var cls = m.sender === 'admin' ? 'is-user' : 'is-assistant';
                messagesEl.appendChild(makeBubble(m.message || '', cls));
            }
            if (keepScroll) {
                messagesEl.scrollTop = prevScrollTop;
            } else {
                scrollToBottom();
            }
        }

        function fetchAdminThread(reset) {
            if (!state.adminConvId) {
                return Promise.resolve();
            }
            var afterId = reset ? 0 : state.adminLastId;
            return fetch(apiBase + '/admin/messages?conversation_id=' + encodeURIComponent(state.adminConvId) + '&after_id=' + encodeURIComponent(afterId), {
                method: 'GET',
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (!data || !data.success) {
                        return;
                    }
                    if (data.conversation) {
                        state.adminConv = data.conversation;
                    }
                    var msgs = Array.isArray(data.messages) ? data.messages : [];
                    if (reset) {
                        state.adminMessages = msgs;
                        var maxId = 0;
                        for (var i = 0; i < msgs.length; i++) {
                            var id = parseInt(msgs[i].id, 10) || 0;
                            if (id > maxId) { maxId = id; }
                        }
                        state.adminLastId = maxId;
                    } else if (msgs.length > 0) {
                        for (var j = 0; j < msgs.length; j++) {
                            state.adminMessages.push(msgs[j]);
                            var mid = parseInt(msgs[j].id, 10) || 0;
                            if (mid > state.adminLastId) { state.adminLastId = mid; }
                        }
                    }
                    if (state.adminView === 'thread') {
                        if (reset) {
                            renderAdminThread(true);
                        } else if (msgs.length > 0) {
                            renderAdminThread(false);
                        }
                        updateHeader();
                    }
                })
                .catch(function () {});
        }

        function openAdminConversation(id) {
            state.adminConvId = parseInt(id, 10) || 0;
            state.adminLastId = 0;
            state.adminMessages = [];
            state.adminConv = null;
            for (var i = 0; i < state.adminConvs.length; i++) {
                if (parseInt(state.adminConvs[i].id, 10) === state.adminConvId) {
                    state.adminConv = state.adminConvs[i];
                    break;
                }
            }
            state.adminView = 'thread';
            inboxEl.hidden = true;
            messagesEl.hidden = false;
            form.hidden = false;
            input.placeholder = 'Type your reply...';
            renderAdminThread(true);
            updateHeader();
            setPolling();
            fetchAdminThread(true);
            setTimeout(function () { input.focus(); }, 60);
        }

        function sendAdminReply(text) {
            if (state.adminSending || !state.adminConvId) {
                return;
            }
            text = String(text || '').trim();
            if (!text) {
                return;
            }
            state.adminSending = true;
            sendBtn.disabled = true;
            input.value = '';

            fetch(apiBase + '/admin/reply', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify({ conversation_id: state.adminConvId, message: text })
            })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    state.adminSending = false;
                    sendBtn.disabled = false;
                    if (data && data.success) {
                        state.adminMessages = Array.isArray(data.messages) ? data.messages : state.adminMessages;
                        var maxId = 0;
                        for (var i = 0; i < state.adminMessages.length; i++) {
                            var id = parseInt(state.adminMessages[i].id, 10) || 0;
                            if (id > maxId) { maxId = id; }
                        }
                        state.adminLastId = maxId;
                        if (state.adminConv) {
                            state.adminConv.ai_paused = 1;
                            state.adminConv.needs_human = 0;
                        }
                        renderAdminThread(true);
                        updateHeader();
                        fetchAdminConversations();
                    } else {
                        input.value = text;
                        messagesEl.appendChild(makeBubble((data && data.error) ? data.error : 'Could not send reply.', 'is-error'));
                        scrollToBottom();
                    }
                    input.focus();
                })
                .catch(function () {
                    state.adminSending = false;
                    sendBtn.disabled = false;
                    input.value = text;
                    messagesEl.appendChild(makeBubble('Could not send reply. Please try again.', 'is-error'));
                    scrollToBottom();
                });
        }

        function toggleAdminAi() {
            if (!state.adminConvId || !state.adminConv) {
                return;
            }
            var paused = parseInt(state.adminConv.ai_paused, 10) === 1;
            var next = paused ? 0 : 1;
            aiToggleBtn.disabled = true;
            fetch(apiBase + '/admin/ai-toggle', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify({ conversation_id: state.adminConvId, ai_paused: next })
            })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    aiToggleBtn.disabled = false;
                    if (data && data.success) {
                        state.adminConv.ai_paused = next;
                        state.adminConv.needs_human = 0;
                        updateHeader();
                        fetchAdminConversations();
                    }
                })
                .catch(function () { aiToggleBtn.disabled = false; });
        }

        function renderAdminAi() {
            messagesEl.innerHTML = '';
            if (!state.adminAiMessages.length && !state.adminAiSending) {
                var empty = document.createElement('div');
                empty.className = 'nur-chat-inbox-empty';
                empty.textContent = 'Ask AI anything about your live database — orders, services, tools, SaaS, users and more.';
                messagesEl.appendChild(empty);
                return;
            }
            for (var i = 0; i < state.adminAiMessages.length; i++) {
                var m = state.adminAiMessages[i];
                var cls = m.isError ? 'is-error' : (m.sender === 'visitor' ? 'is-user' : 'is-assistant');
                messagesEl.appendChild(makeBubble(m.message || '', cls));
            }
            if (state.adminAiSending) {
                var typing = document.createElement('div');
                typing.className = 'nur-chat-typing';
                typing.innerHTML = '<span></span><span></span><span></span>';
                messagesEl.appendChild(typing);
            }
            scrollToBottom();
        }

        function fetchAdminAiHistory() {
            if (state.adminAiLoaded) {
                return Promise.resolve();
            }
            state.adminAiLoaded = true;
            return fetch(apiBase + '/admin/ai-chat', {
                method: 'GET',
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data && data.success) {
                        state.adminAiMessages = Array.isArray(data.messages) ? data.messages : [];
                        if (state.adminView === 'ai') {
                            renderAdminAi();
                        }
                    }
                })
                .catch(function () { state.adminAiLoaded = false; });
        }

        function openAdminAi() {
            state.adminView = 'ai';
            inboxEl.hidden = true;
            messagesEl.hidden = false;
            form.hidden = false;
            input.placeholder = 'Ask AI about orders, services, database...';
            renderAdminAi();
            updateHeader();
            setPolling();
            fetchAdminAiHistory();
            setTimeout(function () { input.focus(); }, 60);
        }

        function sendAdminAi(text) {
            if (state.adminAiSending) {
                return;
            }
            text = String(text || '').trim();
            if (!text) {
                return;
            }
            state.adminAiSending = true;
            sendBtn.disabled = true;
            input.value = '';
            state.adminAiMessages.push({ id: 0, sender: 'visitor', message: text });
            renderAdminAi();
            fetch(apiBase + '/admin/ai-chat', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify({ message: text })
            })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    state.adminAiSending = false;
                    sendBtn.disabled = false;
                    if (data && data.success) {
                        state.adminAiMessages = Array.isArray(data.messages) ? data.messages : state.adminAiMessages;
                    } else {
                        if (data && Array.isArray(data.messages) && data.messages.length) {
                            state.adminAiMessages = data.messages;
                        }
                        state.adminAiMessages.push({ id: 0, sender: 'admin', message: (data && data.error) ? data.error : 'Could not get an AI reply.', isError: true });
                    }
                    if (state.adminView === 'ai') {
                        renderAdminAi();
                    }
                    input.focus();
                })
                .catch(function () {
                    state.adminAiSending = false;
                    sendBtn.disabled = false;
                    state.adminAiMessages.push({ id: 0, sender: 'admin', message: 'Could not reach the AI service. Please try again.', isError: true });
                    if (state.adminView === 'ai') {
                        renderAdminAi();
                    }
                    input.focus();
                });
        }

        function setAdminView(view) {
            state.adminView = view;
            if (view === 'inbox') {
                inboxEl.hidden = false;
                messagesEl.hidden = true;
                form.hidden = true;
                renderAdminInbox();
                fetchAdminConversations();
            } else if (view === 'thread') {
                inboxEl.hidden = true;
                messagesEl.hidden = false;
                form.hidden = false;
                input.placeholder = 'Type your reply...';
                renderAdminThread(true);
            } else if (view === 'ai') {
                inboxEl.hidden = true;
                messagesEl.hidden = false;
                form.hidden = false;
                input.placeholder = 'Ask AI about orders, services, database...';
                renderAdminAi();
                fetchAdminAiHistory();
            }
            updateHeader();
            setPolling();
        }

        /* ---------- Polling ---------- */
        function setPolling() {
            if (state.pollTimer) {
                clearInterval(state.pollTimer);
                state.pollTimer = null;
            }
            if (isAdminInbox) {
                if (!state.open) {
                    state.pollTimer = setInterval(fetchAdminConversations, 15000);
                } else if (state.adminView === 'inbox') {
                    state.pollTimer = setInterval(fetchAdminConversations, 5000);
                } else if (state.adminView === 'thread') {
                    var tick = 0;
                    state.pollTimer = setInterval(function () {
                        fetchAdminThread(false);
                        tick++;
                        if (tick % 3 === 0) {
                            fetchAdminConversations();
                        }
                    }, 4000);
                }
                return;
            }
            if (state.open) {
                state.pollTimer = setInterval(fetchMessages, 4000);
            } else {
                state.pollTimer = setInterval(fetchMessages, 20000);
            }
        }

        function openPanel() {
            state.open = true;
            state.unread = 0;
            hideHumanToast();
            updateBadge();
            panel.hidden = false;
            launcher.hidden = true;
            if (isAdminInbox) {
                setAdminView('inbox');
                setTimeout(function () { input.focus(); }, 60);
                return;
            }
            render(true);
            fetchMessages();
            setPolling();
            setTimeout(function () { input.focus(); }, 60);
        }

        function closePanel() {
            state.open = false;
            panel.hidden = true;
            launcher.hidden = false;
            setPolling();
            if (isAdminInbox) {
                fetchAdminConversations();
            } else {
                fetchMessages();
            }
        }

        /* ---------- Events ---------- */
        launcher.addEventListener('click', openPanel);
        closeBtn.addEventListener('click', closePanel);

        if (isAdminInbox) {
            backBtn.addEventListener('click', function () {
                setAdminView('inbox');
            });
            aiChatBtn.addEventListener('click', openAdminAi);
            aiToggleBtn.addEventListener('click', toggleAdminAi);
        }

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (isAdminInbox && state.adminView === 'thread') {
                sendAdminReply(input.value);
            } else if (isAdminInbox && state.adminView === 'ai') {
                sendAdminAi(input.value);
            } else if (isAdminInbox && state.adminView === 'inbox') {
                return;
            } else {
                sendMessage(input.value);
            }
        });

        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                if (isAdminInbox && state.adminView === 'thread') {
                    sendAdminReply(input.value);
                } else if (isAdminInbox && state.adminView === 'ai') {
                    sendAdminAi(input.value);
                } else if (isAdminInbox && state.adminView === 'inbox') {
                    return;
                } else {
                    sendMessage(input.value);
                }
            }
        });

        // Initial render + fetch (shows welcome bubble immediately when opened)
        if (isAdminInbox) {
            inboxEl.hidden = false;
            messagesEl.hidden = true;
            form.hidden = true;
            state.adminView = 'inbox';
            renderAdminInbox();
            updateHeader();
            fetchAdminConversations();
            setPolling();
        } else {
            render(true);
            fetchMessages();
            setPolling();
        }
    }

    cfgReady.then(function (readyCfg) {
        if (readyCfg) {
            init(readyCfg);
        }
    });
})();
