<?php
if (!defined('ABSPATH')) {
    exit;
}

class ReelsWP_Rate_Us
{
    public function __construct()
    {
        add_action('admin_notices', [$this, 'ecomm_reels_rate_us'], 10);

        // ✅ Enqueue style at the correct time
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);

        add_action('wp_ajax_ecomm-reels_notice_dismiss', [$this, 'ecomm_reels_notice_dismiss'], 10);
        add_action('wp_ajax_ecomm-reels_never_show_notice', [$this, 'ecomm_reels_never_show_notice'], 10);
    }

    /**
     * ✅ Only enqueue on Plugins page
     */
    public function enqueue_assets($hook_suffix)
    {
        // Don't enqueue assets if Pro is active
        if ($this->is_pro_active()) {
            return;
        }

        // plugins.php screen id = plugins.php
        if ($hook_suffix !== 'plugins.php') {
            return;
        }

        wp_enqueue_style(
            'ecommreels-rate-us-styles',
            ECOMMREELS_ASSETS . 'assets/admin/css/rate-us.css',
            [],
            WP_REELS_VER
        );
        wp_enqueue_script(
            'ecommreels-dismiss-script',
            ECOMMREELS_ASSETS . 'assets/admin/js/dismiss.js',
            ['jquery'],
            WP_REELS_VER,
            true
        );

        wp_localize_script(
            'ecommreels-dismiss-script',
            'EcommReelsRateUs',
            [
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce'    => wp_create_nonce('ecomm-reels_dismiss_nonce'),
            ]
        );
    }

    private function is_pro_active()
    {
        return class_exists('ReelsWPPro_Router');
    }

    public function ecomm_reels_rate_us()
    {
        // Don't show rate-us banner in Pro version
        if ($this->is_pro_active()) {
            return;
        }

        global $pagenow;

        if ($pagenow !== 'plugins.php') {
            return;
        }

        if (!current_user_can('manage_options')) {
            return;
        }

        if (get_transient('ecomm-reels_rate_us')) {
            return;
        }

        if (get_transient('ecomm-reels_never_show_notice')) {
            return;
        }

        echo '<div id="ecomm-reels-rate-us-notice" class="ecomm-reels-notice-wrap notice is-dismissible">';
        echo ' <div class="ecomm-reels-notice-icon">';
        echo ' <img src="' . esc_url(ECOMMREELS_ASSETS . 'assets/images/logo.webp') . '" alt="Notice Icon" />';
        echo ' </div>';
        echo ' <div class="ecomm-reels-notice-content">';
        echo '<h3>Enjoying ReelsWP?</h3>';
        echo '<p>A quick rating helps other Wordpress users discover ReelsWP. You can also share feature ideas or suggestions to help us improve.</p>';
        echo '<div class="ecomm-reels-btns">';
        echo '<div class="ecomm-reels-action-btns">';
        echo ' <a href="https://wordpress.org/support/plugin/ecomm-reels/reviews/#new-post" target="_blank" class="button button-primary">Rate Us</a>';
        echo ' <a href="https://wordpress.org/support/plugin/ecomm-reels/" target="_blank" class="button button-secondary">Feature request</a>';
        echo ' <a href="https://reelswp.com/pricing/?utm_source=wordpress-banner&utm_medium=plugin_dashboard&utm_campaign=reelswp_rating" target="_blank" class="button button-secondary">Upgrade to Pro</a>';
        echo ' </div>';
        echo '<div class="ecomm-reels-dismiss-btns">';
        echo ' <button class="button ecomm-reels-dismiss-btn button-tertiary">Remind me later</button>';
        echo ' <button class="button ecomm-reels-never-show button-tertiary">Don\'t show me again</button>';
        echo ' </div>';
        echo ' </div>';
        echo ' </div>';
        echo '</div>';
    }

    public function ecomm_reels_notice_dismiss()
    {
        check_ajax_referer('ecomm-reels_dismiss_nonce', 'nonce');

        set_transient(
            'ecomm-reels_rate_us',
            true,
            30 * DAY_IN_SECONDS
        );

        wp_send_json_success();
    }

    public function ecomm_reels_never_show_notice()
    {
        check_ajax_referer('ecomm-reels_dismiss_nonce', 'nonce');

        // ✅ Correct: key, value, expiration
        set_transient(
            'ecomm-reels_never_show_notice',
            true,
            YEAR_IN_SECONDS
        );

        wp_send_json_success();
    }
}

new ReelsWP_Rate_Us();
