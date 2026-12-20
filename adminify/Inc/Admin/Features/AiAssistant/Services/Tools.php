<?php
/**
 * WordPress abilities the assistant may use.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\AiAssistant
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\AiAssistant\Services;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Features\MCP\LogStore;
use PXLBSAdminify\Inc\Admin\Features\MCP\Server\UndoStore;
use PXLBSAdminify\Inc\Admin\Features\MCP\Tools\AdminRest;
use PXLBSAdminify\Inc\Admin\Features\MCP\Tools\PostTools;
use PXLBSAdminify\Inc\Admin\Features\MCP\Tools\Registry as McpRegistry;
use PXLBSAdminify\Inc\Admin\Modules\ModuleRegistry;
use PXLBSAdminify\Inc\Admin\Modules\ModuleState;
use PXLBSAdminify\Inc\Admin\Shared\Pro;
use WP_Error;

/**
 * The tools the model may call: `read` tools run at once, `write` tools wait for user approval.
 * Every executor re-checks capability and validates its own arguments.
 */
class Tools
{
	/**
	 * Definitions in a provider-neutral shape.
	 *
	 * @return array<string, array{description: string, type: string, params: array<string, mixed>, required: array<int, string>}>
	 */
	public static function definitions(): array
	{
		return [
			'get_site_overview'  => [
				'description' => 'Snapshot of this WordPress site: versions, active theme, content counts, debug/memory settings, pending updates.',
				'type'        => 'read',
				'params'      => (object) [],
				'required'    => [],
			],
			'list_plugins'       => [
				'description' => 'Every installed plugin with slug/file, version, active state and whether an update is available.',
				'type'        => 'read',
				'params'      => (object) [],
				'required'    => [],
			],
			'list_adminify_modules' => [
				'description' => 'Every WP Adminify module on this site: id, name, category, description, whether it is enabled, and whether it needs Pro. Use this for any question about Adminify modules or features.',
				'type'        => 'read',
				'params'      => (object) [],
				'required'    => [],
			],
			'list_recent_posts'  => [
				'description' => 'The most recently modified posts or pages (id, title, status, type, modified date).',
				'type'        => 'read',
				'params'      => [
					'post_type' => ['type' => 'string', 'description' => 'post, page or any registered type. Default: post.'],
					'count'     => ['type' => 'integer', 'description' => 'How many, 1-10. Default 5.'],
				],
				'required'    => [],
			],
			'search_content'     => [
				'description' => 'Full-text search across posts and pages. Returns id, title, type, status per match.',
				'type'        => 'read',
				'params'      => [
					'query' => ['type' => 'string', 'description' => 'Search terms.'],
				],
				'required'    => ['query'],
			],
			'get_post'           => [
				'description' => 'One post/page by id: title, status, type, and its content (truncated to 8000 characters).',
				'type'        => 'read',
				'params'      => [
					'id' => ['type' => 'integer', 'description' => 'Post id.'],
				],
				'required'    => ['id'],
			],
			'search_media'       => [
				'description' => 'Search this site\'s media library. Returns id, title, file name, mime type, URL, dimensions, alt text and any Adminify folders the file is in. Use it to find an image before writing it into a post.',
				'type'        => 'read',
				'params'      => [
					'query'  => ['type' => 'string', 'description' => 'Words from the title, file name or alt text. Leave empty to list the newest.'],
					'mime'   => ['type' => 'string', 'description' => 'Narrow by type: image, video, audio, application/pdf, or a full mime type.'],
					'folder' => ['type' => 'string', 'description' => 'An Adminify media folder, by name or slug.'],
					'count'  => ['type' => 'integer', 'description' => 'How many, 1-20. Default 10.'],
				],
				'required'    => [],
			],
			'get_media'          => [
				'description' => 'One attachment by id: title, file name, mime type, URL, dimensions, file size, alt text, caption, the sizes WordPress made, the post it is attached to, and its Adminify folders.',
				'type'        => 'read',
				'params'      => [
					'id' => ['type' => 'integer', 'description' => 'Attachment id.'],
				],
				'required'    => ['id'],
			],
			'list_media_folders' => [
				'description' => 'The Adminify media folders on this site, with how many files each holds. Needs the Folders module.',
				'type'        => 'read',
				'params'      => (object) [],
				'required'    => [],
			],
			'search_plugin_directory' => [
				'description' => 'Search the WordPress.org plugin directory by name or words. Returns up to 8 matches: slug, name, author, active installs, rating, last updated. Use the slug with install_plugin.',
				'type'        => 'read',
				'params'      => [
					'query' => ['type' => 'string', 'description' => 'Plugin name or words, e.g. "Localize Pilot".'],
				],
				'required'    => ['query'],
			],
			'install_plugin'     => [
				'description' => 'Install a plugin from the WordPress.org directory by its slug, and optionally activate it on this site. Needs a user who can install plugins (a Super Admin on a network). Requires user approval before it runs.',
				'type'        => 'write',
				'params'      => [
					'slug'     => ['type' => 'string', 'description' => 'The plugin\'s WordPress.org slug, from search_plugin_directory, e.g. akismet.'],
					'activate' => ['type' => 'boolean', 'description' => 'Activate it on this site after installing. Default false.'],
				],
				'required'    => ['slug'],
			],
			'activate_plugin'    => [
				'description' => 'Activate an installed plugin. Requires user approval before it runs.',
				'type'        => 'write',
				'params'      => [
					'plugin' => ['type' => 'string', 'description' => 'Plugin file as reported by list_plugins, e.g. akismet/akismet.php.'],
				],
				'required'    => ['plugin'],
			],
			'deactivate_plugin'  => [
				'description' => 'Deactivate an active plugin. Requires user approval before it runs.',
				'type'        => 'write',
				'params'      => [
					'plugin' => ['type' => 'string', 'description' => 'Plugin file as reported by list_plugins.'],
				],
				'required'    => ['plugin'],
			],
			'enable_module'      => [
				'description' => 'Enable a WP Adminify module. Requires user approval before it runs.',
				'type'        => 'write',
				'params'      => [
					'module' => ['type' => 'string', 'description' => 'Module id as reported by list_adminify_modules, e.g. admin/admin-ui-builder.'],
				],
				'required'    => ['module'],
			],
			'disable_module'     => [
				'description' => 'Disable a WP Adminify module. Requires user approval before it runs.',
				'type'        => 'write',
				'params'      => [
					'module' => ['type' => 'string', 'description' => 'Module id as reported by list_adminify_modules.'],
				],
				'required'    => ['module'],
			],
			'create_draft_post'  => [
				'description' => 'Create a new DRAFT post or page (never published). Requires user approval before it runs.',
				'type'        => 'write',
				'params'      => [
					'title'     => ['type' => 'string', 'description' => 'Post title.'],
					'content'   => ['type' => 'string', 'description' => 'Post content, HTML or block markup.'],
					'post_type' => ['type' => 'string', 'description' => 'post or page. Default post.'],
				],
				'required'    => ['title', 'content'],
			],
		];
	}

