<?php
/**
 * Custom Default Gravatars module; metadata lives in module.json, behaviour here.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\UsersManagement\CustomDefaultGravatars
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\UsersManagement\CustomDefaultGravatars;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Adds custom images to Settings › Discussion › Default Avatar.
 * The chosen image is served from this site, not passed to gravatar.com to fetch.
 */
class CustomDefaultGravatars extends BaseModule {

	/**
	 * custom_gravatar_images(), built once per request.
	 *
	 * @var array<string, string>|null
	 */
	private $images = null;

	/**
	 * {@inheritDoc}
	 *
	 * `avatars` is a list of { id, url, name }; the attachment `id` wins over `url`.
	 */
	public function settings_defaults(): array {
		return array(
			'avatars' => array(),
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {
		add_filter( 'avatar_defaults', array( $this, 'add_custom_gravatar_image' ), 99 );
		add_filter( 'get_avatar_data', array( $this, 'serve_custom_gravatar_locally' ), 99 );
	}

	/**
	 * The configured images, keyed by URL, since that is what `avatar_default` stores.
	 *
	 * @return array<string, string> Avatar URL => label.
	 */
	private function custom_gravatar_images(): array {
		if ( null !== $this->images ) {
			return $this->images;
		}

		$images = array();

		foreach ( (array) ( $this->settings()['avatars'] ?? array() ) as $avatar ) {
			if ( ! is_array( $avatar ) ) {
				continue;
			}

			$url = ! empty( $avatar['id'] ) ? (string) wp_get_attachment_url( (int) $avatar['id'] ) : '';
			if ( '' === $url && ! empty( $avatar['url'] ) ) {
				$url = (string) $avatar['url'];
			}

			$url = esc_url_raw( $url );
			if ( '' === $url ) {
				continue;
			}

			$images[ $url ] = ! empty( $avatar['name'] ) ? sanitize_text_field( (string) $avatar['name'] ) : __( 'Custom Gravatar', 'adminify' );
		}

		return $this->images = $images;
	}

	/**
	 * Offer the images under Settings › Discussion › Default Avatar.
	 *
	 * @param array $avatar_defaults Default avatar choices.
	 * @return array
	 */
	public function add_custom_gravatar_image( $avatar_defaults ) {
		return array_merge( (array) $avatar_defaults, $this->custom_gravatar_images() );
	}

	/**
	 * Serve a custom default avatar from this site instead of through gravatar.com.
	 * Gravatar's `d=` fetch fails on private sites; users with a real Gravatar still get theirs.
	 *
	 * @param array $args Avatar data, after processing.
	 * @return array
	 */
	public function serve_custom_gravatar_locally( $args ) {
		if ( empty( $args['default'] ) || ! is_string( $args['default'] ) ) {
			return $args;
		}

		if ( ! isset( $this->custom_gravatar_images()[ $args['default'] ] ) ) {
			return $args;
		}

		// `force_default` means the caller asked for the default image itself —
		// the radio list on Settings › Discussion renders every option that way.
		if ( empty( $args['force_default'] ) && $this->email_has_gravatar( $args['url'] ?? '' ) ) {
			return $args;
		}

		// `found_avatar` is left alone: it only decides the `avatar-default`
		// class, which is correct here.
		$args['url'] = $args['default'];

		return $args;
	}

	/**
	 * Whether the address behind a gravatar.com URL has a Gravatar, checked with `d=404`.
	 * Cached per hash; the hash is read from core's URL so one another plugin changed is left alone.
	 *
	 * @param mixed $avatar_url The avatar URL core built.
	 * @return bool True when the address has a Gravatar, or when it is not safe to say.
	 */
	private function email_has_gravatar( $avatar_url ): bool {
		if ( empty( $avatar_url ) || ! is_string( $avatar_url ) ) {
			return true;
		}

		$path = wp_parse_url( $avatar_url, PHP_URL_PATH );
		$hash = $path ? basename( $path ) : '';

		// SHA-256 in current core, MD5 in older releases. Anything else is not a
		// gravatar.com avatar URL.
		if ( ! preg_match( '/^[a-f0-9]{32}$|^[a-f0-9]{64}$/i', $hash ) ) {
			return true;
		}

		$cache_key = 'adminify_has_gravatar_' . $hash;
		$cached    = get_transient( $cache_key );

		if ( false !== $cached ) {
			return '1' === $cached;
		}

		$response = wp_remote_head( 'https://secure.gravatar.com/avatar/' . $hash . '?d=404&s=1', array( 'timeout' => 3 ) );

		if ( is_wp_error( $response ) ) {
			// Offline, blocked or slow: show the custom image, and ask again soon
			// so an outage does not hide a real Gravatar for a week.
			set_transient( $cache_key, '0', 15 * MINUTE_IN_SECONDS );
			return false;
		}

		$has_gravatar = 200 === (int) wp_remote_retrieve_response_code( $response );

		set_transient( $cache_key, $has_gravatar ? '1' : '0', WEEK_IN_SECONDS );

		return $has_gravatar;
	}
}
