<?php

namespace ReelsWP\api\controllers;

use WP_REST_Server;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Controller;
use ReelsWP\domain\repositories\StoriesRepo;
use ReelsWP\domain\repositories\FilesRepo;
use ReelsWP\domain\services\Renderer;

defined('ABSPATH') || exit;

class StoriesController extends WP_REST_Controller
{
  /** @var StoriesRepo */
  private $repo;

  public function __construct()
  {
    $this->namespace = 'wp-reels/v1';
    $this->rest_base = 'stories';
    $this->repo      = new StoriesRepo();
  }

  public function register_routes()
  {

    // DELETE story
    register_rest_route($this->namespace, '/' . $this->rest_base . '/(?P<id>\d+)', [
      'methods'             => WP_REST_Server::DELETABLE,
      'callback'            => [$this, 'delete_item'],
      'permission_callback' => [$this, 'permission_admin'],
    ]);

    // GET stories for a group
    register_rest_route($this->namespace, '/groups/(?P<group_id>\d+)/stories', [
      'methods'             => WP_REST_Server::READABLE,
      'callback'            => [$this, 'get_stories_by_group'],
      'permission_callback' => [$this, 'permission_admin'],
    ]);
  }

  public function get_stories_by_group($req)
  {
    try {
      $group_id = (int) $req['group_id'];
      $stories = $this->repo->get_stories_by_group($group_id);
      return rest_ensure_response(new WP_REST_Response($stories, 200));
    } catch (\Throwable $e) {
      return rest_ensure_response(new WP_REST_Response([
        'error'   => 'get_failed',
        'message' => $e->getMessage(),
      ], 500));
    }
  }

  public function permission_admin($request = null): bool
  {
    return current_user_can('manage_options');
  }

  public function delete_item($req)
  {
    try {
      $id  = (int) $req['id'];
      $files_repo = new FilesRepo();
      $files_repo->delete_files_by_story($id);
      $gid = (int) $this->repo->delete($id);

      Renderer::build_render_json_for_group($gid, true);

      // 204 No Content is idiomatic for deletes, but 200 is fine if you prefer JSON
      return rest_ensure_response(new WP_REST_Response(['ok' => true], 200));
    } catch (\Throwable $e) {
      return rest_ensure_response(new WP_REST_Response([
        'error'   => 'delete_failed',
        'message' => $e->getMessage(),
      ], 500));
    }
  }
}