	/** Whether a tool needs the user's explicit approval. */
	public static function needs_approval(string $name): bool
	{
		$definitions = self::definitions() + self::mcp();
		return isset($definitions[$name]) && 'write' === $definitions[$name]['type'];
	}

	/** A read tool that ships site data (plugins, content) to the provider. */
	private static function inspects_site(string $name): bool
	{
		return in_array($name, ['get_site_overview', 'list_plugins', 'list_adminify_modules', 'list_recent_posts', 'search_content', 'get_post', 'search_media', 'get_media', 'list_media_folders'], true);
	}

	/**
	 * Tools for this request; site-reading ones are withheld when "share site context" is off.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function available(): array
	{
		// MCP tools read the site too: offered only with "share site context" on.
		return self::own() + (empty(AssistantSettings::instance()->get('share_site_context')) ? [] : self::mcp());
	}

	/**
	 * The assistant's own tools, without the MCP registry's; InboundToolBridge offers these to MCP.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function own(): array
	{
		$definitions = self::definitions();
		if (empty(AssistantSettings::instance()->get('share_site_context'))) {
			foreach (array_keys($definitions) as $name) {
				if (self::inspects_site($name)) {
					unset($definitions[$name]);
				}
			}
		}
		return $definitions;
	}

	/** One human-readable line for the approval card. */
	public static function describe(string $name, array $args): string
	{
		switch ($name) {
			case 'install_plugin':
				return !empty($args['activate'])
					/* translators: %s: plugin slug. */
					? sprintf(__('Install and activate plugin from WordPress.org: %s', 'adminify'), (string) ($args['slug'] ?? ''))
					/* translators: %s: plugin slug. */
					: sprintf(__('Install plugin from WordPress.org: %s', 'adminify'), (string) ($args['slug'] ?? ''));
			case 'activate_plugin':
				/* translators: %s: plugin file. */
				return sprintf(__('Activate plugin: %s', 'adminify'), (string) ($args['plugin'] ?? ''));
			case 'deactivate_plugin':
				/* translators: %s: plugin file. */
				return sprintf(__('Deactivate plugin: %s', 'adminify'), (string) ($args['plugin'] ?? ''));
			case 'enable_module':
				/* translators: %s: module id. */
				return sprintf(__('Enable Adminify module: %s', 'adminify'), (string) ($args['module'] ?? ''));
			case 'disable_module':
				/* translators: %s: module id. */
				return sprintf(__('Disable Adminify module: %s', 'adminify'), (string) ($args['module'] ?? ''));
			case 'create_draft_post':
				/* translators: %s: post title. */
				return sprintf(__('Create a draft: “%s”', 'adminify'), (string) ($args['title'] ?? ''));
			default:
				$json = (string) wp_json_encode($args);
				return $args ? $name . ' ' . (strlen($json) > 300 ? substr($json, 0, 300) . '…' : $json) : $name;
		}
	}

