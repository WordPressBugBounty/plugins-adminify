<?php
/**
 * The Adminify configuration bundle — what an export file carries.
 *
 * @package PXLBSAdminify\Inc\Admin\API\Services\Transfer
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\API\Services\Transfer;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\API\Controllers\ModuleController;
use PXLBSAdminify\Inc\Admin\Modules\ModuleLoader;
use PXLBSAdminify\Inc\Admin\Modules\ModuleRegistry;
use PXLBSAdminify\Inc\Admin\Modules\ModulesManager;
use PXLBSAdminify\Inc\Admin\Modules\ModuleState;
use PXLBSAdminify\Inc\Admin\Settings\SettingsStore;
use PXLBSAdminify\Inc\Admin\Shared\Pro;
use PXLBSAdminify\Inc\Admin\Features\WhiteLabel\Settings as WhiteLabel;
use WP_Error;

/**
 * Build, read and apply a configuration bundle, saved as base64 JSON in a `.adminify` file.
 * A v4 export is converted to the same shape first by LegacyConverter.
 */
class Bundle {

	/** Marks a file as ours. */
	const FORMAT = 'adminify';

	/** Bump when the bundle shape changes incompatibly. */
	const SCHEMA = 1;

	/** What an export may contain. */
	const SCOPES = array( 'modules', 'collections', 'white_label' );

	/** Panel keys the collections and white label scopes live under. */
	const COLLECTIONS_KEY = 'panel_collections';
	const WHITE_LABEL_KEY = 'panel_white_label';

	/**
	 * An empty bundle.
	 *
	 * @param string[] $scopes  Scopes it carries.
	 * @param string   $version Version it came from.
	 * @return array
	 */
	public static function envelope( array $scopes, $version ) {
		return array(
			'format'      => self::FORMAT,
			'schema'      => self::SCHEMA,
			'version'     => (string) $version,
			'exported_at' => gmdate( 'c' ),
			'scopes'      => array_values( array_intersect( self::SCOPES, $scopes ) ),
		);
	}

	// Export.

	/**
	 * This site's configuration.
	 * White label is included only on the agency plan, whatever the caller asked for.
	 *
	 * @param string[] $scopes Requested scopes.
	 * @return array
	 */
	public static function build( array $scopes ) {
		if ( ! WhiteLabel::is_agency() ) {
			$scopes = array_diff( $scopes, array( 'white_label' ) );
		}

		$bundle = self::envelope( $scopes, PXLBSADMINIFY_VER );
		$panel  = SettingsStore::instance()->panel();

		if ( in_array( 'modules', $bundle['scopes'], true ) ) {
			$bundle['modules'] = array();
			$state             = ModuleState::instance();
			$manager           = ModulesManager::instance();

			foreach ( array_keys( ModuleRegistry::toggleable() ) as $id ) {
				$entry    = array( 'enabled' => $state->is_enabled( (string) $id ) );
				$settings = $manager->module_data( (string) $id, array() );
				if ( is_array( $settings ) && $settings ) {
					$entry['settings'] = $settings;
				}
				$bundle['modules'][ (string) $id ] = $entry;
			}
		}

		if ( in_array( 'collections', $bundle['scopes'], true ) ) {
			$stored = isset( $panel[ self::COLLECTIONS_KEY ] ) && is_array( $panel[ self::COLLECTIONS_KEY ] ) ? $panel[ self::COLLECTIONS_KEY ] : array();
			// A collection can opt out of exports (its `export` flag).
			$bundle['collections'] = array_values(
				array_filter(
					$stored,
					static function ( $collection ) {
						return is_array( $collection ) && ( ! isset( $collection['export'] ) || false !== $collection['export'] );
					}
				)
			);
		}

		if ( in_array( 'white_label', $bundle['scopes'], true ) ) {
			$bundle['white_label'] = isset( $panel[ self::WHITE_LABEL_KEY ] ) && is_array( $panel[ self::WHITE_LABEL_KEY ] )
				? $panel[ self::WHITE_LABEL_KEY ]
				: array();
		}

		return $bundle;
	}

