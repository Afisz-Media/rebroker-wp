<?php
// Uruchamiaj przez test-migration.sh wyłącznie w jednorazowej instalacji WordPressa.
defined('WP_CLI') && WP_CLI || exit;

$check = static function (bool $ok, string $message): void {
    if (!$ok) {
        WP_CLI::error($message);
    }
};
$send = static function (string $route, array $data) use ($check): array {
    $request = new WP_REST_Request('POST', '/rebroker/v1/' . $route);
    $request->set_header('Content-Type', 'application/json');
    $request->set_body(wp_json_encode($data));
    $response = rest_do_request($request);
    $check($response->get_status() === 200, "Błąd API podczas migracji ($route).");
    return $response->get_data();
};

$snapshot = static function (int $agent, int $offer): array {
    $photo = get_post_thumbnail_id($offer);
    $path = get_attached_file($photo);
    return [
        get_permalink($offer), get_permalink($agent),
        get_post_meta($offer, 'id', true), get_post_meta($agent, 'idAgent', true),
        get_post_meta($offer, 'idAgent', true), get_post_meta($offer, 'price', true),
        get_post_meta($offer, 'custom_field', true), wp_get_post_terms($offer, 'offer_type', ['fields' => 'ids']),
        $photo, $path && is_file($path) ? hash_file('sha256', $path) : null,
        get_option(Rebroker\Admin\DeletionSettings::OPTION), rest_url('rebroker/v1/'),
    ];
};

if ($args[0] === 'before') {
    $integrator = wp_insert_user([
        'user_login' => 'migration_fixture',
        'user_pass' => wp_generate_password(),
        'role' => Rebroker\Capabilities::ROLE,
    ]);
    $check(!is_wp_error($integrator), 'Nie udało się utworzyć konta testowego.');
    $agent = $send('add-agent', ['idAgent' => '501', 'name' => 'Anna', 'surname' => 'Testowa'])['post_id'];
    $offer = $send('add-offer', ['details' => [
        'id' => '502', 'idAgent' => '501', 'idCategory' => 'Domy', 'price' => '500000', 'title' => 'Dom testowy',
    ]])['post_id'];
    $check((int) get_post_meta($offer, 'idAgent', true) === $agent, 'Brak powiązania z agentem.');
    update_post_meta($offer, 'custom_field', 'zostaje');
    update_option(Rebroker\Admin\DeletionSettings::OPTION, ['oferta' => false, 'agent' => true]);
    $upload = wp_upload_bits('migration.png', null, file_get_contents(getenv('REBROKER_TEST_IMAGE')));
    $check(!$upload['error'], 'Nie zapisano zdjęcia testowego.');
    $id = wp_insert_attachment(['post_mime_type' => 'image/png', 'post_status' => 'inherit'], $upload['file'], $offer);
    Rebroker\ImportedImages::mark($id, $offer, 'https://images.example.invalid/migration.png');
    update_post_meta($offer, '_thumbnail_id', $id);
    $check(is_file(get_attached_file($id)), 'Brakuje zdjęcia przed migracją.');
    add_option('rebroker_test_migration', [$agent, $offer, $integrator, $snapshot($agent, $offer)]);
    return;
}

[$agent, $offer, $integrator, $before] = get_option('rebroker_test_migration');
$check(REBROKER_VERSION === getenv('EXPECTED_VERSION'), 'Po migracji działa inna wersja.');
$check($before === $snapshot($agent, $offer), 'Migracja zmieniła dane, ustawienia, zdjęcie albo adresy.');
$check(url_to_postid(get_permalink($offer)) === $offer && url_to_postid(get_permalink($agent)) === $agent,
    'Po migracji oferta lub agent nie są dostępne pod wcześniejszymi adresami.');
wp_set_current_user($integrator);
$check(current_user_can('edit_post', $offer) && current_user_can('edit_post', $agent)
    && current_user_can(Rebroker\Capabilities::SYNC) && !current_user_can('upload_files')
    && !current_user_can('manage_options'), 'Zmienione uprawnienia integratora.');
$send('update-offer-meta', ['post_id' => $offer, 'meta_key' => 'price', 'meta_value' => '495000']);
$check(get_post_meta($offer, 'price', true) === '495000', 'Nie działa synchronizacja po migracji.');
delete_option('rebroker_test_migration');
WP_CLI::success('Migracja zachowała wpisy, pola, zdjęcie, adresy i ustawienia. Konto integratora zmieniło cenę przez API.');
