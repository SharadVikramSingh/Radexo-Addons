/* Field Builder: visual editor for field groups */
(function ($) {
    'use strict';

    var form, data, root, dirty;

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
        text = text.toLowerCase().trim().replace(/ä/g, 'ae').replace(/ö/g, 'oe').replace(/ü/g, 'ue').replace(/ß/g, 'ss')
            .normalize('NFD').replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
        return /^[0-9]/.test(text) ? 'f_' + text : text;
    }

    function uid() {
        return Array.from(crypto.getRandomValues(new Uint8Array(5)), function (b) { return b.toString(16).padStart(2, '0'); }).join('');
    }

    function changed() {
        dirty = true;
        writeCode();
    }

    // ---------------------------------------------------------------- one field

    function input(card, key, type, value, extra) {
        var id = 'fb' + uid();
        var control = type === 'textarea' ? el('textarea', { rows: 3 }) : el('input', { type: type });
        if (type === 'checkbox') control.checked = !!value; else control.value = value == null ? '' : value;
        control.id = id;
        control.dataset.key = key;
        Object.keys(extra || {}).forEach(function (k) { control.setAttribute(k, extra[k]); });
        if (type === 'checkbox') return el('label', { class: 'fb-check' }, [control, ' ' + data.texts[key]]);
        control.classList.add('form-control');
        return el('div', { class: 'fb-line' }, [el('label', { for: id, text: data.texts[key] }), control, data.texts[key + '_hint'] ? el('small', { text: data.texts[key + '_hint'] }) : null]);
    }

    function button(icon, text, handler) {
        return el('button', { type: 'button', class: 'fb-icon', title: text, 'aria-label': text, onclick: handler }, [el('i', { class: 'rex-icon ' + icon })]);
    }

    function createCard(field, level, open) {
        var type = data.types[field.type];
        var card = el('div', { class: 'fb-card' + (open ? ' is-open' : '') });
        card.dataset.type = field.type;
        card.dataset.uid = field.uid || uid();
        card.dataset.level = level;

        var toggle = el('button', { type: 'button', class: 'fb-toggle', 'aria-expanded': open ? 'true' : 'false', onclick: function () {
            this.setAttribute('aria-expanded', card.classList.toggle('is-open') ? 'true' : 'false');
        } }, [el('i', { class: 'rex-icon ' + type.icon }), el('b'), el('span', { class: 'fb-type', text: type.label }), el('code')]);
        var head = el('div', { class: 'fb-card-head' }, [
            el('span', { class: 'fb-drag', title: data.texts.move, 'aria-hidden': 'true' }, [el('i', { class: 'rex-icon fa-bars' })]), toggle,
            button('fa-arrow-up', data.texts.up, function () { if (card.previousElementSibling) { card.previousElementSibling.before(card); this.focus(); changed(); } }),
            button('fa-arrow-down', data.texts.down, function () { if (card.nextElementSibling) { card.nextElementSibling.after(card); this.focus(); changed(); } }),
            button('fa-clone', data.texts.copy, function () {
                var copy = fresh(readCard(card));
                if (copy.name) copy.name = freeName(card.parentNode, copy.name);
                card.after(createCard(copy, level, true));
                changed();
            }),
            button('fa-trash', data.texts.remove, function () {
                if (window.confirm(data.texts.remove_confirm)) { var list = card.parentNode; card.remove(); refresh(list); changed(); }
            })
        ]);

        var grid = el('div', { class: 'fb-grid' }, [input(card, 'label', 'text', field.label, { maxlength: 120 })]);
        if (field.type !== 'heading') {
            grid.append(input(card, 'name', 'text', field.name, { maxlength: 60 }));
            grid.append(input(card, 'help', 'text', field.help, { maxlength: 255 }));
        }
        if (level === 0 && ['text', 'textarea', 'richtext', 'number', 'color', 'select', 'date'].indexOf(field.type) > -1) {
            grid.append(input(card, 'default', field.type === 'color' ? 'color' : 'text', field.default || (field.type === 'color' ? '#004f99' : '')));
        }
        if (field.type === 'select') grid.append(input(card, 'choices', 'textarea', field.choices));
        if (field.type === 'repeater') {
            grid.append(input(card, 'button', 'text', field.button, { maxlength: 60 }), input(card, 'min', 'number', field.min || 0, { min: 0 }), input(card, 'max', 'number', field.max || 0, { min: 0 }));
        } else if (data.fullWidth.indexOf(field.type) < 0) {
            var id = 'fb' + uid();
            var width = el('select', { id: id, class: 'form-control' }, [[100, '1/1'], [50, '1/2'], [33, '1/3']].map(function (w) { return el('option', { value: w[0], text: w[1] }); }));
            width.dataset.key = 'width';
            width.value = field.width || 100;
            grid.append(el('div', { class: 'fb-line' }, [el('label', { for: id, text: data.texts.width }), width]));
            if (data.required.indexOf(field.type) > -1) grid.append(input(card, 'required', 'checkbox', field.required));
        }
        var body = el('div', { class: 'fb-card-body' }, [grid]);
        if (field.type === 'repeater') {
            var list = el('div', { class: 'fb-list' });
            (field.fields || []).forEach(function (sub) { if (data.types[sub.type]) list.append(createCard(sub, level + 1, false)); });
            body.append(el('div', { class: 'fb-sub' }, [list, adder(list, level + 1)]));
            sortable(list);
            refresh(list);
        }
        card.append(head, body);

        // the name follows the label until it is changed by hand
        var label = grid.querySelector('[data-key=label]');
        var name = grid.querySelector('[data-key=name]');
        var linked = !field.name || field.linked;
        label.addEventListener('input', function () { if (name && linked) name.value = slug(label.value); title(); });
        if (name) {
            name.addEventListener('input', function () { linked = false; title(); });
            name.addEventListener('change', function () { name.value = slug(name.value); title(); changed(); });
        }
        function title() {
            toggle.querySelector('b').textContent = label.value || data.texts.new_field;
            var code = toggle.querySelector('code');
            code.textContent = name ? name.value : '';
            code.hidden = !name || !name.value;
        }
        title();
        return card;
    }

    /** Copy with new ids, so a copied repeater gets a place of its own. */
    function fresh(field) {
        field.uid = uid();
        delete field.slot;
        (field.fields || []).forEach(fresh);
        return field;
    }

    function freeName(list, name) {
        var names = readList(list).map(function (f) { return f.name; });
        var base = name.replace(/_\d+$/, ''), n = 2;
        while (names.indexOf(name) > -1) name = base + '_' + n++;
        return name;
    }

    function adder(list, level) {
        var menu = el('div', { class: 'fb-types', hidden: true });
        var open = el('button', { type: 'button', class: 'btn btn-primary fb-add', 'aria-expanded': 'false', onclick: function () {
            menu.hidden = !menu.hidden;
            open.setAttribute('aria-expanded', menu.hidden ? 'false' : 'true');
        } }, [el('i', { class: 'rex-icon fa-plus' }), ' ' + (level ? data.texts.add_sub : data.texts.add)]);
        Object.keys(data.types).forEach(function (key) {
            // a repeater may hold another one, but not deeper
            if (key === 'repeater' && level > 1) return;
            menu.append(el('button', { type: 'button', class: 'fb-type-btn', onclick: function () {
                var name = freeName(list, slug(data.types[key].label) || key);
                var card = createCard({ type: key, label: key === 'heading' ? '' : data.types[key].label, name: name, linked: true, width: 100, fields: [] }, level, true);
                list.append(card);
                menu.hidden = true;
                open.setAttribute('aria-expanded', 'false');
                refresh(list);
                changed();
                card.querySelector('[data-key=label]').select();
            } }, [el('i', { class: 'rex-icon ' + data.types[key].icon }), el('b', { text: data.types[key].label }), el('small', { text: data.types[key].text })]));
        });
        return el('div', { class: 'fb-adder' }, [open, menu]);
    }

    function refresh(list) {
        list.dataset.empty = list.children.length ? '' : (list === root ? data.texts.empty : data.texts.empty_sub);
    }

    function sortable(list) {
        if ($.fn.sortable) $(list).sortable({ handle: '> .fb-card-head > .fb-drag', items: '> .fb-card', axis: 'y', tolerance: 'pointer', update: changed });
    }

    // ---------------------------------------------------------------- reading

    function readCard(card) {
        var field = { uid: card.dataset.uid, type: card.dataset.type };
        card.querySelectorAll(':scope > .fb-card-body > .fb-grid [data-key]').forEach(function (control) {
            field[control.dataset.key] = control.type === 'checkbox' ? control.checked : control.value.trim();
        });
        if (field.type === 'repeater') field.fields = readList(card.querySelector(':scope > .fb-card-body > .fb-sub > .fb-list'));
        return field;
    }

    function readList(list) {
        return Array.from(list.children).map(readCard);
    }

    // ---------------------------------------------------------------- output code

    function html(text) {
        return text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    /** Text as a PHP string. */
    function string(text) {
        return "'" + text.replace(/\\/g, '\\\\').replace(/'/g, "\\'") + "'";
    }

    function code(fields, sub, pad, state) {
        var get = sub ? 'get_sub_field' : 'get_field', the = sub ? 'the_sub_field' : 'the_field';
        return fields.map(function (f) {
            if (!f.name || f.type === 'heading') return '';
            if (f.type === 'repeater') {
                return pad + "<?php if (have_rows('" + f.name + "')): ?>\n"
                    + pad + '<div style="display:grid;gap:24px;grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr))">\n'
                    + pad + "    <?php while (have_rows('" + f.name + "')): the_row() ?>\n" + pad + '    <div>\n'
                    + code(f.fields, true, pad + '        ', { level: Math.min(state.level + 1, 6), title: false })
                    + pad + '    </div>\n' + pad + '    <?php endwhile ?>\n' + pad + '</div>\n' + pad + '<?php endif ?>\n';
            }
            if (f.type === 'true_false') return pad + '<?php if (' + get + "('" + f.name + "')): ?><p>" + html(f.label) + '</p><?php endif ?>\n';
            var wrap = ['<p>', '</p>'];
            if (f.type === 'text' && !state.title) {
                state.title = true;
                wrap = ['<h' + state.level + '>', '</h' + state.level + '>'];
            } else if (f.type === 'image') wrap = null;
            else if (f.type === 'gallery') wrap = ['<div style="display:grid;gap:16px;grid-template-columns:repeat(auto-fill,minmax(min(100%,220px),1fr))">', '</div>'];
            else if (f.type === 'richtext') wrap = ['<div>', '</div>'];
            else if (f.type === 'link') wrap = ['<a class="button" href="', '">' + html(f.label) + '</a>'];
            else if (f.type === 'file') wrap = ['<a href="', '" download>' + html(f.label) + '</a>'];
            else if (f.type === 'color') wrap = ['<div style="height:6px;width:60px;background:', '"></div>'];
            // the HTML around a field is left out if the field is empty
            return pad + '<?php ' + the + "('" + f.name + "'" + (wrap ? ', ' + wrap.map(string).join(', ') : '') + ') ?>\n';
        }).join('');
    }

    function writeCode() {
        var area = form.elements.template, auto = form.elements.auto.checked;
        area.readOnly = auto;
        if (auto) area.value = data.start + '\n' + code(readList(root), false, '    ', { level: 2, title: false }) + data.end;
    }

    // ---------------------------------------------------------------- start

    function init() {
        form = document.getElementById('fb-form');
        if (!form || form.dataset.ready) return;
        form.dataset.ready = '1';
        data = JSON.parse(form.dataset.builder);
        var holder = form.querySelector('[data-fb-root]');
        root = el('div', { class: 'fb-list' });
        data.fields.forEach(function (field) { if (data.types[field.type]) root.append(createCard(field, 0, false)); });
        holder.append(root, adder(root, 0));
        sortable(root);
        refresh(root);
        writeCode();
        dirty = false;

        var title = form.elements.title, name = form.elements.name, linked = !name.value;
        title.addEventListener('input', function () { if (linked && !name.readOnly) name.value = slug(title.value); });
        name.addEventListener('input', function () { linked = false; });
        form.addEventListener('input', changed);
        form.addEventListener('change', changed);
        form.addEventListener('submit', function () { form.elements.fields.value = JSON.stringify(readList(root)); dirty = false; });
        // Tab key indents code
        form.elements.template.addEventListener('keydown', function (e) {
            if (e.key === 'Tab' && !e.shiftKey && !this.readOnly) { e.preventDefault(); this.setRangeText('    ', this.selectionStart, this.selectionEnd, 'end'); dirty = true; }
        });
        window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
    }

    $(document).on('rex:ready', init);
    $(init);
})(jQuery);
