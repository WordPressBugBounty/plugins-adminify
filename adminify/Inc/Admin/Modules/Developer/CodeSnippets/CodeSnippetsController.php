<?php
/**
 * Code Snippets' REST route.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Developer\CodeSnippets
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Developer\CodeSnippets;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\API\Controllers\BaseController;
use PXLBSAdminify\Inc\Admin\Modules\Developer\CodeSnippets\Services\Runner;
use PXLBSAdminify\Inc\Admin\Modules\Developer\CodeSnippets\Services\Store;
use PXLBSAdminify\Inc\Admin\Modules\Developer\CodeSnippets\Services\Validator;
use WP_REST_Request;

/**
 * REST API for the Code Snippets screen under adminify/v2/code-snippets, one snippet at a time.
 * PHP is validated before saving; a failure returns 422 with the message and `data.line`.
 */
class CodeSnippetsController extends BaseController {

	/** Picker kinds that are searched: one post type or taxonomy, or any of the public ones. */
	const KINDS = array( 'post', 'page', 'category', 'post_tag', 'any', 'term' );

	/** Results per search. */
	const LIMIT = 50;

	/** A snippet's id, in a route. */
	const ID = '(?P<id>[a-z0-9_-]+)';

	/**
	 * @var CodeSnippets
	 */
	private $module;

	/**
	 * @param CodeSnippets $module Whose snippets these are.
	 */
	public function __construct( CodeSnippets $module ) {
		parent::__construct();
		$this->module = $module;
	}

