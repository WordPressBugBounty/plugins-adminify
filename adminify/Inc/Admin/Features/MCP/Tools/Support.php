<?php
/**
 * Shared helpers for shaping tool output.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\MCP\Tools
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\MCP\Tools;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

/**
 * Output shaping helpers.
 */
class Support
{
	/** An input schema with no properties (serializes to {}). */
	public static function empty_schema(): array
	{
		return ['type' => 'object', 'properties' => new \stdClass()];
	}

	/**
	 * Shape a WP_Post into a compact, JSON-safe array.
	 *
	 * @param \WP_Post $post
	 * @return array<string,mixed>
	 */
	public static function post(\WP_Post $post): array
	{
		return [
			'id'            => $post->ID,
			'title'         => get_the_title($post),
			'status'        => $post->post_status,
			'type'          => $post->post_type,
			'slug'          => $post->post_name,
			'excerpt'       => $post->post_excerpt,
			'content_length' => strlen($post->post_content),
			'date'          => $post->post_date_gmt,
			'modified'      => $post->post_modified_gmt,
			'author'        => [
				'id'   => (int) $post->post_author,
				'name' => get_the_author_meta('display_name', (int) $post->post_author),
			],
			'parent'        => (int) $post->post_parent,
			'permalink'     => get_permalink($post),
		];
	}

	/**
	 * Shape a WP_Term.
	 *
	 * @param \WP_Term $term
	 * @return array<string,mixed>
	 */
	public static function term(\WP_Term $term): array
	{
		return [
			'id'          => $term->term_id,
			'name'        => $term->name,
			'slug'        => $term->slug,
			'taxonomy'    => $term->taxonomy,
			'description' => $term->description,
			'count'       => $term->count,
			'parent'      => $term->parent,
		];
	}

	/**
	 * A post type the user may list, or null. One they cannot edit must at least be public.
	 */
	public static function listable_type(string $post_type): ?\WP_Post_Type
	{
		$object = get_post_type_object($post_type);
		if (!$object || (!current_user_can($object->cap->edit_posts) && !is_post_type_viewable($object))) {
			return null;
		}
		return $object;
	}

	/**
	 * The query arguments that keep a list to what this user may see: other people's drafts,
	 * pending and private posts are for who may edit them. Everyone else gets what is
	 * published — or, asking for any other status, their own posts in it.
	 *
	 * @return array<string, mixed> `post_status`, and `author` where the list is the user's own.
	 */
	public static function listable(\WP_Post_Type $object, string $asked): array
	{
		if (current_user_can($object->cap->edit_others_posts)) {
			return ['post_status' => $asked];
		}
		if ('publish' === $asked) {
			return ['post_status' => 'publish'];
		}
		return ['post_status' => $asked, 'author' => get_current_user_id()];
	}

	/**
	 * A post's content is its reader's: not behind a password the user cannot manage,
	 * and not of a type that is neither public nor theirs to edit.
	 */
	public static function may_read_content(\WP_Post $post): bool
	{
		if (!current_user_can('read_post', $post->ID) || !self::listable_type($post->post_type)) {
			return false;
		}
		return '' === (string) $post->post_password || current_user_can('edit_post', $post->ID);
	}

	/**
	 * Only the posts this user may read, whatever the query returned.
	 *
	 * @param \WP_Post[] $posts
	 * @return \WP_Post[]
	 */
	public static function readable(array $posts): array
	{
		return array_values(array_filter($posts, static function ($post) {
			return current_user_can('read_post', $post->ID);
		}));
	}

	/**
	 * The status a user may give a post of this type: publishing, scheduling and
	 * making private need the type's publish right, or it waits for review.
	 */
	public static function writable_status(\WP_Post_Type $object, string $asked): string
	{
		// Anything else (trash has its own tool) is left as a draft for a new post;
		// an update asks is_status() first and changes nothing.
		if (!self::is_status($asked)) {
			return 'draft';
		}
		if (in_array($asked, ['publish', 'future', 'private'], true) && !current_user_can($object->cap->publish_posts)) {
			return 'pending';
		}
		return $asked;
	}

	/** Whether a status is one a tool may set. */
	public static function is_status(string $status): bool
	{
		return in_array($status, ['draft', 'pending', 'publish', 'future', 'private'], true);
	}

	/** Resolve a post id from either `post_id` or `id`. */
	public static function post_id(array $args): int
	{
		return (int) ($args['post_id'] ?? $args['id'] ?? 0);
	}
}
