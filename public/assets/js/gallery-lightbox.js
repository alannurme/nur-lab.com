(function () {
    'use strict';

    function init() {
        var grids = document.querySelectorAll('.svc-gallery-grid, .up-gallery-grid');
        if (!grids.length) {
            return;
        }

        var overlay = document.getElementById('galleryLightbox');
        if (!overlay) {
            overlay = document.createElement('div');
            overlay.id = 'galleryLightbox';
            overlay.className = 'glb-overlay';
            overlay.setAttribute('role', 'dialog');
            overlay.setAttribute('aria-modal', 'true');
            overlay.setAttribute('aria-label', 'Gallery image viewer');
            overlay.setAttribute('aria-hidden', 'true');
            overlay.innerHTML =
                '<button type="button" class="glb-close" aria-label="Close gallery">&times;</button>' +
                '<button type="button" class="glb-nav glb-prev" aria-label="Previous image"><i class="fas fa-chevron-left"></i></button>' +
                '<button type="button" class="glb-nav glb-next" aria-label="Next image"><i class="fas fa-chevron-right"></i></button>' +
                '<div class="glb-stage"><img class="glb-img" src="" alt=""></div>' +
                '<div class="glb-counter" aria-live="polite"></div>';
            document.body.appendChild(overlay);
        }

        var imgEl = overlay.querySelector('.glb-img');
        var counterEl = overlay.querySelector('.glb-counter');
        var btnClose = overlay.querySelector('.glb-close');
        var btnPrev = overlay.querySelector('.glb-prev');
        var btnNext = overlay.querySelector('.glb-next');
        var stage = overlay.querySelector('.glb-stage');

        var items = [];
        var current = 0;
        var lastFocus = null;
        var touchStartX = null;

        function render() {
            if (!items.length) {
                return;
            }
            var item = items[current];
            imgEl.src = item.src;
            imgEl.alt = item.alt || 'Gallery image';
            counterEl.textContent = (current + 1) + ' / ' + items.length;
            overlay.classList.toggle('glb-single', items.length <= 1);

            if (items.length > 1) {
                var nextItem = items[(current + 1) % items.length];
                var prevItem = items[(current - 1 + items.length) % items.length];
                [nextItem, prevItem].forEach(function (it) {
                    var pre = new Image();
                    pre.src = it.src;
                });
            }
        }

        function open(index) {
            current = index;
            lastFocus = document.activeElement;
            render();
            overlay.classList.add('glb-open');
            overlay.removeAttribute('aria-hidden');
            document.body.style.overflow = 'hidden';
            if (btnClose && typeof btnClose.focus === 'function') {
                btnClose.focus();
            }
        }

        function close() {
            overlay.classList.remove('glb-open');
            overlay.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
            if (lastFocus && typeof lastFocus.focus === 'function') {
                try { lastFocus.focus(); } catch (e) {}
            }
        }

        function next() {
            if (items.length < 2) {
                return;
            }
            current = (current + 1) % items.length;
            render();
        }

        function prev() {
            if (items.length < 2) {
                return;
            }
            current = (current - 1 + items.length) % items.length;
            render();
        }

        grids.forEach(function (grid) {
            var links = Array.prototype.slice.call(grid.querySelectorAll('a')).filter(function (a) {
                return a.getAttribute('href') && a.querySelector('img');
            });
            if (!links.length) {
                return;
            }

            var groupItems = links.map(function (a) {
                var img = a.querySelector('img');
                return {
                    src: a.getAttribute('href'),
                    alt: img ? (img.getAttribute('alt') || '') : ''
                };
            });

            links.forEach(function (a, idx) {
                a.setAttribute('data-gallery-index', String(idx));
                a.addEventListener('click', function (e) {
                    e.preventDefault();
                    items = groupItems;
                    open(idx);
                });
            });
        });

        btnClose.addEventListener('click', close);
        btnPrev.addEventListener('click', function (e) {
            e.stopPropagation();
            prev();
        });
        btnNext.addEventListener('click', function (e) {
            e.stopPropagation();
            next();
        });

        overlay.addEventListener('click', function (e) {
            if (e.target === overlay || e.target === stage) {
                close();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (!overlay.classList.contains('glb-open')) {
                return;
            }
            if (e.key === 'Escape') {
                close();
            } else if (e.key === 'ArrowLeft') {
                e.preventDefault();
                prev();
            } else if (e.key === 'ArrowRight') {
                e.preventDefault();
                next();
            }
        });

        stage.addEventListener('touchstart', function (e) {
            if (e.touches && e.touches.length === 1) {
                touchStartX = e.touches[0].clientX;
            }
        }, { passive: true });

        stage.addEventListener('touchend', function (e) {
            if (touchStartX === null) {
                return;
            }
            var dx = (e.changedTouches && e.changedTouches[0])
                ? e.changedTouches[0].clientX - touchStartX
                : 0;
            touchStartX = null;
            if (Math.abs(dx) > 45) {
                if (dx < 0) {
                    next();
                } else {
                    prev();
                }
            }
        }, { passive: true });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
