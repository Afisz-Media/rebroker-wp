<?php
declare(strict_types=1);

namespace Rebroker\Admin;

use Rebroker\Views\Renderer;
use Rebroker\Views\Templates;

final class ViewsPage
{
    private const SLUG = 'rebroker-views';
    private ?string $draft = null;
    private string $message = '';
    private bool $error = false;

    public function register(): void
    {
        add_action('admin_menu', [$this, 'menu'], 12);
        add_action('admin_init', [$this, 'checkModern']);
    }

    public static function outdated(): bool
    {
        return Templates::modern() && (false !== has_action('admin_notices', 'rebroker_plugin_required_notice')
            || false !== has_action('admin_notices', [self::class, 'modernNotice']));
    }

    public function checkModern(): void
    {
        if (self::outdated()) {
            // The old theme asks admins to install a second copy of this plugin.
            remove_action('admin_notices', 'rebroker_plugin_required_notice');
            add_action('admin_notices', [self::class, 'modernNotice']);
        }
    }

    public static function modernNotice(): void
    {
        if (current_user_can('manage_options')) {
            echo '<div class="notice notice-error"><p>' . esc_html__('Update Rebroker Modern first. This version requires the old plugin and can block your site. Contact Rebroker for a compatible theme.', 'rebroker') . '</p></div>';
        }
    }

    public function menu(): void
    {
        $label = __('Site views', 'rebroker');
        $hook = add_submenu_page(RebrokerPage::SLUG, $label, $label, 'manage_options', self::SLUG, [$this, 'render']);
        if ($hook) {
            add_action('load-' . $hook, [$this, 'handle']);
        }
    }

    private static function url(string $view): string
    {
        return admin_url('admin.php?page=' . self::SLUG . '&view=' . $view);
    }

