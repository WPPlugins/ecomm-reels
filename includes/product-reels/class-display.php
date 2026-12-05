<?php

namespace ReelsWP\Product_Reels;

defined('ABSPATH') || exit;

/**
 * Per-product display choices for product page reels.
 */
class Display
{
    const META_KEY = '_reelswp_product_reels_display';

    const USE_DEFAULT = 'default';
    const SHOW        = 'show';
    const HIDE        = 'hide';

    const GROUP_MAIN = 'main';
    const GROUP_MORE = 'more';

    /**
     * Allowed values per choice; the first one is the default.
     *
     * @return array<string, string[]>
     */
    public static function allowed(): array
    {
        return [
            'show'     => [self::USE_DEFAULT, self::SHOW, self::HIDE],
            'position' => [self::USE_DEFAULT, Options::BELOW_GALLERY, Options::BELOW_ADD_TO_CART, /* Options::IN_GALLERY */],
            'playback' => [self::USE_DEFAULT, Options::PLAYBACK_AUTOPLAY, Options::PLAYBACK_TAP],
        ];
    }

    /**
     * Every choice set to "default".
     *
     * @return array{show:string, position:string, playback:string}
     */
    public static function defaults(): array
    {
        return array_map(
            static function ($values) {
                return $values[0];
            },
            self::allowed()
        );
    }

    /**
     * Sanitize raw display choices; unknown values become "default".
     *
     * @param mixed $raw Raw value.
     * @return array{show:string, position:string, playback:string}
     */
    public static function sanitize($raw): array
    {
        $raw   = is_array($raw) ? $raw : [];
        $clean = [];

        foreach (self::allowed() as $key => $values) {
            $value       = isset($raw[$key]) && is_scalar($raw[$key]) ? sanitize_key((string) $raw[$key]) : '';
            $clean[$key] = in_array($value, $values, true) ? $value : $values[0];
        }

        return $clean;
    }

    /**
     * Whether every choice follows the store setting.
     *
     * @param array $clean Clean choices.
     * @return bool
     */
    public static function is_default(array $clean): bool
    {
        return self::defaults() === self::sanitize($clean);
    }

    /**
     * The product's stored choices, sanitized.
     *
     * @param int $product_id Product ID.
     * @return array{show:string, position:string, playback:string}
     */
    public static function stored(int $product_id): array
    {
        return self::sanitize(get_post_meta(absint($product_id), self::META_KEY, true));
    }

    /**
     * The product's display choices.
     *
     * @param int $product_id Product ID.
     * @return array{show:string, position:string, playback:string}
     */
    public static function get(int $product_id): array
    {
        return self::stored($product_id);
    }

    /**
     * Save the product's choices; all "default" deletes the meta.
     *
     * @param int   $product_id Product ID.
     * @param mixed $raw        Raw choices.
     * @return array{show:string, position:string, playback:string}
     */
    public static function save(int $product_id, $raw): array
    {
        $product_id = absint($product_id);
        $clean      = self::sanitize($raw);

        if (self::is_default($clean)) {
            delete_post_meta($product_id, self::META_KEY);
        } else {
            update_post_meta($product_id, self::META_KEY, $clean);
        }

        return $clean;
    }

    /**
     * Save only the Show choice, preserving position and playback (used by Quick/Bulk Edit).
     *
     * @param int    $product_id Product ID.
     * @param string $show       default, show, or hide.
     * @return array{show:string, position:string, playback:string}
     */
    public static function save_show(int $product_id, string $show): array
    {
        return self::save(
            $product_id,
            array_merge(self::stored($product_id), ['show' => $show])
        );
    }

    /**
     * Settings that apply on this product's page: product choice or store default.
     *
     * @param int   $product_id Product ID.
     * @param array $site       Store settings from Options::get().
     * @return array{enabled:bool, position:string, playback:string}
     */
    public static function resolve(int $product_id, array $site): array
    {
        $site     = array_merge(Options::defaults(), $site);
        $override = self::get($product_id);
        $enabled  = !empty($site['product_reels_enabled']);

        if (self::USE_DEFAULT !== $override['show']) {
            $enabled = self::SHOW === $override['show'];
        }

        $resolved = [
            'enabled'  => $enabled,
            'position' => self::USE_DEFAULT === $override['position'] ? $site['product_reels_position'] : $override['position'],
            'playback' => self::USE_DEFAULT === $override['playback'] ? $site['product_reels_playback'] : $override['playback'],
        ];

        $resolved = apply_filters('reelswp_product_reels_display', $resolved, absint($product_id), $override, $site);
        $resolved = is_array($resolved) ? $resolved : [];

        return [
            'enabled'  => !empty($resolved['enabled']),
            'position' => Options::sanitize('product_reels_position', $resolved['position'] ?? ''),
            'playback' => Options::sanitize('product_reels_playback', $resolved['playback'] ?? ''),
        ];
    }

    /**
     * URL to Ecomm Reels Settings where store defaults live.
     *
     * @return string
     */
    public static function settings_url(): string
    {
        return admin_url('admin.php?page=reels-wp-groups#/?view=settings');
    }

    /**
     * Labels, options, and group of each Display select, for classic and block product editors.
     *
     * @param array $site Store settings from Options::get().
     * @return array<int, array{key:string, label:string, group:string, options:array<int, array{value:string, label:string}>}>
     */
    public static function fields(array $site): array
    {
        $site      = array_merge(Options::defaults(), $site);
        $positions = Options::position_labels();
        $playbacks = Options::playback_labels();
        $shown     = !empty($site['product_reels_enabled']) ? __('Shown', 'ecomm-reels') : __('Hidden', 'ecomm-reels');

        return [
            [
                'key'     => 'show',
                'label'   => __('Show on this product', 'ecomm-reels'),
                'group'   => self::GROUP_MAIN,
                'options' => [
                    [
                        'value' => self::USE_DEFAULT,
                        'label' => self::default_label($shown),
                    ],
                    [
                        'value' => self::SHOW,
                        'label' => __('Show', 'ecomm-reels'),
                    ],
                    [
                        'value' => self::HIDE,
                        'label' => __('Hide', 'ecomm-reels'),
                    ],
                ],
            ],
            [
                'key'     => 'position',
                'label'   => __('Position', 'ecomm-reels'),
                'group'   => self::GROUP_MORE,
                'options' => self::options_with_default($positions, (string) $site['product_reels_position']),
            ],
            [
                'key'     => 'playback',
                'label'   => __('Playback', 'ecomm-reels'),
                'group'   => self::GROUP_MORE,
                'options' => self::options_with_default($playbacks, (string) $site['product_reels_playback']),
            ],
        ];
    }

    /**
     * "Store default (...)" label naming what the product gets.
     *
     * @param string $current Label of the store value.
     * @return string
     */
    protected static function default_label(string $current): string
    {
        /* translators: %s: the store setting this product gets, for example "Shown" or "Under the Add to cart button". */
        return sprintf(__('Store default (%s)', 'ecomm-reels'), $current);
    }

    /**
     * A "Store default (...)" option followed by every value.
     *
     * @param array<string, string> $labels  Value => label.
     * @param string                $current Store value.
     * @return array<int, array{value:string, label:string}>
     */
    protected static function options_with_default(array $labels, string $current): array
    {
        $options = [
            [
                'value' => self::USE_DEFAULT,
                'label' => self::default_label($labels[$current] ?? (string) reset($labels)),
            ],
        ];

        foreach ($labels as $value => $label) {
            $options[] = [
                'value' => (string) $value,
                'label' => $label,
            ];
        }

        return $options;
    }
}
