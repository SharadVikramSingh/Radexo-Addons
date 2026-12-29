/* Forms on the website: sends without loading the page again. Without JavaScript the forms work as well. */
(function () {
    'use strict';

    function fieldOf(form, name) {
        return Array.from(form.querySelectorAll('[data-field]')).find(function (f) { return f.dataset.field === name; });
    }

    function setError(box, text) {
        var p = box.querySelector('.form-builder-error');
        p.textContent = text;
        p.hidden = !text;
        box.querySelectorAll('input, select, textarea, fieldset').forEach(function (c) {
            if (text) c.setAttribute('aria-invalid', 'true'); else c.removeAttribute('aria-invalid');
        });
    }

    function status(form, text, ok) {
        var box = form.querySelector('.form-builder-status');
        box.textContent = '';
        if (!text) return;
        var message = document.createElement('div');
        message.className = 'form-builder-message ' + (ok ? 'is-success' : 'is-error');
        message.setAttribute('role', ok ? 'status' : 'alert');
        message.style.whiteSpace = 'pre-line';
        message.textContent = text;
        box.append(message);
    }

    /** Type, size and number of files, before a long upload starts. */
    function checkFiles(input) {
        var files = Array.from(input.files), d = input.dataset, error = '';
        if (files.length > +d.max) error = d.many;
        files.forEach(function (f) {
            var ext = f.name.split('.').pop().toLowerCase();
            if (!error && d.ext.split(', ').indexOf(ext) < 0) error = d.type.replace('%s', function () { return f.name; });
            if (!error && f.size > +d.bytes) error = d.big.replace('%s', function () { return f.name; });
        });
        setError(input.closest('[data-field]'), error);
        return !error;
    }

    document.addEventListener('change', function (e) {
        var form = e.target.closest && e.target.closest('.form-builder');
        if (!form) return;
        if (e.target.type === 'file') checkFiles(e.target);
        else if (e.target.closest('[data-field]')) setError(e.target.closest('[data-field]'), '');
    });

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form.classList || !form.classList.contains('form-builder') || !window.fetch) return;
        e.preventDefault();
        if (form.dataset.busy) return;
        var inputs = Array.from(form.querySelectorAll('input[type=file]')), total = 0;
        var good = inputs.map(checkFiles).every(Boolean);
        inputs.forEach(function (i) { Array.from(i.files).forEach(function (f) { total += f.size; }); });
        if (!good) { form.querySelector('[aria-invalid=true]').focus(); return; }
        // a little space for the other fields
        if (+form.dataset.total && total > +form.dataset.total - 100000) { status(form, form.dataset.totalText, false); form.querySelector('.form-builder-status').focus(); return; }

        var button = form.querySelector('.form-builder-submit'), text = button.textContent;
        form.dataset.busy = '1';
        button.disabled = true;
        button.textContent = form.dataset.sending;
        status(form, '');
        fetch(form.action.split('#')[0], { method: 'POST', body: new FormData(form), headers: { 'X-Form-Builder': '1' }, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (r) {
                if (r.ok && r.redirect) { location.href = r.redirect; return; }
                form.elements.fb_token.value = r.token;
                form.querySelectorAll('[data-field]').forEach(function (box) { setError(box, r.errors[box.dataset.field] || ''); });
                status(form, r.message, r.ok);
                if (r.ok) form.reset();
                var first = form.querySelector('[aria-invalid=true]:not(fieldset)') || form.querySelector('.form-builder-status');
                first.focus();
                // for statistics such as Matomo or Google Tag Manager
                if (r.ok) form.dispatchEvent(new CustomEvent('form_builder:sent', { bubbles: true }));
            })
            .catch(function () { status(form, form.dataset.failed, false); form.querySelector('.form-builder-status').focus(); })
            .finally(function () { delete form.dataset.busy; button.disabled = false; button.textContent = text; });
    });
})();
