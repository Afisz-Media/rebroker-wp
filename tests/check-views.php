<?php
/** Run against a clean WordPress installation with the distributed ZIP active. */
defined('WP_CLI') && WP_CLI || exit;

use Rebroker\Views\Templates;
use Rebroker\Views\Frontend;
use Rebroker\Views\Renderer;
use Rebroker\Admin\ViewsPage;

$assert = static function ($ok, $what) {
    if (!$ok) {
        WP_CLI::error('Views: ' . $what);
    }
};
$assert(!Templates::enabled(), 'views took over an existing theme');
$dashboard = static function () {
    ob_start();
    (new Rebroker\Admin\RebrokerPage())->render();
    return ob_get_clean();
};
$start = $dashboard();
$assert(str_contains($start, 'id="rb-start"') && str_contains($start, 'post-new.php?post_type=agent')
    && !str_contains($start, 'post-new.php?post_type=oferta'), 'first step must lead to an agent');
foreach (['offers', 'agents'] as $list) {
    $source = Templates::original($list);
    foreach (['', '{{pagination}}{{pagination}}'] as $bad) {
        $assert(!Templates::valid($list, str_replace('{{pagination}}', $bad, $source)), 'missing or duplicate pagination');
    }
    $assert(!Templates::valid($list, '{{#items}}{{title}}{{pagination}}{{/items}}'), 'pagination inside loop');
}
foreach (Templates::TYPES as $view => $type) {
    $html = Templates::load($view);
    $assert(Templates::valid($view, $html), 'invalid bundled ' . $view);
    [$sample, $demo] = (new Renderer())->preview($view, $html);
    $assert($demo && !str_contains($sample, '{{') && str_contains($sample, 'rbv'), 'sample ' . $view);
    $assert(!wp_count_posts($type)->publish, 'demo created posts');
}
foreach (['<script>alert(1)</script>', '<div class="{{price}}"></div>', '{{unknown}}', '<div>', '<img onerror="x">', '<?php echo 1; ?>', '{{#items}}', str_repeat('a', 20001)] as $bad) {
    $assert(!Templates::valid('offer', '{{title}}' . $bad), 'unsafe or broken template accepted');
}
$assert(!Templates::valid('offers', '{{title}}'), 'missing loop accepted');
$assert(!Templates::valid('agents', '{{#items}}<div>{{title}}{{/items}}</div>{{pagination}}'), 'unbalanced loop');
$original = Templates::original('offer');
$draft = '<h1>{{title}}</h1><section class="custom">{{price}}</section>';
$_GET['view'] = 'offer';
$_POST = ['rb_action' => 'preview', 'rb_html' => wp_slash($draft)];
$_REQUEST['_wpnonce'] = wp_create_nonce('rebroker_views_' . get_stylesheet() . '_offer');
$page = new ViewsPage();
$page->handle();
ob_start();
$page->render();
$preview = ob_get_clean();
$assert(str_contains($preview, '<iframe sandbox=""') && str_contains($preview, 'assets/css/views.css') && str_contains($preview, 'custom') && Templates::load('offer') === $original, 'preview saved or missing');
$_POST['rb_action'] = 'save';
wp_set_current_user(0);
$page->handle();
$assert(Templates::load('offer') === $original, 'anonymous edit');
wp_set_current_user(1);
$hook = 'pre_update_option_rebroker_views_' . md5(get_stylesheet());
$block = static fn($new, $old) => $old;
add_filter($hook, $block, 10, 2);
$failed = new ViewsPage();
$failed->handle();
ob_start();
$failed->render();
$error = ob_get_clean();
$assert(str_contains($error, 'notice-error') && str_contains($error, 'custom')
    && Templates::load('offer') === $original && !Templates::enable(true), 'blocked writes reported as saved');
