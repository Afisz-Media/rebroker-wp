<?php
/**
 * Sprawdza aktualizator w jednorazowej instalacji WP. Używa wyłącznie losowego klucza testowego.
 */
defined('WP_CLI') && WP_CLI || exit;

use Rebroker\Updates\GitHubUpdates;

if (defined('REBROKER_PLUGIN_FILE')) {
    WP_CLI::error('Uruchom test z --skip-plugins=rebroker_plugin.');
}

$check = static function (bool $ok, string $message): void {
    if (!$ok) {
        throw new RuntimeException($message);
    }
};

$dir = get_temp_dir() . 'rebroker-update-' . bin2hex(random_bytes(12));
$check(mkdir($dir, 0700), 'Nie udało się utworzyć katalogu testowego.');
$repo = 'https://github.com/example/rebroker';
$cache = 'rebroker_signed_' . md5($repo);
$previous = get_site_transient('update_plugins');
$download = null;
try {
    // Test the code actually shipped in the ZIP with a separate trust anchor.
    $src = WP_PLUGIN_DIR . '/rebroker_plugin/includes/Updates/';
    copy($src . 'SignedRelease.php', "$dir/SignedRelease.php");
    $pair = sodium_crypto_sign_keypair();
    file_put_contents("$dir/release.pub", base64_encode(sodium_crypto_sign_publickey($pair)));
    file_put_contents("$dir/rebroker.php", "<?php\n/*\nUpdate URI: $repo\n*/");
    require "$dir/SignedRelease.php";
    require $src . 'GitHubUpdates.php';
    define('REBROKER_PLUGIN_FILE', "$dir/rebroker.php");
    define('REBROKER_VERSION', '1.0.0');
    GitHubUpdates::register();
    $file = plugin_basename(REBROKER_PLUGIN_FILE);
    $package = "$repo/releases/download/v1.0.1/rebroker-plugin-1.0.1.zip";
    $bytes = 'test ZIP bytes';
    $data = [
        'version' => '1.0.1', 'repository' => $repo, 'sha256' => hash('sha256', $bytes),
        'requires' => '6.0', 'requires_php' => '8.4', 'changelog' => 'Wydanie testowe',
    ];
    $sign = static function (array $metadata, string $keys): string {
        $manifest = wp_json_encode($metadata);
        $signature = sodium_crypto_sign_detached($manifest, sodium_crypto_sign_secretkey($keys));
        return wp_json_encode(['manifest' => $manifest, 'signature' => base64_encode($signature)]);
    };
    $valid = $sign($data, $pair);
    $body = '';
    $requests = 0;
    add_filter('pre_http_request', static function ($reply, $args, $url) use ($repo, $package, &$body, &$bytes, &$requests) {
        if ($url === "$repo/releases/latest/download/rebroker-update.json") {
            return ['response' => ['code' => 200], 'body' => $body];
        }
        if ($url === $package) {
            ++$requests;
            file_put_contents($args['filename'], $bytes);
            return ['response' => ['code' => 200], 'body' => ''];
        }
        return $reply;
    }, 10, 3);
    $offer = static fn() => apply_filters('update_plugins_github.com', false, ['UpdateURI' => $repo], $file);
    foreach ([
        wp_json_encode($data),
        wp_json_encode(['manifest' => '{}', 'signature' => 'bad']),
        $sign($data, sodium_crypto_sign_keypair()),
        $sign(['repository' => "$repo-fork"] + $data, $pair),
        str_replace('1.0.1', '1.0.2', $valid),
        str_replace($data['sha256'], hash('sha256', 'other ZIP'), $valid),
    ] as $body) {
        delete_site_transient($cache);
        $check($offer() === false, 'Zaakceptowano nieprawidłowe metadane aktualizacji.');
    }

    $body = $valid;
    delete_site_transient($cache);
    $update = (object) $offer();
    $check(($update->package ?? null) === $package, 'Nie rozpoznano podpisanej aktualizacji.');
    $update->new_version = $update->version;
    $install = static function (object $update) use ($file, $package) {
        set_site_transient('update_plugins', (object) ['response' => [$file => $update]]);
        return apply_filters('upgrader_pre_download', false, $package, null, ['plugin' => $file, 'action' => 'update']);
    };
    $changed = clone $update;
    $changed->rebroker_signed_release = str_replace('1.0.1', '1.0.2', $valid);
    $check(is_wp_error($install($changed)) && $requests === 0, 'Nie odrzucono podmiany w pamięci podręcznej.');
    $download = $install($update);
    $check(is_string($download) && file_get_contents($download) === $bytes, 'Odrzucono poprawną aktualizację.');
    $bytes .= ' modified';
    $failure = $install($update);
    $check(is_wp_error($failure) && $failure->get_error_code() === 'rebroker_checksum', 'Zaakceptowano inny ZIP.');
    WP_CLI::success('Podpis, metadane i suma kontrolna aktualizacji działają poprawnie.');
} finally {
    delete_site_transient($cache);
    if (false === $previous) {
        delete_site_transient('update_plugins');
    } else {
        set_site_transient('update_plugins', $previous);
    }
    if (is_string($download)) {
        wp_delete_file($download);
    }
    foreach (['SignedRelease.php', 'release.pub', 'rebroker.php'] as $name) {
        wp_delete_file("$dir/$name");
    }
    rmdir($dir);
}
