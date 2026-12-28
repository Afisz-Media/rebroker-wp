<?php
declare(strict_types=1);

namespace Rebroker\API;

use Rebroker\ImportedImages;
use function rest_ensure_response;
use function get_posts;
use function wp_delete_post;
use function get_post;
use function wp_insert_post;
use function wp_kses_post;
use function sanitize_text_field;
use function update_post_meta;
use function ucwords;
use function str_replace;
use function count;
use function is_wp_error;
use function array_keys;
use function is_array;

class OffersController extends BaseController
{
    protected string $post_type = 'oferta';
    protected const IMPORT_ID_KEY = 'id';

    public function register(): void
    {
        register_rest_route($this->namespace, '/offers', [
            [
                'methods' => \WP_REST_Server::READABLE,
                'callback' => [$this, 'get_items'],
                'permission_callback' => [$this, 'get_items_permissions_check'],
            ],
            [
                'methods' => \WP_REST_Server::CREATABLE,
                'callback' => [$this, 'create_item'],
                'permission_callback' => [$this, 'create_item_permissions_check'],
            ],
        ]);

        register_rest_route($this->namespace, '/offers/(?P<id>[\d]+)', [
            [
                'methods' => \WP_REST_Server::READABLE,
                'callback' => [$this, 'get_item'],
                'permission_callback' => [$this, 'get_item_permissions_check'],
            ],
            [
                'methods' => \WP_REST_Server::EDITABLE,
                'callback' => [$this, 'update_item'],
                'permission_callback' => [$this, 'update_item_permissions_check'],
            ],
            [
                'methods' => \WP_REST_Server::DELETABLE,
                'callback' => [$this, 'delete_item'],
                'permission_callback' => [$this, 'delete_item_permissions_check'],
            ],
        ]);

        register_rest_route($this->namespace, '/offers/count', [
            [
                'methods' => \WP_REST_Server::READABLE,
                'callback' => [$this, 'get_items_count'],
                'permission_callback' => [$this, 'get_items_permissions_check'],
            ],
        ]);

        register_rest_route($this->namespace, '/delete-all-offers', [
            [
                'methods' => \WP_REST_Server::DELETABLE,
                'callback' => [$this, 'delete_all_items'],
                'permission_callback' => static fn() => current_user_can('manage_options'),
            ],
        ]);

        register_rest_route($this->namespace, '/add-offer', [
            [
                'methods' => \WP_REST_Server::CREATABLE,
                'callback' => [$this, 'insert_ad'],
                'permission_callback' => function (\WP_REST_Request $request): bool {
                    if (($request->get_json_params()['details']['action'] ?? '') === 'delete') {
                        return $this->canManageItems() && current_user_can(get_post_type_object($this->post_type)->cap->delete_posts);
                    }
                    return $this->create_item_permissions_check($request);
                },
            ],
        ]);

        register_rest_route($this->namespace, '/update-offer-meta', [
            [
                'methods' => \WP_REST_Server::CREATABLE,
                'callback' => [$this, 'update_offer_meta'],
                'permission_callback' => function (\WP_REST_Request $request): bool {
                    $params = $request->get_json_params();
                    return $this->canAccessPost((int) ($params['post_id'] ?? 0), 'edit_post');
                },
            ],
        ]);
    }

    public function get_items($request)
    {
        $page = isset($request['page']) ? (int) $request['page'] : 1;

        $args = [
            'post_type' => $this->post_type,
            'posts_per_page' => 10,
            'no_found_rows' => true,
            'paged' => $page,
        ];

        $this->log('Fetching offers collection', [
            'page' => $page,
        ]);

        $query = new \WP_Query($args);
        $posts = $query->posts;

        $items = [];
        foreach ($posts as $post) {
            if ($this->canAccessPost($post->ID, 'edit_post')) {
                $items[] = $this->prepare_item_for_response($post, $request);
            }
        }

        $this->log('Offers collection prepared', [
            'returned_count' => count($items),
            'queried_posts' => count($posts),
        ]);

        return rest_ensure_response($items);
    }

    public function get_item($request)
    {
        $offer_id = isset($request['id']) ? (int) $request['id'] : 0;
        $this->log('Fetching offer item', ['offer_id' => $offer_id]);

        $post = get_post($offer_id);

        if (!$post || $post->post_type !== $this->post_type) {
            $this->log('Offer not found', ['offer_id' => $offer_id]);
            return new \WP_Error('not_found', 'Offer not found', ['status' => 404]);
        }

        $this->log('Offer retrieved successfully', ['offer_id' => $offer_id]);

        return $this->prepare_item_for_response($post, $request);
    }

