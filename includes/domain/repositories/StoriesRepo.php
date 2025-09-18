<?php
// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

namespace ReelsWP\domain\repositories;

// includes/domain/repositories/class-stories-repo.php
defined('ABSPATH') || exit;

class StoriesRepo extends BaseRepo
{

	public function create(int $group_id, array $in): array
	{
		$uuid  = !empty($in['story_uuid']) ? sanitize_text_field($in['story_uuid']) : wp_generate_uuid4();
		$title = isset($in['title']) ? sanitize_text_field($in['title']) : null;
		$oi    = isset($in['order_index']) ? (int)$in['order_index'] : 0;

		$this->wpdb->insert("{$this->p}reels_stories", [
			'group_id'    => $group_id,
			'story_uuid'  => $uuid,
			'title'       => $title,
			'view_count'  => 0,
			'order_index' => $oi,
			'is_active'   => 1,
		], ['%d', '%s', '%s', '%d', '%d', '%d']);

		return [
			'id'        => (int)$this->wpdb->insert_id,
			'story_uuid' => $uuid,
			'group_id'  => $group_id,
		];
	}

	/** Returns the parent group_id so controllers can rebuild render_json. */
	public function update(int $id, array $in): int
	{
		$fields = [];
		$fmts = [];
		$map = ['title' => '%s', 'order_index' => '%d', 'is_active' => '%d'];
		foreach ($map as $k => $fmt) {
			if (array_key_exists($k, $in)) {
				$fields[$k] = $in[$k];
				$fmts[] = $fmt;
			}
		}
		if ($fields) {
			$this->wpdb->update("{$this->p}reels_stories", $fields, ['id' => $id], $fmts, ['%d']);
		}
		return $this->group_id_from_story($id);
	}

	public function delete(int $id): int
	{
		$gid = $this->group_id_from_story($id);
		$this->wpdb->delete("{$this->p}reels_stories", ['id' => $id], ['%d']);
		return $gid;
	}

	public static function increment_view(int $id): void
	{
		global $wpdb;
		$p = $wpdb->prefix;
		$wpdb->query($wpdb->prepare(
			"UPDATE {$p}reels_stories SET view_count = view_count + 1 WHERE id=%d",
			$id
		));
	}

	public function get_stories_by_group(int $group_id): array
	{
		$sql = $this->wpdb->prepare(
			"SELECT * FROM {$this->p}reels_stories WHERE group_id = %d ORDER BY id ASC",
			$group_id
		);
		$stories = $this->wpdb->get_results($sql, ARRAY_A);

		$filesRepo = new FilesRepo();
		foreach ($stories as &$story) {
			if (isset($story['id'])) {
				$story['files'] = $filesRepo->get_files_by_story((int)$story['id']);
			}
		}

		return $stories;
	}

	public function get_next_undefined_name(): string
	{
		$base_name = 'untitled story';
		$like = $base_name . '%';
		$last_name = $this->wpdb->get_var($this->wpdb->prepare(
			"SELECT title FROM {$this->p}reels_stories WHERE title LIKE %s ORDER BY id DESC LIMIT 1",
			$like
		));

		if (!$last_name) {
			$check_undefined = $this->wpdb->get_var($this->wpdb->prepare("SELECT title FROM {$this->p}reels_stories WHERE title = %s", $base_name));
			if (!$check_undefined) {
				return $base_name;
			} else {
				return $base_name . ' 2';
			}
		}

		if ($last_name === $base_name) {
			return $base_name . ' 2';
		}

		$parts = explode(' ', $last_name);
		$number = (int) end($parts);
		return $base_name . ' ' . ($number + 1);
	}

	/** Helpers */
	public function group_id_from_story(int $story_id): int
	{
		return (int)$this->wpdb->get_var($this->wpdb->prepare(
			"SELECT group_id FROM {$this->p}reels_stories WHERE id=%d",
			$story_id
		));
	}
}
