<?php

namespace ReelsWP\Product_Reels\Product_Editor;

use ReelsWP\Product_Reels\Display;
use ReelsWP\Product_Reels\Options;

defined('ABSPATH') || exit;

/**
 * Adds the "ReelsWP Reels" section to the WooCommerce block product editor template.
 */
class Template
{
    const SECTION_ID  = 'reelswp-product-reels-section';
    const BLOCK_ID    = 'reelswp-product-reels';
    const AFTER_BLOCK = 'product-images-section';

    public function __construct()
    {
        add_action('woocommerce_block_template_area_product-form_after_add_block_' . self::AFTER_BLOCK, [$this, 'add_section']);
    }

    public function add_section($images_section): void
    {
        if (!is_object($images_section) || !method_exists($images_section, 'get_parent')) {
            return;
        }

        $group = $images_section->get_parent();

        if (!$group instanceof \Automattic\WooCommerce\Admin\Features\ProductBlockEditor\ProductTemplates\GroupInterface || $group->get_block(self::SECTION_ID)) {
            return;
        }

        $section = $group->add_section([
            'id'         => self::SECTION_ID,
            'order'      => $images_section->get_order() + 5,
            'attributes' => [
                'title'       => __('ReelsWP Reels', 'ecomm-reels'),
                'description' => __('Choose whether and where this product’s reels show on its page, and which ones in what order.', 'ecomm-reels'),
            ],
        ]);

        $section->add_block([
            'id'         => self::BLOCK_ID,
            'blockName'  => Editor_Block::NAME,
            'order'      => 10,
            'attributes' => [
                'reelsUrl'      => admin_url('admin.php?page=reels-wp-groups#/?view=all-reels'),
                'settingsUrl'   => Display::settings_url(),
                'displayFields' => Display::fields(Options::get()),
            ],
        ]);
    }
}
