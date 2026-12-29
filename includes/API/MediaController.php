<?php
declare(strict_types=1);

namespace Rebroker\API;

use Rebroker\Capabilities;
use Rebroker\ImportedImages;
use function rest_ensure_response;
use function current_user_can;
use function wp_safe_remote_get;
use function media_handle_sideload;
use function sanitize_file_name;
use function wp_check_filetype;
use function get_post;
use function wp_delete_file;
use function wp_get_attachment_url;
use function wp_get_attachment_image_src;
use function set_post_thumbnail;
use function update_post_meta;
use function basename;
use function is_wp_error;
use function wp_crop_image;
use function get_post_meta;
use function esc_url_raw;
use function wp_remote_retrieve_response_code;
use function wp_remote_retrieve_header;
use function sanitize_text_field;
use function wp_delete_attachment;

class MediaController extends BaseController
{
    private const MAX_IMAGE_BYTES = 10 * 1024 * 1024;
    private const MAX_IMAGE_PIXELS = 40_000_000;

    private $temp_files = [];
    private string $request_id = '';

    public function __destruct()
    {
        $this->cleanup_temp_files();
    }

    public function register(): void
    {
        add_filter('rest_endpoints', [$this, 'enableImportUploads']);
        add_action('rest_insert_attachment', [$this, 'markImportUpload'], 10, 3);

        register_rest_route($this->namespace, '/media-from-url', [
            [
                'methods' => \WP_REST_Server::CREATABLE,
                'callback' => [$this, 'handle_media_from_url'],
                'permission_callback' => [$this, 'upload_permissions_check'],
                'args' => [
                    'url' => [
                        'required' => true,
                        'description' => 'The URL of the image to upload',
                        'type' => 'string',
                        'validate_callback' => [$this, 'validate_image_url'],
                    ],
                    'post_id' => [
                        'required' => true,
                        'description' => 'The post ID to attach the image to',
                        'type' => 'integer',
                        'validate_callback' => [$this, 'validate_post_id'],
                    ],
                    'title' => [
                        'required' => false,
                        'description' => 'The title for the media',
                        'type' => 'string',
                    ],
                    'alt_text' => [
                        'required' => false,
                        'description' => 'The alt text for the image',
                        'type' => 'string',
                    ],
                    'featured' => [
                        'required' => false,
                        'description' => 'Set as featured image',
                        'type' => 'boolean',
                        'default' => false,
                    ],
                    'crop_logo' => [
                        'required' => false,
                        'description' => 'Enable/disable bottom logo cropping',
                        'type' => 'boolean',
                        'default' => false,
                    ],
                    'crop_height' => [
                        'required' => false,
                        'description' => 'Height of area to crop from bottom in pixels (required when crop_logo is true)',
                        'type' => 'integer',
                        'validate_callback' => [$this, 'validate_crop_dimension'],
                    ],
                ],
            ],
        ]);
    }


    // The existing client sends multipart images to the standard WordPress route.
    // Keep its file handling and all core permission checks in place.
    public function enableImportUploads(array $routes): array
    {
        foreach ($routes['/wp/v2/media'] ?? [] as $index => $handler) {
            $check = $handler['permission_callback'] ?? null;
            if (!is_array($check) || !(($check[0] ?? null) instanceof \WP_REST_Attachments_Controller)
                || ($check[1] ?? null) !== 'create_item_permissions_check'
                || ($handler['callback'] ?? null) !== [$check[0], 'create_item']) {
                continue;
            }

            $routes['/wp/v2/media'][$index]['permission_callback'] = function ($request) use ($check) {
                if (!$this->isImportUpload($request)) {
                    return $check($request);
                }
                $file = $request->get_file_params()['file'] ?? [];
                $tmp = $file['tmp_name'] ?? null;
                if (!is_string($tmp) || !is_uploaded_file($tmp) || ($file['error'] ?? null) !== UPLOAD_ERR_OK
                    || !is_string($file['name'] ?? null)) {
                    return new \WP_Error('invalid_image', 'Expected an uploaded image.', ['status' => 400]);
                }
                $valid = $this->validateImageFile($tmp, $file['name']);
                if (is_wp_error($valid)) {
                    return $valid;
                }

                // Map just this capability for the duration of core's check. Preserve
                // extra restrictions from other plugins, including do_not_allow.
                $map = static function (array $caps, string $cap, int $userId): array {
                    if ($cap === 'upload_files' && get_current_user_id() === $userId) {
                        $caps = array_diff($caps, ['upload_files']);
                        $caps[] = Capabilities::IMAGES;
                    }
                    return array_values($caps);
                };
                add_filter('map_meta_cap', $map, 1, 3);
                try {
                    return $check($request);
                } finally {
                    remove_filter('map_meta_cap', $map, 1);
                }
            };
        }
        return $routes;
    }

