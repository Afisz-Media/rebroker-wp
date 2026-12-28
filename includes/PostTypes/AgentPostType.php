<?php
declare(strict_types=1);

namespace Rebroker\PostTypes;

use Rebroker\PostTypes\Config\AgentMetaFields;
use Rebroker\PostTypes\Renderer\MetaBoxRenderer;
use Rebroker\PostTypes\Sanitizer\MetaFieldSanitizer;

use function register_extended_post_type;
use function add_action;
use function add_meta_box;
use function wp_enqueue_style;

class AgentPostType
{
    use SavesMetaFields;

    private const POST_TYPE = 'agent';
    private const NONCE_ACTION = 'agent_meta_box';
    private const NONCE_NAME = 'agent_meta_box_nonce';

    private MetaBoxRenderer $renderer;
    private MetaFieldSanitizer $sanitizer;
    private AgentMetaFields $config;

    public function __construct()
    {
        $this->config = new AgentMetaFields();
        $this->renderer = new MetaBoxRenderer($this->config, self::NONCE_ACTION, self::NONCE_NAME);
        $this->sanitizer = new MetaFieldSanitizer();
    }

    public function register(): void
    {
        $this->register_post_type();
        $this->register_hooks();
    }

    private function register_hooks(): void
    {
        add_action('add_meta_boxes', [$this, 'register_meta_boxes']);
        add_action('save_post_' . self::POST_TYPE, [$this, 'save_meta_fields'], 10, 1);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_styles']);
    }

    private function register_post_type(): void
    {
       register_extended_post_type(self::POST_TYPE, [
            'menu_icon' => 'dashicons-businessperson',
            'capability_type' => \Rebroker\Capabilities::AGENT,
            'map_meta_cap' => true,
            'supports' => ['title', 'thumbnail', 'editor', 'custom-fields'],
            'show_in_rest' => true,
            'show_in_menu' => \Rebroker\Admin\RebrokerPage::SLUG,
            'has_archive' => true,
            'labels' => [
                'add_new' => __('Add new agent', 'rebroker'),
                'add_new_item' => __('Add new agent', 'rebroker'),
                'edit_item' => __('Edit agent', 'rebroker'),
                'new_item' => __('New agent', 'rebroker'),
                'view_item' => __('View agent', 'rebroker'),
                'view_items' => __('View agents', 'rebroker'),
                'search_items' => __('Search agents', 'rebroker'),
                'not_found' => __('No agents found', 'rebroker'),
                'not_found_in_trash' => __('No agents found in Trash', 'rebroker'),
                'all_items' => __('Agents', 'rebroker'),
                'archives' => __('Agent archives', 'rebroker'),
                'attributes' => __('Agent attributes', 'rebroker'),
                'insert_into_item' => __('Insert into agent', 'rebroker'),
                'uploaded_to_this_item' => __('Uploaded to this agent', 'rebroker'),
                'featured_image' => __('Agent photo', 'rebroker'),
                'set_featured_image' => __('Set agent photo', 'rebroker'),
                'remove_featured_image' => __('Remove agent photo', 'rebroker'),
                'use_featured_image' => __('Use as agent photo', 'rebroker'),
                'filter_items_list' => __('Filter agents', 'rebroker'),
                'filter_by_date' => __('Filter by date', 'rebroker'),
                'items_list_navigation' => __('Agents list navigation', 'rebroker'),
                'items_list' => __('Agents list', 'rebroker'),
                'item_published' => __('Agent published', 'rebroker'),
                'item_published_privately' => __('Agent published privately', 'rebroker'),
                'item_reverted_to_draft' => __('Agent reverted to draft', 'rebroker'),
                'item_trashed' => __('Agent moved to Trash', 'rebroker'),
                'item_scheduled' => __('Agent scheduled', 'rebroker'),
                'item_updated' => __('Agent updated', 'rebroker'),
                'item_link' => __('Agent link', 'rebroker'),
                'item_link_description' => __('Agent link', 'rebroker'),
            ],
            'admin_cols' => [
                'agent_photo' => [
                    'title' => __('Photo', 'rebroker'),
                    'featured_image' => 'thumbnail',
                    'width' => 60,
                ],
                'agent_phone' => [
                    'title' => __('Phone', 'rebroker'),
                    'meta_key' => 'phone',
                ],
                'agent_email' => [
                    'title' => __('Email', 'rebroker'),
                    'meta_key' => 'email',
                ],
            ],
        ], [
            'singular' => __('Agent', 'rebroker'),
            'plural' => __('Agents', 'rebroker'),
            'slug' => 'agenci',
        ]);
    }

    public function register_meta_boxes(): void
    {
        $metaboxes = AgentMetaFields::getMetaboxes();

        foreach ($metaboxes as $id => $metabox) {
            add_meta_box(
                'agent_' . $id,
                $metabox['title'],
                [$this->renderer, 'render'],
                self::POST_TYPE,
                $metabox['context'] ?? 'normal',
                $metabox['priority'] ?? 'default',
                ['id' => $id]
            );
        }
    }

    public function enqueue_admin_styles(string $hook): void
    {
        global $post;

        if (
            ($hook === 'post-new.php' || $hook === 'post.php')
            && isset($post->post_type)
            && $post->post_type === self::POST_TYPE
        ) {
            wp_enqueue_style(
                'rebroker-admin',
                \REBROKER_PLUGIN_URL . 'assets/css/admin.css',
                [],
                \REBROKER_VERSION
            );
        }
    }
}
