<?php
/*
 * Plugin Name:       EcommReels - Upload UGC & Shoppable Videos Reels
 * Description:       Add user-generated videos or images to your website to give customers a better look at products and shop directly from the videos or images.
 * Version:           1.1.3
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Debuggers Studio
 * Author URI:        https://debuggersstudio.com/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ecomm-reels
 * Domain Path:       /languages
*/

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

 global $wpdb;
 define( 'ECOMMREELS_ASSETS', plugins_url( '/', __FILE__ ) );
 define( 'ECOMMREELS_PATH', plugin_dir_path( __FILE__ ) );
 define( 'ECOMMREELS_FILE_PRFIX', 'class-' );
 define( 'ECOMMREELS_VERSION', value: '1.1.3' );
 require_once ECOMMREELS_PATH . 'includes/' . ECOMMREELS_FILE_PRFIX . 'main.php';

?>