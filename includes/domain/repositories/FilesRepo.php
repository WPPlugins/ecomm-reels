<?php
// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

namespace ReelsWP\domain\repositories;

defined('ABSPATH') || exit;

class FilesRepo extends BaseRepo
{

	public function create(int $story_id, array $in): array
	{
		$uuid = !empty($in['file_uuid']) ? sanitize_text_field($in['file_uuid']) : wp_generate_uuid4();
		$mid  = array_key_exists('wp_media_id', $in) ? (int) $in['wp_media_id'] : null;
		$url  = isset($in['url']) ? esc_url_raw($in['url']) : '';
		$mime = isset($in['mime_type']) ? sanitize_text_field($in['mime_type']) : 'application/octet-stream';
		$source = array_key_exists('source', $in) ? sanitize_text_field($in['source']) : null;

		$this->wpdb->insert("{$this->p}reels_files", [
			'story_id'    => $story_id,
			'file_uuid'   => $uuid,
			'wp_media_id' => $mid,
			'url'         => $url,
			'mime_type'   => $mime,
			'source'      => $source,
		], ['%d', '%s', '%d', '%s', '%s', '%s']);

		return [
			'id'       => (int) $this->wpdb->insert_id,
			'file_uuid' => $uuid,
			'story_id' => $story_id,
		];
	}

	public function update(int $id, array $in): array
	{
		$fields = [];
		$fmts = [];
		$map = [
			'wp_media_id' => '%d',
			'url'         => '%s',
			'mime_type'   => '%s',
			'story_id'    => '%d',
			'source'      => '%s',
		];
		foreach ($map as $k => $fmt) {
			if (array_key_exists($k, $in)) {
				$fields[$k] = $in[$k];
				$fmts[] = $fmt;
			}
		}

		if ($fields) {
			$this->wpdb->update("{$this->p}reels_files", $fields, ['id' => $id], $fmts, ['%d']);
		}

		$file_data = $this->wpdb->get_row($this->wpdb->prepare(
			"SELECT file_uuid, story_id FROM {$this->p}reels_files WHERE id = %d",
			$id
		), ARRAY_A);

		return [
			'id' => $id,
			'file_uuid' => $file_data['file_uuid'],
			'story_id' => (int) $file_data['story_id'],
		];
	}

	public function delete(int $id): int
	{
		$this->wpdb->delete("{$this->p}reels_files", ['id' => $id], ['%d']);
		return $id;
	}

	public function delete_files_by_story(int $story_id): void
	{
		$this->wpdb->delete("{$this->p}reels_files", ['story_id' => $story_id], ['%d']);
	}

	public function get_files_by_story(int $story_id): array
	{
		$sql = $this->wpdb->prepare(
			"SELECT * FROM {$this->p}reels_files
         WHERE story_id = %d
         ORDER BY id ASC
         LIMIT 1",
			$story_id
		);

		return $this->wpdb->get_results($sql, ARRAY_A);
	}

	public function get_native_file_by_story(int $story_id): ?array
	{
		$sql = $this->wpdb->prepare(
			"SELECT * FROM {$this->p}reels_files
         WHERE story_id = %d AND (source IN ('native', 'youtube') OR source IS NULL OR source = '')
         ORDER BY id ASC
         LIMIT 1",
			$story_id
		);

		$file = $this->wpdb->get_row($sql, ARRAY_A);
		return is_array($file) ? $file : null;
	}

	/**
	 * Single-batch retrieval of native media files for multiple stories.
	 * Eliminates N+1 query loops.
	 *
	 * @param int[] $story_ids
	 * @return array<int, array> Map of story_id => file data
	 */
	public function get_native_files_by_story_ids(array $story_ids): array
	{
		if (empty($story_ids)) {
			return [];
		}

		$ids = array_values(array_unique(array_filter(array_map('intval', $story_ids))));
		if (empty($ids)) {
			return [];
		}

		$placeholders = implode(',', array_fill(0, count($ids), '%d'));
		$sql = $this->wpdb->prepare(
			"SELECT * FROM {$this->p}reels_files
             WHERE story_id IN ($placeholders)
               AND (source IN ('native', 'youtube') OR source IS NULL OR source = '')
             ORDER BY id ASC",
			...$ids
		);

		$rows = $this->wpdb->get_results($sql, ARRAY_A);
		$map = [];
		if (is_array($rows)) {
			foreach ($rows as $row) {
				$sid = (int) $row['story_id'];
				if (!isset($map[$sid])) {
					$map[$sid] = $row;
				}
			}
		}

		return $map;
	}
}
