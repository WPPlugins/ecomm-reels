<?php

namespace ReelsWP\Product_Reels;

use ReelsWP\domain\repositories\StoriesRepo;

defined('ABSPATH') || exit;

/**
 * Builds the row and gallery-item markup for product-page reels.
 */
class Renderer
{
    const MAX_REELS = 8;

    /**
     * Hydrated stories fetched on this request, keyed by ID list.
     *
     * @var array<string, array>
     */
    protected static $stories = [];

    public static function flush(): void
    {
        self::$stories = [];
    }

    public static function enqueue_assets(): void
    {
        wp_enqueue_style(
            'reelswp-product-reels',
            ECOMMREELS_ASSETS . 'assets/public/css/product-reels.css',
            [],
            WP_REELS_VER
        );

        if (wp_script_is('ecommreels-ecomm-reels-build-script', 'registered')) {
            wp_enqueue_script('ecommreels-ecomm-reels-build-script');
        }
    }

    /**
     * Render a row of reel thumbnails for a product.
     */
    public static function row(int $product_id, string $context, string $playback, bool $relocate = false, bool $fallback = false): string
    {
        $stories = self::get_stories($product_id, $context);

        if (empty($stories)) {
            return '';
        }

        self::enqueue_assets();

        $classes = 'ecommreels-short-code reelswp-group-short-code reelswp-reel-short-code reelswp-portal-root reelswp-product-reels  reelswp-product-reels--row reelswp-product-reels--' . sanitize_html_class($context);
        if ($relocate) {
            $classes .= ' reelswp-product-reels--relocate';
        }
        if ($fallback) {
            $classes .= ' reelswp-product-reels--fallback';
        }

        return sprintf(
            '<div class="%1$s" id="%2$s" data-product-id="%3$d" data-context="%4$s" data-playback="%5$s" data-relocate="%6$s" data-fallback="%7$s" data-stories="%8$s"></div>',
            esc_attr($classes),
            esc_attr(uniqid('reelswp-product-reels-')),
            absint($product_id),
            esc_attr($context),
            esc_attr($playback),
            $relocate ? '1' : '0',
            $fallback ? '1' : '0',
            esc_attr(wp_json_encode($stories))
        );
    }

    /**
     * Render a WooCommerce gallery item for the product's first reel.
     */
    public static function gallery_item(int $product_id, int $featured_id, string $playback): string
    {
        $stories = self::get_stories($product_id, Options::IN_GALLERY);

        if (empty($stories)) {
            return '';
        }

        self::enqueue_assets();

        $first  = $stories[0];
        $poster = !empty($first['thumbnail']) ? (string) $first['thumbnail'] : '';
        $title  = !empty($first['title']) ? (string) $first['title'] : sprintf(__('Reel #%d', 'ecomm-reels'), (int) ($first['id'] ?? 0));
        $alt    = sprintf(
            /* translators: %s: reel title. */
            __('Reel: %s', 'ecomm-reels'),
            wp_strip_all_tags($title)
        );
        $ratio = self::image_ratio($featured_id);

        $poster_html = sprintf(
            '<img class="reelswp-gallery-reel__poster" src="%1$s" alt="%2$s" data-large_image="%1$s" data-large_image_width="1080" data-large_image_height="1920" decoding="async" />',
            esc_url($poster),
            esc_attr($alt)
        );

        $mount_html = sprintf(
            '<div class="reelswp-product-reels reelswp-product-reels--gallery" id="%1$s" data-product-id="%2$d" data-context="%3$s" data-playback="%4$s" data-stories="%5$s"></div>',
            esc_attr(uniqid('reelswp-product-reels-')),
            absint($product_id),
            esc_attr(Options::IN_GALLERY),
            esc_attr($playback),
            esc_attr(wp_json_encode($stories))
        );

        return sprintf(
            '<div class="woocommerce-product-gallery__image reelswp-gallery-reel" data-thumb="%1$s" data-thumb-alt="%2$s" style="%3$s">%4$s%5$s</div>',
            esc_url($poster),
            esc_attr($alt),
            esc_attr('--reelswp-gallery-ratio:' . $ratio),
            $poster_html,
            $mount_html
        );
    }

    /**
     * Fetch hydrated stories for the product in display order.
     *
     * @return array<int, array>
     */
    protected static function get_stories(int $product_id, string $context): array
    {
        $ids = Reel_Lookup::reel_ids($product_id);
        $max = (int) apply_filters('reelswp_product_reels_max', self::MAX_REELS, absint($product_id), $context);

        if ($max > 0) {
            $ids = array_slice($ids, 0, $max);
        }

        if (empty($ids)) {
            return [];
        }

        $key = $product_id . ':' . implode(',', $ids);
        if (!isset(self::$stories[$key])) {
            $repo    = new StoriesRepo();
            $fetched = [];
            foreach ($ids as $id) {
                $story = $repo->get_by_id((int) $id, true);
                if (is_array($story) && !empty($story['files'])) {
                    $story['links'] = self::product_links($story['links'] ?? [], $product_id);
                    $fetched[]      = $story;
                }
            }
            self::$stories[$key] = $fetched;
        }

        return self::$stories[$key];
    }

    /**
     * Keep the current product's link first and drop other products' links.
     *
     * A reel can be tagged with several products. Its player should link to
     * the product whose page is being viewed, not whichever link was saved first.
     *
     * @param mixed $links      Decoded story links.
     * @param int   $product_id Product shown on this page.
     * @return array
     */
    protected static function product_links($links, int $product_id): array
    {
        if (!is_array($links)) {
            return [];
        }

        $match  = null;
        $custom = [];

        foreach ($links as $link) {
            if (!is_array($link)) {
                continue;
            }

            if ('product' === ($link['btn_type'] ?? '')) {
                if (null === $match && (int) ($link['product_id'] ?? 0) === $product_id) {
                    $match = $link;
                }
                continue;
            }

            $custom[] = $link;
        }

        if (null !== $match) {
            return array_merge([$match], $custom);
        }

        $first = reset($links);

        return $first ? [$first] : [];
    }

    protected static function image_ratio(int $attachment_id): string
    {
        if ($attachment_id) {
            $meta = wp_get_attachment_metadata($attachment_id);
            if (!empty($meta['width']) && !empty($meta['height'])) {
                return sprintf('%d / %d', (int) $meta['width'], (int) $meta['height']);
            }
        }

        return '1 / 1';
    }
}
