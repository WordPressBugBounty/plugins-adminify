<?php
/**
 * A secret sent to somebody's address, spent when it comes back.
 *
 * @package PXLBSAdminify\Inc\Admin\Shared
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Shared;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Emailed one-time secrets: stored hashed, spent on use, dropped after a few wrong guesses.
 * Each caller uses its own user-meta key, so two secrets for one user never collide.
 */
final class OneTimeKey {

	/** Wrong guesses a secret survives. */
	const TRIES = 5;

	/**
	 * Make a secret for this user and keep its hash.
	 *
	 * @param string $meta    User meta key to keep it under.
	 * @param int    $user_id Whose.
	 * @param int    $seconds How long it lasts.
	 * @param int    $digits  Make it this many digits instead of a long key.
	 * @return string The secret, which is never stored.
	 */
	public static function issue( string $meta, int $user_id, int $seconds, int $digits = 0 ): string {
		$secret = $digits > 0
			? str_pad( (string) random_int( 0, (int) ( str_repeat( '9', $digits ) ) ), $digits, '0', STR_PAD_LEFT )
			: wp_generate_password( 43, false, false );

		update_user_meta(
			$user_id,
			$meta,
			array(
				'hash'  => wp_hash_password( $secret ),
				'until' => time() + $seconds,
				'tries' => 0,
			)
		);

		return $secret;
	}

	/**
	 * Spend the secret if it matches; the fifth wrong guess throws it away.
	 *
	 * @param string $meta    Where it is kept.
	 * @param int    $user_id Whose.
	 * @param string $secret  What arrived.
	 * @return bool
	 */
	public static function claim( string $meta, int $user_id, string $secret ): bool {
		$held = (array) get_user_meta( $user_id, $meta, true );
		$hash = (string) ( $held['hash'] ?? '' );

		if ( '' === $hash || '' === $secret || (int) ( $held['until'] ?? 0 ) < time() ) {
			return false;
		}

		if ( wp_check_password( $secret, $hash ) ) {
			self::forget( $meta, $user_id );

			return true;
		}

		$held['tries'] = (int) ( $held['tries'] ?? 0 ) + 1;

		if ( $held['tries'] >= self::TRIES ) {
			self::forget( $meta, $user_id );
		} else {
			update_user_meta( $user_id, $meta, $held );
		}

		return false;
	}

	/**
	 * Whether one is waiting to be spent.
	 *
	 * @param string $meta    Where it is kept.
	 * @param int    $user_id Whose.
	 * @return bool
	 */
	public static function waiting( string $meta, int $user_id ): bool {
		$held = (array) get_user_meta( $user_id, $meta, true );

		return ! empty( $held['hash'] ) && (int) ( $held['until'] ?? 0 ) >= time();
	}

	/**
	 * @param string $meta    Where it is kept.
	 * @param int    $user_id Whose.
	 * @return void
	 */
	public static function forget( string $meta, int $user_id ): void {
		delete_user_meta( $user_id, $meta );
	}

	/**
	 * A stamp carrying "this was asked for" to the screen that answers, so a
	 * user id need not be guessable from a form or a link.
	 *
	 * @param int    $user_id Whose, or 0 when nobody matched.
	 * @param int    $expires When the stamp stops counting.
	 * @param string $purpose What it is for, so one screen's stamp is not another's.
	 * @return string
	 */
	public static function stamp( int $user_id, int $expires, string $purpose = '' ): string {
		return hash_hmac( 'sha256', $purpose . '|' . $user_id . '|' . $expires, wp_salt( 'auth' ) );
	}

	/**
	 * @param int    $user_id Whose the form says it is.
	 * @param string $stamp   What came back.
	 * @param int    $expires What it said its expiry was.
	 * @param string $purpose What it was for.
	 * @return bool
	 */
	public static function stamped( int $user_id, string $stamp, int $expires, string $purpose = '' ): bool {
		return $expires > time() && hash_equals( self::stamp( $user_id, $expires, $purpose ), $stamp );
	}
}
