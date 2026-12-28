<?php
// Uruchamiaj po aktywacji ZIP-a wyłącznie w jednorazowej instalacji testowej.
defined('ABSPATH') || exit;

$check = static function (bool $ok, string $message): void {
    if (!$ok) {
        throw new RuntimeException($message);
    }
};

$import = static function ($id, string $name, string $phone = 'test', int $status = 200) use ($check): array {
    $request = new WP_REST_Request('POST', '/rebroker/v1/add-agent');
    $request->set_header('Content-Type', 'application/json');
    $request->set_body(wp_json_encode([
        'idAgent' => $id, 'name' => $name, 'surname' => 'Testowy', 'phone' => $phone,
    ]));
    $response = rest_do_request($request);
    $check($response->get_status() === $status, "Import $name zwrócił HTTP " . $response->get_status());
    return $response->get_data();
};

$manual = static function (string $name, array $meta = []): int {
    $post = wp_insert_post([
        'post_type' => 'agent', 'post_status' => 'publish',
        'post_title' => "$name Testowy", 'meta_input' => $meta,
    ], true);
    if (is_wp_error($post)) {
        throw new RuntimeException($post->get_error_message());
    }
    return $post;
};

$first = $import(123, 'Jan', 'first')['post_id'];
$second = $import(456, 'Jan', 'second')['post_id'];
$check(get_post_status($first) === 'publish', 'Nowy profil nie został opublikowany.');
$check($first !== $second, 'Import połączył agentów z różnymi ID.');
$check(get_post_meta($first, 'idAgent', true) === '123', 'Zmieniono ID pierwszego agenta.');
$check(get_post_meta($first, 'phone', true) === 'first', 'Nadpisano telefon pierwszego agenta.');

$unlinked = $manual('Jan', ['idAgent' => '']);
$check($import('456', 'Jan', 'updated')['post_id'] === $second, 'ID musi mieć pierwszeństwo przed nazwą.');
$check(get_post_meta($second, 'phone', true) === 'updated', 'Nie zapisano nowych danych.');
$check($import(789, 'Jan')['post_id'] === $unlinked, 'Pominięto profil z pustym ID.');
$check(get_post_meta($unlinked, 'idAgent', true) === '789', 'Nie przypisano ID do profilu.');

$other = $manual('Adam');
$check($import(101, 'Adam')['post_id'] === $other, 'Pominięto profil bez pola ID.');
$check($import(101, 'Adrian')['post_id'] === $other, 'Zmiana imienia utworzyła duplikat.');

$left = $manual('Piotr');
$right = $manual('Piotr', ['idAgent' => '']);
$before = wp_count_posts('agent')->publish;
$error = $import(102, 'Piotr', 'conflict', 409);
$check($error['code'] === 'agent_import_conflict', 'Brak kodu konfliktu dla integratora.');
$check(wp_count_posts('agent')->publish === $before, 'Konflikt utworzył nowy profil.');
foreach ([$left, $right] as $post) {
    $check(get_post_meta($post, 'idAgent', true) === '', 'Konflikt zmienił ID.');
    $check(!metadata_exists('post', $post, 'phone'), 'Konflikt zmienił dane kontaktowe.');
}

$manual('Marek', ['idAgent' => '101']);
$import(101, 'Adrian', 'conflict', 409);
$check(get_post_meta($other, 'phone', true) === 'test', 'Zmieniono profil przy zduplikowanym ID.');
$import(' ', 'Adam', 'invalid', 400);

// Sprawdź pierwsze powiązanie po nazwie oraz kolejną synchronizację po ID.
foreach (['draft', 'pending', 'private', 'publish', 'future'] as $index => $status) {
    $name = "Profil-$status";
    $description = "<p>Opis agenta w WordPressie – $status.</p>";
    $profile = [
        'post_type' => 'agent',
        'post_status' => $status,
        'post_title' => "$name Testowy",
        'post_content' => $description,
    ];
    if ($status === 'future') {
        $profile['post_date'] = wp_date('Y-m-d H:i:s', time() + DAY_IN_SECONDS);
    }
    $profileId = wp_insert_post($profile, true);
    $check(!is_wp_error($profileId) && get_post_status($profileId) === $status, "Nie utworzono profilu $status.");
    foreach ([$name, "Zmiana-$status", "Powrót-$status"] as $step => $newName) {
        if ($step === 2) {
            $check((bool) wp_trash_post($profileId), "Nie przeniesiono profilu $status do kosza.");
        }
        $result = $import(2000 + $index, $newName, "tel-$newName");
        $check($result['post_id'] === $profileId, "Import utworzył duplikat profilu $status.");
        $saved = get_post($profileId);
        $check($saved->post_status === $status, "Import zmienił status $status.");
        $check(!metadata_exists('post', $profileId, '_wp_trash_meta_time'), 'Nie usunięto daty przeniesienia do kosza.');
        $check($saved->post_content === $description, "Import zmienił opis profilu $status.");
        $check($saved->post_title === "$newName Testowy", "Nie zaktualizowano nazwy profilu $status.");
        $check(get_post_meta($profileId, 'phone', true) === "tel-$newName", "Nie zapisano telefonu dla $status.");
        if ($status === 'future') {
            $check($saved->post_date === $profile['post_date'], 'Zmieniono zaplanowany termin publikacji.');
        }
    }
}

// Identyczne imię i nazwisko nie wystarcza do przywrócenia wpisu.
$manualId = $manual('Tomasz');
wp_trash_post($manualId);
$newId = $import(2100, 'Tomasz')['post_id'];
$check($newId !== $manualId && get_post_status($manualId) === 'trash', 'Przywrócono ręczny profil bez ID.');
wp_trash_post($newId);
$sameName = $manual('Tomasz');
$check($import('2100', 'Tomasz')['post_id'] === $newId, 'Ręczny profil ma pierwszeństwo przed ID w koszu.');
$check(!metadata_exists('post', $sameName, 'idAgent'), 'Zmieniono ręczny profil o tym samym nazwisku.');
echo "Dopasowanie agentów w REST API działa poprawnie.\n";
