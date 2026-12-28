<?php
declare(strict_types=1);

namespace Rebroker\PostTypes\Renderer;

final class MetaColumn
{
    /** Extended CPTs uses the key for sorting even with a custom renderer. */
    public static function sortable(string $title, string $key): array
    {
        return [
            'title' => $title,
            'meta_key' => $key,
            'function' => static function (\WP_Post $post) use ($key): void {
                // Older imports may contain arrays, which cannot be printed as text.
                $values = array_filter(
                    get_post_meta($post->ID, $key),
                    static fn($value): bool => is_scalar($value) && (string) $value !== ''
                );
                sort($values);
                echo esc_html($values ? implode(', ', $values) : '—');
            },
        ];
    }
}