	/**
	 * Run one tool. Returns data for the model (arrays get JSON-encoded by
	 * the loop) or WP_Error.
	 *
	 * @param string               $name Tool name.
	 * @param array<string, mixed> $args Model-supplied arguments (untrusted).
	 * @param bool                 $log  Record it in MCP Activity; false when the MCP server already does.
	 * @return array<string, mixed>|WP_Error
	 */
	public static function execute(string $name, array $args, bool $log = true)
	{
		$started = microtime(true);
		$result  = self::run($name, $args);

		if ($log && class_exists(LogStore::class)) {
			$status = is_wp_error($result) ? 'error' : 'success';
			// Argument names only, never values, as for MCP clients.
			LogStore::log(
				'AI Assistant',
				'tools/call:' . $name,
				['tool' => $name, 'arg_keys' => array_keys($args)],
				['status' => $status, 'latency_ms' => round((microtime(true) - $started) * 1000, 1)],
				$status
			);
		}
		return $result;
	}

	/** @return array<string, mixed>|WP_Error */
	private static function run(string $name, array $args)
	{
		if (!current_user_can('manage_options')) {
			return new WP_Error('ai_forbidden', 'Not allowed.');
		}

		// Re-check consent at execution too, for every path, so a read never leaks with the toggle off.
		if (self::inspects_site($name) && empty(AssistantSettings::instance()->get('share_site_context'))) {
			return new WP_Error('ai_no_consent', 'Site inspection is disabled, the user turned off "Share site context" in AI Assistant settings.');
		}

		switch ($name) {
			case 'get_site_overview':
				return self::site_overview();
			case 'list_plugins':
				return self::plugins();
			case 'list_adminify_modules':
				return self::adminify_modules();
			case 'list_recent_posts':
				return self::recent_posts(
					sanitize_key((string) ($args['post_type'] ?? 'post')),
					max(1, min(10, (int) ($args['count'] ?? 5)))
				);
			case 'search_content':
				return self::search(sanitize_text_field((string) ($args['query'] ?? '')));
			case 'get_post':
				return self::post((int) ($args['id'] ?? 0));
			case 'search_media':
				return self::media_search(
					sanitize_text_field((string) ($args['query'] ?? '')),
					sanitize_text_field((string) ($args['mime'] ?? '')),
					sanitize_text_field((string) ($args['folder'] ?? '')),
					max(1, min(20, (int) ($args['count'] ?? 10)))
				);
			case 'get_media':
				return self::media((int) ($args['id'] ?? 0));
			case 'list_media_folders':
				return self::media_folders();
			case 'search_plugin_directory':
				return self::search_directory(sanitize_text_field((string) ($args['query'] ?? '')));
			case 'install_plugin':
				return self::install_plugin(sanitize_key((string) ($args['slug'] ?? '')), !empty($args['activate']));
			case 'activate_plugin':
				return self::toggle_plugin((string) ($args['plugin'] ?? ''), true);
			case 'deactivate_plugin':
				return self::toggle_plugin((string) ($args['plugin'] ?? ''), false);
			case 'enable_module':
				return self::toggle_module((string) ($args['module'] ?? ''), true);
			case 'disable_module':
				return self::toggle_module((string) ($args['module'] ?? ''), false);
			case 'create_draft_post':
				return self::create_draft(
					sanitize_text_field((string) ($args['title'] ?? '')),
					(string) ($args['content'] ?? ''),
					sanitize_key((string) ($args['post_type'] ?? 'post'))
				);
			default:
				$mcp = self::mcp();
				if (isset($mcp[$name]) && !empty(AssistantSettings::instance()->get('share_site_context'))) {
					return self::run_mcp($name, $args, $mcp[$name]['json_args']);
				}
				return new WP_Error('ai_unknown_tool', 'Unknown tool: ' . $name);
		}
	}

