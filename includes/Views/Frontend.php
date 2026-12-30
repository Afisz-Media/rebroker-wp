<?php
declare(strict_types=1);

namespace Rebroker\Views;

final class Frontend
{
    public function register(): void
    {
        add_action('pre_get_posts', [$this, 'filter']);
        add_filter('template_include', [$this, 'template'], 99);
    }

    private static function view(\WP_Query $query): string
    {
        if (is_admin() || $query->is_feed() || $query->is_search() || $query->is_tax() || $query->is_404()
            || $query->is_embed() || $query->is_trackback() || (defined('REST_REQUEST') && REST_REQUEST)) {
            return '';
        }
        if ($query->is_post_type_archive('oferta')) {
            return 'offers';
        }
        if ($query->is_post_type_archive('agent')) {
            return 'agents';
        }
        if ($query->is_singular('oferta')) {
            return 'offer';
        }
        return $query->is_singular('agent') ? 'agent' : '';
    }

    public function filter(\WP_Query $query): void
    {
        if (!$query->is_main_query() || !$query->is_post_type_archive()
            || !Templates::enabled(self::view($query))) {
            return;
        }
        $query->set('has_password', false);
        $query->set('post_status', 'publish');
        if ($query->is_post_type_archive('oferta')) {
            Filters::apply($query);
        }
    }

    public function template($template)
    {
        $view = self::view($GLOBALS['wp_query']);
        if (!$view || !Templates::enabled($view) || (is_singular() && post_password_required(get_queried_object()))) {
            return $template;
        }
        wp_enqueue_style('rebroker-views', REBROKER_PLUGIN_URL . 'assets/css/views.css', [], REBROKER_VERSION);
        return REBROKER_PLUGIN_DIR . 'templates/site.php';
    }

    public static function content(): string
    {
        global $wp_query;
        $view = self::view($wp_query);
        $posts = $wp_query->posts;
        $pagination = '';
        if (is_singular()) {
            the_post();
            $posts = [get_post()];
        } else {
            $pagination = get_the_posts_pagination(['mid_size' => 1]);
        }
        return (new Renderer())->render($view, Templates::load($view), $posts, $pagination);
    }
}
