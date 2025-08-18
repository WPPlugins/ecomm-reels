<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Delete Story API
 */
class Ecommreels_Delete_Story {
    public function __construct() {
        add_action( 'rest_api_init', array( $this, 'ecommreels_register_story_routes' ) );
    }

    public function ecommreels_register_story_routes() {
        // Register delete story route
        register_rest_route( 'ecomm-reels/v1', '/delete-story', array(
            'methods' => 'DELETE',
            'callback' => array( $this, 'ecommreels_delete' ),
            'permission_callback' => function() {
                return current_user_can( 'manage_options' );
            },
        ));
    }

    public function ecommreels_delete( $request ) {
        global $wpdb;

        // Get and sanitize input
        $story_data = $request->get_json_params();
        $story_id = intval( sanitize_text_field( $story_data['id'] ?? '' ) );

        // Validate nonce
        $nonce = $request->get_header( 'X-WP-Nonce' );
        if ( ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
            return new WP_REST_Response( __( 'Unauthorized request', 'ecomm-reels' ), 403 );
        }

        // Check user capabilities
        if ( ! current_user_can( 'manage_options' ) ) {
            return new WP_REST_Response( __( 'Permission denied', 'ecomm-reels' ), 403 );
        }

        // Check if story ID exists
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Custom table requires direct queries.
        $existing_story = $wpdb->get_var(
            $wpdb->prepare( "SELECT id FROM ". $wpdb->prefix . 'ecommreels_tbl' ." WHERE id = %d", $story_id )
        );

        if ( ! $existing_story ) {
            return new WP_REST_Response( __( 'Story not found', 'ecomm-reels' ), 404 );
        }

        // Delete the story
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Custom table requires direct queries.
        $delete_story = $wpdb->query(
            $wpdb->prepare( "DELETE FROM ". $wpdb->prefix . 'ecommreels_tbl' ." WHERE id = %d", $story_id )
        );

        if ( false === $delete_story ) {
            return new WP_REST_Response( __( 'Error deleting story', 'ecomm-reels' ), 500 );
        }

        return new WP_REST_Response( __( 'Story deleted successfully', 'ecomm-reels' ), 200 );
    }
}

new Ecommreels_Delete_Story();

?>