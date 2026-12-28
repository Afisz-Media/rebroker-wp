<?php
declare(strict_types=1);

namespace Rebroker;

defined('ABSPATH') || exit;

/**
 * Get formatted location data for display in admin column
 *
 * @param \WP_Post $post Post object
 * @return string Formatted location string
 */
function rebroker_get_offer_location_for_admin_column($post): string
{
    $city = get_post_meta($post->ID, 'cityName', true);
    $district = get_post_meta($post->ID, 'district', true);

    $location = [];

    if (!empty($city)) {
        $location[] = $city;
    }

    if (!empty($district)) {
        $location[] = $district;
    }

    return implode(', ', $location);
}