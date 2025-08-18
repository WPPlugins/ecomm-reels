<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Story Public
*/
class Ecommreels_Story_Public {
    public function __construct() {
        add_action( 'wp_enqueue_scripts', array( $this, 'ecommreels_admin_enqueue_scripts' ) );
    }

    public function ecommreels_admin_enqueue_scripts() {
        if ( is_singular() || is_page() || is_archive() ) {
            global $post;
            
            if ( isset( $post->post_content ) && has_shortcode( $post->post_content, 'ecommreels-reel' ) ) {
                // Enqueue the main script
                wp_enqueue_script(
                    'ecommreels-ecomm-reels-build-script',
                    ECOMMREELS_ASSETS . 'build/index.js',
                    ['react', 'react-jsx-runtime', 'wp-dom-ready', 'wp-element'],
                    ECOMMREELS_VERSION,
                    true
                );

                // Pass data to the script
                wp_localize_script(
                    'ecommreels-ecomm-reels-build-script',
                    'ecommreelsInfo',
                    array( 'url' => esc_url_raw( rest_url() ) )
                );

                // Determine style based on text direction
                $enqueue_style_name = is_rtl() ? 'ecommreels-ecomm-reels-build-style-rtl' : 'ecommreels-ecomm-reels-build-style';
                $enqueue_style_path = is_rtl() ? 'build/index-rtl.css' : 'build/index.css';

                // Enqueue styles
                wp_enqueue_style( $enqueue_style_name, ECOMMREELS_ASSETS . $enqueue_style_path, [], ECOMMREELS_VERSION, 'all' );
                wp_enqueue_style( 'ecommreels-tailwind', ECOMMREELS_ASSETS . 'build/tailwind.css', [], ECOMMREELS_VERSION, 'all' );
            }
        }
    }
}

new Ecommreels_Story_Public();
?>
