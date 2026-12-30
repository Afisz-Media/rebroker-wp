<?php
declare(strict_types=1);

namespace Rebroker\Admin;

final class OfferGallery
{
    private const PHOTOS = '_offer_photos';
    private const PLANS = '_offer_plans';

    public function register(): void
    {
        add_action('after_setup_theme', static function (): void {
            // Modern registers both callbacks in functions.php. Keep its other editor features.
            remove_action('add_meta_boxes', 'rebroker_add_attached_images_meta_box');
            remove_action('save_post', 'rebroker_save_attached_images_meta_box');
        }, 99);
        add_action('add_meta_boxes_oferta', function (\WP_Post $post): void {
            if ($this->canEdit($post->ID)) {
                add_meta_box('rebroker-gallery', __('Listing photos', 'rebroker'), [$this, 'render'], 'oferta', 'normal', 'high');
            }
        });
        add_action('admin_enqueue_scripts', [$this, 'enqueue']);
        add_action('save_post_oferta', [$this, 'save']);
    }

    private function canEdit(int $postId): bool
    {
        return current_user_can('edit_post', $postId) && current_user_can('upload_files');
    }

    public function enqueue(string $hook): void
    {
        global $post;
        if (!in_array($hook, ['post.php', 'post-new.php'], true) || !$post instanceof \WP_Post
            || $post->post_type !== 'oferta' || !$this->canEdit($post->ID)) {
            return;
        }

        wp_enqueue_media(['post' => $post]);
        wp_enqueue_style('rebroker-gallery', REBROKER_PLUGIN_URL . 'assets/css/offer-gallery.css', [], REBROKER_VERSION);
        wp_enqueue_script('rebroker-gallery', REBROKER_PLUGIN_URL . 'assets/js/offer-gallery.js', ['media-editor', 'jquery-ui-sortable'], REBROKER_VERSION, true);
    }

    public function render(\WP_Post $post): void
    {
        wp_nonce_field('rebroker_gallery_' . $post->ID, 'rebroker_gallery_nonce', false);
        ?>
        <div class="rb-gallery" data-post="<?php echo esc_attr($post->ID); ?>" data-cover="<?php echo esc_attr(get_post_thumbnail_id($post)); ?>">
            <p><?php esc_html_e('Upload images here or select images already uploaded to this listing. Drag to reorder or use the arrows. The first photo becomes the featured image if none is set.', 'rebroker'); ?></p>
            <?php $this->section($post->ID, self::PHOTOS, __('Add photos', 'rebroker')); ?>
            <h3><?php esc_html_e('Floor plans', 'rebroker'); ?></h3>
            <?php $this->section($post->ID, self::PLANS, __('Add floor plans', 'rebroker')); ?>
            <p class="description"><?php esc_html_e('Save the listing to apply your changes. Removing an image here keeps the file in the Media Library.', 'rebroker'); ?></p>
            <template>
                <li>
                    <img alt="" draggable="false">
                    <div class="rb-gallery-tools">
                        <button type="button" class="button" data-action="earlier" aria-label="<?php esc_attr_e('Move earlier', 'rebroker'); ?>">←</button>
                        <button type="button" class="button" data-action="later" aria-label="<?php esc_attr_e('Move later', 'rebroker'); ?>">→</button>
                        <button type="button" class="button-link-delete" data-action="remove"><?php esc_html_e('Remove', 'rebroker'); ?></button>
                    </div>
                    <button type="button" class="button" data-action="feature"><?php esc_html_e('Set as featured', 'rebroker'); ?></button>
                    <strong hidden><?php esc_html_e('Featured photo', 'rebroker'); ?></strong>
                </li>
            </template>
        </div>
        <?php
    }

    private function section(int $postId, string $key, string $label): void
    {
        $items = [];
        foreach (explode('|', (string) get_post_meta($postId, $key, true)) as $id) {
            $id = (int) $id;
            if ($id > 0 && wp_attachment_is_image($id) && current_user_can('read_post', $id)) {
                $items[$id] = ['id' => $id, 'url' => wp_get_attachment_image_url($id, 'thumbnail'), 'title' => get_the_title($id)];
            }
        }
        ?>
        <div class="rb-gallery-section" data-images="<?php echo esc_attr(wp_json_encode(array_values($items))); ?>">
            <input type="hidden" name="rebroker_gallery[<?php echo esc_attr($key); ?>]" disabled>
            <ul aria-label="<?php echo esc_attr($label); ?>"></ul>
            <button type="button" class="button button-secondary rb-gallery-add"><?php echo esc_html($label); ?></button>
        </div>
        <?php
    }

    public function save(int $postId): void
    {
        if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || !isset($_POST['rebroker_gallery_nonce'])
            || !is_string($_POST['rebroker_gallery_nonce'])
            || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['rebroker_gallery_nonce'])), 'rebroker_gallery_' . $postId)
            || !$this->canEdit($postId)) {
            return;
        }

        foreach ([self::PHOTOS, self::PLANS] as $key) {
            // Only changed sections are submitted. An unrelated edit must not reset a CRM gallery.
            if (!isset($_POST['rebroker_gallery'][$key]) || !is_string($_POST['rebroker_gallery'][$key])) {
                continue;
            }
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validate each ID below. Stripping invalid text could turn it into a request to empty the gallery.
            $value = wp_unslash($_POST['rebroker_gallery'][$key]);
            $previous = explode('|', (string) get_post_meta($postId, $key, true));
            $ids = $value === '' ? [] : array_unique(explode('|', $value));
            foreach ($ids as $id) {
                if ((int) $id < 1 || (string) (int) $id !== $id) {
                    continue 2;
                }
                $image = get_post((int) $id);
                // Modern also allowed images already used by another post. Keep those references,
                // but apply the same parent requirement as the CRM API to all new images.
                if (!$image || $image->post_type !== 'attachment' || $image->post_status !== 'inherit'
                    || !wp_attachment_is_image($image) || !current_user_can('read_post', $image->ID)
                    || ((int) $image->post_parent !== $postId && !in_array($id, $previous, true))) {
                    continue 2;
                }
            }

            if ($ids) {
                update_post_meta($postId, $key, implode('|', $ids));
            } else {
                delete_post_meta($postId, $key);
            }
            if ($key !== self::PHOTOS) {
                continue;
            }

            // The editor updates WordPress's native featured image. Preserve a separate cover.
            $cover = (string) get_post_thumbnail_id($postId);
            if ($cover && (!in_array($cover, $previous, true) || in_array($cover, $ids, true))) {
                continue;
            }
            if ($ids) {
                set_post_thumbnail($postId, (int) $ids[0]);
            } elseif ($cover) {
                delete_post_thumbnail($postId);
            }
        }
    }
}
