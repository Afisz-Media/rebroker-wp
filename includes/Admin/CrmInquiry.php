<?php
declare(strict_types=1);

namespace Rebroker\Admin;

defined('ABSPATH') || exit;

final class CrmInquiry
{
    private const RECIPIENT = 'bok@afiszmedia.pl';
    private const ACTION = 'rebroker_crm_inquiry';
    private const SYSTEMS = ['EstiCRM', 'ASARI', 'IMO', 'Galactica Virgo', 'Agencja5000', 'MediaRent', 'LocumNet'];
    // Net PLN per website per year. Monthly amounts are indicative only.
    private const PRICES = ['1-50' => 200, '51-100' => 400, '101-250' => 600];

    private array $values = [];
    private string $error = '';

    private function systems(): array
    {
        return array_combine(self::SYSTEMS, self::SYSTEMS) + [
            'other' => __('Other CRM', 'rebroker'),
            'unknown' => __('I am not sure', 'rebroker'),
            'none' => __('I do not have a CRM yet', 'rebroker'),
        ];
    }

    private function ranges(): array
    {
        return [
            '1-50' => __('Up to 50', 'rebroker'),
            '51-100' => '51–100',
            '101-250' => '101–250',
            '251+' => __('More than 250', 'rebroker'),
            'unknown' => __('I am not sure', 'rebroker'),
        ];
    }

    private function monthly(int $amount): string
    {
        $monthly = str_starts_with(determine_locale(), 'pl') ? number_format($amount / 12, 2, ',', ' ') : number_format_i18n($amount / 12, 2);
        // translators: %s: monthly equivalent in Polish zlotys.
        return sprintf(__('%s PLN net per month', 'rebroker'), $monthly);
    }

    private function annual(int $amount): string
    {
        // translators: %d: total annual fee in Polish zlotys.
        return sprintf(__('%d PLN net per year', 'rebroker'), $amount);
    }

    private function quote(string $range): string
    {
        $price = self::PRICES[$range] ?? null;
        if (!$price) {
            return __('We will confirm the annual fee with you.', 'rebroker');
        }
        // translators: 1: monthly equivalent, 2: total annual payment.
        return sprintf(__('%1$s. Annual payment required. %2$s.', 'rebroker'), $this->monthly($price), $this->annual($price));
    }

    private function sentKey(): string
    {
        return self::ACTION . '_' . get_current_user_id();
    }

    public function wasSent(): bool
    {
        return (bool) get_transient($this->sentKey());
    }

    /** Called on load of the Rebroker dashboard, before any HTML is sent. */
    public function handle(): void
    {
        if (!isset($_POST['rb_inquiry']) || !current_user_can('manage_options')) {
            return;
        }

        check_admin_referer(self::ACTION, 'rb_nonce');
        if (!is_array($_POST['rb_inquiry'])) {
            $this->error = __('Check the form and try again.', 'rebroker');
            return;
        }
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validate each allowlisted scalar below before use.
        $result = $this->submit(wp_unslash($_POST['rb_inquiry']));
        if (is_wp_error($result)) {
            $this->error = $result->get_error_message();
            return;
        }
        wp_safe_redirect(admin_url('admin.php?page=' . RebrokerPage::SLUG . '#rb-import'), 303);
        exit;
    }

    private function submit(array $input): bool|\WP_Error
    {
        if ($this->wasSent()) {
            return true;
        }

        $fields = [];
        foreach (['name', 'email', 'phone', 'crm', 'other', 'range', 'message', 'confirm', 'intent'] as $key) {
            $value = $input[$key] ?? '';
            if (!is_string($value)) {
                return new \WP_Error('invalid', __('Check the form and try again.', 'rebroker'));
            }
            $fields[$key] = $key === 'message' ? sanitize_textarea_field($value) : sanitize_text_field($value);
        }
        $this->values = $fields;
        $systems = $this->systems();
        $ranges = $this->ranges();
        if ($fields['name'] === '' || !is_email($fields['email'])
            || $fields['email'] !== trim($input['email'] ?? '')
            || !isset($systems[$fields['crm']], $ranges[$fields['range']])
            || ($fields['crm'] === 'other' && $fields['other'] === '')) {
            return new \WP_Error('required', __('Enter your name, a valid email address, your CRM and the number of listings.', 'rebroker'));
        }
        foreach (['name' => 100, 'email' => 254, 'phone' => 32, 'other' => 100, 'message' => 1000] as $key => $limit) {
            if (mb_strlen($fields[$key]) > $limit) {
                return new \WP_Error('invalid', __('Check the form and try again.', 'rebroker'));
            }
        }
        if ($fields['confirm'] !== '1') {
            return new \WP_Error('confirmation', __('Confirm that you want to send your details to Afisz Media.', 'rebroker'));
        }
        $crm = $fields['crm'] === 'other' ? $fields['other'] : $systems[$fields['crm']];
        $subject = $fields['intent'] === 'trial'
            ? 'Rebroker — bezpłatny test CRM (5 ofert, 14 dni)'
            : 'Rebroker — zapytanie o import z CRM';
        $body = implode("\n", [
            $subject,
            'Strona: ' . home_url('/'),
            'REST API: ' . rest_url('rebroker/v1/'),
            'Wersja Rebroker: ' . REBROKER_VERSION,
            'Kontakt: ' . $fields['name'],
            'E-mail: ' . $fields['email'],
            'Telefon: ' . $fields['phone'],
            'CRM: ' . $crm,
            'Aktywne oferty: ' . $ranges[$fields['range']],
            'Wycena: ' . $this->quote($fields['range']),
            '',
            $fields['message'],
        ]);
        try {
            $sent = wp_mail(self::RECIPIENT, $subject, $body, [
                'Content-Type: text/plain; charset=UTF-8',
                'Reply-To: ' . $fields['email'],
            ]);
        } catch (\Throwable $error) {
            // Some hosts disable PHP mail() and some transports throw exceptions.
            $sent = false;
        }
        if (!$sent) {
            return new \WP_Error('mail', __('WordPress could not send your inquiry. Try again or email bok@afiszmedia.pl with your website address, CRM and listing count.', 'rebroker'));
        }
        // Keep only a short-lived flag for the redirect and repeated submissions.
        set_transient($this->sentKey(), 1, MINUTE_IN_SECONDS);
        return true;
    }

