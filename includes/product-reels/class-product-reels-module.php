<?php

namespace ReelsWP\Product_Reels;

use ReelsWP\Product_Reels\Product_Editor\Product_Editor_Module;

defined('ABSPATH') || exit;

$base = __DIR__ . '/';

require_once $base . 'class-options.php';
require_once $base . 'class-display.php';
require_once $base . 'class-reel-lookup.php';
require_once $base . 'class-product-meta.php';
require_once $base . 'class-product-metabox.php';
require_once $base . 'class-products-list.php';
require_once $base . 'class-renderer.php';
require_once $base . 'class-placement.php';
require_once $base . 'product-editor/class-product-editor-module.php';
require_once $base . 'product-editor/class-template.php';
require_once $base . 'product-editor/class-editor-block.php';
require_once $base . 'product-editor/class-reels-route.php';

/**
 * Bootstraps the Product Reels module when WooCommerce is active.
 */
class Product_Reels_Module
{
    public static function init(): void
    {
        add_action('plugins_loaded', [self::class, 'boot'], 20);
    }

    public static function boot(): void
    {
        if (!class_exists('WooCommerce')) {
            return;
        }

        new Product_Meta();

        if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST)) {
            new Product_Editor_Module();
        }

        if (is_admin()) {
            new Product_Metabox();
            new Products_List();
        } else {
            new Placement();
        }
    }
}

Product_Reels_Module::init();
