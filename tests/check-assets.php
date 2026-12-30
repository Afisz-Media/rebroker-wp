<?php
/** Check directory images separately from the installable package. */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}

$expected = [
    'banner-772x250.png' => [772, 250],
    'banner-1544x500.png' => [1544, 500],
    'icon-128x128.png' => [128, 128],
    'icon-256x256.png' => [256, 256],
    'screenshot-1.png' => null,
    'screenshot-2.png' => null,
    'screenshot-1-pl.png' => null,
    'screenshot-2-pl.png' => null,
    'screenshot-3.png' => null,
    'screenshot-3-pl.png' => null,
    'screenshot-4.png' => null,
    'screenshot-4-pl.png' => null,
];
$dir = dirname(__DIR__) . '/.wordpress-org';
$actual = array_diff(scandir($dir), ['.', '..']);
if (array_diff($actual, array_keys($expected))) {
    throw new RuntimeException('Nieznane pliki w katalogu grafik WordPress.org.');
}
foreach ($expected as $name => $dimensions) {
    $file = "$dir/$name";
    if (!is_file($file) || is_link($file)) {
        throw new RuntimeException("Brak pliku lub dowiązanie symboliczne $name");
    }
    $info = getimagesize($file);
    if (!$info || $info[2] !== IMAGETYPE_PNG || ($dimensions && $dimensions !== array_slice($info, 0, 2))) {
        throw new RuntimeException("Niepoprawny format lub rozmiar $name");
    }
}
