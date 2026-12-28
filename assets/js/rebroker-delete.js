(() => {
    // Send the editor to the same confirmation screen as the list view.
    wp.hooks.addFilter('i18n.gettext_default', 'rebroker/delete-label', (translated, text) => {
        if (text === 'Move to trash' || text === 'Move to Trash') {
            return rebrokerDelete.label;
        }
        return translated;
    });

    document.addEventListener('click', event => {
        const button = event.target.closest('.editor-post-trash');
        if (!button || button.disabled || button.getAttribute('aria-disabled') === 'true') return;
        event.preventDefault();
        event.stopPropagation();
        window.location.assign(rebrokerDelete.url);
    }, true);
})();