    public function create_item($request)
    {
        $error = $this->validateMetaFields($request['meta']);
        if ($error) {
            return $error;
        }

        $title = sanitize_text_field($request['title']);
        $content = wp_kses_post($request['content']);
        $meta_keys = !empty($request['meta']) && is_array($request['meta'])
            ? array_keys($request['meta'])
            : [];

        $this->log('Creating offer', [
            'title' => $title,
            'has_content' => !empty($content),
            'meta_keys' => $meta_keys,
        ]);

        $post_data = [
            'post_type' => $this->post_type,
            'post_status' => 'publish',
            'post_title' => $title,
            'post_content' => $content,
        ];

        $post_id = wp_insert_post($post_data, true);

        if (is_wp_error($post_id)) {
            $this->log('Failed to create offer', [
                'title' => $title,
                'error' => $post_id,
            ]);
            return $post_id;
        }

        $this->saveMetaFields($post_id, $request['meta']);

        $this->log('Offer created successfully', [
            'offer_id' => $post_id,
            'meta_keys' => $meta_keys,
        ]);

        return $this->get_item(['id' => $post_id]);
    }

    public function update_item($request)
    {
        $error = $this->validateMetaFields($request['meta']);
        if ($error) {
            return $error;
        }

        $offer_id = (int) $request['id'];
        $meta_keys = !empty($request['meta']) && is_array($request['meta'])
            ? array_keys($request['meta'])
            : [];

        $this->log('Updating offer', [
            'offer_id' => $offer_id,
            'has_title' => isset($request['title']),
            'has_content' => isset($request['content']),
            'meta_keys' => $meta_keys,
        ]);

        $post_data = [
            'ID' => $request['id'],
            'post_type' => $this->post_type,
        ];

        if (isset($request['title'])) {
            $post_data['post_title'] = sanitize_text_field($request['title']);
        }

        if (isset($request['content'])) {
            $post_data['post_content'] = wp_kses_post($request['content']);
        }

        $post_id = wp_update_post($post_data, true);

        if (is_wp_error($post_id)) {
            $this->log('Failed to update offer', [
                'offer_id' => $offer_id,
                'error' => $post_id,
            ]);
            return $post_id;
        }

        $this->saveMetaFields($post_id, $request['meta']);

        $this->log('Offer updated successfully', [
            'offer_id' => $post_id,
            'meta_keys' => $meta_keys,
        ]);

        return $this->get_item(['id' => $post_id]);
    }

    public function delete_item($request)
    {
        $offer_id = isset($request['id']) ? (int) $request['id'] : 0;
        $this->log('Deleting offer', ['offer_id' => $offer_id]);

        $post = get_post($offer_id);

        if (!$post || $post->post_type !== $this->post_type) {
            $this->log('Offer deletion failed - not found', ['offer_id' => $offer_id]);
            return new \WP_Error('not_found', 'Offer not found', ['status' => 404]);
        }

        $result = wp_delete_post($offer_id, true);

        if (!$result) {
            $this->log('Offer deletion failed', ['offer_id' => $offer_id]);
            return new \WP_Error('delete_failed', 'Failed to delete offer', ['status' => 500]);
        }

        $this->log('Offer deleted successfully', ['offer_id' => $offer_id]);

        return rest_ensure_response(['deleted' => true]);
    }

    public function delete_all_items(\WP_REST_Request $request)
    {
        $args = [
            'post_type' => $this->post_type,
            'posts_per_page' => -1,
            'post_status' => 'any',
            'fields' => 'ids',
        ];

        $oferta_posts = get_posts($args);
        $this->log('Deleting all offers', [
            'posts_found' => count($oferta_posts),
        ]);
        $deleted_count = 0;

        foreach ($oferta_posts as $post_id) {
            if (!$this->canAccessPost((int) $post_id, 'delete_post')) {
                continue;
            }
            $deleted = wp_delete_post($post_id, true);
            if ($deleted) {
                $deleted_count++;
            }
        }

        $this->log('Bulk offer deletion completed', [
            'deleted_count' => $deleted_count,
        ]);

        return rest_ensure_response([
            'deleted' => $deleted_count,
            'message' => "$deleted_count 'oferta' posts deleted."
        ]);
    }

    public function get_items_count(): \WP_REST_Response
    {
        $count = (int) wp_count_posts($this->post_type)->publish;
        $this->log('Offer count requested', ['returned_count' => $count]);
        return rest_ensure_response(['count' => $count]);
    }

