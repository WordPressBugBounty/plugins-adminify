<?php
/**
 * Site, users, options, media, menus, comments, meta and undo tools.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\MCP\Tools
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\MCP\Tools;

use PXLBSAdminify\Inc\Admin\Features\MCP\Settings;
use PXLBSAdminify\Inc\Admin\Features\MCP\Server\ApprovalStore;
use PXLBSAdminify\Inc\Admin\Features\MCP\Server\Envelope;
use PXLBSAdminify\Inc\Admin\Features\MCP\Server\UndoStore;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

/**
 * Site-level tools.
 */
class SiteTools
{
	/** Option names that can never be written, regardless of settings. */
	const OPTION_DENYLIST_EXACT = ['siteurl', 'home', 'admin_email', 'template', 'stylesheet', 'active_plugins'];

	/** Substrings that mark an option as too sensitive to write. */
	const OPTION_DENYLIST_SUBSTR = ['secret', 'key', 'pass', 'salt', 'token', 'pxlbsadminify_mcp', 'user_roles', 'capabilities'];

	/** Options writable by default (extendable via filter + settings). */
	const DEFAULT_WRITABLE = ['blogname', 'blogdescription', 'posts_per_page', 'date_format', 'time_format', 'start_of_week'];

	/**
	 * @return array<int,array<string,mixed>>
	 */
	public static function tools(): array
	{
		return [
			[
				'name'        => 'wp_get_site_info',
				'description' => 'Site metadata: name, description, URL, language, timezone, versions.',
				'cap'         => 'read',
				'inputSchema' => Support::empty_schema(),
				'callback'    => [self::class, 'get_site_info'],
			],
			[
				'name'        => 'wp_get_site_status',
				'description' => 'Environment diagnostic: PHP/MySQL versions, memory, active plugins/theme counts.',
				'cap'         => 'manage_options',
				'inputSchema' => Support::empty_schema(),
				'callback'    => [self::class, 'get_site_status'],
			],
			[
				'name'        => 'wp_search',
				'description' => 'Search across content types, with optional excerpts.',
				'cap'         => 'read',
				'inputSchema' => [
					'type'       => 'object',
					'properties' => [
						'query'    => ['type' => 'string'],
						'type'     => ['type' => 'array', 'description' => 'Post types to search. Default post + page.'],
						'per_page' => ['type' => 'integer'],
					],
					'required'   => ['query'],
				],
				'callback'    => [self::class, 'search'],
			],
			[
				'name'        => 'wp_get_users',
				'description' => 'List users (id, display name, role, post count). No emails or logins.',
				'cap'         => 'list_users',
				'inputSchema' => [
					'type'       => 'object',
					'properties' => ['role' => ['type' => 'string'], 'per_page' => ['type' => 'integer'], 'search' => ['type' => 'string']],
				],
				'callback'    => [self::class, 'get_users'],
			],
			[
				'name'        => 'wp_get_option',
				'description' => 'Read a single option value (admin only).',
				'cap'         => 'manage_options',
				'inputSchema' => [
					'type'       => 'object',
					'properties' => ['name' => ['type' => 'string']],
					'required'   => ['name'],
				],
				'callback'    => [self::class, 'get_option'],
			],
			[
				'name'        => 'wp_update_option',
				'description' => 'Update an allowlisted option. Requires the option-writes toggle to be on.',
				'cap'         => 'manage_options',
				'destructive' => true,
				'inputSchema' => [
					'type'       => 'object',
					'properties' => ['name' => ['type' => 'string'], 'value' => ['description' => 'Any JSON value.']],
					'required'   => ['name', 'value'],
				],
				'callback'    => [self::class, 'update_option'],
			],
			[
				'name'        => 'wp_get_media',
				'description' => 'List media attachments.',
				'cap'         => 'upload_files',
				'inputSchema' => [
					'type'       => 'object',
					'properties' => ['per_page' => ['type' => 'integer'], 'page' => ['type' => 'integer'], 'mime_type' => ['type' => 'string']],
				],
				'callback'    => [self::class, 'get_media'],
			],
			[
				'name'        => 'wp_get_menus',
				'description' => 'List navigation menus.',
				'cap'         => 'edit_theme_options',
				'inputSchema' => Support::empty_schema(),
				'callback'    => [self::class, 'get_menus'],
			],
			[
				'name'        => 'wp_get_comments',
				'description' => 'List comments, optionally by status or post.',
				'cap'         => 'moderate_comments',
				'inputSchema' => [
					'type'       => 'object',
					'properties' => ['status' => ['type' => 'string'], 'post_id' => ['type' => 'integer'], 'per_page' => ['type' => 'integer']],
				],
				'callback'    => [self::class, 'get_comments'],
			],
			[
				'name'        => 'wp_approve_comment',
				'description' => 'Approve a pending comment.',
				'cap'         => 'moderate_comments',
				'destructive' => true,
				'inputSchema' => [
					'type'       => 'object',
					'properties' => ['id' => ['type' => 'integer']],
					'required'   => ['id'],
				],
				'callback'    => [self::class, 'approve_comment'],
			],
			[
				'name'        => 'wp_get_post_meta',
				'description' => 'Read post meta.',
				'cap'         => 'edit_posts',
				'inputSchema' => [
					'type'       => 'object',
					'properties' => ['post_id' => ['type' => 'integer'], 'key' => ['type' => 'string']],
					'required'   => ['post_id'],
				],
				'callback'    => [self::class, 'get_post_meta'],
			],
			[
				'name'        => 'wp_update_post_meta',
				'description' => 'Update a post meta value.',
				'access'      => 'drafts',
				'cap'         => 'edit_posts',
				'destructive' => true,
				'inputSchema' => [
					'type'       => 'object',
					'properties' => ['post_id' => ['type' => 'integer'], 'key' => ['type' => 'string'], 'value' => ['description' => 'Any JSON value.']],
					'required'   => ['post_id', 'key', 'value'],
				],
				'callback'    => [self::class, 'update_post_meta'],
			],
			[
				'name'        => 'mcp_check_approval',
				'description' => 'The outcome of a call held for an admin\'s approval: pending, denied, expired, or approved with the call\'s result.',
				'cap'         => 'edit_posts',
				'inputSchema' => [
					'type'       => 'object',
					'properties' => ['id' => ['type' => 'string', 'description' => 'The approval_id the held call returned.']],
					'required'   => ['id'],
				],
				'callback'    => [self::class, 'check_approval'],
			],
			[
				'name'        => 'mcp_undo_last_operation',
				'description' => 'Reverse a prior destructive tool call using the undo token it returned.',
				'access'      => 'drafts',
				'cap'         => 'edit_posts',
				'inputSchema' => [
					'type'       => 'object',
					'properties' => [
						'token' => ['type' => 'string'],
						'force' => ['type' => 'boolean', 'description' => 'Undo even though the post was edited since.'],
					],
					'required'   => ['token'],
				],
				'callback'    => [self::class, 'undo'],
			],
		];
	}

