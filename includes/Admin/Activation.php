<?php
declare(strict_types=1);

namespace Rebroker\Admin;

use Rebroker\Capabilities;
use WP_Application_Passwords as Passwords;

final class Activation
{
    private const API = 'https://app.rebroker.pl/api/v1/wordpress/';
    private const OPTION = 'rebroker_connection';
    private const ACCOUNT = 'rebroker_managed_integrator';
    private const LOCK = 'rebroker_pairing_lock';
    private const NONCE = 'rebroker_pairing';
    private ?array $trial = null;
    private string $error = '';
    private string $notice = '';

    private function url(): string
    {
        return untrailingslashit(home_url());
    }

    public function hasConnection(): bool
    {
        return (bool) get_option(self::OPTION);
    }

    // Inspect only the local pairing. Keep the token for a confirmed disconnect, even if the user was deleted.
    public function connectionProblem(): string
    {
        $state = get_option(self::OPTION);
        if (!$state) {
            return '';
        }
        if ($state['url'] !== $this->url()) {
            return __('The site address has changed. Contact Rebroker before changing this connection.', 'rebroker');
        }
        if ($state['status'] === 'disconnecting') {
            return '';
        }
        $user = get_userdata($state['user']);
        if (!$user) {
            return __('The Rebroker Integrator account was deleted. Disconnect Rebroker below, request a new activation code and reconnect. WordPress will create a new account.', 'rebroker');
        }
        if (!Capabilities::isDedicatedIntegrator($user)) {
            return __('The integration account permissions have changed. Restore the Rebroker Integrator role without additional permissions, then check the connection.', 'rebroker');
        }
        if (!Passwords::get_user_application_password($user->ID, $state['uuid'])) {
            return __('The Rebroker application password was revoked. Disconnect Rebroker below, request a new activation code and reconnect.', 'rebroker');
        }
        return '';
    }

    public function warnBeforeDeletion(\WP_User $currentUser, array $userIds): void
    {
        $state = get_option(self::OPTION);
        if (!$state || $state['status'] === 'disconnecting' || !in_array($state['user'], array_map('absint', $userIds), true)
            || !current_user_can('delete_users')) {
            return;
        }
        ?>
        <div class="notice notice-error inline" role="alert">
            <p><strong><?php esc_html_e('Deleting the Rebroker Integrator account will stop CRM synchronization.', 'rebroker'); ?></strong>
                <?php esc_html_e('Cancel to keep importing. If you must delete this account, disconnect Rebroker first and reassign its content to another user.', 'rebroker'); ?></p>
        </div>
        <?php
    }

    // A later role change must never give this application password broader access.
    public function guardPassword(\WP_Error $errors, \WP_User $user, array $item): void
    {
        $state = get_option(self::OPTION);
        if ($state && $state['uuid'] === $item['uuid'] && $state['user'] === $user->ID
            && ($state['status'] === 'disconnecting' || $state['url'] !== $this->url()
                || !Capabilities::isDedicatedIntegrator($user))) {
            $errors->add('rebroker_invalid_account', __('The Rebroker connection requires its dedicated account and original site address.', 'rebroker'));
        }
    }

    public function registerRoute(): void
    {
        register_rest_route('rebroker/v1', '/connection', [
            'methods' => 'GET',
            'permission_callback' => function (): bool {
                $state = get_option(self::OPTION);
                return $state && $state['status'] !== 'disconnecting'
                    && $state['url'] === $this->url()
                    && $state['user'] === get_current_user_id()
                    && $state['uuid'] === rest_get_authenticated_app_password()
                    && Capabilities::isDedicatedIntegrator(wp_get_current_user());
            },
            'callback' => function (): \WP_REST_Response {
                return new \WP_REST_Response([
                    'url' => $this->url(),
                    'username' => wp_get_current_user()->user_login,
                    'uuid' => rest_get_authenticated_app_password(),
                ], 200, ['Cache-Control' => 'private, no-store']);
            },
        ]);
    }

