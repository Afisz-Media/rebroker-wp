<?php
// Wyłącznie dla jednorazowej instalacji WordPressa z aktywnym ZIP-em Rebroker.
defined('ABSPATH') || exit;

$check = static function (bool $ok, string $message): void {
    if (!$ok) {
        throw new RuntimeException($message);
    }
};

$send = static function (string $route, array $data, int $status = 200) use ($check): array {
    $request = new WP_REST_Request('POST', '/rebroker/v1/' . $route);
    $request->set_header('Content-Type', 'application/json');
    $request->set_body(wp_json_encode($data));
    $response = rest_do_request($request);
    $check($response->get_status() === $status, "$route zwrócił HTTP " . $response->get_status());
    return $response->get_data();
};

$png = file_get_contents(getenv('REBROKER_TEST_IMAGE'));
$download = static function ($response, $args, $url) use ($png) {
    if (!str_starts_with($url, 'https://images.example.invalid/')) {
        return $response;
    }
    file_put_contents($args['filename'], $png);
    return [
        'headers' => ['content-type' => 'image/png', 'content-length' => strlen($png)],
        'response' => ['code' => 200, 'message' => 'OK'],
        'body' => '', 'cookies' => [], 'filename' => $args['filename'],
    ];
};
add_filter('pre_http_request', $download, 10, 3);

$manual = static function (int $parent, string $name) use ($check, $png): int {
    $type = wp_check_filetype($name)['type'];
    $upload = wp_upload_bits($name, null, $type === 'image/png' ? $png : '%PDF-1.4');
    $check(!$upload['error'], "Nie zapisano pliku $name.");
    $id = wp_insert_attachment([
        'post_title' => $name, 'post_mime_type' => $type, 'post_status' => 'inherit',
    ], $upload['file'], $parent, true);
    $check(!is_wp_error($id), "Nie dodano załącznika $name.");
    return $id;
};
$retained = static function (int $id) use ($check): void {
    $check(get_post_type($id) === 'attachment' && is_file(get_attached_file($id)), "Utracono plik $id.");
};

$offer = ['details' => ['id' => 3201, 'title' => 'Oferta testowa', 'idCategory' => 'Mieszkania']];
$agent = ['idAgent' => 3202, 'name' => 'Anna', 'surname' => 'Zdjęcie'];
$offerId = $send('add-offer', $offer)['post_id'];
$agentId = $send('add-agent', $agent)['post_id'];
$check((bool) wp_trash_post($offerId), 'Nie przeniesiono oferty do kosza.');
$send('add-offer', ['details' => ['id' => 3201]], 400);
$send('add-offer', ['details' => ['price' => 'błąd'] + $offer['details']], 400);
$check(get_post_status($offerId) === 'trash', 'Niepełne dane przywróciły ofertę.');
$denyRestore = static function ($caps, $cap, $userId, $args) use ($offerId) {
    return $cap === 'delete_post' && ($args[0] ?? 0) === $offerId ? ['do_not_allow'] : $caps;
};
add_filter('map_meta_cap', $denyRestore, 10, 4);
$send('add-offer', $offer, 403);
remove_filter('map_meta_cap', $denyRestore, 10);
$check(get_post_status($offerId) === 'trash', 'Przywrócono ofertę bez uprawnienia.');
$block = static fn() => false;
add_filter('pre_untrash_post', $block);
$send('add-offer', $offer, 409);
remove_filter('pre_untrash_post', $block);
$check(get_post_status($offerId) === 'trash', 'Pominięto blokadę przywrócenia.');
$offer['details']['id'] = '3201';
$offer['details']['title'] = 'Oferta wznowiona';
$check($send('add-offer', $offer)['post_id'] === $offerId, 'Utworzono kopię oferty z kosza.');
$check(get_post_status($offerId) === 'publish' && get_post($offerId)->post_title === 'Oferta wznowiona', 'Nie wznowiono oferty.');
$check(!metadata_exists('post', $offerId, '_wp_trash_meta_status'), 'Pozostał status oferty z kosza.');
$duplicate = wp_insert_post([
    'post_type' => 'oferta', 'post_status' => 'publish', 'post_title' => 'Starsza kopia',
    'meta_input' => ['id' => '3201'],
]);
wp_trash_post($duplicate);
$check($send('add-offer', $offer, 409)['code'] === 'offer_import_conflict', 'Brak konfliktu z kopią w koszu.');
$check(get_post_status($duplicate) === 'trash' && get_post_status($offerId) === 'publish', 'Konflikt zmienił status wpisów.');
wp_delete_post($duplicate, true);
$image = ['post_id' => $offerId, 'url' => 'https://images.example.invalid/offer.png'];
$plan = $manual($offerId, 'rzut.png');
$pdf = $manual($offerId, 'prospekt.pdf');
$legacy = $manual($offerId, 'starsze.png');
update_post_meta($legacy, '_source_url', $image['url']);

