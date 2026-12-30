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
$assert(!Templates::showCredits(), 'public links enabled without consent');
$all = array_keys(Templates::TYPES);
$option = 'rebroker_views_' . md5(get_stylesheet());
update_option($option, ['enabled' => true, 'credits' => true]);
$assert(Templates::selected() === $all && Templates::showCredits('offer') && Templates::showCredits('agent')
    && !Templates::showCredits('offers') && !Templates::showCredits('agents'), 'old consent extended to lists');
delete_option($option);
$dashboard = static function () {
    ob_start();
    (new Rebroker\Admin\RebrokerPage())->render();
    return ob_get_clean();
};
$start = $dashboard();
$assert(str_contains($start, 'href="#rb-form"') && substr_count($start, 'id="rb-form"') === 1,
    'missing activation inquiry or duplicate form');
$assert(str_contains($start, 'href="https://modern.rebroker.pl/"') && str_contains($start, 'rb-agent-required'),
    'missing Modern demo or first agent reminder');
$assert(substr_count($start, 'id="rb-code"') === 1 && str_contains($start, 'for="rb-code"')
    && strpos($start, 'id="rb-code"') < strpos($start, 'id="rb-start"')
    && !str_contains(explode('id="rb-code"', $start)[0], '<details'), 'activation code hidden during setup');
$assert(str_contains($start, 'rb-views-warning') && str_contains($start, 'page=rebroker-views')
    && strpos($start, 'rb-views-warning') < strpos($start, 'id="rb-code"'), 'missing setup warning');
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
    $assert($demo && !str_contains($sample, 'rbv-credits') && !str_contains($sample, '{{') && str_contains($sample, 'rbv'), 'sample ' . $view);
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
$assert(str_contains($preview, 'id="rb-view-editor"') && str_contains($preview, 'data-rb-bundle="support"')
    && str_contains($preview, 'data-rb-bundle="plain"') && substr_count($preview, 'name="rb_view[') === 4
    && !preg_match('/name="rb_footer"[^>]+checked/', $preview), 'missing choices or assumed consent');
$_REQUEST['rb_settings_nonce'] = wp_create_nonce('rebroker_views_' . get_stylesheet() . '_offer_settings');
$_POST['rb_action'] = 'configure';
$_POST['rb_view'] = ['offer' => '1', 'unrelated' => '1'];
$_POST['rb_footer_lists'] = '1';
foreach (['1' => $draft, '0' => '</textarea><script>broken()</script>'] as $choice => $text) {
    $_POST['rb_footer'] = (string) $choice;
    $_POST['rb_html'] = wp_slash($text);
    $toggle = new ViewsPage();
    $toggle->handle();
    ob_start();
    $toggle->render();
    $response = ob_get_clean();
    $assert(Templates::showCredits() === (bool) $choice && Templates::selected() === ['offer'] && Templates::load('offer') === $original
        && str_contains($response, esc_textarea($text) . '</textarea>') && !str_contains($response, '<script>broken()'),
        'footer toggle lost, published or exposed the HTML draft');
}
$assert(Templates::configure([], false, false), 'reset view settings');
unset($_REQUEST['rb_settings_nonce'], $_POST['rb_view'], $_POST['rb_footer_lists'], $_POST['rb_footer']);
$_POST['rb_html'] = wp_slash($draft);
$_POST['rb_action'] = 'save';
wp_set_current_user(0);
$page->handle();
$assert(Templates::load('offer') === $original, 'anonymous edit');
$_POST['rb_action'] = 'configure';
$_POST['rb_view'] = ['agent' => '1'];
$_POST['rb_footer'] = '1';
$page->handle();
$assert(!Templates::showCredits() && !Templates::enabled(), 'anonymous configuration');
unset($_POST['rb_view'], $_POST['rb_footer']);
$_POST['rb_action'] = 'save';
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
    && Templates::load('offer') === $original && !Templates::configure($all, true, true), 'blocked writes reported as saved');
