<?php
/**
 * Code Snippets module.
 *
 * Metadata lives in module.json; a switched-off module's file is never loaded.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Developer\CodeSnippets
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Developer\CodeSnippets;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Modules\SettingsOptions;
use PXLBSAdminify\Inc\Admin\Modules\Developer\CodeSnippets\Services\Conditions;
use PXLBSAdminify\Inc\Admin\Modules\Developer\CodeSnippets\Services\Runner;
use PXLBSAdminify\Inc\Admin\Modules\Developer\CodeSnippets\Services\Store;
use PXLBSAdminify\Inc\Admin\Modules\Developer\CodeSnippets\Services\Validator;
use PXLBSAdminify\Inc\Admin\Shared\Boot;
use PXLBSAdminify\Inc\Admin\Shared\ViteManifest;

/**
 * Code Snippets: your own PHP, HTML, CSS and JS for wp-admin and the site, no file edits needed.
 * Code is stored in files (Store), not settings; conditions and content placement are Pro.
 */
class CodeSnippets extends BaseModule {

	/** Submenu slug under the Adminify menu. */
	const SLUG = 'wp-adminify-code-snippets';

	/** Entry source path — the key this module's bundle has in the manifest. */
	const ENTRY = 'dev/admin/modules/code-snippets/index.tsx';

	/** Global the entry reads its boot data from. */
	const BOOT_GLOBAL = 'PXLBSAdminifyCodeSnippets';

	/** What a snippet holds: Functions (PHP), Content (PHP + HTML), Styles, Scripts. */
	const TYPES = array( 'php', 'html', 'css', 'js' );

	/** The two lists: the setting each is, by the side of the site it runs on. */
	const LISTS = array(
		'frontend' => 'frontend',
		'admin'    => 'snippets',
	);

	/**
	 * Where each snippet type can be placed on each side; the first is the default.
	 * Functions snippets aren't placed: they `run` on their side or `everywhere`.
	 */
	const LOCATIONS = array(
		'frontend' => array(
			'php'  => array( 'run', 'everywhere' ),
			'html' => array( 'footer', 'header', 'body_open', 'before_content', 'after_content', 'shortcode' ),
			'css'  => array( 'header', 'footer', 'before_content', 'after_content' ),
			'js'   => array( 'footer', 'header', 'before_content', 'after_content' ),
		),
		'admin'    => array(
			'php'  => array( 'run', 'everywhere' ),
			'html' => array( 'footer', 'header' ),
			'css'  => array( 'header', 'footer' ),
			'js'   => array( 'footer', 'header' ),
		),
	);

	/** One snippet, as stored. Keep in step with dev/admin/modules/code-snippets/types.ts. */
	const SNIPPET = array(
		'id'           => '',
		'title'        => '',
		'description'  => '',
		'active'       => true,
		'type'         => 'css',
		'code'         => '',
		'location'     => 'header',
		// Lowest first, among the snippets of one request.
		'priority'     => 10,
		'group'        => '',
		'tags'         => array(),
		// CSS and JavaScript: a file of its own under uploads, instead of a tag in the page.
		'load_as_file' => false,
		'condition'    => Conditions::NONE,
		// When it was last saved: a Unix time.
		'updated'      => 0,
	);

	/**
	 * @var Runner|null
	 */
	private $runner = null;