    public function insert_ad(\WP_REST_Request $request): \WP_REST_Response|\WP_Error
    {
        $ad = $request->get_json_params();
        $this->log('Insert offer request received', [
            'payload_sections' => is_array($ad) ? array_keys($ad) : null,
        ]);

        if (empty($ad) || !is_array($ad)) {
            $this->log('Insert offer failed - invalid payload');
            return new \WP_Error('invalid_ad_data', 'Invalid or missing ad data', ['status' => 400]);
        }

        try {
            if (!is_array($ad['details'] ?? null)) {
                $this->log('Insert offer failed - missing details section');
                return new \WP_Error('missing_details', 'Missing required details section', ['status' => 400]);
            }

            $externalId = $ad['details']['id'] ?? null;
            if ((!is_int($externalId) && !is_string($externalId)) || trim((string) $externalId) === '') {
                $this->log('Insert offer failed - missing id', [
                    'details_keys' => array_keys($ad['details']),
                ]);
                return new \WP_Error('missing_id', 'Missing required id field', ['status' => 400]);
            }

            $externalId = trim((string) $externalId);
            $wp_post_id = $this->findByImportId($externalId);
            if (is_wp_error($wp_post_id)) {
                return $wp_post_id;
            }

            if ($wp_post_id) {
                $this->log('Existing offer found by external id', [
                    'external_id' => $ad['details']['id'],
                    'post_id' => $wp_post_id,
                ]);

                $deleting = ($ad['details']['action'] ?? '') === 'delete';
                if (!$this->canAccessPost((int) $wp_post_id, $deleting ? 'delete_post' : 'edit_post')) {
                    return new \WP_Error('rest_forbidden', 'Insufficient permissions for this offer', ['status' => 403]);
                }

                if ($deleting) {
                    $deleted = wp_delete_post($wp_post_id, true);
                    if (!$deleted) {
                        $this->log('Offer deletion requested but failed', [
                            'post_id' => $wp_post_id,
                        ]);
                        return new \WP_Error('delete_failed', 'Failed to delete existing post', ['status' => 500]);
                    }
                    $this->log('Offer deleted via API request', [
                        'post_id' => $wp_post_id,
                    ]);
                    return rest_ensure_response([
                        'message' => 'Post deleted successfully'
                    ]);
                }
            }

            if (($ad['details']['action'] ?? '') === 'delete') {
                $this->log('Offer deletion requested but nothing to delete', [
                    'external_id' => $ad['details']['id'],
                ]);
                return rest_ensure_response([
                    'message' => 'Nothing to delete'
                ]);
            }

            if (!isset($ad['details']['idCategory'])) {
                $this->log('Insert offer failed - missing category', [
                    'external_id' => $ad['details']['id'],
                ]);
                return new \WP_Error('missing_category', 'Missing required category field', ['status' => 400]);
            }

            $term = match ($ad['details']['idCategory']) {
                'Mieszkania' => 'mieszkania',
                'Domy' => 'domy',
                'Działki' => 'dzialki',
                'Lokale użytkowe' => 'lokale-uzytkowe',
                'Budynki użytkowe' => 'budynki-uzytkowe',
                default => null
            };

            if ($term === null) {
                return new \WP_Error('invalid_category', 'Invalid or unsupported category: ' . $ad['details']['idCategory'], ['status' => 400]);
            }

            $termSingular = match ($term) {
                'mieszkania' => 'mieszkanie',
                'domy' => 'dom',
                'dzialki' => 'działka',
                'lokale-uzytkowe' => 'lokal-użytkowy',
                'budynki-uzytkowe' => 'budynek-użytkowy',
                default => null
            };

            if (!$this->canAssignImportId($wp_post_id)) {
                return new \WP_Error('rest_forbidden', 'Cannot assign the offer ID.', ['status' => 403]);
            }

            $meta = $ad['details'];
            foreach (['energeticCharacteristic', 'map', 'pois'] as $section) {
                if (!isset($ad[$section])) {
                    continue;
                }
                if (!is_array($ad[$section])) {
                    return new \WP_Error('invalid_section', "Invalid $section section.", ['status' => 400]);
                }
                $meta = array_merge($meta, $ad[$section]);
            }
            $error = $this->validateMetaFields($meta);
            if ($error) {
                return $error;
            }

            // Resolve the CRM ID against published profiles only, with the same exact match as imports.
            if (!empty($meta['idAgent'])) {
                if ((!is_int($meta['idAgent']) && !is_string($meta['idAgent'])) || trim((string) $meta['idAgent']) === '') {
                    return new \WP_Error('invalid_agent_id', 'Invalid agent ID.', ['status' => 400]);
                }
                $agentId = (new AgentsController())->findPublishedAgent(trim((string) $meta['idAgent']));
                if (is_wp_error($agentId)) {
                    return $agentId;
                }
                if ($agentId) {
                    $meta['idAgent'] = (string) $agentId;
                    $this->log('Agent linked to offer', ['agent_id' => $agentId]);
                } else {
                    unset($meta['idAgent']);
                }
            }

            $title = $meta['title'] ?? '';
            if (is_array($title)) {
                $title = implode('|', $title);
            }

            if (empty($title)) {
                $title = str_replace('-', ' ', ucwords($termSingular)) . ' ' . ($ad['details']['cityName'] ?? '');
            }
            $this->log('Preparing offer payload', [
                'external_id' => $ad['details']['id'],
                'post_id' => $wp_post_id ?: null,
                'term' => $term,
                'title' => $title,
            ]);

            // Clean up description - remove ASARI CRM promotional text
            $description = $ad['details']['description'] ?? '';
            $description = str_replace('Oferta wysłana z programu dla biur nieruchomości ASARI CRM ()', '', $description);
            $description = trim($description);

            $post_data = [
                'post_title' => $title,
                'post_content' => $description,
                'post_status' => 'publish',
                'post_type' => $this->post_type,
                'meta_input' => [self::IMPORT_ID_KEY => $externalId],
                'ID' => $wp_post_id,
                'import_id' => $wp_post_id ? 0 : $externalId,
                'tax_input' => ['offer_type' => $term],
            ];

            // Validate the offer and handle deletion before taking it out of the Trash.
            if ($wp_post_id) {
                $restored = $this->restoreForImport($wp_post_id, $post_data['post_status']);
                if (is_wp_error($restored)) {
                    return $restored;
                }
                $post_data['meta_input'] += $this->writableMetaFields($wp_post_id, $meta, import: true);
                $post_id = wp_insert_post($post_data, true);
            } else {
                $post_id = $this->createImportedPost($post_data, $meta);
            }

            if (is_wp_error($post_id)) {
                $this->log('Failed to insert offer post', [
                    'external_id' => $ad['details']['id'],
                    'error' => $post_id,
                ]);
                return new \WP_Error('insert_failed', 'Failed to insert post: ' . $post_id->get_error_message(), ['status' => 500]);
            }

            $deleted_images = ImportedImages::deleteForPost($post_id);
            $this->log('Offer post processed successfully', [
                'post_id' => $post_id,
                'operation' => $wp_post_id ? 'update' : 'create',
                'removed_images' => $deleted_images,
            ]);

            return rest_ensure_response([
                'message' => 'Ad inserted successfully',
                'post_id' => $post_id
            ]);
        } catch (\Exception $e) {
            $this->log('Insert offer threw exception', ['exception' => $e]);
            return new \WP_Error('insert_failed', 'Offer import failed', ['status' => 500]);
        }
    }

