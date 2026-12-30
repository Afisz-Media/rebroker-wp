<?php
/** Run on a disposable WordPress site. Intercept every message before transport. */
defined('WP_CLI') && WP_CLI || exit;

use Rebroker\Admin\CrmInquiry;

$check = static function (bool $ok, string $message): void {
    if (!$ok) {
        throw new RuntimeException($message);
    }
};
$admin = get_current_user_id();
$sentKey = 'rebroker_crm_inquiry_' . $admin;
$messages = [];
$accept = false;
$mail = static function ($result, $args) use (&$messages, &$accept) {
    $messages[] = $args;
    return $accept;
};
$redirect = static function ($url, $status) use ($check) {
    $check($status === 303 && $url === admin_url('admin.php?page=rebroker#rb-import'), 'Unexpected redirect.');
    throw new RuntimeException('redirected');
};
$send = static function (array $fields) {
    $_POST['rb_inquiry'] = wp_slash($fields);
    $_POST['rb_nonce'] = $_REQUEST['rb_nonce'] = wp_create_nonce('rebroker_crm_inquiry');
    $inquiry = new CrmInquiry();
    try {
        $inquiry->handle();
    } catch (RuntimeException $exception) {
        if ($exception->getMessage() !== 'redirected') {
            throw $exception;
        }
    }
    ob_start();
    $inquiry->render();
    return ob_get_clean();
};
$fields = [
    'intent' => 'trial', 'name' => 'Jan Test', 'email' => 'test@example.invalid', 'phone' => '123 456 789',
    'crm' => 'other', 'other' => 'My CRM', 'range' => '51-100',
    'message' => 'A & B <script>test</script>', 'confirm' => '1',
    'website' => 'https://ignored.invalid', 'to' => 'ignored@example.invalid', 'price' => '0.01',
];
add_filter('pre_wp_mail', $mail, PHP_INT_MAX, 2);
add_filter('wp_redirect', $redirect, -100, 2);
delete_transient($sentKey);
try {
    wp_set_current_user(0);
    $check($send($fields) === '', 'Unauthenticated inquiry.');
    wp_set_current_user($admin);
    foreach ([
        ['confirm' => ''], ['email' => "test@example.invalid\nBcc: other@example.invalid"],
        ['name' => ['x']], ['range' => 'bad'], ['crm' => 'bad'], ['other' => ''],
        ['message' => str_repeat('x', 1001)],
    ] as $invalid) {
        $check(str_contains($send($invalid + $fields), 'role="alert"'), 'Missing validation error.');
    }
    $check(!$messages, 'Invalid inquiry reached the mail transport.');
    $html = $send($fields);
    $check(str_contains($html, 'role="alert"') && str_contains($html, 'value="My CRM"')
        && !str_contains($html, '<script>') && !get_transient($sentKey), 'Failed inquiry lost or unsafe.');
    $accept = true;
    $html = $send($fields);
    $check(str_contains($html, 'rb-sent') && !str_contains($html, '<form'), 'Missing confirmation.');
    ob_start();
    (new Rebroker\Admin\RebrokerPage())->render();
    $dashboard = ob_get_clean();
    $check(!str_contains($dashboard, 'href="#rb-form"') && str_contains($dashboard, 'id="rb-code"'),
        'Dashboard has a dead form link after sending an inquiry.');
    $send($fields);
    $check(count($messages) === 2, 'Repeated inquiry sent.');
    $message = $messages[1];
    $check(str_contains($message['subject'], 'bezpłatny test CRM') && str_contains($message['message'], '14 dni'), 'Missing trial request.');
    $check($message['to'] === 'bok@afiszmedia.pl'
        && in_array('Reply-To: test@example.invalid', $message['headers'], true), 'Incorrect recipient or reply address.');
    foreach ([home_url('/'), rest_url('rebroker/v1/'), REBROKER_VERSION, 'My CRM', '400', 'Jan Test'] as $required) {
        $check(str_contains($message['message'], $required), 'Missing inquiry detail.');
    }
    foreach (['ignored.invalid', '<script>', '0.01'] as $invalid) {
        $check(!str_contains($message['message'], $invalid), 'Untrusted content in inquiry.');
    }
    delete_transient($sentKey);
    $send(['crm' => 'EstiCRM', 'range' => '251+'] + $fields);
    $check(str_contains($messages[2]['message'], 'EstiCRM') && !str_contains($messages[2]['message'], 'My CRM'),
        'CRM selection ignored.');
} finally {
    wp_set_current_user($admin);
    remove_filter('pre_wp_mail', $mail, PHP_INT_MAX);
    remove_filter('wp_redirect', $redirect, -100);
    delete_transient($sentKey);
    unset($_POST['rb_inquiry'], $_POST['rb_nonce'], $_REQUEST['rb_nonce']);
}
WP_CLI::success('CRM inquiry permissions, validation, prices, failure, delivery handoff and duplicate suppression verified.');
