<?php
// Uruchamiaj na jednorazowej instalacji WordPressa z aktywnym ZIP-em Rebroker.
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
    $check($response->get_status() === $status, "$method $path zwrócił HTTP " . $response->get_status());
    return $response->get_data();
};
$admin = get_current_user_id();
$manual = wp_insert_post(['post_type' => 'oferta', 'post_status' => 'publish', 'post_title' => 'Oferta ręczna']);
$legacy = wp_insert_post([
    'post_type' => 'oferta', 'post_status' => 'publish', 'post_title' => 'Starsze dane',
    'meta_input' => ['id' => 'legacy-v1'],
]);
$details = ['id' => 'other-v1', 'idCategory' => 'Domy', 'areaFlat' => '43'];
$other = $call('POST', 'add-offer', ['details' => $details])['post_id'];
$user = wp_insert_user([
    'user_login' => 'test_rebroker_v1', 'role' => Capabilities::ROLE, 'user_pass' => wp_generate_password(),
]);
$check(!is_wp_error($user), 'Brak konta integratora.');
wp_set_current_user($user);
$check(!current_user_can('manage_options') && !current_user_can('upload_files'), 'Nadmierne uprawnienia.');
$agent = $call('POST', 'add-agent', ['idAgent' => 'CRM-v1', 'name' => 'Jan'])['post_id'];
$details['id'] = 'sync-v1';
$details['idAgent'] = 'CRM-v1';
$id = $call('POST', 'add-offer', ['details' => $details])['post_id'];
$check(get_post_meta($id, 'areaFlat', true) === '43', 'Brak powierzchni mieszkania.');
$check(get_post_meta($id, 'idAgent', true) === (string) $agent, 'Nie połączono agenta.');
$numeric = $call('POST', 'add-agent', ['idAgent' => (string) $manual, 'name' => 'Adam'])['post_id'];
$details['idAgent'] = (string) $manual;
$call('PUT', "offers/$id", ['meta' => $details]);
$check(get_post_meta($id, 'idAgent', true) === (string) $numeric, 'Zapisano numer CRM zamiast ID WordPressa.');
$call('PUT', "offers/$id", ['meta' => ['idAgent' => 'unknown-v1']]);
$check(get_post_meta($id, 'idAgent', true) === (string) $numeric, 'Brak profilu usunął poprzednie powiązanie.');
$call('PUT', "offers/$id", ['meta' => ['idAgent' => 'CRM-v1']]);
$check(get_post_meta($id, 'idAgent', true) === (string) $agent, 'Tekstowe ID trafiło do motywu.');

$image = static fn(int $parent, string $type = 'image/png') => wp_insert_attachment([
    'post_title' => 'Test V1', 'post_status' => 'inherit', 'post_mime_type' => $type,
], false, $parent);
$first = $image($id);
$second = $image($id);
$plan = $image($id);
$foreign = $image($manual);
$pdf = $image($id, 'application/pdf');
$save = static fn($key, $value, $status = 200) => $call('POST', 'update-offer-meta', [
    'post_id' => $id, 'meta_key' => $key, 'meta_value' => $value,
], $status);
$save('_offer_photos', "$second|$first");
$save('_offer_plans', (string) $plan);
foreach (["$second|$foreign", "$first|", "0", "-1", '1abc', [$first], (string) $pdf, (string) $manual] as $bad) {
    $save('_offer_photos', $bad, 400);
}
$save('_rebroker_import_user', (string) $admin, 400);
$call('PUT', "offers/$id", ['meta' => ['_offer_photos' => (string) $foreign]]);
$meta = $call('GET', "offers/$id")['meta'];
$check($meta['_offer_photos'] === ["$second|$first"] && $meta['_offer_plans'] === [(string) $plan],
    'Niepoprawny odczyt zdjęć i planów.');
$check(!isset($meta['_rebroker_import_user']), 'Ujawniono wewnętrzny identyfikator konta.');
wp_get_current_user()->add_cap(Capabilities::IMAGES, false);
$save('_offer_plans', (string) $first, 403);
wp_get_current_user()->remove_cap(Capabilities::IMAGES);
wp_get_current_user()->add_cap(Capabilities::SYNC, false);
$call('DELETE', 'delete-all-offers', [], 403);
wp_get_current_user()->remove_cap(Capabilities::SYNC);
$check($call('DELETE', 'delete-all-offers')['deleted'] === 1, 'Nieprawidłowy zakres pełnego importu.');
$check(get_post_status($id) === 'trash' && get_post($first), 'Utracono ofertę lub zdjęcia.');
foreach ([$manual, $legacy, $other] as $protected) {
    $check(get_post_status($protected) === 'publish', 'Pełny import naruszył inne oferty.');
}
$check($call('POST', 'add-offer', ['details' => $details])['post_id'] === $id && get_post_status($id) === 'publish',
    'Pełny import zmienił ID lub nie przywrócił oferty.');
wp_set_current_user($admin);
$call('DELETE', 'delete-all-offers');
$check(get_post_status($manual) === 'publish' && get_post_status($legacy) === 'publish'
    && get_post_status($id) === 'publish' && get_post_status($other) === 'trash', 'Błędny zakres importu administratora.');
echo "Synchronizacja V1 zachowuje powiązania, galerię i ręczne oferty.\n";
