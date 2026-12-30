<?php
declare(strict_types=1);

namespace Rebroker\Views;

final class Templates
{
    public const TYPES = ['offers' => 'oferta', 'offer' => 'oferta', 'agents' => 'agent', 'agent' => 'agent'];
    public const LIMIT = 20000;

    public static function modern(): bool
    {
        $parent = get_template();
        return $parent === 'rebroker-modern-theme'
            || wp_get_theme($parent)->get('Name') === 'Rebroker Modern'
            || (function_exists('buildOfferSearchQuery') && is_file(get_template_directory() . '/resources/views/single-oferta.blade.php'));
    }

    private static function option(): string
    {
        return 'rebroker_views_' . md5(get_stylesheet());
    }

    private static function settings(): array
    {
        $settings = get_option(self::option(), []);
        return is_array($settings) ? $settings : [];
    }

    public static function selected(): array
    {
        $settings = self::settings();
        if (empty($settings['enabled']) || self::modern()) {
            return [];
        }
        // Older versions only stored an on/off switch for all four templates.
        $views = $settings['views'] ?? array_keys(self::TYPES);
        return is_array($views) ? array_values(array_filter(array_keys(self::TYPES),
            static fn($view) => in_array($view, $views, true))) : [];
    }

    public static function enabled(?string $view = null): bool
    {
        $selected = self::selected();
        return $view === null ? (bool) $selected : in_array($view, $selected, true);
    }

    private static function persist(array $settings): bool
    {
        if ($settings === self::settings()) {
            return true;
        }
        return update_option(self::option(), $settings, false) && self::settings() === $settings;
    }

    public static function configure(array $views, bool $credits, bool $includeLists): bool
    {
        if (self::modern()) {
            return false;
        }
        $selected = array_values(array_filter(array_keys(self::TYPES), static fn($view) => in_array($view, $views, true)));
        if (count($views) !== count($selected)) {
            return false;
        }
        $settings = self::settings();
        $settings['views'] = $selected;
        $settings['enabled'] = (bool) $selected;
        $settings['credits'] = $credits && $settings['enabled'];
        $settings['credits_lists'] = $settings['credits'] && $includeLists;
        return self::persist($settings);
    }

    public static function showCredits(string $view = 'offer'): bool
    {
        $settings = self::settings();
        // Pre-2.6 consent covered detail pages only.
        return !self::modern() && ($settings['credits'] ?? false) === true
            && (!str_ends_with($view, 's') || ($settings['credits_lists'] ?? false) === true);
    }

    public static function original(string $view): string
    {
        if (!isset(self::TYPES[$view])) {
            throw new \InvalidArgumentException('Unknown view');
        }
        return (string) file_get_contents(REBROKER_PLUGIN_DIR . 'templates/' . $view . '.html');
    }

    public static function load(string $view): string
    {
        $html = self::settings()['html'][$view] ?? null;
        return is_string($html) && self::valid($view, $html) ? $html : self::original($view);
    }

    public static function save(string $view, string $html): bool
    {
        if (self::modern() || !self::valid($view, $html)) {
            return false;
        }
        $settings = self::settings();
        if (trim($html) === trim(self::original($view))) {
            unset($settings['html'][$view]);
        } else {
            $settings['html'][$view] = $html;
        }
        return self::persist($settings);
    }

    // Only structural HTML and text slots. Values cannot be interpolated in attributes.
    public static function valid(string $view, string $html): bool
    {
        if (!isset(self::TYPES[$view]) || strlen($html) > self::LIMIT || trim($html) === '') {
            return false;
        }
        $default = self::original($view);
        $parts = explode('{{#items}}', $default);
        $items = isset($parts[1]) ? explode('{{/items}}', $parts[1]) : null;
        if ($items && substr_count($html, '{{pagination}}') !== 1) {
            return false;
        }
        $outer = $parts[0] . ($items[1] ?? '');
        $stack = [];
        $inside = false;
        $loop = false;
        $title = false;
        foreach (preg_split('/(<[^>]*>|\{\{[^{}]*\}\})/', $html, -1, PREG_SPLIT_DELIM_CAPTURE) as $part) {
            if ($part === '{{#items}}' && $items && !$loop) {
                $inside = $loop = true;
                $stack[] = '#items';
            } elseif ($part === '{{/items}}' && $inside && array_pop($stack) === '#items') {
                $inside = false;
            } elseif (str_starts_with($part, '{{')) {
                if (!preg_match('/^\{\{[a-z]+\}\}$/D', $part) || !str_contains($inside ? $items[0] : $outer, $part)) {
                    return false;
                }
                $title = $title || $part === '{{title}}';
            } elseif (preg_match('/^<(article|aside|section|div|span|p|h[1-6]|strong|em|ul|ol|li|small|header|footer)(?:\s+class="[a-zA-Z0-9 _-]+")?>$/D', $part, $match)) {
                $stack[] = $match[1];
            } elseif (preg_match('/^<\/([a-z0-9]+)>$/D', $part, $match)) {
                if (array_pop($stack) !== $match[1]) {
                    return false;
                }
            } elseif (!in_array($part, ['<br>', '<hr>'], true) && strpbrk($part, '<>{}') !== false) {
                return false;
            }
        }
        return !$stack && !$inside && $title && $loop === (bool) $items;
    }
}
