<?php
declare(strict_types=1);

namespace Rebroker\Admin;

final class RebrokerPage
{
    public const SLUG = 'rebroker';
    private const CAPABILITY = 'manage_options';

    private Activation $activation;
    private CrmInquiry $inquiry;

    public function __construct()
    {
        $this->activation = new Activation();
        $this->inquiry = new CrmInquiry();
    }

    public function register(): void
    {
        // Let WordPress register the post type links before adding the admin-only dashboard.
        add_action('wp_authenticate_application_password_errors', [$this->activation, 'guardPassword'], 10, 3);
        add_action('rest_api_init', [$this->activation, 'registerRoute']);
        add_action('admin_menu', [$this, 'addPage'], 11);
        add_action('admin_notices', [$this, 'welcome']);
        add_action('admin_notices', [$this, 'connectionNotice']);
        add_action('delete_user_form', [$this->activation, 'warnBeforeDeletion'], 10, 2);
        add_filter('plugin_action_links_' . plugin_basename(REBROKER_PLUGIN_FILE), [$this, 'addLink']);
        add_filter('plugin_row_meta', [$this, 'pluginLinks'], 10, 3);
    }

    public function pluginLinks(array $links, string $file, array $data): array
    {
        if ($file === plugin_basename(REBROKER_PLUGIN_FILE)) {
            // WordPress replaces the plugin site link with the directory details dialog.
            if (isset($data['slug']) && current_user_can('install_plugins')) {
                $links[] = '<a href="https://rebroker.pl/" rel="noreferrer">Rebroker.pl</a>';
            }
            $links[] = '<a href="https://rebroker.pl/kontakt/" rel="noreferrer">' . esc_html__('Rebroker.pl support', 'rebroker') . '</a>';
        }
        return $links;
    }

    public function connectionNotice(): void
    {
        $screen = get_current_screen();
        if (!$screen || !in_array($screen->id, ['dashboard', 'plugins', 'users', 'edit-oferta', 'edit-agent'], true)
            || !current_user_can(self::CAPABILITY) || !$this->activation->connectionProblem()) {
            return;
        }
        ?>
        <div class="notice notice-error" role="alert">
            <p><strong><?php esc_html_e('CRM synchronization interrupted', 'rebroker'); ?></strong>
                <a href="<?php echo esc_url(admin_url('admin.php?page=' . self::SLUG . '#rb-connection')); ?>"><?php esc_html_e('See how to restore the Rebroker connection', 'rebroker'); ?></a>
            </p>
        </div>
        <?php
    }

    public static function firstActivation(): void
    {
        if (add_option('rebroker_first_activation', time(), '', false) && current_user_can(self::CAPABILITY)) {
            set_transient('rebroker_welcome_' . get_current_user_id(), 1, HOUR_IN_SECONDS);
        }
    }

