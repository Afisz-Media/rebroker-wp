<?php
// Wyłącznie dla świeżej instalacji testowej z aktywnym ZIP-em Rebroker.
defined('ABSPATH') || exit;

use Rebroker\Capabilities;

$check = static function (bool $ok, string $message): void {
    if (!$ok) {
        throw new RuntimeException($message);
    }
};
$call = static function (string $method, string $path, array $data = [], int $status = 200) use ($check) {
    $request = new WP_REST_Request($method, '/rebroker/v1/' . $path);
    if ($data) {
        $request->set_header('Content-Type', 'application/json');
        $request->set_body(wp_json_encode($data));
    }
    $response = rest_do_request($request);
    $check($response->get_status() === $status, "$method $path zwrócił HTTP " . $response->get_status() . " zamiast $status.");
    return $response->get_data();
};
$user = static function (string $role) use ($check): int {
    $id = wp_insert_user([
        'user_login' => 'test_role_' . $role,
        'user_pass' => wp_generate_password(),
        'role' => $role,
    ]);
    $check(!is_wp_error($id), "Nie utworzono konta z rolą $role.");
    return $id;
};

$check(get_role(Capabilities::ROLE) !== null, 'Brak roli Integrator Rebroker.');
$admin = get_current_user_id();
$editor = $user('editor');
$integrator = $user(Capabilities::ROLE);
$post = wp_insert_post(['post_type' => 'post', 'post_title' => 'Wpis', 'post_status' => 'publish']);
$page = wp_insert_post(['post_type' => 'page', 'post_title' => 'Strona', 'post_status' => 'publish']);
$agent = ['idAgent' => 'R8-Agent', 'name' => 'Test', 'surname' => 'Roli'];
$offer = ['details' => ['id' => 'R8-Oferta', 'idCategory' => 'Domy', 'idAgent' => 'R8-Agent', 'price' => '123']];
$agentId = $call('POST', 'add-agent', $agent)['post_id'];

foreach (['subscriber', 'contributor', 'author'] as $name) {
    wp_set_current_user($user($name));
    $call('GET', 'agents', [], 403);
    $call('POST', 'add-offer', $offer, 403);
    $call('POST', 'add-agent', $agent, 403);
}
// Nawet pełne prawa do publikacji artykułów i stron nie dają dostępu do Rebroker.
$author = wp_get_current_user();
foreach (['edit_others_posts', 'edit_pages', 'edit_others_pages', 'publish_pages'] as $cap) {
    $author->add_cap($cap);
}
$call('GET', 'agents', [], 403);
$call('POST', 'add-offer', $offer, 403);
$call('POST', 'add-agent', $agent, 403);
wp_set_current_user($integrator);
foreach (['edit_posts', 'edit_pages', 'publish_posts', 'publish_pages', 'delete_posts', 'delete_pages',
          'manage_options', 'install_plugins', 'activate_plugins', 'edit_users', 'manage_categories', 'upload_files'] as $cap) {
    $check(!current_user_can($cap), "Integrator otrzymał zbędne uprawnienie $cap.");
}
foreach ([$post, $page] as $id) {
    $check(!current_user_can('edit_post', $id) && !current_user_can('delete_post', $id), 'Dostęp do treści poza Rebroker.');
    $call('POST', 'media-from-url', ['post_id' => $id, 'url' => 'https://images.example.invalid/test.png'], 403);
}
$check($call('DELETE', 'delete-all-offers')['deleted'] === 0, 'Usunięto obce oferty.');
$check($call('POST', 'add-agent', $agent + ['phone' => '123'])['post_id'] === $agentId, 'Nie zaktualizowano profilu administratora.');
$check(get_post_meta($agentId, 'phone', true) === '123', 'Brak telefonu po imporcie.');
$offerId = $call('POST', 'add-offer', $offer)['post_id'];
$check(has_term('domy', 'offer_type', $offerId), 'Nie przypisano typu oferty.');
$check(get_post_meta($offerId, 'idAgent', true) === (string) $agentId, 'Nie powiązano agenta.');
$check(get_post_meta($offerId, 'price', true) === '123', 'Nie zapisano ceny.');
$newAgent = $call('POST', 'add-agent', ['idAgent' => 'R8-New', 'name' => 'Nowy'])['post_id'];
$call('DELETE', "agents/$newAgent");

foreach ([$admin, $editor, $integrator] as $id) {
    wp_set_current_user($id);
    foreach (['offers' => $offerId, 'agents' => $agentId] as $route => $item) {
        $call('GET', $route);
        $call('GET', "$route/$item");
        $check(current_user_can('edit_post', $item) && current_user_can('delete_post', $item), "Niepełny dostęp do $route.");
    }
    $call('POST', 'update-offer-meta', ['post_id' => $offerId, 'meta_key' => 'price', 'meta_value' => '234']);
    $check(current_user_can('manage_options') === ($id === $admin), 'Niepoprawny dostęp do ustawień.');
}

// Uprawnienia do ofert i agentów, publikowania i usuwania są niezależne.
$account = wp_get_current_user();
$account->add_cap('publish_rebroker_offers', false);
$call('POST', 'add-offer', $offer, 403);
$call('POST', 'add-agent', $agent);
$account->remove_cap('publish_rebroker_offers');
$account->add_cap('edit_published_rebroker_offers', false);
$call('POST', 'add-offer', $offer, 403);
$account->remove_cap('edit_published_rebroker_offers');
$account->add_cap('delete_published_rebroker_offers', false);
$call('DELETE', "offers/$offerId", [], 403);
$call('POST', 'add-offer', ['details' => ['id' => 'R8-Oferta', 'action' => 'delete']], 403);
$account->remove_cap('delete_published_rebroker_offers');
$check(wp_trash_post($offerId) instanceof WP_Post, 'Nie przeniesiono oferty do kosza.');
$check($call('POST', 'add-offer', $offer)['post_id'] === $offerId, 'Nie przywrócono oferty po ID.');
$call('DELETE', "offers/$offerId");
$call('DELETE', "agents/$agentId");
$check(!get_post($agentId) && !get_post($offerId), 'Nie usunięto wpisów Rebroker.');

wp_set_current_user($admin);
echo "Rola Integrator Rebroker i uprawnienia do ofert i agentów działają poprawnie.\n";