    public function render(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        $price = self::PRICES['1-50'];
        ?>
        <section class="rb-panel rb-import" id="rb-import" aria-labelledby="rb-import-title">
            <div class="rb-intro">
                <div>
                    <h2 id="rb-import-title"><?php esc_html_e('Import listings automatically from your CRM', 'rebroker'); ?></h2>
                    <p><?php esc_html_e('Add a listing, change a price or replace photos in your CRM. Rebroker API updates your website automatically on the next export.', 'rebroker'); ?></p>
                    <ul class="rb-benefits">
                        <?php foreach ([
                            __('New listings and price updates', 'rebroker'),
                            __('Photos, floor plans and descriptions', 'rebroker'),
                            __('Agent assignments and withdrawals', 'rebroker'),
                            __('Setup help and technical support', 'rebroker'),
                        ] as $benefit) : ?>
                            <li><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><?php echo esc_html($benefit); ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="rb-systems"><?php esc_html_e('EstiCRM, ASARI, IMO, Galactica Virgo, LocumNet and many more.', 'rebroker'); ?></p>
                </div>
                <div class="rb-rate">
                    <span><?php esc_html_e('Up to 50 active listings', 'rebroker'); ?></span>
                    <strong><?php
                        // translators: %s: lowest monthly equivalent including currency.
                        echo esc_html(sprintf(__('From %s', 'rebroker'), $this->monthly($price)));
                    ?></strong>
                    <span><?php esc_html_e('Annual payment required', 'rebroker'); ?></span>
                    <b><?php echo esc_html($this->annual($price)); ?></b>
                    <a class="rb-link" rel="noreferrer" href="https://rebroker.pl/cennik/"><?php esc_html_e('View pricing', 'rebroker'); ?> <span class="dashicons dashicons-external" aria-hidden="true"></span></a>
                </div>
            </div>
            <div class="rb-trial">
                <strong><?php esc_html_e('Free trial · 5 listings for 14 days', 'rebroker'); ?></strong>
                <p><?php esc_html_e('Send a full CRM export. We will sync up to five sample listings, including photos and agents. After 14 days, updates stop and the listings stay on your site. No automatic charges.', 'rebroker'); ?></p>
            </div>
            <?php if ($this->wasSent()) : ?>
                <div class="rb-sent" role="status">
                    <strong><?php esc_html_e('WordPress accepted your inquiry for sending.', 'rebroker'); ?></strong>
                    <p><?php esc_html_e('We will check your CRM export and contact you to confirm pricing, setup and the first test import.', 'rebroker'); ?></p>
                    <a href="https://rebroker.pl/kontakt/" rel="noreferrer"><?php esc_html_e('Contact Rebroker', 'rebroker'); ?></a>
                </div>
            <?php else : ?>
                <details class="rb-request" <?php echo $this->error ? 'open' : ''; ?>>
                    <summary class="button button-primary">
                        <span class="rb-open-form"><?php esc_html_e('Try for free', 'rebroker'); ?></span>
                        <span class="rb-close-form"><?php esc_html_e('Collapse form', 'rebroker'); ?></span>
                        <span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span>
                    </summary>
                    <?php $this->renderForm(); ?>
                </details>
                <p class="rb-note"><?php esc_html_e('Free inquiry, no registration or commitment. We will check your CRM and help you set up the first import.', 'rebroker'); ?></p>
            <?php endif; ?>
        </section>
        <?php
    }

