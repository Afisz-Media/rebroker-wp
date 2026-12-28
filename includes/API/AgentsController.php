<?php
declare(strict_types=1);

namespace Rebroker\API;

use Rebroker\ImportedImages;
use function rest_ensure_response;
use function get_post;
use function wp_insert_post;
use function wp_kses_post;
use function sanitize_text_field;
use function wp_delete_post;
use function is_wp_error;
use function array_keys;
use function count;

class AgentsController extends BaseController {
    protected string $post_type = 'agent';
    protected const IMPORT_ID_KEY = 'idAgent';

    public function register(): void {
        register_rest_route($this->namespace, '/agents', [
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

        register_rest_route($this->namespace, '/agents/(?P<id>[\d]+)', [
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

        register_rest_route($this->namespace, '/add-agent', [
            [
                'methods' => \WP_REST_Server::CREATABLE,
                'callback' => [$this, 'insert_agent'],
                'permission_callback' => [$this, 'create_item_permissions_check'],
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

        if (isset($request['meta_key']) && isset($request['meta_value'])) {
            $meta_key = sanitize_text_field($request['meta_key']);
            if (!$this->isAllowedMetaKey($meta_key)) {
                return new \WP_Error('rest_forbidden', 'Cannot filter by this metadata field.', ['status' => 403]);
            }
            $meta_value = sanitize_text_field($request['meta_value']);

            $args['meta_query'] = [
                [
                    'key' => $meta_key,
                    'value' => $meta_value,
                    'compare' => '='
                ]
            ];
        }

        $query = new \WP_Query($args);
        $posts = $query->posts;

        $items = [];
        foreach ($posts as $post) {
            if ($this->canAccessPost($post->ID, 'edit_post')) {
                $items[] = $this->prepare_item_for_response($post, $request);
            }
        }

        $this->log('Agent collection prepared', [
            'returned_count' => count($items),
            'queried_posts' => count($posts),
        ]);

        return rest_ensure_response($items);
    }

    public function get_item($request) {
        $agent_id = isset($request['id']) ? (int) $request['id'] : 0;
        $this->log('Fetching agent item', ['agent_id' => $agent_id]);

        $post = get_post($agent_id);

        if (!$post || $post->post_type !== $this->post_type) {
            $this->log('Agent not found', ['agent_id' => $agent_id]);
            return new \WP_Error('not_found', 'Agent not found', ['status' => 404]);
        }

        $this->log('Agent retrieved successfully', ['agent_id' => $agent_id]);

        return $this->prepare_item_for_response($post, $request);
    }

    public function create_item($request) {
        $error = $this->validateMetaFields($request['meta']);
        if ($error) {
            return $error;
        }

        $title = sanitize_text_field($request['title']);
        $content = wp_kses_post($request['content']);
        $meta_keys = !empty($request['meta']) && is_array($request['meta'])
            ? array_keys($request['meta'])
            : [];

        $this->log('Creating agent', [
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
            $this->log('Failed to create agent', [
                'title' => $title,
                'error' => $post_id,
            ]);
            return $post_id;
        }

        $this->saveMetaFields($post_id, $request['meta']);

        $this->log('Agent created successfully', [
            'agent_id' => $post_id,
            'meta_keys' => $meta_keys,
        ]);

        $get_request = new \WP_REST_Request('GET');
        $get_request->set_param('id', $post_id);
        return $this->get_item($get_request);
    }

    public function update_item($request) {
        $error = $this->validateMetaFields($request['meta']);
        if ($error) {
            return $error;
        }

        $agent_id = (int) $request['id'];
        $meta_keys = !empty($request['meta']) && is_array($request['meta'])
            ? array_keys($request['meta'])
            : [];

        $this->log('Updating agent', [
            'agent_id' => $agent_id,
            'has_title' => isset($request['title']),
            'has_content' => isset($request['content']),
            'meta_keys' => $meta_keys,
        ]);

        $post_data = [
            'ID' => $agent_id,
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
            $this->log('Failed to update agent', [
                'agent_id' => $agent_id,
                'error' => $post_id,
            ]);
            return $post_id;
        }

        $this->saveMetaFields($post_id, $request['meta']);

        $this->log('Agent updated successfully', [
            'agent_id' => $post_id,
            'meta_keys' => $meta_keys,
        ]);

        $get_request = new \WP_REST_Request('GET');
        $get_request->set_param('id', $post_id);
        return $this->get_item($get_request);
    }

    public function delete_item($request) {
        $agent_id = isset($request['id']) ? (int) $request['id'] : 0;
        $this->log('Deleting agent', ['agent_id' => $agent_id]);

        $post = get_post($agent_id);

        if (!$post || $post->post_type !== $this->post_type) {
            $this->log('Agent deletion failed - not found', ['agent_id' => $agent_id]);
            return new \WP_Error('not_found', 'Agent not found', ['status' => 404]);
        }

        $result = wp_delete_post($agent_id, true);

        if (!$result) {
            $this->log('Agent deletion failed', ['agent_id' => $agent_id]);
            return new \WP_Error('delete_failed', 'Failed to delete agent', ['status' => 500]);
        }

        $this->log('Agent deleted successfully', ['agent_id' => $agent_id]);

        return rest_ensure_response(['deleted' => true]);
    }

    public function insert_agent(\WP_REST_Request $request): \WP_REST_Response|\WP_Error
    {
        $agent_data = $request->get_json_params();
        $this->log('Insert agent request received', [
            'payload_keys' => is_array($agent_data) ? array_keys($agent_data) : null,
        ]);

        if (empty($agent_data) || !is_array($agent_data)) {
            $this->log('Insert agent failed - invalid payload');
            return new \WP_Error('invalid_agent_data', 'Invalid or missing agent data', ['status' => 400]);
        }

        try {
            $post_id = $this->insert_agent_data($agent_data);
            if (is_wp_error($post_id)) {
                $this->log('Insert agent failed', ['error' => $post_id->get_error_code()]);
                return $post_id;
            }
            return rest_ensure_response([
                'message' => 'Agent inserted successfully',
                'post_id' => $post_id,
            ]);
        } catch (\Exception $e) {
            $this->log('Insert agent threw exception', ['exception' => $e]);
            return new \WP_Error('insert_failed', 'Agent import failed', ['status' => 500]);
        }
    }

    public function findPublishedAgent(string $id): int|\WP_Error
    {
        return $this->findByImportId($id, publishedOnly: true);
    }

    private function findAgentForImport(string $id, ?string $fullName): int|\WP_Error
    {
        $match = $this->findByImportId($id);
        if ($match !== 0 || $fullName === null) {
            return $match;
        }

        // Never restore a manual profile based on the name alone.
        $byName = new \WP_Query([
            'post_type' => $this->post_type,
            'post_status' => 'any',
            'title' => $fullName,
            'posts_per_page' => -1,
            'no_found_rows' => true,
            'update_post_term_cache' => false,
        ]);
        $candidate = 0;
        foreach ($byName->posts as $post) {
            // Manual profiles may have no idAgent field or an empty form value.
            $ids = get_post_meta($post->ID, 'idAgent');
            if (array_filter($ids, static fn($value): bool => $value !== '')) {
                continue;
            }
            if ($candidate !== 0) {
                return new \WP_Error('agent_import_conflict', 'Multiple unlinked agents have this name.', ['status' => 409]);
            }
            $candidate = $post->ID;
        }

        return $candidate;
    }

    private function insert_agent_data(array $agent): int|\WP_Error
    {
        $photo = $agent['photo'] ?? null;
        unset($agent['photo']);

        $id = $agent['idAgent'] ?? null;
        if ((!is_int($id) && !is_string($id)) || trim((string) $id) === '') {
            return new \WP_Error('insert_failed', 'Missing required idAgent field', ['status' => 400]);
        }
        $error = $this->validateMetaFields($agent);
        if ($error) {
            return $error;
        }
        $agent['idAgent'] = trim((string) $id);
        $name = is_string($agent['name'] ?? null) ? trim($agent['name']) : '';
        $surname = is_string($agent['surname'] ?? null) ? trim($agent['surname']) : '';
        $title = trim($name . ' ' . $surname);
        $wp_post_id = $this->findAgentForImport(
            $agent['idAgent'],
            $name !== '' && $surname !== '' ? $title : null
        );
        if (is_wp_error($wp_post_id)) {
            return $wp_post_id;
        }

        if ($wp_post_id && !$this->canAccessPost($wp_post_id, 'edit_post')) {
            return new \WP_Error('rest_forbidden', 'Insufficient permissions for this agent', ['status' => 403]);
        }

        if (!$this->canAssignImportId($wp_post_id)) {
            return new \WP_Error('rest_forbidden', 'Cannot assign the agent ID.', ['status' => 403]);
        }

        $profile = [
            'post_title' => $title,
            'meta_input' => [self::IMPORT_ID_KEY => $agent['idAgent']],
        ];
        if ($wp_post_id) {
            if (get_post_status($wp_post_id) === 'trash') {
                // Core normally restores as draft and clears the previous status.
                $previous = get_post_meta($wp_post_id, '_wp_trash_meta_status', true);
                $status = is_string($previous) ? get_post_status_object($previous) : null;
                $profile['post_status'] = $status && !$status->internal ? $previous : 'draft';
                $restored = $this->restoreForImport($wp_post_id, $profile['post_status']);
                if (is_wp_error($restored)) {
                    return $restored;
                }
            }
            $profile['meta_input'] += $this->writableMetaFields($wp_post_id, $agent, import: true);
            $post_id = wp_update_post($profile + ['ID' => $wp_post_id], true);
        } else {
            $post_id = $this->createImportedPost($profile + [
                'post_type' => $this->post_type,
                'post_status' => 'publish',
                'import_id' => $agent['idAgent'],
            ], $agent);
        }

        if (is_wp_error($post_id)) {
            $this->log('Failed to insert agent post', [
                'idAgent' => $agent['idAgent'] ?? null,
                'error' => $post_id,
            ]);
            return new \WP_Error('insert_failed', 'Failed to insert agent: ' . $post_id->get_error_message(), ['status' => 400]);
        }

        if ($photo) {
            $deleted_images = ImportedImages::deleteForPost($post_id);
            $this->log('Cleared existing agent images before photo upload', [
                'post_id' => $post_id,
                'deleted_images' => $deleted_images,
            ]);
        }

        $this->log('Agent post processed successfully', [
            'post_id' => $post_id,
            'operation' => $wp_post_id ? 'update' : 'create',
        ]);

        return $post_id;
    }

    protected function getDefaultLogContext(): array
    {
        return [
            'controller' => 'AgentsController',
            'post_type' => $this->post_type,
        ];
    }
}