	public static function get_site_info(array $args)
	{
		return Envelope::success('Site information.', [
			'name'        => get_bloginfo('name'),
			'description' => get_bloginfo('description'),
			'url'         => home_url(),
			'admin_url'   => admin_url(),
			'language'    => get_bloginfo('language'),
			'timezone'    => wp_timezone_string(),
			'wp_version'  => get_bloginfo('version'),
		]);
	}

	public static function get_site_status(array $args)
	{
		global $wpdb;
		return Envelope::success('Environment diagnostic.', [
			'php_version'    => PHP_VERSION,
			'mysql_version'  => $wpdb->db_version(),
			'wp_version'     => get_bloginfo('version'),
			'memory_limit'   => ini_get('memory_limit'),
			'active_plugins' => count((array) get_option('active_plugins', [])),
			'active_theme'   => wp_get_theme()->get('Name'),
			'multisite'      => is_multisite(),
		]);
	}

	public static function search(array $args)
	{
		$types = isset($args['type']) && is_array($args['type'])
			? array_map('sanitize_key', $args['type'])
			: ['post', 'page'];
		// Only types this user may list: a published post of a hidden type is still hidden.
		$types = array_values(array_filter($types, [Support::class, 'listable_type']));
		if (!$types) {
			return Envelope::error('forbidden', 'You cannot search those post types.');
		}

		$query = new \WP_Query([
			's'              => sanitize_text_field($args['query']),
			'post_type'      => $types,
			'posts_per_page' => min(50, max(1, (int) ($args['per_page'] ?? 10))),
			'post_status'    => 'publish',
		]);
		$hits = array_map([Support::class, 'post'], Support::readable($query->posts));
		return Envelope::success(sprintf('Found %d result(s).', $query->found_posts), ['results' => $hits, 'total' => (int) $query->found_posts]);
	}

