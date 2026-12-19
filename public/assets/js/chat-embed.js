/* NUR Chat — one-line embed script for external websites
 *
 * Usage:
 * <script src="https://your-domain.com/assets/js/chat-embed.js"
 *         data-site-key="nur_chat_xxxxxxxx"
 *         data-api-base="https://your-domain.com/api/chat"></script>
 */
(function () {
    'use strict';

    if (window.__nurChatEmbedLoaded) {
        return;
    }
    window.__nurChatEmbedLoaded = true;

    var script = document.currentScript || (function () {
        var scripts = document.getElementsByTagName('script');
        for (var i = scripts.length - 1; i >= 0; i--) {
            if (scripts[i].src && scripts[i].src.indexOf('chat-embed.js') !== -1) {
                return scripts[i];
            }
        }
        return null;
    })();

    if (!script) {
        return;
    }

    var siteKey = script.getAttribute('data-site-key') || '';
    if (!siteKey) {
        return;
    }

    var scriptUrl = script.src;
    var assetsBase = scriptUrl.replace(/\/assets\/js\/chat-embed\.js(\?.*)?$/i, '');
    var apiBase = script.getAttribute('data-api-base') || (assetsBase + '/api/chat');
    apiBase = String(apiBase).replace(/\/+$/, '');

    // Inject widget CSS
    if (!document.getElementById('nur-chat-widget-css')) {
        var link = document.createElement('link');
        link.id = 'nur-chat-widget-css';
        link.rel = 'stylesheet';
        link.href = assetsBase + '/assets/css/chat-widget.css';
        (document.head || document.documentElement).appendChild(link);
    }

    window.NurChatConfig = {
        mode: 'external',
        apiBase: apiBase,
        siteKey: siteKey
    };

    // Load the shared widget script
    if (!document.getElementById('nur-chat-widget-js')) {
        var js = document.createElement('script');
        js.id = 'nur-chat-widget-js';
        js.src = assetsBase + '/assets/js/chat-widget.js';
        js.async = true;
        (document.head || document.documentElement).appendChild(js);
    }
})();
