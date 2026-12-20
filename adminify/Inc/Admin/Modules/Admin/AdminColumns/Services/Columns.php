<?php
/**
 * Admin Columns — one list table's columns.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminColumns\Services
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminColumns\Services;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminColumns\AdminColumns;

/**
 * Applies one type's column config to its list screen and renders the columns this module owns.
 * Columns from WordPress or other plugins are left for them to render.
 */
class Columns {

	/** Always first when present: the checkbox, then Folders' drag handle. */
	const PINNED = array( 'cb', 'adminify_move' );

	/** @var \WP_Screen */
	private $screen;

	/** @var array<string, array> Configured columns by key, in order. */
	private $columns = array();

	/** @var array<int, string> */
	private $known;

	/** @var bool */
	private $taxonomy;

	/** @var string post_types, taxonomies, or one of AdminColumns::SCREENS. */
	private $scope;

	/**
	 * @param \WP_Screen  $screen The list screen.
	 * @param array       $entry  `{ columns, known }` as stored.
	 * @param string|bool $scope  post_types, taxonomies or one of AdminColumns::SCREENS (true: taxonomies).
	 */
	public function __construct( $screen, array $entry, $scope ) {
		$this->screen   = $screen;
		$this->scope    = is_bool( $scope ) ? ( $scope ? 'taxonomies' : 'post_types' ) : (string) $scope;
		$this->taxonomy = 'taxonomies' === $this->scope;
		$this->known    = array_map( 'strval', (array) ( $entry['known'] ?? array() ) );

		foreach ( (array) $entry['columns'] as $column ) {
			if ( is_array( $column ) && ! empty( $column['key'] ) ) {
				$column                               = array_merge( AdminColumns::COLUMN, $column );
				$this->columns[ (string) $column['key'] ] = $column;
			}
		}
	}

	/** Register the filters for this screen. */
	public function hook(): void {
		// Late, so columns other plugins and modules add are there to place.
		add_filter( 'manage_' . $this->screen->id . '_columns', array( $this, 'filter' ), 100 );
		add_action( 'admin_head', array( $this, 'widths' ) );

		// A post list showing Featured Image can set it from the list.
		if ( 'post_types' === $this->scope && in_array( 'featured_image', array_column( $this->columns, 'type' ), true ) ) {
			add_action( 'admin_enqueue_scripts', array( Thumbnails::class, 'enqueue' ) );
		}

		switch ( $this->scope ) {
			case 'taxonomies':
				add_filter( 'manage_' . $this->screen->taxonomy . '_custom_column', array( $this, 'render_term' ), 10, 3 );
				break;
			case 'media':
				add_action( 'manage_media_custom_column', array( $this, 'render' ), 10, 2 );
				break;
			case 'comments':
				add_action( 'manage_comments_custom_column', array( $this, 'render_comment' ), 10, 2 );
				break;
			case 'users':
				add_filter( 'manage_users_custom_column', array( $this, 'render_user' ), 10, 3 );
				break;
			default:
				add_action( 'manage_' . $this->screen->post_type . '_posts_custom_column', array( $this, 'render' ), 10, 2 );
		}
	}

	/**
	 * The list's columns, as configured.
	 *
	 * @param array<string, string> $columns Key => label, as the list has them.
	 * @return array<string, string>
	 */
	public function filter( $columns ) {
		$columns = (array) $columns;
		$out     = array();

		foreach ( self::PINNED as $key ) {
			if ( isset( $columns[ $key ] ) ) {
				$out[ $key ] = $columns[ $key ];
			}
		}

		foreach ( $this->columns as $key => $column ) {
			$builtin = in_array( $column['group'], array( 'default', 'taxonomy' ), true );

			// A default column the list no longer has (its plugin is gone): skip.
			if ( 'default' === $column['group'] && ! isset( $columns[ $column['type'] ] ) ) {
				continue;
			}

			// A copy of a column (key type__suffix) takes its label.
			$label = '' !== $column['label'] ? $column['label'] : ( $columns[ $key ] ?? $columns[ $column['type'] ] ?? '' );
			if ( '' === $label && ! $builtin ) {
				$label = AdminColumns::custom_for( $this->scope )[ $column['type'] ] ?? $column['type'];
			}

			$out[ $key ] = $label;
		}

		// Columns added since the list was configured — not hidden on purpose.
		foreach ( $columns as $key => $label ) {
			if ( ! isset( $out[ $key ] ) && ! in_array( (string) $key, $this->known, true ) ) {
				$out[ $key ] = $label;
			}
		}

		return $out;
	}

