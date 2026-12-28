<?php
// Uruchamiaj na świeżej instalacji z aktywną paczką Rebroker.
defined('ABSPATH') || exit;

$check = static function (bool $ok, string $message): void {
    if (!$ok) {
        throw new RuntimeException($message);
    }
};
$request = static function (string $path, array $params = [], int $expected = 200, string $method = 'GET') use ($check) {
    $request = new WP_REST_Request($method, '/rebroker/v1/' . $path);
    if ($method === 'GET') {
        $request->set_query_params($params);
    } else {
        $request->set_header('Content-Type', 'application/json');
        $request->set_body(wp_json_encode($params));
    }
    $response = rest_do_request($request);
    $check($response->get_status() === $expected, "$method $path zwrócił HTTP " . $response->get_status());
    return $response->get_data();
};

$editor = wp_insert_user([
    'user_login' => 'rebroker_test_editor', 'role' => 'editor',
    'user_pass' => wp_generate_password(),
]);
$check(!is_wp_error($editor), 'Nie udało się utworzyć redaktora.');
wp_set_current_user($editor);

$cases = [
    'agents' => ['agent', ['name' => 'Anna', 'phone' => 'test', 'idAgent' => 'A-6'], 'price'],
    'offers' => ['oferta', [
        'id' => 'O-6', 'title' => 'Dom', 'idAgent' => '100', 'sign' => 'T/06',
        'price' => '0', 'district' => 'Centrum', 'mapLatitude' => '51.0', 'virtualTour' => '',
    ], 'phone'],
];
$ids = [];
foreach ($cases as $path => [$type, $visible, $otherTypeKey]) {
    $id = wp_insert_post([
        'post_type' => $type, 'post_status' => 'publish', 'post_title' => "Test $type",
        'meta_input' => $visible + [
            'internal_note' => 'poza zakresem', '_protected' => 'ukryte', $otherTypeKey => 'inny typ',
        ],
    ], true);
    $check(!is_wp_error($id), "Nie utworzono wpisu $type.");
    $ids[$path] = $id;
    $item = $request("$path/$id");
    $check(array_diff_key($item['meta'], $visible) === [], "API $path ujawnia dodatkowe pola.");
    foreach ($visible as $key => $value) {
        $check(($item['meta'][$key] ?? null) === [$value], "Zmieniony format lub brak pola $path/$key.");
    }
    $list = $request($path);
    $check(count($list) === 1, "Niepoprawna liczba wpisów $path.");
    $row = $list[0] instanceof WP_REST_Response ? $list[0]->get_data() : $list[0];
    $check($row['meta'] === $item['meta'], "Lista $path zwraca inny zestaw pól.");
    $updated = $request("$path/$id", ['title' => "Nowy tytuł $type"], 200, 'PUT');
    $check($updated['meta'] === $item['meta'], "Inny zakres pól po aktualizacji $path.");
    $check(get_post_meta($id, 'internal_note', true) === 'poza zakresem', 'Odczyt zmienił obce dane.');
}

$filter = ['meta_key' => 'idAgent', 'meta_value' => 'A-6'];
$check(count($request('agents', $filter)) === 1, 'Nie działa filtrowanie po ID agenta.');
foreach (['internal_note', '_protected', 'price'] as $key) {
    $request('agents', ['meta_key' => $key, 'meta_value' => 'test'], 403);
}
$protect = static fn($protected, $key) => $protected || $key === 'idAgent';
add_filter('is_protected_meta', $protect, 10, 2);
$request('agents', $filter, 403);
foreach ($ids as $path => $id) {
    $check(!isset($request("$path/$id")['meta']['idAgent']), "Zignorowano ochronę pola przez WordPress w $path.");
}
remove_filter('is_protected_meta', $protect, 10);

// Sprawdzaj bezpośrednio bazę, bo odpowiedź REST pomija obce pola nawet po ich zapisaniu.
foreach (['agents' => ['phone', 'price', 'idAgent'], 'offers' => ['price', 'phone', 'id']] as $path => [$allowed, $other, $crmKey]) {
    $foreign = ['internal_note' => 'z CRM', '_protected' => 'z CRM', $other => 'z CRM', $crmKey => 'obce ID'];
    $new = $request($path, [
        'title' => "Nowy wpis $path", 'content' => '', 'meta' => [$allowed => '123'] + $foreign,
    ], 200, 'POST');
    $check(get_post_meta($new['id'], $allowed, true) === '123', "Nie zapisano $allowed w $path.");
    foreach (array_keys($foreign) as $key) {
        $check(!metadata_exists('post', $new['id'], $key), "Utworzono obce pole $key w $path.");
    }

    $id = $ids[$path];
    $request("$path/$id", ['meta' => [$allowed => '456'] + $foreign], 200, 'PUT');
    $check(get_post_meta($id, $allowed, true) === '456', "Nie zaktualizowano $allowed w $path.");
    $check(get_post_meta($id, $crmKey, true) === $cases[$path][1][$crmKey], "Nadpisano ID z CRM w $path.");
    foreach (['internal_note' => 'poza zakresem', '_protected' => 'ukryte', $other => 'inny typ'] as $key => $value) {
        $check(get_post_meta($id, $key, true) === $value, "Nadpisano $key w $path.");
    }
}

