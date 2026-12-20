<?php
/**
 * What the Folders module puts on admin screens.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Productivity\Folders\Concerns
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Productivity\Folders\Concerns;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\Productivity\Folders\FoldersController;
use PXLBSAdminify\Inc\Admin\Shared\Boot;
use PXLBSAdminify\Inc\Admin\Shared\ViteManifest;

/**
 * Loads the Folders React entry: `tree` mode on folder-enabled list and Media screens,
 * `media` mode wherever the media modal can open. Writes go through FoldersController.
 */
trait Assets {

	abstract public static function get_post_type_taxonomy( $post_type );

	abstract public function is_module_active( $post_type = null );

	abstract public function folder_payload( $post_type );

	/** @var array|null The entry and its boot data, once enqueued. */
	private $folders_entry = null;

	/**
	 * List and Media screens folders are on for.
	 *
	 * @return void
	 */
	public function enqueue_scripts() {
		if ( ! $this->is_module_active() ) {
			return;
		}

		$screen    = get_current_screen();
		$post_type = ( 'media' === $screen->base && 'add' === $screen->action ) ? 'attachment' : $screen->post_type;

		if ( 'attachment' === $post_type ) {
			wp_enqueue_media();
		}

		// Rows and tiles are dragged onto the sidebar with jQuery UI.
		wp_enqueue_script( 'jquery-ui-draggable' );
		wp_enqueue_script( 'jquery-ui-droppable' );

		$this->enqueue_entry( 'tree', $post_type );
	}

	/**
	 * Anywhere the media modal can open: its folder filter and the
	 * uploader's folder choice.
	 *
	 * @return void
	 */
	public function enqueue_scripts_for_media_uploads() {
		wp_enqueue_media();
		// The modal's sidebar takes files dragged from its grid.
		wp_enqueue_script( 'jquery-ui-draggable' );
		wp_enqueue_script( 'jquery-ui-droppable' );
		$this->enqueue_entry( 'media', 'attachment' );
	}

	/**
	 * The classic editor's media modal. The block editor has its own hook.
	 *
	 * @param string $hook Current admin page.
	 * @return void
	 */
	public function maybe_enqueue_for_classic_editor( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( $screen && method_exists( $screen, 'is_block_editor' ) && $screen->is_block_editor() ) {
			return;
		}

		$this->enqueue_scripts_for_media_uploads();
	}

	/**
	 * The stylesheet now, the entry and its boot data in the footer of
	 * whichever screen this is — wp-admin, the Customizer or Elementor.
	 *
	 * @param string $mode      'tree' or 'media'.
	 * @param string $post_type Post type the folders are for.
	 * @return void
	 */
	private function enqueue_entry( $mode, $post_type ) {
		if ( $this->folders_entry ) {
			return;
		}

		$entry = ViteManifest::entry( self::ENTRY );
		if ( ! $entry ) {
			return;
		}

		// Beside a list the sidebar lays out the screen, so its styles come now and its code is
		// preloaded. In an editor both wait for the media modal's first open, and so does the tree.
		$app     = 'tree' === $mode ? ViteManifest::entry( self::APP ) : null;
		$preload = array();
		if ( $app ) {
			ViteManifest::enqueue_styles( 'pxlbsadminify-folders', $app );
			$preload = array_merge( array( $app['js'] ), ViteManifest::imported_files( $app['js'] ) );
		}

		$boot             = Boot::common();
		$boot['mode']     = $mode;
		$boot['postType'] = $post_type;
		$boot['taxonomy'] = self::get_post_type_taxonomy( $post_type );
		$boot['tree']     = $app ? $this->folder_payload( $post_type ) : array(
			'folders'       => array(),
			'total'         => 0,
			'uncategorized' => 0,
		);
		$boot['isPro']    = $this->has_pro_licence();
		$boot['limit']    = FoldersController::limit();
		// Filing items is for everyone who edits them; changing the folders
		// themselves is not (FoldersController::can_manage()).
		$boot['canManage'] = current_user_can( FoldersController::manage_cap( $post_type ) );

		$this->folders_entry = array(
			'src'     => ViteManifest::base_url() . $entry['js'],
			'boot'    => $boot,
			'preload' => $preload,
		);

		foreach ( array( 'admin_print_footer_scripts', 'customize_controls_print_footer_scripts', 'elementor/editor/footer' ) as $footer ) {
			add_action( $footer, array( $this, 'print_entry' ) );
		}
	}

	/**
	 * Print the entry once, whichever footer comes first.
	 *
	 * @return void
	 */
	public function print_entry() {
		if ( empty( $this->folders_entry['src'] ) ) {
			return;
		}

		foreach ( $this->folders_entry['preload'] as $file ) {
			printf( '<link rel="modulepreload" href="%s">' . "\n", esc_url( ViteManifest::base_url() . $file ) );
		}
		Boot::print_entry( self::BOOT_GLOBAL, $this->folders_entry['boot'], $this->folders_entry['src'] );
		$this->folders_entry['src'] = '';
	}

	/**
	 * The grid's attachment template carries each item's folder ids, so a
	 * drop knows whether it is already filed.
	 *
	 * @return void
	 */
	public function modify_media_templates() {
		?>
		<script>
			// Plain JS: the block editor prints the templates before jQuery.
			(function () {
				var template = document.getElementById('tmpl-attachment');
				if (template) {
					template.innerHTML = template.innerHTML.replace('data.orientation }}">', 'data.orientation }}" data-folders="{{ data.media_folder }}">');
				}
			})();
		</script>
		<?php
	}

	/**
	 * The layout class styles.css keys off.
	 *
	 * @param string $classes Space-separated classes.
	 * @return string
	 */
	public function admin_body_class( $classes ) {
		if ( $this->is_module_active() ) {
			$classes .= ' has-folder-options ';
		}
		return $classes;
	}

	/**
	 * The sidebar's mount point, moved in front of the screen's content so
	 * the two sit side by side.
	 *
	 * @return void
	 */
	public function add_footer_markup() {
		if ( ! $this->is_module_active() ) {
			return;
		}
		?>
		<div id="pxlbsadminify-root" class="pxlbsadminify-folders"></div>
		<script>
			(function () {
				var root = document.getElementById('pxlbsadminify-root');
				var body = document.getElementById('wpbody');
				var content = document.getElementById('wpbody-content');
				if (root && body && content) {
					body.insertBefore(root, content);
				}
			})();
		</script>
		<?php
	}
}
