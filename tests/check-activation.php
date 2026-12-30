<?php
/** Disposable site only. Intercept the service transport and exercise real WP application passwords. */
defined('WP_CLI') && WP_CLI || exit;

use Rebroker\Admin\Activation;
use Rebroker\Capabilities;

$_SERVER['HTTPS'] = 'on';
$admin = get_current_user_id();
$assert = static function ($condition, string $message) {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};
$code = strtoupper(bin2hex(random_bytes(12)));
$send = static function (string $action, bool $consent = true) use ($code): void {
    $_POST = [
        'rb_action' => $action, 'rb_code' => $code, 'rb_agree' => $consent, 'rb_confirm' => $consent,
        'rb_activation_nonce' => wp_create_nonce('rebroker_pairing'),
    ];
    $_REQUEST = $_POST;
    (new Activation())->handle();
};
$mode = 'invalid';
$calls = [];
$id = 0;
$uuid = '';
$token = '';
add_filter('application_password_is_api_request', '__return_true');
add_filter('pre_http_request', static function ($pre, $args, $url) use ($assert, &$mode, &$calls, &$id, &$uuid, &$token, $admin, $code) {
    $method = basename($url);
    $assert($url === 'https://app.rebroker.pl/api/v1/wordpress/' . $method && $args['method'] === 'POST'
        && !$args['redirection'] && $args['sslverify'], 'Unexpected transport.');
    $body = json_decode($args['body'], true);
    $assert($body['url'] === untrailingslashit(home_url()), 'Site address missing.');
    $calls[] = $method;
    if ($method === 'check') {
        $assert(count($body) === 2 && $body['code'] === $code, 'Unexpected preflight fields.');
        $result = $mode === 'invalid' ? 'invalid' : 'valid';
    } elseif ($method === 'activate') {
        $state = get_option('rebroker_connection');
        $assert($state['status'] === 'pending' && !str_contains(serialize($state), $body['password'])
            && !str_contains(serialize($state), $code), 'Unexpected local credentials.');
        $user = wp_authenticate_application_password(null, $body['username'], $body['password']);
        $assert($user instanceof WP_User && $user->roles === [Capabilities::ROLE] && !$user->has_cap('manage_options'), 'Wrong account.');
        $assert(!$id || $id === $user->ID, 'Reconnection changed import owner.');
        $id = $user->ID;
        $user->add_cap('manage_options');
        $assert(is_wp_error(wp_authenticate_application_password(null, $body['username'], $body['password'])),
            'The application password retained access after a role change.');
        $user->remove_cap('manage_options');
        $uuid = $body['uuid'];
        $token = $body['token'];
        $path = '/rebroker/v1/connection';
        $assert(rest_do_request($path)->get_status() === 403, 'An admin cookie must not prove the connection.');
        wp_set_current_user($id);
        $GLOBALS['wp_rest_application_password_uuid'] = wp_generate_uuid4();
        $assert(rest_do_request($path)->get_status() === 403, 'Wrong application UUID accepted.');
        $GLOBALS['wp_rest_application_password_uuid'] = $uuid;
        $response = rest_do_request($path);
        $assert($response->get_status() === 200 && $response->get_data() === [
            'url' => $body['url'], 'username' => $body['username'], 'uuid' => $uuid,
        ], 'Proof failed.');
        wp_set_current_user($admin);
        unset($GLOBALS['wp_rest_application_password_uuid']);
        if ($mode === 'timeout') {
            return new WP_Error('timeout');
        }
        $result = $mode === 'failed' ? 'failed' : 'connected';
    } else {
        $assert($body['token'] === $token && count($body) === 2, 'Unexpected management fields.');
        if ($mode === 'offline') {
            return new WP_Error('timeout');
        }
        $result = $method === 'disconnect' ? 'disconnected' : 'connected';
    }
    $payload = ['status' => $result];
    if (in_array($mode, ['trial', 'expired'], true)) {
        $payload['trial'] = ['active' => true, 'ends_at' => time() + ($mode === 'trial' ? 10000 : -10000), 'limit' => 5];
    }
    return ['response' => ['code' => in_array($result, ['invalid', 'failed'], true) ? 422 : 200], 'body' => wp_json_encode($payload)];
}, 1, 3);

$count = count_users()['total_users'];
$send('activate', false);
wp_set_current_user(0);
$send('activate');
wp_set_current_user($admin);
$assert(!$calls, 'Missing consent or administrator rights.');
$send('activate');
$assert($calls === ['check'] && count_users()['total_users'] === $count, 'Invalid code created a user.');
$mode = 'failed';
$send('activate');
$assert($id && !get_option('rebroker_connection') && !WP_Application_Passwords::get_user_application_passwords($id), 'Failed connection left access.');
$other = WP_Application_Passwords::create_new_application_password($id, ['name' => 'Separate test']);
$mode = 'timeout';
$send('activate');
$assert(get_option('rebroker_connection')['status'] === 'pending', 'Lost in-flight connection.');
$send('status');
$assert(get_option('rebroker_connection')['status'] === 'connected', 'Recovery failed.');
foreach (['trial', 'expired', 'normal'] as $mode) {
    $send('status');
    ob_start();
    (new Activation())->render();
    $html = ob_get_clean();
    $assert(!str_contains($html, 'id="rb-code"'), 'Connected site still prompts for an activation code.');
    $assert(str_contains($html, 'class="rb-trial"') === ($mode !== 'normal'), 'Incorrect trial state.');
    $assert((str_contains($html, 'Trial ended') || str_contains($html, 'Test zakończony')) === ($mode === 'expired'), 'Incorrect expiry.');
}
$before = count($calls);
$send('activate');
$send('disconnect', false);
$assert(count($calls) === $before, 'Duplicate activation or unconfirmed disconnect.');
$mode = 'offline';
$send('disconnect');
$assert(!WP_Application_Passwords::get_user_application_password($id, $uuid)
    && get_option('rebroker_connection')['status'] === 'disconnecting', 'Offline revocation failed.');
$mode = 'normal';
$send('disconnect');
$assert(!get_option('rebroker_connection') && WP_Application_Passwords::get_user_application_password($id, $other[1]['uuid']), 'Unrelated password revoked.');
$send('activate');
$assert(get_option('rebroker_connection')['status'] === 'connected', 'Reconnection failed.');
$send('disconnect');
get_userdata($id)->add_cap('manage_options');
$send('activate');
$assert(!get_option('rebroker_connection'), 'Elevated account used.');
get_userdata($id)->remove_cap('manage_options');
WP_Application_Passwords::delete_application_password($id, $other[1]['uuid']);
WP_CLI::success('Activation, proof, recovery, scoped revocation and reconnection.');
