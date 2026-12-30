<?php
declare(strict_types=1);

namespace Rebroker\Views;

use Rebroker\PostTypes\Config\OfferMetaFields;

final class Renderer
{
    private bool $preview = false;
    private array $fields;

    public function __construct()
    {
        $this->fields = OfferMetaFields::getFields()['basic_info'];
    }

    private static function published(string $type, int $count, int $agent = 0): array
    {
        $args = [
            'post_type' => $type, 'posts_per_page' => $count, 'post_status' => 'publish',
            'has_password' => false, 'no_found_rows' => true, 'ignore_sticky_posts' => true,
        ];
        if ($agent) {
            $args['meta_query'] = [['key' => 'idAgent', 'value' => $agent]];
        }
        return (new \WP_Query($args))->posts;
    }

    public function preview(string $view, string $html): array
    {
        $this->preview = true;
        $type = Templates::TYPES[$view];
        $posts = self::published($type, str_ends_with($view, 's') ? 3 : 1);
        return [$this->render($view, $html, $posts ?: self::samples($type)), !$posts];
    }

    private static function samples(string $type): array
    {
        if ($type === 'agent') {
            return array_map(static fn($name) => [
                'title' => $name, 'position' => __('Real estate agent', 'rebroker'),
                'email' => 'demo@example.com', 'phone' => '+48 000 000 000',
            ], ['Anna Nowak', 'Piotr Kowalski', 'Julia Wilk']);
        }
        return [
            ['title' => __('Apartment with a balcony', 'rebroker'), 'cityName' => 'Warszawa', 'quarterName' => 'Mokotów', 'street' => 'Puławska',
                'price' => '795000', 'area' => '58.5', 'rooms' => '3', 'floor' => '2', 'yearBuilt' => '2021', 'idCategory' => 'Mieszkania', 'idAdType' => 'sprzedaż'],
            ['title' => __('House with a garden', 'rebroker'), 'cityName' => 'Poznań', 'quarterName' => 'Grunwald',
                'price' => '1250000', 'area' => '146', 'rooms' => '5', 'idCategory' => 'Domy', 'idAdType' => 'sprzedaż'],
            ['title' => __('Studio near the park', 'rebroker'), 'cityName' => 'Kraków', 'quarterName' => 'Krowodrza',
                'price' => '2500', 'area' => '32', 'rooms' => '1', 'idCategory' => 'Mieszkania', 'idAdType' => 'wynajem'],
        ];
    }

    // Sample arrays exist only during preview. Never pass an arbitrary meta key from HTML.
    private static function field(\WP_Post|array $post, string $key): string
    {
        $value = is_array($post) ? ($post[$key] ?? '') : get_post_meta($post->ID, $key, true);
        return is_scalar($value) ? trim((string) $value) : '';
    }

    private static function link(\WP_Post|array $post, string $content): string
    {
        $url = is_array($post) ? '#' : get_permalink($post);
        return '<a href="' . esc_url($url) . '">' . $content . '</a>';
    }

    private static function title(\WP_Post|array $post, bool $agent): string
    {
        $title = is_array($post) ? $post['title'] : get_the_title($post);
        if ($agent && !$title) {
            $title = trim(self::field($post, 'name') . ' ' . self::field($post, 'surname'));
        }
        return esc_html($title ?: ($agent ? __('Agent', 'rebroker') : __('Listing', 'rebroker')));
    }

    // Modern galleries can reference public images from the media library without owning them.
    // This is a display check only. Imports and deletions still require their own parent checks.
    private static function visibleImage(int $id, int $postId): bool
    {
        $image = get_post($id);
        if (!$image || $image->post_type !== 'attachment' || $image->post_password !== ''
            || !wp_attachment_is_image($image) || get_post_status($image) !== 'publish') {
            return false;
        }
        if (!$image->post_parent || (int) $image->post_parent === $postId) {
            return true;
        }
        $parent = get_post($image->post_parent);
        return $parent && $parent->post_password === '' && is_post_publicly_viewable($parent);
    }

