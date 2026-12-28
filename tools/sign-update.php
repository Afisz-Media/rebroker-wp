<?php
/**
 * CLI for the trusted signing machine (sign) and the public build (verify).
 * No Composer plugins or application code are loaded to handle the private key.
 */
declare(strict_types=1);

use Rebroker\Updates\SignedRelease;

if (PHP_SAPI !== 'cli') {
    exit;
}

require_once __DIR__ . '/../includes/Updates/SignedRelease.php';

function signManifest(string $manifest): string
{
    $dir = getenv('HOME') . '/.config/rebroker';
    $path = $dir . '/update-signing.key';
    if (getenv('CI') || getenv('GITHUB_ACTIONS') || !is_file($path) || realpath($path) !== $path
        || (fileperms($dir) & 0777) !== 0700 || (fileperms($path) & 0777) !== 0600
        || filesize($path) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
        throw new RuntimeException('Podpisuj lokalnie. Sprawdź katalog ~/.config/rebroker (0700) i update-signing.key (0600).');
    }

    $secret = file_get_contents($path);
    if ($secret === false) {
        throw new RuntimeException('Nie można odczytać klucza prywatnego.');
    }
    try {
        return base64_encode(sodium_crypto_sign_detached($manifest, $secret));
    } finally {
        sodium_memzero($secret);
    }
}

try {
    if (!extension_loaded('sodium')) {
        throw new RuntimeException('Brak rozszerzenia PHP Sodium.');
    }
    if ($argc !== 4 || !in_array($argv[1], ['sign', 'verify'], true)
        || !preg_match('~^[A-Za-z0-9-]+/[A-Za-z0-9_-]+$~D', $argv[2])
        || !preg_match('/^v(\d+\.\d+\.\d+)$/D', $argv[3], $match)) {
        throw new RuntimeException('Użycie: php tools/sign-update.php sign|verify właściciel/repozytorium vX.Y.Z');
    }
    $repo = 'https://github.com/' . $argv[2];
    $version = $match[1];
    $dir = __DIR__ . '/../dist/public';
    $manifest = file_get_contents("$dir/rebroker-manifest.json");
    $data = json_decode((string) $manifest, true, 4);
    if (!is_array($data) || ($data['version'] ?? '') !== $version || ($data['repository'] ?? '') !== $repo) {
        throw new RuntimeException('Manifest nie pasuje do tagu lub repozytorium.');
    }
    foreach (['rebroker-plugin.zip', "rebroker-plugin-$version.zip"] as $name) {
        if (!is_file("$dir/$name") || hash_file('sha256', "$dir/$name") !== ($data['sha256'] ?? '')) {
            throw new RuntimeException("Niezgodna suma pliku $name.");
        }
    }

    $signature = $argv[1] === 'sign' ? signManifest($manifest) : trim(stream_get_contents(STDIN, 256));
    $envelope = json_encode(['manifest' => $manifest, 'signature' => $signature], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if (SignedRelease::verify($envelope, $repo) === null) {
        throw new RuntimeException('Nieprawidłowy podpis. Sprawdź klucz i zgodność lokalnej paczki z kompilacją GitHub Actions.');
    }
    if ($argv[1] === 'sign') {
        echo $signature, PHP_EOL;
    } elseif (file_put_contents("$dir/rebroker-update.json", $envelope) !== strlen($envelope)) {
        throw new RuntimeException('Nie udało się zapisać podpisanych metadanych.');
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
