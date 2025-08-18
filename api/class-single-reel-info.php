<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Story Info API
 */
class Ecommreels_Single_Story_Info {

    public function __construct() {
        add_action( 'rest_api_init', array( $this, 'ecommreels_register_story_info_route' ) );
    }

    public function ecommreels_register_story_info_route() {
        register_rest_route( 'ecomm-reels-info/v1', '/story/(?P<id>[0-9]+)', array(
            'methods' => 'GET',
            'callback' => array( $this, 'ecommreels_get_single_story_info' ),
            'permission_callback' => function() {
                return true;
            },
        ));
    }

    public function ecommreels_get_single_story_info( $request ) {
        global $wpdb;

        // Get and validate story ID
        $story_id = isset( $request['id'] ) ? intval( $request['id'] ) : null;
        if ( ! $story_id ) {
            return new WP_REST_Response( __( 'Invalid story ID', 'ecomm-reels' ), 400 );
        }

        // Query the story
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Custom table requires direct queries.
        $story = $wpdb->get_row(
            $wpdb->prepare( "SELECT group_name, group_stories FROM ". $wpdb->prefix . 'ecommreels_tbl'. " WHERE id = %d", $story_id ),
            ARRAY_A
        );

        if ( empty( $story ) ) {
            return new WP_REST_Response( __( 'No stories found', 'ecomm-reels' ), 404 );
        }

        // Decode group_stories
        $decoded_stories = json_decode( $story['group_stories'], true );

        if ( json_last_error() !== JSON_ERROR_NONE ) {
            return new WP_REST_Response( __( 'Invalid JSON format in group_stories', 'ecomm-reels' ), 400 );
        }

        if ( ! isset( $decoded_stories['stories'] ) || ! isset( $decoded_stories['styles'] ) ) {
            return new WP_REST_Response( __( 'Stories or styles are missing in the data', 'ecomm-reels' ), 400 );
        }

        // Prepare response
        $response = [
            'group_name' => $story['group_name'],
            'stories'    => $decoded_stories['stories'],
            'styles'     => $decoded_stories['styles'],
        ];

        return new WP_REST_Response( $response, 200 );
    }
}

new Ecommreels_Single_Story_Info();
