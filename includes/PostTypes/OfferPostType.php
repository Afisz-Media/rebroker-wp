<?php
declare(strict_types=1);

namespace Rebroker\PostTypes;

use Rebroker\PostTypes\Config\OfferMetaFields;
use Rebroker\PostTypes\Renderer\MetaBoxRenderer;
use Rebroker\PostTypes\Sanitizer\MetaFieldSanitizer;

use function add_action;
use function add_meta_box;
use function wp_enqueue_style;
// Use register_extended_post_type instead of register_post_type
use function register_extended_post_type;

class OfferPostType
{
    use SavesMetaFields;

    private const string POST_TYPE = 'oferta';
    private const string NONCE_ACTION = 'oferta_meta_box';
    private const string NONCE_NAME = 'oferta_meta_box_nonce';

    private readonly MetaBoxRenderer $renderer;
    private readonly MetaFieldSanitizer $sanitizer;
    private readonly OfferMetaFields $config;

    public function __construct()
    {
        $this->config = new OfferMetaFields();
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
        // Check if theme name contains "rebroker"
        $current_theme = wp_get_theme();
        $theme_name = $current_theme->get('Name');
        $is_rebroker_theme = strpos(strtolower($theme_name), 'rebroker') !== false;

        // Build admin columns array
        $admin_cols = [
            'offer_photo' => [
                'title' => 'Zdjęcie',
                'featured_image' => 'thumbnail',
                'width' => 180,
            ],
            'title' => [
                'title' => 'Tytuł',
            ],
            'offer_sign' => [
                'title' => 'Numer oferty',
                'meta_key' => 'sign',
            ],
        ];

        // Add offer_location column only if rebroker theme is active
        if ($is_rebroker_theme) {
            $admin_cols['offer_location'] = [
                'title' => 'Lokalizacja',
                'function' => static function (\WP_Post $post): void {
                    echo esc_html(\Rebroker\rebroker_get_offer_location_for_admin_column($post));
                },
            ];
        }

        // Add remaining columns
        $admin_cols['offer_price'] = [
            'title' => 'Cena',
            'meta_key' => 'price',
        ];
        $admin_cols['offer_area'] = [
            'title' => 'Powierzchnia',
            'meta_key' => 'area',
        ];

        register_extended_post_type(self::POST_TYPE, [
            'menu_icon' => 'dashicons-portfolio',
            'capability_type' => \Rebroker\Capabilities::OFFER,
            'map_meta_cap' => true,
            'supports' => ['title', 'thumbnail', 'editor', 'custom-fields'],
            'show_in_rest' => true,
            'show_in_menu' => \Rebroker\Admin\RebrokerPage::SLUG,
            'rewrite' => [
                'permastruct' => '/oferty/%offer_type%/%postname%_%post_id%',
            ],
            'labels' => [
                'add_new' => 'Dodaj nową ofertę',
                'add_new_item' => 'Dodaj nową ofertę',
                'edit_item' => 'Edytuj ofertę',
                'new_item' => 'Nowa oferta',
                'view_item' => 'Zobacz ofertę',
                'view_items' => 'Zobacz oferty',
                'search_items' => 'Szukaj ofert',
                'not_found' => 'Nie znaleziono ofert',
                'not_found_in_trash' => 'Nie znaleziono ofert w koszu',
                'all_items' => 'Oferty',
                'archives' => 'Archiwum ofert',
                'attributes' => 'Atrybuty oferty',
                'insert_into_item' => 'Wstaw do oferty',
                'uploaded_to_this_item' => 'Przesłane do tej oferty',
                'featured_image' => 'Zdjęcie oferty',
                'set_featured_image' => 'Ustaw zdjęcie oferty',
                'remove_featured_image' => 'Usuń zdjęcie oferty',
                'use_featured_image' => 'Użyj jako zdjęcie oferty',
                'filter_items_list' => 'Filtruj listę ofert',
                'filter_by_date' => 'Filtruj według daty',
                'items_list_navigation' => 'Nawigacja po liście ofert',
                'items_list' => 'Lista ofert',
                'item_published' => 'Oferta opublikowana',
                'item_published_privately' => 'Oferta opublikowana prywatnie',
                'item_reverted_to_draft' => 'Oferta przywrócona do szkicu',
                'item_trashed' => 'Oferta przeniesiona do kosza',
                'item_scheduled' => 'Oferta zaplanowana',
                'item_updated' => 'Oferta zaktualizowana',
                'item_link' => 'Link do oferty',
                'item_link_description' => 'Link do oferty',
            ],
            'admin_cols' => $admin_cols,
            'admin_filters' => [
                'offer_type' => [
                    'title' => 'Typ nieruchomości',
                    'taxonomy' => 'offer_type',
                ],
                'offer_sign' => [
                    'title' => 'Numer oferty',
                    'meta_search_key' => 'sign',
                ],

            ],
        ], [
            'singular' => 'Oferta',
            'plural' => 'Oferty',
            'slug' => 'oferty',

        ]);
    }

    public function register_meta_boxes(): void
    {
        $metaboxes = OfferMetaFields::getMetaboxes();

        foreach ($metaboxes as $id => $metabox) {
            add_meta_box(
                'oferta_' . $id,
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