    public function welcome(): void
    {
        global $pagenow;
        if ($pagenow !== 'plugins.php' || !current_user_can(self::CAPABILITY)) {
            return;
        }
        $key = 'rebroker_welcome_' . get_current_user_id();
        if (!get_transient($key)) {
            return;
        }
        delete_transient($key);
        if (ViewsPage::outdated() || $this->activation->hasConnection() || wp_count_posts('oferta')->publish) {
            return;
        }
        ?>
        <div class="notice notice-success is-dismissible">
            <p><strong><?php esc_html_e('Welcome to Rebroker!', 'rebroker'); ?></strong>
            <?php esc_html_e('Publish listings for free without an account or activation code.', 'rebroker'); ?></p>
            <p><a class="button button-primary" href="<?php echo esc_url(admin_url('admin.php?page=' . self::SLUG)); ?>"><?php esc_html_e('Start setup', 'rebroker'); ?></a>
                <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=' . self::SLUG . '#rb-code')); ?>"><?php esc_html_e('Enter activation code', 'rebroker'); ?></a>
            </p>
        </div>
        <?php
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
        add_menu_page('Rebroker', 'Rebroker', $capability, self::SLUG, '', 'none', 26);
        add_action('admin_enqueue_scripts', static function (): void {
            // Use the site's favicon shape with WordPress's normal, hover and active menu colors.
            $icon = esc_url_raw(REBROKER_PLUGIN_URL . 'assets/images/rebroker-icon.png');
            wp_add_inline_style('admin-menu', "
                #toplevel_page_rebroker .wp-menu-image::before {
                    content: '';
                    display: block;
                    width: 20px;
                    height: 20px;
                    padding: 0;
                    margin: 7px auto;
                    background-color: currentColor;
                    -webkit-mask: url('$icon') center / contain no-repeat;
                    mask: url('$icon') center / contain no-repeat;
                }
            ");
        });
        $hook = add_submenu_page(self::SLUG, 'Rebroker', __('Dashboard', 'rebroker'), self::CAPABILITY, self::SLUG, [$this, 'render'], 0);
        if (!$hook) {
            return;
        }

        add_action('load-' . $hook, [$this->activation, 'handle']);
        add_action('load-' . $hook, [$this->inquiry, 'handle']);
        add_action('load-' . $hook, static function (): void {
            wp_enqueue_style('rebroker-page', REBROKER_PLUGIN_URL . 'assets/css/rebroker-page.css', [], REBROKER_VERSION);
            wp_enqueue_script('rebroker-page', REBROKER_PLUGIN_URL . 'assets/js/rebroker-page.js', [], REBROKER_VERSION, true);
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

    private function setup(bool $hasAgent, bool $hasListing): void
    {
        ?>
        <section class="rb-setup" aria-labelledby="rb-start">
            <h2 id="rb-start"><?php esc_html_e('Add listings manually', 'rebroker'); ?></h2>
            <p><?php esc_html_e('Publish listings for free without an account or activation code.', 'rebroker'); ?></p>
            <div class="rb-panel rb-views">
                <?php foreach (['agent' => $hasAgent, 'oferta' => $hasListing] as $type => $done) : ?>
                    <?php $agent = $type === 'agent'; ?>
                    <div class="rb-header rb-task">
                        <div>
                            <h2>
                                <span class="rb-step"><?php echo $done ? '✓' : ($agent ? '1' : '2'); ?></span>
                                <?php if ($agent) : ?>
                                    <?php echo $done ? esc_html__('Agent published', 'rebroker') : esc_html__('Add your first agent', 'rebroker'); ?>
                                <?php else : ?>
                                    <?php echo $done ? esc_html__('Listing published', 'rebroker') : esc_html__('Publish your first listing', 'rebroker'); ?>
                                <?php endif; ?>
                            </h2>
                            <?php if (!$done) : ?>
                                <p><?php echo $agent
                                    ? esc_html__('Publish a profile with the contact details you want to show to visitors.', 'rebroker')
                                    : esc_html__('Once the agent is published, add the property, photos and price, then select that agent.', 'rebroker'); ?></p>
                            <?php endif; ?>
                        </div>
                        <?php if (!$done && ($agent || $hasAgent) && current_user_can(get_post_type_object($type)->cap->create_posts)) : ?>
                            <a class="button button-primary" href="<?php echo esc_url(admin_url('post-new.php?post_type=' . $type)); ?>">
                                <?php echo $agent ? esc_html__('Add agent', 'rebroker') : esc_html__('Add listing', 'rebroker'); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php
    }

    public function render(): void
    {
        if (!current_user_can(self::CAPABILITY)) {
            return;
        }

        $hasAgent = (bool) wp_count_posts('agent')->publish;
        $hasListing = (bool) wp_count_posts('oferta')->publish;
        $connected = $this->activation->hasConnection();
        $needsRepair = $connected && $this->activation->connectionProblem() !== '';
        $showWarning = ViewsPage::needsSetup();
        $setup = !ViewsPage::outdated() && !$connected && (!$hasAgent || !$hasListing);
        $types = [
            'oferta' => [__('Listings', 'rebroker'), 'admin-home', __('Add listing', 'rebroker')],
            'agent' => [__('Agents', 'rebroker'), 'groups', __('Add agent', 'rebroker')],
        ];
        ?>
        <div class="wrap rebroker-page">
            <div class="rb-header">
                <h1>Rebroker <span class="rb-version"><?php echo esc_html(REBROKER_VERSION); ?></span></h1>
                <?php if (!$setup) : ?>
                <div class="rb-actions">
                    <?php foreach ($types as $type => [, , $add]) : ?>
                        <?php if (current_user_can(get_post_type_object($type)->cap->create_posts)) : ?>
                            <a class="button <?php echo $type === 'oferta' ? 'button-primary' : ''; ?>" href="<?php echo esc_url(admin_url('post-new.php?post_type=' . $type)); ?>">
                                <svg aria-hidden="true" width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                                    <path d="M8 2.5v11M2.5 8h11"/>
                                </svg>
                                <?php echo esc_html($add); ?>
                            </a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            <hr class="wp-header-end">
            <?php
            if ($needsRepair) {
                $this->activation->render();
            }
            if ($showWarning) {
                ViewsPage::panel();
            }
            if (!$connected) {
                $this->activation->render(!$this->inquiry->wasSent());
            }
            if ($setup) {
                $this->setup($hasAgent, $hasListing);
            }
            ?>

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
                            <?php if ($type === 'oferta' && !$hasAgent) : ?>
                                <span class="rb-agent-required"><?php esc_html_e('Publish an agent first.', 'rebroker'); ?></span>
                            <?php endif; ?>
                        </span>
                        <span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php
            if (!$showWarning) {
                ViewsPage::panel();
            }
            if (!$connected) {
                $this->inquiry->render();
            } elseif (!$needsRepair) {
                $this->activation->render();
            }
            ViewsPage::modernOffer();
            ?>
        </div>
        <?php
    }
}
