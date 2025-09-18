<?php
defined('ABSPATH') || exit;

require_once __DIR__ . '/migrations/class-migrate-legacy.php';

class WP_Reels_Upgrader {
    const OPT_VERSION  = 'wp_reels_version';
    const OPT_MIG_STAT = 'wp_reels_migration_status'; // pending|running|done|error
    const OPT_MIG_OFFS = 'wp_reels_migration_offset'; // batch offset

    public static function maybe_upgrade() {
        $installed = get_option(self::OPT_VERSION);
        if ($installed === WP_REELS_VER) {
            return; // up-to-date
        }

        // 1) Ensure schema is current
        WP_Reels_DB::create_or_update_tables();

        // 2) Kick migration only if we detect legacy table
        global $wpdb;
        $legacy = $wpdb->get_var( $wpdb->prepare(
            "SHOW TABLES LIKE %s", $wpdb->esc_like($wpdb->prefix . 'ecommreels_tbl')
        ));

        if ($legacy) {
            update_option(self::OPT_MIG_STAT, 'pending', false);
            update_option(self::OPT_MIG_OFFS, 0, false);

            // Start batched migration immediately (small sites), or defer to cron.
            try {
                WP_Reels_Migrate_Legacy::run_batch(); // will advance offset
            } catch (\Throwable $e) {
                update_option(self::OPT_MIG_STAT, 'error', false);
                error_log('[WP Reels] Migration error: '.$e->getMessage());
            }
        }

        // 3) Store new version so we don't run every request
        update_option(self::OPT_VERSION, WP_REELS_VER, true);
    }
}
