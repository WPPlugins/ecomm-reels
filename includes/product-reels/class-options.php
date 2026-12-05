<?php

namespace ReelsWP\Product_Reels;

use ReelsWP\domain\repositories\SettingsRepo;

defined('ABSPATH') || exit;

/**
 * Keys, defaults, labels, and sanitization for global product-page reel settings.
 */
class Options
{
    const BELOW_GALLERY     = 'below_gallery';
    const BELOW_ADD_TO_CART = 'below_add_to_cart';
    const IN_GALLERY        = 'in_gallery';

    const PLAYBACK_AUTOPLAY = 'autoplay';
    const PLAYBACK_TAP      = 'tap';

    /**
     * Default values stored inside ecomm_reels_settings.
     *
     * @return array{product_reels_enabled:int, product_reels_position:string, product_reels_playback:string}
     */
    public static function defaults(): array
    {
        return [
            'product_reels_enabled'  => 0,
            'product_reels_position' => self::BELOW_ADD_TO_CART,
            'product_reels_playback' => self::PLAYBACK_AUTOPLAY,
        ];
    }

    /**
     * Read current global product-page reel settings merged with defaults.
     *
     * @return array{product_reels_enabled:int, product_reels_position:string, product_reels_playback:string}
     */
    public static function get(): array
    {
        $stored   = SettingsRepo::get_settings();
        $stored   = is_array($stored) ? $stored : [];
        $defaults = self::defaults();

        return [
            'product_reels_enabled'  => self::sanitize('product_reels_enabled', $stored['product_reels_enabled'] ?? $defaults['product_reels_enabled']),
            'product_reels_position' => self::sanitize('product_reels_position', $stored['product_reels_position'] ?? $defaults['product_reels_position']),
            'product_reels_playback' => self::sanitize('product_reels_playback', $stored['product_reels_playback'] ?? $defaults['product_reels_playback']),
        ];
    }

    /**
     * Position labels for Settings and Product Editor controls.
     *
     * @return array<string, string>
     */
    public static function position_labels(): array
    {
        return [
            self::BELOW_GALLERY     => __('Under the product images', 'ecomm-reels'),
            self::BELOW_ADD_TO_CART => __('Under the Add to cart button', 'ecomm-reels'),
            // self::IN_GALLERY        => __('Inside the product images', 'ecomm-reels'),
        ];
    }

    /**
     * Playback labels for Settings and Product Editor controls.
     *
     * @return array<string, string>
     */
    public static function playback_labels(): array
    {
        return [
            self::PLAYBACK_AUTOPLAY => __('Autoplay', 'ecomm-reels'),
            self::PLAYBACK_TAP      => __('Tap to play', 'ecomm-reels'),
        ];
    }

    /**
     * Sanitize one product-page reel setting.
     *
     * @param string $key   Setting key.
     * @param mixed  $value Raw value.
     * @return mixed
     */
    public static function sanitize(string $key, $value)
    {
        $defaults = self::defaults();

        switch ($key) {
            case 'product_reels_enabled':
                return rest_sanitize_boolean($value) ? 1 : 0;

            case 'product_reels_position':
                return in_array($value, [self::BELOW_GALLERY, self::BELOW_ADD_TO_CART, self::IN_GALLERY], true)
                    ? $value
                    : $defaults[$key];

            case 'product_reels_playback':
                return in_array($value, [self::PLAYBACK_AUTOPLAY, self::PLAYBACK_TAP], true)
                    ? $value
                    : $defaults[$key];
        }

        return $value;
    }
}