    private static function current(): string
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab selector, also bound to the POST nonce.
        $view = isset($_GET['view']) && is_string($_GET['view']) ? sanitize_key(wp_unslash($_GET['view'])) : '';
        return isset(Templates::TYPES[$view]) ? $view : 'offers';
    }

    private static function nonce(string $view): string
    {
        return 'rebroker_views_' . get_stylesheet() . '_' . $view;
    }

    public function handle(): void
    {
        wp_enqueue_style('rebroker-page', REBROKER_PLUGIN_URL . 'assets/css/rebroker-page.css', [], REBROKER_VERSION);
        if (!current_user_can('manage_options') || Templates::modern() || !isset($_POST['rb_action'])) {
            return;
        }
        $view = self::current();
        check_admin_referer(self::nonce($view), isset($_POST['rb_switch_nonce']) ? 'rb_switch_nonce' : '_wpnonce');
        $action = is_string($_POST['rb_action']) ? sanitize_key(wp_unslash($_POST['rb_action'])) : '';
        if (in_array($action, ['enable', 'disable'], true)) {
            if (!Templates::enable($action === 'enable')) {
                $this->error = true;
                $this->message = __('Could not change the active views. Check the current setting and try again.', 'rebroker');
                return;
            }
            $url = isset($_POST['rb_dashboard']) ? admin_url('admin.php?page=' . RebrokerPage::SLUG) : self::url($view);
            wp_safe_redirect($url, 303);
            exit;
        }
        if ($action === 'restore') {
            $this->draft = Templates::original($view);
            $this->message = __('Default HTML loaded. Save to apply it.', 'rebroker');
            return;
        }
        if (!in_array($action, ['save', 'preview'], true) || !isset($_POST['rb_html']) || !is_string($_POST['rb_html'])) {
            return;
        }
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validate the complete structure below, keep invalid drafts escaped in textarea.
        $this->draft = str_replace("\r\n", "\n", wp_unslash($_POST['rb_html']));
        if (!Templates::valid($view, $this->draft)) {
            $this->error = true;
            $this->message = str_ends_with($view, 's') && substr_count($this->draft, '{{pagination}}') !== 1
                ? __('Keep exactly one {{pagination}} outside the card so visitors can reach every page. Changes were not saved.', 'rebroker')
                : __('Check the HTML tags, placeholders and size. Nothing was saved. The preview shows the saved version.', 'rebroker');
        } elseif ($action === 'save') {
            if (Templates::save($view, $this->draft)) {
                $this->message = __('HTML saved for this theme.', 'rebroker');
            } else {
                $this->error = true;
                $this->message = __('Could not save HTML. Your changes are still in the editor. Copy them before leaving this page.', 'rebroker');
            }
        } else {
            $this->message = __('Preview only. Changes have not been saved.', 'rebroker');
        }
    }

    public static function panel(bool $dashboard = true, bool $setup = false): void
    {
        $modern = Templates::modern();
        $outdated = self::outdated();
        if ($outdated) {
            return;
        }
        $enabled = Templates::enabled();
        $view = $dashboard ? 'offers' : self::current();
        ?>
        <section class="rb-panel rb-views">
            <div class="rb-header">
                <h2>
                    <?php if ($setup) : ?>
                        <span class="rb-step"><?php echo ($enabled || $modern) ? '✓' : '1'; ?></span>
                    <?php endif; ?>
                    <?php esc_html_e('Listing and agent views', 'rebroker'); ?>
                </h2>
                <?php if (!$modern) : ?>
                    <form class="rb-actions" method="post" action="<?php echo esc_url(self::url($view)); ?>">
                        <?php wp_nonce_field(self::nonce($view), 'rb_switch_nonce', false); ?>
                        <?php if ($dashboard) : ?>
                            <input type="hidden" name="rb_dashboard" value="1">
                            <a class="button" href="<?php echo esc_url(self::url($view)); ?>"><?php esc_html_e('Preview layouts', 'rebroker'); ?></a>
                        <?php endif; ?>
                        <?php if ($enabled) : ?>
                            <button class="button" name="rb_action" value="disable"><?php esc_html_e('Use theme views', 'rebroker'); ?></button>
                        <?php else : ?>
                            <button class="button button-primary" name="rb_action" value="enable"><?php esc_html_e('Enable ready-made views', 'rebroker'); ?></button>
                        <?php endif; ?>
                    </form>
                <?php endif; ?>
            </div>
            <?php if ($modern) : ?>
                <p><?php esc_html_e('Rebroker Modern provides all four views. Your theme layouts remain active.', 'rebroker'); ?></p>
            <?php elseif ($enabled) : ?>
                <p><?php esc_html_e('Rebroker views are active for this theme. Add the list links to your site menu if needed.', 'rebroker'); ?></p>
            <?php else : ?>
                <p><?php esc_html_e('For a new site, enable ready-made views to show lists, details and agent contact information. If your theme already displays listings and agents, skip this step. You can switch back at any time.', 'rebroker'); ?></p>
            <?php endif; ?>
            <?php if ($modern || $enabled) : ?>
                <div class="rb-view-links">
                    <a href="<?php echo esc_url(get_post_type_archive_link('oferta')); ?>"><?php esc_html_e('View listings', 'rebroker'); ?> ↗</a>
                    <a href="<?php echo esc_url(get_post_type_archive_link('agent')); ?>"><?php esc_html_e('View agents', 'rebroker'); ?> ↗</a>
                </div>
            <?php endif; ?>
        </section>
        <?php
    }

    public function render(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        ?>
        <div class="wrap rebroker-page">
            <h1><?php esc_html_e('Site views', 'rebroker'); ?></h1>
            <?php self::panel(false); ?>
            <?php if (!Templates::modern()) : ?>
                <?php $this->editor(); ?>
            <?php endif; ?>
        </div>
        <?php
    }

    private function editor(): void
    {
        $view = self::current();
        $tabs = ['offers' => __('Listings overview', 'rebroker'), 'offer' => __('Single listing', 'rebroker'),
            'agents' => __('Agent list', 'rebroker'), 'agent' => __('Agent profile', 'rebroker')];
        $html = $this->draft ?? Templates::load($view);
        [$body, $sample] = (new Renderer())->preview($view, $this->error ? Templates::load($view) : $html);
        // The sandboxed preview has its own document. Keep these styles out of wp-admin.
        $styles = new \WP_Styles();
        $styles->add('rebroker-preview', REBROKER_PLUGIN_URL . 'assets/css/views.css', [], REBROKER_VERSION);
        $styles->add_inline_style('rebroker-preview', 'body{margin:0;font:16px system-ui;background:white}');
        $styles->enqueue('rebroker-preview');
        ob_start();
        $styles->do_items();
        $head = ob_get_clean();
        $document = '<!doctype html><html lang="' . esc_attr(get_bloginfo('language')) . '"><head><meta charset="utf-8">'
            . $head . '</head><body inert>' . $body . '</body></html>';
        preg_match_all('/\{\{[^}]+\}\}/', Templates::original($view), $slots);
        ?>
        <nav class="nav-tab-wrapper">
            <?php foreach ($tabs as $name => $label) : ?>
                <a class="nav-tab <?php echo $view === $name ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url(self::url($name)); ?>"><?php echo esc_html($label); ?></a>
            <?php endforeach; ?>
        </nav>
        <?php if ($this->message) : ?>
            <div class="notice inline <?php echo $this->error ? 'notice-error' : 'notice-info'; ?>"><p><?php echo esc_html($this->message); ?></p></div>
        <?php endif; ?>
        <div class="rb-view-preview">
            <p><?php echo $sample ? esc_html__('Sample data. No posts will be created.', 'rebroker') : esc_html__('Preview with published content, without theme styles or interactive elements.', 'rebroker'); ?></p>
            <input id="rb-wide" name="rb-size" type="radio" checked><label for="rb-wide"><?php esc_html_e('Desktop', 'rebroker'); ?></label>
            <input id="rb-phone" name="rb-size" type="radio"><label for="rb-phone"><?php esc_html_e('Phone', 'rebroker'); ?></label>
            <?php // Encode existing entities a second time for the nested document. ?>
            <iframe sandbox="" title="<?php echo esc_attr($tabs[$view]); ?>" srcdoc="<?php echo esc_attr(str_replace('&', '&amp;', $document)); ?>"></iframe>
        </div>
        <details class="rb-panel rb-views" <?php echo $this->draft !== null ? 'open' : ''; ?>>
            <summary><?php esc_html_e('Advanced: edit HTML', 'rebroker'); ?></summary>
            <form method="post" action="<?php echo esc_url(self::url($view)); ?>">
                <?php wp_nonce_field(self::nonce($view)); ?>
                <p><?php esc_html_e('Use structural HTML and double-quoted class names only. Keep {{title}}. In lists, keep one {{#items}} … {{/items}} pair around the card. Only use placeholders as text. Limit 20 KB.', 'rebroker'); ?></p>
                <?php if (str_ends_with($view, 's')) : ?>
                    <p><?php esc_html_e('Keep {{pagination}} once, outside the repeating card.', 'rebroker'); ?></p>
                <?php endif; ?>
                <p><code><?php echo esc_html(implode(' ', $slots[0])); ?></code></p>
                <textarea class="large-text code" name="rb_html" spellcheck="false" aria-label="<?php echo esc_attr($tabs[$view]); ?>" rows="16"><?php echo esc_textarea($html); ?></textarea>
                <div class="rb-actions">
                    <button class="button" name="rb_action" value="preview"><?php esc_html_e('Preview changes', 'rebroker'); ?></button>
                    <button class="button" name="rb_action" value="restore"><?php esc_html_e('Load default HTML', 'rebroker'); ?></button>
                    <button class="button button-primary" name="rb_action" value="save"><?php esc_html_e('Save HTML', 'rebroker'); ?></button>
                </div>
            </form>
        </details>
        <?php
    }
}
