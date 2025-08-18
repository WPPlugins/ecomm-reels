<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Story View API
 */
class Ecommreels_Story_Views {

    public function __construct() {
        add_action( 'rest_api_init', array( $this, 'ecommreels_register_story_info_route' ) );
    }

    public function ecommreels_register_story_info_route() {
        register_rest_route( 'ecomm-reels-info/v1', '/story-views', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'ecommreels_view_story' ),
            'permission_callback' => function() {
                return true;
            },
        ));
    }

    public function ecommreels_view_story( $request ) {
        global $wpdb;

        // Get and sanitize input
        $data = $request->get_json_params();
        $group_id = intval( sanitize_text_field( $data['group_id'] ?? '' ) );
        $story_id = sanitize_text_field( $data['story_id'] ?? '' );
        $user_ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
        $user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
        $device_key = md5( string: $user_ip . $user_agent );

        if ( ! $group_id ) {
            return new WP_REST_Response( __( 'Invalid group ID', 'ecomm-reels' ), 400 );
        }

        if ( $this->ecommreels_has_reached_rate_limit( $story_id, $device_key ) ) {
            return new WP_REST_Response( __( 'You have reached the view limit for this device', 'ecomm-reels' ), 429 );
        }

        $group_stories_data = $this->ecommreels_get_story_by_group( $group_id );
        if ( empty( $group_stories_data ) ) {
            return new WP_REST_Response( __( 'No stories found', 'ecomm-reels' ), 404 );
        }

        $decoded_stories = json_decode( $group_stories_data['group_stories'], true );
        if ( json_last_error() !== JSON_ERROR_NONE ) {
            return new WP_REST_Response( __( 'Invalid JSON format in group_stories', 'ecomm-reels' ), 400 );
        }

        // Update story views
        $story_updated = $this->ecommreels_update_story_views( $decoded_stories, $story_id );
        if ( ! $story_updated ) {
            return new WP_REST_Response( __( 'Story not found', 'ecomm-reels' ), 404 );
        }

        // Save the updated stories back to the database
        $updated_stories_json = wp_json_encode( $decoded_stories );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Custom table requires direct queries.
        $wpdb->update(
            $wpdb->prefix . 'ecommreels_tbl',
            [ 'group_stories' => $updated_stories_json ],
            [ 'id' => $group_id ]
        );

        if ( $wpdb->last_error ) {
            return new WP_REST_Response( __( 'Database update failed', 'ecomm-reels' ), 500 );
        }

        $this->ecommreels_increment_view_count( $story_id, $device_key );

        return new WP_REST_Response( __( 'Story views updated successfully', 'ecomm-reels' ), 200 );
    }

    private function ecommreels_has_reached_rate_limit( $story_id, $device_key ) {
        $transient_key = 'ecommreels_story_view_' . $story_id . '_' . $device_key;
        $view_count = get_transient( $transient_key );
        $view_limit = get_option( 'ecommreels_rate_limit', 2 );

        return $view_count !== false && $view_count >= $view_limit;
    }

    private function ecommreels_get_story_by_group( $group_id ) {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Custom table requires direct queries.
        return $wpdb->get_row( $wpdb->prepare( "SELECT group_stories FROM ". $wpdb->prefix . 'ecommreels_tbl'. " WHERE id = %d", $group_id ), ARRAY_A );
    }

    private function ecommreels_update_story_views( &$decoded_stories, $story_id ) {
        foreach ( $decoded_stories['stories'] as &$single_story ) {
            if ( $single_story['_id'] === $story_id ) {
                $single_story['views'] = ( $single_story['views'] ?? 0 ) + 1;
                return true;
            }
        }
        return false;
    }

    private function ecommreels_increment_view_count( $story_id, $device_key ) {
        $transient_key = 'ecommreels_story_view_' . $story_id . '_' . $device_key;
        $view_count = get_transient( $transient_key );
        $time_limit = get_option( 'ecommreels_time_limit', 1440 ) * 60;

        set_transient( $transient_key, $view_count === false ? 1 : $view_count + 1, $time_limit );
    }
}

new Ecommreels_Story_Views();
