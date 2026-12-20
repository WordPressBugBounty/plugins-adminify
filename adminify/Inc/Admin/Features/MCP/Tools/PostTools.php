<?php
/**
 * Core post + page tools.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\MCP\Tools
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\MCP\Tools;

use PXLBSAdminify\Inc\Admin\Features\MCP\Server\Envelope;
use PXLBSAdminify\Inc\Admin\Features\MCP\Server\UndoStore;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

/**
 * Posts and pages.
 */
class PostTools
{
	/**
	 * @return array<int,array<string,mixed>>
	 */
	public static function tools(): array
	{
		return [
			[
				'name'        => 'wp_get_posts',
				'description' => 'List posts of any post type, with pagination and search.',
				'cap'         => 'read',
				'inputSchema' => [
					'type'       => 'object',
					'properties' => [
						'post_type' => ['type' => 'string', 'description' => 'Post type slug. Default "post".'],
						'per_page'  => ['type' => 'integer', 'description' => 'Items to return (max 100). Default 10.'],
						'page'      => ['type' => 'integer', 'description' => 'Page number. Default 1.'],
						'search'    => ['type' => 'string', 'description' => 'Search term.'],
						'status'    => ['type' => 'string', 'description' => 'Post status. Default "any".'],
					],
				],
				'callback'    => [self::class, 'get_posts'],
			],
			[
				'name'        => 'wp_get_post',
				'description' => 'Get a single post (any post type) by ID, including full content.',
				'cap'         => 'read',
				'inputSchema' => [
					'type'       => 'object',
					'properties' => ['id' => ['type' => 'integer', 'description' => 'Post ID.']],
					'required'   => ['id'],
				],
				'callback'    => [self::class, 'get_post'],
			],
			[
				'name'        => 'wp_create_post',
				'description' => 'Create a post. Supports scheduling via status="future" plus a date.',
				'access'      => 'drafts',
				'cap'         => 'edit_posts',
				'destructive' => true,
				'inputSchema' => [
					'type'       => 'object',
					'properties' => [
						'title'     => ['type' => 'string'],
						'content'   => ['type' => 'string'],
						'status'    => ['type' => 'string', 'description' => 'draft|publish|pending|future. Default draft.'],
						'post_type' => ['type' => 'string', 'description' => 'Default "post".'],
						'excerpt'   => ['type' => 'string'],
						'date'      => ['type' => 'string', 'description' => 'Y-m-d H:i:s for scheduled posts.'],
					],
					'required'   => ['title'],
				],
				'callback'    => [self::class, 'create_post'],
			],
			[
				'name'        => 'wp_update_post',
				'description' => 'Update a post. Returns the saved fields for verification and an undo token.',
				'access'      => 'drafts',
				'cap'         => 'edit_posts',
				'destructive' => true,
				'inputSchema' => [
					'type'       => 'object',
					'properties' => [
						'id'      => ['type' => 'integer'],
						'title'   => ['type' => 'string'],
						'content' => ['type' => 'string'],
						'status'  => ['type' => 'string'],
						'excerpt' => ['type' => 'string'],
					],
					'required'   => ['id'],
				],
				'callback'    => [self::class, 'update_post'],
			],
			[
				'name'        => 'wp_delete_post',
				'description' => 'Delete a post: trash by default, or permanently with force=true.',
				'cap'         => 'delete_posts',
				'destructive' => true,
				'deletes'     => true,
				'inputSchema' => [
					'type'       => 'object',
					'properties' => [
						'id'    => ['type' => 'integer'],
						'force' => ['type' => 'boolean', 'description' => 'Permanently delete instead of trashing.'],
					],
					'required'   => ['id'],
				],
				'callback'    => [self::class, 'delete_post'],
			],
			[
				'name'        => 'wp_count_posts',
				'description' => 'Count posts by status for a post type.',
				'cap'         => 'read',
				'inputSchema' => [
					'type'       => 'object',
					'properties' => ['post_type' => ['type' => 'string', 'description' => 'Default "post".']],
				],
				'callback'    => [self::class, 'count_posts'],
			],
			[
				'name'        => 'wp_get_post_types',
				'description' => 'List registered public post types.',
				'cap'         => 'read',
				'inputSchema' => Support::empty_schema(),
				'callback'    => [self::class, 'get_post_types'],
			],
		];
	}

	public static function get_posts(array $args)
	{
		$type = Support::listable_type(isset($args['post_type']) ? sanitize_key($args['post_type']) : 'post');
		if (!$type) {
			return Envelope::error('forbidden', 'You cannot list posts of that type.');
		}

		$query = new \WP_Query([
			'post_type'      => $type->name,
			'posts_per_page' => min(100, max(1, (int) ($args['per_page'] ?? 10))),
			'paged'          => max(1, (int) ($args['page'] ?? 1)),
			's'              => isset($args['search']) ? sanitize_text_field($args['search']) : '',
		] + Support::listable($type, isset($args['status']) ? sanitize_key($args['status']) : 'any'));

		$posts = array_map([Support::class, 'post'], Support::readable($query->posts));

		return Envelope::success(
			sprintf('Found %d post(s).', $query->found_posts),
			['posts' => $posts, 'total' => (int) $query->found_posts, 'pages' => (int) $query->max_num_pages]
		);
	}

	public static function get_post(array $args)
	{
		$id   = Support::post_id($args);
		$post = get_post($id);
		if (!$post) {
			return Envelope::error('not_found', 'No post with ID ' . $id);
		}
		if (!Support::may_read_content($post)) {
			return Envelope::error('forbidden', 'You cannot read post ' . $id);
		}

		$data            = Support::post($post);
		$data['content'] = $post->post_content;
		return Envelope::success('Post ' . $id . ': ' . get_the_title($post), $data);
	}

