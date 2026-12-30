<?php
/** Run on a disposable WordPress site with the release ZIP active. */
defined('WP_CLI') && WP_CLI || exit;

use Rebroker\Views\Renderer;
use Rebroker\Views\Templates;
use Rebroker\ImportedImages;

$assert = static function (bool $ok, string $reason): void {
    if (!$ok) {
        WP_CLI::error('Listing gallery: ' . $reason);
    }
};
$offer = wp_insert_post(['post_type' => 'oferta', 'post_status' => 'publish', 'post_title' => 'Gallery']);
$upload = static function (int $parent, string $name) use ($assert): int {
    $file = wp_upload_bits("$name.png", null, file_get_contents(getenv('REBROKER_TEST_IMAGE')));
    $assert(!$file['error'], 'upload');
    return wp_insert_attachment(['post_mime_type' => 'image/png', 'post_title' => $name], $file['file'], $parent);
};
$first = $upload($offer, 'front');
$second = $upload($offer, 'room');
$plan = $upload($offer, 'floor');
$legacy = $upload(0, 'legacy');
ImportedImages::mark($first, $offer);
$save = static function (array $fields, ?string $nonce = null) use ($offer): void {
    $_POST = [
        'rebroker_gallery_nonce' => $nonce ?? wp_create_nonce('rebroker_gallery_' . $offer),
        'rebroker_gallery' => $fields,
    ];
    wp_update_post(['ID' => $offer]);
    $_POST = [];
};
$photos = static fn() => get_post_meta($offer, '_offer_photos', true);
$plans = static fn() => get_post_meta($offer, '_offer_plans', true);
$save(['_offer_photos' => "$first|$second|$first", '_offer_plans' => (string) $plan]);
$assert($photos() === "$first|$second" && $plans() === (string) $plan, 'Modern metadata format');
$assert(get_post_thumbnail_id($offer) === $first, 'first photo not featured');
$html = (new Renderer())->render('offer', Templates::original('offer'), [get_post($offer)]);
$assert(substr_count($html, '<img ') === 3 && str_contains($html, 'floor.png'), 'standalone images or duplicate cover');
$render = static fn(string $view = 'offer') => (new Renderer())->render($view, Templates::original($view), [get_post($offer)]);
$save(['_offer_photos' => "$second|$first"]);
$html = $render();
$assert(get_post_thumbnail_id($offer) === $first && $photos() === "$second|$first"
    && substr_count($html, '<img ') === 3 && strpos($html, 'room.png') < strpos($html, 'front.png')
    && strpos($html, 'front.png') < strpos($html, 'floor.png'), 'detail view ignored the stored Modern order');
$assert(str_contains($render('offers'), 'front.png') && !str_contains($render('offers'), 'room.png'), 'card lost cover');
$save(['_offer_photos' => "$first|$second"]);
$save(['_offer_photos' => ''], 'invalid');
$save(['_offer_photos' => "$legacy|$second"]);
$save(['_offer_photos' => "$plan|invalid"]);
$save(['_offer_photos' => [$plan]]);
$save(['_offer_photos' => '<br>']);
$deny = static function ($caps, $cap) {
    return $cap === 'upload_files' ? ['do_not_allow'] : $caps;
};
add_filter('map_meta_cap', $deny, 10, 2);
$save(['_offer_photos' => '']);
remove_filter('map_meta_cap', $deny, 10);
$assert($photos() === "$first|$second", 'invalid or unauthorized change');
set_post_thumbnail($offer, $second);
$save(['_offer_photos' => "$second|$first"]);
$assert($photos() === "$second|$first" && get_post_thumbnail_id($offer) === $second, 'manual cover and reorder');
$save(['_offer_photos' => (string) $first]);
$assert(get_post_thumbnail_id($offer) === $first, 'missing cover fallback');
$save(['_offer_photos' => '']);
$assert(!$photos() && !get_post_thumbnail_id($offer), 'last photo removal');
$assert($plans() === (string) $plan && is_file(get_attached_file($first)), 'lost plan or deleted imported file');
update_post_meta($offer, '_offer_photos', "$first|$legacy");
$save(['_offer_plans' => '']);
$assert(!$plans() && $photos() === "$first|$legacy", 'unrelated save overwrote stored photos');
set_post_thumbnail($offer, $first);
$assert(str_contains($render(), 'legacy.png'), 'unattached Modern image hidden behind featured photo');
$parent = wp_insert_post(['post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Original']);
wp_update_post(['ID' => $legacy, 'post_parent' => $parent]);
$assert(str_contains($render(), 'legacy.png'), 'shared public Modern image missing');
wp_update_post(['ID' => $parent, 'post_password' => 'protected']);
$assert(!str_contains($render(), 'legacy.png'), 'password-protected image shown');
foreach (['private', 'draft', 'trash'] as $status) {
    wp_update_post(['ID' => $parent, 'post_password' => '', 'post_status' => $status]);
    $assert(!str_contains($render(), 'legacy.png'), 'image from ' . $status . ' post shown');
}
wp_update_post(['ID' => $legacy, 'post_parent' => 0]);
wp_delete_post($parent, true);
$save(['_offer_photos' => "$legacy|$first"]);
$assert($photos() === "$legacy|$first" && (int) get_post_field('post_parent', $legacy) === 0, 'legacy Modern images');
foreach ([$first, $second, $plan, $legacy] as $attachment) {
    wp_delete_attachment($attachment, true);
}
wp_delete_post($offer, true);
WP_CLI::success('Listing gallery, floor plans, featured image, permissions and existing Modern images.');
