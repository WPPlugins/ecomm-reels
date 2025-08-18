<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Create Story API
 */
class Ecommreels_Create_Story {
    public function __construct() {
        add_action( 'rest_api_init', array( $this, 'ecommreels_register_create_story_route' ) );
    }

    public function ecommreels_register_create_story_route() {
        register_rest_route( 'ecomm-reels/v1', '/create-story', array(
            'methods' => 'POST',
            'callback' => array( $this, 'ecommreels_create' ),
            'permission_callback' => function() {
                return current_user_can( 'manage_options' );
            },
        ));
    }

    private function ecommreels_merge_views_and_clicks( $existing_stories, $new_stories ) {
        $existing_views = [];
        $existing_clicks = [];

        // Merge existing views and clicks from the old stories
        foreach ( $existing_stories['stories'] as $existing_story ) {
            $existing_views[$existing_story['_id']] = $existing_story['views'] ?? 0;
            
            // Initialize clicks for each button inside buttonProperties
            foreach ( $existing_story['files'] as $file ) {
                foreach ( $file['buttonProperties'] as $button ) {
                    $existing_clicks[$existing_story['_id']][$button['_id']] = $button['clickCount'] ?? 0;
                }
            }
        }

        // Merge new stories with existing views and clicks
        foreach ( $new_stories['stories'] as &$story ) {
            $story['_id'] = $story['_id'] ?? uniqid();
            $story['views'] = $existing_views[$story['_id']] ?? 0;
            
            // Merge clicks for each button inside buttonProperties
            foreach ( $story['files'] as &$file ) {
                foreach ( $file['buttonProperties'] as &$button ) {
                    $button['clickCount'] = $existing_clicks[$story['_id']][$button['_id']] ?? 0;
                }
            }
        }

        return $new_stories;
    }

    public function ecommreels_create( $request ) {
        global $wpdb;
    
        // Validate nonce early
        $nonce = $request->get_header( 'X-WP-Nonce' );
        if ( ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
            return new WP_REST_Response( __( 'Unauthorized request', 'ecomm-reels' ), 403 );
        }
    
        // Get current user
        $user = wp_get_current_user();
        if ( empty( $user->ID ) ) {
            return new WP_REST_Response( __( 'User not authenticated', 'ecomm-reels' ), 401 );
        }

        // Get and sanitize input
        $story_data    = $request->get_json_params();
        $group_id      = intval( sanitize_text_field( $story_data['group_id'] ?? '' ) );
        $group_name    = sanitize_text_field( $story_data['group_name'] ?? '' );
        $group_stories = isset( $story_data['group_stories'] ) && is_array( $story_data['group_stories'] ) 
            ? wp_json_encode( $story_data['group_stories'] ) 
            : '';

        // Validate required fields
        if ( empty( $group_name ) || empty( $group_stories ) ) {
            return new WP_Error( 'missing_fields', __( 'Missing required fields', 'ecomm-reels' ), array( 'status' => 400 ) );
        }

        // Validate JSON structure of group_stories
        $decoded_stories = json_decode( $group_stories, true );
        if ( json_last_error() !== JSON_ERROR_NONE ) {
            return new WP_Error( 'invalid_json', __( 'Invalid JSON data for group_stories', 'ecomm-reels' ), array( 'status' => 400 ) );
        }

        // Check if group ID exists
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Custom table requires direct queries.
        $existing_group = $wpdb->get_row(
            $wpdb->prepare( "SELECT group_name, group_stories FROM ". $wpdb->prefix . 'ecommreels_tbl' ." WHERE id = %d", $group_id )
        );

        if ( $existing_group ) {
            $group_stories = wp_json_encode( $this->ecommreels_merge_views_and_clicks( json_decode( $existing_group->group_stories, true ), $decoded_stories ) );
            
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Custom table requires direct queries.
            $result = $wpdb->query(
                $wpdb->prepare(
                    "UPDATE ". $wpdb->prefix . 'ecommreels_tbl' ." SET group_name = %s, group_stories = %s WHERE id = %d",
                    $group_name,
                    $group_stories,
                    $group_id
                )
            );

            if ( false === $result ) {
                return new WP_Error( 'db_update_error', __( 'Error updating story', 'ecomm-reels' ), array( 'status' => 500 ) );
            }

            return new WP_REST_Response(
                array(
                    'message' => __( 'Story updated successfully', 'ecomm-reels' ),
                    'groupId' => $group_id,
                ),
                200
            );
        } else {
            // Insert new group
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Custom table requires direct queries.
            $result = $wpdb->query(
                $wpdb->prepare(
                    "INSERT INTO ". $wpdb->prefix . 'ecommreels_tbl' ." (group_name, group_stories) VALUES (%s, %s)",
                    $group_name,
                    $group_stories
                )
            );

            if ( false === $result ) {
                return new WP_Error( 'db_insert_error', __( 'Error creating story', 'ecomm-reels' ), array( 'status' => 500 ) );
            }

            return new WP_REST_Response(
                array(
                    'message' => __( 'Story created successfully', 'ecomm-reels' ),
                    'groupId' => $wpdb->insert_id,
                ),
                200
            );
        }
    }
}

new Ecommreels_Create_Story();

?>
