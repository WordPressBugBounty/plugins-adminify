<?php
/**
 * Running the snippets.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Developer\CodeSnippets\Services
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Developer\CodeSnippets\Services;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\Developer\CodeSnippets\CodeSnippets;

/**
 * Runs every active snippet in its place, lowest priority first; PHP is included, never eval'd.
 * A snippet that throws or fatals is paused, and nothing runs in safe mode.
 */
final class Runner {

	/** Option: paused snippets, id to what went wrong. */
	const PAUSED = 'pxlbsadminify_code_snippets_paused';

	/** [adminify_snippet id="…"] */
	const SHORTCODE = 'adminify_snippet';

	/** define( 'PXLBSADMINIFY_SNIPPETS_SAFE_MODE', true ) in wp-config.php: no snippet runs. */
	const SAFE_CONSTANT = 'PXLBSADMINIFY_SNIPPETS_SAFE_MODE';

	/** ?adminify_snippets_safe=1, for someone who may manage the site: none on that request. */
	const SAFE_QUERY = 'adminify_snippets_safe';

	/** Where on a page each location prints, on the site and in wp-admin. */
	const HOOKS = array(
		'frontend' => array(
			'header'    => 'wp_head',
			'body_open' => 'wp_body_open',
			'footer'    => 'wp_footer',
		),
		'admin'    => array(
			'header' => 'admin_head',
			'footer' => 'admin_footer',
		),
	);

	/** Past everything else in the head or the foot, as snippets always printed: theirs is the last word. */
	const LATE = 9000;

	/**
	 * @var CodeSnippets
	 */
	private $module;

	/**
	 * @var string[] Ids of the snippets running now, innermost last. A fatal error unwinds nothing: what is left is to blame.
	 */
	private static $running = array();

	/**
	 * @var array<string, string> The PHP snippets this request ran: id to type.
	 */
	private static $ran = array();

	/**
	 * @param CodeSnippets $module Whose snippets these are.
	 */
	public function __construct( CodeSnippets $module ) {
		$this->module = $module;
	}

