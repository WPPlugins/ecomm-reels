<?php
// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery

namespace ReelsWP\Product_Reels;

defined('ABSPATH') || exit;

/**
 * Product-to-reel lookup and per-product selection/order override.
 */
class Reel_Lookup
{
    const META_KEY = '_reelswp_product_reels';

    const MODE_AUTO   = 'auto';
    const MODE_CUSTOM = 'custom';

    /**
     * Per-request cache of resolved reel IDs, keyed by product ID.
     *
     * @var array<int, int[]>
     */
    protected static $cache = [];

    /**
     * Ordered IDs of usable reels linked to a product.
     *
     * @param int $product_id Product ID.
     * @return int[]
     */
    public static function reel_ids(int $product_id): array
    {
        $product_id = absint($product_id);
        if (!$product_id) {
            return [];
        }

        if (isset(self::$cache[$product_id])) {
            return self::$cache[$product_id];
        }

        $linked   = self::linked_ids($product_id, true);
        $override = self::get_override($product_id);

        if (self::MODE_CUSTOM === $override['mode']) {
            $ids = array_values(array_intersect($override['ids'], $linked));
        } else {
            $ids = $linked;
        }

        $ids = array_values(array_filter(array_map('absint', (array) apply_filters('reelswp_product_reel_ids', $ids, $product_id))));

        self::$cache[$product_id] = $ids;

        return $ids;
    }

    /**
     * IDs of reels linked to a product, newest first (story ID DESC).
     *
     * @param int  $product_id  Product ID.
     * @param bool $usable_only Only stories with at least one media file.
     * @return int[]
     */
    public static function linked_ids(int $product_id, bool $usable_only = false): array
    {
        return array_map(
            'intval',
            wp_list_pluck(self::linked_reels($product_id, $usable_only), 'id')
        );
    }

    /**
     * Reels (stories) whose links JSON contains a product link for the given product ID, newest first.
     *
     * @param int  $product_id  Product ID.
     * @param bool $usable_only Only include stories that have at least one file in reels_files.
     * @return object[] Objects with id, title, thumbnail, has_file, file_url, mime_type.
     */
    public static function linked_reels(int $product_id, bool $usable_only = false): array
    {
        global $wpdb;

        $product_id = absint($product_id);
        if (!$product_id) {
            return [];
        }

        $stories_table = $wpdb->prefix . 'reels_stories';
        $files_table   = $wpdb->prefix . 'reels_files';
        $id_like       = '%' . $wpdb->esc_like((string) $product_id) . '%';

        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT s.id, s.title, s.thumbnail, s.links,
                        (SELECT f.url FROM {$files_table} f WHERE f.story_id = s.id ORDER BY f.id ASC LIMIT 1) AS file_url,
                        (SELECT f.mime_type FROM {$files_table} f WHERE f.story_id = s.id ORDER BY f.id ASC LIMIT 1) AS mime_type
                 FROM {$stories_table} s
                 WHERE s.links IS NOT NULL AND s.links <> '' AND s.links LIKE %s
                 ORDER BY s.id DESC",
                $id_like
            )
        );

        if (!is_array($rows)) {
            return [];
        }

        $matched = [];
        foreach ($rows as $row) {
            if (!self::links_contain_product($row->links ?? '', $product_id)) {
                continue;
            }

            $has_file = !empty($row->file_url);
            if ($usable_only && !$has_file) {
                continue;
            }

            $matched[] = (object) [
                'id'        => (int) $row->id,
                'title'     => (string) ($row->title ?? ''),
                'thumbnail' => (string) ($row->thumbnail ?? ''),
                'has_file'  => $has_file,
                'file_url'  => (string) ($row->file_url ?? ''),
                'mime_type' => (string) ($row->mime_type ?? ''),
            ];
        }

        return $matched;
    }

    /**
     * Strictly check whether a story's links JSON references the given product ID.
     *
     * @param string $links_json Raw JSON string from reels_stories.links.
     * @param int    $product_id Product ID.
     * @return bool
     */
    protected static function links_contain_product(string $links_json, int $product_id): bool
    {
        if ($links_json === '') {
            return false;
        }

        $decoded = json_decode($links_json, true);
        if (!is_array($decoded)) {
            return false;
        }

        foreach ($decoded as $link) {
            if (!is_array($link)) {
                continue;
            }
            $btn_type   = isset($link['btn_type']) ? (string) $link['btn_type'] : '';
            $link_prod  = isset($link['product_id']) ? (int) $link['product_id'] : 0;
            if ('product' === $btn_type && $link_prod === $product_id) {
                return true;
            }
        }

        return false;
    }

    /**
     * Read the per-product override.
     *
     * @param int $product_id Product ID.
     * @return array{mode:string, ids:int[]}
     */
    public static function get_override(int $product_id): array
    {
        return self::sanitize_override(get_post_meta(absint($product_id), self::META_KEY, true));
    }

    /**
     * Save the per-product override; auto mode deletes the meta.
     *
     * @param int   $product_id Product ID.
     * @param mixed $override   Raw override value.
     * @return void
     */
    public static function save_override(int $product_id, $override): void
    {
        $product_id = absint($product_id);
        $clean      = self::sanitize_override($override);

        if (self::MODE_AUTO === $clean['mode']) {
            delete_post_meta($product_id, self::META_KEY);
        } else {
            update_post_meta($product_id, self::META_KEY, $clean);
        }

        unset(self::$cache[$product_id]);

        do_action('reelswp_product_reels_saved', $product_id, $clean);
    }

    /**
     * Clean a raw override for one product: known mode, and only IDs linked to that product.
     *
     * @param int   $product_id Product ID.
     * @param mixed $override   Raw value.
     * @return array{mode:string, ids:int[]}
     */
    public static function clean_for_product(int $product_id, $override): array
    {
        $clean = self::sanitize_override($override);

        if ($clean['ids']) {
            $linked       = self::linked_ids($product_id);
            $clean['ids'] = array_values(array_intersect($clean['ids'], $linked));
        }

        return $clean;
    }

    /**
     * Clean a raw override into a known mode and unique positive IDs.
     *
     * @param mixed $override Raw value.
     * @return array{mode:string, ids:int[]}
     */
    public static function sanitize_override($override): array
    {
        $override = is_array($override) ? $override : [];
        $mode     = isset($override['mode']) && is_scalar($override['mode']) ? sanitize_key((string) $override['mode']) : self::MODE_AUTO;

        if (!in_array($mode, [self::MODE_AUTO, self::MODE_CUSTOM], true)) {
            $mode = self::MODE_AUTO;
        }

        $ids = isset($override['ids']) ? (array) $override['ids'] : [];
        $ids = array_values(array_unique(array_filter(array_map('absint', $ids))));

        return [
            'mode' => $mode,
            'ids'  => self::MODE_CUSTOM === $mode ? $ids : [],
        ];
    }

    /**
     * Drop the per-request cache.
     *
     * @return void
     */
    public static function flush(): void
    {
        self::$cache = [];
    }
}