    private function request(string $action, array $fields): string
    {
        $response = wp_safe_remote_post(self::API . $action, [
            'timeout' => $action === 'activate' ? 45 : 15,
            'redirection' => 0,
            'sslverify' => true,
            'limit_response_size' => 4096,
            'headers' => ['Content-Type' => 'application/json', 'Accept' => 'application/json'],
            'body' => wp_json_encode(['url' => $this->url()] + $fields),
        ]);
        $payload = json_decode(wp_remote_retrieve_body($response), true);
        $status = $payload['status'] ?? '';
        $trial = $payload['trial'] ?? null;
        $this->trial = null;
        if ($status === 'connected' && is_array($trial) && is_bool($trial['active'] ?? null)
            && is_int($trial['ends_at'] ?? null) && $trial['ends_at'] > 0 && ($trial['limit'] ?? null) === 5) {
            $this->trial = ['active' => $trial['active'], 'ends_at' => $trial['ends_at']];
        }
        $http = wp_remote_retrieve_response_code($response);
        if (($http === 200 && in_array($status, ['valid', 'connected', 'disconnected'], true))
            || ($http === 422 && in_array($status, ['failed', 'invalid', 'unpaired'], true))) {
            return $status;
        }
        return 'unknown';
    }

    public function handle(): void
    {
        if (!isset($_POST['rb_action']) || !current_user_can('manage_options')) {
            return;
        }
        if (isset($_POST['rb_disconnect_nonce'])) {
            check_admin_referer(self::NONCE, 'rb_disconnect_nonce');
        } else {
            check_admin_referer(self::NONCE, 'rb_activation_nonce');
        }
        $action = is_string($_POST['rb_action']) ? sanitize_key(wp_unslash($_POST['rb_action'])) : '';
        $started = (int) get_option(self::LOCK);
        if ($started && $started < time() - 120) {
            delete_option(self::LOCK);
        }
        if (!add_option(self::LOCK, time(), '', false)) {
            $this->error = __('A connection request is in progress. Try again shortly.', 'rebroker');
            return;
        }
        try {
            $state = get_option(self::OPTION);
            if ($state && $state['url'] !== $this->url()) {
                $this->error = __('The site address has changed. Contact Rebroker before changing this connection.', 'rebroker');
                return;
            }
            if ($action === 'activate' && !$state && !empty($_POST['rb_agree'])) {
                $code = sanitize_text_field(wp_unslash($_POST['rb_code'] ?? ''));
                $this->activate(strtoupper(str_replace([' ', '-'], '', $code)));
            } elseif ($action === 'status' && $state && $state['status'] !== 'disconnecting' && !$this->connectionProblem()) {
                $this->check($state);
            } elseif ($action === 'disconnect' && $state && !empty($_POST['rb_confirm'])) {
                $this->disconnect($state);
            }
        } finally {
            delete_option(self::LOCK);
        }
    }

    private function account(): ?\WP_User
    {
        $saved = get_option(self::ACCOUNT);
        if ($saved && !get_userdata($saved['id'])) {
            delete_option(self::ACCOUNT);
            $saved = false;
        }
        if (!$saved) {
            $login = 'rb_sync_' . bin2hex(random_bytes(8));
            $id = wp_insert_user([
                'user_login' => $login, 'user_pass' => wp_generate_password(64, true, true),
                'display_name' => 'Rebroker', 'role' => Capabilities::ROLE,
            ]);
            if (is_wp_error($id)) {
                return null;
            }
            $saved = ['id' => $id, 'login' => $login];
            if (!add_option(self::ACCOUNT, $saved, '', false)) {
                return null;
            }
        }
        // Keep the original author for subsequent imports. Never adopt an existing login.
        $user = get_userdata($saved['id']);
        return $user && $user->user_login === $saved['login'] && Capabilities::isDedicatedIntegrator($user)
            && wp_is_application_passwords_available_for_user($user) ? $user : null;
    }

    private function activate(string $code): void
    {
        if (!current_user_can('create_users') || !current_user_can('promote_users') || is_multisite()
            || !is_ssl() || !str_starts_with($this->url(), 'https://') || !wp_is_application_passwords_available()
            || rest_url('rebroker/v1/connection') !== $this->url() . '/wp-json/rebroker/v1/connection') {
            $this->error = __('Use an administrator account on a single HTTPS site with application passwords and /wp-json/ permalinks enabled.', 'rebroker');
            return;
        }
        $result = preg_match('/^[A-F0-9]{24}$/D', $code) ? $this->request('check', ['code' => $code]) : 'invalid';
        if ($result !== 'valid') {
            $this->error = $result === 'invalid'
                ? __('This code is invalid, expired or for another site. Check the address or request a new code.', 'rebroker')
                : __('Could not verify the code with Rebroker. Try again later.', 'rebroker');
            return;
        }
        $user = $this->account();
        $token = bin2hex(random_bytes(32));
        $password = $user ? Passwords::create_new_application_password($user->ID, [
            'name' => 'Rebroker API', 'app_id' => wp_generate_uuid4(),
        ]) : null;
        if (!$password || is_wp_error($password)) {
            $this->error = __('Could not prepare the dedicated integrator account. Check its role and application passwords.', 'rebroker');
            return;
        }
        $state = [
            'url' => $this->url(), 'user' => $user->ID, 'uuid' => $password[1]['uuid'],
            'token' => $token, 'status' => 'pending',
        ];
        // Persist the proof before the API calls back. The plaintext password is sent only once.
        if (!add_option(self::OPTION, $state, '', false)) {
            Passwords::delete_application_password($user->ID, $state['uuid']);
            $this->error = __('Could not save the connection.', 'rebroker');
            return;
        }
        $result = $this->request('activate', [
            'code' => $code, 'token' => $token, 'username' => $user->user_login,
            'password' => $password[0], 'uuid' => $state['uuid'],
        ]);
        if ($result === 'connected') {
            $this->connected($state);
        } elseif (in_array($result, ['invalid', 'failed'], true)) {
            $this->clear($state);
        } else {
            $this->error = __('Activation was not confirmed. Check the connection before trying again.', 'rebroker');
        }
    }