	/**
	 * One cell of a column this module owns.
	 *
	 * @param string $key     Column key.
	 * @param int    $post_id Row's post.
	 * @return void
	 */
	public function render( $key, $post_id ): void {
		$column = $this->columns[ (string) $key ] ?? null;
		if ( ! $column ) {
			return;
		}
		if ( in_array( $column['group'], array( 'default', 'taxonomy' ), true ) ) {
			// WordPress renders its own; a copy of one is drawn as it would be.
			if ( $column['key'] !== $column['type'] ) {
				echo $this->core_copy( $column['type'], get_post( (int) $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the list table's own markup.
			}
			return;
		}

		// The Featured Image cell holds buttons, which wp_kses_post() would strip.
		if ( 'custom' === $column['group'] && 'featured_image' === $column['type'] ) {
			$post = get_post( (int) $post_id );
			echo $post ? Thumbnails::cell( $post ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped as it is built.
			return;
		}

		echo wp_kses_post( self::text( $this->value( $column, (int) $post_id ) ) );
	}

	/**
	 * A copy of one of the list's own columns: what the list table draws for
	 * it, through its column method.
	 *
	 * @param string $type The column copied.
	 * @param object $item The row's post, term or comment.
	 * @return string
	 */
	private function core_copy( string $type, $item ): string {
		global $wp_list_table;
		if ( ! is_object( $wp_list_table ) || ! $item ) {
			return '';
		}

		ob_start();
		if ( is_callable( array( $wp_list_table, 'column_' . $type ) ) ) {
			$wp_list_table->{'column_' . $type}( $item );
		} elseif ( is_callable( array( $wp_list_table, 'column_default' ) ) ) {
			$returned = $wp_list_table->column_default( $item, $type );
			if ( is_string( $returned ) ) {
				echo $returned; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the list table's own markup.
			}
		}

		return (string) ob_get_clean();
	}

	/**
	 * One cell of a column this module owns, on the Comments list.
	 *
	 * @param string $key        Column key.
	 * @param int    $comment_id Row's comment.
	 * @return void
	 */
	public function render_comment( $key, $comment_id ): void {
		$column  = $this->columns[ (string) $key ] ?? null;
		$comment = get_comment( (int) $comment_id );
		if ( ! $column || ! $comment ) {
			return;
		}
		if ( 'default' === $column['group'] ) {
			if ( $column['key'] !== $column['type'] ) {
				echo $this->core_copy( $column['type'], $comment ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the list table's own markup.
			}
			return;
		}

		switch ( $column['type'] ) {
			case 'id':
				$value = $comment->comment_ID;
				break;
			case 'author_email':
				$value = '' !== $comment->comment_author_email ? sprintf( '<a href="mailto:%1$s">%1$s</a>', esc_attr( $comment->comment_author_email ) ) : '-';
				break;
			case 'author_ip':
				$value = '' !== $comment->comment_author_IP ? '<code>' . esc_html( $comment->comment_author_IP ) . '</code>' : '-';
				break;
			case 'approved':
				$status = wp_get_comment_status( $comment );
				$labels = array(
					'approved'   => __( 'Approved', 'adminify' ),
					'unapproved' => __( 'Pending', 'adminify' ),
					'spam'       => __( 'Spam', 'adminify' ),
					'trash'      => __( 'Trash', 'adminify' ),
				);
				$value  = esc_html( $labels[ $status ] ?? (string) $status );
				break;
			case 'word_count':
				$value = str_word_count( wp_strip_all_tags( $comment->comment_content ) );
				break;
			default:
				$value = '';
		}

		echo wp_kses_post( self::text( $value ) );
	}

	/**
	 * One cell of a column this module owns, on the Users list.
	 *
	 * @param string $output  What the cell holds so far.
	 * @param string $key     Column key.
	 * @param int    $user_id Row's user.
	 * @return string
	 */
	public function render_user( $output, $key, $user_id ) {
		$column = $this->columns[ (string) $key ] ?? null;
		$user   = get_userdata( (int) $user_id );
		if ( ! $column || ! $user ) {
			return $output;
		}

		// The Users list draws its columns inline, with no method to call: a
		// copy of one is drawn here.
		$type = $column['type'];
		if ( 'default' === $column['group'] ) {
			if ( $column['key'] === $type ) {
				return $output;
			}
			switch ( $type ) {
				case 'username':
					return esc_html( $user->user_login );
				case 'name':
					return esc_html( trim( $user->first_name . ' ' . $user->last_name ) );
				case 'email':
					return sprintf( '<a href="mailto:%1$s">%1$s</a>', esc_attr( $user->user_email ) );
				case 'role':
					$names = wp_roles()->get_names();
					return esc_html( implode( ', ', array_map( static fn ( $role ) => translate_user_role( $names[ $role ] ?? $role ), $user->roles ) ) );
				case 'posts':
					return (string) count_user_posts( $user->ID );
			}
			return $output;
		}

		switch ( $type ) {
			case 'id':
				return (string) $user->ID;
			case 'display_name':
				return esc_html( $user->display_name );
			case 'registered':
				return esc_html( mysql2date( get_option( 'date_format' ), $user->user_registered ) );
			case 'last_login':
				$when = (int) get_user_meta( $user->ID, \PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\BuiltIn\Health::LAST_LOGIN, true );
				/* translators: %s: how long ago, e.g. 3 hours. */
				return $when ? esc_html( sprintf( __( '%s ago', 'adminify' ), human_time_diff( $when ) ) ) : '-';
			case 'website':
				return '' !== $user->user_url ? sprintf( '<a href="%1$s" target="_blank" rel="noopener">%1$s</a>', esc_url( $user->user_url ) ) : '-';
		}

		return $output;
	}

	/**
	 * One cell of a column this module owns, on a taxonomy's list.
	 *
	 * @param string $content What the cell holds so far.
	 * @param string $key     Column key.
	 * @param int    $term_id Row's term.
	 * @return string
	 */
	public function render_term( $content, $key, $term_id ) {
		$column = $this->columns[ (string) $key ] ?? null;
		$term   = $column ? get_term( (int) $term_id ) : null;
		if ( ! $term instanceof \WP_Term ) {
			return $content;
		}
		if ( 'default' === $column['group'] ) {
			return $column['key'] !== $column['type'] ? $this->core_copy( $column['type'], $term ) : $content;
		}
		if ( 'custom' !== $column['group'] ) {
			return $content;
		}

		switch ( $column['type'] ) {
			case 'term_id':
				return (string) $term->term_id;
			case 'url_path':
				$link = get_term_link( $term );
				return is_string( $link ) ? '<code>' . esc_html( wp_make_link_relative( $link ) ) . '</code>' : '';
			case 'parent':
				$parent = $term->parent ? get_term( $term->parent ) : null;
				return $parent instanceof \WP_Term ? esc_html( $parent->name ) : '-';
		}

		return $content;
	}

	/**
	 * What a column shows for a post.
	 *
	 * @param array $column  A configured column.
	 * @param int   $post_id The post.
	 * @return mixed
	 */
	private function value( array $column, int $post_id ) {
		switch ( $column['group'] ) {
			case 'custom':
				$custom = self::custom( $column['type'], $post_id );
				if ( null !== $custom ) {
					return $custom;
				}
				if ( 'word_count' === $column['type'] ) {
					return str_word_count( wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) ) );
				}
				if ( 'permalink' === $column['type'] ) {
					$url = get_permalink( $post_id );
					return $url ? sprintf( '<a href="%1$s" target="_blank" rel="noopener">%1$s</a>', esc_url( $url ) ) : '';
				}
				if ( 'status' === $column['type'] ) {
					$status = get_post_status_object( (string) get_post_status( $post_id ) );
					return $status ? $status->label : '';
				}
				return '';

			case 'field':
				return Fields::value( $column['type'], $post_id );

			case 'function':
				$callback = $column['function'];
				if ( '' === $callback || ! is_callable( $callback ) ) {
					return '';
				}
				try {
					ob_start();
					$result = call_user_func( $callback, $post_id );
					$echoed = (string) ob_get_clean();
				} catch ( \Throwable $e ) {
					ob_end_clean();
					return '';
				}
				return null !== $result && '' !== $result ? $result : $echoed;

			case 'shortcode':
				return '' !== $column['shortcode'] ? do_shortcode( $column['shortcode'] ) : '';
		}

		return '';
	}

	/**
	 * The newer custom columns of a post list; null for one handled below.
	 *
	 * @param string $type    Column type.
	 * @param int    $post_id The post.
	 * @return string|int|null
	 */
	private static function custom( string $type, int $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return '';
		}

		switch ( $type ) {
			case 'id':
				return $post->ID;

			case 'slug':
				return '' !== $post->post_name ? '<code>' . esc_html( urldecode( $post->post_name ) ) . '</code>' : '-';

			case 'url_path':
				// Not yet public: the path it will have, greyed.
				if ( in_array( $post->post_status, array( 'draft', 'pending', 'future', 'auto-draft' ), true ) ) {
					if ( ! function_exists( 'get_sample_permalink' ) ) {
						require_once ABSPATH . 'wp-admin/includes/post.php';
					}
					$sample = get_sample_permalink( $post );
					if ( ! is_array( $sample ) || 2 !== count( $sample ) ) {
						return '-';
					}
					$path = (string) preg_replace( '/%[^%]+%/', (string) $sample[1], wp_make_link_relative( (string) $sample[0] ) );
					return '<code style="opacity:.6">' . esc_html( urldecode( $path ) ) . '</code>';
				}
				$link = get_permalink( $post );
				return $link ? '<code>' . esc_html( urldecode( wp_make_link_relative( $link ) ) ) . '</code>' : '-';

			case 'last_modified':
				$when = get_the_modified_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $post );
				// Who saved it last, as WordPress records it.
				$user = (int) get_post_meta( $post->ID, '_edit_last', true );
				$who  = $user ? get_the_author_meta( 'display_name', $user ) : '';
				return esc_html( (string) $when ) . ( $who ? '<br><span style="opacity:.7">' . esc_html( (string) $who ) . '</span>' : '' );

			case 'featured_image':
				// Drawn and escaped by Thumbnails; render() prints it as it is.
				return Thumbnails::cell( $post );

			case 'excerpt':
				$text = '' !== $post->post_excerpt ? $post->post_excerpt : $post->post_content;
				return esc_html( wp_trim_words( wp_strip_all_tags( strip_shortcodes( $text ) ), 20 ) );

			case 'parent':
				if ( ! $post->post_parent ) {
					return '-';
				}
				$link = get_edit_post_link( $post->post_parent );
				$name = get_the_title( $post->post_parent );
				return $link ? sprintf( '<a href="%s">%s</a>', esc_url( $link ), esc_html( $name ) ) : esc_html( $name );

			case 'menu_order':
				return (int) $post->menu_order;

			case 'file_name':
				$file = get_attached_file( $post->ID );
				return $file ? esc_html( wp_basename( $file ) ) : '-';

			case 'file_size':
				$file = get_attached_file( $post->ID );
				return $file && file_exists( $file ) ? esc_html( size_format( (int) filesize( $file ) ) ) : '-';

			case 'dimensions':
				$meta = wp_get_attachment_metadata( $post->ID );
				return ! empty( $meta['width'] ) ? esc_html( $meta['width'] . ' × ' . $meta['height'] ) : '-';

			case 'mime_type':
				return esc_html( (string) get_post_mime_type( $post ) );

			case 'alt_text':
				$alt = (string) get_post_meta( $post->ID, '_wp_attachment_image_alt', true );
				return '' !== $alt ? esc_html( $alt ) : '-';

			case 'caption':
				return '' !== $post->post_excerpt ? esc_html( $post->post_excerpt ) : '-';

			case 'template':
				$slug = (string) get_page_template_slug( $post );
				if ( '' === $slug ) {
					return esc_html__( 'Default', 'adminify' );
				}
				$templates = wp_get_theme()->get_page_templates( $post, $post->post_type );
				return esc_html( (string) ( $templates[ $slug ] ?? $slug ) );
		}

		return null;
	}

	/**
	 * A value as text: scalars as they are, a list of scalars joined, the rest
	 * dropped.
	 *
	 * @param mixed $value Any value.
	 * @return string
	 */
	private static function text( $value ): string {
		if ( is_bool( $value ) ) {
			return $value ? '✓' : '';
		}
		if ( is_scalar( $value ) ) {
			return (string) $value;
		}
		if ( is_array( $value ) ) {
			return implode( ', ', array_map( 'strval', array_filter( $value, 'is_scalar' ) ) );
		}

		return '';
	}

	/** Widths, as a style block in the head. */
	public function widths(): void {
		$css = '';
		foreach ( $this->columns as $key => $column ) {
			if ( '' === $column['width'] || ! (int) $column['width'] ) {
				continue;
			}
			$css .= sprintf(
				'.wp-list-table .column-%1$s{width:%2$d%3$s}',
				sanitize_html_class( (string) $key ),
				(int) $column['width'],
				'px' === $column['unit'] ? 'px' : '%'
			);
		}

		if ( '' !== $css ) {
			printf( "<style id=\"adminify-admin-columns-widths\">%s</style>\n", esc_html( $css ) );
		}
	}
}
