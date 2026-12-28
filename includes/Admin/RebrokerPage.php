<?php
declare(strict_types=1);

namespace Rebroker\Admin;

final class RebrokerPage
{
    public const SLUG = 'rebroker';
    private const CAPABILITY = 'manage_options';

    public function register(): void
    {
        // Let WordPress register the post type links before adding the admin-only dashboard.
        add_action('admin_menu', [$this, 'addPage'], 11);
        add_filter('plugin_action_links_' . plugin_basename(REBROKER_PLUGIN_FILE), [$this, 'addLink']);
    }

    public function addPage(): void
    {
        global $pagenow, $plugin_page;

        if ($pagenow === 'options-general.php' && $plugin_page === self::SLUG && current_user_can(self::CAPABILITY)) {
            wp_safe_redirect(admin_url('admin.php?page=' . self::SLUG));
            exit;
        }

        // WordPress checks the parent capability when opening a post type list.
        $capability = self::CAPABILITY;
        if (!current_user_can($capability)) {
            foreach (['oferta', 'agent'] as $type) {
                $edit = get_post_type_object($type)->cap->edit_posts;
                if (current_user_can($edit)) {
                    $capability = $edit;
                    break;
                }
            }
            if ($capability === self::CAPABILITY) {
                return;
            }
        }
        add_menu_page('Rebroker', 'Rebroker', $capability, self::SLUG, '', 'dashicons-building', 26);
        $hook = add_submenu_page(self::SLUG, 'Rebroker', __('Dashboard', 'rebroker'), self::CAPABILITY, self::SLUG, [$this, 'render'], 0);
        if (!$hook) {
            return;
        }

        add_action('load-' . $hook, static function (): void {
            wp_enqueue_style('rebroker-page', REBROKER_PLUGIN_URL . 'assets/css/rebroker-page.css', [], REBROKER_VERSION);
            wp_enqueue_script('rebroker-page', REBROKER_PLUGIN_URL . 'assets/js/rebroker-page.js', ['clipboard'], REBROKER_VERSION, true);
        });
    }

    public function addLink(array $links): array
    {
        if (current_user_can(self::CAPABILITY)) {
            $url = admin_url('admin.php?page=' . self::SLUG);
            $links[] = '<a href="' . esc_url($url) . '">' . esc_html__('Rebroker dashboard', 'rebroker') . '</a>';
        }
        return $links;
    }

    public function render(): void
    {
        if (!current_user_can(self::CAPABILITY)) {
            return;
        }

        $types = [
            'oferta' => [__('Listings', 'rebroker'), 'admin-home', __('Add listing', 'rebroker')],
            'agent' => [__('Agents', 'rebroker'), 'groups', __('Add agent', 'rebroker')],
        ];
        ?>
        <div class="wrap rebroker-page">
            <div class="rb-header">
                <h1>Rebroker <span class="rb-version"><?php echo esc_html(REBROKER_VERSION); ?></span></h1>
                <div class="rb-actions">
                    <?php foreach ($types as $type => [, , $add]) : ?>
                        <?php if (current_user_can(get_post_type_object($type)->cap->create_posts)) : ?>
                            <a class="button <?php echo $type === 'oferta' ? 'button-primary' : ''; ?>" href="<?php echo esc_url(admin_url('post-new.php?post_type=' . $type)); ?>">
                                <span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><?php echo esc_html($add); ?>
                            </a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
            <hr class="wp-header-end">

            <div class="rb-grid">
                <?php foreach ($types as $type => [$label, $icon]) : ?>
                    <?php
                    if (!current_user_can(get_post_type_object($type)->cap->edit_posts)) {
                        continue;
                    }
                    $count = wp_count_posts($type, 'readable');
                    ?>
                    <a class="rb-panel rb-summary rb-<?php echo esc_attr($type); ?>" href="<?php echo esc_url(admin_url('edit.php?post_type=' . $type)); ?>">
                        <span class="rb-icon dashicons dashicons-<?php echo esc_attr($icon); ?>" aria-hidden="true"></span>
                        <span>
                            <strong><?php echo esc_html($label); ?></strong>
                            <span class="rb-counts">
                                <?php
                                // translators: %s: Number of published posts.
                                echo esc_html(sprintf(__('Published: %s', 'rebroker'), number_format_i18n((int) $count->publish)));
                                ?>
                                <span>
                                    <?php
                                    // translators: %s: Number of draft posts.
                                    echo esc_html(sprintf(__('Drafts: %s', 'rebroker'), number_format_i18n((int) $count->draft)));
                                    ?>
                                </span>
                            </span>
                        </span>
                        <span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
                    </a>
                <?php endforeach; ?>
            </div>

            <section class="rb-panel rb-import">
                <h2><?php esc_html_e('Import listings automatically from your CRM', 'rebroker'); ?></h2>
                <p><?php esc_html_e('Add a listing, change a price or replace photos in your CRM. Rebroker API updates your website automatically on the next export.', 'rebroker'); ?></p>
                <p><?php esc_html_e('We support EstiCRM, ASARI, IMO and other compatible systems. The annual fee depends on the number of active listings.', 'rebroker'); ?></p>
                <div class="rb-actions">
                    <a class="button button-primary" rel="noreferrer" href="https://rebroker.pl/kontakt/">
                        <?php esc_html_e('Request CRM setup', 'rebroker'); ?>
                        <span class="dashicons dashicons-external" aria-hidden="true"></span>
                    </a>
                    <a class="rb-link" rel="noreferrer" href="https://rebroker.pl/cennik/"><?php esc_html_e('View pricing', 'rebroker'); ?> <span class="dashicons dashicons-external" aria-hidden="true"></span></a>
                </div>
                <label for="rb-api"><?php esc_html_e('API address for Rebroker setup', 'rebroker'); ?></label>
                <div class="rb-copy">
                    <input type="text" id="rb-api" value="<?php echo esc_attr(rest_url('rebroker/v1/')); ?>" readonly>
                    <button class="button hide-if-no-js" type="button" data-clipboard-target="#rb-api" data-success="<?php esc_attr_e('Copied', 'rebroker'); ?>" data-error="<?php esc_attr_e('Select and copy the address manually.', 'rebroker'); ?>">
                        <span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
                        <span role="status"><?php esc_html_e('Copy address', 'rebroker'); ?></span>
                    </button>
                </div>
            </section>
        </div>
        <?php
    }
}
