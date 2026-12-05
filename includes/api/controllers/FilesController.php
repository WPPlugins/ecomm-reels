<?php

namespace ReelsWP\api\controllers;

use WP_REST_Controller;
use WP_REST_Response;
use WP_REST_Server;
use ReelsWP\domain\repositories\FilesRepo;
use ReelsWP\domain\repositories\StoriesRepo;

defined('ABSPATH') || exit;

class FilesController extends WP_REST_Controller
{
  /** @var FilesRepo */
  private $repo;
  private $stories_repo;

  public function __construct()
  {
    $this->namespace = 'wp-reels/v1';
    $this->rest_base = 'files';
    $this->repo      = new FilesRepo();
    $this->stories_repo = new StoriesRepo();
  }

  public function register_routes()
  {

    // CREATE or UPDATE file
    register_rest_route($this->namespace, '/' . $this->rest_base, [
      'methods'             => WP_REST_Server::CREATABLE,
      'callback'            => [$this, 'create_or_update_item'],
      'permission_callback' => [$this, 'permission_admin'],
      'args'                => [
        'story_id'    => ['required' => false, 'type' => 'integer'],
        'story_title' => ['required' => false, 'type' => 'string'],
        'thumbnail'   => ['required' => false, 'type' => ['string', 'null']],
        'links'       => ['required' => false, 'type' => 'array'],
        'files'       => [
          'required' => true,
          'type' => 'array',
        ]
      ],
    ]);

    // DELETE file
    register_rest_route($this->namespace, '/file' . '/(?P<id>\d+)', [
      'methods'             => WP_REST_Server::DELETABLE,
      'callback'            => [$this, 'delete_item'],
      'permission_callback' => [$this, 'permission_admin'],
      'args'                => [
        // 'id' => [ 'validate_callback' => 'is_numeric' ],
      ],
    ]);

    // UPLOAD THUMBNAIL (Base64 data URL)
    register_rest_route($this->namespace, '/thumbnail/upload', [
      'methods'             => WP_REST_Server::CREATABLE,
      'callback'            => [$this, 'upload_thumbnail'],
      'permission_callback' => [$this, 'permission_admin'],
      'args'                => [
        'image_data' => [
          'required' => true,
          'type'     => 'string',
        ],
        'filename'   => [
          'required' => false,
          'type'     => 'string',
        ],
      ],
    ]);
  }

  public function permission_admin($request = null): bool
  {
    return current_user_can('manage_options');
  }

  public function create_or_update_item($req)
  {
    global $wpdb;
    $wpdb->query('START TRANSACTION');

    try {
      $params = $req->get_params();
      $story_id = (int) ($params['story_id'] ?? 0);
      $story_title = $params['story_title'] ?? '';
      $thumbnail = $params['thumbnail'] ?? null;
      $links = $params['links'] ?? null;

      if (!$story_id) {
        if (empty($story_title)) {
          $story_title = $this->stories_repo->get_next_undefined_name();
        }
        $story_data = [
          'title' => $story_title,
        ];
        if (array_key_exists('thumbnail', $params)) {
          $story_data['thumbnail'] = $thumbnail;
        }
        if (array_key_exists('links', $params)) {
          $story_data['links'] = $links;
        }
        $new_story = $this->stories_repo->create($story_data);
        $story_id = $new_story['id'];
        $status_code = 201;
      } else {
        $story_updates = [];
        if (!empty($story_title)) {
          $story_updates['title'] = $story_title;
        }
        if (array_key_exists('thumbnail', $params)) {
          $story_updates['thumbnail'] = $thumbnail;
        }
        if (array_key_exists('links', $params)) {
          $story_updates['links'] = $links;
        }
        if ($story_updates) {
          $this->stories_repo->update($story_id, $story_updates);
        }
        $this->repo->delete_files_by_story($story_id);
        $status_code = 200;
      }

      $files = $params['files'] ?? [];

      foreach ($files as $file_data) {
        $this->repo->create($story_id, $file_data);
      }

      $wpdb->query('COMMIT');

      return rest_ensure_response(new WP_REST_Response([
        'story_id' => $story_id,
      ], $status_code));
    } catch (\Throwable $e) {
      $wpdb->query('ROLLBACK');
      return rest_ensure_response(new WP_REST_Response([
        'error'   => 'create_or_update_failed',
        'message' => 'Request failed. Please try again.',
      ], 500));
    }
  }

