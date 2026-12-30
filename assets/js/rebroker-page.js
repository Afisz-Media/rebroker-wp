(() => {
    const form = document.querySelector('.rebroker-page .rb-inquiry');
    if (!form) return;

    const request = form.closest('details');
    const inquiryLink = document.querySelector('.rb-code-request a');
    if (request && inquiryLink) {
        const intent = form.elements['rb_inquiry[intent]'];
        // Preserve manual choices and submitted values after a validation error.
        let chosen = request.open;
        intent.addEventListener('change', () => { chosen = true; });
        request.querySelector('summary').addEventListener('click', () => {
            if (!request.open && !chosen) intent.value = 'trial';
        });
        inquiryLink.addEventListener('click', event => {
            event.preventDefault();
            if (!chosen) intent.value = 'setup';
            request.open = true;
            form.querySelector('h3').focus({ preventScroll: true });
            form.scrollIntoView({ block: 'start' });
        });
    }

    const crm = form.querySelector('#rb-crm');
    const other = form.querySelector('#rb-other');
    const range = form.querySelector('#rb-range');
    const quote = form.querySelector('.rb-quote');

    function refresh() {
        other.hidden = crm.value !== 'other';
        other.querySelector('input').required = !other.hidden;
        quote.textContent = range.selectedOptions[0]?.dataset.quote || '';
    }

    form.addEventListener('change', refresh);
    window.addEventListener('pageshow', refresh);
    refresh();
})();

(() => {
    const picker = document.querySelector('#rb-view-editor .rb-picker');
    if (!picker) return;

    const presets = picker.querySelector('.rb-presets');
    const buttons = presets.querySelectorAll('[data-rb-bundle]');
    const views = Array.from(picker.querySelectorAll('.rb-view-options input'));
    const footer = picker.querySelector('[name="rb_footer"]');
    const lists = picker.querySelector('[name="rb_footer_lists"][type="checkbox"]');

    function refresh() {
        const all = views.every(view => view.checked);
        if (lists) {
            if (!footer.checked) lists.checked = false;
            lists.disabled = !footer.checked;
        }
        buttons.forEach(button => {
            const matches = button.dataset.rbBundle === 'support'
                ? footer.checked && (!lists || lists.checked)
                : !footer.checked;
            button.setAttribute('aria-pressed', String(all && matches));
        });
    }

    buttons.forEach(button => button.addEventListener('click', () => {
        views.forEach(view => { view.checked = true; });
        footer.checked = button.dataset.rbBundle === 'support';
        if (lists) lists.checked = footer.checked;
        refresh();
    }));
    picker.addEventListener('change', refresh);
    window.addEventListener('pageshow', refresh);
    refresh();
    presets.hidden = false;
})();
