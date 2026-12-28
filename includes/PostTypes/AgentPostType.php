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
                'add_new' => 'Dodaj nowego agenta',
                'add_new_item' => 'Dodaj nowego agenta',
                'edit_item' => 'Edytuj agenta',
                'new_item' => 'Nowy agent',
                'view_item' => 'Zobacz agenta',
                'view_items' => 'Zobacz agentów',
                'search_items' => 'Szukaj agentów',
                'not_found' => 'Nie znaleziono agentów',
                'not_found_in_trash' => 'Nie znaleziono agentów w koszu',
                'all_items' => 'Agenci',
                'archives' => 'Archiwum agentów',
                'attributes' => 'Atrybuty agenta',
                'insert_into_item' => 'Wstaw do agenta',
                'uploaded_to_this_item' => 'Przesłane do tego agenta',
                'featured_image' => 'Zdjęcie agenta',
                'set_featured_image' => 'Ustaw zdjęcie agenta',
                'remove_featured_image' => 'Usuń zdjęcie agenta',
                'use_featured_image' => 'Użyj jako zdjęcie agenta',
                'filter_items_list' => 'Filtruj listę agentów',
                'filter_by_date' => 'Filtruj według daty',
                'items_list_navigation' => 'Nawigacja po liście agentów',
                'items_list' => 'Lista agentów',
                'item_published' => 'Agent opublikowany',
                'item_published_privately' => 'Agent opublikowany prywatnie',
                'item_reverted_to_draft' => 'Agent przywrócony do szkicu',
                'item_trashed' => 'Agent przeniesiony do kosza',
                'item_scheduled' => 'Agent zaplanowany',
                'item_updated' => 'Agent zaktualizowany',
                'item_link' => 'Link do agenta',
                'item_link_description' => 'Link do agenta',
            ],
            'admin_cols' => [
                'agent_photo' => [
                    'title' => 'Zdjęcie',
                    'featured_image' => 'thumbnail',
                    'width' => 60,
                ],
                'agent_phone' => [
                    'title' => 'Telefon',
                    'meta_key' => 'phone',
                ],
                'agent_email' => [
                    'title' => 'Email',
                    'meta_key' => 'email',
                ],
            ],
        ], [
            'singular' => 'Agent',
            'plural' => 'Agenci',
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
