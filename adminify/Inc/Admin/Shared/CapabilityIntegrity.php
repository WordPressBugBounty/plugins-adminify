<?php
/**
 * Whether this site's capability checks still mean what they say.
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
 * A Site Health test that flags post types mapping a meta cap onto a real one like `manage_options`.
 * That global remap changes every check of that cap site-wide; we can only name the culprit.
 */
final class CapabilityIntegrity {

	/**
	 * Capabilities that must never be meta capabilities. These are the ones
	 * admin screens and plugins gate on.
	 */
	const PRIMITIVE = array(
		'manage_options',
		'activate_plugins',
		'install_plugins',
		'update_plugins',
		'delete_plugins',
		'edit_plugins',
		'switch_themes',
		'install_themes',
		'update_themes',
		'edit_theme_options',
		'manage_categories',
		'moderate_comments',
		'import',
		'export',
		'unfiltered_html',
		'update_core',
		'list_users',
		'create_users',
		'promote_users',
		'edit_files',
	);

	/**
	 * Register the test.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_filter( 'site_status_tests', array( self::class, 'add_test' ) );
	}

	/**
	 * @param array<string, mixed> $tests Site Health's tests.
	 * @return array<string, mixed>
	 */
	public static function add_test( $tests ) {
		$tests['direct']['pxlbsadminify_capability_integrity'] = array(
			'label' => __( 'Capability checks', 'adminify' ),
			'test'  => array( self::class, 'run' ),
		);

		return $tests;
	}

	/**
	 * The capabilities something has turned into meta capabilities.
	 *
	 * @return array<string, string> capability => what it is mapped to.
	 */
	public static function rewritten(): array {
		global $post_type_meta_caps;

		$found = array();

		foreach ( (array) $post_type_meta_caps as $cap => $mapped ) {
			if ( in_array( (string) $cap, self::PRIMITIVE, true ) ) {
				$found[ (string) $cap ] = (string) $mapped;
			}
		}

		return $found;
	}

	/**
	 * Which post types asked for it.
	 *
	 * @param string $cap The rewritten capability.
	 * @return string[] Post type names.
	 */
	private static function blame( string $cap ): array {
		$types = array();

		foreach ( get_post_types( array(), 'objects' ) as $type ) {
			if ( empty( $type->map_meta_cap ) || empty( $type->cap ) ) {
				continue;
			}

			foreach ( (array) $type->cap as $declared ) {
				if ( (string) $declared === $cap ) {
					$types[] = (string) $type->name;
					break;
				}
			}
		}

		return $types;
	}

	/**
	 * @return array<string, mixed> A Site Health result.
	 */
	public static function run(): array {
		$result = array(
			'label'       => __( 'Capability checks mean what they say', 'adminify' ),
			'status'      => 'good',
			'badge'       => array(
				'label' => __( 'Security', 'adminify' ),
				'color' => 'blue',
			),
			'description' => '<p>' . esc_html__( 'No plugin or theme on this site has turned an administrator capability into something WordPress answers with a different question.', 'adminify' ) . '</p>',
			'actions'     => '',
			'test'        => 'pxlbsadminify_capability_integrity',
		);

		$rewritten = self::rewritten();

		if ( array() === $rewritten ) {
			return $result;
		}

		$lines = array();

		foreach ( $rewritten as $cap => $mapped ) {
			$types = self::blame( $cap );

			$lines[] = sprintf(
				/* translators: 1: a capability, 2: the capability it is answered with, 3: post types. */
				esc_html__( '%1$s is answered by checking %2$s, because of the post type %3$s.', 'adminify' ),
				'<code>' . esc_html( $cap ) . '</code>',
				'<code>' . esc_html( $mapped ) . '</code>',
				$types ? '<code>' . esc_html( implode( '</code>, <code>', $types ) ) . '</code>' : esc_html__( 'registered by a plugin or theme', 'adminify' )
			);
		}

		$result['status'] = 'critical';
		$result['label']  = __( 'A capability check on this site has been rewritten', 'adminify' );
		$result['badge']['color'] = 'red';
		$result['description']    =
			'<p>' . esc_html__( 'A post type has been registered in a way that makes an administrator capability a “meta” capability for the whole site. WordPress then answers that check by asking a different question, which can let a user who should not pass a check pass it.', 'adminify' ) . '</p>'
			. '<ul><li>' . implode( '</li><li>', $lines ) . '</li></ul>'
			. '<p>' . esc_html__( 'The fix belongs in whichever plugin registers that post type: its capabilities should not reuse an existing capability name. Nothing in Adminify can correct it, because the check is changed before any plugin is asked.', 'adminify' ) . '</p>';

		return $result;
	}
}
