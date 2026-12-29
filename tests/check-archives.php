<?php
// Uruchamiaj na świeżej instalacji z przyjaznymi odnośnikami, bez ręcznego odświeżania reguł.
defined('WP_CLI') && WP_CLI || exit;

$rules = implode("\n", array_keys((array) get_option('rewrite_rules')));
foreach (['oferty', 'agenci'] as $slug) {
    if (!str_contains($rules, $slug)) {
        WP_CLI::error("Po aktywacji brakuje reguł dla /$slug/.");
    }
}

foreach ([['agent', ''], ['oferta', 'mieszkania'], ['oferta', '']] as [$type, $term]) {
    $id = wp_insert_post([
        'post_type' => $type, 'post_title' => "Test linku $type", 'post_status' => 'publish',
        'tax_input' => $term ? ['offer_type' => $term] : [],
    ]);
    $url = get_permalink($id);
    $archive = get_post_type_archive_link($type);
    if (!$id || !$url || !$archive || url_to_postid($url) !== $id) {
        WP_CLI::error("Odnośnik $type nie prowadzi do właściwego wpisu ($url).");
    }
    $expected = $type === 'oferta' ? ($term ?: 'oferta') . "/test-linku-oferta_$id/" : 'test-linku-agent/';
    if ($url !== $archive . $expected || str_contains(wp_parse_url($url, PHP_URL_PATH), '//')) {
        WP_CLI::error("Niepoprawny adres $type ($url), oczekiwano $archive$expected.");
    }
    $GLOBALS['wp_query'] = $GLOBALS['wp_the_query'] = new WP_Query();
    $GLOBALS['wp_query']->query(['post_type' => $type, 'p' => $id]);
    $_SERVER['REQUEST_METHOD'] = 'GET';
    if (redirect_canonical(untrailingslashit($url), false) !== $url || is_404()) {
        WP_CLI::error("Niepoprawne przekierowanie na $url.");
    }
    wp_delete_post($id, true);
}

foreach ([
    [['cat' => 1], 12], [['tag' => 'test'], 12], [['author' => 1], 12], [['year' => 2026], 12],
    [['post_type' => 'oferta'], 12], [['post_type' => 'agent'], 9],
] as [$args, $limit]) {
    $GLOBALS['wp_query'] = $GLOBALS['wp_the_query'] = new WP_Query();
    $GLOBALS['wp_query']->query($args + ['posts_per_page' => 12]);
    if ((int) get_query_var('posts_per_page') !== $limit) {
        WP_CLI::error('Niewłaściwy limit archiwum ' . wp_json_encode($args));
    }
}
$secondary = new WP_Query(['post_type' => 'agent', 'posts_per_page' => 12]);
if ((int) $secondary->get('posts_per_page') !== 12) {
    WP_CLI::error('Zmieniono limit zapytania pobocznego.');
}
WP_CLI::success('Odnośniki i limity archiwów są poprawne.');
