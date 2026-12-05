<?php

namespace ReelsWP\Product_Reels\Product_Editor;

defined('ABSPATH') || exit;

/**
 * Registers the "ReelsWP Reels" product editor block.
 */
class Editor_Block
{
    const NAME  = 'reelswp/product-editor-reels';
    const STYLE = 'reelswp-product-editor-reels';

    public function __construct()
    {
        add_action('init', [$this, 'register'], 20);
    }

    public function register(): void
    {
        $dir = ECOMMREELS_PATH . 'build/product-editor';

        if (!is_admin() || !Product_Editor_Module::is_active() || !file_exists($dir . '/block.json')) {
            return;
        }

        wp_register_style(
            self::STYLE,
            ECOMMREELS_ASSETS . 'assets/admin/css/product-editor-reels.css',
            [],
            WP_REELS_VER
        );

        $handle = $this->register_script($dir);

        $block = \Automattic\WooCommerce\Admin\Features\ProductBlockEditor\BlockRegistry::get_instance()->register_block_type_from_metadata($dir);

        if ($block && $handle) {
            wp_set_script_translations($handle, 'ecomm-reels', ECOMMREELS_PATH . 'languages');
        }
    }

    protected function register_script(string $dir): string
    {
        if (!function_exists('generate_block_asset_handle') || !file_exists($dir . '/product-editor.min.js')) {
            return '';
        }

        $handle = generate_block_asset_handle(self::NAME, 'editorScript');

        wp_register_script(
            $handle,
            ECOMMREELS_ASSETS . 'build/product-editor/product-editor.min.js',
            [
                'react',
                'react-dom',
                'wp-element',
                'wp-i18n',
                'wp-blocks',
                'wp-block-editor',
                'wp-components',
                'wp-core-data',
                'wp-data',
                'wp-api-fetch',
            ],
            WP_REELS_VER,
            true
        );

        return wp_script_is($handle, 'registered') ? $handle : '';
    }
}
