/* Font Awesome icon picker for Services & Categories admin forms.
   Click any .svc-icon-preview box to open the picker and choose an icon. */
(function () {
    'use strict';

    var ICONS = [
        'fa-briefcase', 'fa-briefcase-medical', 'fa-building', 'fa-building-columns', 'fa-building-user', 'fa-city',
        'fa-store', 'fa-shop', 'fa-warehouse', 'fa-industry', 'fa-landmark', 'fa-hotel', 'fa-house', 'fa-house-laptop',
        'fa-house-user', 'fa-chart-line', 'fa-chart-pie', 'fa-chart-column', 'fa-chart-bar', 'fa-chart-area',
        'fa-chart-simple', 'fa-bullseye', 'fa-arrow-trend-up', 'fa-arrow-trend-down', 'fa-handshake',
        'fa-handshake-simple', 'fa-users', 'fa-user-group', 'fa-user-tie', 'fa-user-gear', 'fa-user-shield',
        'fa-user-lock', 'fa-user-check', 'fa-user-plus', 'fa-user-pen', 'fa-user-graduate', 'fa-user-doctor',
        'fa-user-astronaut', 'fa-user-secret', 'fa-id-card', 'fa-id-badge', 'fa-address-card', 'fa-people-group',
        'fa-people-arrows', 'fa-person-chalkboard', 'fa-person-digging', 'fa-file-contract', 'fa-file-signature',
        'fa-file-invoice', 'fa-file-invoice-dollar', 'fa-file-lines', 'fa-file-code', 'fa-file-image', 'fa-file-video',
        'fa-file-audio', 'fa-file-pdf', 'fa-file-excel', 'fa-file-powerpoint', 'fa-file-word', 'fa-file-zipper',
        'fa-file-shield', 'fa-file-pen', 'fa-folder-open', 'fa-folder-plus', 'fa-folder-tree', 'fa-clipboard',
        'fa-clipboard-list', 'fa-clipboard-check', 'fa-clipboard-question', 'fa-calculator', 'fa-coins',
        'fa-money-bill', 'fa-money-bill-wave', 'fa-money-bill-transfer', 'fa-money-check', 'fa-money-check-dollar',
        'fa-credit-card', 'fa-wallet', 'fa-piggy-bank', 'fa-receipt', 'fa-scale-balanced', 'fa-gavel', 'fa-stamp',
        'fa-sitemap', 'fa-diagram-project', 'fa-network-wired', 'fa-layer-group', 'fa-layers', 'fa-box',
        'fa-boxes-stacked', 'fa-box-open', 'fa-truck-fast', 'fa-truck', 'fa-dolly', 'fa-cart-shopping',
        'fa-basket-shopping', 'fa-bag-shopping', 'fa-tags', 'fa-tag', 'fa-percent', 'fa-barcode', 'fa-qrcode',
        'fa-signal', 'fa-wifi', 'fa-tower-cell', 'fa-tower-broadcast', 'fa-satellite-dish', 'fa-satellite',
        'fa-globe', 'fa-earth-americas', 'fa-earth-africa', 'fa-earth-asia', 'fa-earth-europe', 'fa-map',
        'fa-map-location-dot', 'fa-map-pin', 'fa-location-dot', 'fa-location-arrow', 'fa-location-crosshairs',
        'fa-route', 'fa-road', 'fa-compass', 'fa-anchor', 'fa-ship', 'fa-plane', 'fa-plane-departure',
        'fa-plane-arrival', 'fa-helicopter', 'fa-rocket', 'fa-shuttle-space', 'fa-car', 'fa-taxi', 'fa-bus',
        'fa-train', 'fa-motorcycle', 'fa-bicycle', 'fa-plug', 'fa-plug-circle-bolt', 'fa-bolt', 'fa-bolt-lightning',
        'fa-battery-full', 'fa-battery-half', 'fa-solar-panel', 'fa-wind', 'fa-water', 'fa-fire',
        'fa-fire-flame-curved', 'fa-fire-flame-simple', 'fa-droplet', 'fa-leaf', 'fa-seedling', 'fa-tree',
        'fa-recycle', 'fa-sun', 'fa-moon', 'fa-cloud', 'fa-cloud-arrow-up', 'fa-cloud-arrow-down', 'fa-cloud-sun',
        'fa-server', 'fa-database', 'fa-hard-drive', 'fa-microchip', 'fa-memory', 'fa-laptop', 'fa-laptop-code',
        'fa-desktop', 'fa-display', 'fa-mobile-screen', 'fa-mobile-screen-button', 'fa-tablet-screen-button',
        'fa-tablet-button', 'fa-keyboard', 'fa-computer-mouse', 'fa-headset', 'fa-headphones', 'fa-volume-high',
        'fa-microphone', 'fa-microphone-lines', 'fa-camera', 'fa-camera-retro', 'fa-video', 'fa-film',
        'fa-clapperboard', 'fa-photo-film', 'fa-image', 'fa-images', 'fa-palette', 'fa-paintbrush',
        'fa-paint-roller', 'fa-brush', 'fa-swatchbook', 'fa-pen-nib', 'fa-pen-ruler', 'fa-pen-to-square', 'fa-pen',
        'fa-pencil', 'fa-marker', 'fa-highlighter', 'fa-eraser', 'fa-ruler', 'fa-ruler-combined', 'fa-scissors',
        'fa-crop-simple', 'fa-shapes', 'fa-vector-square', 'fa-bezier-curve', 'fa-wand-magic-sparkles',
        'fa-wand-magic', 'fa-sparkles', 'fa-star', 'fa-star-half-stroke', 'fa-heart', 'fa-thumbs-up',
        'fa-thumbs-down', 'fa-face-smile', 'fa-face-grin-stars', 'fa-face-laugh', 'fa-award', 'fa-trophy',
        'fa-medal', 'fa-crown', 'fa-gem', 'fa-ribbon', 'fa-certificate', 'fa-circle-check', 'fa-circle-xmark',
        'fa-circle-exclamation', 'fa-circle-info', 'fa-circle-question', 'fa-circle-plus', 'fa-circle-minus',
        'fa-circle-play', 'fa-circle-pause', 'fa-circle-stop', 'fa-circle-arrow-right', 'fa-circle-arrow-left',
        'fa-circle-arrow-up', 'fa-circle-arrow-down', 'fa-arrow-right', 'fa-arrow-left', 'fa-arrow-up',
        'fa-arrow-down', 'fa-arrow-up-right-from-square', 'fa-arrow-right-to-bracket', 'fa-arrow-right-from-bracket',
        'fa-arrows-rotate', 'fa-arrows-left-right', 'fa-arrows-up-down', 'fa-arrows-maximize', 'fa-arrows-minimize',
        'fa-expand', 'fa-compress', 'fa-plus', 'fa-minus', 'fa-xmark', 'fa-check', 'fa-check-double', 'fa-ban',
        'fa-trash', 'fa-trash-can', 'fa-trash-can-arrow-up', 'fa-rotate', 'fa-rotate-left', 'fa-rotate-right',
        'fa-undo', 'fa-redo', 'fa-share', 'fa-share-nodes', 'fa-share-from-square', 'fa-link', 'fa-link-slash',
        'fa-paperclip', 'fa-at', 'fa-hashtag', 'fa-quote-left', 'fa-quote-right', 'fa-comment', 'fa-comments',
        'fa-comment-dots', 'fa-message', 'fa-envelope', 'fa-envelope-open', 'fa-envelope-open-text', 'fa-inbox',
        'fa-paper-plane', 'fa-bell', 'fa-bell-slash', 'fa-bookmark', 'fa-flag', 'fa-calendar', 'fa-calendar-days',
        'fa-calendar-check', 'fa-calendar-plus', 'fa-clock', 'fa-stopwatch', 'fa-hourglass', 'fa-hourglass-half',
        'fa-timer', 'fa-history', 'fa-list', 'fa-list-check', 'fa-list-ul', 'fa-list-ol', 'fa-table',
        'fa-table-cells', 'fa-table-columns', 'fa-table-list', 'fa-grip', 'fa-bars', 'fa-bars-progress', 'fa-sliders',
        'fa-filter', 'fa-magnifying-glass', 'fa-magnifying-glass-chart', 'fa-eye', 'fa-eye-slash', 'fa-eye-dropper',
        'fa-lock', 'fa-lock-open', 'fa-key', 'fa-shield', 'fa-shield-halved', 'fa-shield-virus', 'fa-shield-heart',
        'fa-fingerprint', 'fa-bug', 'fa-bug-slash', 'fa-spider', 'fa-virus', 'fa-virus-slash', 'fa-mask-face',
        'fa-skull-crossbones', 'fa-code', 'fa-code-branch', 'fa-code-compare', 'fa-code-merge',
        'fa-code-pull-request', 'fa-terminal', 'fa-robot', 'fa-brain', 'fa-atom', 'fa-dna', 'fa-flask', 'fa-vial',
        'fa-microscope', 'fa-telescope', 'fa-magnet', 'fa-gears', 'fa-gear', 'fa-screwdriver-wrench',
        'fa-screwdriver', 'fa-wrench', 'fa-hammer', 'fa-toolbox', 'fa-broom', 'fa-spray-can', 'fa-bullhorn',
        'fa-newspaper', 'fa-book', 'fa-book-open', 'fa-book-bookmark', 'fa-graduation-cap', 'fa-school',
        'fa-chalkboard', 'fa-chalkboard-user', 'fa-lightbulb', 'fa-signature', 'fa-copy', 'fa-clone', 'fa-paste',
        'fa-cut', 'fa-object-group', 'fa-object-ungroup', 'fa-music', 'fa-podcast', 'fa-radio', 'fa-tv',
        'fa-video-slash', 'fa-hand-holding-heart', 'fa-hands-holding', 'fa-hands', 'fa-hand-holding-dollar',
        'fa-hand-holding', 'fa-hand-pointer', 'fa-hand', 'fa-user', 'fa-person', 'fa-person-walking',
        'fa-person-running', 'fa-person-biking', 'fa-person-swimming', 'fa-users-gear', 'fa-user-slash',
        'fa-user-xmark', 'fa-user-minus', 'fa-user-clock', 'fa-user-large', 'fa-contact-card', 'fa-contact-book',
        'fa-passport', 'fa-sd-card', 'fa-sim-card', 'fa-head-side-virus', 'fa-laptop-medical', 'fa-heart-pulse',
        'fa-stethoscope', 'fa-pills', 'fa-syringe', 'fa-bed', 'fa-utensils', 'fa-mug-hot', 'fa-coffee',
        'fa-pizza-slice', 'fa-burger', 'fa-apple-whole', 'fa-carrot', 'fa-bowl-food', 'fa-champagne-glasses',
        'fa-wine-glass', 'fa-glass-water', 'fa-bottle-water', 'fa-ice-cream', 'fa-cake-candles', 'fa-gift',
        'fa-box-tissue', 'fa-baby', 'fa-dog', 'fa-cat', 'fa-paw', 'fa-fish', 'fa-dove', 'fa-crow', 'fa-hippo',
        'fa-otter', 'fa-frog', 'fa-meteor'
    ];

    var overlay = null;
    var grid = null;
    var searchInput = null;
    var emptyMsg = null;
    var activeInput = null;
    var activePreview = null;

    function normalizeClass(val) {
        val = String(val || '').trim();
        if (val === '') { return 'fas fa-briefcase'; }
        if (val.indexOf('fas ') === -1 && val.indexOf('fab ') === -1 && val.indexOf('far ') === -1) {
            val = 'fas ' + val;
        }
        return val;
    }

    function baseIconName(val) {
        return String(val || '').trim().replace(/^(fas|fab|far)\s+/, '');
    }

    function buildModal() {
        overlay = document.createElement('div');
        overlay.className = 'svc-icon-modal-overlay';
        overlay.setAttribute('role', 'dialog');
        overlay.setAttribute('aria-modal', 'true');

        var modal = document.createElement('div');
        modal.className = 'svc-icon-modal';

        var head = document.createElement('div');
        head.className = 'svc-icon-modal-head';
        var title = document.createElement('h2');
        title.innerHTML = '<i class="fas fa-icons"></i> Select Icon';
        head.appendChild(title);
        var closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'svc-icon-modal-close';
        closeBtn.setAttribute('title', 'Close');
        closeBtn.innerHTML = '<i class="fas fa-xmark"></i>';
        closeBtn.addEventListener('click', closePicker);
        head.appendChild(closeBtn);
        modal.appendChild(head);

        var body = document.createElement('div');
        body.className = 'svc-icon-modal-body';

        searchInput = document.createElement('input');
        searchInput.type = 'text';
        searchInput.className = 'svc-icon-search';
        searchInput.placeholder = 'Search icons... (e.g. code, chart, shield)';
        searchInput.setAttribute('autocomplete', 'off');
        searchInput.addEventListener('input', renderGrid);
        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                var first = grid.querySelector('.svc-icon-item');
                if (first) { first.click(); }
            }
        });
        body.appendChild(searchInput);

        grid = document.createElement('div');
        grid.className = 'svc-icon-grid';
        body.appendChild(grid);

        emptyMsg = document.createElement('div');
        emptyMsg.className = 'svc-icon-empty';
        emptyMsg.textContent = 'No icons match your search.';
        emptyMsg.style.display = 'none';
        body.appendChild(emptyMsg);

        modal.appendChild(body);
        overlay.appendChild(modal);
        document.body.appendChild(overlay);

        overlay.addEventListener('click', function (e) {
            if (e.target === overlay) { closePicker(); }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && overlay && overlay.classList.contains('is-open')) {
                e.preventDefault();
                e.stopPropagation();
                closePicker();
            }
        }, true);
    }

    function renderGrid() {
        if (!grid) { return; }
        var q = searchInput ? searchInput.value.trim().toLowerCase() : '';
        var selected = baseIconName(activeInput ? activeInput.value : '');
        grid.innerHTML = '';
        var count = 0;
        for (var i = 0; i < ICONS.length; i++) {
            var icon = ICONS[i];
            var shortName = icon.replace(/^fa-/, '');
            if (q !== '' && shortName.toLowerCase().indexOf(q) === -1) { continue; }
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'svc-icon-item' + (icon === selected ? ' is-selected' : '');
            btn.setAttribute('data-icon', icon);
            btn.setAttribute('title', icon);
            var ic = document.createElement('i');
            ic.className = 'fas ' + icon;
            btn.appendChild(ic);
            var label = document.createElement('span');
            label.textContent = shortName;
            btn.appendChild(label);
            btn.addEventListener('click', function (iconName) {
                return function () { chooseIcon(iconName); };
            }(icon));
            grid.appendChild(btn);
            count++;
        }
        if (emptyMsg) {
            emptyMsg.style.display = count ? 'none' : 'block';
        }
    }

    function chooseIcon(icon) {
        if (activeInput) {
            activeInput.value = icon;
            activeInput.dispatchEvent(new Event('input', { bubbles: true }));
        }
        if (activePreview) {
            var iEl = activePreview.querySelector('i');
            if (iEl) { iEl.className = normalizeClass(icon); }
        }
        closePicker();
    }

    function openPicker(input, preview) {
        if (!overlay) { buildModal(); }
        activeInput = input;
        activePreview = preview;
        if (searchInput) { searchInput.value = ''; }
        renderGrid();
        overlay.classList.add('is-open');
        document.body.style.overflow = 'hidden';
        if (searchInput) {
            setTimeout(function () { searchInput.focus(); }, 30);
        }
    }

    function closePicker() {
        if (!overlay) { return; }
        overlay.classList.remove('is-open');
        // Restore scroll lock only if a parent modal is still open
        if (!document.querySelector('.svc-modal-overlay.is-open')) {
            document.body.style.overflow = '';
        }
    }

    function init() {
        var previews = document.querySelectorAll('[data-icon-picker]');
        for (var i = 0; i < previews.length; i++) {
            (function (preview) {
                var inputId = preview.getAttribute('data-icon-input');
                var input = inputId ? document.getElementById(inputId) : null;
                if (!input) { return; }
                preview.addEventListener('click', function () {
                    openPicker(input, preview);
                });
            })(previews[i]);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