    private static function image(\WP_Post|array $post, bool $agent, bool $gallery = false): string
    {
        $thumbnail = is_array($post) ? 0 : get_post_thumbnail_id($post);
        $ids = [];
        if (!$agent) {
            foreach (['_offer_photos', '_offer_plans'] as $key) {
                foreach (explode('|', self::field($post, $key)) as $value) {
                    $id = (int) $value;
                    if ($id > 0 && (string) $id === $value) {
                        $ids[$id] = $id;
                    }
                }
            }
        }
        // Cards prefer the cover. A detail gallery keeps Modern's photo and plan order.
        if ($thumbnail && (!$gallery || !isset($ids[$thumbnail]))) {
            $ids = [$thumbnail => $thumbnail] + $ids;
        }
        $images = '';
        foreach ($ids as $id) {
            if (!self::visibleImage($id, $post->ID)) {
                continue;
            }
            $image = wp_get_attachment_image($id, $gallery && !$images ? 'large' : 'medium_large', false, [
                'alt' => get_post_meta($id, '_wp_attachment_image_alt', true) ?: wp_strip_all_tags(self::title($post, $agent)),
            ]);
            if ($image) {
                if (!$gallery) {
                    return $image;
                }
                $images .= '<a href="' . esc_url(wp_get_attachment_image_url($id, 'full')) . '">' . $image . '</a>';
            }
        }
        if ($images) {
            return '<div class="rbv-gallery">' . $images . '</div>';
        }
        if ($agent) {
            $initials = '';
            foreach (array_slice(explode(' ', wp_strip_all_tags(html_entity_decode(self::title($post, true)))), 0, 2) as $word) {
                $initials .= wp_html_excerpt($word, 1);
            }
            return '<span class="rbv-avatar" aria-hidden="true">' . esc_html($initials) . '</span>';
        }
        return '<span class="rbv-placeholder" aria-hidden="true"><span></span></span>';
    }

    private static function contact(\WP_Post|array $post): string
    {
        $phone = self::field($post, 'phone');
        $email = self::field($post, 'email');
        $links = '';
        if (preg_match('/\d/', $phone)) {
            $links .= '<a href="' . esc_url('tel:' . preg_replace('/[^0-9+]/', '', $phone)) . '">' . esc_html($phone) . '</a>';
        }
        if (is_email($email)) {
            $links .= '<a href="' . esc_url('mailto:' . $email) . '">' . esc_html($email) . '</a>';
        }
        return $links ? '<div class="rbv-contact">' . $links . '</div>' : '';
    }

    private static function assignedAgent(\WP_Post|array $post): string
    {
        if (is_array($post)) {
            $agent = self::samples('agent')[0];
        } else {
            $id = (int) self::field($post, 'idAgent');
            $agent = $id > 0 ? get_post($id) : null;
            if (!$agent || $agent->post_type !== 'agent' || $agent->post_status !== 'publish' || $agent->post_password !== '') {
                return '';
            }
        }
        return '<div class="rbv-assigned">' . self::image($agent, true) . '<div><strong>'
            . self::link($agent, self::title($agent, true)) . '</strong>' . self::contact($agent) . '</div></div>';
    }

    private static function number(string $value): string
    {
        $value = str_replace(',', '.', $value);
        if (!is_numeric($value)) {
            return '';
        }
        $places = (float) $value === floor((float) $value) ? 0 : 2;
        return determine_locale() === 'pl_PL'
            ? number_format((float) $value, $places, ',', "\u{00A0}")
            : number_format_i18n((float) $value, $places);
    }

    private static function facts(array $values): string
    {
        $items = '';
        foreach ($values as $label => $value) {
            if ($value !== '') {
                $items .= '<div><dt>' . esc_html($label) . '</dt><dd>' . esc_html($value) . '</dd></div>';
            }
        }
        return $items ? '<dl class="rbv-facts">' . $items . '</dl>' : '';
    }

    private function listing(\WP_Post|array $post, bool $single): array
    {
        $get = static fn($key) => self::field($post, $key);
        $choice = fn($key) => $this->fields[$key]['options'][$get($key)] ?? '';
        $category = implode(' · ', array_filter([$choice('idCategory'), $choice('idAdType')]));
        $location = \Rebroker\rebroker_offer_location($post);
        $price = self::number($get('price'));
        $currency = $get('idCurrency') ?: 'PLN';
        $area = self::number($get('area'));
        if ($area === '' && $get('idCategory') === 'Działki') {
            $area = self::number($get('areaPlot'));
        }
        $values = [
            '{{category}}' => $category ? '<div class="rbv-category">' . esc_html($category) . '</div>' : '',
            '{{location}}' => $location ? '<div class="rbv-muted">' . esc_html($location) . '</div>' : '',
            '{{price}}' => $price !== '' ? '<div class="rbv-price">' . esc_html($price . ' ' . $currency) . '</div>' : '',
            '{{facts}}' => self::facts([
                __('Area', 'rebroker') => $area !== '' ? $area . ' m²' : '',
                __('Rooms', 'rebroker') => $get('rooms'),
                __('Floor', 'rebroker') => $get('floor'),
            ]),
        ];
        if ($single) {
            $unit = self::number($get('pricePM'));
            $values['{{gallery}}'] = self::image($post, false, true);
            $values['{{agent}}'] = self::assignedAgent($post);
            $values['{{details}}'] = self::facts([
                __('Price per m²', 'rebroker') => $unit !== '' ? $unit . ' ' . $currency : '',
                __('Year built', 'rebroker') => $get('yearBuilt'),
                __('Market type', 'rebroker') => $choice('idMarketType'),
                __('Reference number', 'rebroker') => $get('sign'),
            ]);
        }
        return $values;
    }

