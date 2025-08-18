<?php

if ( !defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Story Admin
 *
 * Handles the admin functionality for the ecommreels plugin.
*/
class Ecommreels_Story_Admin {

    public function __construct() {
        add_action( 'admin_menu', [ $this, 'ecommreels_admin_menu' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'ecommreels_admin_enqueue_scripts' ] );
        add_shortcode( 'ecommreels-reel', [ $this, 'ecommreels_shortcode' ] );
    }

    /**
     * Adds admin menu pages.
     */
    public function ecommreels_admin_menu() {
        add_menu_page(
            __( 'ReelsWP', 'ecomm-reels' ),
            __( 'ReelsWP', 'ecomm-reels' ),
            'manage_options',
            'my-reels',
            [ $this, 'ecommreels_story_list_page' ],
            'dashicons-editor-video'
        );

        add_submenu_page(
            'my-reels',
            __( 'ReelsWP - Dashboard', 'ecomm-reels' ),
            __( 'Dashboard', 'ecomm-reels' ),
            'manage_options',
            'my-reels',
            [ $this, 'ecommreels_story_list_page' ]
        );

        add_submenu_page(
            'my-reels',
            __( 'Add New Reel', 'ecomm-reels' ),
            __( 'Add New Reel', 'ecomm-reels' ),
            'manage_options',
            'my-reels-add-new',
            [ $this, 'ecommreels_add_new_reel_page' ]
        );

        add_submenu_page(
            'my-reels',
            __( 'Settings', 'ecomm-reels' ),
            __( 'Settings', 'ecomm-reels' ),
            'manage_options',
            'ecomm-reels-settings',
            [ $this, 'ecommreels_settings_page' ]
        );
    }

    /**
     * Displays the story list page.
     */
    public function ecommreels_story_list_page() {
        $is_stats = isset( $_GET['stats'] );
        $story_id = isset( $_GET['story'] ) ? intval( $_GET['story'] ) : null;
        $action = isset( $_GET['action'] ) ? sanitize_text_field( wp_unslash( $_GET['action'] ) ) : null;

        if ( $action === 'create' ) {
            if ( !isset( $_GET['_wpnonce'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'ecommreels_action' ) ) {
                wp_die( esc_html__( 'You are not allowed to access this page.', 'ecomm-reels' ), '', [ 'back_link' => true ] );
            }
        }

        if ( $is_stats) {
            echo '<div id="ecommreels-admin-story-stats"></div>';
        } elseif ( $story_id ) {
            echo '<div id="ecommreels-admin-single-story"></div>';
        } elseif ( $action === 'create' ) {
            echo '<div id="ecommreels-create-story"></div>';
        } else {
            echo '<div id="ecommreels-admin-story-list"></div>';
        }
    }

    /**
     * Displays the Add New Reel page.
     */
    public function ecommreels_add_new_reel_page() {

        echo '<div id="ecommreels-create-story"></div>';
    }

    /**
     * Enqueues admin scripts and styles.
     */
    public function ecommreels_admin_enqueue_scripts() {
        $current_screen = get_current_screen();
        if ( $current_screen && strpos( $current_screen->base, 'my-reels' ) === false ) {
            return;
        }

        wp_enqueue_media();
        wp_enqueue_script(
            'ecommreels-ecomm-reels-build-script',
            ECOMMREELS_ASSETS . 'build/index.js',
            [ 'react', 'react-jsx-runtime', 'wp-dom-ready', 'wp-element' ],
            ECOMMREELS_VERSION,
            true
        );

        wp_localize_script(
            'ecommreels-ecomm-reels-build-script',
            'ecommreelsInfo',
            [
                'url'               => esc_url_raw( rest_url() ),
                'nonce'             => wp_create_nonce( 'wp_rest' ),
                'createStoryNonce'  => wp_create_nonce( 'ecommreels_action' ),
                'currentStoryUrl'   => home_url( '/wp-admin/admin.php?page=my-reels&story=' ),
            ]
        );

        $enqueue_style_name = is_rtl() ? 'ecommreels-ecomm-reels-build-style-rtl' : 'ecommreels-ecomm-reels-build-style';
        $enqueue_style_path = is_rtl() ? 'build/index-rtl.css' : 'build/index.css';

        wp_enqueue_style( $enqueue_style_name, ECOMMREELS_ASSETS . $enqueue_style_path, [], ECOMMREELS_VERSION, 'all' );
        wp_enqueue_style( 'ecommreels-tailwind', ECOMMREELS_ASSETS . 'build/tailwind.css', [], ECOMMREELS_VERSION, 'all' );
    }

    /**
     * Displays the settings page.
     */
    public function ecommreels_settings_page() {
        if ( isset( $_POST['ecommreels_settings_save'] ) && check_admin_referer( 'ecommreels_save_settings' ) ) {
            $rate_limit = isset( $_POST['ecommreels_rate_limit'] ) ? max( 1, intval( sanitize_text_field( wp_unslash( $_POST['ecommreels_rate_limit'] ) ) ) ) : 1;
            $time_limit = isset( $_POST['ecommreels_time_limit'] ) ? max( 1, intval( sanitize_text_field( wp_unslash( $_POST['ecommreels_time_limit'] ) ) ) ) : 1440;

            update_option( 'ecommreels_rate_limit', $rate_limit );
            update_option( 'ecommreels_time_limit', $time_limit );

            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'ecomm-reels' ) . '</p></div>';
        }

        $rate_limit = get_option( 'ecommreels_rate_limit', 2 );
        $time_limit = get_option( 'ecommreels_time_limit', 1440 );

        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'EcommReels Settings', 'ecomm-reels' ); ?></h1>
            <?php
                settings_errors( 'ecommreels_settings' );
            ?>
            <form method="post" action="">
                <?php wp_nonce_field( 'ecommreels_save_settings' ); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="ecommreels_rate_limit"><?php esc_html_e( 'Rate Limit', 'ecomm-reels' ); ?></label>
                        </th>
                        <td>
                            <input type="number" id="ecommreels_rate_limit" name="ecommreels_rate_limit" value="<?php echo esc_attr( $rate_limit ); ?>" class="small-text" min="1" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="ecommreels_time_limit"><?php esc_html_e( 'Time Limit (minutes)', 'ecomm-reels' ); ?></label>
                        </th>
                        <td>
                            <input type="number" id="ecommreels_time_limit" name="ecommreels_time_limit" value="<?php echo esc_attr( $time_limit ); ?>" class="small-text" min="1" />
                        </td>
                    </tr>
                </table>
                <p class="submit">
                    <input type="submit" name="ecommreels_settings_save" class="button-primary" value="<?php esc_html_e( 'Save Settings', 'ecomm-reels' ); ?>" />
                </p>
            </form>
        </div>
        <?php
    }

    /**
     * Renders the shortcode.
     *
     * @param array $atts Shortcode attributes.
     * @return string HTML output.
     */
    public function ecommreels_shortcode( $atts ) {
        $atts = shortcode_atts( [ 'id' => '' ], $atts, 'ecommreels-reel' );
        $id = intval( $atts['id'] );

        if ( $id <= 0 ) {
            return '<p>' . esc_html__( 'Invalid reel ID.', 'ecomm-reels' ) . '</p>';
        }
        
        return '<div class="ecommreels-short-code" id="ecommreels-short-code-' . esc_attr( $id ) . '" data-id="' . esc_attr( $id ) . '"></div>';
    }
}

new Ecommreels_Story_Admin();

?>