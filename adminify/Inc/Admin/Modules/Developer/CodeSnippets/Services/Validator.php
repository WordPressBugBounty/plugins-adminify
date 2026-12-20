<?php
/**
 * Checking PHP before it is stored.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Developer\CodeSnippets\Services
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Developer\CodeSnippets\Services;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checks a PHP snippet in the request that saves it: parse, name clashes, then one trial run.
 * A failure returns WP_Error with `line` and restores the file, even after a fatal error.
 */
final class Validator {

	/**
	 * @var array{0: string, 1: string|null}|null The snippet on trial, and its file as it was before.
	 */
	private static $trial = null;

	/**
	 * Code as it is stored: no opening or closing tag around a Functions
	 * snippet — it is run as PHP, and a tag there is a syntax error.
	 *
	 * @param string $type php or html.
	 * @param string $code As typed.
	 * @return string
	 */
	public static function tidy( string $type, string $code ): string {
		if ( 'php' !== $type ) {
			return $code;
		}

		$code = preg_replace( '/^\s*<\?(php)?\s?/i', '', $code );

		return (string) preg_replace( '/\?>\s*$/', '', (string) $code );
	}

	/**
	 * @param string $type   php (Functions) or html (PHP + HTML).
	 * @param string $code   Tidied code.
	 * @param bool   $run    Whether it is about to be active: run it once.
	 * @param string $id     The snippet's id: its file is where it is tried.
	 * @return true|\WP_Error
	 */
	public static function check( string $type, string $code, bool $run, string $id = '' ) {
		if ( '' === trim( $code ) ) {
			return true;
		}

		$source = 'php' === $type ? "<?php\n" . $code : $code;

		try {
			$tokens = token_get_all( $source, TOKEN_PARSE );
		} catch ( \ParseError $error ) {
			return self::error(
				'parse_error',
				/* translators: %s: what PHP said. */
				sprintf( __( 'Syntax error: %s', 'adminify' ), $error->getMessage() ),
				$error->getLine() - ( 'php' === $type ? 1 : 0 )
			);
		}

		$taken = self::taken( $tokens );
		if ( $taken ) {
			return self::error(
				'duplicate',
				sprintf(
					/* translators: 1: "function" or "class", 2: its name. */
					__( 'The %1$s %2$s already exists. Give yours another name, or wrap it in an "if ( ! function_exists() )" check.', 'adminify' ),
					$taken[0],
					$taken[1] . ( 'function' === $taken[0] ? '()' : '' )
				),
				$taken[2] - ( 'php' === $type ? 1 : 0 )
			);
		}

		if ( ! $run || 'php' !== $type || '' === $id ) {
			return true;
		}

		self::$trial = array( $id, Store::snapshot( $id ) );
		if ( ! Store::write( $id, 'php', $code ) ) {
			// Nothing can be stored either: the save says why.
			self::$trial = null;
			return true;
		}
		register_shutdown_function( array( __CLASS__, 'undo' ) );

		$file = Store::path( $id );
		ob_start();
		try {
			self::load( $file );
		} catch ( \Throwable $error ) {
			ob_end_clean();
			self::undo();

			return self::error(
				'runtime_error',
				/* translators: %s: what PHP said. */
				sprintf( __( 'It fails when it runs: %s', 'adminify' ), $error->getMessage() ),
				$error->getFile() === $file ? Store::line( 'php', $error->getLine() ) : 0
			);
		}

		if ( '' !== trim( (string) ob_get_clean() ) ) {
			self::undo();
			return self::error( 'has_output', __( 'It prints something as it loads, which would land at the top of every page. Print from a hook, or use a Content snippet.', 'adminify' ), 0 );
		}

		// Passed: the file keeps its new code, and the save stores the rest.
		self::$trial = null;

		return true;
	}

	/**
	 * Put the file of a snippet that failed its trial back as it was. On
	 * shutdown too: a fatal error ends the request before anything else can.
	 *
	 * @return void
	 */
	public static function undo(): void {
		if ( null === self::$trial ) {
			return;
		}
		list( $id, $before ) = self::$trial;
		self::$trial         = null;
		Store::restore( $id, $before );
	}

	/**
	 * Include a trial file in a scope of its own.
	 *
	 * @param string $file The file.
	 * @return void
	 */
	private static function load( string $file ): void {
		include $file;
	}

	/**
	 * The first function or class the code declares that already exists —
	 * unless the code itself asks first (function_exists(), class_exists()).
	 *
	 * @param array<int, mixed> $tokens From token_get_all().
	 * @return array{0: string, 1: string, 2: int}|null What, its name, its line.
	 */
	private static function taken( array $tokens ): ?array {
		$guarded = array();
		$depth   = 0;
		// How deep each class body opened: a function in one is a method.
		$classes = array();
		$count   = count( $tokens );

		for ( $i = 0; $i < $count; $i++ ) {
			$token = $tokens[ $i ];

			if ( ! is_array( $token ) ) {
				if ( '{' === $token ) {
					++$depth;
				} elseif ( '}' === $token ) {
					--$depth;
					if ( $classes && end( $classes ) === $depth ) {
						array_pop( $classes );
					}
				}
				continue;
			}

			if ( in_array( $token[0], array( T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES ), true ) ) {
				++$depth;
				continue;
			}

			// function_exists( 'name' ): that name is the snippet's own business.
			if ( T_STRING === $token[0] && in_array( strtolower( $token[1] ), array( 'function_exists', 'class_exists' ), true ) ) {
				for ( $j = $i + 1; $j < min( $i + 6, $count ); $j++ ) {
					if ( is_array( $tokens[ $j ] ) && T_CONSTANT_ENCAPSED_STRING === $tokens[ $j ][0] ) {
						$guarded[] = strtolower( ltrim( trim( $tokens[ $j ][1], '\'"' ), '\\' ) );
						break;
					}
				}
				continue;
			}

			if ( ! in_array( $token[0], array( T_FUNCTION, T_CLASS ), true ) ) {
				continue;
			}

			// The name is the next thing that is not space (or a by-reference &).
			$name = null;
			for ( $j = $i + 1; $j < $count; $j++ ) {
				$next = $tokens[ $j ];
				if ( is_array( $next ) && T_WHITESPACE === $next[0] || '&' === $next || ( is_array( $next ) && '&' === $next[1] ) ) {
					continue;
				}
				$name = is_array( $next ) && T_STRING === $next[0] ? $next[1] : null;
				break;
			}
			if ( null === $name ) {
				// A closure, an anonymous class, ::class.
				continue;
			}

			if ( T_CLASS === $token[0] ) {
				$classes[] = $depth;
				if ( class_exists( $name, false ) && ! in_array( strtolower( $name ), $guarded, true ) ) {
					return array( 'class', $name, (int) $token[2] );
				}
			} elseif ( ! $classes && function_exists( $name ) && ! in_array( strtolower( $name ), $guarded, true ) ) {
				return array( 'function', $name, (int) $token[2] );
			}
		}

		return null;
	}

	/**
	 * @param string $code    Error code.
	 * @param string $message For the person who typed the snippet.
	 * @param int    $line    The snippet's line, or 0.
	 * @return \WP_Error
	 */
	private static function error( string $code, string $message, int $line ): \WP_Error {
		return new \WP_Error(
			'pxlbsadminify_snippet_' . $code,
			$message,
			array(
				'status' => 422,
				'line'   => max( 0, $line ),
			)
		);
	}
}
