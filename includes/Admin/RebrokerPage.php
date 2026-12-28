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
        $hook = add_submenu_page(self::SLUG, 'Rebroker', __('Kokpit', 'rebroker'), self::CAPABILITY, self::SLUG, [$this, 'render'], 0);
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
            $links[] = '<a href="' . esc_url($url) . '">' . esc_html__('Kokpit Rebroker', 'rebroker') . '</a>';
        }
        return $links;
    }

    public function render(): void
    {
        if (!current_user_can(self::CAPABILITY)) {
            return;
        }

        $types = [
            'oferta' => [__('Oferty', 'rebroker'), 'admin-home', __('Dodaj ofertę', 'rebroker')],
            'agent' => [__('Agenci', 'rebroker'), 'groups', __('Dodaj agenta', 'rebroker')],
        ];
        $images = REBROKER_PLUGIN_URL . 'assets/images/';
        $contact = 'https://rebroker.pl/kontakt/';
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
                                <?php echo esc_html(sprintf(__('Opublikowane: %s', 'rebroker'), number_format_i18n((int) $count->publish))); ?>
                                <span><?php echo esc_html(sprintf(__('Szkice: %s', 'rebroker'), number_format_i18n((int) $count->draft))); ?></span>
                            </span>
                        </span>
                        <span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
                    </a>
                <?php endforeach; ?>
            </div>

            <section class="rb-panel rb-import">
                <div class="rb-header">
                    <h2><?php esc_html_e('Automatyczny import z CRM', 'rebroker'); ?></h2>
                    <a class="rb-link" rel="noreferrer" href="<?php echo esc_url($contact); ?>"><?php esc_html_e('Zapytaj o integrację', 'rebroker'); ?> <span class="dashicons dashicons-external" aria-hidden="true"></span></a>
                </div>
                <p><?php esc_html_e('Importuj oferty z EstiCRM, ASARI lub innego systemu w formacie Domy.pl albo Nieruchomosci-online.pl. Po zamówieniu integracji otrzymasz dane do konfiguracji eksportu w CRM.', 'rebroker'); ?></p>
                <label for="rb-api"><?php esc_html_e('Adres API dla integratora', 'rebroker'); ?></label>
                <div class="rb-copy">
                    <input type="text" id="rb-api" value="<?php echo esc_attr(rest_url('rebroker/v1/')); ?>" readonly>
                    <button class="button hide-if-no-js" type="button" data-clipboard-target="#rb-api" data-success="<?php esc_attr_e('Skopiowano', 'rebroker'); ?>" data-error="<?php esc_attr_e('Skopiuj zaznaczony adres ręcznie.', 'rebroker'); ?>">
                        <span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
                        <span role="status"><?php esc_html_e('Kopiuj adres', 'rebroker'); ?></span>
                    </button>
                </div>
            </section>

            <h2 class="rb-services-title"><?php esc_html_e('Dla Twojego biura', 'rebroker'); ?></h2>
            <div class="rb-grid">
                <section class="rb-panel rb-service">
                    <div class="rb-banner rb-theme">
                        <img class="rb-brand" src="<?php echo esc_url($images . 'rebroker-logo.png'); ?>" alt="Rebroker.pl">
                        <img class="rb-product" src="<?php echo esc_url($images . 'rebroker-theme.png?ver=' . REBROKER_VERSION); ?>" alt="<?php esc_attr_e('Szablon Modern na laptopie i telefonie', 'rebroker'); ?>">
                    </div>
                    <div class="rb-body">
                        <h3><?php esc_html_e('Motyw WordPress dla biura', 'rebroker'); ?> <span class="rb-price"><?php esc_html_e('999 zł netto', 'rebroker'); ?></span></h3>
                        <p><?php esc_html_e('Pokaż oferty i profile agentów na własnej stronie. Motyw współpracuje z Rebroker i dopasowuje się do ekranów telefonów.', 'rebroker'); ?></p>
                        <a class="rb-link" rel="noreferrer" href="<?php echo esc_url($contact); ?>"><?php esc_html_e('Zapytaj o motyw', 'rebroker'); ?> <span class="dashicons dashicons-external" aria-hidden="true"></span></a>
                    </div>
                </section>
                <section class="rb-panel rb-service">
                    <div class="rb-banner rb-sads">
                        <img class="rb-brand" src="<?php echo esc_url($images . 'sads-logo.webp'); ?>" alt="Sads.pl">
                        <img class="rb-product" src="<?php echo esc_url($images . 'sads-house.png'); ?>" alt="">
                    </div>
                    <div class="rb-body">
                        <h3><?php esc_html_e('Wyszukiwarka ofert Sads.pl', 'rebroker'); ?></h3>
                        <p><?php esc_html_e('Szukasz nieruchomości dla klienta? Porównuj ogłoszenia z wielu portali w jednym miejscu i przesyłaj wybrane oferty do CRM.', 'rebroker'); ?></p>
                        <a class="rb-link" rel="noreferrer" href="https://sads.pl/"><?php esc_html_e('Sprawdź Sads.pl', 'rebroker'); ?> <span class="dashicons dashicons-external" aria-hidden="true"></span></a>
                    </div>
                </section>
            </div>
        </div>
        <?php
    }
}