// Sam URL nie świadczy o pochodzeniu pliku z Rebroker.
$first = $send('media-from-url', $image)['attachment_id'];
$retained($legacy);
$check(Rebroker\ImportedImages::findByUrl($offerId, 'https://images.example.invalid/Offer.png') === null,
    'Pominięto wielkość liter w ścieżce zdjęcia.');
$send('add-offer', ['details' => ['price' => 'błąd'] + $offer['details']], 400);
$retained($first);
$check(get_post_meta($first, '_rebroker_imported', true) === (string) $offerId, 'Nie oznaczono pochodzenia zdjęcia.');

// Po zmianie konta integratora nadal można wymieniać zdjęcia przesłane przez poprzednie konto.
$admin = get_current_user_id();
$integrator = wp_insert_user([
    'user_login' => 'test_images_integrator', 'user_pass' => wp_generate_password(), 'role' => 'rebroker_integrator',
]);
$check(!is_wp_error($integrator), 'Nie utworzono konta do importu zdjęć.');
wp_set_current_user($integrator);
$check(!current_user_can('delete_post', $first) && !current_user_can('delete_post', $plan), 'Przyznano ogólne prawo usuwania załączników.');
$second = $send('media-from-url', $image)['attachment_id'];
$check(!get_post($first) && $second !== $first, 'Nie wymieniono własnego zdjęcia o tym samym URL.');
$retained($legacy);
$path = get_attached_file($second);
$check($send('add-offer', $offer)['post_id'] === $offerId, 'Powstał duplikat oferty.');
$check(!get_post($second) && !file_exists($path), 'Pozostało wcześniejsze zdjęcie z CRM.');
foreach ([$plan, $pdf, $legacy] as $id) {
    $retained($id);
}

$portrait = $manual($agentId, 'portret.png');
$photo = ['post_id' => $agentId, 'url' => 'https://images.example.invalid/agent.png'];
$imported = $send('media-from-url', $photo)['attachment_id'];
$send('add-agent', $agent);
$retained($imported);
$send('add-agent', $agent + ['photo' => $photo['url']]);
$check(!get_post($imported), 'Pozostało wymieniane zdjęcie agenta z CRM.');
$retained($portrait);

// Załącznik przeniesiony do innego wpisu lub wykorzystany jako jego miniatura pozostaje w bibliotece.
$moved = $send('media-from-url', $photo)['attachment_id'];
wp_update_post(['ID' => $moved, 'post_parent' => $offerId]);
$shared = $send('media-from-url', $image)['attachment_id'];
set_post_thumbnail($agentId, $shared);
$replacement = $send('media-from-url', $image)['attachment_id'];
$send('add-offer', $offer);
$retained($moved);
$retained($shared);
$check((int) get_post_thumbnail_id($agentId) === $shared, 'Utracono miniaturę innego wpisu.');
$check(!get_post($replacement), 'Pozostało zdjęcie niewspółdzielone.');

// Uprawnienie do edycji oferty nie wystarcza do usunięcia załącznika.
$protected = $send('media-from-url', $image)['attachment_id'];
$deny = static function ($caps, $cap, $userId, $args) use ($protected) {
    return $cap === 'delete_post' && ($args[0] ?? 0) === $protected ? ['do_not_allow'] : $caps;
};
add_filter('map_meta_cap', $deny, 10, 4);
$send('media-from-url', $image, 403);
$send('add-offer', $offer);
$retained($protected);
remove_filter('map_meta_cap', $deny, 10);

// Usunięcie oferty z CRM nie może omijać ochrony plików w bibliotece.
$last = $send('media-from-url', $image)['attachment_id'];
$offer['details']['action'] = 'delete';
wp_trash_post($offerId);
$restores = did_action('untrashed_post');
$send('add-offer', $offer);
$check(did_action('untrashed_post') === $restores, 'Polecenie usunięcia przywróciło ofertę.');
$check(!get_post($offerId) && !get_post($last), 'Nie usunięto oferty lub jej zdjęcia z CRM.');
foreach ([$plan, $pdf, $legacy, $shared, $moved] as $id) {
    $retained($id);
}
remove_filter('pre_http_request', $download, 10);
wp_set_current_user($admin);
echo "Ochrona ręcznie dodanych załączników działa poprawnie.\n";
