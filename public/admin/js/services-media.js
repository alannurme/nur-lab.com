/* Shared media uploader for Services & Categories admin pages.
   Supports local upload, drag & drop, paste from clipboard and File Manager picker. */
(function () {
    'use strict';

    var ACCEPTED = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    var registry = {};
    var lastActive = null;

    function filesToArray(list) {
        var out = [];
        if (!list) { return out; }
        for (var i = 0; i < list.length; i++) { out.push(list[i]); }
        return out;
    }

    function isAccepted(file) {
        if (!file) { return false; }
        if (file.type && ACCEPTED.indexOf(String(file.type).toLowerCase()) !== -1) { return true; }
        return /\.(jpe?g|png|webp|gif)$/i.test(file.name || '');
    }

    function assignFiles(input, files) {
        if (!input) { return; }
        try {
            var dt = new DataTransfer();
            files.forEach(function (f) { dt.items.add(f); });
            input.files = dt.files;
        } catch (e) {
            // Older browsers cannot programmatically assign FileList
        }
    }

    function extractClipboardFiles(cd) {
        var files = [];
        if (!cd) { return files; }
        if (cd.files && cd.files.length) {
            files = filesToArray(cd.files);
        } else if (cd.items) {
            for (var i = 0; i < cd.items.length; i++) {
                var item = cd.items[i];
                if (item && item.kind === 'file') {
                    var f = item.getAsFile();
                    if (f) { files.push(f); }
                }
            }
        }
        return files.filter(isAccepted);
    }

    function mediaUrl(base, path) {
        path = String(path || '').trim();
        if (!path) { return ''; }
        if (/^(https?:)?\/\//i.test(path) || path.indexOf('data:') === 0) { return path; }
        if (path.charAt(0) === '/' || path.charAt(0) === '#') { return path; }
        return base + path.replace(/^\/+/, '');
    }

    function showMsg(root, text) {
        var el = root.querySelector('[data-media-msg]');
        if (el) {
            el.textContent = '';
            el.style.display = 'none';
        }
        if (!text) { return; }
        if (window.NurToast && typeof window.NurToast.warning === 'function') {
            window.NurToast.warning(text);
        } else if (el) {
            el.textContent = text;
            el.style.display = 'block';
        }
    }

    function initSingle(root) {
        var base = root.getAttribute('data-media-base') || '/';
        var existingInput = root.querySelector('[data-media-existing]');
        var fileInput = root.querySelector('[data-media-input]');
        var urlInput = root.querySelector('[data-media-url]');
        var preview = root.querySelector('[data-media-preview]');
        var dropzone = root.querySelector('[data-media-dropzone]');
        var blobUrl = null;

        function revoke() {
            if (blobUrl) {
                try { URL.revokeObjectURL(blobUrl); } catch (e) {}
                blobUrl = null;
            }
        }

        function render() {
            if (!preview) { return; }
            revoke();
            var files = filesToArray(fileInput && fileInput.files);
            var file = files[0] || null;
            var urlVal = urlInput ? urlInput.value.trim() : '';
            var existing = existingInput ? existingInput.value.trim() : '';
            var src = '';
            var title = '';
            var sub = '';
            var badge = '';

            if (file) {
                blobUrl = URL.createObjectURL(file);
                src = blobUrl;
                title = file.name || 'New image';
                sub = 'New upload - will be saved when you submit';
                badge = 'New';
            } else if (urlVal) {
                src = urlVal;
                title = 'Image from URL';
                sub = urlVal;
                badge = 'URL';
            } else if (existing) {
                src = mediaUrl(base, existing);
                title = existing.split('/').pop() || existing;
                sub = 'Current image';
                badge = 'Saved';
            }

            preview.innerHTML = '';
            if (!src) {
                var empty = document.createElement('div');
                empty.className = 'svc-media-empty';
                var ei = document.createElement('i');
                ei.className = 'fas fa-image';
                empty.appendChild(ei);
                empty.appendChild(document.createTextNode(' No image selected'));
                preview.appendChild(empty);
                return;
            }

            var card = document.createElement('div');
            card.className = 'svc-media-preview-card';

            var thumb = document.createElement('div');
            thumb.className = 'svc-media-thumb';
            var img = document.createElement('img');
            img.src = src;
            img.alt = title;
            img.onerror = function () { img.style.opacity = '0.25'; };
            thumb.appendChild(img);
            card.appendChild(thumb);

            var info = document.createElement('div');
            info.className = 'svc-media-info';
            var strong = document.createElement('strong');
            strong.textContent = title;
            var span = document.createElement('span');
            span.textContent = sub;
            info.appendChild(strong);
            info.appendChild(span);
            card.appendChild(info);

            if (badge) {
                var b = document.createElement('span');
                b.className = 'svc-media-badge';
                b.textContent = badge;
                card.appendChild(b);
            }
            preview.appendChild(card);
        }

        function addFiles(files) {
            var accepted = files.filter(isAccepted);
            if (!accepted.length) {
                showMsg(root, 'Only JPG, PNG, WEBP or GIF images are allowed.');
                return;
            }
            showMsg(root, '');
            assignFiles(fileInput, [accepted[0]]);
            if (urlInput) { urlInput.value = ''; }
            render();
        }

        function clearAll() {
            showMsg(root, '');
            if (filesToArray(fileInput && fileInput.files).length) {
                assignFiles(fileInput, []);
                render();
                return;
            }
            if (urlInput && urlInput.value.trim() !== '') {
                urlInput.value = '';
                render();
                return;
            }
            if (existingInput && existingInput.value.trim() !== '') {
                existingInput.value = '';
                render();
            }
        }

        function onPick(relativePath) {
            showMsg(root, '');
            assignFiles(fileInput, []);
            if (urlInput) { urlInput.value = ''; }
            if (existingInput) { existingInput.value = relativePath; }
            render();
        }

        if (fileInput) {
            fileInput.addEventListener('change', function () {
                var files = filesToArray(fileInput.files);
                if (!files.length) { render(); return; }
                addFiles(files);
            });
        }
        if (urlInput) {
            urlInput.addEventListener('input', function () {
                if (urlInput.value.trim() !== '' && filesToArray(fileInput && fileInput.files).length) {
                    assignFiles(fileInput, []);
                }
                showMsg(root, '');
                render();
            });
        }

        return {
            root: root,
            dropzone: dropzone,
            addFiles: addFiles,
            clear: clearAll,
            onPick: onPick,
            render: render
        };
    }

    function initGallery(root) {
        var base = root.getAttribute('data-media-base') || '/';
        var existingInput = root.querySelector('[data-media-gallery-existing]');
        var fileInput = root.querySelector('[data-media-input]');
        var listEl = root.querySelector('[data-media-gallery-list]');
        var queueEl = root.querySelector('[data-media-gallery-queue]');
        var dropzone = root.querySelector('[data-media-dropzone]');
        var existing = [];
        var queue = [];
        var blobUrls = [];

        try {
            var parsed = JSON.parse((existingInput && existingInput.value) || '[]');
            if (Array.isArray(parsed)) {
                existing = parsed.map(String).filter(Boolean);
            }
        } catch (e) {
            existing = [];
        }

        function revokeAll() {
            blobUrls.forEach(function (u) { try { URL.revokeObjectURL(u); } catch (e) {} });
            blobUrls = [];
        }

        function syncInput() {
            assignFiles(fileInput, queue);
        }

        function makeCard(src, label, badge, onRemove, onMoveLeft, onMoveRight, isFirst, isLast) {
            var el = document.createElement('div');
            el.className = 'svc-media-card';
            var img = document.createElement('img');
            img.src = src;
            img.alt = label;
            img.onerror = function () { img.style.opacity = '0.25'; };
            el.appendChild(img);
            var tag = document.createElement('span');
            tag.className = 'svc-media-card-tag';
            tag.textContent = badge;
            el.appendChild(tag);
            if (onMoveLeft && onMoveRight) {
                var nav = document.createElement('div');
                nav.className = 'svc-media-card-nav';
                var left = document.createElement('button');
                left.type = 'button';
                left.className = 'svc-media-card-move';
                left.title = 'Move left';
                left.innerHTML = '<i class="fas fa-arrow-left"></i>';
                left.disabled = !!isFirst;
                left.addEventListener('click', onMoveLeft);
                var right = document.createElement('button');
                right.type = 'button';
                right.className = 'svc-media-card-move';
                right.title = 'Move right';
                right.innerHTML = '<i class="fas fa-arrow-right"></i>';
                right.disabled = !!isLast;
                right.addEventListener('click', onMoveRight);
                nav.appendChild(left);
                nav.appendChild(right);
                el.appendChild(nav);
            }
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'svc-media-card-remove';
            btn.title = 'Remove';
            btn.innerHTML = '<i class="fas fa-xmark"></i>';
            btn.addEventListener('click', onRemove);
            el.appendChild(btn);
            return el;
        }

        function render() {
            revokeAll();
            if (existingInput) { existingInput.value = JSON.stringify(existing); }
            if (listEl) {
                listEl.innerHTML = '';
                existing.forEach(function (path, idx) {
                    listEl.appendChild(makeCard(
                        mediaUrl(base, path), path, 'Saved',
                        function () { existing.splice(idx, 1); render(); },
                        function () {
                            if (idx > 0) {
                                var tmp = existing[idx - 1];
                                existing[idx - 1] = existing[idx];
                                existing[idx] = tmp;
                                render();
                            }
                        },
                        function () {
                            if (idx < existing.length - 1) {
                                var tmp = existing[idx + 1];
                                existing[idx + 1] = existing[idx];
                                existing[idx] = tmp;
                                render();
                            }
                        },
                        idx === 0,
                        idx === existing.length - 1
                    ));
                });
                listEl.style.display = existing.length ? '' : 'none';
            }
            if (queueEl) {
                queueEl.innerHTML = '';
                queue.forEach(function (file, idx) {
                    var url = URL.createObjectURL(file);
                    blobUrls.push(url);
                    queueEl.appendChild(makeCard(
                        url, file.name || 'New image', 'New',
                        function () { queue.splice(idx, 1); render(); },
                        function () {
                            if (idx > 0) {
                                var tmp = queue[idx - 1];
                                queue[idx - 1] = queue[idx];
                                queue[idx] = tmp;
                                render();
                            }
                        },
                        function () {
                            if (idx < queue.length - 1) {
                                var tmp = queue[idx + 1];
                                queue[idx + 1] = queue[idx];
                                queue[idx] = tmp;
                                render();
                            }
                        },
                        idx === 0,
                        idx === queue.length - 1
                    ));
                });
                queueEl.style.display = queue.length ? '' : 'none';
            }
            syncInput();
        }

        function addFiles(files) {
            var accepted = files.filter(isAccepted);
            if (!accepted.length) {
                showMsg(root, 'Only JPG, PNG, WEBP or GIF images are allowed.');
                return;
            }
            showMsg(root, '');
            accepted.forEach(function (f) { queue.push(f); });
            render();
        }

        function onPick(relativePath) {
            showMsg(root, '');
            if (relativePath && existing.indexOf(relativePath) === -1) {
                existing.push(relativePath);
            }
            render();
        }

        if (fileInput) {
            fileInput.addEventListener('change', function () {
                var files = filesToArray(fileInput.files);
                if (!files.length) { render(); return; }
                addFiles(files);
            });
        }

        return {
            root: root,
            dropzone: dropzone,
            addFiles: addFiles,
            onPick: onPick,
            render: render
        };
    }

    var fmKeyHandler = null;

    function closeFilePicker() {
        var overlay = document.getElementById('svcFmPickerModal');
        if (overlay && overlay.parentNode) {
            overlay.parentNode.removeChild(overlay);
        }
        document.body.classList.remove('svc-fm-modal-open');
        if (fmKeyHandler) {
            document.removeEventListener('keydown', fmKeyHandler, true);
            fmKeyHandler = null;
        }
    }

    function openFilePickerModal(fieldId, fmUrl) {
        closeFilePicker();
        var overlay = document.createElement('div');
        overlay.className = 'svc-fm-modal-overlay';
        overlay.id = 'svcFmPickerModal';

        var modal = document.createElement('div');
        modal.className = 'svc-fm-modal';
        modal.setAttribute('role', 'dialog');
        modal.setAttribute('aria-modal', 'true');
        modal.setAttribute('aria-label', 'Select Image');

        var head = document.createElement('div');
        head.className = 'svc-fm-modal-head';

        var titleWrap = document.createElement('div');
        var title = document.createElement('h2');
        title.innerHTML = '<i class="fas fa-folder-open"></i> Select Image';
        var sub = document.createElement('span');
        sub.textContent = 'Choose an image from File Manager or upload a new one.';
        titleWrap.appendChild(title);
        titleWrap.appendChild(sub);
        head.appendChild(titleWrap);

        var closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'svc-fm-modal-close';
        closeBtn.title = 'Close';
        closeBtn.innerHTML = '<i class="fas fa-xmark"></i>';
        closeBtn.addEventListener('click', closeFilePicker);
        head.appendChild(closeBtn);
        modal.appendChild(head);

        var body = document.createElement('div');
        body.className = 'svc-fm-modal-body';
        var iframe = document.createElement('iframe');
        iframe.src = (fmUrl || 'file_manager.php') + '?picker=true&embed=1&field_id=' + encodeURIComponent(fieldId);
        iframe.title = 'File Manager';
        body.appendChild(iframe);
        modal.appendChild(body);

        overlay.appendChild(modal);
        overlay.addEventListener('click', function (e) {
            if (e.target === overlay) { closeFilePicker(); }
        });
        document.body.appendChild(overlay);
        document.body.classList.add('svc-fm-modal-open');

        fmKeyHandler = function (e) {
            if (e.key === 'Escape') {
                e.preventDefault();
                e.stopPropagation();
                closeFilePicker();
            }
        };
        document.addEventListener('keydown', fmKeyHandler, true);
    }

    function bindComponent(root) {
        var mode = root.getAttribute('data-media-mode') || 'single';
        var comp = mode === 'gallery' ? initGallery(root) : initSingle(root);
        var id = root.getAttribute('data-media-id');
        if (id) { registry[id] = comp; }

        var dropzone = comp.dropzone;
        var fileInput = root.querySelector('[data-media-input]');
        var browseBtn = root.querySelector('[data-media-browse]');
        var fmBtn = root.querySelector('[data-media-fm]');
        var clearBtn = root.querySelector('[data-media-clear]');

        if (browseBtn && fileInput) {
            browseBtn.addEventListener('click', function () { fileInput.click(); });
        }
        if (dropzone && fileInput) {
            dropzone.addEventListener('click', function (e) {
                if (e.target === fileInput) { return; }
                lastActive = comp;
                fileInput.click();
            });
            dropzone.addEventListener('focus', function () { lastActive = comp; });
            dropzone.addEventListener('dragover', function (e) {
                e.preventDefault();
                e.stopPropagation();
                if (e.dataTransfer) { e.dataTransfer.dropEffect = 'copy'; }
                dropzone.classList.add('is-dragover');
            });
            dropzone.addEventListener('dragenter', function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.add('is-dragover');
            });
            dropzone.addEventListener('dragleave', function (e) {
                if (!dropzone.contains(e.relatedTarget)) {
                    dropzone.classList.remove('is-dragover');
                }
            });
            dropzone.addEventListener('drop', function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.remove('is-dragover');
                lastActive = comp;
                var files = filesToArray(e.dataTransfer && e.dataTransfer.files).filter(isAccepted);
                if (!files.length) {
                    showMsg(root, 'Only JPG, PNG, WEBP or GIF images are allowed.');
                    return;
                }
                comp.addFiles(files);
            });
            dropzone.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    fileInput.click();
                }
            });
        }
        if (fmBtn) {
            fmBtn.addEventListener('click', function () {
                lastActive = comp;
                var fieldId = id || ('media_' + Math.random().toString(36).slice(2));
                var fmUrl = root.getAttribute('data-media-fm-url') || 'file_manager.php';
                openFilePickerModal(fieldId, fmUrl);
            });
        }
        if (clearBtn && comp.clear) {
            clearBtn.addEventListener('click', function () { comp.clear(); });
        }
        comp.render();
    }

    function initAll() {
        var roots = document.querySelectorAll('[data-media-field]');
        for (var i = 0; i < roots.length; i++) {
            bindComponent(roots[i]);
        }
    }

    window.svcCloseFilePicker = closeFilePicker;

    window.updateFileField = function (fieldId, relativePath) {
        var comp = registry[fieldId];
        if (comp && comp.onPick) {
            comp.onPick(relativePath);
        }
        closeFilePicker();
    };

    document.addEventListener('paste', function (e) {
        var files = extractClipboardFiles(e.clipboardData);
        if (!files.length) { return; }
        var ae = document.activeElement;
        if (ae && ae !== document.body && /^(INPUT|TEXTAREA|SELECT)$/.test(ae.tagName)) { return; }
        var comp = lastActive;
        if (!comp || !comp.root || !document.body.contains(comp.root)) {
            comp = null;
            var candidates = document.querySelectorAll('[data-media-field]');
            for (var i = 0; i < candidates.length; i++) {
                if (candidates[i].offsetParent !== null) {
                    var cid = candidates[i].getAttribute('data-media-id');
                    if (cid && registry[cid]) { comp = registry[cid]; break; }
                }
            }
        }
        if (!comp || !comp.addFiles) { return; }
        e.preventDefault();
        comp.addFiles(files);
    });

    document.addEventListener('dragover', function (e) {
        if (e.dataTransfer && Array.prototype.indexOf.call(e.dataTransfer.types || [], 'Files') !== -1) {
            e.preventDefault();
        }
    });
    document.addEventListener('drop', function (e) {
        if (e.dataTransfer && Array.prototype.indexOf.call(e.dataTransfer.types || [], 'Files') !== -1) {
            e.preventDefault();
        }
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }
})();
