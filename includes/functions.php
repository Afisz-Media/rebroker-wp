<?php
declare(strict_types=1);

namespace Rebroker;

defined('ABSPATH') || exit;

// The editor saves "tak", while imported flags may use 1/0. Keep unknown flags private.
function rebroker_is_approximate_location(mixed $flag): bool
{
    return !is_scalar($flag) || !in_array(strtolower(trim((string) $flag)), ['', '0', 'nie', 'no', 'false', 'off'], true);
}

/** Shared by the ready-made views, their sample data and the admin column. Escape on output. */
function rebroker_offer_location(\WP_Post|array $post): string
{
    $get = static fn(string $key) => is_array($post) ? ($post[$key] ?? '') : get_post_meta($post->ID, $key, true);
    $part = static function (string $key) use ($get): string {
        $raw = $get($key);
        if (!is_scalar($raw)) {
            return '';
        }
        $value = trim((string) preg_replace('/\s+/u', ' ', (string) $raw), ' ,');
        return in_array($value, ['0', '-', '–', '—'], true) ? '' : $value;
    };

    // districtName is a county. Older imports used district for the neighborhood.
    $locality = $part('cityName') ?: $part('communeName') ?: $part('districtName');
    $quarter = $part('quarterName') ?: $part('district');
    $street = rebroker_is_approximate_location($get('inaccurateLocation')) ? '' : $part('street');
    $parts = [];
    foreach ([$locality, $quarter, $street] as $value) {
        if ($value === '') {
            continue;
        }
        foreach ($parts as $previous) {
            if (preg_match('/^' . preg_quote($previous, '/') . '$/iuD', $value)) {
                continue 2;
            }
        }
        $parts[] = $value;
    }
    return implode(', ', $parts);
}

function rebroker_get_offer_location_for_admin_column($post): string
{
    return rebroker_offer_location($post);
}