	public static function get_users(array $args)
	{
		$users = get_users([
			'role'    => isset($args['role']) ? sanitize_key($args['role']) : '',
			'number'  => min(100, max(1, (int) ($args['per_page'] ?? 20))),
			'search'  => isset($args['search']) ? '*' . sanitize_text_field($args['search']) . '*' : '',
		]);
		$out = [];
		foreach ($users as $user) {
			$out[] = [
				'id'           => $user->ID,
				'display_name' => $user->display_name,
				'roles'        => $user->roles,
				'post_count'   => (int) count_user_posts($user->ID),
			];
		}
		return Envelope::success(sprintf('Found %d user(s).', count($out)), ['users' => $out]);
	}

	public static function get_option(array $args)
	{
		$name = isset($args['name']) ? sanitize_key($args['name']) : '';
		if (self::is_denied_option($name)) {
			return Envelope::error('forbidden', 'That option is not readable via MCP.');
		}
		return Envelope::success('Option ' . $name . '.', ['name' => $name, 'value' => get_option($name)]);
	}

	public static function update_option(array $args)
	{
		$name = isset($args['name']) ? sanitize_key($args['name']) : '';

		if (!Settings::get('allow_option_writes', false)) {
			return Envelope::error('writes_disabled', 'Option writes are disabled. Enable them in Adminify → MCP settings.');
		}
		if (self::is_denied_option($name)) {
			return Envelope::error('forbidden', 'That option cannot be written via MCP.');
		}
		if (!in_array($name, self::writable_options(), true)) {
			return Envelope::error('not_writable', 'Add "' . $name . '" to the writable-options allowlist first.');
		}

		$prior = get_option($name);
		update_option($name, $args['value']);

		$undo = UndoStore::store([
			'op'           => 'wp_update_option',
			'summary'      => 'Restore option ' . $name . ' to its prior value.',
			'target'       => ['option' => $name],
			'pre_op_state' => ['value' => $prior],
		]);

		return Envelope::success('Updated option ' . $name . '.', ['name' => $name], $undo);
	}

	public static function get_media(array $args)
	{
		$query = new \WP_Query([
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => min(100, max(1, (int) ($args['per_page'] ?? 20))),
			'paged'          => max(1, (int) ($args['page'] ?? 1)),
			'post_mime_type' => isset($args['mime_type']) ? sanitize_text_field($args['mime_type']) : '',
		]);
		$out = [];
		foreach ($query->posts as $attachment) {
			$out[] = [
				'id'        => $attachment->ID,
				'title'     => get_the_title($attachment),
				'mime_type' => $attachment->post_mime_type,
				'url'       => wp_get_attachment_url($attachment->ID),
				'alt'       => get_post_meta($attachment->ID, '_wp_attachment_image_alt', true),
			];
		}
		return Envelope::success(sprintf('Found %d attachment(s).', $query->found_posts), ['media' => $out, 'total' => (int) $query->found_posts]);
	}

	public static function get_menus(array $args)
	{
		$menus = wp_get_nav_menus();
		$out   = [];
		foreach ($menus as $menu) {
			$out[] = ['id' => $menu->term_id, 'name' => $menu->name, 'slug' => $menu->slug, 'count' => $menu->count];
		}
		return Envelope::success(sprintf('Found %d menu(s).', count($out)), ['menus' => $out]);
	}

	public static function get_comments(array $args)
	{
		$comments = get_comments([
			'status'  => isset($args['status']) ? sanitize_key($args['status']) : 'all',
			'post_id' => (int) ($args['post_id'] ?? 0),
			'number'  => min(100, max(1, (int) ($args['per_page'] ?? 20))),
		]);
		$out = [];
		foreach ($comments as $comment) {
			$out[] = [
				'id'       => (int) $comment->comment_ID,
				'post_id'  => (int) $comment->comment_post_ID,
				'author'   => $comment->comment_author,
				'content'  => $comment->comment_content,
				'approved' => $comment->comment_approved,
				'date'     => $comment->comment_date_gmt,
			];
		}
		return Envelope::success(sprintf('Found %d comment(s).', count($out)), ['comments' => $out]);
	}