remove_filter($hook, $block);
$page->handle();
$assert(Templates::load('offer') === $draft && Templates::save('offer', $draft), 'admin save and unchanged save');
$_POST['rb_action'] = 'restore';
$page->handle();
$assert(Templates::load('offer') === $draft, 'loading default changed site');
unset($_GET['view'], $_REQUEST['_wpnonce'], $_POST['rb_action'], $_POST['rb_html']);
Templates::enable(true);
Templates::enable(false);
$assert(Templates::load('offer') === $draft && !Templates::enabled(), 'deactivation lost edits');
Templates::save('offer', $original);
$assert(Templates::load('offer') === $original, 'restore');
Templates::enable(true);
$modern = static fn() => 'rebroker-modern-theme';
add_filter('template', $modern);
$assert(!Templates::enabled(), 'Modern parent theme overridden');
remove_filter('template', $modern);
$other = static fn() => 'another-theme';
add_filter('stylesheet', $other);
$assert(!Templates::enabled(), 'configuration leaked to another theme');
remove_filter('stylesheet', $other);
$assert(Templates::enabled(), 'theme switch lost configuration');
$insert = static function ($type, $title, $meta = [], $password = '') {
    return wp_insert_post(['post_type' => $type, 'post_title' => $title, 'post_status' => 'publish',
        'meta_input' => $meta, 'post_password' => $password, 'post_content' => 'Visible description']);
};
$agent = $insert('agent', 'Agent Test', ['phone' => '+48 111 222 333', 'email' => 'person@example.test']);
$assert(str_contains($dashboard(), 'post-new.php?post_type=oferta'), 'no next step after publishing agent');
$offer = $insert('oferta', 'Test {{price}}', ['idAgent' => $agent, 'price' => '123', 'cityName' => 'Gdynia',
    'idCategory' => 'Domy', 'idAdType' => 'sprzedaż', 'floor' => '0', 'street' => 'Hidden street']);
$assert(!str_contains($dashboard(), 'id="rb-start"'), 'completed setup still shown');
$second = $insert('oferta', 'Other listing', ['cityName' => 'Sopot']);
$secret = $insert('oferta', 'Protected', ['idAgent' => $agent, 'price' => '999'], 'locked');
$query = static function ($args) {
    $GLOBALS['wp_query'] = $GLOBALS['wp_the_query'] = new WP_Query();
    $GLOBALS['wp_query']->query($args);
    return apply_filters('template_include', 'theme.php');
};
$site = REBROKER_PLUGIN_DIR . 'templates/site.php';
$assert($query(['post_type' => 'oferta', 'p' => $secret]) !== $site, 'password protection bypassed');
$assert($query(['post_type' => 'post']) !== $site, 'normal posts overridden');
$assert($query(['post_type' => 'oferta', 'feed' => 'rss2']) !== $site, 'feed overridden');
$_GET['lokalizacja'] = 'Gdynia';
$assert($query(['post_type' => 'oferta']) === $site, 'archive template');
$listing = Frontend::content();
$assert(str_contains($listing, 'Test {{price}}') && !str_contains($listing, 'Other listing') && str_contains($listing, '123 PLN'), 'city filter, escaping or data');
unset($_GET['lokalizacja']);
foreach (['idCategory' => 'Domy', 'idAdType' => 'sprzedaż'] as $name => $selected) {
    $_GET[$name] = $selected;
    $query(['post_type' => 'oferta']);
    $assert(wp_list_pluck($GLOBALS['wp_query']->posts, 'ID') === [$offer], 'filter ' . $name);
    unset($_GET[$name]);
}
[$real, $demo] = (new Renderer())->preview('offers', Templates::load('offers'));
$assert(!$demo && str_contains($real, '123 PLN') && !str_contains($real, 'Protected'), 'public preview data');

foreach (['oferta' => $offer, 'agent' => $agent] as $type => $id) {
    foreach ([[], ['p' => $id]] as $extra) {
        $assert($query(['post_type' => $type] + $extra) === $site, 'missing route ' . $type);
        $html = Frontend::content();
        $assert(!str_contains($html, 'Protected') && !str_contains($html, 'Hidden street'), 'private data');
        if ($extra) {
            $assert(str_contains($html, 'Visible description') && str_contains($html, 'person@example.test')
                && str_contains($html, '123 PLN') && str_contains($html, '<dd>0</dd>'), 'missing details on ' . $type);
        } else {
            $assert(str_contains($html, get_permalink($id)), 'missing detail link');
        }
    }
}
wp_update_post(['ID' => $agent, 'post_password' => 'protected']);
$query(['post_type' => 'oferta', 'p' => $offer]);
$assert(!str_contains(Frontend::content(), 'person@example.test'), 'protected agent leaked');
Templates::enable(false);
$assert($query(['post_type' => 'oferta']) !== $site, 'theme not restored');
foreach ([$offer, $second, $secret, $agent] as $id) {
    wp_delete_post($id, true);
}
WP_CLI::success('Rebroker views, preview, HTML, filters, theme switching and protected data.');