    private function isImportUpload(\WP_REST_Request $request): bool
    {
        $postId = (int) $request['post'];
        return $request->get_method() === 'POST' && $request->get_route() === '/wp/v2/media'
            && !current_user_can('upload_files') && current_user_can(Capabilities::IMAGES, $postId)
            && $postId > 0 && in_array(get_post_type($postId), ['oferta', 'agent'], true)
            && current_user_can('edit_post', $postId)
            && array_keys($request->get_file_params()) === ['file']
            && array_keys($request->get_body_params()) === ['post']
            && !$request->get_query_params() && !$request->get_json_params();
    }

    public function markImportUpload(\WP_Post $attachment, \WP_REST_Request $request, bool $creating): void
    {
        if ($creating && $this->isImportUpload($request)
            && (int) $attachment->post_parent === (int) $request['post'] && wp_attachment_is_image($attachment)) {
            ImportedImages::mark($attachment->ID, (int) $attachment->post_parent);
        }
    }

    public function upload_permissions_check(\WP_REST_Request $request): bool
    {
        $post_id = (int) $request->get_param('post_id');
        return in_array(get_post_type($post_id), ['oferta', 'agent'], true)
            && current_user_can('edit_post', $post_id)
            && (current_user_can('upload_files') || current_user_can(Capabilities::IMAGES, $post_id));
    }


    public function validate_image_url(string $param): bool
    {
        // Only public image URLs are kept as attachment metadata for deduplication.
        $parts = wp_parse_url($param);
        if (!filter_var($param, FILTER_VALIDATE_URL) || !is_array($parts)
            || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
            return false;
        }

        $file_type = wp_check_filetype(basename($param));
        $valid_image_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        return !empty($file_type['ext']) && in_array(strtolower($file_type['ext']), $valid_image_types, true);
    }

    public function validate_post_id(int $param): bool
    {
        if ($param <= 0) {
            return false;
        }

        $post = get_post($param);
        return $post !== null;
    }

    public function validate_crop_dimension(int $param): bool
    {
        return $param > 0 && $param <= 3000;
    }

