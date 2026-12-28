(() => {
    const button = document.querySelector('.rebroker-page [data-clipboard-target]');
    if (!button) return;

    const label = button.querySelector('[role="status"]');
    const original = label.textContent;
    const clipboard = new ClipboardJS(button);
    let timer;
    function feedback(message) {
        clearTimeout(timer);
        label.textContent = message;
        timer = setTimeout(() => { label.textContent = original; }, 3000);
    }
    clipboard.on('success', event => {
        event.clearSelection();
        feedback(button.dataset.success);
    });
    clipboard.on('error', () => {
        document.getElementById('rb-api').select();
        feedback(button.dataset.error);
    });
})();
