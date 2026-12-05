<?php

namespace ReelsWP\Product_Reels\Product_Editor;

defined('ABSPATH') || exit;

/**
 * Boots the "ReelsWP Reels" section, block, and REST route in the WooCommerce block product editor.
 */
class Product_Editor_Module
{
    const FEATURE = 'product_block_editor';

    public function __construct()
    {
        new Template();
        new Editor_Block();
        new Reels_Route();
    }

    /**
     * Whether WooCommerce has the block product editor APIs and the feature is enabled.
     *
     * @return bool
     */
    public static function is_active(): bool
    {
        $util     = '\Automattic\WooCommerce\Utilities\FeaturesUtil';
        $registry = '\Automattic\WooCommerce\Admin\Features\ProductBlockEditor\BlockRegistry';

        if (!class_exists($util) || !class_exists($registry) || !method_exists($registry, 'register_block_type_from_metadata')) {
            return false;
        }

        return (bool) call_user_func([$util, 'feature_is_enabled'], self::FEATURE);
    }
}