  public function delete_item($req)
  {
    try {
      $id  = (int) $req['id'];
      $deleted_id = $this->repo->delete($id);
      return rest_ensure_response(new WP_REST_Response(['id' => $deleted_id], 200));
    } catch (\Throwable $e) {
      return rest_ensure_response(new WP_REST_Response([
        'error'   => 'delete_failed',
        'message' => 'Request failed. Please try again.',
      ], 500));
    }
  }

  public function upload_thumbnail($req)
  {
    try {
      $params = $req->get_params();
      $image_data = $params['image_data'] ?? '';

      if (empty($image_data) || !is_string($image_data)) {
        return rest_ensure_response(new WP_REST_Response([
          'error'   => 'invalid_data',
          'message' => __('No image data provided.', 'ecomm-reels'),
        ], 400));
      }

      // Check format: data:image/(jpeg|jpg|png|webp);base64,...
      if (!preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/i', $image_data, $matches)) {
        return rest_ensure_response(new WP_REST_Response([
          'error'   => 'invalid_format',
          'message' => __('Invalid image format. Supported formats: JPEG, PNG, WEBP.', 'ecomm-reels'),
        ], 400));
      }

      $ext = strtolower($matches[1]);
      if ($ext === 'jpeg') {
        $ext = 'jpg';
      }
      $base64_content = $matches[2];
      $decoded_content = base64_decode($base64_content);

      if ($decoded_content === false) {
        return rest_ensure_response(new WP_REST_Response([
          'error'   => 'decode_failed',
          'message' => __('Failed to decode image data.', 'ecomm-reels'),
        ], 400));
      }

      // Limit decoded image size to 2MB
      if (strlen($decoded_content) > 2 * 1024 * 1024) {
        return rest_ensure_response(new WP_REST_Response([
          'error'   => 'payload_too_large',
          'message' => __('Thumbnail image exceeds the 2MB size limit.', 'ecomm-reels'),
        ], 413));
      }

      // Verify that the decoded content is an authentic image
      $image_info = @getimagesizefromstring($decoded_content);
      if ($image_info === false) {
        return rest_ensure_response(new WP_REST_Response([
          'error'   => 'invalid_image',
          'message' => __('Uploaded data is not a valid image.', 'ecomm-reels'),
        ], 400));
      }

      $requested_filename = !empty($params['filename']) ? sanitize_file_name($params['filename']) : '';
      if (empty($requested_filename)) {
        $requested_filename = 'reel-thumb-' . time() . '-' . wp_generate_password(6, false) . '.' . $ext;
      } else {
        $clean_base = preg_replace('/\.(jpe?g|png|webp)$/i', '', $requested_filename);
        $requested_filename = ($clean_base ?: 'reel-thumb') . '.' . $ext;
      }

      // Upload file to WordPress uploads directory
      $upload = wp_upload_bits($requested_filename, null, $decoded_content);

      if (!empty($upload['error'])) {
        return rest_ensure_response(new WP_REST_Response([
          'error'   => 'upload_failed',
          'message' => $upload['error'],
        ], 500));
      }

      $file_path = $upload['file'];
      $file_url  = $upload['url'];
      $file_type = wp_check_filetype(basename($file_path), null);

      // Register attachment in WP media library
      $attachment = [
        'post_mime_type' => $file_type['type'] ?: 'image/' . $ext,
        'post_title'     => preg_replace('/\.[^.]+$/', '', basename($file_path)),
        'post_content'   => '',
        'post_status'    => 'inherit',
      ];

      $attach_id = wp_insert_attachment($attachment, $file_path);

      if (!is_wp_error($attach_id) && $attach_id > 0) {
        if (!function_exists('wp_generate_attachment_metadata')) {
          require_once ABSPATH . 'wp-admin/includes/image.php';
        }
        $attach_data = wp_generate_attachment_metadata($attach_id, $file_path);
        if (!empty($attach_data)) {
          wp_update_attachment_metadata($attach_id, $attach_data);
        }
      }

      return rest_ensure_response(new WP_REST_Response([
        'success'       => true,
        'url'           => $file_url,
        'attachment_id' => !is_wp_error($attach_id) ? $attach_id : null,
      ], 200));
    } catch (\Throwable $e) {
      return rest_ensure_response(new WP_REST_Response([
        'error'   => 'server_error',
        'message' => $e->getMessage(),
      ], 500));
    }
  }
}