	/* MCP registry tools */

	/**
	 * The MCP server's tools in this class's shape; a write is one the registry calls destructive.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function mcp(): array
	{
		if (!class_exists(McpRegistry::class)) {
			return [];
		}
		$own = self::definitions();
		$out = [];
		foreach (McpRegistry::all() as $name => $def) {
			// The bridge adds our own tools to the registry; approvals here are the chat's card.
			if (isset($own[$name]) || 'mcp_check_approval' === $name) {
				continue;
			}
			$json   = [];
			$schema = (array) ($def['inputSchema'] ?? []);
			$out[$name] = [
				'description' => (string) $def['description'],
				'type'        => McpRegistry::is_destructive($name) ? 'write' : 'read',
				'params'      => self::provider_params((array) ($schema['properties'] ?? []), $json) ?: (object) [],
				'required'    => array_values((array) ($schema['required'] ?? [])),
				'json_args'   => $json,
			];
		}
		return $out;
	}

	/**
	 * Parameters every provider accepts: an untyped value, or an object or array with no inner schema, travels as a JSON string.
	 *
	 * @param string[] $json Filled with the names sent as JSON.
	 */
	private static function provider_params(array $properties, array &$json): array
	{
		$out = [];
		foreach ($properties as $key => $prop) {
			$prop = (array) $prop;
			$type = (string) ($prop['type'] ?? '');
			// No type means any JSON value.
			if ('' === $type || ('object' === $type && empty($prop['properties'])) || ('array' === $type && empty($prop['items']))) {
				$json[]    = $key;
				$out[$key] = ['type' => 'string', 'description' => trim(($prop['description'] ?? '') . ' JSON-encoded' . ('' === $type ? '' : ' ' . $type) . '.')];
				continue;
			}
			$out[$key] = array_intersect_key($prop, array_flip(['type', 'description', 'enum', 'items', 'properties', 'required']));
		}
		return $out;
	}

	/** @return array<string, mixed>|WP_Error */
	private static function run_mcp(string $name, array $args, array $json_args)
	{
		foreach ($json_args as $key) {
			if (isset($args[$key]) && is_string($args[$key])) {
				$args[$key] = json_decode($args[$key], true);
			}
		}
		$result = McpRegistry::execute($name, $args, 'full');
		$data   = (array) ($result['structuredContent'] ?? []);
		if (!empty($result['isError'])) {
			return new WP_Error((string) ($data['error'] ?? 'mcp_tool_error'), (string) ($data['message'] ?? 'The tool failed.'));
		}
		return ['message' => (string) ($result['content'][0]['text'] ?? '')] + $data;
	}

	/* read executors */

	/** The taxonomy Folders puts attachments in. */
	private const MEDIA_FOLDERS = 'media_folder';

