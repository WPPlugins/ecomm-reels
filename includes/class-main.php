<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 *	Main class
 */

class Ecommreels_Main
{
    public function __construct()
    {
        // $this->ecommreels_load_plugin_textdomain();
        $this->ecommreels_load_file_dependecies();
    }

    // public function ecommreels_load_plugin_textdomain()
    // {
    //     load_plugin_textdomain( 'ecomm-reels', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
    // }

    public function ecommreels_load_file_dependecies()
    {
        $files = [
            'admin/' . ECOMMREELS_FILE_PREFIX . 'reel-admin.php',
            'public/' . ECOMMREELS_FILE_PREFIX . 'reel-public.php',
            'api/' . ECOMMREELS_FILE_PREFIX . 'reels-info.php',
            'api/' . ECOMMREELS_FILE_PREFIX . 'single-reel-info.php',
            'api/' . ECOMMREELS_FILE_PREFIX . 'create-reel.php',
            'api/' . ECOMMREELS_FILE_PREFIX . 'delete-reel.php',
            'api/' . ECOMMREELS_FILE_PREFIX . 'store-clicks.php',
            'api/' . ECOMMREELS_FILE_PREFIX . 'reel-views.php',
        ];

        foreach ($files as $file) {
            $path = ECOMMREELS_PATH . $file;
            if (file_exists($path)) {
                require_once $path;
            }
        }
    }
}

new Ecommreels_Main();
