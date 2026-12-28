<?php
// Run only on a disposable WordPress site with ACF, Elementor and the production ZIP.
defined('WP_CLI') && WP_CLI || exit;

$check = static function (bool $ok, string $message): void {
    if (!$ok) {
        WP_CLI::error($message);
    }
};
$check(function_exists('acf_add_local_field_group') && defined('ELEMENTOR_VERSION'), 'Activate ACF and Elementor first.');
acf_add_local_field_group([
    'key' => 'group_rebroker_demo',
    'title' => 'Listing presentation',
    'fields' => [
        ['key' => 'field_rebroker_demo', 'label' => 'Badge', 'name' => 'office_badge', 'type' => 'text'],
    ],
    'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'oferta']]],
]);
$send = static function (string $path, array $data) use ($check): int {
    $request = new WP_REST_Request('POST', '/rebroker/v1/' . $path);
    $request->set_header('Content-Type', 'application/json');
    $request->set_body(wp_json_encode($data));
    $result = rest_do_request($request);
    $check($result->get_status() === 200, "Failed request to $path");
    return $result->get_data()['post_id'];
};
$agent = $send('add-agent', ['idAgent' => 'A-17', 'name' => 'Anna', 'surname' => 'Testowa']);
$details = [
    'id' => 'L-42', 'idAgent' => 'A-17', 'idCategory' => 'Mieszkania', 'title' => 'Test',
    'price' => '725000', 'idCurrency' => 'PLN', 'area' => '62.5', 'rooms' => '3', 'cityName' => 'Kraków',
];
$id = $send('add-offer', ['details' => $details]);
$check((int) get_post_meta($id, 'idAgent', true) === $agent, 'Agent was not linked.');
$url = get_permalink($id);
register_taxonomy('rebroker_test_tag', 'oferta', ['public' => false]);
$check(!is_wp_error(wp_set_object_terms($id, 'local', 'rebroker_test_tag')), 'Could not tag listing.');
update_field('field_rebroker_demo', 'Open day', $id);
$check(get_field('office_badge', $id) === 'Open day', 'Could not save an ACF field.');
foreach (['oferta' => $id, 'agent' => $agent] as $type => $postId) {
    $check(post_type_supports($type, 'elementor'), "Enable Elementor for $type");
    $check((bool) Elementor\Plugin::$instance->documents->get($postId), "No Elementor document for $type");
}
$details['price'] = '710000';
$details['office_badge'] = 'Not a Rebroker field';
$check($send('add-offer', ['details' => $details]) === $id, 'The listing ID changed.');
$check($url && get_permalink($id) === $url, 'The URL changed after a price update.');
$check(has_term('local', 'rebroker_test_tag', $id), 'Custom taxonomy changed.');
$check(get_field('office_badge', $id) === 'Open day', 'ACF field changed.');
$check(get_post_meta($id, 'price', true) === '710000', 'CRM price not updated.');
$query = new WP_Query([
    'post_type' => 'oferta', 'fields' => 'ids', 'post_status' => 'publish',
    'meta_query' => [
        ['key' => 'price', 'value' => [700000, 720000], 'type' => 'NUMERIC', 'compare' => 'BETWEEN'],
        ['key' => 'idCurrency', 'value' => 'PLN'],
        ['key' => 'rooms', 'value' => 3, 'type' => 'NUMERIC'],
        ['key' => 'cityName', 'value' => 'Kraków'],
    ],
]);
$check(in_array($id, $query->posts, true), 'Expected listing missing from metadata search.');
WP_CLI::success('URL, taxonomy and ACF ' . ACF_VERSION . ' field preserved, Elementor ' . ELEMENTOR_VERSION . ' documents found, WP_Query matched.');
