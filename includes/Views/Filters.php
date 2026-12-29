<?php
declare(strict_types=1);

namespace Rebroker\Views;

use Rebroker\PostTypes\Config\OfferMetaFields;

final class Filters
{
    private static function values(): array
    {
        $values = [];
        foreach (['idCategory', 'idAdType', 'lokalizacja'] as $name) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only search.
            $values[$name] = isset($_GET[$name]) && is_string($_GET[$name]) ? sanitize_text_field(wp_unslash($_GET[$name])) : '';
        }
        return $values;
    }

    public static function apply(\WP_Query $query): void
    {
        $conditions = [];
        $fields = OfferMetaFields::getFields()['basic_info'];
        foreach (self::values() as $key => $value) {
            if ($key === 'lokalizacja' && $value !== '') {
                $conditions[] = ['key' => 'cityName', 'value' => $value, 'compare' => 'LIKE'];
            } elseif (isset($fields[$key]['options'][$value])) {
                $conditions[] = ['key' => $key, 'value' => $value];
            }
        }
        if ($conditions) {
            if ($query->get('meta_query')) {
                $conditions[] = $query->get('meta_query');
            }
            $query->set('meta_query', $conditions);
        }
    }

    public static function form(): string
    {
        $values = self::values();
        $fields = OfferMetaFields::getFields()['basic_info'];
        $url = (string) get_post_type_archive_link('oferta');
        $html = '<form class="rbv-filters" method="get" action="' . esc_url($url) . '">';
        // GET forms replace the query string, including post_type on plain permalinks.
        wp_parse_str((string) wp_parse_url($url, PHP_URL_QUERY), $args);
        foreach ($args as $key => $value) {
            if (is_string($value)) {
                $html .= '<input type="hidden" name="' . esc_attr($key) . '" value="' . esc_attr($value) . '">';
            }
        }
        $html .= '<label>' . esc_html__('City or town', 'rebroker') . '<input name="lokalizacja" value="' . esc_attr($values['lokalizacja']) . '"></label>';
        foreach (['idCategory', 'idAdType'] as $name) {
            $html .= '<label>' . esc_html($fields[$name]['label']) . '<select name="' . esc_attr($name) . '"><option value="">' . esc_html__('All', 'rebroker') . '</option>';
            foreach ($fields[$name]['options'] as $key => $label) {
                $html .= '<option value="' . esc_attr($key) . '"' . selected($values[$name], $key, false) . '>' . esc_html($label) . '</option>';
            }
            $html .= '</select></label>';
        }
        $html .= '<button type="submit">' . esc_html__('Search', 'rebroker') . '</button>';
        if (array_filter($values)) {
            $html .= '<a href="' . esc_url($url) . '">' . esc_html__('Clear filters', 'rebroker') . '</a>';
        }
        return $html . '</form>';
    }
}
