<?php
defined('ABSPATH') || exit;

class WP_Reels_DB
{
    public static function activate()
    {
        self::create_or_update_tables();
        self::insert_default_settings();
    }

    public static function create_or_update_tables()
    {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset = $wpdb->get_charset_collate();
        $p = $wpdb->prefix;

        $sql_groups = "CREATE TABLE {$p}reels_groups (
            id BIGINT UNSIGNED AUTO_INCREMENT,
            slug VARCHAR(191) NOT NULL,
            group_name VARCHAR(191) NOT NULL,
            styles_json LONGTEXT NULL,
            render_json LONGTEXT NULL,
            order_index INT UNSIGNED NOT NULL DEFAULT 0,
            created_by BIGINT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_slug (slug),
            KEY idx_active_order (order_index),
            PRIMARY KEY  (id)
        ) $charset;";

        $sql_stories = "CREATE TABLE {$p}reels_stories (
            id BIGINT UNSIGNED AUTO_INCREMENT,
            group_id BIGINT UNSIGNED NOT NULL,
            story_uuid CHAR(36) NOT NULL,
            title VARCHAR(255) NULL,
            view_count BIGINT UNSIGNED NOT NULL DEFAULT 0,
            order_index INT UNSIGNED NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_story_uuid (story_uuid),
            KEY idx_group_order (group_id, order_index),
            PRIMARY KEY  (id)
        ) $charset;";

        $sql_files = "CREATE TABLE {$p}reels_files (
            id BIGINT UNSIGNED AUTO_INCREMENT,
            story_id BIGINT UNSIGNED NOT NULL,
            file_uuid CHAR(36) NOT NULL,
            wp_media_id BIGINT UNSIGNED NULL,
            url TEXT NOT NULL,
            mime_type VARCHAR(100) NOT NULL,
            text_properties LONGTEXT NULL,
            button_properties LONGTEXT NULL,
            image_properties LONGTEXT NULL,
            order_index INT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_file_uuid (file_uuid),
            KEY idx_story_order (story_id, order_index),
            PRIMARY KEY  (id)
        ) $charset;";

        $sql_button_stats = "CREATE TABLE {$p}reels_button_clicks (
            id BIGINT UNSIGNED AUTO_INCREMENT,
            group_id BIGINT UNSIGNED NOT NULL,
            story_id BIGINT UNSIGNED NOT NULL,
            story_title VARCHAR(255) NOT NULL,
            btn_uuid CHAR(36) NOT NULL,
            button_text VARCHAR(255) NULL,
            button_url TEXT NULL,
            campaign_name VARCHAR(191) NULL,
            click_count BIGINT UNSIGNED NOT NULL DEFAULT 0,
            UNIQUE KEY uniq_button (btn_uuid),
            PRIMARY KEY  (id)
        ) $charset;";

        $sql_settings = "CREATE TABLE {$p}reels_settings (
            id BIGINT UNSIGNED AUTO_INCREMENT,
            rate_limit INT UNSIGNED NULL,
            time_limit INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id)
        ) $charset;";

        dbDelta($sql_groups);
        dbDelta($sql_stories);
        dbDelta($sql_files);
        dbDelta($sql_button_stats);
        dbDelta($sql_settings);
    }

    public static function insert_default_settings()
    {
        global $wpdb;
        $p = $wpdb->prefix;

        // Only insert if no row exists
        $exists = $wpdb->get_var("SELECT COUNT(*) FROM {$p}reels_settings");
        if (!$exists) {
            $wpdb->insert("{$p}reels_settings", [
                'rate_limit' => 2,
                'time_limit' => 1,
            ], ['%d', '%d']);
        }
    }
}
