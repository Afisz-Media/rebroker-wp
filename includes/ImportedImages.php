<?php
declare(strict_types=1);

namespace Rebroker;

final class ImportedImages
{
    // Keep the original parent ID so reattaching a file does not transfer ownership.
    private const OWNER_META = '_rebroker_imported';

    public static function mark(int $attachmentId, int $postId, ?string $url = null): void
    {
        if ($url !== null) {
            update_post_meta($attachmentId, '_source_url', esc_url_raw($url));
        }
        update_post_meta($attachmentId, self::OWNER_META, $postId);
    }

    public static function findByUrl(int $postId, string $url): int|\WP_Error|null
    {
        $id = self::replaceableIds($postId, esc_url_raw($url))[0] ?? null;
        if ($id && !self::canRemove($postId, $id)) {
            return new \WP_Error('rest_forbidden', 'Cannot replace this attachment', ['status' => 403]);
        }
        return $id;
    }

    // Both callers have checked the parent, import marker and shared thumbnails.
    private static function canRemove(int $postId, int $attachmentId): bool
    {
        if (!current_user_can(Capabilities::IMAGES, $postId) || !current_user_can('edit_post', $postId)) {
            return current_user_can('delete_post', $attachmentId);
        }

        // Map only core's blog permissions for this check. Keep any additional restrictions,
        // including do_not_allow, and never grant delete_posts to the integration account.
        $map = static function (array $caps, string $cap, int $userId, array $args) use ($attachmentId): array {
            if ($cap !== 'delete_post' || ($args[0] ?? 0) !== $attachmentId || $userId !== get_current_user_id()) {
                return $caps;
            }
            $caps = array_diff($caps, ['delete_posts', 'delete_others_posts', 'delete_published_posts', 'delete_private_posts']);
            $caps[] = Capabilities::IMAGES;
            return array_values($caps);
        };
        add_filter('map_meta_cap', $map, 1, 4);
        try {
            return current_user_can('delete_post', $attachmentId);
        } finally {
            remove_filter('map_meta_cap', $map, 1);
        }
    }

    public static function deleteForPost(int $postId): int
    {
        // Core empties expired trash without a logged-in user.
        $expired = doing_action('wp_scheduled_delete') && !get_current_user_id()
            && get_post_status($postId) === 'trash';
        $count = 0;
        foreach (self::replaceableIds($postId) as $id) {
            if (($expired || self::canRemove($postId, $id)) && wp_delete_attachment($id, true)) {
                ++$count;
            }
        }
        return $count;
    }

    /** @return list<int> */
    private static function replaceableIds(int $postId, ?string $url = null): array
    {
        if ($postId <= 0 || !in_array(get_post_type($postId), ['oferta', 'agent'], true)) {
            return [];
        }

        $ids = get_posts([
            'post_type' => 'attachment',
            'post_status' => 'inherit',
            'post_parent' => $postId,
            'post_mime_type' => 'image',
            'posts_per_page' => -1,
            'fields' => 'ids',
        ]);
        if (!$ids) {
            return [];
        }

        // Limit the lookup by parent first. A source URL alone cannot prove ownership.
        // Match paths exactly even when the database collation ignores case.
        update_meta_cache('post', $ids);
        $ids = array_filter($ids, static fn($id) =>
            get_post_meta($id, self::OWNER_META, true) === (string) $postId
            && ($url === null || get_post_meta($id, '_source_url', true) === $url)
        );
        if (!$ids) {
            return [];
        }

        // WordPress removes all thumbnail references when an attachment is deleted.
        global $wpdb;
        $shared = $wpdb->get_col($wpdb->prepare(
            "SELECT meta_value FROM {$wpdb->postmeta}
             WHERE meta_key = '_thumbnail_id' AND post_id <> %d AND meta_value IN ("
                . implode(', ', array_fill(0, count($ids), '%s')) . ')',
            array_merge([$postId], $ids)
        ));
        if ($wpdb->last_error !== '') {
            return [];
        }
        return array_values(array_diff($ids, $shared));
    }
}