	/**
	 * Whether nothing is to run on this request.
	 *
	 * @return bool
	 */
	public function safe(): bool {
		if ( ( defined( self::SAFE_CONSTANT ) && constant( self::SAFE_CONSTANT ) ) || ! empty( $this->module->settings()['safe_mode'] ) ) {
			return true;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only: which screen this is, and a switch that only ever turns snippets off.
		// Never on this module's own screen: a snippet that breaks wp-admin
		// must not also break the screen that turns it off.
		if ( is_admin() && isset( $_GET['page'] ) && CodeSnippets::SLUG === sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
			return true;
		}

		return isset( $_GET[ self::SAFE_QUERY ] ) && current_user_can( 'manage_options' );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * Paused snippets: id to what went wrong.
	 *
	 * @return array<string, string>
	 */
	public static function paused(): array {
		return array_filter( (array) get_option( self::PAUSED, array() ), 'is_string' );
	}

	/**
	 * Pause a snippet: it is skipped from the next request on, until it is
	 * saved again or reactivated.
	 *
	 * @param string $id      Snippet id.
	 * @param string $message What went wrong.
	 * @return void
	 */
	public static function pause( string $id, string $message ): void {
		$paused        = self::paused();
		$paused[ $id ] = wp_strip_all_tags( str_replace( ABSPATH, '', $message ) );
		update_option( self::PAUSED, $paused, true );
	}

	/**
	 * @param string $id Snippet id.
	 * @return void
	 */
	public static function resume( string $id ): void {
		$paused = self::paused();
		if ( isset( $paused[ $id ] ) ) {
			unset( $paused[ $id ] );
			update_option( self::PAUSED, $paused, true );
		}
	}

	/**
	 * The snippet this request is saving, which is skipped so its old code doesn't clash with the new.
	 *
	 * @return string
	 */
	private static function saving(): string {
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? rawurldecode( (string) wp_unslash( $_SERVER['REQUEST_URI'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- matched against a pattern, never used.

		return 'GET' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) && preg_match( '#code-snippets/items/([a-z0-9_-]+)#', $uri, $match ) && current_user_can( 'manage_options' )
			? $match[1]
			: '';
	}

	/**
	 * The snippets due on this side of the site, lowest priority first.
	 *
	 * @return array<int, array<string, mixed>> Each with `scope`.
	 */
	private function due(): array {
		$paused = self::paused();
		$saving = self::saving();
		$admin  = is_admin();
		$due    = array();

		foreach ( $this->module->all() as $snippet ) {
			if ( ! $snippet['active'] || '' === trim( $snippet['code'] ) || isset( $paused[ $snippet['id'] ] ) || $saving === $snippet['id'] ) {
				continue;
			}
			$here = ( 'admin' === $snippet['scope'] ) === $admin;
			if ( $here || ( 'php' === $snippet['type'] && 'everywhere' === $snippet['location'] ) ) {
				$due[] = $snippet;
			}
		}

		usort(
			$due,
			static function ( $a, $b ) {
				return $a['priority'] <=> $b['priority'];
			}
		);

		return $due;
	}

	/**
	 * Whether a snippet runs on this request. One narrowed by conditions, or
	 * placed around the content, is the Pro half's to answer.
	 *
	 * @param array<string, mixed> $snippet A snippet.
	 * @return bool
	 */
	private function applies( array $snippet ): bool {
		$narrowed = Conditions::on( $snippet['condition'] ) || in_array( $snippet['location'], array( 'before_content', 'after_content' ), true );

		/**
		 * Whether a conditional or content-placed snippet runs on this request.
		 * The free build runs none; the Pro half answers.
		 *
		 * @param bool  $applies False without Pro.
		 * @param array $snippet The stored snippet.
		 */
		return ! $narrowed || (bool) apply_filters( 'pxlbsadminify_module/developer/code_snippets/applies', false, $snippet );
	}

	/**
	 * Hook every snippet due on this request to where it runs.
	 *
	 * @return void
	 */
	public function start(): void {
		add_shortcode( self::SHORTCODE, array( $this, 'shortcode' ) );

		if ( $this->safe() ) {
			return;
		}

		// First: a PHP snippet may run, and end the request, in the loop below.
		register_shutdown_function( array( __CLASS__, 'on_shutdown' ) );

		// While the Header & Footer Scripts add-on still runs — the request
		// it is retired on — it prints the site's snippets itself.
		$retiring = defined( 'HEADERFOOTERSCRIPTS_VER' );
		$side     = is_admin() ? 'admin' : 'frontend';
		$around   = array();

		foreach ( $this->due() as $snippet ) {
			if ( $retiring && 'frontend' === $snippet['scope'] && in_array( $snippet['type'], array( 'css', 'js' ), true ) ) {
				continue;
			}

			$location = $snippet['location'];
			$priority = (int) $snippet['priority'];

			if ( 'php' === $snippet['type'] ) {
				$now = function () use ( $snippet ) {
					if ( $this->applies( $snippet ) ) {
						$this->run( $snippet );
					}
				};
				if ( Conditions::needs_query( $snippet['condition'] ) && ! is_admin() ) {
					add_action( 'wp', $now, $priority );
				} elseif ( did_action( 'after_setup_theme' ) ) {
					// The module is booted on `init`, early: here and now is as
					// soon as there is. (Already in priority order: due().)
					$now();
				} else {
					add_action( 'after_setup_theme', $now, $priority );
				}
				continue;
			}

			if ( in_array( $location, array( 'before_content', 'after_content' ), true ) ) {
				$around[] = $snippet;
				continue;
			}

			if ( 'html' !== $snippet['type'] && $snippet['load_as_file'] && self::file( $snippet )['exists'] ) {
				add_action(
					is_admin() ? 'admin_enqueue_scripts' : 'wp_enqueue_scripts',
					function () use ( $snippet ) {
						if ( $this->applies( $snippet ) ) {
							self::enqueue( $snippet );
						}
					},
					self::LATE + $priority
				);
				continue;
			}

			$hook = self::HOOKS[ $side ][ $location ] ?? '';
			if ( '' !== $hook ) {
				add_action(
					$hook,
					function () use ( $snippet ) {
						if ( $this->applies( $snippet ) ) {
							echo $this->output( $snippet ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a snippet is its author's own code; render() builds the tags.
						}
					},
					( 'html' === $snippet['type'] ? 0 : self::LATE ) + $priority
				);
			}
		}

		if ( $around ) {
			add_filter(
				'the_content',
				function ( $content ) use ( $around ) {
					if ( ! is_singular() || ! in_the_loop() || ! is_main_query() ) {
						return $content;
					}
					$before = '';
					$after  = '';
					foreach ( $around as $snippet ) {
						if ( ! $this->applies( $snippet ) ) {
							continue;
						}
						if ( 'before_content' === $snippet['location'] ) {
							$before .= $this->output( $snippet );
						} else {
							$after .= $this->output( $snippet );
						}
					}

					return $before . $content . $after;
				}
			);
		}
	}

	/**
	 * What a snippet prints: a tag around CSS or JavaScript, or whatever a
	 * Content snippet's own PHP and HTML produce.
	 *
	 * @param array<string, mixed> $snippet A snippet.
	 * @return string
	 */
	private function output( array $snippet ): string {
		if ( 'html' !== $snippet['type'] ) {
			return CodeSnippets::render( $snippet );
		}

		ob_start();
		$this->run( $snippet );

		return (string) ob_get_clean();
	}

	/**
	 * Run a snippet's PHP: include its file. What it throws pauses it, and
	 * the page goes on.
	 *
	 * @param array<string, mixed> $snippet A php or html snippet.
	 * @return void
	 */
	private function run( array $snippet ): void {
		$id   = (string) $snippet['id'];
		$file = Store::path( $id );
		// Code that never got a file (its folder could not be written) is not run.
		if ( ! is_readable( $file ) ) {
			return;
		}

		self::$running[] = $id;
		self::$ran[ $id ] = (string) $snippet['type'];
		$level           = ob_get_level();
		try {
			self::load( $file );
		} catch ( \Throwable $error ) {
			// Whatever it had started buffering is not the page's to print.
			while ( ob_get_level() > $level ) {
				ob_end_clean();
			}
			$line = Store::id_of( $error->getFile() ) === $id ? Store::line( (string) $snippet['type'], $error->getLine() ) : 0;
			self::pause( $id, $error->getMessage() . ( $line ? ' (line ' . $line . ')' : '' ) );
		}
		array_pop( self::$running );
	}

	/**
	 * Include a snippet's file in a scope of its own: no `$this`, no variables of ours.
	 *
	 * @param string $file A snippet's file.
	 * @return void
	 */
	private static function load( string $file ): void {
		include $file;
	}

	/**
	 * After a fatal error, pause the snippet whose file it came from, or else the one running.
	 *
	 * @return void
	 */
	public static function on_shutdown(): void {
		$error = error_get_last();
		if ( ! $error || ! in_array( $error['type'], array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR ), true ) ) {
			return;
		}

		// In a snippet's own file, that is the snippet — whenever it was reached.
		$id = Store::id_of( (string) $error['file'] );
		if ( isset( self::$ran[ $id ] ) ) {
			self::pause( $id, strtok( (string) $error['message'], "\n" ) . ' (line ' . Store::line( self::$ran[ $id ], (int) $error['line'] ) . ')' );
			return;
		}

		// Elsewhere — in WordPress, called from the snippet: the one running.
		if ( self::$running ) {
			self::pause( (string) end( self::$running ), strtok( (string) $error['message'], "\n" ) );
		}
	}

	/**
	 * [adminify_snippet id="…"]: a Content snippet placed by hand.
	 *
	 * @param array<string, string>|string $atts Attributes.
	 * @return string
	 */
	public function shortcode( $atts ): string {
		$id = sanitize_key( (string) ( is_array( $atts ) ? ( $atts['id'] ?? '' ) : '' ) );
		if ( '' === $id || $this->safe() ) {
			return '';
		}

		foreach ( $this->module->all() as $snippet ) {
			if ( $id !== $snippet['id'] ) {
				continue;
			}
			$fits = 'html' === $snippet['type'] && 'shortcode' === $snippet['location'] && $snippet['active'] && ! isset( self::paused()[ $id ] );

			return $fits && $this->applies( $snippet ) ? $this->output( $snippet ) : '';
		}

		return '';
	}

	/**
	 * A CSS or JavaScript snippet's own file, for a browser to load: beside
	 * its code, in uploads/adminify/snippets/.
	 *
	 * @param array<string, mixed> $snippet A snippet.
	 * @return array{path: string, url: string, exists: bool}
	 */
	public static function file( array $snippet ): array {
		$name = sanitize_key( (string) $snippet['id'] ) . ( 'js' === $snippet['type'] ? '.js' : '.css' );
		$path = Store::dir() . '/' . $name;

		return array(
			'path'   => $path,
			'url'    => \PXLBSAdminify\Inc\Admin\Shared\Uploads::url( Store::FOLDER ) . '/' . $name,
			'exists' => is_readable( $path ),
		);
	}

	/**
	 * Write a snippet's file, or remove it: what "load as a file" is set to,
	 * for the code as it is now.
	 *
	 * @param array<string, mixed> $snippet The snippet as stored — or as it was, with `load_as_file` false, to remove its file.
	 * @return void
	 */
	public static function sync_file( array $snippet ): void {
		foreach ( array( 'css', 'js' ) as $type ) {
			$file = self::file( array( 'type' => $type ) + $snippet );
			$keep = $type === $snippet['type'] && ! empty( $snippet['load_as_file'] ) && '' !== trim( (string) $snippet['code'] );

			if ( ! $keep ) {
				if ( $file['exists'] ) {
					wp_delete_file( $file['path'] );
				}
				continue;
			}

			if ( Store::ready() ) {
				// CSS has no tags; stripping them is what render() does inline, too.
				file_put_contents( $file['path'], 'css' === $type ? wp_strip_all_tags( (string) $snippet['code'] ) : (string) $snippet['code'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- a small file of the site's own, in its uploads.
			}
		}
	}

	/**
	 * @param array<string, mixed> $snippet A css or js snippet with a file.
	 * @return void
	 */
	private static function enqueue( array $snippet ): void {
		$file    = self::file( $snippet );
		$handle  = 'pxlbsadminify-snippet-' . sanitize_key( (string) $snippet['id'] );
		$version = (string) ( $snippet['updated'] ? $snippet['updated'] : filemtime( $file['path'] ) );

		if ( 'js' === $snippet['type'] ) {
			wp_enqueue_script( $handle, $file['url'], array(), $version, 'footer' === $snippet['location'] );
		} else {
			wp_enqueue_style( $handle, $file['url'], array(), $version );
		}
	}
}
