<?php

defined('ABSPATH') || exit;

class WP_Reels_Migrate_Legacy3
{
    const OPT_MIG3_STAT = 'wp_reels_migration_status_l3';

    public static function run_migration()
    {
        global $wpdb;
        $p = $wpdb->prefix;

        $files_table = "{$p}reels_files";
        $stories_table = "{$p}reels_stories";

        $rows = $wpdb->get_results(
            "SELECT story_id, button_properties FROM {$files_table} WHERE button_properties IS NOT NULL AND button_properties != ''",
            ARRAY_A
        );

        if (empty($rows)) {
            update_option(self::OPT_MIG3_STAT, 'done', false);
            return;
        }

        $links_by_story = [];

        foreach ($rows as $row) {
            $story_id = (int) $row['story_id'];
            $buttons = json_decode($row['button_properties'], true);
            if (!$story_id || !is_array($buttons)) {
                continue;
            }

            foreach ($buttons as $button) {
                $link = self::normalize_link($button);
                if (!$link) {
                    continue;
                }
                $links_by_story[$story_id][$link['btn_uuid']] = $link;
            }
        }

        foreach ($links_by_story as $story_id => $links) {
            $existing_raw = $wpdb->get_var($wpdb->prepare(
                "SELECT links FROM {$stories_table} WHERE id = %d",
                $story_id
            ));

            $merged = [];
            if ($existing_raw) {
                $existing_links = json_decode($existing_raw, true);
                if (is_array($existing_links)) {
                    foreach ($existing_links as $link) {
                        if (!empty($link['btn_uuid'])) {
                            $merged[$link['btn_uuid']] = $link;
                        }
                    }
                }
            }

            foreach ($links as $btn_uuid => $link) {
                $merged[$btn_uuid] = $link;
            }

            if (!empty($merged)) {
                $wpdb->update(
                    $stories_table,
                    ['links' => wp_json_encode(array_values($merged))],
                    ['id' => $story_id],
                    ['%s'],
                    ['%d']
                );
            }
        }

        update_option(self::OPT_MIG3_STAT, 'done', false);
    }

    public static function drop_legacy_columns()
    {
        global $wpdb;
        $files_table = $wpdb->prefix . 'reels_files';

        foreach (['text_properties', 'button_properties', 'image_properties'] as $column) {
            if (self::column_exists($files_table, $column)) {
                $wpdb->query("ALTER TABLE {$files_table} DROP COLUMN {$column}");
            }
        }
    }

    private static function column_exists(string $table, string $column): bool
    {
        global $wpdb;
        return (bool) $wpdb->get_var($wpdb->prepare("SHOW COLUMNS FROM {$table} LIKE %s", $column));
    }

    private static function normalize_link(array $button): ?array
    {
        $btn_uuid = $button['btn_uuid'] ?? $button['_id'] ?? null;
        if (!$btn_uuid) {
            return null;
        }

        return [
            'btn_type' => $button['btn_type'] ?? 'custom',
            'btn_uuid' => $btn_uuid,
            'buttonText' => $button['buttonText'] ?? null,
            'buttonUrl' => $button['buttonUrl'] ?? null,
            'openInNewTab' => isset($button['openInNewTab']) ? (bool) $button['openInNewTab'] : true,
            'campaignName' => $button['campaignName'] ?? null,
            'textColor' => $button['textColor'] ?? null,
            'bgColor' => $button['bgColor'] ?? null,
            'btnScale' => isset($button['btnScale']) ? (float) $button['btnScale'] : 1,
            'clickCount' => isset($button['clickCount']) ? (int) $button['clickCount'] : 0,
        ];
    }
}
