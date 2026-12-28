<?php
declare(strict_types=1);

namespace Rebroker\Admin;

final class DeletionActions
{
    private const ACTION = 'rebroker_delete';

    public function register(): void
    {
        add_filter('post_row_actions', [$this, 'rowActions'], 10, 2);
        add_filter('page_row_actions', [$this, 'rowActions'], 10, 2);
        foreach (DeletionSettings::TYPES as $type) {
            add_filter("bulk_actions-edit-$type", function (array $actions) use ($type): array {
                if ((isset($actions['trash']) || isset($actions['delete'])) && DeletionSettings::bypassTrash($type)) {
                    unset($actions['trash'], $actions['delete']);
                    $actions[self::ACTION] = __('Delete permanently', 'rebroker');
                }
                return $actions;
            });
            add_filter("handle_bulk_actions-edit-$type", [$this, 'handleDeletion'], 10, 3);
        }
        add_action('admin_enqueue_scripts', [$this, 'editorAction']);
    }

    private static function confirmationUrl(\WP_Post $post): string
    {
        return add_query_arg([
            'post_type' => $post->post_type,
            'action' => self::ACTION,
            'ids' => $post->ID,
            '_wpnonce' => wp_create_nonce('bulk-posts'),
        ], admin_url('edit.php'));
    }

    public function rowActions(array $actions, \WP_Post $post): array
    {
        if ((!isset($actions['trash']) && !isset($actions['delete'])) || !DeletionSettings::bypassTrash($post->post_type)) {
            return $actions;
        }
        unset($actions['trash']);
        $actions['delete'] = sprintf(
            '<a class="submitdelete" href="%s" aria-label="%s">%s</a>',
            esc_url(self::confirmationUrl($post)),
            // translators: %s: Post title.
            esc_attr(sprintf(__('Permanently delete “%s”', 'rebroker'), $post->post_title)),
            esc_html__('Delete permanently', 'rebroker')
        );
        return $actions;
    }

    public function editorAction(string $hook): void
    {
        global $post;
        if (!in_array($hook, ['post.php', 'post-new.php'], true) || !$post instanceof \WP_Post
            || !DeletionSettings::bypassTrash($post->post_type) || !current_user_can('delete_post', $post->ID)) {
            return;
        }

        $url = self::confirmationUrl($post);
        if (get_current_screen()->is_block_editor()) {
            wp_enqueue_script('rebroker-delete', REBROKER_PLUGIN_URL . 'assets/js/rebroker-delete.js', ['wp-hooks'], REBROKER_VERSION, true);
            wp_localize_script('rebroker-delete', 'rebrokerDelete', [
                'url' => $url,
                'label' => __('Delete permanently', 'rebroker'),
            ]);
            return;
        }

        // The classic editor uses a native link rather than a REST request.
        $id = $post->ID;
        add_filter('get_delete_post_link', static function ($link, $postId) use ($url, $id) {
            return $postId === $id ? esc_url($url) : $link;
        }, 10, 2);
        add_filter('gettext', static function ($translation, $text, $domain) {
            if ($domain === 'default' && $text === 'Move to Trash') {
                return __('Delete permanently', 'rebroker');
            }
            return $translation;
        }, 10, 3);
    }

    // edit.php validates the bulk-posts nonce before calling this filter.
    public function handleDeletion(string $redirect, string $action, array $items): string
    {
        if ($action !== self::ACTION) {
            return $redirect;
        }

        $type = get_current_screen()->post_type;
        $ids = wp_parse_id_list($items);
        $list = add_query_arg('post_type', $type, admin_url('edit.php'));
        if (!$ids || !DeletionSettings::bypassTrash($type)) {
            wp_die(esc_html__('Deletion settings have changed. Refresh the list of posts.', 'rebroker'), 409);
        }

        $nonceAction = self::ACTION . '-' . $type . '-' . implode(',', $ids);
        $confirmed = isset($_POST['rebroker_confirm']);
        if ($confirmed) {
            check_admin_referer($nonceAction, 'rebroker_confirm');
        }

        // Validate the entire selection again before deleting the first item.
        $titles = [];
        foreach ($ids as $id) {
            $item = $id ? get_post($id) : null;
            if (!$item || $item->post_type !== $type || !current_user_can('delete_post', $id)) {
                wp_die(esc_html__('The selected posts cannot be deleted.', 'rebroker'), 403);
            }
            if (wp_check_post_lock($id)) {
                wp_die(esc_html__('Someone else is editing one of these posts. Try again later.', 'rebroker'), 409);
            }
            $titles[$id] = $item->post_title ?: __('Untitled', 'rebroker');
        }

        if ($confirmed) {
            foreach ($ids as $id) {
                if (!wp_delete_post($id, true)) {
                    wp_die(esc_html__('Some posts could not be deleted. Check the list before trying again.', 'rebroker'), 500);
                }
            }
            return add_query_arg('deleted', count($ids), $list);
        }

        global $title;
        $title = __('Confirm permanent deletion', 'rebroker');
        require ABSPATH . 'wp-admin/admin-header.php';
        ?>
        <div class="wrap">
            <h1><?php echo esc_html($title); ?></h1>
            <p><?php esc_html_e('The selected posts and their imported photos will be deleted permanently. This action cannot be undone.', 'rebroker'); ?></p>
            <ul class="ul-disc">
                <?php foreach ($titles as $id => $itemTitle) : ?>
                    <li><strong><?php echo esc_html($itemTitle); ?></strong> (ID <?php echo (int) $id; ?>)</li>
                <?php endforeach; ?>
            </ul>
            <form method="post" action="<?php echo esc_url($list); ?>">
                <input type="hidden" name="action" value="<?php echo esc_attr(self::ACTION); ?>">
                <input type="hidden" name="ids" value="<?php echo esc_attr(implode(',', $ids)); ?>">
                <?php wp_nonce_field('bulk-posts', '_wpnonce', false); ?>
                <?php wp_nonce_field($nonceAction, 'rebroker_confirm', false); ?>
                <a class="button" href="<?php echo esc_url($list); ?>"><?php esc_html_e('Cancel', 'rebroker'); ?></a>
                <button class="button button-primary" type="submit"><?php esc_html_e('Delete permanently', 'rebroker'); ?></button>
            </form>
        </div>
        <?php
        require ABSPATH . 'wp-admin/admin-footer.php';
        exit;
    }
}