remove_filter($hook, $block);
$page->handle();
$assert(Templates::load('offer') === $draft && Templates::save('offer', $draft), 'admin save and unchanged save');
$_POST['rb_action'] = 'restore';
$page->handle();
$assert(Templates::load('offer') === $draft, 'loading default changed site');
$assert(Templates::configure($all, true, true) && Templates::load('offer') === $draft, 'footer overwrote custom HTML');
[$custom] = (new Renderer())->preview('offer', $draft);
$assert(str_contains($custom, 'rbv-credits') && str_contains($custom, 'custom'), 'missing custom preview footer');
unset($_GET['view'], $_REQUEST['_wpnonce'], $_POST['rb_action'], $_POST['rb_html']);
Templates::configure($all, true, true);
Templates::configure([], false, false);
$assert(Templates::load('offer') === $draft && !Templates::enabled(), 'deactivation lost edits');
Templates::save('offer', $original);
$assert(Templates::load('offer') === $original, 'restore');
Templates::configure($all, true, true);
$modern = static fn() => 'rebroker-modern-theme';
add_filter('template', $modern);
$assert(!Templates::enabled() && !Templates::showCredits() && !Templates::configure($all, true, true), 'Modern parent theme overridden');
$modernDashboard = $dashboard();
$assert(!str_contains($modernDashboard, 'rb-modern-title'), 'Modern advertised to its own users');
$assert(!str_contains($modernDashboard, 'rb-views-warning') && !str_contains($modernDashboard, 'page=rebroker-views')
    && str_contains($modernDashboard, 'id="rb-code"'), 'Modern dashboard prompted to replace theme views');
remove_filter('template', $modern);
$other = static fn() => 'another-theme';
add_filter('stylesheet', $other);
$assert(!Templates::enabled() && !Templates::showCredits(), 'configuration leaked to another theme');
remove_filter('stylesheet', $other);
$assert(Templates::enabled() && Templates::showCredits(), 'theme switch lost configuration');
$insert = static function ($type, $title, $meta = [], $password = '') {
    return wp_insert_post(['post_type' => $type, 'post_title' => $title, 'post_status' => 'publish',
        'meta_input' => $meta, 'post_password' => $password, 'post_content' => 'Visible description']);
};
$agent = $insert('agent', 'Agent Test', ['phone' => '+48 111 222 333', 'email' => 'person@example.test']);
$assert(!str_contains($dashboard(), 'rb-agent-required'), 'agent warning remains after publication');
wp_update_post(['ID' => $agent, 'post_status' => 'draft']);
$assert(str_contains($dashboard(), 'rb-agent-required'), 'draft agent treated as published');
wp_publish_post($agent);
$assert(str_contains($dashboard(), 'post-new.php?post_type=oferta'), 'no next step after publishing agent');
$offer = $insert('oferta', 'Test {{price}}', ['idAgent' => $agent, 'price' => '123', 'cityName' => 'Gdynia',
    'idCategory' => 'Domy', 'idAdType' => 'sprzedaż', 'floor' => '0', 'quarterName' => 'Chwarzno',
    'communeName' => 'Gdynia', 'districtName' => 'Gdynia', 'street' => 'Chwarznieńska']);
$address = 'Gdynia, Chwarzno, Chwarznieńska';
$assert(\Rebroker\rebroker_get_offer_location_for_admin_column(get_post($offer)) === $address, 'admin location');
foreach ([
    [['cityName' => 'Rzeszów', 'districtName' => 'Rzeszów', 'communeName' => 'Rzeszów',
        'street' => 'Stanisława Jabłońskiego'], 'Rzeszów, Stanisława Jabłońskiego'],
    [['cityName' => 'Rzeszów', 'districtName' => 'Rzeszów'], 'Rzeszów'],
    [['cityName' => ' Łódź ', 'quarterName' => 'ŁÓDŹ', 'street' => " ul.  Nowa\u{00a0}"], 'Łódź, ul. Nowa'],
    [['cityName' => 'Kraków', 'district' => 'Centrum', 'quarterName' => '–'], 'Kraków, Centrum'],
    [['cityName' => 'Kraków', 'quarterName' => 'Wola', 'street' => 'Wola Park'], 'Kraków, Wola, Wola Park'],
    [['communeName' => 'Wieliczka', 'districtName' => 'wielicki'], 'Wieliczka'],
    [['districtName' => 'wielicki'], 'wielicki'],
    [['street' => '3 Maja', 'inaccurateLocation' => '0'], '3 Maja'],
    [['cityName' => [], 'street' => '  ', 'districtName' => '-'], ''],
] as [$fields, $expected]) {
    $assert(\Rebroker\rebroker_offer_location($fields) === $expected, 'location ' . $expected);
}
$renderer = new Renderer();
foreach (['offer', 'offers'] as $view) {
    $renderListing = static fn($fields) => $renderer->render($view, Templates::original($view), [['title' => 'Test'] + $fields]);
    $plot = $renderListing(['street' => 'A & B', 'idCategory' => 'Działki', 'areaPlot' => '780']);
    $assert(str_contains($plot, 'A &amp; B') && str_contains($plot, '780 m²'), 'street escaping or plot area');
    $house = $renderListing(['idCategory' => 'Domy', 'areaPlot' => '780']);
    $assert(!str_contains($house, '780 m²') && !str_contains($house, 'rbv-muted'), 'wrong area or empty location');
    foreach (['tak', '1', 'true', 'unknown', ['tak']] as $flag) {
        $masked = $renderListing(['cityName' => 'Łódź', 'street' => 'Hidden street', 'inaccurateLocation' => $flag]);
        $assert(!str_contains($masked, 'Hidden street') && str_contains($masked, '>Łódź<'), 'approximate location ' . $view);
    }
}
$finished = $dashboard();
$assert(!str_contains($finished, 'id="rb-start"') && !str_contains($finished, 'rb-views-warning')
    && str_contains($finished, 'page=rebroker-views'), 'completed setup or active views still showing a warning');
