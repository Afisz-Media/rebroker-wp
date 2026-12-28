<?php
declare(strict_types=1);

namespace Rebroker\Admin;

final class DeletionSettings
{
    public const OPTION = 'rebroker_permanent_delete';
    public const TYPES = ['oferta', 'agent'];
    private const DEFAULTS = ['oferta' => true, 'agent' => false];

    public function register(): void
    {
        add_action('admin_init', [$this, 'registerSetting']);
        add_action('admin_menu', [$this, 'addPage'], 12);
    }

    public function registerSetting(): void
    {
        register_setting(self::OPTION, self::OPTION, [
            'type' => 'array',
            'sanitize_callback' => [self::class, 'sanitize'],
        ]);
    }

    public static function sanitize(mixed $value): array
    {
        $value = is_array($value) ? $value : [];
        $settings = [];
        foreach (self::TYPES as $type) {
            $settings[$type] = in_array($value[$type] ?? null, [true, 1, '1'], true);
        }
        return $settings;
    }

    public static function bypassTrash(string $type): bool
    {
        if (!in_array($type, self::TYPES, true)) {
            return false;
        }
        $settings = get_option(self::OPTION, self::DEFAULTS);
        return !EMPTY_TRASH_DAYS || self::sanitize($settings)[$type];
    }

    public function addPage(): void
    {
        $hook = add_submenu_page(
            RebrokerPage::SLUG, __('Ustawienia Rebroker', 'rebroker'), __('Ustawienia', 'rebroker'),
            'manage_options', 'rebroker-settings', [$this, 'render']
        );
        if ($hook) {
            add_action('load-' . $hook, static function (): void {
                wp_enqueue_style('rebroker-page', REBROKER_PLUGIN_URL . 'assets/css/rebroker-page.css', [], REBROKER_VERSION);
            });
        }
    }

    public function render(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $labels = [
            'oferta' => __('Usuwaj oferty trwale (pomiń kosz)', 'rebroker'),
            'agent' => __('Usuwaj agentów trwale (pomiń kosz)', 'rebroker'),
        ];
        ?>
        <div class="wrap rebroker-page rb-settings">
            <h1><?php esc_html_e('Ustawienia Rebroker', 'rebroker'); ?></h1>
            <hr class="wp-header-end">
            <?php settings_errors(); ?>
            <form method="post" action="<?php echo esc_url(admin_url('options.php')); ?>">
                <?php settings_fields(self::OPTION); ?>
                <section class="rb-panel">
                    <h2><?php esc_html_e('Usuwanie w panelu WordPressa', 'rebroker'); ?></h2>
                    <p><?php esc_html_e('Po zaznaczeniu opcji WordPress poprosi o potwierdzenie. Usuniętego wpisu i jego zdjęć z importu nie będzie można przywrócić z kosza.', 'rebroker'); ?></p>
                    <?php if (!EMPTY_TRASH_DAYS) : ?>
                        <p class="notice notice-warning inline"><?php esc_html_e('Kosz jest wyłączony w konfiguracji WordPressa. Oba rodzaje wpisów są usuwane trwale.', 'rebroker'); ?></p>
                    <?php endif; ?>
                    <?php foreach ($labels as $type => $label) : ?>
                        <label>
                            <input type="checkbox" name="<?php echo esc_attr(self::OPTION . '[' . $type . ']'); ?>" value="1"
                                <?php checked(self::bypassTrash($type)); disabled(!EMPTY_TRASH_DAYS); ?>>
                            <?php echo esc_html($label); ?>
                        </label>
                    <?php endforeach; ?>
                    <p class="description"><?php esc_html_e('Pliki dodane ręcznie pozostają w bibliotece mediów. Zmiana ustawień nie opróżnia kosza.', 'rebroker'); ?></p>
                    <p class="description"><?php esc_html_e('Usunięcie przez API Rebroker zawsze jest trwałe, niezależnie od tych ustawień.', 'rebroker'); ?></p>
                </section>
                <?php if (EMPTY_TRASH_DAYS) { submit_button(__('Zapisz zmiany', 'rebroker')); } ?>
            </form>
        </div>
        <?php
    }
}
