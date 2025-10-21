<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Story Admin
 *
 * Handles the admin functionality for the ecommreels plugin.
 */
class Ecommreels_Story_Admin
{

    public function __construct()
    {
        add_action('admin_menu', [$this, 'ecommreels_admin_menu']);
        add_action('admin_enqueue_scripts', [$this, 'ecommreels_admin_enqueue_scripts']);
        add_shortcode('ecommreels-reel', [$this, 'ecommreels_shortcode']);
    }

    /**
     * Adds admin menu pages.
     */
    public function ecommreels_admin_menu()
    {
        add_menu_page(
            __('ReelsWP', 'reels-wp'),
            __('ReelsWP', 'reels-wp'),
            'manage_options',
            'reels-wp',
            [$this, 'ecommreels_story_list_page'],
            'dashicons-editor-video'
        );

        add_submenu_page(
            'reels-wp',
            __('ReelsWP - All Reels', 'reels-wp'),
            __('All Reels', 'reels-wp'),
            'manage_options',
            'reels-wp',
            [$this, 'ecommreels_story_list_page']
        );

        add_submenu_page(
            'reels-wp',
            __('Settings', 'reels-wp'),
            __('Settings', 'reels-wp'),
            'manage_options',
            'ecomm-reels-settings',
            [$this, 'ecommreels_settings_redirect']
        );
    }

    public function ecommreels_settings_redirect()
    {
        wp_safe_redirect(admin_url('admin.php?page=reels-wp#/?view=settings'));
        exit;
    }
    /**
     * Displays the story list page.
     */
    public function ecommreels_story_list_page()
    {
        echo '<div id="ecommreels-admin-app"></div>';
    }

    /**
     * Enqueues admin scripts and styles.
     */
    public function ecommreels_admin_enqueue_scripts()
    {
        $current_screen = get_current_screen();
        if ($current_screen && strpos($current_screen->base, 'reels-wp') === false) {
            return;
        }

        wp_enqueue_media();

        if (!class_exists('ReelsWPPro_Main')) {
            wp_enqueue_script(
                'ecommreels-ecomm-reels-build-script',
                ECOMMREELS_ASSETS . 'build/index.js',
                ['react', 'react-jsx-runtime', 'wp-dom-ready', 'wp-element', 'wp-i18n'],
                WP_REELS_VER,
                true
            );
        }
        wp_localize_script(
            'ecommreels-ecomm-reels-build-script',
            'ecommreelsInfo',
            [
                'url' => esc_url_raw(rest_url()),
                'nonce' => wp_create_nonce('wp_rest'),
                'apiBase' => rest_url('wp-reels/v1/'),
                'createStoryNonce' => wp_create_nonce('ecommreels_action'),
                'currentStoryUrl' => home_url('/wp-admin/admin.php?page=my-reels&story='),
            ]
        );
    }

    /**
     * Renders the shortcode.
     *
     * @param array $atts Shortcode attributes.
     * @return string HTML output.
     */
    public function ecommreels_shortcode($atts)
    {
        $atts = shortcode_atts(['id' => ''], $atts, 'ecommreels-reel');
        $id = intval($atts['id']);

        if ($id <= 0) {
            return '<p>' . esc_html__('Invalid reel ID.', 'reels-wp') . '</p>';
        }

        return '<div class="ecommreels-short-code" id="ecommreels-short-code-' . esc_attr($id) . '" data-id="' . esc_attr($id) . '"></div>';
    }
}

new Ecommreels_Story_Admin();