	public static function create_post(array $args)
	{
		// Types with a screen of their own only: not revisions, caches or other internals.
		$type = get_post_type_object(isset($args['post_type']) ? sanitize_key($args['post_type']) : 'post');
		if (!$type || !$type->show_ui || !current_user_can($type->cap->create_posts)) {
			return Envelope::error('forbidden', 'You cannot create posts of that type.');
		}

		$postarr = [
			'post_title'   => isset($args['title']) ? sanitize_text_field($args['title']) : '',
			'post_content' => isset($args['content']) ? wp_kses_post($args['content']) : '',
			'post_status'  => Support::writable_status($type, isset($args['status']) ? sanitize_key($args['status']) : 'draft'),
			'post_type'    => $type->name,
			'post_excerpt' => isset($args['excerpt']) ? sanitize_text_field($args['excerpt']) : '',
		];
		if (!empty($args['date'])) {
			$postarr['post_date'] = sanitize_text_field($args['date']);
		}

		$id = wp_insert_post($postarr, true);
		if (is_wp_error($id)) {
			return Envelope::error('create_failed', $id->get_error_message());
		}

		return Envelope::success('Created post ' . $id . '.', Support::post(get_post($id)), self::creation_undo(get_post($id)));
	}

	/** An undo token that moves a post just created to the trash. */
	public static function creation_undo(\WP_Post $post): array
	{
		return UndoStore::store([
			'op'           => 'wp_create_post',
			'summary'      => 'Move the new ' . $post->post_type . ' "' . $post->post_title . '" to the trash.',
			'target'       => ['post_id' => $post->ID],
			'pre_op_state' => [],
		]);
	}

	public static function update_post(array $args)
	{
		$id   = Support::post_id($args);
		$post = get_post($id);
		if (!$post) {
			return Envelope::error('not_found', 'No post with ID ' . $id);
		}
		if (!current_user_can('edit_post', $id)) {
			return Envelope::error('forbidden', 'You cannot edit post ' . $id);
		}

		$update = ['ID' => $id];
		$prior  = [];
		if (isset($args['title']))   { $prior['post_title'] = $post->post_title;   $update['post_title'] = sanitize_text_field($args['title']); }
		if (isset($args['content'])) { $prior['post_content'] = $post->post_content; $update['post_content'] = wp_kses_post($args['content']); }
		if (isset($args['status']) && get_post_type_object($post->post_type) && Support::is_status(sanitize_key($args['status']))) {
			$prior['post_status']  = $post->post_status;
			$update['post_status'] = Support::writable_status(get_post_type_object($post->post_type), sanitize_key($args['status']));
		}
		if (isset($args['excerpt'])) { $prior['post_excerpt'] = $post->post_excerpt; $update['post_excerpt'] = sanitize_text_field($args['excerpt']); }

		if (count($update) < 2) {
			return Envelope::error('nothing_to_update', 'Provide at least one field to change.');
		}

		$result = wp_update_post($update, true);
		if (is_wp_error($result)) {
			return Envelope::error('update_failed', $result->get_error_message());
		}

		$undo = UndoStore::store([
			'op'           => 'wp_update_post',
			'summary'      => sprintf('Restore post %d to its prior state (%d field(s)).', $id, count($prior)),
			'target'       => ['post_id' => $id, 'post_type' => $post->post_type],
			'pre_op_state' => $prior,
		]);

		return Envelope::success(
			sprintf('Updated post %d (%d field(s)).', $id, count($prior)),
			['saved_fields' => array_keys($prior), 'post' => Support::post(get_post($id))],
			$undo
		);
	}

	public static function delete_post(array $args)
	{
		$id = Support::post_id($args);
		if (!get_post($id)) {
			return Envelope::error('not_found', 'No post with ID ' . $id);
		}
		if (!current_user_can('delete_post', $id)) {
			return Envelope::error('forbidden', 'You cannot delete post ' . $id);
		}
		$force = !empty($args['force']);
		$res   = wp_delete_post($id, $force);
		if (!$res) {
			return Envelope::error('delete_failed', 'Could not delete post ' . $id);
		}
		return Envelope::success(sprintf('%s post %d.', $force ? 'Permanently deleted' : 'Trashed', $id), ['id' => $id, 'forced' => $force]);
	}

	public static function count_posts(array $args)
	{
		$type = isset($args['post_type']) ? sanitize_key($args['post_type']) : 'post';
		if (!Support::listable_type($type)) {
			return Envelope::error('forbidden', 'You cannot count posts of that type.');
		}
		// How many drafts and private posts there are is their editors' to know.
		$counts = (array) wp_count_posts($type, current_user_can(get_post_type_object($type)->cap->edit_others_posts) ? '' : 'readable');
		if (!current_user_can(get_post_type_object($type)->cap->edit_others_posts)) {
			$counts = array_intersect_key($counts, ['publish' => 0]);
		}
		return Envelope::success('Post counts for ' . $type . '.', ['post_type' => $type, 'counts' => $counts]);
	}

	public static function get_post_types(array $args)
	{
		$types = get_post_types(['public' => true], 'objects');
		$out   = [];
		foreach ($types as $type) {
			$out[] = ['slug' => $type->name, 'label' => $type->label, 'hierarchical' => (bool) $type->hierarchical];
		}
		return Envelope::success(sprintf('Found %d public post type(s).', count($out)), ['post_types' => $out]);
	}
}
