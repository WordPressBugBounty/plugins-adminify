<?php
/**
 * Page + taxonomy/term tools.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\MCP\Tools
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\MCP\Tools;

use PXLBSAdminify\Inc\Admin\Features\MCP\Server\Envelope;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

/**
 * Pages and terms.
 */
class ContentTools
{
	/**
	 * @return array<int,array<string,mixed>>
	 */
	public static function tools(): array
	{
		return [
			[
				'name'        => 'wp_get_pages',
				'description' => 'List pages, optionally filtered by parent.',
				'cap'         => 'read',
				'inputSchema' => [
					'type'       => 'object',
					'properties' => [
						'per_page' => ['type' => 'integer', 'description' => 'Max 100. Default 20.'],
						'page'     => ['type' => 'integer'],
						'parent'   => ['type' => 'integer', 'description' => 'Parent page ID.'],
						'search'   => ['type' => 'string'],
					],
				],
				'callback'    => [self::class, 'get_pages'],
			],
			[
				'name'        => 'wp_create_page',
				'description' => 'Create a page.',
				'access'      => 'drafts',
				'cap'         => 'edit_pages',
				'destructive' => true,
				'inputSchema' => [
					'type'       => 'object',
					'properties' => [
						'title'   => ['type' => 'string'],
						'content' => ['type' => 'string'],
						'status'  => ['type' => 'string', 'description' => 'draft|publish. Default draft.'],
						'parent'  => ['type' => 'integer'],
					],
					'required'   => ['title'],
				],
				'callback'    => [self::class, 'create_page'],
			],
			[
				'name'        => 'wp_get_categories',
				'description' => 'List category terms.',
				'cap'         => 'read',
				'inputSchema' => [
					'type'       => 'object',
					'properties' => ['hide_empty' => ['type' => 'boolean'], 'search' => ['type' => 'string']],
				],
				'callback'    => [self::class, 'get_categories'],
			],
			[
				'name'        => 'wp_get_tags',
				'description' => 'List post tags.',
				'cap'         => 'read',
				'inputSchema' => [
					'type'       => 'object',
					'properties' => ['hide_empty' => ['type' => 'boolean'], 'search' => ['type' => 'string']],
				],
				'callback'    => [self::class, 'get_tags'],
			],
			[
				'name'        => 'wp_get_terms',
				'description' => 'List terms of any taxonomy, paginated.',
				'cap'         => 'edit_posts',
				'inputSchema' => [
					'type'       => 'object',
					'properties' => [
						'taxonomy'   => ['type' => 'string'],
						'per_page'   => ['type' => 'integer'],
						'page'       => ['type' => 'integer'],
						'hide_empty' => ['type' => 'boolean'],
						'search'     => ['type' => 'string'],
					],
					'required'   => ['taxonomy'],
				],
				'callback'    => [self::class, 'get_terms'],
			],
			[
				'name'        => 'wp_create_term',
				'description' => 'Create a term in any taxonomy.',
				'cap'         => 'manage_categories',
				'destructive' => true,
				'inputSchema' => [
					'type'       => 'object',
					'properties' => [
						'taxonomy'    => ['type' => 'string'],
						'name'        => ['type' => 'string'],
						'slug'        => ['type' => 'string'],
						'description' => ['type' => 'string'],
						'parent'      => ['type' => 'integer'],
					],
					'required'   => ['taxonomy', 'name'],
				],
				'callback'    => [self::class, 'create_term'],
			],
			[
				'name'        => 'wp_get_taxonomies',
				'description' => 'List registered public taxonomies.',
				'cap'         => 'read',
				'inputSchema' => Support::empty_schema(),
				'callback'    => [self::class, 'get_taxonomies'],
			],
		];
	}

	public static function get_pages(array $args)
	{
		$type = Support::listable_type('page');
		if (!$type) {
			return Envelope::error('forbidden', 'You cannot list pages.');
		}

		$query_args = [
			'post_type'      => 'page',
			'posts_per_page' => min(100, max(1, (int) ($args['per_page'] ?? 20))),
			'paged'          => max(1, (int) ($args['page'] ?? 1)),
		] + Support::listable($type, 'any') + [
			's'              => isset($args['search']) ? sanitize_text_field($args['search']) : '',
		];
		if (isset($args['parent'])) {
			$query_args['post_parent'] = (int) $args['parent'];
		}

		$query = new \WP_Query($query_args);
		$pages = array_map([Support::class, 'post'], Support::readable($query->posts));

		return Envelope::success(
			sprintf('Found %d page(s).', $query->found_posts),
			['pages' => $pages, 'total' => (int) $query->found_posts]
		);
	}