    public function handle_media_from_url(\WP_REST_Request $request): \WP_REST_Response|\WP_Error
    {
        //WP only loads these files for admin requests, but we need them to handle media uploads
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $this->request_id = uniqid('media_', true);

        $url = $request->get_param('url');
        $post_id = (int) $request->get_param('post_id');
        $featured = (bool) $request->get_param('featured');

        $this->log('Received media request', [
            'url' => esc_url_raw($url),
            'post_id' => $post_id,
            'featured' => $featured,
        ]);

        $existing_attachment_id = ImportedImages::findByUrl($post_id, $url);

        if (is_wp_error($existing_attachment_id)) {
            return $existing_attachment_id;
        }

        $title = $request->get_param('title') ?? '';
        $alt_text = $request->get_param('alt_text') ?? '';

        // Get cropping parameters
        $crop_logo = (bool) $request->get_param('crop_logo');
        $crop_height = (int) $request->get_param('crop_height');
        $this->log('Processing new attachment request', [
            'crop_logo' => $crop_logo,
            'crop_height' => $crop_height,
            'has_title' => !empty($title),
            'has_alt_text' => !empty($alt_text),
        ]);

        try {
            $temp_file = $this->download_image($url);
            if (is_wp_error($temp_file)) {
                $this->log('Download failed with WP_Error', ['error' => $temp_file]);
                return $temp_file;
            }

            if ($crop_logo) {

                if ($crop_height <= 0) {
                    $this->log('Invalid crop parameters received', ['crop_height' => $crop_height]);
                    return new \WP_Error(
                        'invalid_crop_params',
                        'When crop_logo is enabled, a valid crop_height greater than 0 must be provided',
                        ['status' => 400]
                    );
                }

                $cropped_file = $this->crop_logo_from_image(
                    $temp_file,
                    $crop_height
                );

                if ($cropped_file) {
                    $this->register_temp_file($cropped_file);
                    $this->log('Logo cropped successfully', [
                        'original_file' => $temp_file,
                        'cropped_file' => $cropped_file,
                    ]);

                    wp_delete_file($temp_file);
                    $temp_file = $cropped_file;
                } else {
                    $this->log('Logo crop failed', [
                        'original_file' => $temp_file,
                        'crop_height' => $crop_height,
                    ]);
                    return new \WP_Error(
                        'crop_failed',
                        'Failed to crop the image',
                        ['status' => 500]
                    );
                }
            }

            // A rejected download must not remove the previous image or its thumbnail.
            if ($existing_attachment_id) {
                $current = ImportedImages::findByUrl($post_id, $url);
                if (is_wp_error($current)) {
                    return $current;
                }
                if ($current !== $existing_attachment_id) {
                    return new \WP_Error('attachment_changed', 'The previous image changed during download.', ['status' => 409]);
                }
                if (!wp_delete_attachment($existing_attachment_id, true)) {
                    return new \WP_Error('attachment_delete_failed', 'Unable to remove the previous image.', ['status' => 500]);
                }
            }

            $file_type = wp_check_filetype(basename($url));

            $file_name = sanitize_file_name(basename($url));
            $attachment = [
                'post_mime_type' => $file_type['type'],
                'post_title' => !empty($title) ? sanitize_text_field($title) : $file_name,
                'post_content' => '',
                'post_status' => 'inherit',
            ];
            $this->log('Prepared attachment arguments', [
                'post_mime_type' => $file_type['type'],
                'post_title' => $attachment['post_title'],
                'post_id' => $post_id,
            ]);

            $attachment_id = media_handle_sideload(
                [
                    'name' => $file_name,
                    'tmp_name' => $temp_file,
                ],
                $post_id,
                !empty($title) ? sanitize_text_field($title) : null,
                $attachment
            );

            if (is_wp_error($attachment_id)) {
                $this->log('media_handle_sideload returned WP_Error', ['error' => $attachment_id]);
                return $attachment_id;
            }

            ImportedImages::mark($attachment_id, $post_id, $url);
            $this->log('Stored attachment metadata for source URL', [
                'attachment_id' => $attachment_id,
                'post_id' => $post_id,
            ]);

            if (!empty($alt_text)) {
                update_post_meta($attachment_id, '_wp_attachment_image_alt', sanitize_text_field($alt_text));
                $this->log('Updated attachment alt text', ['attachment_id' => $attachment_id]);
            }

            if ($featured && $post_id > 0) {
                set_post_thumbnail($post_id, $attachment_id);
                $this->log('Set attachment as featured image', [
                    'post_id' => $post_id,
                    'attachment_id' => $attachment_id,
                ]);
            }

            $attachment_data = $this->get_attachment_data($attachment_id);
            $this->log('Media upload completed successfully', [
                'attachment_id' => $attachment_id,
                'attachment_url' => $attachment_data['url'],
                'width' => $attachment_data['width'],
                'height' => $attachment_data['height'],
            ]);

            return rest_ensure_response([
                'success' => true,
                'attachment_id' => $attachment_id,
                'url' => $attachment_data['url'],
                'title' => $attachment_data['title'],
                'alt' => $attachment_data['alt'],
                'width' => $attachment_data['width'],
                'height' => $attachment_data['height'],
                'featured' => $featured,
                'logo_cropped' => $crop_logo, // Indicate if logo cropping was applied
            ]);
        } catch (\Exception $e) {
            $this->log('Unhandled exception in media handler', [
                'exception' => $e,
            ]);
            return new \WP_Error(
                'media_upload_error',
                'Media upload failed',
                ['status' => 500]
            );
        } finally {
            $this->cleanup_temp_files();
            $this->request_id = '';
        }
    }

    private function download_image(string $url): string|\WP_Error
    {
        $temp_file = \wp_tempnam();

        if (!$temp_file) {
            $this->log('Failed to create temporary file for download', ['url' => esc_url_raw($url)]);
            return new \WP_Error(
                'temp_file_error',
                'Unable to create a temporary file',
                ['status' => 500]
            );
        }

        $this->register_temp_file($temp_file);
        $this->log('Temporary file created for download', [
            'temp_file' => $temp_file,
        ]);

        $response = $this->stream_image($url, $temp_file);
        if (is_wp_error($response)) {
            return $response;
        }

        $response_code = wp_remote_retrieve_response_code($response);
        if ($response_code !== 200) {
            $this->log('Download failed with non-200 response', [
                'response_code' => $response_code,
                'url' => esc_url_raw($url),
            ]);
            return new \WP_Error(
                'download_failed',
                "Failed to download image from URL. Server responded with code: {$response_code}",
                ['status' => 400]
            );
        }

        clearstatcache(true, $temp_file);
        $size = @filesize($temp_file);
        if ($size > self::MAX_IMAGE_BYTES) {
            return self::image_too_large();
        }

        $length = wp_remote_retrieve_header($response, 'content-length');
        if (is_numeric($length) && !wp_remote_retrieve_header($response, 'content-encoding')) {
            if ($length > self::MAX_IMAGE_BYTES) {
                return self::image_too_large();
            }
            if ((int) $length !== $size) {
                return new \WP_Error('download_failed', 'Incomplete image download.', ['status' => 400]);
            }
        }

        return $this->validateImageFile($temp_file, $url);
    }

