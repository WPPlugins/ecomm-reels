<?php

namespace ReelsWP\api\controllers;

use WP_REST_Server;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Controller;
use WP_Error;
use ReelsWP\domain\repositories\GroupsRepo;
use ReelsWP\domain\repositories\StoriesRepo;

defined('ABSPATH') || exit;

class GroupsController extends WP_REST_Controller
{
  /** @var GroupsRepo */
  private $repo;

  /** @var StoriesRepo */
  private $stories_repo;

  public function __construct()
  {
    $this->namespace = 'wp-reels/v1';
    $this->rest_base = 'group';
    $this->repo = new GroupsRepo();
    $this->stories_repo = new StoriesRepo();
  }

  public function register_routes()
  {

    // (Optional) LIST groups for admin UI
    register_rest_route($this->namespace, '/groups', [
      'methods' => WP_REST_Server::READABLE,
      'callback' => [$this, 'list_items'],
      'permission_callback' => [$this, 'permission_admin'],
    ]);

    // CREATE/UPDATE group
    register_rest_route($this->namespace, '/' . $this->rest_base, [
      'methods' => WP_REST_Server::CREATABLE,
      'callback' => [$this, 'upsert_item'],
      'permission_callback' => [$this, 'permission_admin'],
      'args' => [
        'id' => ['required' => false, 'type' => 'integer'],
        'group_name' => ['required' => false, 'type' => 'string'],
        'styles' => ['required' => false, 'type' => 'json'],
      ],
    ]);

    // DUPLICATE group
    register_rest_route($this->namespace, '/' . $this->rest_base . '/(?P<id>\d+)/duplicate', [
      'methods' => WP_REST_Server::CREATABLE,
      'callback' => [$this, 'duplicate_item'],
      'permission_callback' => [$this, 'permission_admin'],
    ]);

    // DELETE group
    register_rest_route($this->namespace, '/' . $this->rest_base . '/(?P<id>\d+)', [
      'methods' => WP_REST_Server::DELETABLE,
      'callback' => [$this, 'delete_item'],
      'permission_callback' => [$this, 'permission_admin'],
    ]);
  }

  public function permission_admin($request = null): bool
  {
    return current_user_can('manage_options');
  }

  // (Optional) GET /groups
  public function list_items($req)
  {
    try {
      $args = [
        'per_page' => (int) ($req['per_page'] ?? 50),
        'page' => (int) ($req['page'] ?? 1),
        'orderby' => $req['orderby'] ?? 'id',
        'order' => $req['order'] ?? 'DESC',
        'search' => $req['q'] ?? '',
      ];

      $result = $this->repo->get_list($args);

      // ✅ Return only id and group_name
      $filtered_items = array_map(function ($item) {
        return [
          'id' => $item['id'] ?? null,
          'group_name' => $item['group_name'] ?? null,
        ];
      }, $result['items']);

      $response = new WP_REST_Response($filtered_items, 200);
      $response->header('X-WP-Total', (string) $result['total']);
      $response->header('X-WP-TotalPages', (string) $result['total_pages']);
      return $response;
    } catch (\Throwable $e) {
      return rest_ensure_response(new WP_REST_Response([
        'error' => 'list_failed',
        'message' => 'Request failed. Please try again.',
      ], 500));
    }
  }


  public function upsert_item($req)
  {
    try {
      $id = $req->get_param('id');
      $params = $req->get_params();

      if ($id) {
        $data = $this->repo->update((int)$id, $params);
        return rest_ensure_response(new WP_REST_Response($data, 200));
      } else {
        $data = $this->repo->create($params);
        return rest_ensure_response(new WP_REST_Response($data, 201));
      }
    } catch (\Throwable $e) {
      return rest_ensure_response(new WP_REST_Response([
        'error' => 'upsert_failed',
        'message' => 'Request failed. Please try again.',
      ], 500));
    }
  }

  public function delete_item($req)
  {
    try {
      $id = (int) $req['id'];
      $deleted_id = $this->repo->delete($id);
      return rest_ensure_response(new WP_REST_Response(['id' => $deleted_id], 200));
    } catch (\Throwable $e) {
      return rest_ensure_response(new WP_REST_Response([
        'error' => 'delete_failed',
        'message' => 'Request failed. Please try again.',
      ], 500));
    }
  }

  public function duplicate_item($req)
  {
    try {
      $id = (int) $req['id'];

      // 1. Get original group
      $original_group = $this->repo->get_by_id($id);
      if (!$original_group) {
        return new WP_Error('group_not_found', 'Group not found.', ['status' => 404]);
      }

      // 2. Get group story IDs
      $stories = $this->stories_repo->get_stories_by_group($id);
      $story_ids = array_map(function ($story) {
        return (int) $story['id'];
      }, $stories);

      // 3. Create new group with "(Copy)" suffix
      $new_group_name = ($original_group['group_name'] ?? 'Untitled Group') . ' (Copy)';
      $new_group = $this->repo->create([
        'group_name' => $new_group_name,
        'styles'     => $original_group['styles'] ?? null,
      ]);

      $new_group_id = (int) $new_group['id'];

      if (!$new_group_id) {
        return new WP_Error('group_creation_failed', 'Could not create copy of the group.', ['status' => 500]);
      }

      // 4. Map story relations
      if (!empty($story_ids)) {
        foreach ($story_ids as $story_id) {
          $this->stories_repo->add_to_group((int) $story_id, $new_group_id);
        }
      }

      return rest_ensure_response(new WP_REST_Response(['ok' => true, 'group_id' => $new_group_id], 200));
    } catch (\Throwable $e) {
      return rest_ensure_response(new WP_REST_Response([
        'error' => 'duplicate_failed',
        'message' => $e->getMessage(),
      ], 500));
    }
  }
}
