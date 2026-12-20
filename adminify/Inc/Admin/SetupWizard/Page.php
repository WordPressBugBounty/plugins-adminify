<?php
/**
 * The setup wizard's screen.
 *
 * @package PXLBSAdminify\Inc\Admin\SetupWizard
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\SetupWizard;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\MenuManager;
use PXLBSAdminify\Inc\Admin\Modules\ModuleLoader;
use PXLBSAdminify\Inc\Admin\Modules\ModulesManager;
use PXLBSAdminify\Inc\Admin\Shared\Boot;
use PXLBSAdminify\Inc\Admin\Shared\ViteManifest;
use PXLBSAdminify\Inc\Admin\Features\WhiteLabel\Settings as WhiteLabelSettings;

/**
 * The wizard page: printed on its own before wp-admin's header, with no admin chrome, then the request ends.
 * It saves through the settings panel's routes, plus SetupWizardController to finish or skip.
 */
class Page {

	/** The React entry, as vite.config.js names it. */
	const ENTRY = 'dev/admin/setup-wizard/index.tsx';

	/** Its boot global. */
	const BOOT_GLOBAL = 'PXLBSAdminifySetupWizard';

	/** On the page's <body>; styles.css keys on it. */
	const BODY_CLASS = 'pxlbsadminify-setup-wizard';

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'current_screen', array( $this, 'prepare' ) );
	}

	/**
	 * Whether this request is the wizard's page.
	 *
	 * @return bool
	 */
	public static function is_current(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check of which page this is.
		return is_admin() && isset( $_GET['page'] ) && MenuManager::WIZARD_SLUG === sanitize_key( wp_unslash( $_GET['page'] ) );
	}

	/**
	 * On the wizard's page only: print it, and stop.
	 *
	 * @return void
	 */
	public function prepare() {
		if ( ! self::is_current() || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Nothing of the Admin UI Builder's shell on this screen.
		add_filter( 'pxlbsadminify_module/admin/admin_ui_builder/admin_theme_renders', '__return_false' );

		$this->enqueue();
		$this->print_page();
		exit;
	}

	/** The mount point index.tsx looks for — the page's callback; print_page() runs first. */
	public function render() {
		echo '<div id="pxlbsadminify-root"></div>';
	}

	/**
	 * The page: its styles in the head, the mount point, then the scripts.
	 *
	 * @return void
	 */
	private function print_page() {
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php esc_html_e( 'Setup Wizard by Adminify', 'adminify' ); ?></title>
		<?php wp_styles()->do_items(); // The queue only: wp_print_styles() would also fire its action, which carries WordPress's deprecated emoji styles. ?>
</head>
<body class="wp-core-ui <?php echo esc_attr( self::BODY_CLASS ); ?>">
		<?php
		$this->render();
		// The media library's templates, for the logo upload, then every
		// script: WordPress's, and the entry with its boot data.
		require_once ABSPATH . WPINC . '/media-template.php';
		wp_print_media_templates();
		do_action( 'admin_print_footer_scripts' );
		?>
</body>
</html>
		<?php
	}

	/**
	 * The built entry, its stylesheet in the head, and its boot data.
	 *
	 * @return void
	 */
	public function enqueue() {
		$entry = ViteManifest::entry( self::ENTRY );
		if ( ! $entry ) {
			return;
		}

		// Only WordPress's own media scripts: other plugins' additions need admin_enqueue_scripts,
		// which never fires here.
		remove_all_actions( 'wp_enqueue_media' );
		wp_enqueue_media();
		wp_enqueue_style( 'dashicons' );

		ViteManifest::enqueue_styles( 'pxlbsadminify-setup-wizard', $entry );

		$light_logo = (array) WhiteLabelSettings::adminify( 'light_logo', array() );

		$boot                 = Boot::common();
		$boot['modules']      = ModulesManager::instance()->localized_data()['modules'];
		$theme                = ModuleLoader::instance()->resolve( 'admin/admin-ui-builder' );
		$boot['adminUiBuilder']   = $theme ? $theme->settings() : array();
		$boot['logo']         = ! empty( $light_logo['url'] ) ? esc_url_raw( $light_logo['url'] ) : PXLBSADMINIFY_ASSETS_IMAGE . 'logo.svg';
		$boot['settingsUrl']  = admin_url( 'admin.php?page=' . MenuManager::SLUG );
		$boot['dashboardUrl'] = admin_url();

		$src = ViteManifest::base_url() . $entry['js'];

		add_action(
			'admin_print_footer_scripts',
			static function () use ( $src, $boot ) {
				Boot::print_entry( self::BOOT_GLOBAL, $boot, $src );
			}
		);
	}
}