	public function register_routes(): void {
		$routes = array(
			array( '/code-snippets/items', 'GET', 'items' ),
			array( '/code-snippets/items', 'POST', 'create' ),
			array( '/code-snippets/items/' . self::ID, 'GET', 'item' ),
			array( '/code-snippets/items/' . self::ID, 'POST', 'update' ),
			array( '/code-snippets/items/' . self::ID, 'DELETE', 'delete' ),
			array( '/code-snippets/items/' . self::ID . '/status', 'POST', 'status' ),
			array( '/code-snippets/items/' . self::ID . '/duplicate', 'POST', 'duplicate' ),
			array( '/code-snippets/import', 'POST', 'import' ),
			array( '/code-snippets/safe-mode', 'POST', 'safe_mode' ),
		);
		foreach ( $routes as list( $route, $method, $callback ) ) {
			register_rest_route(
				$this->namespace(),
				$route,
				array(
					'methods'             => $method,
					'callback'            => array( $this, $callback ),
					'permission_callback' => array( $this, 'permission_check' ),
				)
			);
		}

		register_rest_route(
			$this->namespace(),
			'/code-snippets/targets',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_targets' ),
				'permission_callback' => array( $this, 'permission_check' ),
				'args'                => array(
					'kind'    => array(
						'type'     => 'string',
						'enum'     => self::KINDS,
						'required' => true,
					),
					'search'  => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'include' => array(
						'type'    => 'array',
						'items'   => array( 'type' => 'integer' ),
						'default' => array(),
					),
				),
			)
		);
	}

	/**
	 * Whether this user may write PHP that the site will run: trusted with
	 * unfiltered HTML, on a site that lets its code be changed at all.
	 *
	 * @return bool
	 */
	public static function may_write_php(): bool {
		return current_user_can( 'unfiltered_html' ) && wp_is_file_mod_allowed( 'pxlbsadminify_code_snippets' );
	}

	/**
	 * A snippet as the screen is given it.
	 *
	 * @param array<string, mixed> $snippet From CodeSnippets::all().
	 * @param bool                 $code    With its code.
	 * @return array<string, mixed>
	 */
	private function present( array $snippet, bool $code = true ): array {
		$paused            = Runner::paused();
		$snippet['paused'] = $paused[ $snippet['id'] ] ?? '';
		$snippet['lines']  = '' === trim( $snippet['code'] ) ? 0 : substr_count( $snippet['code'], "\n" ) + 1;
		if ( ! $code ) {
			unset( $snippet['code'] );
		}

		return $snippet;
	}

	/**
	 * @param string $id Snippet id.
	 * @return array<string, mixed>|null From CodeSnippets::all().
	 */
	private function find( string $id ): ?array {
		foreach ( $this->module->all() as $snippet ) {
			if ( $id === $snippet['id'] ) {
				return $snippet;
			}
		}

		return null;
	}

	/**
	 * @return \WP_Error
	 */
	private function missing(): \WP_Error {
		return new \WP_Error( 'pxlbsadminify_snippet_not_found', __( 'That snippet is gone.', 'adminify' ), array( 'status' => 404 ) );
	}

	/**
	 * Store one list, or both, and forget what was read of them.
	 *
	 * @param array<string, array<int, array<string, mixed>>> $lists Setting key to snippets.
	 * @return true|\WP_Error
	 */
	private function store( array $lists ) {
		return $this->module->persist( $lists );
	}

	/**
	 * Put a snippet in its list — in place of the one with its id, or at the end.
	 *
	 * @param array<string, mixed> $snippet A cleaned snippet.
	 * @param string               $scope   frontend or admin.
	 * @return true|\WP_Error
	 */
	private function put( array $snippet, string $scope ) {
		if ( ! Store::ready() ) {
			return new \WP_Error(
				'pxlbsadminify_snippet_unwritable',
				/* translators: %s: a folder. */
				sprintf( __( 'Snippets are kept as files in %s, and that folder cannot be written to. Make it writable for the web server, then save again.', 'adminify' ), str_replace( ABSPATH, '', Store::dir() ) ),
				array( 'status' => 500 )
			);
		}

		$key   = CodeSnippets::LISTS[ $scope ];
		$list  = array_values( array_filter( (array) $this->module->settings()[ $key ], 'is_array' ) );
		$found = false;
		foreach ( $list as $at => $one ) {
			if ( ( $one['id'] ?? '' ) === $snippet['id'] ) {
				$list[ $at ] = $snippet;
				$found       = true;
			}
		}
		if ( ! $found ) {
			$list[] = $snippet;
		}

		return $this->store( array( $key => $list ) );
	}

	/**
	 * Clean, check and store what a request sent for one snippet.
	 *
	 * @param array<string, mixed> $incoming The fields sent, over what is stored.
	 * @param string               $scope    frontend or admin.
	 * @param array<string, mixed> $stored   The snippet as stored, or none.
	 * @return array<string, mixed>|\WP_Error The snippet as stored now.
	 */
	private function save( array $incoming, string $scope, array $stored ) {
		$snippet = CodeSnippets::clean( $incoming, $scope, $stored );

		if ( in_array( $snippet['type'], array( 'php', 'html' ), true ) ) {
			if ( ! self::may_write_php() && $snippet['code'] !== (string) ( $stored['code'] ?? '' ) ) {
				return new \WP_Error( 'pxlbsadminify_snippet_forbidden', __( 'You may not write PHP on this site.', 'adminify' ), array( 'status' => 403 ) );
			}

			$checked = Validator::check( $snippet['type'], $snippet['code'], $snippet['active'], $snippet['id'] );
			if ( is_wp_error( $checked ) ) {
				return $checked;
			}
		}

		$snippet['updated'] = time();
		$put                = $this->put( $snippet, $scope );
		if ( is_wp_error( $put ) ) {
			return $put;
		}

		// Saved again, it has passed its checks again: no longer paused.
		Runner::resume( $snippet['id'] );
		Runner::sync_file( $snippet );

		return $this->present( $snippet + array( 'scope' => $scope ) );
	}

	/**
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response
	 */
	public function items( WP_REST_Request $request ) {
		$with = (bool) $request->get_param( 'code' );
		$all  = $this->module->all();

		$groups = array();
		$tags   = array();
		foreach ( $all as $snippet ) {
			if ( '' !== $snippet['group'] ) {
				$groups[ $snippet['group'] ] = true;
			}
			foreach ( $snippet['tags'] as $tag ) {
				$tags[ $tag ] = true;
			}
		}

		return $this->respond(
			array(
				'items'     => array_map(
					function ( $snippet ) use ( $with ) {
						return $this->present( $snippet, $with );
					},
					$all
				),
				'groups'    => array_map( 'strval', array_keys( $groups ) ),
				'tags'      => array_map( 'strval', array_keys( $tags ) ),
				'safe_mode' => ! empty( $this->module->settings()['safe_mode'] ),
			)
		);
	}

	/**
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function item( WP_REST_Request $request ) {
		$snippet = $this->find( (string) $request['id'] );

		return $snippet ? $this->respond( $this->present( $snippet ) ) : $this->missing();
	}

	/**
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function create( WP_REST_Request $request ) {
		$body  = (array) $request->get_json_params();
		$scope = 'admin' === ( $body['scope'] ?? '' ) ? 'admin' : 'frontend';
		$body  = array( 'id' => '' ) + $body;
		// An id of its own: never the place of one that is there.
		if ( '' !== $body['id'] && $this->find( sanitize_key( (string) $body['id'] ) ) ) {
			$body['id'] = '';
		}

		$saved = $this->save( $body, $scope, array() );

		return is_wp_error( $saved ) ? $saved : $this->respond( $saved );
	}

	/**
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function update( WP_REST_Request $request ) {
		$stored = $this->find( (string) $request['id'] );
		if ( ! $stored ) {
			return $this->missing();
		}

		$body  = array( 'id' => $stored['id'] ) + (array) $request->get_json_params() + $stored;
		$saved = $this->save( $body, $stored['scope'], $stored );

		return is_wp_error( $saved ) ? $saved : $this->respond( $saved );
	}

	/**
	 * Switch a snippet on or off. Switched on, PHP is checked as on a save.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function status( WP_REST_Request $request ) {
		$stored = $this->find( (string) $request['id'] );
		if ( ! $stored ) {
			return $this->missing();
		}

		$saved = $this->save( array( 'active' => (bool) $request->get_param( 'active' ) ) + $stored, $stored['scope'], $stored );

		return is_wp_error( $saved ) ? $saved : $this->respond( $saved );
	}

	/**
	 * A copy, switched off, after the one it is of.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function duplicate( WP_REST_Request $request ) {
		$stored = $this->find( (string) $request['id'] );
		if ( ! $stored ) {
			return $this->missing();
		}

		$copy = array(
			'id'     => '',
			/* translators: %s: the snippet's title. */
			'title'  => sprintf( __( '%s (copy)', 'adminify' ), $stored['title'] ),
			'active' => false,
		) + $stored;

		// Its code is the stored one's, whoever copies it.
		$snippet            = CodeSnippets::clean( $copy, $stored['scope'], array(), true );
		$snippet['updated'] = time();
		$put                = $this->put( $snippet, $stored['scope'] );

		return is_wp_error( $put ) ? $put : $this->respond( $this->present( $snippet + array( 'scope' => $stored['scope'] ) ) );
	}

	/**
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function delete( WP_REST_Request $request ) {
		$stored = $this->find( (string) $request['id'] );
		if ( ! $stored ) {
			return $this->missing();
		}

		$key  = CodeSnippets::LISTS[ $stored['scope'] ];
		$list = array_values(
			array_filter(
				(array) $this->module->settings()[ $key ],
				static function ( $one ) use ( $stored ) {
					return is_array( $one ) && ( $one['id'] ?? '' ) !== $stored['id'];
				}
			)
		);

		$done = $this->store( array( $key => $list ) );
		if ( is_wp_error( $done ) ) {
			return $done;
		}

		Runner::resume( $stored['id'] );
		Runner::sync_file( array( 'load_as_file' => false ) + $stored );

		return $this->respond( array( 'deleted' => $stored['id'] ) );
	}

	/**
	 * Snippets from an export, each stored switched off: what was brought in
	 * runs only once someone has looked at it and switched it on.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function import( WP_REST_Request $request ) {
		$body     = (array) $request->get_json_params();
		$imported = array();
		$skipped  = 0;

		foreach ( (array) ( $body['snippets'] ?? array() ) as $snippet ) {
			if ( ! is_array( $snippet ) ) {
				continue;
			}
			$scope = 'admin' === ( $snippet['scope'] ?? ( $body['scope'] ?? '' ) ) ? 'admin' : 'frontend';
			$saved = $this->save(
				array(
					'id'     => '',
					'active' => false,
				) + $snippet,
				$scope,
				array()
			);
			if ( is_wp_error( $saved ) ) {
				++$skipped;
			} else {
				$imported[] = $saved['id'];
			}
		}

		return $this->respond(
			array(
				'imported' => $imported,
				'skipped'  => $skipped,
			)
		);
	}

	/**
	 * Safe mode, on or off: while it is on, no snippet runs.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function safe_mode( WP_REST_Request $request ) {
		$settings              = $this->module->settings();
		$settings['safe_mode'] = (bool) $request->get_param( 'on' );
		$saved                 = \PXLBSAdminify\Inc\Admin\Modules\ModulesManager::instance()->save_module_data( $this->module->id(), $settings );
		$this->module->forget_settings();

		return is_wp_error( $saved ) ? $saved : $this->respond( array( 'safe_mode' => $settings['safe_mode'] ) );
	}

	/**
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response
	 */
	public function get_targets( WP_REST_Request $request ) {
		$kind    = (string) $request['kind'];
		$search  = (string) $request['search'];
		$include = array_values( array_filter( array_map( 'absint', (array) $request['include'] ) ) );
		$items   = array();

		if ( in_array( $kind, array( 'post', 'page', 'any' ), true ) ) {
			$base  = array(
				// Any: every public post type's, for a condition on a single post or page.
				'post_type'     => 'any' === $kind ? array_values( get_post_types( array( 'public' => true ) ) ) : $kind,
				'post_status'   => array( 'publish', 'private', 'future' ),
				'orderby'       => 'title',
				'order'         => 'ASC',
				'no_found_rows' => true,
			);
			$posts = get_posts(
				$base + array(
					's'              => $search,
					'posts_per_page' => self::LIMIT,
				)
			);
			if ( $include ) {
				$posts = array_merge(
					$posts,
					get_posts(
						$base + array(
							'post__in'       => $include,
							'posts_per_page' => count( $include ),
						)
					)
				);
			}
			foreach ( $posts as $post ) {
				$items[ $post->ID ] = array(
					'value' => (string) $post->ID,
					'label' => '' !== $post->post_title ? $post->post_title : '#' . $post->ID,
				);
			}
		} else {
			$base  = array(
				// Term: every public taxonomy's, for a condition on a term's page.
				'taxonomy'   => 'term' === $kind ? array_values( array_diff( get_taxonomies( array( 'public' => true ) ), array( 'post_format' ) ) ) : $kind,
				'hide_empty' => false,
			);
			$terms = get_terms(
				$base + array(
					'search' => $search,
					'number' => self::LIMIT,
				)
			);
			$terms = is_array( $terms ) ? $terms : array();
			if ( $include ) {
				$picked = get_terms( $base + array( 'include' => $include ) );
				$terms  = array_merge( $terms, is_array( $picked ) ? $picked : array() );
			}
			foreach ( $terms as $term ) {
				$items[ $term->term_id ] = array(
					'value' => (string) $term->term_id,
					'label' => $term->name,
				);
			}
		}

		return $this->respond( array_values( $items ) );
	}
}
