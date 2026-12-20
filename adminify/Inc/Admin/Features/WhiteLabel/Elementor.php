<?php
/**
 * White label: Elementor.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\WhiteLabel
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\WhiteLabel;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Take Elementor's name, logo and colours out of a client's admin; built only when Elementor loads.
 * Hooks are taken from Elementor 4.0.9's source; what cannot be filtered is hidden with editor CSS.
 */
final class Elementor {

	/**
	 * The editor's items: 'bar' ones matched by aria-label in CSS, 'menu' ones by text in a script.
	 * Labels are translated at use; nth-child is avoided since other plugins add items too.
	 *
	 * @var array<string, array{where:string, label:string}>
	 */
	const ITEMS = array(
		'add_element'     => array( 'where' => 'bar', 'label' => 'Add Element' ),
		'page_settings'   => array( 'where' => 'bar', 'label' => 'Page Settings' ),
		'history'         => array( 'where' => 'bar', 'label' => 'History' ),
		'checklist'       => array( 'where' => 'bar', 'label' => 'Checklist' ),
		'whats_new'       => array( 'where' => 'bar', 'label' => "What's New" ),
		'finder'          => array( 'where' => 'bar', 'label' => 'Finder' ),
		'structure'       => array( 'where' => 'bar', 'label' => 'Structure' ),
		'preview'         => array( 'where' => 'bar', 'label' => 'Preview Changes' ),
		'site_settings'   => array( 'where' => 'menu', 'label' => 'Site Settings' ),
		'theme_builder'   => array( 'where' => 'menu', 'label' => 'Theme Builder' ),
		'preferences'     => array( 'where' => 'menu', 'label' => 'User Preferences' ),
		'shortcuts'       => array( 'where' => 'menu', 'label' => 'Keyboard Shortcuts' ),
		'help'            => array( 'where' => 'menu', 'label' => 'Help Center' ),
		'connect'         => array( 'where' => 'menu', 'label' => 'Connect my account' ),
		'exit'            => array( 'where' => 'menu', 'label' => 'Exit to WordPress' ),
	);