// Import CRM ma zaktualizować dozwolone pola i powiązanie z agentem.
$agent = ['idAgent' => 'A-6', 'name' => 'Anna', 'phone' => '789', 'internal_note' => 'z CRM', 'price' => '123'];
$check($request('add-agent', $agent, 200, 'POST')['post_id'] === $ids['agents'], 'Import utworzył nowego agenta.');
$check(get_post_meta($ids['agents'], 'phone', true) === '789', 'Import pominął telefon.');
$offer = [
    'details' => [
        'id' => 'O-6', 'idAgent' => 'A-6', 'idCategory' => 'Domy', 'price' => '0',
        'title' => 'Test importu', 'description' => 'Opis testowy', 'action' => 'update',
        'internal_note' => 'z CRM', 'phone' => '123',
    ],
    'energeticCharacteristic' => ['isEnergeticAudit' => '1', 'extra_energy' => 'z CRM'],
    'map' => ['mapLatitude' => '51.1', 'district' => 'Centrum', '_protected' => 'z CRM', 'id' => 'obce ID'],
    'pois' => ['jNbNatureType' => ['a', 'b'], 'extra_pois' => 'z CRM'],
];
$offerId = $ids['offers'];
$afterImport = [];
$onSave = static function ($postId) use (&$afterImport, $offerId) {
    if ($postId === $offerId) {
        $afterImport[] = get_post_meta($postId, 'price', true);
    }
};
add_action('wp_after_insert_post', $onSave);
$check($request('add-offer', $offer, 200, 'POST')['post_id'] === $offerId, 'Import utworzył nową ofertę.');
remove_action('wp_after_insert_post', $onSave);
$check($afterImport === ['0'], 'Po imporcie WordPress nie widzi nowej ceny.');
foreach ($ids as $path => $id) {
    $check(get_post_meta($id, 'internal_note', true) === 'poza zakresem', "Import nadpisał notatkę w $path.");
    $check(get_post_meta($id, '_protected', true) === 'ukryte', "Import nadpisał chronione pole w $path.");
}
$check(get_post_meta($ids['agents'], 'price', true) === 'inny typ', 'Import agenta zapisał cenę.');
$check(get_post_meta($offerId, 'phone', true) === 'inny typ', 'Import oferty zapisał telefon.');
$check(get_post($offerId)->post_content === 'Opis testowy', 'Import pominął opis.');
foreach (['id' => 'O-6', 'idAgent' => (string) $ids['agents'], 'price' => '0', 'isEnergeticAudit' => '1',
          'mapLatitude' => '51.1', 'jNbNatureType' => 'a|b'] as $key => $value) {
    $check(get_post_meta($offerId, $key, true) === $value, "Niepoprawny zapis $key przy imporcie.");
}
foreach (['action', 'description', 'extra_energy', 'extra_pois'] as $key) {
    $check(!metadata_exists('post', $offerId, $key), "Import oferty zapisał dodatkowe pole $key.");
}

// Przy zapisie pojedynczego pola niedozwolony klucz musi skutkować błędem.
$single = ['post_id' => $offerId, 'meta_value' => '199'];
foreach (['internal_note', '_protected', 'phone', 'id', ' price ', ['price']] as $key) {
    $request('update-offer-meta', $single + ['meta_key' => $key], 400, 'POST');
}
$check(get_post_meta($offerId, 'internal_note', true) === 'poza zakresem', 'Pojedynczy zapis zmienił notatkę.');
$check(get_post_meta($offerId, 'price', true) === '0', 'Zmieniono cenę pomimo błędu.');
$request('update-offer-meta', $single + ['meta_key' => 'price'], 200, 'POST');
$check(get_post_meta($offerId, 'price', true) === '199', 'Pojedynczy zapis nie zmienił ceny.');

add_filter('auth_post_meta_price_for_oferta', '__return_false');
$request('update-offer-meta', ['post_id' => $offerId, 'meta_key' => 'price', 'meta_value' => '222'], 403, 'POST');
$request("offers/$offerId", ['meta' => ['price' => '333']], 200, 'PUT');
$request('add-offer', $offer, 200, 'POST');
$check(get_post_meta($offerId, 'price', true) === '199', 'Pominięto zakaz edycji ceny.');
$offer['details']['id'] = 'O-7';
$restricted = $request('add-offer', $offer, 200, 'POST')['post_id'];
$check(!metadata_exists('post', $restricted, 'price'), 'Import zignorował zakaz edycji ceny.');
$check(!metadata_exists('post', $restricted, 'internal_note'), 'Nowa oferta zawiera obcą notatkę.');
$check(get_post_meta($restricted, 'mapLatitude', true) === '51.1', 'Zakaz edycji ceny zablokował całą ofertę.');
remove_filter('auth_post_meta_price_for_oferta', '__return_false');

// Chroniony identyfikator nie może doprowadzić do utworzenia profilu bez powiązania z CRM.
add_filter('is_protected_meta', $protect, 10, 2);
$before = wp_count_posts('agent')->publish;
$request('add-agent', ['idAgent' => 'A-7', 'name' => 'Nowy'], 403, 'POST');
$check(wp_count_posts('agent')->publish === $before, 'Utworzono agenta mimo blokady ID.');
remove_filter('is_protected_meta', $protect, 10);

wp_set_current_user(0);
$request('agents', [], 401);
$request('update-offer-meta', $single + ['meta_key' => 'price'], 401, 'POST');
echo "API zwraca, filtruje i zapisuje tylko dozwolone metadane.\n";