    private function connected(array $state): void
    {
        $state['status'] = 'connected';
        unset($state['trial']);
        if ($this->trial !== null) {
            $state['trial'] = $this->trial;
        }
        update_option(self::OPTION, $state, false);
        $this->notice = __('Connection verified. Imports require an active plan and a configured CRM export.', 'rebroker');
    }

    private function check(array $state): void
    {
        $result = $this->request('status', ['token' => $state['token']]);
        if ($result === 'connected') {
            $this->connected($state);
        } elseif ($result === 'unpaired' && $state['status'] === 'pending') {
            $this->clear($state);
        } else {
            if ($state['status'] === 'connected') {
                $state['status'] = 'unverified';
                update_option(self::OPTION, $state, false);
            }
            $this->error = __('Connection check failed. Verify REST API access and the application password or contact Rebroker.', 'rebroker');
        }
    }

    private function revoke(array $state): bool
    {
        $user = $state['user'];
        $uuid = $state['uuid'];
        if (Passwords::get_user_application_password($user, $uuid)) {
            Passwords::delete_application_password($user, $uuid);
        }
        if (Passwords::get_user_application_password($user, $uuid)) {
            $this->error = __('Could not revoke the application password. Revoke it in the integrator profile.', 'rebroker');
            return false;
        }
        return true;
    }

    private function clear(array $state): void
    {
        if ($this->revoke($state)) {
            delete_option(self::OPTION);
            $this->error = __('Activation failed. Check REST API access and Basic Authorization, then try again.', 'rebroker');
        }
    }

    private function disconnect(array $state): void
    {
        if (!$this->revoke($state)) {
            return;
        }
        $state['status'] = 'disconnecting';
        update_option(self::OPTION, $state, false);
        $result = $this->request('disconnect', ['token' => $state['token']]);
        if (in_array($result, ['disconnected', 'unpaired'], true)) {
            delete_option(self::OPTION);
            $this->notice = __('Rebroker disconnected. To reconnect, request a new activation code.', 'rebroker');
        } else {
            $this->error = __('Local access revoked. Retry disconnection to confirm it with Rebroker.', 'rebroker');
        }
    }

