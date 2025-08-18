<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Count Button Clicks API
 */
class Ecommreels_Store_Clicks {
    private $rate_limit;
    private $rate_limit_time;

    public function __construct() {
        $this->rate_limit = get_option( 'ecommreels_rate_limit', 2 );
        $this->rate_limit_time = get_option( 'ecommreels_time_limit', 1440 ) * 60;
        add_action( 'rest_api_init', array( $this, 'ecommreels_register_store_clicks_route' ) );
    }

    public function ecommreels_register_store_clicks_route() {
        register_rest_route( 'ecomm-reels/v1', '/store-click', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'ecommreels_store_click' ),
            'permission_callback' => function() {
                return true;
            },
        ));
    }

    public function ecommreels_store_click( $request ) {
        global $wpdb;

        // Get and sanitize input
        $story_data = $request->get_json_params();
        $group_id = intval( sanitize_text_field( $story_data['group_id'] ?? '' ) );
        $story_id = sanitize_text_field( $story_data['story_id'] ?? '' );
        $client_ip = $this->ecommreels_get_user_ip();
        $user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
        $device_key = md5( $client_ip . $user_agent );

        // Check rate limit
        if ( $this->ecommreels_is_rate_limited( $device_key, $story_id ) ) {
            return new WP_REST_Response(
                array( 'message' => __( 'Rate limit exceeded for this story. Please try again later.', 'ecomm-reels' ) ),
                429
            );
        }

        // Check if group exists
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Custom table requires direct queries.
        $existing_group_id = $wpdb->get_var(
            $wpdb->prepare( "SELECT id FROM ". $wpdb->prefix . 'ecommreels_tbl' ." WHERE id = %d", $group_id )
        );

        if ( ! $existing_group_id ) {
            return new WP_REST_Response( array( 'message' => __( 'Group not found', 'ecomm-reels' ) ), 404 );
        }

        // Get and decode stories
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Custom table requires direct queries.
        $group_stories = $wpdb->get_var( $wpdb->prepare( "SELECT group_stories FROM ". $wpdb->prefix . 'ecommreels_tbl' ." WHERE id = %d", $group_id ) );
        $stories = json_decode( $group_stories, true );

        if ( json_last_error() !== JSON_ERROR_NONE ) {
            return new WP_REST_Response( __( 'Invalid JSON format in group_stories', 'ecomm-reels' ), 400 );
        }

        // Update click count
        $story_updated = $this->ecommreels_update_click_count( $stories, $story_id );

        if ( ! $story_updated ) {
            return new WP_REST_Response( array( 'message' => __( 'Story not found or no updates were made.', 'ecomm-reels' ) ), 404 );
        }

        // Save the updated stories back to the database
        $updated_stories = wp_json_encode( $stories );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Custom table requires direct queries.
        $wpdb->update(
            $wpdb->prefix . 'ecommreels_tbl',
            array( 'group_stories' => $updated_stories ),
            array( 'id' => $group_id ),
            array( '%s' ),
            array( '%d' )
        );

        if ( $wpdb->last_error ) {
            return new WP_REST_Response( __( 'Database error', 'ecomm-reels' ), 500 );
        }

        $this->ecommreels_increment_request_count( $device_key, $story_id );

        return new WP_REST_Response( array( 'message' => __( 'Click saved', 'ecomm-reels' ) ), 200 );
    }

    private function ecommreels_update_click_count( &$stories, $story_id ) {
        foreach ( $stories['stories'] as &$story ) {
            foreach ( $story['files'] as &$file ) {
                foreach ( $file['buttonProperties'] as &$button ) {
                    if ( isset( $button['_id'] ) && $button['_id'] === $story_id ) {
                        $button['clickCount'] = ( $button['clickCount'] ?? 0 ) + 1;
                        return true;
                    }
                }
            }
        }
        return false;
    }

    private function ecommreels_get_user_ip(): mixed {
        if ( ! empty( $_SERVER['HTTP_CLIENT_IP'] ) ) {
            return sanitize_text_field( wp_unslash( $_SERVER['HTTP_CLIENT_IP'] ) );
        } elseif ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
            $x_forwarded_for = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) );
            $ip_list = explode( ',', $x_forwarded_for );
            return sanitize_text_field( trim( $ip_list[0] ) );
        } elseif ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
            return sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
        }
        return 'Unknown';
    }

    private function ecommreels_is_rate_limited( $device_key, $story_id ) {
        $transient_key = 'ecommreels_rate_limit_' . $device_key . '_' . $story_id;
        $request_count = get_transient( $transient_key );
        return $request_count !== false && $request_count >= $this->rate_limit;
    }

    private function ecommreels_increment_request_count( $device_key, $story_id ) {
        $transient_key = 'ecommreels_rate_limit_' . $device_key . '_' . $story_id;
        $request_count = get_transient( $transient_key );

        if ( $request_count === false ) {
            set_transient( $transient_key, 1, $this->rate_limit_time );
        } else {
            set_transient( $transient_key, $request_count + 1, $this->rate_limit_time );
        }
    }
}

new Ecommreels_Store_Clicks();

?>