    private function renderForm(): void
    {
        $user = wp_get_current_user();
        $name = trim($user->first_name . ' ' . $user->last_name);
        $values = $this->values + [
            'name' => $name !== '' ? $name : $user->display_name,
            'email' => $user->user_email,
            'phone' => '', 'crm' => '', 'range' => '', 'other' => '', 'message' => '',
        ];
        ?>
        <form class="rb-inquiry" action="<?php echo esc_url(admin_url('admin.php?page=' . RebrokerPage::SLUG . '#rb-form')); ?>" method="post" id="rb-form" aria-labelledby="rb-inquiry-title">
            <?php wp_nonce_field(self::ACTION, 'rb_nonce', false); ?>
            <h3 id="rb-inquiry-title" tabindex="-1"><?php esc_html_e('Tell us about your CRM', 'rebroker'); ?></h3>
            <p><?php esc_html_e('We will confirm the available export format and price. Once you approve, we will help connect WordPress and test a listing.', 'rebroker'); ?></p>
            <?php if ($this->error) : ?>
                <p class="rb-error" role="alert"><?php echo esc_html($this->error); ?></p>
            <?php endif; ?>
            <div class="rb-fields">
                <label><?php esc_html_e('I am interested in', 'rebroker'); ?>
                    <select name="rb_inquiry[intent]">
                        <option value="trial" <?php selected($values['intent'] ?? 'trial', 'trial'); ?>><?php esc_html_e('Free trial · 5 listings for 14 days', 'rebroker'); ?></option>
                        <option value="setup" <?php selected($values['intent'] ?? '', 'setup'); ?>><?php esc_html_e('Request CRM setup', 'rebroker'); ?></option>
                    </select>
                </label>
                <label><?php esc_html_e('Full name', 'rebroker'); ?>
                    <input type="text" name="rb_inquiry[name]" maxlength="100" autocomplete="name" required value="<?php echo esc_attr($values['name']); ?>">
                </label>
                <label><?php esc_html_e('Email address', 'rebroker'); ?>
                    <input type="email" name="rb_inquiry[email]" maxlength="254" autocomplete="email" required value="<?php echo esc_attr($values['email']); ?>">
                </label>
                <label><?php esc_html_e('Phone (optional)', 'rebroker'); ?>
                    <input type="tel" name="rb_inquiry[phone]" maxlength="32" autocomplete="tel" value="<?php echo esc_attr($values['phone']); ?>">
                </label>
                <label><?php esc_html_e('Website', 'rebroker'); ?>
                    <input type="url" readonly value="<?php echo esc_attr(home_url('/')); ?>">
                </label>
                <label><?php esc_html_e('CRM software', 'rebroker'); ?>
                    <select id="rb-crm" name="rb_inquiry[crm]" required>
                        <option value=""><?php esc_html_e('Choose your CRM', 'rebroker'); ?></option>
                        <?php foreach ($this->systems() as $key => $label) : ?>
                            <option value="<?php echo esc_attr($key); ?>" <?php selected($values['crm'], $key); ?>><?php echo esc_html($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label><?php esc_html_e('Active listings', 'rebroker'); ?>
                    <select id="rb-range" name="rb_inquiry[range]" required>
                        <option value=""><?php esc_html_e('Choose a range', 'rebroker'); ?></option>
                        <?php foreach ($this->ranges() as $key => $label) : ?>
                            <option value="<?php echo esc_attr($key); ?>" data-quote="<?php echo esc_attr($this->quote($key)); ?>" <?php selected($values['range'], $key); ?>><?php echo esc_html($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label id="rb-other"><?php esc_html_e('CRM name if you selected Other CRM', 'rebroker'); ?>
                    <input type="text" name="rb_inquiry[other]" maxlength="100" value="<?php echo esc_attr($values['other']); ?>">
                </label>
            </div>
            <output class="rb-quote" for="rb-range" aria-live="polite"></output>
            <label><?php esc_html_e('Additional information (optional)', 'rebroker'); ?>
                <textarea rows="3" maxlength="1000" name="rb_inquiry[message]" placeholder="<?php esc_attr_e('Do not enter passwords or access codes.', 'rebroker'); ?>"><?php echo esc_textarea($values['message']); ?></textarea>
            </label>
            <label class="rb-consent">
                <input type="checkbox" name="rb_inquiry[confirm]" value="1" required>
                <span><?php esc_html_e('Send these details, the API address and plugin version to Afisz Media at bok@afiszmedia.pl so they can contact me about CRM imports.', 'rebroker'); ?></span>
            </label>
            <div class="rb-actions">
                <button type="submit" class="button button-primary"><?php esc_html_e('Send inquiry', 'rebroker'); ?></button>
                <a rel="noreferrer" href="https://rebroker.pl/polityka-prywatnosci/"><?php esc_html_e('Privacy policy', 'rebroker'); ?></a>
                <a rel="noreferrer" href="https://rebroker.pl/kontakt/"><?php esc_html_e('Other contact options', 'rebroker'); ?></a>
            </div>
        </form>
        <?php
    }
}