	/**
	 * Search the media library, so the assistant can find real images instead of guessing URLs.
	 *
	 * @param string $query  Words, or '' for the newest.
	 * @param string $mime   image | video | audio | a full mime type.
	 * @param string $folder An Adminify media folder, by name or slug.
	 * @param int    $count  1-20.
	 * @return array<string, mixed>
	 */
	private static function media_search(string $query, string $mime, string $folder, int $count): array
	{
		$args = [
			'post_type'           => 'attachment',
			'post_status'         => 'inherit',
			'posts_per_page'      => $count,
			'orderby'             => '' === $query ? 'date' : 'relevance',
			'order'               => 'DESC',
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
		];

		if ('' !== $query) {
			$args['s'] = $query;
		}

		if ('' !== $mime) {
			$args['post_mime_type'] = $mime;
		}

		if ('' !== $folder && taxonomy_exists(self::MEDIA_FOLDERS)) {
			$term = get_term_by('slug', sanitize_title($folder), self::MEDIA_FOLDERS)
				?: get_term_by('name', $folder, self::MEDIA_FOLDERS);

			if (!$term) {
				return ['folder' => $folder, 'found' => 0, 'note' => 'No media folder by that name.', 'media' => []];
			}

			$args['tax_query'] = [[ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one term, on an explicit request.
				'taxonomy' => self::MEDIA_FOLDERS,
				'field'    => 'term_id',
				'terms'    => (int) $term->term_id,
			]];
		}

		$found = [];

		foreach (get_posts($args) as $attachment) {
			$found[] = self::media_row($attachment->ID);
		}

		return ['found' => count($found), 'media' => $found];
	}

	/**
	 * One attachment, in full.
	 *
	 * @param int $id Attachment id.
	 * @return array<string, mixed>|WP_Error
	 */
	private static function media(int $id)
	{
		if ($id < 1 || 'attachment' !== get_post_type($id)) {
			return new WP_Error('ai_not_attachment', 'No attachment with that id.');
		}

		$row  = self::media_row($id);
		$meta = wp_get_attachment_metadata($id);
		$file = (string) get_attached_file($id);
		$post = (int) wp_get_post_parent_id($id);

		$row['caption']     = (string) wp_get_attachment_caption($id);
		$row['description'] = (string) get_post_field('post_content', $id);
		$row['bytes']       = '' !== $file && file_exists($file) ? (int) filesize($file) : 0;
		$row['sizes']       = is_array($meta) ? array_keys((array) ($meta['sizes'] ?? [])) : [];
		$row['attached_to'] = $post > 0 ? ['id' => $post, 'title' => get_the_title($post)] : null;

		// A file Adminify's media cleanup has trashed is still a row in the
		// library, but its file is not where the URL says it is.
		$trash = '\\PXLBSAdminify\\Inc\\Admin\\Modules\\Media\\MediaCleanup\\Services\\Trash';

		if (class_exists($trash)) {
			$row['in_adminify_trash'] = (bool) call_user_func([$trash, 'is_trashed'], $id);
		}

		return $row;
	}

	/**
	 * The shape every media answer uses.
	 *
	 * @param int $id Attachment id.
	 * @return array<string, mixed>
	 */
	private static function media_row(int $id): array
	{
		$meta = wp_get_attachment_metadata($id);

		$row = [
			'id'       => $id,
			'title'    => get_the_title($id),
			'file'     => basename((string) get_attached_file($id)),
			'mime'     => (string) get_post_mime_type($id),
			'url'      => (string) wp_get_attachment_url($id),
			'alt'      => (string) get_post_meta($id, '_wp_attachment_image_alt', true),
			'uploaded' => (string) get_post_field('post_date_gmt', $id),
		];

		if (is_array($meta) && isset($meta['width'], $meta['height'])) {
			$row['width']  = (int) $meta['width'];
			$row['height'] = (int) $meta['height'];
		}

		if (taxonomy_exists(self::MEDIA_FOLDERS)) {
			$terms = get_the_terms($id, self::MEDIA_FOLDERS);
			$row['folders'] = is_array($terms) ? wp_list_pluck($terms, 'name') : [];
		}

		return $row;
	}

	/**
	 * The media folders, when the Folders module is on.
	 *
	 * @return array<string, mixed>
	 */
	private static function media_folders(): array
	{
		if (!taxonomy_exists(self::MEDIA_FOLDERS)) {
			return ['folders' => [], 'note' => 'The Adminify Folders module is off, so media is not in folders on this site.'];
		}

		$terms = get_terms([
			'taxonomy'   => self::MEDIA_FOLDERS,
			'hide_empty' => false,
		]);

		if (is_wp_error($terms)) {
			return ['folders' => [], 'note' => $terms->get_error_message()];
		}

		$folders = [];

		foreach ($terms as $term) {
			$folders[] = [
				'name'   => $term->name,
				'slug'   => $term->slug,
				'files'  => (int) $term->count,
				'parent' => (int) $term->parent,
				'id'     => (int) $term->term_id,
			];
		}

		return ['folders' => $folders];
	}

