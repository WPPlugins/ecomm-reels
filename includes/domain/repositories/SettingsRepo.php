<?php

namespace ReelsWP\domain\repositories;

defined('ABSPATH') || exit;

class SettingsRepo extends BaseRepo
{
    const OPTION_KEY = 'ecomm_reels_settings';

    /**
     * Default plugin settings.
     */
    public static function get_defaults(): array
    {
        return [
            'rate_limit'             => 2,
            'time_limit'             => 1,
            'allow_public_fetch'     => 0,
            'product_reels_enabled'  => 0,
            'product_reels_position' => 'below_add_to_cart',
            'product_reels_playback' => 'autoplay',
        ];
    }

    /**
     * Get settings from WordPress options (with automatic legacy table fallback).
     */
    public function get(): ?array
    {
        $settings = get_option(self::OPTION_KEY, null);

        if ($settings === null) {
            // Check for legacy custom table data on existing installations
            $legacy = $this->get_legacy_data();
            $settings = $legacy ? array_merge(self::get_defaults(), $legacy) : self::get_defaults();
            update_option(self::OPTION_KEY, $settings);
        }

        return is_array($settings) ? array_merge(self::get_defaults(), $settings) : self::get_defaults();
    }

    /**
     * Save / merge settings into WordPress options.
     */
    public function save(array $in): int
    {
        $current = $this->get() ?: self::get_defaults();
        $updated = array_merge($current, $in);
        update_option(self::OPTION_KEY, $updated);
        return 1;
    }

    /**
     * Update settings.
     */
    public function update(int $id, array $in): int
    {
        return $this->save($in);
    }

    /**
     * Create settings.
     */
    public function create(array $in): int
    {
        return $this->save($in);
    }

    /**
     * Static wrapper for controller and template calls.
     */
    public static function get_settings(): ?array
    {
        $instance = new self();
        return $instance->get();
    }

    /**
     * Read and migrate legacy data from reels_settings table, then drop the table.
     */
    private function get_legacy_data(): ?array
    {
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $table_exists = $this->wpdb->get_var(
            $this->wpdb->prepare("SHOW TABLES LIKE %s", "{$this->p}reels_settings")
        );

        if (!$table_exists) {
            return null;
        }

        $row = $this->wpdb->get_row(
            "SELECT * FROM `{$this->p}reels_settings` ORDER BY id ASC LIMIT 1",
            ARRAY_A
        );

        // Drop the legacy settings table now that we migrated to wp_options
        $this->wpdb->query("DROP TABLE IF EXISTS `{$this->p}reels_settings`");

        if (!$row) {
            return null;
        }

        $legacy = [];
        if (isset($row['rate_limit'])) {
            $legacy['rate_limit'] = (int)$row['rate_limit'];
        }
        if (isset($row['time_limit'])) {
            $legacy['time_limit'] = (int)$row['time_limit'];
        }
        if (isset($row['allow_public_fetch'])) {
            $legacy['allow_public_fetch'] = (int)$row['allow_public_fetch'];
        }

        return $legacy ?: null;
    }
}
