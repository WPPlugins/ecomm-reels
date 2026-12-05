<?php
defined('ABSPATH') || exit;

require_once __DIR__ . '/migrations/class-migrate-legacy.php';
require_once __DIR__ . '/migrations/class-migrate-legacy2.php';
require_once __DIR__ . '/migrations/class-migrate-legacy3.php';

class WP_Reels_Upgrader
{
    const OPT_VERSION  = 'wp_reels_version';
    const OPT_MIG_STAT = 'wp_reels_migration_status'; // pending|running|done|error
    const OPT_MIG_OFFS = 'wp_reels_migration_offset'; // batch offset

    public static function maybe_upgrade()
    {
        $installed = get_option(self::OPT_VERSION);
        if ($installed === WP_REELS_VER) {
            self::ensure_files_source_column();
            return; // up-to-date
        }

        global $wpdb;

        $stories_table_name = $wpdb->prefix . 'reels_stories';
        $stories_table_exists = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $stories_table_name));

        $group_id_column_exists = false;
        if ($stories_table_exists) {
            $group_id_column_exists = $wpdb->get_var($wpdb->prepare("SHOW COLUMNS FROM {$stories_table_name} LIKE %s", 'group_id'));
        }

        $legacy2_status = get_option(WP_Reels_Migrate_Legacy2::OPT_MIG2_STAT);
        $is_legacy2_migration_running = $legacy2_status && in_array($legacy2_status, ['pending', 'error_runtime']);
        $legacy2_detected = $is_legacy2_migration_running || $group_id_column_exists;

        $legacy3_detected = self::legacy3_detected();
        if ($legacy3_detected) {
            WP_Reels_DB::create_or_update_tables();
            self::run_legacy3_migration_if_needed();
            update_option(self::OPT_VERSION, WP_REELS_VER, true);
            return;
        }

        if ($legacy2_detected) {
            WP_Reels_DB::create_or_update_tables();
            if ($group_id_column_exists) {
                if (false === $legacy2_status) {
                    update_option(WP_Reels_Migrate_Legacy2::OPT_MIG2_STAT, 'pending', false);
                }
                WP_Reels_Migrate_Legacy2::prepare_data();
            }

            try {
                WP_Reels_Migrate_Legacy2::run_migration(); // Use the prepared data
                WP_Reels_Migrate_Legacy2::drop_legacy_column();
            } catch (\Throwable $e) {
                update_option(WP_Reels_Migrate_Legacy2::OPT_MIG2_STAT, 'error_runtime', false); // different error status
                error_log('[WP Reels] Legacy2 Migration runtime error: ' . $e->getMessage());
            }
            update_option(self::OPT_VERSION, WP_REELS_VER, true);
            return;
        }

        $legacy = $wpdb->get_var($wpdb->prepare(
            "SHOW TABLES LIKE %s",
            $wpdb->esc_like($wpdb->prefix . 'ecommreels_tbl')
        ));
        if ($legacy) {
            WP_Reels_DB::create_or_update_tables();
            $legacy_status = get_option(self::OPT_MIG_STAT, 'done');
            if ($legacy_status !== 'done') {
                update_option(self::OPT_MIG_STAT, 'pending', false); // Ensure pending if it was e.g. 'error'
                update_option(self::OPT_MIG_OFFS, 0, false); // Reset offset or continue from error

                try {
                    WP_Reels_Migrate_Legacy::run_batch();
                } catch (\Throwable $e) {
                    update_option(self::OPT_MIG_STAT, 'error', false);
                    error_log('[WP Reels] Legacy Migration error: ' . $e->getMessage());
                }
            }
            update_option(self::OPT_VERSION, WP_REELS_VER, true);
            return;
        }

        WP_Reels_DB::create_or_update_tables();
        update_option(self::OPT_VERSION, WP_REELS_VER, true);
    }

    private static function ensure_files_source_column(): void
    {
        global $wpdb;

        $files_table = $wpdb->prefix . 'reels_files';
        $files_table_exists = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $files_table));
        if (!$files_table_exists) {
            WP_Reels_DB::create_or_update_tables();
            return;
        }

        $source_column_exists = $wpdb->get_var($wpdb->prepare("SHOW COLUMNS FROM {$files_table} LIKE %s", 'source'));
        if (!$source_column_exists) {
            WP_Reels_DB::create_or_update_tables();
        }
    }

    private static function run_legacy3_migration_if_needed(): void
    {
        global $wpdb;

        $files_table = $wpdb->prefix . 'reels_files';
        $button_column_exists = $wpdb->get_var($wpdb->prepare("SHOW COLUMNS FROM {$files_table} LIKE %s", 'button_properties'));

        $legacy3_status = get_option(WP_Reels_Migrate_Legacy3::OPT_MIG3_STAT);
        $is_legacy3_migration_running = $legacy3_status && in_array($legacy3_status, ['pending', 'error_runtime']);

        $legacy3_detected = $is_legacy3_migration_running || $button_column_exists;

        if (!$legacy3_detected) {
            return;
        }

        if (false === $legacy3_status) {
            update_option(WP_Reels_Migrate_Legacy3::OPT_MIG3_STAT, 'pending', false);
        }

        try {
            WP_Reels_Migrate_Legacy3::run_migration();
            WP_Reels_Migrate_Legacy3::drop_legacy_columns();
        } catch (\Throwable $e) {
            update_option(WP_Reels_Migrate_Legacy3::OPT_MIG3_STAT, 'error_runtime', false);
            error_log('[WP Reels] Legacy3 Migration runtime error: ' . $e->getMessage());
        }
    }

    private static function legacy3_detected(): bool
    {
        global $wpdb;

        $legacy3_status = get_option(WP_Reels_Migrate_Legacy3::OPT_MIG3_STAT);
        $is_legacy3_migration_running = $legacy3_status && in_array($legacy3_status, ['pending', 'error_runtime']);
        if ($is_legacy3_migration_running) {
            return true;
        }

        $files_table = $wpdb->prefix . 'reels_files';
        $files_table_exists = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $files_table));
        if (!$files_table_exists) {
            return false;
        }

        $button_column_exists = $wpdb->get_var($wpdb->prepare("SHOW COLUMNS FROM {$files_table} LIKE %s", 'button_properties'));
        return (bool) $button_column_exists;
    }
}
