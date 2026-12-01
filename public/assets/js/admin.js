/* Admin dashboard behaviour: row links, filters, confirmations, media picker, rich text editor. */
(function () {
    'use strict';
    var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';

    // Clickable table rows (the first cell always has a real link for keyboard users)
    document.addEventListener('click', function (e) {
        var row = e.target.closest('tr.row-link');
        if (!row || e.target.closest('a, button, input, select, textarea, label, form')) { return; }
        window.location.href = row.getAttribute('data-href');
    });

    // Auto-submit filter selects
    document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
        el.addEventListener('change', function () { el.form.submit(); });
    });

    // Confirm destructive actions
    document.addEventListener('submit', function (e) {
        var msg = e.target.getAttribute('data-confirm');
        if (msg && !window.confirm(msg)) { e.preventDefault(); }
    });

    // Copy placeholder chips
    document.querySelectorAll('[data-copy]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var text = btn.getAttribute('data-copy');
            if (navigator.clipboard) {
                navigator.clipboard.writeText(text).then(function () {
                    var old = btn.textContent; btn.textContent = 'Copied'; setTimeout(function () { btn.textContent = old; }, 900);
                });
            }
        });
    });

    // Warn before leaving a form with unsaved changes
    document.querySelectorAll('form[data-dirty-check]').forEach(function (form) {
        var dirty = false;
        form.addEventListener('input', function () { dirty = true; });
        form.addEventListener('change', function () { dirty = true; });
        form.addEventListener('submit', function () { dirty = false; });
        window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
    });

    // ------------------------------------------------------------------ Rich text editor
    // Lightweight contenteditable editor. The server sanitises everything with an allow-list.
    document.querySelectorAll('[data-rte]').forEach(function (rte) {
        var editor = rte.querySelector('.rte__editor');
        var source = rte.querySelector('.rte__source');
        var sourceMode = false;
        editor.innerHTML = source.value;
        var sync = function () { if (!sourceMode) { source.value = editor.innerHTML; } };
        editor.addEventListener('input', sync);
        editor.addEventListener('blur', sync);
        // Paste as plain text to avoid bringing in styles from Word or web pages
        editor.addEventListener('paste', function (e) {
            e.preventDefault();
            var text = (e.clipboardData || window.clipboardData).getData('text/plain');
            document.execCommand('insertText', false, text);
        });
        rte.querySelectorAll('[data-cmd]').forEach(function (btn) {
            btn.addEventListener('mousedown', function (e) { e.preventDefault(); });
            btn.addEventListener('click', function () {
                var cmd = btn.getAttribute('data-cmd');
                if (cmd === 'source') {
                    sourceMode = !sourceMode;
                    if (sourceMode) { source.value = editor.innerHTML; } else { editor.innerHTML = source.value; }
                    source.hidden = !sourceMode;
                    editor.hidden = sourceMode;
                    btn.classList.toggle('is-active', sourceMode);
                    return;
                }
                if (sourceMode) { return; }
                editor.focus();
                if (cmd === 'createLink') {
                    var url = window.prompt('Link address (https://…, mailto: or /page):', 'https://');
                    if (url && /^(https?:\/\/|mailto:|tel:|\/)/i.test(url)) { document.execCommand('createLink', false, url); }
                } else {
                    document.execCommand(cmd, false, btn.getAttribute('data-arg') || null);
                }
                sync();
            });
        });
        var form = rte.closest('form');
        if (form) {
            form.addEventListener('submit', function () { if (!sourceMode) { source.value = editor.innerHTML; } });
        }
    });

    // ------------------------------------------------------------------ Media picker
    var modalEl = document.getElementById('mediaPicker');
    var activeField = null;
    var modal = null;

    function esc(s) { return String(s || '').replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

    function loadMedia() {
        var grid = modalEl.querySelector('[data-media-grid]');
        fetch('/admin/api/media', { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.items || !data.items.length) { grid.innerHTML = '<p class="text-muted">No images yet — upload one above.</p>'; return; }
                grid.innerHTML = data.items.map(function (m) {
                    return '<button type="button" data-pick="' + m.id + '" data-thumb="' + esc(m.thumb) + '" title="' + esc(m.alt || m.size) + '"><img src="' + esc(m.thumb) + '" alt="' + esc(m.alt) + '" loading="lazy"></button>';
                }).join('');
            });
    }

    function pick(id, thumb) {
        if (!activeField) { return; }
        activeField.querySelector('[data-image-input]').value = id;
        activeField.querySelector('[data-image-preview]').innerHTML = '<img src="' + esc(thumb) + '" alt="">';
        activeField.querySelector('[data-image-clear]').hidden = false;
        activeField.closest('form') && activeField.closest('form').dispatchEvent(new Event('change'));
        modal.hide();
    }

    if (modalEl) {
        document.querySelectorAll('[data-image-field]').forEach(function (field) {
            field.querySelector('[data-image-choose]').addEventListener('click', function () {
                activeField = field;
                modal = modal || bootstrap.Modal.getOrCreateInstance(modalEl);
                modal.show();
                loadMedia();
            });
            field.querySelector('[data-image-clear]').addEventListener('click', function () {
                field.querySelector('[data-image-input]').value = '';
                field.querySelector('[data-image-preview]').innerHTML = '<span class="text-muted small">No image</span>';
                this.hidden = true;
            });
        });
        modalEl.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-pick]');
            if (btn) { pick(btn.getAttribute('data-pick'), btn.getAttribute('data-thumb')); }
        });
        var up = modalEl.querySelector('[data-media-upload]');
        up.addEventListener('submit', function (e) {
            e.preventDefault();
            var err = up.querySelector('[data-media-upload-error]');
            err.textContent = '';
            var fd = new FormData(up);
            if (!fd.get('file') || !fd.get('file').size) { err.textContent = 'Choose an image first.'; return; }
            var btn = up.querySelector('button[type="submit"]');
            btn.disabled = true;
            btn.textContent = 'Uploading…';
            fetch('/admin/media', { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF-Token': csrf, 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    btn.disabled = false;
                    btn.textContent = 'Upload';
                    if (!data.ok) { err.textContent = data.error || 'Upload failed.'; return; }
                    up.reset();
                    pick(String(data.item.id), data.item.thumb);
                })
                .catch(function () { btn.disabled = false; btn.textContent = 'Upload'; err.textContent = 'Upload failed.'; });
        });
    }
})();