    /**
     * Updates a specific meta key for an offer post
     *
     * @param \WP_REST_Request $request Request object
     * @return \WP_REST_Response|\WP_Error Response object or error
     */
    public function update_offer_meta(\WP_REST_Request $request): \WP_REST_Response|\WP_Error
    {
        $params = $request->get_json_params();
        $this->log('Update offer meta request received', [
            'params_keys' => is_array($params) ? array_keys($params) : null,
        ]);

        if (empty($params['post_id']) || empty($params['meta_key'])) {
            $this->log('Update offer meta failed - missing parameters', [
                'params' => $params,
            ]);
            return new \WP_Error('missing_parameters', 'Missing required parameters: post_id and meta_key are required', ['status' => 400]);
        }

        $post_id = (int)$params['post_id'];
        $meta_key = $params['meta_key'];
        if (!is_string($meta_key) || !$this->isWritableMetaKey($meta_key)) {
            return new \WP_Error('invalid_meta_key', 'This offer field cannot be updated.', ['status' => 400]);
        }
        $meta_value = $params['meta_value'] ?? '';

        $post = get_post($post_id);

        if (!$post || $post->post_type !== $this->post_type) {
            $this->log('Update offer meta failed - offer not found', [
                'post_id' => $post_id,
            ]);
            return new \WP_Error('not_found', 'Offer not found', ['status' => 404]);
        }

        if (!current_user_can('edit_post_meta', $post_id, $meta_key)) {
            return new \WP_Error('rest_forbidden', 'Cannot edit this offer field.', ['status' => 403]);
        }

        $error = $this->validateMetaFields([$meta_key => $meta_value]);
        if ($error) {
            return $error;
        }
        $result = update_post_meta($post_id, $meta_key, $meta_value);

        if (false === $result && get_post_meta($post_id, $meta_key, true) !== $meta_value) {
            $this->log('Update offer meta failed', [
                'post_id' => $post_id,
            ]);
            return new \WP_Error('update_failed', 'Failed to update offer meta', ['status' => 500]);
        }

        $this->log('Offer meta updated successfully', [
            'post_id' => $post_id,
        ]);

        return rest_ensure_response([
            'success' => true,
            'message' => 'Offer meta updated successfully',
            'post_id' => $post_id,
            'meta_key' => $meta_key
        ]);
    }

    protected function getDefaultLogContext(): array
    {
        return [
            'controller' => 'OffersController',
            'post_type' => $this->post_type,
        ];
    }
}
