(() => {
    const form = document.querySelector('.rebroker-page .rb-inquiry');
    if (!form) return;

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
