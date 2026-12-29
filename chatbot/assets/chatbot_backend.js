/* Chatbot: backend */
$(document).on('rex:ready', (event, container) => {
    const root = container[0] || document;
    root.querySelectorAll('[data-cbb-confirm]').forEach((form) => form.addEventListener('submit', (e) => { if (!confirm(form.dataset.cbbConfirm)) e.preventDefault(); }));
    root.querySelectorAll('[data-cbb-all]').forEach((all) => all.addEventListener('change', () => all.closest('form').querySelectorAll('[name="faq[]"]').forEach((box) => { box.checked = all.checked; })));
    root.querySelectorAll('[name=ai_provider]').forEach((radio) => radio.addEventListener('change', () => root.querySelectorAll('[data-cbb-provider]').forEach((box) => { box.hidden = box.dataset.cbbProvider !== radio.value; })));
    root.querySelectorAll('[data-cbb-model]').forEach((button) => button.addEventListener('click', () => { button.closest('.cbb-line').querySelector('input').value = button.dataset.cbbModel; }));
    root.querySelectorAll('[data-cbb-write]').forEach((form) => form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const boxes = [...form.querySelectorAll('[name="faq[]"]:checked')], info = form.querySelector('.cbb-progress'), text = info.querySelector('span'), bar = info.querySelector('progress'), button = form.querySelector('.btn-save');
        if (!boxes.length) return;
        button.disabled = true;
        info.hidden = false;
        bar.max = boxes.length;
        let count = 0;
        for (const [i, box] of boxes.entries()) {
            bar.value = i;
            text.textContent = info.dataset.running.replace('{0}', i + 1).replace('{1}', boxes.length).replace('{2}', count);
            const body = new FormData(form);
            body.delete('faq[]');
            body.append('func', 'write');
            body.append('article', box.value);
            body.append('lang', box.dataset.lang);
            const reply = await fetch(form.action, { method: 'POST', body }).then((r) => r.json()).catch(() => ({ count: null, problem: '' }));
            if (reply.count === null) {
                text.textContent = info.dataset.stopped.replace('{0}', count) + ' ' + reply.problem;
                button.disabled = false;
                return;
            }
            count += reply.count;
            box.checked = false;
        }
        location.href = form.querySelector('.btn-abort').href;
    }));
    root.querySelectorAll('[data-cbb-search]').forEach((input) => input.addEventListener('input', () => {
        const words = input.value.toLowerCase().split(/\s+/).filter(Boolean);
        document.querySelectorAll('.cbb-table tbody tr').forEach((row) => { row.hidden = !words.every((word) => row.textContent.toLowerCase().includes(word)); });
    }));
});
