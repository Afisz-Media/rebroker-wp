<?php
declare(strict_types=1);

namespace Rebroker\API;

use Rebroker\PostTypes\Config\AgentMetaFields;
use Rebroker\PostTypes\Config\OfferMetaFields;
use function current_user_can;
use function get_the_title;
use function apply_filters;
use function get_post_meta;
use function rest_ensure_response;
use function wp_json_encode;

abstract class BaseController extends \WP_REST_Controller
{
    protected $namespace = 'rebroker/v1';
    protected string $post_type = '';
    protected const IMPORT_ID_KEY = '';
    private ?array $metaKeys = null;

    // The integration API includes contact details and other non-public post metadata.
    public function get_items_permissions_check($request): bool
    {
        return $this->canManageItems();
    }

    public function get_item_permissions_check($request): bool
    {
        return $this->canAccessPost((int) $request['id'], 'edit_post');
    }

    public function create_item_permissions_check($request): bool
    {
        if (!$this->canManageItems()) {
            return false;
        }
        $caps = get_post_type_object($this->post_type)->cap;
        // Imports publish immediately and then write metadata to the published post.
        return current_user_can($caps->create_posts) && current_user_can($caps->publish_posts)
            && current_user_can($caps->edit_published_posts);
    }

    public function update_item_permissions_check($request): bool
    {
        return $this->canAccessPost((int) $request['id'], 'edit_post');
    }

    public function delete_item_permissions_check($request): bool
    {
        return $this->canAccessPost((int) $request['id'], 'delete_post');
    }

    protected function canManageItems(): bool
    {
        $type = get_post_type_object($this->post_type);
        return $type && current_user_can($type->cap->edit_posts) && current_user_can($type->cap->edit_others_posts);
    }

    protected function canAccessPost(int $id, string $capability): bool
    {
        return $id > 0 && $this->canManageItems()
            && get_post_type($id) === $this->post_type && current_user_can($capability, $id);
    }

    protected function findByImportId(string $id): int|\WP_Error
    {
        $key = static::IMPORT_ID_KEY;
        $query = new \WP_Query([
            'post_type' => $this->post_type,
            'post_status' => ['any', 'trash'],
            'meta_key' => $key,
            'meta_value' => $id,
            'posts_per_page' => -1,
            'no_found_rows' => true,
            'update_post_term_cache' => false,
        ]);

        // A case-insensitive database may also return other text identifiers.
        $match = 0;
        foreach ($query->posts as $post) {
            if (!in_array($id, get_post_meta($post->ID, $key), true)) {
                continue;
            }
            if ($match !== 0) {
                return new \WP_Error(
                    $this->post_type === 'agent' ? 'agent_import_conflict' : 'offer_import_conflict',
                    'Multiple records have the same external ID. Check the Trash as well.',
                    ['status' => 409]
                );
            }
            $match = $post->ID;
        }
        return $match;
    }

    protected function restoreForImport(int $postId, string $targetStatus): bool|\WP_Error
    {
        if (get_post_status($postId) !== 'trash') {
            return true;
        }
        // WordPress requires delete_post to restore an item from the Trash.
        $publish = in_array($targetStatus, ['publish', 'private', 'future'], true);
        if (!$this->canAccessPost($postId, 'delete_post')
            || ($publish && !current_user_can(get_post_type_object($this->post_type)->cap->publish_posts))) {
            return new \WP_Error('rest_forbidden', 'Cannot restore this item.', ['status' => 403]);
        }

        $restored = wp_untrash_post($postId);
        if (!$restored || is_wp_error($restored) || in_array(get_post_status($postId), [false, 'trash'], true)) {
            return new \WP_Error('restore_failed', 'Unable to restore the matching item from the Trash.', ['status' => 409]);
        }
        return true;
    }

    protected function isAllowedMetaKey(string $key): bool
    {
        if ($this->metaKeys === null) {
            $groups = match ($this->post_type) {
                'agent' => AgentMetaFields::getFields(),
                'oferta' => OfferMetaFields::getFields(),
                default => [],
            };
            // The offer importer and location column use these additional fields.
            $keys = $this->post_type === 'oferta' ? ['id', 'title', 'district'] : [];
            foreach ($groups as $fields) {
                array_push($keys, ...array_keys($fields));
            }
            $this->metaKeys = array_fill_keys($keys, true);
        }

        return isset($this->metaKeys[$key]) && !is_protected_meta($key, 'post');
    }

    protected function isWritableMetaKey(string $key): bool
    {
        // Only the importer assigns the external ID used to find the next sync target.
        return $key !== static::IMPORT_ID_KEY && $this->isAllowedMetaKey($key);
    }

    protected function canAssignImportId(int $postId): bool
    {
        return $this->isAllowedMetaKey(static::IMPORT_ID_KEY)
            && (!$postId || current_user_can('edit_post_meta', $postId, static::IMPORT_ID_KEY));
    }

    protected function writableMetaFields(int $postId, array $meta, bool $import = false): array
    {
        foreach ($meta as $key => $value) {
            if (!is_string($key) || !$this->isWritableMetaKey($key)
                || !current_user_can('edit_post_meta', $postId, $key)) {
                unset($meta[$key]);
            } elseif ($import && is_array($value)) {
                $meta[$key] = implode('|', $value);
            }
        }
        return $meta;
    }

    protected function saveMetaFields(int $postId, mixed $meta, bool $import = false): void
    {
        if (!is_array($meta)) {
            return;
        }
        foreach ($this->writableMetaFields($postId, $meta, $import) as $key => $value) {
            update_post_meta($postId, $key, $value);
        }
    }

    protected function createImportedPost(array $data, array $meta): int|\WP_Error
    {
        // Field permissions require a real post ID. Defer the final hook until all fields are saved.
        $postId = wp_insert_post($data, true, false);
        if (!is_wp_error($postId)) {
            $this->saveMetaFields($postId, $meta, import: true);
            wp_after_insert_post($postId, false, null);
        }
        return $postId;
    }

    public function prepare_item_for_response($item, $request)
    {
        if (!$item instanceof \WP_Post) {
            return new \WP_Error('invalid_item', 'Item must be a WP_Post object');
        }

        $data = [
            'id' => $item->ID,
            'title' => [
                'rendered' => get_the_title($item),
            ],
            'content' => [
                'rendered' => apply_filters('the_content', $item->post_content),
            ],
            'meta' => array_filter(
                get_post_meta($item->ID),
                fn($key) => $this->isAllowedMetaKey((string) $key),
                ARRAY_FILTER_USE_KEY
            ),
        ];

        return rest_ensure_response($data);
    }

    protected function log(string $message, array $context = []): void
    {
        if (!defined('REBROKER_DEBUG') || REBROKER_DEBUG !== true) {
            return;
        }

        // Never serialize request bodies, remote URLs, file paths or exception details.
        $safe = $this->getDefaultLogContext();
        foreach (['post_id', 'agent_id', 'offer_id', 'attachment_id', 'response_code', 'returned_count', 'deleted_count'] as $key) {
            if (isset($context[$key]) && is_int($context[$key])) {
                $safe[$key] = $context[$key];
            }
        }

        error_log('[Rebroker API] ' . wp_json_encode(['message' => $message, 'context' => $safe]));
    }

    protected function getDefaultLogContext(): array
    {
        return [];
    }

    abstract public function register(): void;
}
