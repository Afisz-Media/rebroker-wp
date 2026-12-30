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
        wp_enqueue_script('rebroker-page', REBROKER_PLUGIN_URL . 'assets/js/rebroker-page.js', [], REBROKER_VERSION, true);
        if (!current_user_can('manage_options') || Templates::modern() || !isset($_POST['rb_action'])) {
            return;
        }
        $view = self::current();
        $action = is_string($_POST['rb_action']) ? sanitize_key(wp_unslash($_POST['rb_action'])) : '';
        $configure = in_array($action, ['configure', 'disable'], true);
        if ($configure) {
            check_admin_referer(self::nonce($view) . '_settings', 'rb_settings_nonce');
        } else {
            check_admin_referer(self::nonce($view));
        }
        if ($action === 'restore') {
            $this->draft = Templates::original($view);
            $this->message = __('Default HTML loaded. Save to apply it.', 'rebroker');
            return;
        }
        if (!$configure && !in_array($action, ['save', 'preview'], true)) {
            return;
        }
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validate before preview and save. Invalid drafts are escaped in the textarea.
        $this->draft = isset($_POST['rb_html']) && is_string($_POST['rb_html']) ? str_replace("\r\n", "\n", wp_unslash($_POST['rb_html'])) : null;
        if ($configure) {
            $selected = [];
            if ($action === 'configure') {
                foreach (Templates::TYPES as $key => $type) {
                    if (isset($_POST['rb_view'][$key]) && $_POST['rb_view'][$key] === '1') {
                        $selected[] = $key;
                    }
                }
                if (!$selected) {
                    $this->error = true;
                    $this->message = __('Select at least one view or switch back to theme views.', 'rebroker');
                    return;
                }
            }
            $credits = isset($_POST['rb_footer']) && $_POST['rb_footer'] === '1';
            $lists = isset($_POST['rb_footer_lists']) && $_POST['rb_footer_lists'] === '1';
            if (!Templates::configure($selected, $credits, $lists)) {
                $this->error = true;
                $this->message = __('Could not change the active views. Check the current setting and try again.', 'rebroker');
            } elseif ($this->draft === null || $this->draft === Templates::load($view)) {
                $this->draft = null;
                $this->message = __('View settings saved.', 'rebroker');
            } else {
                $this->error = !Templates::valid($view, $this->draft);
                $this->message = $this->error
                    ? __('View settings saved. Check the unfinished HTML. The preview shows the saved template.', 'rebroker')
                    : __('View settings saved. Your HTML changes are still a draft.', 'rebroker');
            }
            return;
        }
        if ($this->draft === null) {
            return;
        }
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

    public static function needsSetup(): bool
    {
        return !Templates::modern() && !Templates::enabled();
    }

    public static function panel(bool $dashboard = true): void
    {
        if (self::outdated()) {
            return;
        }
        $modern = Templates::modern();
        $warning = self::needsSetup();
        $selected = Templates::selected();
        ?>
        <section class="rb-panel rb-views<?php echo $warning ? ' rb-views-warning' : ''; ?>" aria-labelledby="rb-views-title">
            <div class="rb-header">
                <div class="rb-views-copy">
                    <?php if ($warning) : ?>
                        <span class="dashicons dashicons-warning" aria-hidden="true"></span>
                        <h2 id="rb-views-title"><?php esc_html_e('Ready-made listing and agent views are off', 'rebroker'); ?></h2>
                        <p><?php esc_html_e('If you do not use custom templates, enable the ready-made views. They display listings and agent profiles, including phone numbers and email addresses.', 'rebroker'); ?></p>
                    <?php else : ?>
                        <h2 id="rb-views-title"><?php esc_html_e('Listing and agent views', 'rebroker'); ?></h2>
                        <p><?php echo $modern
                            ? esc_html__('Rebroker Modern provides all four views. Your theme layouts remain active.', 'rebroker')
                            : esc_html(sprintf(
                                // translators: %s: number of active views.
                                __('Active Rebroker views: %s of 4. Your theme handles the rest.', 'rebroker'),
                                count($selected)
                            )); ?></p>
                    <?php endif; ?>
                </div>
                <?php if (!$modern && $dashboard) : ?>
                    <a class="button <?php echo $warning ? 'button-primary' : ''; ?>" href="<?php echo esc_url(self::url('offers')); ?>">
                        <?php echo $warning ? esc_html__('Choose ready-made views', 'rebroker') : esc_html__('Change views and footer', 'rebroker'); ?>
                    </a>
                <?php endif; ?>
            </div>
            <?php if (!$dashboard && !$modern) : ?>
                <?php self::choices($selected); ?>
            <?php endif; ?>
            <?php if (!$warning) : ?>
                <div class="rb-view-links">
                    <a href="<?php echo esc_url(get_post_type_archive_link('oferta')); ?>"><?php esc_html_e('View listings', 'rebroker'); ?> ↗</a>
                    <a href="<?php echo esc_url(get_post_type_archive_link('agent')); ?>"><?php esc_html_e('View agents', 'rebroker'); ?> ↗</a>
                </div>
            <?php endif; ?>
        </section>
        <?php
    }

    public static function modernOffer(): void
    {
        if (Templates::modern()) {
            return;
        }
        ?>
        <section class="rb-panel rb-modern rb-header" aria-labelledby="rb-modern-title">
            <div class="rb-views-copy">
                <h2 id="rb-modern-title"><?php esc_html_e('Modern · WordPress theme for real estate agencies', 'rebroker'); ?></h2>
                <p><?php esc_html_e('Modern offers advanced property search, an extensive listings page and detailed property pages with photo galleries and agent profiles. Modern PRO also lets visitors save favorites and print listings, and lets you feature recommended properties.', 'rebroker'); ?></p>
            </div>
            <div class="rb-actions">
                <a class="rb-link" href="https://modern.rebroker.pl/" target="_blank" rel="noopener noreferrer"><?php esc_html_e('View live demo', 'rebroker'); ?> <span class="dashicons dashicons-external" aria-hidden="true"></span></a>
                <a class="button" href="https://rebroker.pl/kontakt/" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Ask about buying Modern', 'rebroker'); ?></a>
            </div>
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
            <?php if (Templates::modern()) : ?>
                <?php self::panel(false); ?>
            <?php else : ?>
                <form id="rb-view-editor" method="post" action="<?php echo esc_url(self::url(self::current())); ?>">
                    <?php wp_nonce_field(self::nonce(self::current()) . '_settings', 'rb_settings_nonce', false); ?>
                    <?php wp_nonce_field(self::nonce(self::current())); ?>
                    <?php if ($this->message) : ?>
                        <div class="notice inline <?php echo $this->error ? 'notice-error' : 'notice-success'; ?>"><p><?php echo esc_html($this->message); ?></p></div>
                    <?php endif; ?>
                    <?php self::panel(false); ?>
                    <?php $this->editor(); ?>
                </form>
            <?php endif; ?>
        </div>
        <?php
    }

    private static function choices(array $selected): void
    {
        $legacy = Templates::showCredits() && !Templates::showCredits('offers');
        $labels = [
            'offer' => __('Single listing', 'rebroker'), 'offers' => __('Listings overview', 'rebroker'),
            'agent' => __('Agent profile', 'rebroker'), 'agents' => __('Agent list', 'rebroker'),
        ];
        ?>
        <div class="rb-picker" id="rb-credits">
            <div class="rb-presets" hidden>
                <div class="rb-picker-title">
                    <span class="dashicons dashicons-star-filled" aria-hidden="true"></span>
                    <?php esc_html_e('Recommended: all four views', 'rebroker'); ?>
                </div>
                <div class="rb-options">
                    <button type="button" class="rb-preset" data-rb-bundle="plain">
                        <span class="dashicons dashicons-screenoptions" aria-hidden="true"></span>
                        <span><strong><?php esc_html_e('Select all views', 'rebroker'); ?></strong>
                            <small><?php esc_html_e('No footer or promotional links', 'rebroker'); ?></small></span>
                    </button>
                    <button type="button" class="rb-preset" data-rb-bundle="support">
                        <span class="dashicons dashicons-heart" aria-hidden="true"></span>
                        <span><strong><?php esc_html_e('Select all views and enable the footer', 'rebroker'); ?></strong>
                            <small><?php esc_html_e('Public links to Rebroker, Afisz Media and Sads.pl', 'rebroker'); ?></small></span>
                    </button>
                </div>
            </div>
            <fieldset>
                <legend><?php esc_html_e('Choose which views Rebroker displays', 'rebroker'); ?></legend>
                <div class="rb-view-options">
                    <?php foreach ($labels as $key => $label) : ?>
                        <label><input type="checkbox" name="rb_view[<?php echo esc_attr($key); ?>]" value="1"
                            <?php checked(in_array($key, $selected, true)); ?>> <?php echo esc_html($label); ?></label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <div class="rb-footer-option">
                <label><input type="checkbox" name="rb_footer" value="1" aria-describedby="rb-credit-sample" <?php checked(Templates::showCredits()); ?>>
                    <?php echo $legacy
                        ? esc_html__('Show the footer with links on listing and agent detail pages', 'rebroker')
                        : esc_html__('Support Rebroker by showing the footer with links on the selected views', 'rebroker'); ?>
                </label>
                <?php if ($legacy) : ?>
                    <label><input type="checkbox" name="rb_footer_lists" value="1">
                        <?php esc_html_e('Also show the footer on listing and agent lists', 'rebroker'); ?></label>
                <?php else : ?>
                    <input type="hidden" name="rb_footer_lists" value="1">
                <?php endif; ?>
                <p id="rb-credit-sample" class="rb-credit-sample"><?php echo wp_kses_post(Renderer::creditLine()); ?></p>
            </div>
            <div class="rb-actions">
                <button class="button button-primary" name="rb_action" value="configure">
                    <?php esc_html_e('Save view settings', 'rebroker'); ?>
                </button>
                <?php if ($selected) : ?>
                    <button class="button" name="rb_action" value="disable"><?php esc_html_e('Use theme views', 'rebroker'); ?></button>
                <?php endif; ?>
            </div>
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
        <nav class="nav-tab-wrapper rb-view-tabs" aria-label="<?php esc_attr_e('Site views', 'rebroker'); ?>">
            <?php foreach ($tabs as $name => $label) : ?>
                <a class="nav-tab <?php echo $view === $name ? 'nav-tab-active' : ''; ?>" <?php if ($view === $name) : ?>aria-current="page"<?php endif; ?> href="<?php echo esc_url(self::url($name)); ?>"><?php echo esc_html($label); ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="rb-view-preview">
            <p><?php echo $sample ? esc_html__('Sample data. No posts will be created.', 'rebroker') : esc_html__('Preview with published content, without theme styles or interactive elements.', 'rebroker'); ?></p>
            <input id="rb-wide" name="rb-size" type="radio" checked><label for="rb-wide"><?php esc_html_e('Desktop', 'rebroker'); ?></label>
            <input id="rb-phone" name="rb-size" type="radio"><label for="rb-phone"><?php esc_html_e('Phone', 'rebroker'); ?></label>
            <?php // Encode existing entities a second time for the nested document. ?>
            <iframe sandbox="" title="<?php echo esc_attr($tabs[$view]); ?>" srcdoc="<?php echo esc_attr(str_replace('&', '&amp;', $document)); ?>"></iframe>
        </div>
        <details class="rb-panel rb-views" <?php echo $this->draft !== null ? 'open' : ''; ?>>
            <summary><?php esc_html_e('Advanced: edit HTML', 'rebroker'); ?></summary>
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
        </details>
        <?php
    }
}
