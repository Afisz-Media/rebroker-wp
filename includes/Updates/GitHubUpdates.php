<?php
declare(strict_types=1);

namespace Rebroker\Updates;

final class GitHubUpdates
{
    private const SLUG = 'rebroker_plugin';

    private function __construct(
        private readonly string $repository,
        private readonly string $file
    ) {}

    public static function register(): void
    {
        $uri = get_file_data(REBROKER_PLUGIN_FILE, ['uri' => 'Update URI'])['uri'];
        // Only packaged GitHub releases have a repository assigned.
        if (!preg_match('~^https://github\.com/[a-zA-Z0-9-]+/[a-zA-Z0-9_-]+$~D', $uri)) {
            return;
        }

        $updater = new self($uri, plugin_basename(REBROKER_PLUGIN_FILE));
        add_filter('update_plugins_github.com', [$updater, 'check'], 10, 3);
        add_filter('plugins_api', [$updater, 'details'], 10, 3);
        add_filter('upgrader_pre_download', [$updater, 'download'], 10, 4);
    }

    private function latest(): ?array
    {
        $key = 'rebroker_signed_' . md5($this->repository);
        $cached = get_site_transient($key);
        if ($cached === '') {
            return null;
        }
        if (is_string($cached)) {
            $data = SignedRelease::verify($cached, $this->repository);
            if ($data !== null) {
                return ['envelope' => $cached] + $data;
            }
        }

        $response = wp_safe_remote_get($this->repository . '/releases/latest/download/rebroker-update.json', [
            'user-agent' => 'Rebroker-WordPress',
            'timeout' => 6,
            'limit_response_size' => SignedRelease::MAX_BYTES,
        ]);
        $body = wp_remote_retrieve_body($response);
        $data = wp_remote_retrieve_response_code($response) === 200 && is_string($body)
            ? SignedRelease::verify($body, $this->repository) : null;
        if ($data === null) {
            set_site_transient($key, '', 15 * MINUTE_IN_SECONDS);
            return null;
        }

        set_site_transient($key, $body, 12 * HOUR_IN_SECONDS);
        return ['envelope' => $body] + $data;
    }

    private function package(string $version): string
    {
        return $this->repository . "/releases/download/v{$version}/rebroker-plugin-{$version}.zip";
    }

    public function check($update, array $plugin, string $file)
    {
        if ($file !== $this->file || ($plugin['UpdateURI'] ?? '') !== $this->repository) {
            return $update;
        }

        $data = $this->latest();
        if (!$data) {
            return $update;
        }

        $compatible = is_php_version_compatible($data['requires_php']) && is_wp_version_compatible($data['requires']);
        return [
            'slug' => self::SLUG,
            'version' => $data['version'],
            'url' => $this->repository . '/releases/tag/v' . $data['version'],
            'package' => $compatible ? $this->package($data['version']) : '',
            'requires' => $data['requires'],
            'requires_php' => $data['requires_php'],
            'rebroker_signed_release' => $data['envelope'],
        ];
    }

    public function details($result, $action, $args)
    {
        if ($action !== 'plugin_information' || ($args->slug ?? '') !== self::SLUG) {
            return $result;
        }
        $data = $this->latest();
        if (!$data) {
            return $result;
        }

        return (object) [
            'name' => 'Rebroker',
            'slug' => self::SLUG,
            'version' => $data['version'],
            'author' => 'Afisz Media',
            'homepage' => $this->repository . '/releases',
            'requires' => $data['requires'],
            'requires_php' => $data['requires_php'],
            'download_link' => $this->package($data['version']),
            'sections' => [
                'description' => esc_html__('Oferty nieruchomości i agenci w WordPressie.', 'rebroker'),
                'changelog' => nl2br(esc_html($data['changelog'])),
            ],
        ];
    }

    public function download($reply, $package, $upgrader, $extra)
    {
        if (($extra['plugin'] ?? '') !== $this->file || ($extra['action'] ?? 'update') !== 'update' || is_wp_error($reply)) {
            return $reply;
        }

        // Pin verification to the exact release offered by WordPress, even if a newer one has appeared.
        $update = get_site_transient('update_plugins')->response[$this->file] ?? null;
        $envelope = $update->rebroker_signed_release ?? null;
        $signed = is_string($envelope) ? SignedRelease::verify($envelope, $this->repository) : null;
        if ($signed === null) {
            return new \WP_Error('rebroker_signature', __('Nie można potwierdzić podpisu aktualizacji Rebroker.', 'rebroker'));
        }
        $version = $signed['version'];
        if (($update->new_version ?? '') !== $version || !version_compare($version, REBROKER_VERSION, '>')
            || $package !== $this->package($version) || ($update->package ?? '') !== $package
            || !is_php_version_compatible($signed['requires_php']) || !is_wp_version_compatible($signed['requires'])) {
            return new \WP_Error('rebroker_release', __('Nie można potwierdzić wersji lub zgodności aktualizacji Rebroker.', 'rebroker'));
        }

        $file = $reply;
        if ($file === false) {
            $file = wp_tempnam($package);
            if (!$file) {
                return new \WP_Error('rebroker_temp', __('Nie można utworzyć pliku tymczasowego.', 'rebroker'));
            }
            $response = wp_safe_remote_get($package, [
                'user-agent' => 'Rebroker-WordPress',
                'timeout' => 120,
                'stream' => true,
                'filename' => $file,
                'limit_response_size' => 16 * MB_IN_BYTES,
            ]);
            if (wp_remote_retrieve_response_code($response) !== 200) {
                wp_delete_file($file);
                return new \WP_Error('rebroker_download', __('Pobranie aktualizacji Rebroker nie powiodło się.', 'rebroker'));
            }
        }
        if (!is_string($file) || !is_file($file) || hash_file('sha256', $file) !== $signed['sha256']) {
            if ($reply === false) {
                wp_delete_file($file);
            }
            return new \WP_Error('rebroker_checksum', __('Suma SHA-256 aktualizacji Rebroker jest nieprawidłowa.', 'rebroker'));
        }
        return $file;
    }
}
