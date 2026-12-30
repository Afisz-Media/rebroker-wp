<?php
declare(strict_types=1);

namespace Rebroker;

use Rebroker\Admin\DeletionActions;
use Rebroker\Admin\DeletionSettings;
use Rebroker\Admin\RebrokerPage;
use Rebroker\API\AgentsController;
use Rebroker\API\OffersController;
use Rebroker\API\MediaController;
use Rebroker\PostTypes\AgentPostType;
use Rebroker\PostTypes\OfferPostType;

use function add_action;
use function register_activation_hook;
use function register_deactivation_hook;
use function flush_rewrite_rules;
use function get_post_type;
use function in_array;

final class Plugin
{
    private const REWRITE_VERSION = '2';
    private const REWRITE_OPTION = 'rebroker_rewrite_version';

    public function boot(): void
    {
        // Core registers the bundled directory from WP 6.8. Older Modern versions
        // then replace it with their own empty language directory during theme setup.
        add_action('after_setup_theme', static function (): void {
            if (is_admin() && wp_get_theme(get_template())->get('TextDomain') === 'rebroker') {
                load_plugin_textdomain('rebroker', false, dirname(plugin_basename(REBROKER_PLUGIN_FILE)) . '/languages');
            }
        }, 0);
        if (version_compare($GLOBALS['wp_version'], '6.8', '<')) {
            add_action('init', static function (): void {
                load_plugin_textdomain('rebroker', false, dirname(plugin_basename(REBROKER_PLUGIN_FILE)) . '/languages');
            }, 0);
        }
        // WordPress stores a role name on creation, including the legacy Polish name.
        add_filter('gettext_with_context_default', static function ($translated, $text, $context) {
            if ($context === 'User role' && in_array($text, ['Rebroker Integrator', 'Integrator Rebroker'], true)) {
                return __('Rebroker Integrator', 'rebroker');
            }
            return $translated;
        }, 10, 3);

        (new RebrokerPage())->register();
        (new Admin\ViewsPage())->register();
        (new Admin\OfferGallery())->register();
        (new Views\Frontend())->register();
        (new DeletionSettings())->register();
        (new DeletionActions())->register();
        add_action('init', [Capabilities::class, 'install'], 1);
        add_action('init', [$this, 'registerPostTypes']);
        add_action('rest_api_init', [$this, 'registerRestApi']);
        add_action('before_delete_post', [ImportedImages::class, 'deleteForPost']);
        add_action('init', [$this, 'rebroker_register_taxonomies']);

        // On activation WordPress may have already fired init. Wait for the next full registration.
        add_action('wp_loaded', [$this, 'refreshPermalinks'], 20);
        add_action('pre_get_posts', [$this, 'rebroker_oferta_search_query']);
        add_action('pre_get_posts', [$this, 'num_posts_archive_agents']);
        add_filter('wpseo_breadcrumb_links', function ($links) {

            if ((get_post_type() == 'oferta')) {

                $city = get_post_meta(get_the_ID(), 'cityName', true);
                $transaction = get_post_meta(get_the_ID(), 'idAdType', true);
                $type = get_post_meta(get_the_ID(), 'idCategory', true);

                $archive = get_post_type_archive_link('oferta');
                $filters = ['idAdType' => $transaction];
                $breadcrumbTransaction[] = [
                    'url' => add_query_arg(urlencode_deep($filters), $archive),
                    'text' => ucwords($transaction),
                ];

                array_splice($links, 2, 0, $breadcrumbTransaction);

                $filters['idCategory'] = $type;
                $breadcrumbType[] = [
                    'url' => add_query_arg(urlencode_deep($filters), $archive),
                    'text' => ucwords($type),
                ];

                array_splice($links, 3, 1, $breadcrumbType);

                if ($city) {
                    $filters['lokalizacja'] = $city;
                    $breadcrumbCity[] = [
                        'url' => add_query_arg(urlencode_deep($filters), $archive),
                        'text' => ucwords($city),
                    ];

                    array_splice($links, 4, 0, $breadcrumbCity);
                }
            }

            return $links;
        });

        register_activation_hook(\REBROKER_PLUGIN_FILE, [$this, 'activate']);
        register_deactivation_hook(\REBROKER_PLUGIN_FILE, [$this, 'deactivate']);
    }

    public function registerPostTypes(): void
    {
        (new OfferPostType())->register();
        (new AgentPostType())->register();
    }

    public function registerRestApi(): void
    {
        (new OffersController())->register();
        (new AgentsController())->register();
        (new MediaController())->register();
    }

    public function rebroker_register_taxonomies()
    {
        // First register the taxonomy if not already registered elsewhere
        if (!taxonomy_exists('offer_type')) {
            register_taxonomy('offer_type', 'oferta', [
                'label' => __('Listing types', 'rebroker'),
                'hierarchical' => false,
                'show_in_rest' => true,
                'show_ui' => false,
                'public' => true,
                'capabilities' => ['assign_terms' => get_post_type_object('oferta')->cap->edit_posts],
                'rewrite' => ['slug' => 'offer-type'],
            ]);
        }

        // Add default terms only if they don't exist
        $default_terms = [
            'Mieszkania' => 'mieszkania',
            'Domy' => 'domy',
            'Działki' => 'dzialki',
            'Lokale użytkowe' => 'lokale-uzytkowe',
            'Budynki użytkowe' => 'budynki-uzytkowe',
        ];

        foreach ($default_terms as $term => $slug) {
            if (!term_exists($term, 'offer_type')) {
                wp_insert_term($term, 'offer_type', ['slug' => $slug]);
            }
        }
    }

    public function rebroker_oferta_search_query($query)
    {
        // buildOfferSearchQuery dostępne jest w motywie Rebroker
        if (!function_exists('buildOfferSearchQuery')) {
            return $query;
        }

        if ($query->is_archive() === true && $query->is_home() === false && $query->get('post_type') === 'oferta') {
            $query = buildOfferSearchQuery($query);
        }

        return $query;
    }

    public function num_posts_archive_agents($query)
    {
        if (!is_admin() && $query->is_post_type_archive('agent') && $query->is_main_query()) {
            $query->set('posts_per_page', 9);
        }
        return $query;
    }

    public function activate(): void
    {
        Capabilities::install();
        RebrokerPage::firstActivation();
        delete_option(self::REWRITE_OPTION);
    }

    public function refreshPermalinks(): void
    {
        if (get_option(self::REWRITE_OPTION) !== self::REWRITE_VERSION) {
            flush_rewrite_rules(false);
            update_option(self::REWRITE_OPTION, self::REWRITE_VERSION);
        }
    }

    public function deactivate(): void
    {
        // Core regenerates the rules on the next request, after our post types are gone.
        delete_option(self::REWRITE_OPTION);
        delete_option('rewrite_rules');
    }
}
