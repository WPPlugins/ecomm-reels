<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Story Public
 */
class Ecommreels_Story_Public
{
    public function __construct()
    {
        add_action('wp_enqueue_scripts', [$this, 'ecommreels_public_scripts']);
    }

    public function ecommreels_public_scripts()
    {
        // Only enqueue on frontend
        if (is_admin()) {
            return;
        }

        $is_pro_active = class_exists('ReelsWPPro_Main');
        $is_pro_license_active = false;
        if ($is_pro_active && function_exists('ecommreelspro_get_license_data')) {
            $is_pro_license_active = !empty(ecommreelspro_get_license_data());
        }
        // Register script if Pro is not active
        if (!$is_pro_license_active) {
            wp_register_script(
                'ecommreels-ecomm-reels-build-script',
                ECOMMREELS_ASSETS . 'build/index.min.js',
                ['react', 'react-jsx-runtime', 'wp-dom-ready', 'wp-element', 'wp-i18n'],
                WP_REELS_VER,
                true
            );
            wp_set_script_translations(
                'ecommreels-ecomm-reels-build-script',
                'ecomm-reels',
                ECOMMREELS_PATH . 'languages'
            );
        }

        $localized_data = [
            'rest_url' => esc_url_raw(rest_url()),
            'apiBase' => rest_url('wp-reels/v1/'),
            'nonce' => is_user_logged_in() ? wp_create_nonce('wp_rest') : '',
            'url' => esc_url_raw(rest_url()),
            'isRTL' => is_rtl(),
        ];

        // WooCommerce support
        if (class_exists('WooCommerce')) {
            $localized_data['store_api_nonce'] = is_user_logged_in() ? wp_create_nonce('wc_store_api') : '';
        }

        // Localize data for the JS
        wp_localize_script('ecommreels-ecomm-reels-build-script', 'ecommreelsInfo', $localized_data);

        // On-demand enqueueing: only enqueue on frontend if page contains reel shortcodes or blocks
        global $post;
        if (is_a($post, 'WP_Post') && (
            has_shortcode($post->post_content, 'reelswp-group') ||
            has_shortcode($post->post_content, 'reelswp-reel') ||
            has_shortcode($post->post_content, 'ecommreels-reel') ||
            (function_exists('has_block') && has_block('ecomm-reels/reelswp-block', $post))
        )) {
            if (wp_script_is('ecommreels-ecomm-reels-build-script', 'registered')) {
                wp_enqueue_script('ecommreels-ecomm-reels-build-script');
            }
        }
    }
}

new Ecommreels_Story_Public();