	public static function approve_comment(array $args)
	{
		$id = (int) ($args['id'] ?? 0);
		if (!get_comment($id)) {
			return Envelope::error('not_found', 'No comment with ID ' . $id);
		}
		$ok = wp_set_comment_status($id, 'approve');
		if (!$ok) {
			return Envelope::error('approve_failed', 'Could not approve comment ' . $id);
		}
		return Envelope::success('Approved comment ' . $id . '.', ['id' => $id]);
	}

	public static function get_post_meta(array $args)
	{
		$post_id = Support::post_id($args);
		if (!get_post($post_id)) {
			return Envelope::error('not_found', 'No post with ID ' . $post_id);
		}
		// Meta is the editor's to see, and protected keys (tokens, internals) are nobody's here.
		if (!current_user_can('edit_post', $post_id)) {
			return Envelope::error('forbidden', 'You cannot read the meta of post ' . $post_id);
		}
		$key = isset($args['key']) ? sanitize_text_field($args['key']) : '';
		if ('' !== $key && is_protected_meta($key, 'post')) {
			return Envelope::error('invalid_key', 'A non-protected meta key is required.');
		}
		$value = '' !== $key ? get_post_meta($post_id, $key, true) : array_filter(
			(array) get_post_meta($post_id),
			static function ($name) {
				return !is_protected_meta((string) $name, 'post');
			},
			ARRAY_FILTER_USE_KEY
		);
		return Envelope::success('Post meta for ' . $post_id . '.', ['post_id' => $post_id, 'key' => $key, 'value' => $value]);
	}

	public static function update_post_meta(array $args)
	{
		$post_id = Support::post_id($args);
		if (!current_user_can('edit_post', $post_id)) {
			return Envelope::error('forbidden', 'You cannot edit post ' . $post_id);
		}
		$key = isset($args['key']) ? sanitize_text_field($args['key']) : '';
		// Protected keys, and keys a plugin registered with an auth callback that says no.
		if ('' === $key || is_protected_meta($key, 'post') || !current_user_can('edit_post_meta', $post_id, $key)) {
			return Envelope::error('invalid_key', 'A non-protected meta key is required.');
		}
		$prior = get_post_meta($post_id, $key, true);
		update_post_meta($post_id, $key, $args['value']);

		$undo = UndoStore::store([
			'op'           => 'wp_update_post_meta',
			'summary'      => sprintf('Restore meta "%s" on post %d.', $key, $post_id),
			'target'       => ['post_id' => $post_id, 'key' => $key],
			'pre_op_state' => ['value' => $prior],
		]);

		return Envelope::success(sprintf('Updated meta "%s" on post %d.', $key, $post_id), ['post_id' => $post_id, 'key' => $key], $undo);
	}

