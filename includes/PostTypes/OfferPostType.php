<?php
declare(strict_types=1);

namespace Rebroker\PostTypes;

use Rebroker\PostTypes\Config\OfferMetaFields;
use Rebroker\PostTypes\Renderer\MetaBoxRenderer;
use Rebroker\PostTypes\Renderer\MetaColumn;
use Rebroker\PostTypes\Sanitizer\MetaFieldSanitizer;

use function add_action;
use function add_meta_box;
use function wp_enqueue_style;
// Use register_extended_post_type instead of register_post_type
use function register_extended_post_type;

class OfferPostType
{
    use SavesMetaFields;

    private const POST_TYPE = 'oferta';
    private const NONCE_ACTION = 'oferta_meta_box';
    private const NONCE_NAME = 'oferta_meta_box_nonce';

    private MetaBoxRenderer $renderer;
    private MetaFieldSanitizer $sanitizer;
    private OfferMetaFields $config;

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
        add_action('admin_enqueue_scripts', [$this, 'agentNotice']);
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
                'title' => __('Photo', 'rebroker'),
                'featured_image' => 'thumbnail',
                'width' => 180,
            ],
            'title' => [
                'title' => __('Title', 'rebroker'),
            ],
            'offer_sign' => MetaColumn::sortable(__('Listing number', 'rebroker'), 'sign'),
        ];

        // Add offer_location column only if rebroker theme is active
        if ($is_rebroker_theme) {
            $admin_cols['offer_location'] = [
                'title' => __('Location', 'rebroker'),
                'function' => static function (\WP_Post $post): void {
                    echo esc_html(\Rebroker\rebroker_get_offer_location_for_admin_column($post));
                },
            ];
        }

        // Add remaining columns
        $admin_cols['offer_price'] = MetaColumn::sortable(__('Price', 'rebroker'), 'price');
        $admin_cols['offer_area'] = MetaColumn::sortable(__('Area', 'rebroker'), 'area');

        register_extended_post_type(self::POST_TYPE, [
            'menu_icon' => 'dashicons-portfolio',
            'capability_type' => \Rebroker\Capabilities::OFFER,
            'map_meta_cap' => true,
            'supports' => ['title', 'thumbnail', 'editor', 'custom-fields'],
            'show_in_rest' => true,
            'show_in_menu' => \Rebroker\Admin\RebrokerPage::SLUG,
            'rewrite' => [
                'permastruct' => 'oferty/%offer_type%/%postname%_%post_id%',
            ],
            'labels' => [
                'add_new' => __('Add new listing', 'rebroker'),
                'add_new_item' => __('Add new listing', 'rebroker'),
                'edit_item' => __('Edit listing', 'rebroker'),
                'new_item' => __('New listing', 'rebroker'),
                'view_item' => __('View listing', 'rebroker'),
                'view_items' => __('View listings', 'rebroker'),
                'search_items' => __('Search listings', 'rebroker'),
                'not_found' => __('No listings found', 'rebroker'),
                'not_found_in_trash' => __('No listings found in Trash', 'rebroker'),
                'all_items' => __('Listings', 'rebroker'),
                'archives' => __('Listing archives', 'rebroker'),
                'attributes' => __('Listing attributes', 'rebroker'),
                'insert_into_item' => __('Insert into listing', 'rebroker'),
                'uploaded_to_this_item' => __('Uploaded to this listing', 'rebroker'),
                'featured_image' => __('Listing photo', 'rebroker'),
                'set_featured_image' => __('Set listing photo', 'rebroker'),
                'remove_featured_image' => __('Remove listing photo', 'rebroker'),
                'use_featured_image' => __('Use as listing photo', 'rebroker'),
                'filter_items_list' => __('Filter listings', 'rebroker'),
                'filter_by_date' => __('Filter by date', 'rebroker'),
                'items_list_navigation' => __('Listings list navigation', 'rebroker'),
                'items_list' => __('Listings list', 'rebroker'),
                'item_published' => __('Listing published', 'rebroker'),
                'item_published_privately' => __('Listing published privately', 'rebroker'),
                'item_reverted_to_draft' => __('Listing reverted to draft', 'rebroker'),
                'item_trashed' => __('Listing moved to Trash', 'rebroker'),
                'item_scheduled' => __('Listing scheduled', 'rebroker'),
                'item_updated' => __('Listing updated', 'rebroker'),
                'item_link' => __('Listing link', 'rebroker'),
                'item_link_description' => __('Listing link', 'rebroker'),
            ],
            'admin_cols' => $admin_cols,
            'admin_filters' => [
                'offer_type' => [
                    'title' => __('Property type', 'rebroker'),
                    'taxonomy' => 'offer_type',
                ],
                'offer_sign' => [
                    'title' => __('Listing number', 'rebroker'),
                    'meta_search_key' => 'sign',
                ],

            ],
        ], [
            'singular' => __('Listing', 'rebroker'),
            'plural' => __('Listings', 'rebroker'),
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

    public function agentNotice(string $hook): void
    {
        if (!in_array($hook, ['edit.php', 'post-new.php', 'post.php'], true)
            || get_current_screen()->post_type !== self::POST_TYPE || wp_count_posts('agent')->publish) {
            return;
        }

        $editor = $hook !== 'edit.php';
        $canAdd = current_user_can(get_post_type_object('agent')->cap->create_posts);
        $url = $canAdd ? admin_url('post-new.php?post_type=agent') : '';
        $message = $canAdd
            ? __('First add and publish an agent. Then select the agent assigned to the listing.', 'rebroker')
            : __('No agents are published. Ask an administrator to publish an agent before assigning the listing.', 'rebroker');
        $label = $editor ? __('Add agent in a new tab', 'rebroker') : __('Add agent', 'rebroker');
        $block = $editor && get_current_screen()->is_block_editor();
        if (!$block) {
            wp_add_inline_style('common', '
                #rebroker-agent-notice { background: #fff1f1; }
                #rebroker-agent-notice p { font-size: 14px; color: #962126; }
                #rebroker-agent-notice a { margin-inline-start: 6px; font-weight: 600; }
            ');
            add_action('admin_notices', static function () use ($message, $url, $label, $editor): void {
                ?>
                <div id="rebroker-agent-notice" class="notice notice-error">
                    <p><strong><?php echo esc_html($message); ?></strong>
                        <?php if ($url) : ?>
                            <a href="<?php echo esc_url($url); ?>" <?php if ($editor) : ?>target="_blank" rel="noopener"<?php endif; ?>><?php echo esc_html($label); ?></a>
                        <?php endif; ?>
                    </p>
                </div>
                <?php
            });
        }
        if ($editor) {
            wp_enqueue_script('rebroker-agent-notice', REBROKER_PLUGIN_URL . 'assets/js/agent-notice.js',
                ['wp-dom-ready', 'wp-data', 'wp-notices', 'wp-api-fetch', 'wp-html-entities'], REBROKER_VERSION, true);
            wp_localize_script('rebroker-agent-notice', 'rebrokerAgentNotice', [
                'block' => $block,
                'message' => $message,
                'label' => $label,
                'url' => $url,
                'route' => rest_get_route_for_post_type_items('agent'),
                'fallback' => __('Agent', 'rebroker'),
            ]);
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
