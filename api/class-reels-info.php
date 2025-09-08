<?php
if (! defined('ABSPATH')) {
    exit;
}

/**
 * Stories Info API
 */
class Ecommreels_Stories_Info
{

    public function __construct()
    {
        add_action('rest_api_init', array($this, 'ecommreels_register_story_info_route'));
    }

    public function ecommreels_register_story_info_route()
    {
        register_rest_route('ecomm-reels-info/v1', '/stories/', array(
            'methods'             => 'GET',
            'callback'            => array($this, 'ecommreels_get_story_info'),
            'permission_callback' => function () {
                return true;
            },
        ));
    }

    public function ecommreels_get_story_info()
    {
        global $wpdb;
        // Only fetch id and group_name
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Custom table requires direct queries.
        $stories = $wpdb->get_results(
            "SELECT id, group_name FROM " . $wpdb->prefix . "ecommreels_tbl",
            ARRAY_A
        );
        return new WP_REST_Response(
            ['stories' => $stories ?: []],
            200
        );
    }
}

new Ecommreels_Stories_Info();
