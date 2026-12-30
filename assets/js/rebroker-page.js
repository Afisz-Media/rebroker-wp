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
