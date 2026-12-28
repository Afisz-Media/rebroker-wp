<?php
// Uruchamiaj po instalacji paczki w jednorazowym WordPressie.
defined('ABSPATH') || exit;

$check = static function (bool $ok, string $message): void {
    if (!$ok) {
        throw new RuntimeException($message);
    }
};
$postId = wp_insert_post(['post_type' => 'oferta', 'post_status' => 'publish', 'post_title' => 'Limity zdjęć']);
$limit = 10 * 1024 * 1024;
$png = file_get_contents(REBROKER_PLUGIN_DIR . 'assets/images/rebroker-logo.png');
$base = 'https://images.example.invalid/';
$media = new Rebroker\API\MediaController();
$check($media->validate_image_url($base . 'ok.jpg'), 'Odrzucono publiczny adres zdjęcia.');
foreach (['https://demo@images.example.invalid/a.jpg', $base . 'img?file=a.jpg', $base . 'img#name.jpg'] as $url) {
    $check(!$media->validate_image_url($url), 'Przyjęto zdjęcie z danymi użytkownika, parametrami lub fragmentem URL.');
}
$fetch = static function (string $contents, ?string $error = null, ?int $bytes = null, array $headers = [],
    string $name = 'test.png', bool $crop = false) use ($postId, $base, $limit, $check): array {
    $tmp = '';
    $download = static function ($response, $args, $url) use ($contents, $bytes, $headers, $limit, $check, $base, &$tmp) {
        if (!str_starts_with($url, $base)) {
            return $response;
        }
        $check($args['user-agent'] === 'Rebroker-WordPress', 'Nagłówek pobierania nie powinien ujawniać adresu witryny.');
        $check($args['stream'] && $args['reject_unsafe_urls'], 'Brak bezpiecznego pobierania do pliku.');
        $check($args['limit_response_size'] === $limit + 1, 'Nie ustawiono limitu pobierania z bajtem kontrolnym.');
        $tmp = $args['filename'];
        if ($url === $base . 'stream.png') {
            // Symuluj transport strumieniowy bez Content-Length, łącznie z ostatnim dozwolonym bajtem.
            $hooks = new WP_HTTP_Requests_Hooks($url, $args);
            $options = ['filename' => $tmp, 'hooks' => $hooks];
            $hooks->dispatch('requests.before_request', [$url, [], [], 'GET', $options]);
            $hooks->dispatch('request.progress', ['x', $limit - 1, $limit + 1]);
            try {
                $hooks->dispatch('request.progress', ['x', $limit, $limit + 1]);
            } catch (Exception $error) {
                return new WP_Error('http_request_failed', $error->getMessage());
            }
            throw new RuntimeException('Po przekroczeniu limitu transport nadal pobiera dane.');
        }
        $file = fopen($tmp, 'wb');
        fwrite($file, $contents);
        if ($bytes !== null) {
            ftruncate($file, min($bytes, $args['limit_response_size']));
        }
        fclose($file);
        return [
            'headers' => $headers, 'response' => ['code' => 200, 'message' => 'OK'],
            'body' => '', 'cookies' => [], 'filename' => $tmp,
        ];
    };
    add_filter('pre_http_request', $download, 10, 3);
    try {
        $request = new WP_REST_Request('POST', '/rebroker/v1/media-from-url');
        $request->set_header('Content-Type', 'application/json');
        $request->set_body(wp_json_encode([
            'url' => $base . $name, 'post_id' => $postId, 'featured' => true,
            'crop_logo' => $crop, 'crop_height' => 10,
        ]));
        $response = rest_do_request($request);
    } finally {
        remove_filter('pre_http_request', $download, 10);
    }
    $data = $response->get_data();
    $check($tmp !== '' && !file_exists($tmp), 'Pozostał plik tymczasowy.');
    $check($response->get_status() === ($error ? 400 : 200) && ($data['code'] ?? null) === $error,
        'Nieoczekiwany wynik dla ' . $name . ' (' . ($data['code'] ?? 'OK') . ' zamiast ' . ($error ?? 'OK') . ').');
    return $data;
};

// Obraz na granicy rozmiaru musi przejść, nawet jeśli serwer nie podaje długości.
$original = $fetch($png, bytes: $limit)['attachment_id'];
$check((int) get_post_thumbnail_id($postId) === $original, 'Nie ustawiono zdjęcia głównego.');
$fetch($png, 'file_too_large', name: 'stream.png');
$fetch($png, 'file_too_large', $limit + 1);
$fetch($png, 'file_too_large', $limit * 3, ['content-length' => '100']);
$fetch($png, 'file_too_large', null, ['content-length' => $limit + 1]);
$fetch($png, 'download_failed', null, ['content-length' => strlen($png) + 1]);
$fetch('', 'invalid_image_type');
$fetch('<html>Brak zdjęcia</html>', 'invalid_image_type', headers: ['content-type' => 'image/png']);
$fetch($png, 'invalid_image_type', name: 'test.jpg');

// Podmień tylko wymiary w nagłówku. Odrzucenie musi nastąpić przed dekodowaniem i kadrowaniem.
$large = substr_replace($png, pack('NN', 8000, 5001), 16, 8);
$fetch($large, 'image_too_many_pixels', crop: true);
$fetch($large, 'image_too_many_pixels');
$check((int) get_post_thumbnail_id($postId) === $original && is_file(get_attached_file($original)),
    'Nieudane pobranie usunęło wcześniejsze zdjęcie.');
$check(count(get_attached_media('image', $postId)) === 1, 'Zapisano nieprawidłowy załącznik.');

$replacement = $fetch($png, headers: ['content-length' => strlen($png)])['attachment_id'];
$check($replacement !== $original && !get_post($original), 'Nie wymieniono zdjęcia po udanej próbie.');
echo "Limity rozmiaru i rozdzielczości oraz kontrola formatu zdjęć działają poprawnie.\n";