Templates::configure([], false, false);
$disabled = $dashboard();
$assert(str_contains($disabled, 'rb-views-warning') && str_contains($disabled, 'id="rb-code"')
    && strpos($disabled, 'id="rb-code"') < strpos($disabled, 'class="rb-grid"'), 'missing actions after publishing');
Templates::configure($all, true, true);
$second = $insert('oferta', 'Other listing', ['cityName' => 'Sopot']);
$secret = $insert('oferta', 'Protected', ['idAgent' => $agent, 'price' => '999', 'street' => 'Hidden street'], 'locked');
$query = static function ($args) {
    $GLOBALS['wp_query'] = $GLOBALS['wp_the_query'] = new WP_Query();
    $GLOBALS['wp_query']->query($args);
    return apply_filters('template_include', 'theme.php');
};
$site = REBROKER_PLUGIN_DIR . 'templates/site.php';
foreach (Templates::TYPES as $view => $type) {
    $assert(Templates::configure([$view], false, false), 'select ' . $view);
    foreach (Templates::TYPES as $candidate => $postType) {
        $params = ['post_type' => $postType];
        if (!str_ends_with($candidate, 's')) {
            $params['p'] = $postType === 'oferta' ? $offer : $agent;
        }
        $assert(($query($params) === $site) === ($view === $candidate), 'template selection ' . $view . ' vs ' . $candidate);
        if ($view === $candidate) {
            $assert(!str_contains(Frontend::content(), 'rbv-credits'), 'footer without consent');
        }
    }
}
$assert(!Templates::configure(['unknown'], true, true), 'unknown view accepted');
Templates::configure($all, true, true);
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
$assert(!$demo && str_contains($real, $address) && str_contains($real, '123 PLN') && !str_contains($real, 'Protected'), 'public preview data');

foreach (['oferta' => $offer, 'agent' => $agent] as $type => $id) {
    foreach ([[], ['p' => $id]] as $extra) {
        $assert($query(['post_type' => $type] + $extra) === $site, 'missing route ' . $type);
        $html = Frontend::content();
        $assert(!str_contains($html, 'Protected') && !str_contains($html, 'Hidden street'), 'private data');
        if ($type === 'oferta' || $extra) {
            $assert(substr_count($html, $address) === 1, 'missing or repeated street on ' . $type);
        }
        $assert(substr_count($html, 'class="rbv-credits"') === 1, 'unexpected footer count on ' . $type);
        if ($extra) {
            foreach (['rebroker.pl' => 'Rebroker', 'afiszmedia.pl' => 'Afisz Media', 'sads.pl' => 'Sads.pl'] as $domain => $brand) {
                $assert(str_contains($html, 'href="https://' . $domain . '/"') && str_contains($html, '>' . $brand . '</a>'), 'missing footer link ' . $brand);
            }
            $assert(str_contains($html, 'Visible description') && str_contains($html, 'person@example.test')
                && str_contains($html, '123 PLN') && str_contains($html, '<dd>0</dd>'), 'missing details on ' . $type);
        } else {
            $assert(str_contains($html, get_permalink($id)), 'missing detail link');
        }
    }
}
$assert(Templates::configure($all, false, false) && Templates::enabled(), 'disabling footer disabled views');
foreach (['oferta' => $offer, 'agent' => $agent] as $type => $id) {
    $query(['post_type' => $type, 'p' => $id]);
    $assert(!str_contains(Frontend::content(), 'rbv-credits'), 'footer visible after opt-out');
}
wp_update_post(['ID' => $agent, 'post_password' => 'protected']);
$query(['post_type' => 'oferta', 'p' => $offer]);
$assert(!str_contains(Frontend::content(), 'person@example.test'), 'protected agent leaked');
Templates::configure([], false, false);
$assert($query(['post_type' => 'oferta']) !== $site, 'theme not restored');
foreach ([$offer, $second, $secret, $agent] as $id) {
    wp_delete_post($id, true);
}
WP_CLI::success('Rebroker views, preview, HTML, filters, theme switching and protected data.');