	/**
	 * {@inheritDoc}
	 */
	public function settings_defaults(): array {
		return array(
			'snippets'  => array(),
			'frontend'  => array(),
			// Nothing runs while this is on: the way back from a snippet that broke the site.
			'safe_mode' => false,
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * The lists hold code, so they are cleaned here, per field.
	 */
	public function clean_setting( string $key, $value ) {
		$scope = array_search( $key, self::LISTS, true );
		if ( false === $scope ) {
			return null;
		}

		// Stored snippets by id, with their code: what an untrusted user cannot edit is kept as is.
		$previous = (array) $this->settings()[ $key ];
		$stored   = array();
		foreach ( $previous as $snippet ) {
			if ( is_array( $snippet ) && ! empty( $snippet['id'] ) ) {
				$stored[ (string) $snippet['id'] ] = self::with_code( $snippet );
			}
		}

		$snippets = array();
		foreach ( (array) $value as $snippet ) {
			if ( is_array( $snippet ) ) {
				$id         = isset( $snippet['id'] ) ? (string) $snippet['id'] : '';
				$snippets[] = self::clean( $snippet, (string) $scope, $stored[ $id ] ?? array() );
			}
		}

		// The code goes to the snippets' files; the list is stored without it.
		return Store::keep( $snippets, $previous );
	}

	/**
	 * Store both lists as given — each snippet cleaned, with its code — the
	 * code to files, the rest to the settings.
	 *
	 * @param array<string, array<int, array<string, mixed>>> $lists Setting key to snippets.
	 * @return true|\WP_Error
	 */
	public function persist( array $lists ) {
		$settings = $this->settings();
		foreach ( $lists as $key => $list ) {
			$settings[ $key ] = Store::keep( $list, (array) $settings[ $key ] );
		}

		$saved = \PXLBSAdminify\Inc\Admin\Modules\ModulesManager::instance()->save_module_data( $this->id(), $settings );
		$this->forget_settings();

		return is_wp_error( $saved ) ? $saved : true;
	}

	/**
	 * A stored snippet with its code: from its file, or — stored before
	 * code had files, or when its file could not be written — the settings.
	 *
	 * @param array<string, mixed> $snippet As stored.
	 * @return array<string, mixed>
	 */
	private static function with_code( array $snippet ): array {
		$code            = Store::read( (string) ( $snippet['id'] ?? '' ) );
		$snippet['code'] = null !== $code ? $code : (string) ( $snippet['code'] ?? '' );

		return $snippet;
	}

	/**
	 * Code still in the settings — stored before code had files, or brought
	 * in by an import or a v4 migration — moved out to files, once.
	 *
	 * @return void
	 */
	private function move_code_out(): void {
		$settings = $this->settings();
		$lists    = array();
		foreach ( self::LISTS as $key ) {
			$list = array_values( array_filter( (array) $settings[ $key ], 'is_array' ) );
			foreach ( $list as $snippet ) {
				if ( array_key_exists( 'code', $snippet ) ) {
					$lists[ $key ] = array_map( array( __CLASS__, 'with_code' ), $list );
					break;
				}
			}
		}

		if ( $lists && Store::ready() ) {
			$this->persist( $lists );
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {
		// MenuManager owns the menu: contribute an entry to the modules band.
		add_filter( 'pxlbsadminify_admin_menu_module_items', array( $this, 'menu_item' ) );
		add_action( 'pxlbsadminify_admin_menu_page', array( $this, 'bind_assets' ), 10, 2 );

		$this->move_code_out();
		$this->runner()->start();
	}

	/**
	 * @return Runner
	 */
	public function runner(): Runner {
		if ( null === $this->runner ) {
			$this->runner = new Runner( $this );
		}

		return $this->runner;
	}

	/**
	 * {@inheritDoc}
	 *
	 * The screen's API — CodeSnippetsController.
	 */
	public function register_routes(): void {
		( new CodeSnippetsController( $this ) )->register_routes();
	}

	/**
	 * Every snippet of both lists, whole (every field, legacy ones folded
	 * in), each with the `scope` it runs on.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function all(): array {
		$settings = $this->settings();
		$all      = array();

		foreach ( self::LISTS as $scope => $key ) {
			foreach ( (array) $settings[ $key ] as $snippet ) {
				if ( is_array( $snippet ) ) {
					$all[] = self::whole( self::with_code( $snippet ), $scope ) + array( 'scope' => $scope );
				}
			}
		}

		return $all;
	}

	/**
	 * A stored snippet with every field it can have, for its side.
	 * Old v5.0 `display_on`, `targets` and `device` fields are now conditions.
	 *
	 * @param array<string, mixed> $snippet As stored, or as sent.
	 * @param string               $scope   frontend or admin.
	 * @return array<string, mixed>
	 */
	public static function whole( array $snippet, string $scope ): array {
		$whole = array_merge( self::SNIPPET, array_intersect_key( $snippet, self::SNIPPET ) );

		$whole['type'] = in_array( $whole['type'], self::TYPES, true ) ? $whole['type'] : 'css';
		$places        = self::LOCATIONS[ $scope ][ $whole['type'] ];
		if ( ! in_array( $whole['location'], $places, true ) ) {
			$whole['location'] = $places[0];
		}
		$whole['priority']  = (int) $whole['priority'];
		$whole['code']      = (string) $whole['code'];
		$whole['condition'] = is_array( $whole['condition'] ) ? $whole['condition'] : Conditions::NONE;

		if ( ! Conditions::on( $whole['condition'] ) ) {
			$rules = self::legacy_rules( $snippet );
			if ( $rules ) {
				$whole['condition'] = array(
					'status' => 'yes',
					'items'  => array( $rules ),
				);
			}
		}

		return $whole;
	}

	/**
	 * "Display on" and "Device", as v5.0 stored them, as rules.
	 *
	 * @param array<string, mixed> $snippet A snippet that may still have them.
	 * @return array<int, array<string, mixed>>
	 */
	private static function legacy_rules( array $snippet ): array {
		$rules   = array();
		$targets = array_values( array_filter( array_map( 'strval', array_filter( (array) ( $snippet['targets'] ?? array() ), 'is_scalar' ) ), 'strlen' ) );
		$sources = array(
			'posts'      => 'page_ids',
			'pages'      => 'page_ids',
			'categories' => 'term_ids',
			'tags'       => 'term_ids',
			'post_types' => 'post_type',
		);
		$display = (string) ( $snippet['display_on'] ?? '' );

		if ( isset( $sources[ $display ] ) ) {
			$rules[] = array(
				'source'   => array( 'page', $sources[ $display ] ),
				'operator' => 'in',
				'value'    => $targets,
			);
		}
		if ( in_array( $snippet['device'] ?? '', array( 'desktop', 'mobile' ), true ) ) {
			$rules[] = array(
				'source'   => array( 'device', 'type' ),
				'operator' => '=',
				'value'    => $snippet['device'],
			);
		}

		return $rules;
	}

	/**
	 * Clean one snippet's fields.
	 * Raw code is accepted only from unfiltered_html users or WP-CLI; others keep the stored code.
	 *
	 * @param array<string, mixed> $snippet Incoming snippet.
	 * @param string               $scope   frontend or admin.
	 * @param array<string, mixed> $stored  The same snippet as stored, if it was.
	 * @param bool|null            $trusted Null: ask WordPress.
	 * @return array<string, mixed>
	 */
	public static function clean( array $snippet, string $scope, array $stored = array(), $trusted = null ): array {
		$whole   = self::whole( $snippet, $scope );
		$trusted = null !== $trusted ? $trusted : ( current_user_can( 'unfiltered_html' ) || ( defined( 'WP_CLI' ) && WP_CLI ) );

		$code = Validator::tidy( $whole['type'], $whole['code'] );
		if ( ! $trusted ) {
			$code = isset( $stored['code'] ) ? (string) $stored['code'] : '';
		}

		$files = in_array( $whole['type'], array( 'css', 'js' ), true ) && ! in_array( $whole['location'], array( 'before_content', 'after_content' ), true );

		return array(
			'id'           => sanitize_key( (string) $whole['id'] ) ?: uniqid( 'admin' === $scope ? 's' : 'f' ),
			'title'        => sanitize_text_field( (string) $whole['title'] ),
			'description'  => sanitize_textarea_field( (string) $whole['description'] ),
			'active'       => (bool) $whole['active'],
			'type'         => $whole['type'],
			'code'         => $code,
			'location'     => $whole['location'],
			'priority'     => max( 1, min( 9999, $whole['priority'] ? $whole['priority'] : 10 ) ),
			'group'        => sanitize_text_field( (string) $whole['group'] ),
			'tags'         => array_values( array_unique( array_filter( array_map( 'sanitize_text_field', array_filter( (array) $whole['tags'], 'is_scalar' ) ), 'strlen' ) ) ),
			'load_as_file' => $files && (bool) $whole['load_as_file'],
			'condition'    => Conditions::clean( $whole['condition'] ),
			'updated'      => absint( $whole['updated'] ),
		);
	}

	/**
	 * A Frontend snippet, cleaned. Kept for what calls it by this name (AddonAbsorber).
	 *
	 * @param array<string, mixed> $snippet Incoming snippet.
	 * @param array<string, mixed> $stored  The same snippet as stored.
	 * @param bool|null            $trusted Null: ask WordPress.
	 * @return array<string, mixed>
	 */
	public static function clean_frontend_snippet( array $snippet, array $stored = array(), $trusted = null ) {
		return self::clean( $snippet, 'frontend', $stored, $trusted );
	}

	/**
	 * One snippet as a <style> or <script> tag.
	 *
	 * @param array<string, mixed> $snippet A stored css or js snippet.
	 * @return string
	 */
	public static function render( array $snippet ): string {
		$id   = 'pxlbsadminify-snippet-' . sanitize_key( (string) $snippet['id'] );
		$code = (string) $snippet['code'];

		if ( 'js' === $snippet['type'] ) {
			return wp_get_inline_script_tag( $code, array( 'id' => $id ) ) . "\n";
		}

		// No tags belong in CSS; stripping them is what keeps a stray
		// </style> from ending the block.
		return sprintf( "<style id=\"%s\">\n%s\n</style>\n", esc_attr( $id ), wp_strip_all_tags( $code ) );
	}

	/**
	 * CodeMirror settings per snippet type, as WordPress's own code editors use.
	 * Null when the user turned syntax highlighting off, giving a plain textarea.
	 *
	 * @return array<string, array<string, mixed>>|null Type to settings.
	 */
	private static function code_editors(): ?array {
		$editors = array();
		foreach ( array(
			'php'  => 'application/x-httpd-php',
			'html' => 'application/x-httpd-php',
			'css'  => 'text/css',
			'js'   => 'text/javascript',
		) as $type => $mime ) {
			$settings = wp_enqueue_code_editor( array( 'type' => $mime ) );
			if ( false === $settings ) {
				return null;
			}
			$editors[ $type ] = $settings;
		}

		return $editors;
	}

	/**
	 * This module's entry in the menu's "modules" band.
	 *
	 * @param array $items Entries collected so far.
	 * @return array
	 */
	public function menu_item( $items ) {
		$items['code-snippets'] = array(
			'title'      => esc_html__( 'Code Snippets', 'adminify' ),
			'page_title' => $this->name(),
			'slug'       => self::SLUG,
			'callback'   => array( $this, 'render_page' ),
			'position'   => 11,
		);

		return $items;
	}

	/**
	 * Load this module's assets on its own screen and nowhere else.
	 *
	 * @param string $hook Page hook suffix MenuManager just registered.
	 * @param array  $item The menu item it registered.
	 * @return void
	 */
	public function bind_assets( $hook, array $item ): void {
		if ( self::SLUG !== ( isset( $item['slug'] ) ? $item['slug'] : '' ) ) {
			return;
		}

		add_action(
			'load-' . $hook,
			function () {
				add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
			}
		);
	}

	/** The mount point index.tsx looks for. */
	public function render_page(): void {
		echo '<div id="pxlbsadminify-root"></div>';
	}

	/** Enqueue the built bundle and localize this module's boot data. */
	public function enqueue_assets(): void {
		$entry = ViteManifest::entry( self::ENTRY );
		if ( ! $entry ) {
			return;
		}

		ViteManifest::enqueue_styles( 'pxlbsadminify-code-snippets', $entry );

		// What the conditions pick from.
		$options    = SettingsOptions::collect( array( SettingsOptions::POST_TYPES, SettingsOptions::TAXONOMIES, SettingsOptions::ROLES ) );
		$taxonomies = array();
		foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $taxonomy ) {
			if ( 'post_format' !== $taxonomy->name ) {
				$taxonomies[] = array(
					'slug'  => $taxonomy->name,
					'label' => $taxonomy->labels->singular_name,
				);
			}
		}

		$boot                   = Boot::common();
		$boot['title']          = $this->name();
		$boot['moduleId']       = $this->id();
		$boot['postTypes']      = $options[ SettingsOptions::POST_TYPES ] ?? array();
		$boot['roles']          = $options[ SettingsOptions::ROLES ] ?? array();
		$boot['taxonomies']     = $taxonomies;
		$boot['locations']      = self::LOCATIONS;
		$boot['shortcode']      = Runner::SHORTCODE;
		$boot['unfilteredHtml'] = current_user_can( 'unfiltered_html' );
		// PHP is more than markup: the site must let its code be changed at all.
		$boot['canPhp']         = CodeSnippetsController::may_write_php();
		// Set in wp-config.php: nothing runs, and no switch here can change that.
		$boot['safeConstant']   = defined( Runner::SAFE_CONSTANT ) && constant( Runner::SAFE_CONSTANT );
		// Where the code is kept, when it cannot be written there: nothing new can be saved.
		$boot['storeProblem']   = Store::ready() ? '' : str_replace( ABSPATH, '', Store::dir() );
		$boot['codeEditor']     = self::code_editors();

		$src = ViteManifest::base_url() . $entry['js'];

		add_action(
			'admin_print_footer_scripts',
			function () use ( $src, $boot ) {
				Boot::print_entry( self::BOOT_GLOBAL, $boot, $src );
			}
		);
	}
}
