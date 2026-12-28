<?php
// Używaj tylko w jednorazowej instalacji WordPressa z aktywnym ZIP-em Rebroker.
defined('ABSPATH') || exit;

use Rebroker\Admin\DeletionSettings;
use Rebroker\ImportedImages;

$check = static function (bool $ok, string $message): void {
    if (!$ok) {
        throw new RuntimeException($message);
    }
};
$create = static function (string $type): int {
    $id = wp_insert_post(['post_type' => $type, 'post_status' => 'publish', 'post_title' => 'Test usuwania'], true);
    if (is_wp_error($id)) {
        throw new RuntimeException($id->get_error_message());
    }
    return $id;
};
$file = static function (int $parent, bool $imported) use ($check): int {
    $upload = wp_upload_bits('test.png', null, file_get_contents(REBROKER_PLUGIN_DIR . 'assets/images/rebroker-logo.png'));
    $check(!$upload['error'], 'Nie zapisano zdjęcia testowego.');
    $id = wp_insert_attachment(['post_mime_type' => 'image/png', 'post_status' => 'inherit'], $upload['file'], $parent, true);
    $check(!is_wp_error($id), 'Nie dodano załącznika.');
    if ($imported) {
        ImportedImages::mark($id, $parent, 'https://images.example.invalid/test.png');
    }
    return $id;
};

$offer = $create('oferta');
$agent = $create('agent');
$ordinary = $create('post');
$rows = static fn(int $id): array => apply_filters('post_row_actions', ['trash' => 'trash'], get_post($id));
$bulk = static fn(string $type): array => apply_filters("bulk_actions-edit-$type", ['trash' => 'trash']);
$check(isset($rows($offer)['delete'], $bulk('oferta')['rebroker_delete']), 'Brak potwierdzenia usunięcia oferty.');
$check(isset($rows($agent)['trash'], $bulk('agent')['trash'], $rows($ordinary)['trash']), 'Zmieniono domyślną obsługę kosza.');
$check(!isset($rows($offer)['trash']), 'Widoczna jest myląca akcja przeniesienia do kosza.');
$selection = [$create('oferta'), $create('oferta')];
set_current_screen('edit-oferta');
$nonce = wp_create_nonce('rebroker_delete-oferta-' . implode(',', $selection));
$_POST['rebroker_confirm'] = $_REQUEST['rebroker_confirm'] = $nonce;
$redirect = apply_filters('handle_bulk_actions-edit-oferta', '', 'rebroker_delete', $selection);
unset($_POST['rebroker_confirm'], $_REQUEST['rebroker_confirm']);
$check(str_contains($redirect, 'deleted=2') && !get_post($selection[0]) && !get_post($selection[1]), 'Nie usunięto potwierdzonego zestawu ofert.');
$check(get_post_status($offer) === 'publish', 'Usunięto niewybraną ofertę.');

$check(DeletionSettings::sanitize(null) === ['oferta' => false, 'agent' => false], 'Nie można odznaczyć obu opcji.');
update_option(DeletionSettings::OPTION, DeletionSettings::sanitize(['agent' => '1', 'oferta' => '0', 'post' => '1']));
$check(isset($rows($agent)['delete'], $bulk('agent')['rebroker_delete'], $rows($offer)['trash'], $bulk('oferta')['trash']), 'Ustawienia obu typów nie są niezależne.');
$check(isset($rows($ordinary)['trash']), 'Zmieniono obsługę zwykłych wpisów.');

$image = $file($offer, true);
$manual = $file($offer, false);
wp_trash_post($offer);
$check(get_post_status($offer) === 'trash' && is_file(get_attached_file($image)), 'Kosz nie zachował oferty i zdjęcia.');
delete_option(DeletionSettings::OPTION);
$check(get_post_status($offer) === 'trash', 'Zmiana ustawień opróżniła kosz.');
wp_untrash_post($offer);
$check(get_post_status($offer) !== 'trash' && get_post($image), 'Nie przywrócono oferty ze zdjęciem.');

// Obie opcje wyłączone. Wywołania integratora nadal mają usuwać trwale.
update_option(DeletionSettings::OPTION, ['oferta' => false, 'agent' => false]);
foreach (["agents/$agent" => $agent, "offers/$offer" => $offer] as $route => $id) {
    $result = rest_do_request(new WP_REST_Request('DELETE', "/rebroker/v1/$route"));
    $check($result->get_status() === 200 && !get_post($id), "API nie usunęło wpisu $id.");
}
$check(!get_post($image) && is_file(get_attached_file($manual)), 'Nieprawidłowe usuwanie zdjęć przez API.');
delete_option(DeletionSettings::OPTION);

$expired = $create('agent');
$image = $file($expired, true);
$manual = $file($expired, false);
wp_trash_post($expired);
update_post_meta($expired, '_wp_trash_meta_time', time() - (EMPTY_TRASH_DAYS + 1) * DAY_IN_SECONDS);
wp_set_current_user(0);
do_action('wp_scheduled_delete');
$check(!get_post($expired) && !get_post($image), 'Automatyczne opróżnienie kosza pozostawiło profil lub zdjęcie z CRM.');
$check(is_file(get_attached_file($manual)), 'Opróżnienie kosza usunęło ręcznie dodane zdjęcie.');
echo "Ustawienia usuwania, kosz i API Rebroker działają poprawnie.\n";
