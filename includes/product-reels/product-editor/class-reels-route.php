<?php

namespace ReelsWP\Product_Reels\Product_Editor;

use ReelsWP\Product_Reels\Reel_Lookup;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined('ABSPATH') || exit;

/**
 * GET /wp-reels/v1/product-reels/{id}: linked reels for a product, newest first.
 */
class Reels_Route
{
    protected $namespace = 'wp-reels/v1';
    protected $rest_base = 'product-reels';

    public function __construct()
    {
        add_action('rest_api_init', [$this, 'maybe_register_routes']);
    }

    public function maybe_register_routes(): void
    {
        if (Product_Editor_Module::is_active()) {
            $this->register_routes();
        }
    }

    public function register_routes(): void
    {
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/(?P<id>[\d]+)',
            [
                [
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => [$this, 'get_items'],
                    'permission_callback' => [$this, 'get_items_permissions_check'],
                    'args'                => [
                        'id' => [
                            'description' => __('Product ID.', 'ecomm-reels'),
                            'type'        => 'integer',
                            'required'    => true,
                        ],
                    ],
                ],
            ]
        );
    }

    public function get_items_permissions_check(WP_REST_Request $request)
    {
        $id = absint($request['id']);

        if (!$id || 'product' !== get_post_type($id)) {
            return new WP_Error('reelswp_product_not_found', __('Product not found.', 'ecomm-reels'), ['status' => 404]);
        }

        return current_user_can('edit_post', $id);
    }

    public function get_items(WP_REST_Request $request): WP_REST_Response
    {
        $items = [];

        foreach (Reel_Lookup::linked_reels(absint($request['id'])) as $reel) {
            $reel_id = (int) $reel->id;
            $title   = '' !== trim((string) $reel->title)
                ? (string) $reel->title
                : sprintf(__('Reel #%d', 'ecomm-reels'), $reel_id);

            $items[] = [
                'id'        => $reel_id,
                'title'     => $title,
                'thumbnail' => (string) ($reel->thumbnail ?? ''),
                'has_file'  => !empty($reel->has_file),
            ];
        }

        return rest_ensure_response($items);
    }
}
