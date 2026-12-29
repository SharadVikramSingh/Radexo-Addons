/* Chatbot: chat window. Lives in its own shadow tree, so the CSS of the website and of the chat do not disturb each other. */
(() => {
    const host = document.querySelector('[data-chatbot]');
    if (!host || host.shadowRoot || !host.attachShadow) return;
    const data = JSON.parse(host.dataset.chatbot);
    const t = data.texts;
    const root = host.attachShadow({ mode: 'open' });
    const el = (tag, cls, attrs = {}, ...children) => {
        const node = document.createElement(tag);
        if (cls) node.className = cls;
        Object.entries(attrs).forEach(([key, value]) => node.setAttribute(key, value));
        node.append(...children);
        return node;
    };
    const icon = (path) => {
        const span = el('span', 'icon', { 'aria-hidden': 'true' });
        span.innerHTML = `<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">${path}</svg>`;
        return span;
    };
    const ICONS = {
        chat: '<path d="M21 11.5a8.4 8.4 0 0 1-8.5 8.3 8.8 8.8 0 0 1-3.8-.9L3 20.5l1.7-4.9a8 8 0 0 1-.8-4.1 8.4 8.4 0 0 1 8.6-8.3 8.4 8.4 0 0 1 8.5 8.3Z"/><path d="M8.5 11.7h.01M12.5 11.7h.01M16.5 11.7h.01"/>',
        close: '<path d="M6 6l12 12M18 6 6 18"/>', send: '<path d="M12 19V5M5.5 11.5 12 5l6.5 6.5"/>', restart: '<path d="M4 12a8 8 0 1 0 2.6-5.9L4 8.5"/><path d="M4 4v4.5h4.5"/>',
    };

    // own list of the open tab, only written once somebody uses the chat
    let state = { open: false, ai: '', log: [] };
    try { state = { ...state, ...JSON.parse(sessionStorage.getItem(data.key) || '{}') }; } catch (e) { /* storage is blocked */ }
    const save = () => {
        state.log = state.log.slice(-40);
        try { sessionStorage.setItem(data.key, JSON.stringify(state)); } catch (e) { /* storage is blocked */ }
    };

    const css = el('link', '', { rel: 'stylesheet', href: document.querySelector('link[href*="/chatbot/chatbot.css"]').href });
    const button = el('button', 'launcher', { type: 'button', 'aria-label': t.open, 'aria-expanded': 'false', 'aria-controls': 'panel' }, icon(ICONS.chat));
    const log = el('div', 'log', { role: 'log', 'aria-live': 'polite', tabindex: '0', 'aria-label': t.title });
    const input = el('textarea', '', { rows: '1', maxlength: '300', placeholder: t.placeholder, 'aria-label': t.placeholder, enterkeyhint: 'send' });
    const send = el('button', 'send', { type: 'submit', 'aria-label': t.send }, icon(ICONS.send));
    const form = el('form', 'form', {}, input, send);
    const restart = el('button', 'head-button', { type: 'button', 'aria-label': t.restart, title: t.restart }, icon(ICONS.restart));
    const close = el('button', 'head-button', { type: 'button', 'aria-label': t.close, title: t.close }, icon(ICONS.close));
    const heading = el('div', 'heading', {}, el('strong', '', { id: 'title' }, t.title), el('span', '', {}, t.subtitle));
    const panel = el('div', 'panel', { id: 'panel', role: 'dialog', 'aria-labelledby': 'title' }, el('div', 'head', {}, heading, restart, close), log, form);
    panel.hidden = true;
    const box = el('div', 'box', {}, button, panel);
    box.hidden = true;
    css.addEventListener('load', () => { box.hidden = false; if (state.open && !small()) show(false); });
    root.append(css, box);

    const small = () => matchMedia('(max-width: 560px)').matches;
    let busy = false;

    const scroll = (node) => { log.scrollTop = node.offsetTop - 12; };
    const drop = () => log.querySelectorAll('.choices').forEach((node) => node.remove());

    const bubble = (entry) => {
        const node = el('div', 'msg ' + (entry.me ? 'me' : 'bot'));
        node.append(el('span', 'sr', {}, (entry.me ? t.you : t.bot) + ': '));
        const body = el('div', 'text');
        if (entry.me) body.textContent = entry.text; else body.innerHTML = entry.html; // HTML is built and escaped by the server
        node.append(body);
        if (entry.type === 'ai') node.append(el('span', 'note', {}, t.ai_label));
        if (entry.links && entry.links.length) {
            node.append(el('div', 'links', {}, ...entry.links.map((link) => {
                const a = el('a', '', { href: link.url }, link.text);
                if (link.url.startsWith('https://wa.me/')) { a.target = '_blank'; a.rel = 'noopener'; }
                return a;
            })));
        }
        log.append(node);
        return node;
    };

    const choices = (entry) => {
        const list = el('div', 'choices');
        const add = (text, run) => {
            const b = el('button', '', { type: 'button' }, text);
            b.addEventListener('click', () => { if (!busy) run(); });
            list.append(b);
        };
        (entry.choices || []).forEach((choice) => add(choice.text, () => ask(choice.text, { answer: choice.id })));
        if (entry.type === 'choice') add(t.none, () => ask(entry.question, { ask_ai: 1 }, t.none));
        if (entry.type === 'ask_ai') {
            add(t.ai_yes, () => { state.ai = entry.consent; ask(entry.question, { ask_ai: 1 }, t.ai_yes); });
            add(t.ai_no, () => {
                drop();
                push({ me: true, text: t.ai_no });
                focus(push({ type: 'none', html: escape(t.fallback), links: entry.more || [] }));
            });
        }
        if (list.children.length) log.append(list);
    };
    const escape = (text) => { const p = el('p', '', {}, text); return p.outerHTML; };

    const push = (entry) => { state.log.push(entry); save(); const node = bubble(entry); if (!entry.me) choices(entry); return node; };
    const focus = (node) => { scroll(node); if (!small()) input.focus({ preventScroll: true }); };

    const start = () => {
        log.replaceChildren();
        bubble({ html: escape(t.greeting) });
        if (!state.log.length) { choices({ choices: data.start }); return; }
        state.log.forEach((entry, i) => { bubble(entry); if (i === state.log.length - 1 && !entry.me) choices(entry); });
    };

    const ask = async (question, extra = {}, shown = question) => {
        if (busy) return;
        busy = true;
        drop();
        const body = new FormData();
        body.append('question', question);
        Object.entries(extra).forEach(([key, value]) => body.append(key, value));
        if (state.ai) {
            // only sent on after the visitor has agreed to AI answers
            body.append('ai_ok', state.ai);
            const plain = (entry) => { const div = el('div'); div.innerHTML = entry.html || ''; return div.textContent; };
            state.log.filter((e) => e.me || ['answer', 'ai'].includes(e.type)).slice(-6).forEach((e) => body.append('history[]', (e.me ? 'Visitor: ' + e.text : 'Answer: ' + plain(e))));
        }
        const mine = push({ me: true, text: shown });
        const wait = el('div', 'msg bot wait', {}, el('span', 'sr', {}, t.writing), el('i'), el('i'), el('i'));
        log.append(wait);
        scroll(mine);
        send.disabled = true;
        let reply;
        try {
            const response = await fetch(data.url, { method: 'POST', body, headers: { 'X-Chatbot': '1' }, credentials: 'same-origin' });
            reply = await response.json();
            if (!reply.html) throw new Error('empty');
        } catch (e) {
            reply = { type: 'error', html: escape(t.error) };
        }
        wait.remove();
        busy = false;
        send.disabled = false;
        push({ ...reply, question });
        focus(mine);
    };

    const show = (byHand = true) => {
        start();
        panel.hidden = false;
        box.classList.add('is-open');
        host.classList.add('is-open');
        button.setAttribute('aria-expanded', 'true');
        log.scrollTop = state.log.length ? log.scrollHeight : 0;
        if (byHand) { state.open = true; save(); (small() ? close : input).focus({ preventScroll: true }); }
    };
    const hide = () => {
        panel.hidden = true;
        box.classList.remove('is-open');
        host.classList.remove('is-open');
        button.setAttribute('aria-expanded', 'false');
        state.open = false;
        save();
        button.focus({ preventScroll: true });
    };

    button.addEventListener('click', () => (panel.hidden ? show() : hide()));
    close.addEventListener('click', hide);
    restart.addEventListener('click', () => { if (busy) return; state.log = []; state.ai = ''; save(); start(); input.focus({ preventScroll: true }); });
    root.addEventListener('keydown', (event) => { if (event.key === 'Escape' && !panel.hidden) { event.stopPropagation(); hide(); } });
    const grow = () => { input.style.height = 'auto'; input.style.height = Math.min(input.scrollHeight, 110) + 'px'; };
    input.addEventListener('input', grow);
    input.addEventListener('keydown', (event) => { if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) { event.preventDefault(); form.requestSubmit(); } });
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        const question = input.value.trim();
        if (!question || busy) return;
        input.value = '';
        grow();
        ask(question);
    });
    // any link to #chat opens the window
    document.addEventListener('click', (event) => {
        const link = event.target.closest && event.target.closest('a[href$="#chat"]');
        if (link) { event.preventDefault(); if (panel.hidden) show(); }
    });
})();