	public static function create_page(array $args)
	{
		$type = get_post_type_object('page');
		if (!$type || !current_user_can($type->cap->create_posts)) {
			return Envelope::error('forbidden', 'You cannot create pages.');
		}

		$id = wp_insert_post([
			'post_title'   => isset($args['title']) ? sanitize_text_field($args['title']) : '',
			'post_content' => isset($args['content']) ? wp_kses_post($args['content']) : '',
			'post_status'  => Support::writable_status($type, isset($args['status']) ? sanitize_key($args['status']) : 'draft'),
			'post_type'    => 'page',
			'post_parent'  => (int) ($args['parent'] ?? 0),
		], true);

		if (is_wp_error($id)) {
			return Envelope::error('create_failed', $id->get_error_message());
		}
		return Envelope::success('Created page ' . $id . '.', Support::post(get_post($id)), PostTools::creation_undo(get_post($id)));
	}

	public static function get_categories(array $args)
	{
		return self::list_taxonomy('category', $args);
	}

	public static function get_tags(array $args)
	{
		return self::list_taxonomy('post_tag', $args);
	}

	public static function get_terms(array $args)
	{
		$taxonomy = isset($args['taxonomy']) ? sanitize_key($args['taxonomy']) : '';
		if (!taxonomy_exists($taxonomy)) {
			return Envelope::error('invalid_taxonomy', 'Unknown taxonomy: ' . $taxonomy);
		}
		$number = min(100, max(1, (int) ($args['per_page'] ?? 50)));
		$offset = (max(1, (int) ($args['page'] ?? 1)) - 1) * $number;

		return self::list_taxonomy($taxonomy, $args, $number, $offset);
	}

	public static function create_term(array $args)
	{
		$taxonomy = isset($args['taxonomy']) ? sanitize_key($args['taxonomy']) : '';
		if (!taxonomy_exists($taxonomy)) {
			return Envelope::error('invalid_taxonomy', 'Unknown taxonomy: ' . $taxonomy);
		}
		$result = wp_insert_term(
			sanitize_text_field($args['name']),
			$taxonomy,
			[
				'slug'        => isset($args['slug']) ? sanitize_title($args['slug']) : '',
				'description' => isset($args['description']) ? sanitize_text_field($args['description']) : '',
				'parent'      => (int) ($args['parent'] ?? 0),
			]
		);
		if (is_wp_error($result)) {
			return Envelope::error('create_failed', $result->get_error_message());
		}
		$term = get_term($result['term_id']);
		return Envelope::success('Created term ' . $result['term_id'] . '.', Support::term($term));
	}

	public static function get_taxonomies(array $args)
	{
		$taxonomies = get_taxonomies(['public' => true], 'objects');
		$out        = [];
		foreach ($taxonomies as $tax) {
			$out[] = ['slug' => $tax->name, 'label' => $tax->label, 'hierarchical' => (bool) $tax->hierarchical];
		}
		return Envelope::success(sprintf('Found %d public taxonomy(ies).', count($out)), ['taxonomies' => $out]);
	}

	/**
	 * @return array<string,mixed>
	 */
	private static function list_taxonomy(string $taxonomy, array $args, int $number = 100, int $offset = 0)
	{
		$terms = get_terms([
			'taxonomy'   => $taxonomy,
			'hide_empty' => !empty($args['hide_empty']),
			'search'     => isset($args['search']) ? sanitize_text_field($args['search']) : '',
			'number'     => $number,
			'offset'     => $offset,
		]);
		if (is_wp_error($terms)) {
			return Envelope::error('query_failed', $terms->get_error_message());
		}
		$out = array_map([Support::class, 'term'], $terms);
		return Envelope::success(sprintf('Found %d term(s) in %s.', count($out), $taxonomy), ['terms' => $out]);
	}
}