	/** @return array<string, mixed> */
	private static function site_overview(): array
	{
		$theme   = wp_get_theme();
		$updates = get_site_transient('update_plugins');
		$counts  = wp_count_posts();

		return [
			'site'            => get_bloginfo('name'),
			'url'             => home_url(),
			'wordpress'       => get_bloginfo('version'),
			'php'             => PHP_VERSION,
			'theme'           => $theme->get('Name') . ' ' . $theme->get('Version'),
			'multisite'       => is_multisite(),
			'wp_debug'        => defined('WP_DEBUG') && WP_DEBUG,
			'memory_limit'    => ini_get('memory_limit'),
			'published_posts' => isset($counts->publish) ? (int) $counts->publish : 0,
			'active_plugins'  => count((array) get_option('active_plugins', [])),
			'plugin_updates'  => !empty($updates->response) ? count($updates->response) : 0,
			'woocommerce'     => class_exists('WooCommerce'),
			'permalinks'      => get_option('permalink_structure') ?: 'plain',
		];
	}

	/** @return array<int, array<string, mixed>> */
	private static function plugins(): array
	{
		if (!function_exists('get_plugins')) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$updates = get_site_transient('update_plugins');
		$out     = [];
		foreach (get_plugins() as $file => $data) {
			$out[] = [
				'plugin'           => $file,
				'name'             => $data['Name'],
				'version'          => $data['Version'],
				'active'           => is_plugin_active($file),
				'update_available' => !empty($updates->response[$file]),
			];
		}
		return $out;
	}

	/** @return array<string, mixed> */
	private static function adminify_modules(): array
	{
		$state   = ModuleState::instance();
		$modules = [];
		foreach (ModuleRegistry::all() as $id => $entry) {
			$entry     = ModuleRegistry::translate($entry);
			$modules[] = [
				'id'          => $id,
				'name'        => (string) $entry['name'],
				'category'    => (string) ($entry['category'] ?? ''),
				'description' => (string) ($entry['description'] ?? ''),
				'enabled'     => $state->is_enabled($id),
				'pro'         => !empty($entry['pro']),
				'always_on'   => !empty($entry['always_on']),
			];
		}
		return [
			'total'   => count($modules),
			'enabled' => count(array_filter($modules, static fn($m) => $m['enabled'])),
			'modules' => $modules,
		];
	}

	/** @return array<int, array<string, mixed>>|WP_Error */
	private static function recent_posts(string $post_type, int $count)
	{
		if (!post_type_exists($post_type)) {
			return new WP_Error('ai_bad_type', 'Unknown post type: ' . $post_type);
		}
		$out = [];
		foreach (get_posts(['post_type' => $post_type, 'numberposts' => $count, 'orderby' => 'modified', 'post_status' => 'any']) as $post) {
			$out[] = [
				'id'       => $post->ID,
				'title'    => $post->post_title,
				'status'   => $post->post_status,
				'type'     => $post->post_type,
				'modified' => $post->post_modified,
			];
		}
		return $out;
	}

	/** @return array<int, array<string, mixed>>|WP_Error */
	private static function search(string $query)
	{
		if ('' === $query) {
			return new WP_Error('ai_bad_args', 'query is required.');
		}
		$out = [];
		foreach (get_posts(['s' => $query, 'post_type' => ['post', 'page'], 'numberposts' => 10, 'post_status' => 'any']) as $post) {
			$out[] = [
				'id'     => $post->ID,
				'title'  => $post->post_title,
				'type'   => $post->post_type,
				'status' => $post->post_status,
			];
		}
		return $out;
	}

	/** @return array<string, mixed>|WP_Error */
	private static function post(int $id)
	{
		$post = $id > 0 ? get_post($id) : null;
		if (!$post) {
			return new WP_Error('ai_not_found', 'No post with id ' . $id);
		}
		// Only the public content types, and only what this user may read —
		// don't surface private CPTs other plugins register.
		if (!in_array($post->post_type, ['post', 'page'], true)) {
			return new WP_Error('ai_bad_type', 'Only posts and pages can be read: ' . $post->post_type);
		}
		if (!current_user_can('read_post', $id)) {
			return new WP_Error('ai_forbidden', 'Not allowed to read post ' . $id);
		}
		return [
			'id'      => $post->ID,
			'title'   => $post->post_title,
			'status'  => $post->post_status,
			'type'    => $post->post_type,
			'content' => mb_substr((string) $post->post_content, 0, 8000),
		];
	}