    private function item(string $view, \WP_Post|array $post, bool $single): array
    {
        $agent = Templates::TYPES[$view] === 'agent';
        $title = self::title($post, $agent);
        $values = ['{{title}}' => $single ? $title : self::link($post, $title)];
        if ($agent || !$single) {
            $photo = self::image($post, $agent);
            $values['{{photo}}'] = '<div class="rbv-photo">' . ($single || str_contains($photo, 'aria-hidden') ? $photo : self::link($post, $photo)) . '</div>';
        }
        if (!$agent) {
            return $values + $this->listing($post, $single);
        }
        $position = self::field($post, 'position');
        $values['{{position}}'] = $position ? '<div class="rbv-muted">' . esc_html($position) . '</div>' : '';
        $values['{{contact}}'] = self::contact($post);
        $values['{{profile}}'] = '<div class="rbv-profile-link">' . self::link($post, esc_html__('View profile', 'rebroker') . ' →') . '</div>';
        if ($single) {
            $offers = is_array($post) ? self::samples('oferta') : self::published('oferta', 6, $post->ID);
            $values['{{offers}}'] = $offers ? $this->archive('offers', Templates::load('offers'), $offers, '', true) : '';
        }
        return $values;
    }

    private function archive(string $view, string $html, array $posts, string $pagination, bool $related = false): string
    {
        [$before, $rest] = explode('{{#items}}', $html, 2);
        [$card, $after] = explode('{{/items}}', $rest, 2);
        $cards = '';
        foreach ($posts as $post) {
            $cards .= strtr($card, $this->item($view, $post, false));
        }
        if ($related) {
            return '<h2>' . esc_html__('Latest listings by this agent', 'rebroker') . '</h2><div class="rbv-grid">' . $cards . '</div>';
        }
        $offers = $view === 'offers';
        $slots = [
            '{{heading}}' => $offers ? esc_html__('Listings', 'rebroker') : esc_html__('Agents', 'rebroker'),
            '{{filters}}' => $offers ? Filters::form() : '',
            '{{pagination}}' => $pagination,
        ];
        if (!$cards) {
            $cards = '<p>' . ($offers ? esc_html__('No matching listings.', 'rebroker') : esc_html__('No agents yet.', 'rebroker')) . '</p>';
        }
        return strtr($before, $slots) . $cards . strtr($after, $slots);
    }

    public static function creditLine(): string
    {
        return sprintf(
            // translators: 1: Rebroker link, 2: Afisz Media link, 3: Sads.pl link.
            esc_html__('This page was created with the %1$s plugin by %2$s, which builds websites and develops %3$s software for real estate agencies.', 'rebroker'),
            '<a href="https://rebroker.pl/" rel="sponsored nofollow noreferrer">Rebroker</a>',
            '<a href="https://afiszmedia.pl/" rel="sponsored nofollow noreferrer">Afisz Media</a>',
            '<a href="https://sads.pl/" rel="sponsored nofollow noreferrer">Sads.pl</a>'
        );
    }

    public function render(string $view, string $html, array $posts, string $pagination = ''): string
    {
        if (!Templates::valid($view, $html)) {
            $html = Templates::original($view);
        }
        if (str_ends_with($view, 's')) {
            $body = $this->archive($view, $html, $posts, $pagination);
        } else {
            $post = $posts[0];
            $values = $this->item($view, $post, true);
            $label = $view === 'offer' ? __('All listings', 'rebroker') : __('All agents', 'rebroker');
            $values['{{back}}'] = '<a class="rbv-back" href="' . esc_url(get_post_type_archive_link(Templates::TYPES[$view])) . '">← ' . esc_html($label) . '</a>';
            $description = '';
            if (!is_array($post)) {
                $description = $this->preview ? wpautop(esc_html(wp_strip_all_tags(strip_shortcodes($post->post_content))))
                    : apply_filters('the_content', get_the_content(null, false, $post)) . wp_link_pages(['echo' => false]);
            }
            $values['{{description}}'] = $description ? '<div class="rbv-description">' . $description . '</div>' : '';
            $body = strtr($html, $values);
        }
        if (Templates::showCredits($view)) {
            $body .= '<footer class="rbv-credits">' . self::creditLine() . '</footer>';
        }
        return '<main class="rbv">' . $body . '</main>';
    }
}