    public function render(bool $showInquiry = true): void
    {
        $state = get_option(self::OPTION);
        $problem = $this->connectionProblem();
        $action = admin_url('admin.php?page=' . RebrokerPage::SLUG . '#rb-connection');
        ?>
        <section id="rb-connection" class="rb-panel rb-connection">
            <?php if ($this->error) : ?>
                <p class="rb-error" role="alert"><?php echo esc_html($this->error); ?></p>
            <?php elseif ($this->notice) : ?>
                <p class="rb-sent" role="status"><?php echo esc_html($this->notice); ?></p>
            <?php endif; ?>
            <?php if (!$state) : ?>
                <form class="rb-activate" method="post" action="<?php echo esc_url($action); ?>">
                    <?php wp_nonce_field(self::NONCE, 'rb_activation_nonce'); ?>
                    <div class="rb-code-row">
                        <div>
                            <h2>
                                <span class="dashicons dashicons-admin-network" aria-hidden="true"></span>
                                <label for="rb-code"><?php esc_html_e('Activation code for CRM imports', 'rebroker'); ?></label>
                            </h2>
                            <p id="rb-code-help"><?php esc_html_e('The code is valid for 24 hours. Check that it was issued for this address.', 'rebroker'); ?>
                                <strong><?php echo esc_html($this->url()); ?></strong></p>
                        </div>
                        <div>
                            <input id="rb-code" name="rb_code" type="text" autocomplete="off" spellcheck="false" maxlength="40"
                                placeholder="<?php esc_attr_e('Enter or paste your code', 'rebroker'); ?>" aria-describedby="rb-code-help" required>
                            <?php if ($showInquiry) : ?>
                                <p class="rb-code-request"><?php esc_html_e('No activation code?', 'rebroker'); ?>
                                    <a class="rb-link" href="#rb-form"><?php esc_html_e('Send inquiry', 'rebroker'); ?></a>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="rb-code-confirm">
                        <label class="rb-consent">
                            <input type="checkbox" name="rb_agree" value="1" required>
                            <span><?php esc_html_e('I authorize Rebroker to verify the code and site address at app.rebroker.pl, create a dedicated Rebroker Integrator account and send its username and application password to that service. It can publish, edit and permanently delete listings, agents and imported photos.', 'rebroker'); ?>
                            <a href="https://rebroker.pl/polityka-prywatnosci/" rel="noreferrer"><?php esc_html_e('Privacy policy', 'rebroker'); ?></a></span>
                        </label>
                        <button class="button button-primary" name="rb_action" value="activate"><?php esc_html_e('Connect to Rebroker', 'rebroker'); ?></button>
                    </div>
                </form>
            <?php else : ?>
                <h2><?php echo esc_html($problem ? __('CRM synchronization interrupted', 'rebroker') : match ($state['status']) {
                    'connected' => __('Rebroker connected', 'rebroker'),
                    'unverified' => __('Connection needs attention', 'rebroker'),
                    'disconnecting' => __('Disconnection pending', 'rebroker'),
                    default => __('Activation pending', 'rebroker'),
                }); ?></h2>
                <p><?php echo esc_html($state['url']); ?></p>
                <?php if ($problem) : ?>
                    <p class="rb-error" role="alert"><?php echo esc_html($problem); ?>
                        <a href="https://rebroker.pl/kontakt/" rel="noreferrer"><?php esc_html_e('Contact Rebroker', 'rebroker'); ?></a>
                    </p>
                <?php elseif ($state['status'] === 'connected' && isset($state['trial'])) : ?>
                    <div class="rb-trial">
                        <?php if ($state['trial']['active'] && $state['trial']['ends_at'] > time()) : ?>
                            <strong><?php
                                // translators: %s: end date and time in the site timezone.
                                echo esc_html(sprintf(__('Free trial · up to 5 listings until %s', 'rebroker'), wp_date('d.m.Y H:i T', $state['trial']['ends_at'])));
                            ?></strong>
                        <?php else : ?>
                            <strong><?php esc_html_e('Trial ended. Your listings are still on the site.', 'rebroker'); ?></strong>
                        <?php endif; ?>
                        <p><?php esc_html_e('After upgrading, check the connection and send a new full export from your CRM. Keep the existing connection.', 'rebroker'); ?></p>
                        <a class="button button-primary" href="https://rebroker.pl/kontakt/" rel="noreferrer"><?php esc_html_e('Order the full version', 'rebroker'); ?></a>
                        <a class="button" href="https://rebroker.pl/cennik/" rel="noreferrer"><?php esc_html_e('View pricing', 'rebroker'); ?></a>
                    </div>
                <?php endif; ?>
                <?php if (!$problem && $state['status'] !== 'disconnecting') : ?>
                    <form method="post" action="<?php echo esc_url($action); ?>">
                        <?php wp_nonce_field(self::NONCE, 'rb_activation_nonce'); ?>
                        <button class="button" name="rb_action" value="status"><?php esc_html_e('Check connection', 'rebroker'); ?></button>
                    </form>
                <?php endif; ?>
                <?php if ($state['url'] === $this->url()) : ?>
                <details>
                    <summary><?php esc_html_e('Disconnect Rebroker', 'rebroker'); ?></summary>
                    <form method="post" action="<?php echo esc_url($action); ?>">
                        <?php wp_nonce_field(self::NONCE, 'rb_disconnect_nonce'); ?>
                        <label class="rb-consent">
                            <input type="checkbox" name="rb_confirm" value="1" required>
                            <?php esc_html_e('Revoke access and stop synchronization. Existing content and the service agreement remain unchanged.', 'rebroker'); ?>
                        </label>
                        <button class="button" name="rb_action" value="disconnect"><?php esc_html_e('Confirm disconnection', 'rebroker'); ?></button>
                    </form>
                </details>
                <?php endif; ?>
            <?php endif; ?>
        </section>
        <?php
    }
}