	/**
	 * Matches in the WordPress.org plugin directory. Sends only the words
	 * searched for — nothing about this site.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	private static function search_directory(string $query)
	{
		if ('' === $query) {
			return new WP_Error('ai_bad_args', 'Give words to search for.');
		}
		require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
		$found = plugins_api(
			'query_plugins',
			[
				'search'   => $query,
				'per_page' => 8,
				'fields'   => ['short_description' => true, 'icons' => false, 'sections' => false, 'versions' => false],
			]
		);
		if (is_wp_error($found)) {
			return $found;
		}

		$out = [];
		foreach ((array) $found->plugins as $plugin) {
			$plugin = (array) $plugin;
			$out[]  = [
				'slug'           => $plugin['slug'] ?? '',
				'name'           => html_entity_decode((string) ($plugin['name'] ?? ''), ENT_QUOTES),
				'author'         => wp_strip_all_tags((string) ($plugin['author'] ?? '')),
				'active_installs' => (int) ($plugin['active_installs'] ?? 0),
				'rating'         => (int) ($plugin['rating'] ?? 0),
				'last_updated'   => (string) ($plugin['last_updated'] ?? ''),
				'description'    => wp_strip_all_tags((string) ($plugin['short_description'] ?? '')),
			];
		}

		return ['query' => $query, 'plugins' => $out];
	}

	/* write executors (only ever called after user approval) */

	/**
	 * Install a plugin from WordPress.org, as Plugins › Add New does, and
	 * optionally activate it on this site.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	private static function install_plugin(string $slug, bool $activate)
	{
		if (!current_user_can('install_plugins')) {
			return new WP_Error(
				'ai_forbidden',
				is_multisite()
					? 'Only a Super Admin can install plugins on this network, and file changes may be switched off (DISALLOW_FILE_MODS).'
					: 'This user cannot install plugins, or file changes are switched off (DISALLOW_FILE_MODS).'
			);
		}
		if ('' === $slug) {
			return new WP_Error('ai_bad_args', 'Give the plugin\'s WordPress.org slug.');
		}

		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

		$existing = array_keys(get_plugins('/' . $slug));
		if ($existing) {
			$file = $slug . '/' . $existing[0];
			return $activate ? self::toggle_plugin($file, true) + ['installed' => 'already'] : ['plugin' => $file, 'installed' => 'already', 'active' => is_plugin_active($file)];
		}

		$info = plugins_api('plugin_information', ['slug' => $slug, 'fields' => ['sections' => false]]);
		if (is_wp_error($info)) {
			return new WP_Error('ai_not_found', 'No plugin with the slug "' . $slug . '" in the WordPress.org directory.');
		}

		// The upgrader writes through the filesystem API: without direct
		// access it would ask for FTP details, which the assistant cannot give.
		if ('direct' !== get_filesystem_method()) {
			return new WP_Error('ai_filesystem', 'This server needs FTP or SSH details to install plugins. Install it from Plugins › Add New Plugin instead.');
		}

		$skin     = new \WP_Ajax_Upgrader_Skin();
		$upgrader = new \Plugin_Upgrader($skin);
		$result   = $upgrader->install($info->download_link);
		if (is_wp_error($result)) {
			return $result;
		}
		if (is_wp_error($skin->result)) {
			return $skin->result;
		}
		if (!$result) {
			$errors = $skin->get_errors();
			return is_wp_error($errors) && $errors->has_errors() ? $errors : new WP_Error('ai_install_failed', 'The plugin could not be installed.');
		}

		$file = (string) $upgrader->plugin_info();
		$out  = [
			'plugin'    => $file,
			'name'      => html_entity_decode((string) $info->name, ENT_QUOTES),
			'version'   => (string) $info->version,
			'installed' => true,
			'active'    => false,
		];
		if ($activate && '' !== $file) {
			$activated = activate_plugin($file);
			if (is_wp_error($activated)) {
				return $out + ['activate_error' => $activated->get_error_message()];
			}
			$out['active'] = is_plugin_active($file);
		}

		return $out;
	}

	/** @return array<string, mixed>|WP_Error */
	private static function toggle_plugin(string $plugin, bool $activate)
	{
		if (!function_exists('get_plugins')) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$installed = get_plugins();
		if (!isset($installed[$plugin])) {
			return new WP_Error('ai_not_found', 'Not an installed plugin: ' . $plugin);
		}
		// Never deactivate Adminify itself; matched on its folder, not a loose substring.
		if (defined('PXLBSADMINIFY_BASE') && PXLBSADMINIFY_BASE === $plugin) {
			return new WP_Error('ai_refused', 'Refusing to change Adminify itself.');
		}
		if (defined('PXLBSADMINIFY_SLUG') && strtolower(dirname($plugin)) === strtolower(PXLBSADMINIFY_SLUG)) {
			return new WP_Error('ai_refused', 'Refusing to change Adminify itself.');
		}

		$was_active = is_plugin_active($plugin);
		if ($activate) {
			$result = activate_plugin($plugin);
			if (is_wp_error($result)) {
				return $result;
			}
		} else {
			deactivate_plugins($plugin);
		}

		return self::with_undo([
			'plugin' => $plugin,
			'active' => is_plugin_active($plugin),
			'done'   => true,
		], $was_active === $activate ? null : static function () use ($plugin, $was_active) {
			return UndoStore::store([
				'op'           => 'toggle_plugin',
				'summary'      => ($was_active ? 'Activate ' : 'Deactivate ') . $plugin . ' again.',
				'target'       => ['plugin' => $plugin],
				'pre_op_state' => ['active' => $was_active],
			]);
		});
	}

