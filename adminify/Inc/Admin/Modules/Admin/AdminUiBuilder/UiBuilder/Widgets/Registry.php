<?php
/**
 * The widget registry.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every widget a dashboard may hold, keyed by type (`vendor/name`); registered on first read.
 * `trusted` widgets skip wp_kses() on a real screen only; the builder's preview still kses them.
 */
final class Registry {

	/** Columns a widget may span, of twelve. */
	const SPANS = array( 2, 3, 4, 6, 8, 9, 12 );

	/** Rows a top-level widget may span, so a tall card can sit beside stacked ones. */
	const ROWS_MAX = 4;

	/** Widgets with no title bar to name: WordPress's Welcome panel. */
	const UNTITLED = array( 'wp/welcome-panel' );

	/**
	 * @var Registry|null
	 */
	private static $instance = null;

	/**
	 * @var array<string, array<string, mixed>>
	 */
	private $widgets = array();

	/**
	 * @var bool Whether the register action has fired.
	 */
	private $booted = false;

	/**
	 * The one instance.
	 *
	 * @return Registry
	 */
	public static function instance(): Registry {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/** Category ids from before 5.0's renaming, still accepted from other plugins' widgets. */
	const RENAMED_CATEGORIES = array(
		'built-in' => 'general',
		'plugins'  => 'third-party',
	);

	/**
	 * Use instance().
	 */
	private function __construct() {}

	/**
	 * Library categories, in display order.
	 *
	 * @return array<string, string> Id => label.
	 */
	public static function categories(): array {
		/**
		 * Filter the widget library's categories.
		 *
		 * @since 5.0.0
		 *
		 * @param array<string, string> $categories Id => label, in display order.
		 */
		return (array) apply_filters(
			'pxlbsadminify_module/admin/admin_ui_builder/widget_categories',
			array(
				'layout'           => __( 'Layout', 'adminify' ),
				'wordpress'        => __( 'WordPress', 'adminify' ),
				'general'          => __( 'General', 'adminify' ),
				'woocommerce'      => __( 'WooCommerce', 'adminify' ),
				'google-analytics' => __( 'Google Analytics', 'adminify' ),
				'third-party'      => __( 'Third Party', 'adminify' ),
			)
		);
	}

	/**
	 * Register a widget.
	 *
	 * @param string               $type       `vendor/name`, lower case, digits and hyphens.
	 * @param array<string, mixed> $definition See the class docblock; `title` and `render` are required.
	 * @return bool False, with a _doing_it_wrong() notice, when it was refused.
	 */
	public function register( string $type, array $definition ): bool {
		if ( ! preg_match( '#^[a-z0-9-]+/[a-z0-9-]+$#', $type ) ) {
			return $this->refuse( $type, __( 'A widget type must look like "vendor/name": lower case letters, digits and hyphens.', 'adminify' ) );
		}

		if ( isset( $this->widgets[ $type ] ) ) {
			return $this->refuse( $type, __( 'A widget of this type is already registered.', 'adminify' ) );
		}

		if ( ! isset( $definition['title'] ) || ! is_string( $definition['title'] ) ) {
			return $this->refuse( $type, __( 'A widget needs a string "title".', 'adminify' ) );
		}

		if ( ! isset( $definition['render'] ) || ! is_callable( $definition['render'] ) ) {
			return $this->refuse( $type, __( 'A widget needs a callable "render".', 'adminify' ) );
		}

		// Every carded widget can be renamed (Renderer::headed() prints it): a Title unless it has one.
		$declared = (array) ( $definition['fields'] ?? array() );
		if ( empty( $definition['container'] ) && ! isset( $declared['title'] ) && ! in_array( $type, self::UNTITLED, true ) ) {
			$declared = array(
				'title' => array(
					'type'        => 'text',
					'label'       => __( 'Title', 'adminify' ),
					'placeholder' => $definition['title'],
				),
			) + $declared;
		}

		$fields     = $this->fields( $declared );
		$child_meta = $this->fields( $definition['child_meta'] ?? array() );
		if ( null === $fields || null === $child_meta ) {
			return $this->refuse( $type, __( 'A widget field has an unknown "type".', 'adminify' ) );
		}

		$span = isset( $definition['default_span'] ) ? (int) $definition['default_span'] : 12;

		$category = isset( $definition['category'] ) ? (string) $definition['category'] : 'general';
		$category = self::RENAMED_CATEGORIES[ $category ] ?? $category;

		$this->widgets[ $type ] = array(
			'title'        => $definition['title'],
			'description'  => isset( $definition['description'] ) ? (string) $definition['description'] : '',
			'category'     => $category,
			'icon'         => isset( $definition['icon'] ) ? (string) $definition['icon'] : 'square',
			'source'       => isset( $definition['source'] ) ? (string) $definition['source'] : '',
			'pro'          => ! empty( $definition['pro'] ),
			'capability'   => isset( $definition['capability'] ) ? (string) $definition['capability'] : 'read',
			'container'    => ! empty( $definition['container'] ),
			'child_meta'   => $child_meta,
			'default_span' => in_array( $span, self::SPANS, true ) ? $span : 12,
			'fields'       => $fields,
			'cache'        => isset( $definition['cache'] ) ? max( 0, (int) $definition['cache'] ) : 0,
			'trusted'      => ! empty( $definition['trusted'] ),
			'render'       => $definition['render'],
		);

		return true;
	}

	/**
	 * One widget's definition.
	 *
	 * @param string $type Widget type.
	 * @return array<string, mixed>|null
	 */
	public function get( string $type ): ?array {
		$this->boot();

		return $this->widgets[ $type ] ?? null;
	}

	/**
	 * Every widget, in the order registered.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function all(): array {
		$this->boot();

		return $this->widgets;
	}

	/**
	 * Remove a widget.
	 *
	 * @param string $type Widget type.
	 * @return bool Whether it was registered.
	 */
	public function unregister( string $type ): bool {
		if ( ! isset( $this->widgets[ $type ] ) ) {
			return false;
		}

		unset( $this->widgets[ $type ] );

		return true;
	}

	/**
	 * A widget's settings, sanitised per field: each made safe or defaulted, undeclared keys dropped.
	 *
	 * @param string $type  Widget type.
	 * @param mixed  $input Settings from a request, or stored ones.
	 * @return array<string, mixed> Empty when the type is not registered.
	 */
	public function settings( string $type, $input ): array {
		$widget = $this->get( $type );

		return $widget ? FieldTypes::values( $widget['fields'], $input ) : array();
	}

	/**
	 * Fire the register action, once.
	 *
	 * @return void
	 */
	private function boot(): void {
		if ( $this->booted ) {
			return;
		}
		$this->booted = true;

		// Adminify's own first, so add-ons can replace them.
		BuiltIn::register( $this );

		/**
		 * Fires once, the first time the widget registry is read. Register
		 * widgets here. Adminify's own are registered just before.
		 *
		 * @since 5.0.0
		 *
		 * @param Registry $registry The registry; call $registry->register( $type, $definition ).
		 */
		do_action( 'pxlbsadminify_module/admin/admin_ui_builder/register_widgets', $this );
	}

	/**
	 * Normalise a set of fields.
	 *
	 * @param mixed $fields Key => field.
	 * @return array<string, array<string, mixed>>|null Null when a field's type is unknown.
	 */
	private function fields( $fields ): ?array {
		$out = array();

		foreach ( (array) $fields as $key => $field ) {
			$type = is_array( $field ) && isset( $field['type'] ) ? $field['type'] : null;
			if ( ! is_string( $type ) || ! in_array( $type, FieldTypes::TYPES, true ) ) {
				return null;
			}

			$clean = array(
				'type'    => $type,
				'label'   => isset( $field['label'] ) ? (string) $field['label'] : '',
				'default' => array_key_exists( 'default', $field ) ? $field['default'] : FieldTypes::blank( $type ),
				'help'    => isset( $field['help'] ) ? (string) $field['help'] : '',
				'group'   => isset( $field['group'] ) && 'style' === $field['group'] ? 'style' : 'content',
			);

			if ( in_array( $type, array( 'select', 'multiselect' ), true ) ) {
				$clean['options'] = $field['options'] ?? array();
			}

			if ( isset( $field['placeholder'] ) && in_array( $type, array( 'text', 'textarea', 'url' ), true ) ) {
				$clean['placeholder'] = (string) $field['placeholder'];
			}

			if ( in_array( $type, array( 'number', 'range' ), true ) ) {
				foreach ( array( 'min', 'max', 'step' ) as $limit ) {
					if ( isset( $field[ $limit ] ) && is_numeric( $field[ $limit ] ) ) {
						$clean[ $limit ] = $field[ $limit ] + 0;
					}
				}
				// A unit (px, %, em…) is typed in a box that names it, not on a slider.
				if ( isset( $field['unit'] ) && is_string( $field['unit'] ) && '' !== $field['unit'] ) {
					$clean['unit'] = sanitize_text_field( $field['unit'] );
				}
			}

			$show_if = $field['show_if'] ?? null;
			if ( is_array( $show_if ) && isset( $show_if['field'] ) && is_string( $show_if['field'] ) ) {
				$operator         = $show_if['operator'] ?? '=';
				$clean['show_if'] = array(
					'field'    => $show_if['field'],
					'operator' => in_array( $operator, array( '=', '!=', 'in' ), true ) ? $operator : '=',
					'value'    => $show_if['value'] ?? '',
				);
			}

			$out[ (string) $key ] = $clean;
		}

		return $out;
	}

	/**
	 * Report a refused registration.
	 *
	 * @param string $type    The type that was being registered.
	 * @param string $message Why it was refused.
	 * @return bool Always false.
	 */
	private function refuse( string $type, string $message ): bool {
		_doing_it_wrong(
			__METHOD__,
			esc_html( sprintf( '%1$s: %2$s', $type, $message ) ),
			'5.0.0'
		);

		return false;
	}
}
