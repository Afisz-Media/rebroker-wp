(function ($, wp) {
    'use strict';

    $(function () {
        const gallery = document.querySelector('#rebroker-gallery .rb-gallery');
        if (!gallery) return;

        const template = gallery.querySelector('template');
        const postId = Number(gallery.dataset.post);
        const editor = document.body.classList.contains('block-editor-page') && wp.data;
        const coverId = () => {
            if (editor) return Number(wp.data.select('core/editor').getEditedPostAttribute('featured_media')) || 0;
            const field = document.getElementById('_thumbnail_id');
            return Math.max(0, Number(field ? field.value : gallery.dataset.cover));
        };

        gallery.querySelectorAll('.rb-gallery-section').forEach(section => {
            const field = section.querySelector('input');
            const photos = field.name === 'rebroker_gallery[_offer_photos]';
            const list = section.querySelector('ul');
            const add = section.querySelector('.rb-gallery-add');
            let cover = coverId();

            function refresh() {
                cover = coverId();
                Array.from(list.children).forEach((item, index) => {
                    item.querySelector('[data-action="earlier"]').disabled = index === 0;
                    item.querySelector('[data-action="later"]').disabled = index === list.children.length - 1;
                    const featured = photos && Number(item.dataset.id) === cover;
                    item.querySelector('strong').hidden = !featured;
                    item.querySelector('[data-action="feature"]').hidden = !photos || featured;
                });
            }

            function append(image) {
                if (list.querySelector('[data-id="' + Number(image.id) + '"]')) return;
                const item = template.content.firstElementChild.cloneNode(true);
                item.dataset.id = image.id;
                const img = item.querySelector('img');
                img.src = image.sizes?.thumbnail?.url || image.url;
                img.alt = image.alt || image.title || '';
                list.append(item);
            }

            function changed(feature = false) {
                const ids = Array.from(list.children, item => Number(item.dataset.id));
                field.disabled = false;
                field.value = ids.join('|');
                const current = coverId();
                if (photos && (feature || !current)) {
                    const next = ids[0] || 0;
                    if (editor) {
                        wp.data.dispatch('core/editor').editPost({ featured_media: next });
                    } else {
                        gallery.dataset.cover = next;
                        $('#_thumbnail_id').val(next || -1);
                        if (document.getElementById('postimagediv')) wp.media.featuredImage.set(next || -1);
                    }
                }
                refresh();
                $(field).trigger('change');
            }

            JSON.parse(section.dataset.images).forEach(append);
            refresh();
            if (photos && editor) {
                wp.data.subscribe(() => {
                    if (cover !== coverId()) refresh();
                });
            } else if (photos && document.getElementById('postimagediv')) {
                new MutationObserver(refresh).observe(document.getElementById('postimagediv'), { childList: true, subtree: true });
            }
            $(list).sortable({ handle: 'img', update: () => changed() });
            list.addEventListener('click', event => {
                const button = event.target.closest('button');
                if (!button) return;
                const item = button.closest('li');
                const action = button.dataset.action;
                const neighbor = item.nextElementSibling || item.previousElementSibling;
                if (action === 'remove') {
                    item.remove();
                } else if (action === 'earlier') {
                    item.previousElementSibling.before(item);
                } else if (action === 'later') {
                    item.nextElementSibling.after(item);
                } else if (action === 'feature') {
                    list.prepend(item);
                }
                changed(action === 'feature' || (action === 'remove' && Number(item.dataset.id) === coverId()));
                if (action === 'remove') {
                    (neighbor?.querySelector('[data-action="remove"]') || add).focus();
                } else {
                    (button.disabled || button.hidden ? item.querySelector('[data-action="remove"]') : button).focus();
                }
            });

            let frame;
            add.addEventListener('click', () => {
                if (!frame) {
                    frame = wp.media({
                        title: add.textContent,
                        button: { text: add.textContent },
                        library: { type: 'image', uploadedTo: postId },
                        multiple: 'add'
                    });
                    frame.on('open', () => frame.state().get('selection').reset());
                    frame.on('select', () => {
                        const count = list.children.length;
                        frame.state().get('selection').toJSON().forEach(append);
                        if (count !== list.children.length) changed();
                    });
                }
                frame.open();
            });
        });
    });
})(jQuery, wp);
