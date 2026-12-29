/* Forms: visual editor */
(function ($) {
    'use strict';

    var form, data, list, dirty;

    function el(tag, attrs, children) {
        var node = document.createElement(tag);
        Object.keys(attrs || {}).forEach(function (key) {
            if (key === 'text') node.textContent = attrs[key];
            else if (key.slice(0, 2) === 'on') node.addEventListener(key.slice(2), attrs[key]);
            else if (attrs[key] !== false && attrs[key] != null) node.setAttribute(key, attrs[key] === true ? '' : attrs[key]);
        });
        (children || []).forEach(function (child) { if (child) node.append(child); });
        return node;
    }

    function slug(text) {
        text = text.toLowerCase().trim().replace(/\]\([^)]*\)/g, '').replace(/ä/g, 'ae').replace(/ö/g, 'oe').replace(/ü/g, 'ue').replace(/ß/g, 'ss')
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '_').slice(0, 40).replace(/^_+|_+$/g, '');
        return /^[0-9]/.test(text) ? 'f_' + text : text;
    }

    var number = 0;
    function control(key, type, value, extra) {
        var id = 'fbf' + ++number;
        var node = type === 'textarea' ? el('textarea', { rows: 4 }) : type === 'select' ? el('select', {}, extra.options.map(function (o) { return el('option', { value: o[0], text: o[1] }); })) : el('input', { type: type });
        if (type === 'checkbox') node.checked = !!value; else node.value = value == null ? '' : value;
        node.id = id;
        node.dataset.key = key;
        Object.keys(extra || {}).forEach(function (k) { if (k !== 'options') node.setAttribute(k, extra[k]); });
        if (type === 'checkbox') return el('label', { class: 'fb-check' }, [node, ' ' + data.texts[key]]);
        node.classList.add('form-control');
        return el('div', { class: 'fb-line' }, [el('label', { for: id, text: data.texts[key] }), node, data.texts[key + '_hint'] ? el('small', { text: data.texts[key + '_hint'] }) : null]);
    }

    function button(icon, text, handler) {
        return el('button', { type: 'button', class: 'fb-icon', title: text, 'aria-label': text, onclick: handler }, [el('i', { class: 'rex-icon ' + icon })]);
    }

    function createCard(field, open) {
        var type = data.types[field.type];
        var card = el('div', { class: 'fb-card' + (open ? ' is-open' : '') });
        card.dataset.type = field.type;
        var toggle = el('button', { type: 'button', class: 'fb-toggle', 'aria-expanded': open ? 'true' : 'false', onclick: function () {
            this.setAttribute('aria-expanded', card.classList.toggle('is-open') ? 'true' : 'false');
        } }, [el('i', { class: 'rex-icon ' + type.icon }), el('b'), el('span', { class: 'fb-type', text: type.label }), el('code')]);
        var head = el('div', { class: 'fb-card-head' }, [
            el('span', { class: 'fb-drag', title: data.texts.move, 'aria-hidden': 'true' }, [el('i', { class: 'rex-icon fa-bars' })]), toggle,
            button('fa-arrow-up', data.texts.up, function () { if (card.previousElementSibling) { card.previousElementSibling.before(card); this.focus(); changed(); } }),
            button('fa-arrow-down', data.texts.down, function () { if (card.nextElementSibling) { card.nextElementSibling.after(card); this.focus(); changed(); } }),
            button('fa-clone', data.texts.copy, function () { var copy = read(card); if (copy.name) copy.name = freeName(copy.name); card.after(createCard(copy, true)); changed(); }),
            button('fa-trash', data.texts.remove, function () { if (window.confirm(data.texts.remove_confirm)) { card.remove(); changed(); } })
        ]);
        var t = field.type, grid = el('div', { class: 'fb-cols' }, [control('label', 'text', field.label, { maxlength: 1000 })]);
        if (t !== 'info') grid.append(control('name', 'text', field.name, { maxlength: 60 }));
        grid.append(control('help', 'text', field.help, { maxlength: 500 }));
        if (['text', 'email', 'tel', 'textarea', 'number', 'url'].indexOf(t) > -1) grid.append(control('placeholder', 'text', field.placeholder, { maxlength: 255 }));
        if (data.choices.indexOf(t) > -1) grid.append(control('choices', 'textarea', field.choices));
        if (t === 'file') grid.append(control('ext', 'text', field.ext || 'pdf, jpg, jpeg, png'), control('mb', 'number', field.mb || 5, { min: 1, max: 100 }), control('max', 'number', field.max || 1, { min: 1, max: 10 }));
        grid.append(control('width', 'select', field.width || 100, { options: [[100, '1/1'], [50, '1/2']] }));
        if (t !== 'info') grid.append(control('required', 'checkbox', field.required));
        card.append(head, el('div', { class: 'fb-card-body' }, [grid]));

        // the short name follows the label until it is changed by hand
        var label = grid.querySelector('[data-key=label]'), name = grid.querySelector('[data-key=name]'), linked = !field.name || field.linked;
        label.addEventListener('input', function () { if (name && linked) name.value = freeName(slug(label.value), card); title(); });
        if (name) {
            name.addEventListener('input', function () { linked = false; title(); });
            name.addEventListener('change', function () { name.value = slug(name.value); title(); changed(); });
        }
        function title() {
            toggle.querySelector('b').textContent = label.value.replace(/\[([^\]]+)\]\([^)]*\)/g, '$1') || data.texts.new_field;
            var code = toggle.querySelector('code');
            code.textContent = name ? '[' + name.value + ']' : '';
            code.hidden = !name || !name.value;
        }
        title();
        return card;
    }

    function freeName(name, except) {
        if (!name) return '';
        var names = Array.from(list.children).filter(function (c) { return c !== except; }).map(function (c) { return read(c).name; }).concat(data.reserved);
        var base = name.replace(/_\d+$/, ''), n = 2;
        while (names.indexOf(name) > -1) name = base + '_' + n++;
        return name;
    }

    function read(card) {
        var field = { type: card.dataset.type };
        card.querySelectorAll('[data-key]').forEach(function (c) { field[c.dataset.key] = c.type === 'checkbox' ? c.checked : c.value.trim(); });
        return field;
    }

    /** Placeholders for the emails; a click inserts them into the text field used last. */
    var target;
    function tags() {
        var holder = form.querySelector('[data-fb-tags]');
        holder.textContent = '';
        ['all'].concat(Array.from(list.children).map(function (c) { return read(c).name; }).filter(Boolean), data.reserved.slice(1)).forEach(function (name) {
            holder.append(el('button', { type: 'button', class: 'fb-tag', text: '[' + name + ']', onclick: function () {
                var to = target || form.querySelector('#fb-body');
                to.setRangeText('[' + name + ']', to.selectionStart, to.selectionEnd, 'end');
                to.focus();
                dirty = true;
            } }), ' ');
        });
    }

    function changed() {
        dirty = true;
        list.dataset.empty = data.texts.empty;
        tags();
    }

    function init() {
        form = document.getElementById('form-builder-editor');
        if (!form || form.dataset.ready) return;
        form.dataset.ready = '1';
        data = JSON.parse(form.dataset.builder);
        list = el('div', { class: 'fb-list' });
        data.fields.forEach(function (f) { if (data.types[f.type]) list.append(createCard(f, false)); });
        var menu = el('div', { class: 'fb-types', hidden: true });
        var open = el('button', { type: 'button', class: 'btn btn-primary', 'aria-expanded': 'false', onclick: function () { show(menu.hidden); } }, [el('i', { class: 'rex-icon fa-plus' }), ' ' + data.texts.add]);
        function show(on) { menu.hidden = !on; open.setAttribute('aria-expanded', on ? 'true' : 'false'); }
        Object.keys(data.types).forEach(function (key) {
            var type = data.types[key];
            menu.append(el('button', { type: 'button', class: 'fb-type-btn', onclick: function () {
                var card = createCard({ type: key, label: type.label, name: key === 'info' ? '' : freeName(slug(type.label) || key), linked: true, required: key === 'accept' }, true);
                list.append(card);
                show(false);
                changed();
                card.querySelector('[data-key=label]').select();
            } }, [el('i', { class: 'rex-icon ' + type.icon }), el('b', { text: type.label }), el('small', { text: type.text })]));
        });
        form.querySelector('[data-fb-root]').append(list, el('div', { class: 'fb-adder' }, [open, menu]));
        if ($.fn.sortable) $(list).sortable({ handle: '.fb-drag', items: '> .fb-card', axis: 'y', tolerance: 'pointer', update: changed });
        changed();
        dirty = false;

        var title = form.elements.title, name = form.elements.name, linked = !name.value;
        title.addEventListener('input', function () { if (linked && !name.readOnly) name.value = slug(title.value); });
        name.addEventListener('input', function () { linked = false; });
        list.addEventListener('input', changed);
        form.addEventListener('input', function () { dirty = true; });
        ['#fb-subject', '#fb-body', '#fb-confirm_subject', '#fb-confirm_body'].forEach(function (s) { form.querySelector(s).addEventListener('focus', function () { target = this; }); });
        form.querySelectorAll('[data-fb-toggle]').forEach(function (box) {
            function sync() { document.getElementById(box.dataset.fbToggle).hidden = !box.checked; }
            box.addEventListener('change', sync);
            sync();
        });
        form.addEventListener('submit', function () { form.elements.fields.value = JSON.stringify(Array.from(list.children).map(read)); dirty = false; });
        window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
    }

    /** Live preview of an email template. */
    function initTemplate() {
        var form = document.getElementById('form-builder-template');
        if (!form || form.dataset.ready) return;
        form.dataset.ready = '1';
        var frame = form.querySelector('iframe'), last = state(), run = 0, busy = false;
        function state() { return new URLSearchParams(new FormData(form)).toString(); }
        function lines() {
            var own = form.querySelector('[name="t[layout]"]:checked').value === 'html';
            form.querySelector('[data-fb-line=html]').hidden = !own;
        }
        lines();
        form.addEventListener('change', lines);
        var saved = last, leaving = false;
        form.addEventListener('submit', function () { leaving = true; });
        window.addEventListener('beforeunload', function (e) { if (!leaving && state() !== saved) { e.preventDefault(); e.returnValue = ''; } });
        // the media pool sets the logo without an event, so the form is compared regularly
        setInterval(function () {
            var now = state();
            if (now === last || busy) return;
            last = now;
            busy = true;
            var body = new FormData(form), id = ++run;
            body.set('func', 'preview');
            fetch(form.action, { method: 'POST', body: body, credentials: 'same-origin' }).then(function (r) { return r.json(); })
                .then(function (r) { if (id === run) frame.srcdoc = r.html; }).catch(function () {}).finally(function () { busy = false; });
        }, 500);
    }

    $(document).on('rex:ready', function () { init(); initTemplate(); });
    $(function () { init(); initTemplate(); });
})(jQuery);
