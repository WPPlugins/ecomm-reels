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
        add_action('wp_enqueue_scripts', array($this, 'ecommreels_admin_enqueue_scripts'));
    }

    public function ecommreels_admin_enqueue_scripts()
    {
        if (is_singular() || is_page() || is_archive()) {
            global $post;

            if (!isset($post->post_content)) {
                return;
            }

            // List all shortcodes you want to detect
            $shortcodes = ['ecommreels-reel', 'reelswp-group', 'reelswp-reel'];
            $has_any_shortcode = false;

            foreach ($shortcodes as $shortcode) {
                if (has_shortcode($post->post_content, $shortcode)) {
                    $has_any_shortcode = true;
                    break;
                }
            }

            if ($has_any_shortcode) {
                wp_enqueue_style(
                    'ecommreels-fonts',
                    ECOMMREELS_ASSETS . 'public/global.css',
                    [],
                    WP_REELS_VER
                );
                // Enqueue main script
                if (!class_exists('ReelsWPPro_Main')) {
                    wp_enqueue_script(
                        'ecommreels-ecomm-reels-build-script',
                        ECOMMREELS_ASSETS . 'build/index.js',
                        ['react', 'react-jsx-runtime', 'wp-dom-ready', 'wp-element', 'wp-i18n'],
                        WP_REELS_VER,
                        true
                    );
                    // wp_enqueue_style(
                    //     'ecommreels-ecomm-reels-build-styles',
                    //     ECOMMREELS_ASSETS . 'build/index.css',
                    //     [],
                    //     WP_REELS_VER
                    // );
                }
                $nonce = wp_create_nonce('wp_rest');
                // Pass all needed API data at once
                wp_localize_script('ecommreels-ecomm-reels-build-script', 'ecommreelsInfo', [
                    'apiBase' => rest_url('wp-reels/v1/'),
                    'nonce' => $nonce,
                    'url' => esc_url_raw(rest_url())
                ]);
            }
        }
    }
}

new Ecommreels_Story_Public();