    private function validateImageFile(string $temp_file, string $name): string|\WP_Error
    {
        if (@filesize($temp_file) > self::MAX_IMAGE_BYTES) {
            return self::image_too_large();
        }
        $mime = @wp_get_image_mime($temp_file);
        $expected = wp_check_filetype(basename($name))['type'];
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true) || $mime !== $expected) {
            return new \WP_Error('invalid_image_type', 'The image format must match the file extension.', ['status' => 400]);
        }
        $dimensions = @wp_getimagesize($temp_file);
        if (!$dimensions || $dimensions[0] <= 0 || $dimensions[1] <= 0) {
            return new \WP_Error('invalid_image', 'Cannot read image dimensions.', ['status' => 400]);
        }
        if ($dimensions[0] * $dimensions[1] > self::MAX_IMAGE_PIXELS) {
            return new \WP_Error('image_too_many_pixels', 'Image exceeds 40 megapixels.', ['status' => 400]);
        }

        return $temp_file;
    }

    private static function image_too_large(): \WP_Error
    {
        return new \WP_Error('file_too_large', 'Image exceeds 10 MiB.', ['status' => 400]);
    }

    private function stream_image(string $url, string $file): array|\WP_Error
    {
        // Requests can keep receiving data even after limit_response_size stops file writes.
        // Attach the abort handler only to this download, including its redirects.
        $exceeded = false;
        $guard = static function ($uri, $headers, $data, $method, $options) use ($file, &$exceeded): void {
            if (($options['filename'] ?? null) !== $file || !empty($options['redirected'])) {
                return;
            }
            // Requests dispatches this hook before writing each chunk for both HTTP transports.
            $options['hooks']->register('request.progress', static function ($chunk, $received) use (&$exceeded): void {
                if ($received + strlen($chunk) <= self::MAX_IMAGE_BYTES) {
                    return;
                }
                $exceeded = true;
                // WordPress catches its bundled Requests exception and restores the HTTP context.
                $exception = class_exists(\WpOrg\Requests\Exception::class)
                    ? \WpOrg\Requests\Exception::class : \Requests_Exception::class;
                throw new $exception('Image exceeds 10 MiB.', 'rebroker.file_too_large');
            });
        };
        add_action('requests-requests.before_request', $guard, 10, 5);
        try {
            $response = wp_safe_remote_get($url, [
                'user-agent' => 'Rebroker-WordPress',
                'timeout' => 60,
                'stream' => true,
                'filename' => $file,
                // One extra byte distinguishes a truncated response from a valid 10 MiB image.
                'limit_response_size' => self::MAX_IMAGE_BYTES + 1,
            ]);
        } finally {
            remove_action('requests-requests.before_request', $guard, 10);
        }
        return $exceeded ? self::image_too_large() : $response;
    }

    private function get_attachment_data(int $attachment_id): array
    {
        $url = wp_get_attachment_url($attachment_id);
        $alt = get_post_meta($attachment_id, '_wp_attachment_image_alt', true);
        $attachment = get_post($attachment_id);
        $title = $attachment->post_title;

        $image_size = wp_get_attachment_image_src($attachment_id, 'full');
        $width = $image_size[1] ?? 0;
        $height = $image_size[2] ?? 0;

        return [
            'url' => $url,
            'alt' => $alt,
            'title' => $title,
            'width' => $width,
            'height' => $height,
        ];
    }

    /**
     * @return string|false The path to the cropped image or false on failure
     */
    private function crop_logo_from_image(string $image_path, int $crop_height): string|false
    {
        if (!file_exists($image_path)) {
            $this->log('Logo crop aborted - missing file', [
                'image_path' => $image_path,
            ]);
            return false;
        }

        $image_size = @getimagesize($image_path);
        if (!$image_size) {
            $this->log('Logo crop aborted - getimagesize failed', [
                'image_path' => $image_path,
            ]);
            return false;
        }

        list($image_width, $image_height) = $image_size;

        if ($image_width < 50 || $image_height < 50) {
            $this->log('Logo crop aborted - image too small', [
                'image_width' => $image_width,
                'image_height' => $image_height,
            ]);
            return false; // Image too small to crop
        }

        if ($crop_height <= 0) {
            $this->log('Logo crop aborted - invalid crop height', [
                'crop_height' => $crop_height,
            ]);
            return false; // Must provide a valid crop height
        }

        // Limit crop height to 30% of image height for safety
        $max_crop_height = (int)($image_height * 0.3);
        $crop_height = min($crop_height, $max_crop_height);

        // Bottom cropping coordinates
        $src_x = 0;
        $src_y = 0;
        $src_w = $image_width;
        $src_h = $image_height - $crop_height;

        // Ensure crop dimensions are valid
        if ($src_h <= 0) {
            return false;
        }

        // Ensure src_h is less than image_height
        if ($src_h >= $image_height) {
            $src_h = $image_height - 1;
        }

        // The destination dimensions match what we're keeping
        $dst_w = $src_w;
        $dst_h = $src_h;

        // Create a destination file path
        $dst_file = $image_path . '.cropped';
        $this->log('Attempting to crop logo', [
            'image_path' => $image_path,
            'crop_height_requested' => $crop_height,
            'crop_height_applied' => $image_height - $src_h,
            'dst_file' => $dst_file,
        ]);

        // Perform the crop using wp_crop_image
        $result = wp_crop_image(
            $image_path, // Source file
            $src_x,      // Source x
            $src_y,      // Source y
            $src_w,      // Source width
            $src_h,      // Source height
            $dst_w,      // Destination width
            $dst_h,      // Destination height
            false,       // Source is not absolute
            $dst_file    // Destination file
        );

        if (is_wp_error($result)) {
            // Cleanup in case of error
            if (file_exists($dst_file)) {
                wp_delete_file($dst_file);
            }
            $this->log('wp_crop_image returned WP_Error', ['error' => $result]);
            return false;
        }

        // Verify the crop worked
        if (file_exists($result)) {
            $new_size = @getimagesize($result);
            if (!$new_size) {
                wp_delete_file($result);
                $this->log('Cropped image validation failed - getimagesize', [
                    'result' => $result,
                ]);
                return false;
            }

            list($new_width, $new_height) = $new_size;

            // Verify dimensions actually changed
            if ($new_height >= $image_height || $new_width != $dst_w || $new_height != $dst_h) {
                wp_delete_file($result);
                $this->log('Cropped image validation failed - dimensions mismatch', [
                    'new_width' => $new_width,
                    'new_height' => $new_height,
                    'expected_width' => $dst_w,
                    'expected_height' => $dst_h,
                ]);
                return false;
            }

            $this->log('Logo crop completed successfully', [
                'result_file' => $result,
                'new_width' => $new_width,
                'new_height' => $new_height,
            ]);
            return $result; // Success
        }

        $this->log('Cropped image missing after wp_crop_image', [
            'expected_file' => $result,
        ]);
        return false;
    }

    private function register_temp_file(string $file_path): void
    {
        $this->temp_files[] = $file_path;
        $this->log('Registered temporary file for cleanup', [
            'file_path' => $file_path,
            'temp_file_count' => count($this->temp_files),
        ]);
    }

    public function cleanup_temp_files(): void
    {
        $tempFileCount = count($this->temp_files);
        $shouldLog = $this->request_id !== '';

        if ($shouldLog) {
            $this->log('Cleaning up temporary files', [
                'temp_file_count' => $tempFileCount,
            ]);
        } elseif ($tempFileCount === 0) {
            return;
        }

        foreach ($this->temp_files as $file) {
            if (file_exists($file)) {
                wp_delete_file($file);
                if ($shouldLog) {
                    $this->log('Removed temporary file', [
                        'file_path' => $file,
                    ]);
                }
            }
        }
        $this->temp_files = [];

        if ($shouldLog) {
            $this->log('Temporary files cleanup completed', [
                'removed_file_count' => $tempFileCount,
            ]);
        }
    }

    protected function getDefaultLogContext(): array
    {
        return [
            'request_id' => $this->request_id ?: null,
        ];
    }
}
