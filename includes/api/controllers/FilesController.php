<?php

namespace ReelsWP\api\controllers;

use WP_REST_Controller;
use WP_REST_Response;
use WP_REST_Server;
use ReelsWP\domain\repositories\FilesRepo;
use ReelsWP\domain\repositories\GroupsRepo;
use ReelsWP\domain\repositories\StoriesRepo;
use ReelsWP\domain\services\Renderer;

defined('ABSPATH') || exit;

class FilesController extends WP_REST_Controller
{
  /** @var FilesRepo */
  private $repo;
  private $stories_repo;
  private $groups_repo;

  public function __construct()
  {
    $this->namespace = 'wp-reels/v1';
    $this->rest_base = 'files';
    $this->repo      = new FilesRepo();
    $this->stories_repo = new StoriesRepo();
    $this->groups_repo = new GroupsRepo();
  }

  public function register_routes()
  {

    // CREATE file
    register_rest_route($this->namespace, '/' . $this->rest_base, [
      'methods'             => WP_REST_Server::CREATABLE,
      'callback'            => [$this, 'create_or_update_item'],
      'permission_callback' => [$this, 'permission_admin'],
      'args'                => [
        'group_id'    => ['required' => false, 'type' => 'integer'],
        'group_title' => ['required' => false, 'type' => 'string'],
        'styles'      => ['required' => false, 'type' => 'json'],
        'story_id'    => ['required' => false, 'type' => 'integer'],
        'story_title' => ['required' => false, 'type' => 'string'],
        'files'       => [
          'required' => true,
          'type' => 'array',
        ]
      ],
    ]);

    // DELETE file
    register_rest_route($this->namespace, '/' . $this->rest_base . '/(?P<id>\d+)', [
      'methods'             => WP_REST_Server::DELETABLE,
      'callback'            => [$this, 'delete_item'],
      'permission_callback' => [$this, 'permission_admin'],
      'args'                => [
        // 'id' => [ 'validate_callback' => 'is_numeric' ],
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
      $group_id = (int) ($params['group_id'] ?? 0);
      $story_id = (int) ($params['story_id'] ?? 0);
      $has_creates = false;
      $has_updates = false;

      if (!$group_id) {
        $group_title = $params['group_title'] ?? '';
        if (empty($group_title)) {
          $group_title = $this->groups_repo->get_next_undefined_name();
        }

        $group_data = [
          'group_name' => $group_title,
          'slug' => sanitize_title($group_title),
          'styles' => $params['styles'] ?? null,
        ];
        $new_group = $this->groups_repo->create($group_data);
        $group_id = $new_group['id'];
      }

      $story_title = $params['story_title'] ?? '';
      if (!$story_id) {
        if (empty($story_title)) {
          $story_title = $this->stories_repo->get_next_undefined_name();
        }
        $story_data = [
          'title' => $story_title,
        ];
        $new_story = $this->stories_repo->create($group_id, $story_data);
        $story_id = $new_story['id'];
      } else if (!empty($story_title)) {
        $this->stories_repo->update($story_id, ['title' => $story_title]);
      }

      $group_id_for_renderer = $group_id;
      $files = $params['files'] ?? [];

      foreach ($files as $file_data) {
        if (!empty($file_data['id'])) {
          $has_updates = true;
          $id  = (int) $file_data['id'];
          $update_data = $file_data;
          unset($update_data['id']);

          if ($story_id && !isset($update_data['story_id'])) {
            $update_data['story_id'] = $story_id;
          }

          $updated_file_info = $this->repo->update($id, $update_data);

          if (isset($updated_file_info['group_id'])) {
            $group_id_for_renderer = $updated_file_info['group_id'];
          }
        } else {
          $has_creates = true;
          $created_file_info = $this->repo->create($story_id, $file_data);
          if (isset($created_file_info['group_id'])) {
            $group_id_for_renderer = $created_file_info['group_id'];
          }
        }
      }

      Renderer::build_render_json_for_group((int) $group_id_for_renderer, true);

      $wpdb->query('COMMIT');

      $status_code = 200;
      if ($has_creates && !$has_updates) {
        $status_code = 201;
      }

      return rest_ensure_response(new WP_REST_Response([
        'story_id' => $story_id,
        'group_id' => $group_id_for_renderer
      ], $status_code));
    } catch (\Throwable $e) {
      $wpdb->query('ROLLBACK');
      return rest_ensure_response(new WP_REST_Response([
        'error'   => 'create_or_update_failed',
        'message' => $e->getMessage(),
      ], 500));
    }
  }

  public function delete_item($req)
  {
    try {
      $id  = (int) $req['id'];
      $gid = (int) $this->repo->delete($id);

      Renderer::build_render_json_for_group($gid, true);
      return rest_ensure_response(new WP_REST_Response(['ok' => true], 200));
    } catch (\Throwable $e) {
      return rest_ensure_response(new WP_REST_Response([
        'error'   => 'delete_failed',
        'message' => $e->getMessage(),
      ], 500));
    }
  }
}