	/**
	 * The file contents for a bundle: base64-encoded JSON.
	 *
	 * @param array $bundle Bundle.
	 * @return string
	 */
	public static function encode( array $bundle ) {
		return base64_encode( (string) wp_json_encode( $bundle ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- the .adminify file format.
	}

	/**
	 * The download name, e.g. adminify-settings-2026-09-24.adminify.
	 *
	 * @return string
	 */
	public static function filename() {
		return 'adminify-settings-' . gmdate( 'Y-m-d' ) . '.adminify';
	}

	// Import.

	/**
	 * Read an uploaded file into a bundle: .adminify, plain JSON or a v4 export, told apart by content.
	 *
	 * @param string $content File contents.
	 * @return array|WP_Error Bundle, with `source` set to 'v5' or 'v4'.
	 */
	public static function decode( $content ) {
		$content = trim( (string) $content );
		$data    = json_decode( $content, true );

		if ( ! is_array( $data ) ) {
			$raw  = base64_decode( $content, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- the .adminify file format.
			$data = false !== $raw ? json_decode( $raw, true ) : null;
		}

		if ( ! is_array( $data ) ) {
			return new WP_Error( 'adminify_bad_file', __( 'This file could not be read, it is not an Adminify export.', 'adminify' ), array( 'status' => 400 ) );
		}

		if ( isset( $data['format'] ) && self::FORMAT === $data['format'] ) {
			if ( (int) ( $data['schema'] ?? 0 ) > self::SCHEMA ) {
				return new WP_Error( 'adminify_newer_file', __( 'This file comes from a newer Adminify. Update the plugin, then import it again.', 'adminify' ), array( 'status' => 400 ) );
			}
			$data['source'] = 'v5';
			return $data;
		}

		if ( LegacyConverter::is_v4( $data ) ) {
			$bundle           = LegacyConverter::convert( $data );
			$bundle['source'] = 'v4';
			return $bundle;
		}

		return new WP_Error( 'adminify_bad_file', __( 'No Adminify settings were found in this file.', 'adminify' ), array( 'status' => 400 ) );
	}

	/**
	 * What applying a bundle would change, without changing anything.
	 *
	 * @param array $bundle Decoded bundle.
	 * @return array
	 */
	public static function preview( array $bundle ) {
		$state   = ModuleState::instance();
		$manager = ModulesManager::instance();
		$modules = array();

		foreach ( self::incoming_modules( $bundle ) as $id => $entry ) {
			$meta    = ModuleRegistry::get( $id );
			$current = $state->is_enabled( $id );
			$stored  = $manager->module_data( $id, array() );

			$settings_changed = isset( $entry['settings'] )
				&& array_intersect_key( (array) $stored, $entry['settings'] ) !== $entry['settings'];

			$modules[] = array(
				'id'               => $id,
				'name'             => (string) ModuleRegistry::translate( $meta )['name'],
				'pro'              => ! empty( $meta['pro'] ),
				'current'          => $current,
				'incoming'         => array_key_exists( 'enabled', $entry ) ? (bool) $entry['enabled'] : $current,
				'settings_changed' => $settings_changed,
			);
		}

		$panel       = SettingsStore::instance()->panel();
		$collections = isset( $bundle['collections'] ) && is_array( $bundle['collections'] ) ? $bundle['collections'] : null;
		$existing    = wp_list_pluck( isset( $panel[ self::COLLECTIONS_KEY ] ) ? (array) $panel[ self::COLLECTIONS_KEY ] : array(), 'slug' );

		return array(
			'source'      => $bundle['source'] ?? 'v5',
			'version'     => (string) ( $bundle['version'] ?? '' ),
			'exported_at' => (string) ( $bundle['exported_at'] ?? '' ),
			'modules'     => $modules,
			'collections' => null === $collections ? null : array(
				'total' => count( $collections ),
				'new'   => count( array_diff( wp_list_pluck( $collections, 'slug' ), $existing ) ),
			),
			'white_label' => isset( $bundle['white_label'] ) && is_array( $bundle['white_label'] ) ? array(
				'allowed' => WhiteLabel::is_agency(),
			) : null,
		);
	}

	/**
	 * Apply a bundle field by field; anything it does not carry is left alone.
	 *
	 * @param array    $bundle  Decoded bundle.
	 * @param string[] $keep    Module ids whose current on/off state wins.
	 * @param bool     $licence Enforce licences (an import); false for the v4
	 *                          migration, which only moves the site's own data.
	 * @return array Summary: modules, settings, collections, white_label, skipped.
	 */
	public static function apply( array $bundle, array $keep = array(), $licence = true ) {
		$summary = array(
			'modules'     => 0,
			'settings'    => 0,
			'collections' => 0,
			'white_label' => false,
			'skipped'     => array(),
		);
		$manager = ModulesManager::instance();

		// Toggles live in one autoloaded option, so they are written once after the loop, not per module.
		$toggles = array(
			'on'  => array(),
			'off' => array(),
		);

		foreach ( self::incoming_modules( $bundle ) as $id => $entry ) {
			// A Pro module is skipped without a licence; the v4 migration ($licence false) still moves it,
			// since every reader checks the licence anyway.
			if ( $licence && ! Pro::is_active() ) {
				$meta = ModuleRegistry::get( $id );
				if ( ! empty( $meta['pro'] ) ) {
					$summary['skipped'][] = $id;
					continue;
				}
			}

			if ( array_key_exists( 'enabled', $entry ) && ! in_array( $id, $keep, true ) ) {
				$toggles[ $entry['enabled'] ? 'on' : 'off' ][] = $id;
				++$summary['modules'];
			}

			if ( ! empty( $entry['settings'] ) && is_array( $entry['settings'] ) ) {
				$stored = (array) $manager->module_data( $id, array() );
				$manager->save_module_data( $id, array_merge( $stored, self::clean_settings( $id, $entry['settings'] ) ) );
				++$summary['settings'];
			}
		}

		// Settings are written first so a module switched on here boots with them; only the
		// licensed path fires the toggle hook.
		foreach ( array(
			'on'  => true,
			'off' => false,
		) as $state => $enabled ) {
			if ( ! $toggles[ $state ] ) {
				continue;
			}
			if ( $licence ) {
				$result             = $manager->set_enabled_many( $toggles[ $state ], $enabled );
				$summary['skipped'] = array_merge( $summary['skipped'], $result['skipped'] );
				$summary['modules'] -= count( $result['skipped'] );
			} else {
				ModuleState::instance()->set_many( $toggles[ $state ], $enabled );
			}
		}

		$patch = array();
		$panel = SettingsStore::instance()->panel();

		if ( isset( $bundle['collections'] ) && is_array( $bundle['collections'] ) ) {
			$patch[ self::COLLECTIONS_KEY ] = self::merge_collections(
				isset( $panel[ self::COLLECTIONS_KEY ] ) ? (array) $panel[ self::COLLECTIONS_KEY ] : array(),
				$bundle['collections']
			);
			$summary['collections']         = count( $bundle['collections'] );
		}

		if ( isset( $bundle['white_label'] ) && is_array( $bundle['white_label'] ) && ( ! $licence || WhiteLabel::is_agency() ) ) {
			$current                        = isset( $panel[ self::WHITE_LABEL_KEY ] ) && is_array( $panel[ self::WHITE_LABEL_KEY ] ) ? $panel[ self::WHITE_LABEL_KEY ] : array();
			$patch[ self::WHITE_LABEL_KEY ] = self::merge_white_label( $current, WhiteLabelSanitizer::clean( $bundle['white_label'] ) );
			$summary['white_label']         = true;
		}

		if ( $patch ) {
			SettingsStore::instance()->save_settings( $patch );
		}

		return $summary;
	}

	// Helpers.

	/**
	 * The bundle's module entries this site knows, keyed by id.
	 *
	 * @param array $bundle Bundle.
	 * @return array<string, array>
	 */
	private static function incoming_modules( array $bundle ) {
		$known    = ModuleRegistry::toggleable();
		$incoming = isset( $bundle['modules'] ) && is_array( $bundle['modules'] ) ? $bundle['modules'] : array();

		return array_filter(
			$incoming,
			static function ( $entry, $id ) use ( $known ) {
				return is_array( $entry ) && isset( $known[ $id ] );
			},
			ARRAY_FILTER_USE_BOTH
		);
	}

	/**
	 * A module's incoming settings, sanitized like the settings endpoint does.
	 * Undeclared keys (e.g. Pro fields of an off module) are kept as sanitized scalars or lists.
	 *
	 * @param string $id       Module id.
	 * @param array  $settings Incoming settings.
	 * @return array
	 */
	private static function clean_settings( $id, array $settings ) {
		$module = ModuleLoader::instance()->resolve( $id );
		$schema = $module ? $module->settings_schema() : array();
		$clean  = array();

		foreach ( $settings as $key => $value ) {
			$key = sanitize_key( (string) $key );

			if ( array_key_exists( $key, $schema ) ) {
				$own           = $module->clean_setting( $key, $value );
				$clean[ $key ] = null !== $own ? $own : ModuleController::cast_like( $schema[ $key ], $value );
			} elseif ( is_bool( $value ) || is_int( $value ) || is_float( $value ) ) {
				$clean[ $key ] = $value;
			} elseif ( is_scalar( $value ) ) {
				// Textarea: a Pro list of one entry a line keeps its line breaks.
				$clean[ $key ] = sanitize_textarea_field( (string) $value );
			} elseif ( is_array( $value ) ) {
				// Like a declared list: scalars, or one level of flat records
				// (a Pro repeater's rows) — which a scalar-only filter would drop.
				$clean[ $key ] = ModuleController::cast_like( array(), $value );
			}
		}

		return $clean;
	}

	/**
	 * Merge incoming collections into the stored ones by slug — an imported
	 * collection replaces the same slug, and new slugs are appended.
	 *
	 * @param array $current  Stored collections.
	 * @param array $incoming Incoming collections.
	 * @return array
	 */
	private static function merge_collections( array $current, array $incoming ) {
		$by_slug = array();
		foreach ( $current as $collection ) {
			if ( is_array( $collection ) && ! empty( $collection['slug'] ) ) {
				$by_slug[ (string) $collection['slug'] ] = $collection;
			}
		}

		foreach ( $incoming as $collection ) {
			$collection = CollectionSanitizer::clean( $collection );
			if ( $collection ) {
				$by_slug[ $collection['slug'] ] = $collection;
			}
		}

		return array_values( $by_slug );
	}

	/**
	 * Merge white label field by field, per group.
	 *
	 * @param array $current  Stored panel_white_label.
	 * @param array $incoming Sanitized incoming panel_white_label.
	 * @return array
	 */
	private static function merge_white_label( array $current, array $incoming ) {
		foreach ( array( 'wordpress', 'adminify' ) as $group ) {
			if ( isset( $incoming[ $group ] ) ) {
				$current[ $group ] = array_merge( isset( $current[ $group ] ) ? (array) $current[ $group ] : array(), $incoming[ $group ] );
			}
		}

		if ( array_key_exists( 'enabled', $incoming ) ) {
			$current['enabled'] = $incoming['enabled'];
		}

		return $current;
	}
}
