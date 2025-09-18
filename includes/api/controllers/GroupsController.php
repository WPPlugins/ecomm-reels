<?php

namespace ReelsWP\api\controllers;

use WP_REST_Server;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Controller;
use ReelsWP\domain\repositories\GroupsRepo;
use ReelsWP\domain\services\Renderer;

defined('ABSPATH') || exit;

class GroupsController extends WP_REST_Controller
{
  /** @var GroupsRepo */
  private $repo;

  public function __construct()
  {
    $this->namespace = 'wp-reels/v1';
    $this->rest_base = 'groups';
    $this->repo = new GroupsRepo();
  }

  public function register_routes()
  {

    // (Optional) LIST groups for admin UI
    register_rest_route($this->namespace, '/' . $this->rest_base, [
      'methods' => WP_REST_Server::READABLE,
      'callback' => [$this, 'list_items'],
      'permission_callback' => [$this, 'permission_admin'],
    ]);



    // UPDATE group
    register_rest_route($this->namespace, '/' . $this->rest_base . '/(?P<id>\d+)', [
      'methods' => WP_REST_Server::EDITABLE,
      'callback' => [$this, 'update_item'],
      'permission_callback' => [$this, 'permission_admin'],
      'args' => [
        'group_name' => ['required' => false, 'type' => 'string'],
        'styles' => ['required' => false, 'type' => 'json'],
        'order_index' => ['required' => false, 'type' => 'integer']
      ],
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
        'orderby' => $req['orderby'] ?? 'order_index', // allow: order_index, id, group_name
        'order' => $req['order'] ?? 'ASC',           // ASC|DESC
      ];

      $result = $this->repo->get_list($args);
      $response = new WP_REST_Response($result['items'], 200);
      $response->header('X-WP-Total', (string) $result['total']);
      $response->header('X-WP-TotalPages', (string) $result['total_pages']);
      return $response;
    } catch (\Throwable $e) {
      return rest_ensure_response(new WP_REST_Response([
        'error' => 'list_failed',
        'message' => $e->getMessage(),
      ], 500));
    }
  }

  public function create_item($req)
  {
    try {
      $data = $this->repo->create($req->get_params());
      Renderer::build_render_json_for_group((int) $data['id'], true);
      return rest_ensure_response(new WP_REST_Response($data, 201));
    } catch (\Throwable $e) {
      return rest_ensure_response(new WP_REST_Response([
        'error' => 'create_failed',
        'message' => $e->getMessage(),
      ], 500));
    }
  }

  public function update_item($req)
  {
    try {
      $id = (int) $req['id'];
      $this->repo->update($id, $req->get_params());
      Renderer::build_render_json_for_group($id, true);
      return rest_ensure_response(new WP_REST_Response(['ok' => true], 200));
    } catch (\Throwable $e) {
      return rest_ensure_response(new WP_REST_Response([
        'error' => 'update_failed',
        'message' => $e->getMessage(),
      ], 500));
    }
  }

  public function delete_item($req)
  {
    try {
      $id = (int) $req['id'];
      $this->repo->delete($id);
      // Optional: also clear render_json if you want:
      // Renderer::build_render_json_for_group($id, true); // only if you keep group shell
      return rest_ensure_response(new WP_REST_Response(['ok' => true], 200));
    } catch (\Throwable $e) {
      return rest_ensure_response(new WP_REST_Response([
        'error' => 'delete_failed',
        'message' => $e->getMessage(),
      ], 500));
    }
  }
}
