wp.domReady(() => {
    const { block, message, label, url, route, fallback } = rebrokerAgentNotice;
    const id = 'rebroker-agent-notice';
    if (block) {
        const actions = url ? [{ label, onClick: () => window.open(url, '_blank', 'noopener') }] : [];
        wp.data.dispatch('core/notices').createErrorNotice(message, { id, actions });
    }

    // An agent can be published in a second tab while the listing has unsaved edits.
    const select = document.querySelector('#oferta_assignment select[name="idAgent"]');
    if (!route || !select || select.options.length > 1) return;
    let loading = false;
    async function refreshAgents() {
        if (loading || document.hidden) return;
        loading = true;
        try {
            const agents = await wp.apiFetch({
                path: route + '?status=publish&per_page=-1&orderby=title&order=asc&_fields=id,title'
            });
            if (!agents.length || select.options.length > 1) return;
            for (const agent of agents) {
                const title = wp.htmlEntities.decodeEntities(agent.title.rendered);
                select.add(new Option(title || fallback + ' #' + agent.id, agent.id));
            }
            window.removeEventListener('focus', refreshAgents);
            document.removeEventListener('visibilitychange', refreshAgents);
            select.removeEventListener('focus', refreshAgents);
            if (block) wp.data.dispatch('core/notices').removeNotice(id);
            else document.getElementById(id)?.remove();
        } catch {
            // Leave the notice in place and retry on the next visit to this tab.
        } finally {
            loading = false;
        }
    }
    window.addEventListener('focus', refreshAgents);
    document.addEventListener('visibilitychange', refreshAgents);
    select.addEventListener('focus', refreshAgents);
});