	/**
	 * Same checks and hook as ModulesManager::set_enabled(), so a toggle from
	 * the assistant behaves exactly like one from the modules panel.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	private static function toggle_module(string $id, bool $enable)
	{
		$module = ModuleRegistry::get($id);
		if (!$module) {
			return new WP_Error('ai_not_found', 'Not an Adminify module: ' . $id);
		}
		if (!empty($module['always_on'])) {
			return new WP_Error('ai_refused', 'This module is always on and cannot be toggled.');
		}
		if (!empty($module['pro']) && !Pro::is_active()) {
			return new WP_Error('ai_refused', 'This module needs an active Pro licence.');
		}
		$state   = ModuleState::instance();
		$changed = $state->set($id, $enable);
		if ($changed) {
			/** This fires from ModulesManager::set_enabled() too — see there. */
			do_action('pxlbsadminify_module_toggled', $id, $enable);
		}

		return self::with_undo([
			'module'  => $id,
			'enabled' => $state->is_enabled($id),
			'done'    => true,
		], $changed ? static function () use ($id, $enable) {
			return AdminRest::undo('enable_module', 'Switch ' . $id . ' back ' . ($enable ? 'off' : 'on') . '.', [
				['POST', '/modules/' . $id, ['enabled' => !$enable]],
			]);
		} : null);
	}

	/** @return array<string, mixed>|WP_Error */
	private static function create_draft(string $title, string $content, string $post_type)
	{
		if ('' === $title || '' === $content) {
			return new WP_Error('ai_bad_args', 'title and content are required.');
		}
		if (!in_array($post_type, ['post', 'page'], true)) {
			$post_type = 'post';
		}

		$id = wp_insert_post([
			'post_title'   => $title,
			'post_content' => wp_kses_post($content),
			'post_status'  => 'draft',
			'post_type'    => $post_type,
		], true);

		if (is_wp_error($id)) {
			return $id;
		}

		return self::with_undo([
			'id'       => $id,
			'status'   => 'draft',
			'edit_url' => get_edit_post_link($id, 'raw'),
		], static function () use ($id) {
			return PostTools::creation_undo(get_post($id));
		});
	}

	/**
	 * Add an undo token, so the change shows in MCP › Recent changes; none while the MCP feature is absent.
	 *
	 * @param callable|null $store Returns UndoStore::store()'s answer; null when nothing changed.
	 */
	private static function with_undo(array $result, ?callable $store): array
	{
		if ($store && class_exists(UndoStore::class)) {
			$result['undo_token'] = $store()['token'];
		}
		return $result;
	}
}