	/**
	 * Hook, once, only what the settings ask for.
	 */
	public function __construct() {
		if ( $this->flag( 'hide_post_state' ) || '' !== $this->text( 'post_state_text' ) ) {
			add_filter( 'display_post_states', array( $this, 'post_state' ), 20 );
		}

		if ( '' !== $this->text( 'edit_text' ) ) {
			add_filter( 'gettext', array( $this, 'strings' ), 20, 3 );
		}

		if ( $this->flag( 'hide_logo' ) || $this->dressing() || $this->hidden() ) {
			add_action( 'elementor/editor/after_enqueue_styles', array( $this, 'editor_css' ) );
		}

		if ( $this->hidden( 'menu' ) ) {
			add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'editor_js' ) );
		}

		if ( $this->flag( 'hide_logo' ) ) {
			// Its node in the toolbar, which is drawn on every screen.
			add_action( 'admin_bar_menu', array( $this, 'admin_bar' ), 2000 );
		}

		if ( $this->flag( 'hide_upgrade_nags' ) ) {
			add_filter( 'elementor/admin_menu/custom_promotion', '__return_empty_array', 20 );
		}

		if ( $this->flag( 'hide_pro_widgets' ) ) {
			add_filter( 'elementor/editor/promotion/get_elements_promotion', '__return_empty_array', 20 );
		}
	}

	/**
	 * Remove or rename Elementor's "— Elementor" post state, leaving other plugins' states alone.
	 *
	 * @param array<string, string> $states The states for this row.
	 * @return array<string, string>
	 */
	public function post_state( $states ): array {
		$states = (array) $states;

		if ( ! isset( $states['elementor'] ) ) {
			return $states;
		}

		$replacement = $this->text( 'post_state_text' );

		if ( $this->flag( 'hide_post_state' ) || '' === $replacement ) {
			unset( $states['elementor'] );

			return $states;
		}

		$states['elementor'] = $replacement;

		return $states;
	}

	/**
	 * Rename "Edit with Elementor" via gettext, since Elementor offers no filter for it.
	 * Matched only on that string in Elementor's text domain, as gettext runs for every string.
	 *
	 * @param string $translated The translated text.
	 * @param string $original   The original text.
	 * @param string $domain     The text domain it came from.
	 * @return string
	 */
	public function strings( $translated, $original, $domain ): string {
		if ( 'elementor' !== $domain || 'Edit with Elementor' !== $original ) {
			return (string) $translated;
		}

		return $this->text( 'edit_text' );
	}

	/**
	 * Drop Elementor's node from the toolbar.
	 *
	 * @param \WP_Admin_Bar $bar The toolbar.
	 * @return void
	 */
	public function admin_bar( $bar ): void {
		if ( is_object( $bar ) && method_exists( $bar, 'remove_node' ) ) {
			$bar->remove_node( 'elementor_edit_page' );
		}
	}

	/**
	 * What the editor is dressed with: its logo, and its two colours.
	 *
	 * @return void
	 */
	public function editor_css(): void {
		$css = '';

		if ( $this->flag( 'hide_logo' ) ) {
			// The mark in the panel's head, on the loading screen, and the
			// one the panel's menu button carries.
			$css .= '#elementor-editor-wrapper-v2 .eicon-elementor-square,'
				. '#elementor-panel-header-menu-button .eicon-menu-bar,'
				. '#elementor-loading .elementor-loader-boxes,'
				. '.elementor-loader-wrapper .elementor-loader{display:none!important}';
		}

		$logo = $this->image( 'loading_logo' );

		if ( '' !== $logo ) {
			$css .= '.elementor-loader-wrapper{background-image:url(' . esc_url( $logo ) . ');'
				. 'background-repeat:no-repeat;background-position:center;background-size:contain}'
				. '.elementor-loader-wrapper .elementor-loader{visibility:hidden}';
		}

		$primary   = $this->colour( 'editor_primary' );
		$secondary = $this->colour( 'editor_secondary' );

		if ( '' !== $primary ) {
			// Elementor's own variables, so its own rules follow them.
			$css .= ':root{--e-a-btn-bg-primary:' . $primary . ';'
				. '--e-a-bg-primary:' . $primary . ';'
				. '--e-a-color-primary:' . $primary . '}'
				. '#elementor-panel-header,#elementor-panel-footer{background-color:' . $primary . '}';
		}

		if ( '' !== $secondary ) {
			$css .= ':root{--e-a-color-accent:' . $secondary . '}'
				. '#elementor-panel-footer .elementor-panel-footer-tool i,'
				. '#elementor-panel-footer .elementor-panel-footer-tool{color:' . $secondary . '}';
		}

		foreach ( $this->hidden( 'bar' ) as $item ) {
			// An attribute selector, so it holds however often React rebuilds
			// the bar — an inline style would be wiped by the next render.
			$css .= '#elementor-editor-wrapper-v2 [aria-label="'
				. esc_attr( $this->label( $item ) ) . '"]{display:none!important}';
		}

		if ( '' === $css ) {
			return;
		}

		wp_add_inline_style( 'elementor-editor', $css );
	}

	/**
	 * Hide items in the menu behind Elementor's logo, matched by text since CSS cannot reach them.
	 * The menu is rebuilt each time it opens, hence the observer.
	 *
	 * @return void
	 */
	public function editor_js(): void {
		$labels = array();

		foreach ( $this->hidden( 'menu' ) as $item ) {
			$labels[] = $this->label( $item );
		}

		if ( ! $labels ) {
			return;
		}

		$script = '( function () {
	var hide = ' . wp_json_encode( $labels ) . ';

	var sweep = function () {
		document.querySelectorAll( \'[role="menuitem"]\' ).forEach( function ( item ) {
			if ( hide.indexOf( item.textContent.trim() ) !== -1 ) {
				item.style.display = "none";
			}
		} );
	};

	new MutationObserver( sweep ).observe( document.body, { childList: true, subtree: true } );
	sweep();
} )();';

		wp_add_inline_script( 'elementor-editor', $script );
	}

	/**
	 * The items asked to be hidden, as keys of ITEMS.
	 *
	 * @param string $where 'bar', 'menu', or '' for both.
	 * @return string[]
	 */
	private function hidden( string $where = '' ): array {
		$wanted = (array) Settings::elementor( 'hide_nav', array() );
		$out    = array();

		foreach ( $wanted as $key ) {
			$key = (string) $key;

			if ( ! isset( self::ITEMS[ $key ] ) ) {
				continue;
			}

			if ( '' === $where || self::ITEMS[ $key ]['where'] === $where ) {
				$out[] = $key;
			}
		}

		return $out;
	}

	/**
	 * An item's label as this site draws it.
	 *
	 * @param string $key A key of ITEMS.
	 * @return string
	 */
	private function label( string $key ): string {
		$label = self::ITEMS[ $key ]['label'];

		// Elementor's own domain, so a translated editor is matched by the
		// string it really shows. translate() takes a variable; __() cannot.
		return translate( $label, 'elementor' ); // phpcs:ignore WordPress.WP.I18n.LowLevelTranslationFunction, WordPress.WP.I18n.NonSingularStringLiteralText, WordPress.WP.I18n.TextDomainMismatch -- must match Elementor's own translated editor labels
	}

	/**
	 * Whether anything here changes how the editor looks.
	 *
	 * @return bool
	 */
	private function dressing(): bool {
		return '' !== $this->image( 'loading_logo' )
			|| '' !== $this->colour( 'editor_primary' )
			|| '' !== $this->colour( 'editor_secondary' );
	}

	/**
	 * A switch of the Elementor group.
	 *
	 * @param string $key Field name.
	 * @return bool
	 */
	private function flag( string $key ): bool {
		return ! empty( Settings::elementor( $key, false ) );
	}

	/**
	 * A text field of the Elementor group, trimmed.
	 *
	 * @param string $key Field name.
	 * @return string
	 */
	private function text( string $key ): string {
		return trim( (string) Settings::elementor( $key, '' ) );
	}

	/**
	 * A colour of the Elementor group, or '' when it is not one.
	 *
	 * @param string $key Field name.
	 * @return string
	 */
	private function colour( string $key ): string {
		return (string) sanitize_hex_color( $this->text( $key ) );
	}

	/**
	 * An image field's address, or ''.
	 *
	 * @param string $key Field name.
	 * @return string
	 */
	private function image( string $key ): string {
		$image = Settings::elementor( $key, array() );

		return is_array( $image ) && ! empty( $image['url'] ) ? (string) $image['url'] : '';
	}
}