	public static function undo(array $args)
	{
		$token    = isset($args['token']) ? sanitize_text_field($args['token']) : '';
		$snapshot = UndoStore::read($token);
		if (!$snapshot) {
			return Envelope::error('undo_unavailable', 'Undo token not found, expired, or already consumed.');
		}

		$op    = (string) ($snapshot['op'] ?? '');
		$state = (array) ($snapshot['pre_op_state'] ?? []);
		$ok    = false;

		switch ($op) {
			case 'wp_create_post':
				$post_id = (int) ($snapshot['target']['post_id'] ?? 0);
				$edited  = self::edited_since($snapshot, $args);
				if ($edited) {
					return $edited;
				}
				if (current_user_can('delete_post', $post_id) && get_post($post_id)) {
					$ok = 'trash' === get_post_status($post_id) || (bool) wp_trash_post($post_id);
				}
				break;

			case 'toggle_plugin':
				$plugin = (string) ($snapshot['target']['plugin'] ?? '');
				if (current_user_can('activate_plugins') && '' !== $plugin) {
					require_once ABSPATH . 'wp-admin/includes/plugin.php';
					if (empty($state['active'])) {
						deactivate_plugins($plugin);
						$ok = true;
					} else {
						$ok = !is_wp_error(activate_plugin($plugin));
					}
				}
				break;

			case 'wp_update_post':
				$post_id = (int) ($snapshot['target']['post_id'] ?? 0);
				$edited  = self::edited_since($snapshot, $args);
				if ($edited) {
					return $edited;
				}
				if (current_user_can('edit_post', $post_id) && $state) {
					$ok = !is_wp_error(wp_update_post(array_merge(['ID' => $post_id], $state), true));
				}
				break;

			case 'wp_update_post_meta':
				$post_id = (int) ($snapshot['target']['post_id'] ?? 0);
				$key     = (string) ($snapshot['target']['key'] ?? '');
				if (current_user_can('edit_post', $post_id) && '' !== $key) {
					update_post_meta($post_id, $key, $state['value'] ?? '');
					$ok = true;
				}
				break;

			case 'wp_update_option':
				$option = (string) ($snapshot['target']['option'] ?? '');
				if (current_user_can('manage_options') && '' !== $option) {
					update_option($option, $state['value'] ?? '');
					$ok = true;
				}
				break;

			case 'wp_update_extension':
				$kind = (string) ($snapshot['target']['kind'] ?? '');
				if (current_user_can('plugin' === $kind ? 'update_plugins' : 'update_themes')) {
					$rolled = UpdateTools::roll_back($kind, (string) ($snapshot['target']['slug'] ?? ''), (string) ($state['version'] ?? ''));
					if (is_wp_error($rolled)) {
						return Envelope::error('undo_failed', $rolled->get_error_message());
					}
					$ok = true;
				}
				break;

			default:
				// Tools acting through the panel's routes undo by replaying requests (AdminRest).
				if (isset($state['requests'])) {
					$ok = AdminRest::replay($snapshot);
					break;
				}
				/**
				 * Undo an operation of a tool added through pxlbsadminify_mcp_tool_definitions.
				 *
				 * @param bool|\WP_Error|null $done     Null until a handler knows the op.
				 * @param string              $op       The tool that made the change.
				 * @param array               $snapshot What UndoStore kept.
				 */
				$done = apply_filters('pxlbsadminify_mcp_undo', null, $op, $snapshot);
				if (is_wp_error($done)) {
					return Envelope::error('undo_failed', $done->get_error_message());
				}
				if (null !== $done) {
					$ok = (bool) $done;
					break;
				}
				return Envelope::error('undo_unsupported', 'This operation cannot be undone automatically.');
		}

		if (!$ok) {
			return Envelope::error('undo_failed', 'Could not restore the prior state.');
		}

		UndoStore::delete($token);
		return Envelope::success('Reversed ' . $op . '.', ['op' => $op]);
	}

	/** The changed_since error when someone edited the post after this change and force is not set. */
	private static function edited_since(array $snapshot, array $args): ?array
	{
		$post_id = (int) ($snapshot['target']['post_id'] ?? 0);
		// The snapshot is taken after the change: a later modified time is someone else's edit.
		if (empty($args['force']) && (int) get_post_modified_time('U', true, $post_id) > (int) ($snapshot['created_at'] ?? 0)) {
			return Envelope::error('changed_since', 'Post ' . $post_id . ' was edited after this change, and undoing it would overwrite that edit. Pass force=true to undo anyway.');
		}
		return null;
	}

	public static function check_approval(array $args)
	{
		$request = ApprovalStore::get(isset($args['id']) ? (string) $args['id'] : '');
		// Only the user who asked may read the outcome.
		if (!$request || (int) $request['user_id'] !== get_current_user_id()) {
			return Envelope::error('approval_not_found', 'No such approval request, or it is no longer kept.');
		}
		if ('approved' !== $request['status']) {
			return Envelope::success('The request is ' . $request['status'] . '.', ['status' => $request['status']]);
		}

		$result                                         = (array) $request['result'];
		$result['structuredContent']                    = (array) ($result['structuredContent'] ?? []);
		$result['structuredContent']['approval_status'] = 'approved';
		return $result;
	}

	private static function is_denied_option(string $name): bool
	{
		if (in_array($name, self::OPTION_DENYLIST_EXACT, true)) {
			return true;
		}
		foreach (self::OPTION_DENYLIST_SUBSTR as $needle) {
			if (false !== strpos($name, $needle)) {
				return true;
			}
		}
		return false;
	}

	/**
	 * @return string[]
	 */
	private static function writable_options(): array
	{
		$configured = (array) Settings::get('writable_options', []);
		$all        = array_merge(self::DEFAULT_WRITABLE, $configured);

		/**
		 * Filter the option-name allowlist for wp_update_option.
		 *
		 * @param string[] $all
		 */
		$all = apply_filters('pxlbsadminify_mcp_writable_options', $all);
		return array_values(array_unique(array_map('sanitize_key', $all)));
	}
}
