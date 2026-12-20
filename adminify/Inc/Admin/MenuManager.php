<?php
/**
 * The Adminify admin menu and its submenus.
 *
 * @package PXLBSAdminify\Inc\Admin
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Features\WhiteLabel\Settings as WhiteLabelSettings;
use PXLBSAdminify\Inc\Helpers\NavigationHelper;
use PXLBSAdminify\Inc\Helpers\Utils;
use PXLBSAdminify\Inc\Admin\Settings\Init as SettingsPanel;
use PXLBSAdminify\Inc\Admin\SetupWizard\Page as SetupWizardPage;

/**
 * Registers the Adminify top-level menu and its submenus, mostly deep links into the panel SPA.
 * Entries come through four band filters (core, module, addon, footer), separated where two meet.
 * Module entries are indented; the addons band opens with an "Addons" heading
 * (pxlbsadminify_admin_menu_band_labels). An entry with 'child' => true is indented too.
 */
class MenuManager {

	/** Top-level menu slug — every submenu, Freemius menu and deep link uses it. */
	const SLUG = SettingsPanel::SLUG;

	/** Setup wizard page slug — the screen is SetupWizard\Page. */
	const WIZARD_SLUG = 'wp-adminify-setup-wizard';

	/** Support page slug — redirected out to the support site, never rendered. */
	const SUPPORT_SLUG = 'adminify-support';

	/** Slug prefix of the band separators — also the CSS hook that draws them (dev/scss/admin-menu.scss). */
	const SEPARATOR_SLUG = 'adminify-menu-separator-';

	/** Bands, in the order they appear in the menu. */
	const BANDS = array( 'core', 'modules', 'addons', 'footer' );

	/** Position an entry gets when its band filter didn't set one. */
	const DEFAULT_POSITION = 10;

	private static $instance = null;

	/** @var array|null The top-level menu entry, as captured before Freemius runs. */
	private $captured_menu_item = null;

	/** @var array|null Its submenu entries. */
	private $captured_submenu = null;

	/** @var callable|null Its page render callback. */
	private $captured_page_cb = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		// Priority 9: the top-level menu must exist before anything that
		// attaches itself as a submenu (admin_menu @ 10).
		add_action( 'admin_menu', array( $this, 'register' ), 9 );

		// Freemius strips the per-site top-level menu on multisite (admin_menu @ 999999999, SDK 2.13.1+).
		// Snapshot the menu just before it runs and restore it just after.
		add_action( 'admin_menu', array( $this, 'capture_menu' ), 999999998 );
		add_action( 'admin_menu', array( $this, 'restore_menu' ), PHP_INT_MAX );

		// Network admin: the top-level page, then only Support under it.
		add_action( 'network_admin_menu', array( $this, 'register_network_page' ) );
		add_action( 'network_admin_menu', array( $this, 'register_network' ), 1100 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_menu_styles' ) );
		add_action( 'admin_init', array( $this, 'handle_support_redirect' ) );
		add_action( 'admin_footer', array( $this, 'print_support_new_tab_script' ) );
	}

	// Menu definition.

	/**
	 * Every submenu under the Adminify top-level menu: collected band by band,
	 * ordered, then separated.
	 *
	 * @return array
	 */
	public function items() {
		return $this->add_separators( $this->prepare( $this->collect() ) );
	}

	/**
	 * Run the four band filters and tag each entry with its band; keys must be unique across bands.
	 *
	 * @return array
	 */
	private function collect() {
		/**
		 * Adminify's own entries: Settings, Setup Wizard, White Label, Addons.
		 *
		 * @param array $items Keyed array of menu items. See MenuManager's docblock.
		 */
		$groups = array(
			'core'    => apply_filters( 'pxlbsadminify_admin_menu_core_items', $this->core_items() ),

			/**
			 * Modules — Dashboard Widget, Code Snippets, Menu Editor, Admin Pages, …
			 *
			 * @param array $items Keyed array of menu items. See MenuManager's docblock.
			 */
			'modules' => apply_filters( 'pxlbsadminify_admin_menu_module_items', array() ),

			/**
			 * Addon plugins — Adminbar Editor, QuickMenu, Loginfy, RoleMaster Suite, …
			 *
			 * @param array $items Keyed array of menu items. See MenuManager's docblock.
			 */
			'addons'  => apply_filters( 'pxlbsadminify_admin_menu_addon_items', array() ),

			/**
			 * Tail of the menu — Support, Account.
			 *
			 * @param array $items Keyed array of menu items. See MenuManager's docblock.
			 */
			'footer'  => apply_filters( 'pxlbsadminify_admin_menu_footer_items', $this->footer_items() ),
		);

		$items = array();

		foreach ( $groups as $band => $group ) {
			foreach ( (array) $group as $key => $item ) {
				if ( is_array( $item ) ) {
					// The filter an entry arrived on is what bands it.
					$item['band'] = $band;
				}
				$items[ $key ] = $item;
			}
		}

		/**
		 * The merged, banded list — last chance to reorder or drop entries
		 * across band boundaries.
		 *
		 * @param array $items Keyed array of menu items, each carrying a 'band'.
		 */
		return apply_filters( 'pxlbsadminify_admin_menu_items', $items );
	}

	/** Adminify's own entries. */
	private function core_items() {
		$items = array(
			'settings' => array(
				'title'    => esc_html__( 'Settings', 'adminify' ),
				'slug'     => self::SLUG,
				'callback' => array( SettingsPanel::instance(), 'render_page' ),
				'position' => 10,
			),
		);

		// Link the wizard only while SetupWizard is running, the same condition it is built under.
		if ( $this->wizard_available() ) {
			$items['setup-wizard'] = array(
				'page_title' => esc_html__( 'Setup Wizard by Adminify', 'adminify' ),
				'title'      => esc_html__( 'Setup Wizard', 'adminify' ),
				'slug'       => self::WIZARD_SLUG,
				'callback'   => array( SetupWizardPage::instance(), 'render' ),
				'position'   => 20,
			);
		}

		return $items;
	}

	/**
	 * Tail entries. Freemius adds its own Account/Pricing submenu at
	 * admin_menu 999999999, which lands after everything here.
	 */
	private function footer_items() {
		return array( 'support' => $this->support_item() );
	}

	/** Support entry — also registered on its own for the network admin. */
	private function support_item() {
		return array(
			'page_title' => esc_html__( 'Get Support', 'adminify' ),
			'title'      => esc_html__( 'Support', 'adminify' ),
			'slug'       => self::SUPPORT_SLUG,
			// Never runs: handle_support_redirect() redirects on admin_init.
			'callback'   => '__return_null',
			'cap'        => 'manage_options',
			'position'   => 10,
		);
	}

	/**
	 * Drop malformed entries, fill defaults, order by band then position.
	 *
	 * @param array $items Raw items, straight off the filters.
	 * @return array
	 */
	private function prepare( $items ) {
		$cap      = apply_filters( 'pxlbsadminify_capability', 'manage_options' );
		$bands    = array_flip( self::BANDS );
		$prepared = array();
		$order    = 0;

		foreach ( (array) $items as $item ) {
			// A title plus one of slug/route is the minimum a usable entry needs;
			// anything else came from a broken filter callback.
			if ( ! is_array( $item ) || empty( $item['title'] ) ) {
				continue;
			}
			if ( empty( $item['slug'] ) && empty( $item['route'] ) ) {
				continue;
			}

			$item += array(
				'page_title' => $item['title'],
				'cap'        => $cap,
				'callback'   => '',
				'position'   => self::DEFAULT_POSITION,
				'band'       => 'modules',
			);

			// An unknown band would sort ahead of everything; park it in modules.
			if ( ! isset( $bands[ $item['band'] ] ) ) {
				$item['band'] = 'modules';
			}

			if ( ! empty( $item['child'] ) || $this->band_indents( $item['band'] ) ) {
				$item['title'] = '<span class="adminify-submenu-child">' . $item['title'] . '</span>';
			}

			// Third sort key: entries sharing a band and position keep filter order.
			$item['_order'] = $order++;
			$prepared[]     = $item;
		}

		usort(
			$prepared,
			function ( $a, $b ) use ( $bands ) {
				if ( $a['band'] !== $b['band'] ) {
					return $bands[ $a['band'] ] - $bands[ $b['band'] ];
				}
				if ( $a['position'] === $b['position'] ) {
					return $a['_order'] - $b['_order'];
				}
				return $a['position'] < $b['position'] ? -1 : 1;
			}
		);

		return $prepared;
	}

	/**
	 * Insert a separator wherever the band changes between two neighbours, so
	 * empty bands cost nothing and no line is ever drawn first or last.
	 *
	 * @param array $items Sorted items.
	 * @return array
	 */
	private function add_separators( $items ) {
		$out  = array();
		$band = null;

		foreach ( $items as $item ) {
			if ( null !== $band && $item['band'] !== $band ) {
				$label = $this->band_label( $item['band'] );

				// An indented band needs no rule above it.
				if ( '' === $label && $this->band_indents( $item['band'] ) ) {
					$out[] = $item;
					$band  = $item['band'];
					continue;
				}

				$out[] = array(
					// No label: the CSS turns the whole link into a rule.
					'title'      => $label
						? '<span class="adminify-menu-sep adminify-menu-sep--label">' . $label . '</span>'
						: '<span class="adminify-menu-sep" aria-hidden="true"></span>',
					'page_title' => $label,
					'slug'       => self::SEPARATOR_SLUG . count( $out ),
					'cap'        => $item['cap'],
					'callback'   => '__return_null',
					'band'       => $item['band'],
					'position'   => $item['position'],
				);
			}

			$out[] = $item;
			$band  = $item['band'];
		}

		return $out;
	}

	/** Whether a band's entries are drawn indented. */
	private function band_indents( $band ) {
		return 'modules' === $band;
	}

	/** Heading for the separator that opens a band, or ''. */
	private function band_label( $band ) {
		$labels = apply_filters( 'pxlbsadminify_admin_menu_band_labels', array( 'addons' => esc_html__( 'Addons', 'adminify' ) ) );

		return isset( $labels[ $band ] ) ? (string) $labels[ $band ] : '';
	}

	/** True while the setup wizard is still pending — see SetupWizard\SetupWizard. */
	private function wizard_available() {
		if ( '1' === get_option( 'pxlbsadminify_setup_wizard_ran' ) ) {
			return false;
		}
		return (bool) apply_filters( 'pxlbsadminify_show_setup_wizard', true );
	}

	// Registration.

	public function register() {
		$label = WhiteLabelSettings::menu_label();

		$hook = add_menu_page(
			$label,
			$label,
			'manage_options',
			self::SLUG,
			array( SettingsPanel::instance(), 'render_page' ),
			WhiteLabelSettings::menu_icon(),
			30
		);

		foreach ( $this->items() as $item ) {
			$this->add_item( $item );
		}

		// The post-activation redirect points at the wizard from the dashboard,
		// so it needs a hidden page there as well.
		if ( $this->wizard_available() ) {
			add_dashboard_page( '', '', 'manage_options', self::WIZARD_SLUG, array( SetupWizardPage::instance(), 'render' ) );
			// Out of the menu once WordPress has checked access to the page, before the menu is read or printed.
			add_action(
				'admin_head',
				static function () {
					remove_submenu_page( 'index.php', self::WIZARD_SLUG );
				}
			);
		}

		// Panel assets load on the panel screen only.
		add_action(
			'load-' . $hook,
			function () {
				$panel = SettingsPanel::instance();
				add_action( 'admin_enqueue_scripts', array( $panel, 'enqueue_assets' ) );
			}
		);
	}

	/** Network admin: the panel is registered elsewhere, only Support is added here. */
	public function register_network() {
		$this->add_item( $this->support_item() );
	}

	/**
	 * The network admin's top-level page, drawn by Pro on `pxlbsadminify_network_settings_page`.
	 * Without Pro it explains what a licence adds; `pxlbsadminify/admin_settings/network` can replace that.
	 *
	 * @return void
	 */
	public function register_network_page() {
		$label = WhiteLabelSettings::menu_label();

		add_menu_page( $label, $label, 'manage_options', self::SLUG, array( $this, 'render_network_page' ), WhiteLabelSettings::menu_icon(), 30 );
	}

	/**
	 * @return void
	 */
	public function render_network_page() {
		if ( Shared\Pro::is_active() && has_action( 'pxlbsadminify_network_settings_page' ) ) {
			/** Fires to draw the network admin's Adminify page. */
			do_action( 'pxlbsadminify_network_settings_page' );
			return;
		}

		$content = sprintf(
			'<div class="%1$s"><h2>%2$s</h2> <a href="%3$s" target="_blank">%4$s</a></div>',
			'adminify-pro-feature adminify-pro-notice',
			esc_html__( 'Network Settings', 'adminify' ),
			esc_url( NavigationHelper::PRICING_URL ),
			esc_html__( 'Please Upgrade or Activate License', 'adminify' )
		);

		echo wp_kses_post( apply_filters( 'pxlbsadminify/admin_settings/network', $content ) );
	}

	/**
	 * Snapshot the top-level menu, its submenu and its page callback right
	 * before Freemius's _prepare_admin_menu (priority 999999999) can remove them.
	 *
	 * @return void
	 */
	public function capture_menu() {
		global $menu, $submenu, $wp_filter;

		$hook = 'toplevel_page_' . self::SLUG;

		foreach ( (array) $menu as $item ) {
			if ( isset( $item[2] ) && self::SLUG === $item[2] ) {
				$this->captured_menu_item = $item;
				break;
			}
		}

		if ( isset( $submenu[ self::SLUG ] ) ) {
			$this->captured_submenu = $submenu[ self::SLUG ];
		}

		if ( isset( $wp_filter[ $hook ] ) ) {
			foreach ( $wp_filter[ $hook ]->callbacks as $callbacks ) {
				foreach ( $callbacks as $callback ) {
					$this->captured_page_cb = $callback['function'];
					break 2;
				}
			}
		}
	}

	/**
	 * Put back whatever Freemius removed: the top-level entry, its submenu
	 * and the page callback. Nothing to do when nothing was removed.
	 *
	 * @return void
	 */
	public function restore_menu() {
		global $menu, $submenu;

		$hook = 'toplevel_page_' . self::SLUG;

		if ( ! has_action( $hook ) && $this->captured_page_cb ) {
			add_action( $hook, $this->captured_page_cb );
		}

		$has_top = false;
		foreach ( (array) $menu as $item ) {
			if ( isset( $item[2] ) && self::SLUG === $item[2] ) {
				$has_top = true;
				break;
			}
		}
		if ( ! $has_top && $this->captured_menu_item ) {
			$menu[] = $this->captured_menu_item; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- restoring the entry Freemius removed.
		}

		if ( empty( $submenu[ self::SLUG ] ) && $this->captured_submenu ) {
			$submenu[ self::SLUG ] = $this->captured_submenu; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- restoring the entries Freemius removed.
		}
	}

	private function add_item( $item ) {
		$slug = ! empty( $item['route'] )
			? esc_url( admin_url( 'admin.php?page=' . self::SLUG . $item['route'] ) )
			: $item['slug'];

		// No $position: WP treats it as an insertion index, not a weight; items() already sorted the list.
		$hook = add_submenu_page(
			self::SLUG,
			$item['page_title'],
			$item['title'],
			$item['cap'],
			$slug,
			$item['callback']
		);

		if ( ! $hook ) {
			return;
		}

		/**
		 * Fires once a submenu page is registered, so a module can hang `load-<hook>` on the hook suffix.
		 *
		 * @param string $hook Page hook suffix.
		 * @param array  $item The prepared menu item.
		 */
		do_action( 'pxlbsadminify_admin_menu_page', $hook, $item );
	}

	/**
	 * The menu's stylesheet, on every admin page: image icons kept at 20px
	 * and the band separators drawn (dev/scss/admin-menu.scss).
	 */
	public function enqueue_menu_styles() {
		wp_enqueue_style( 'pxlbsadminify-admin-menu', PXLBSADMINIFY_ASSETS . 'admin/css/admin-menu' . Utils::assets_ext( '.css' ), array(), PXLBSADMINIFY_VER );
	}

	// Support.

	/**
	 * Redirect the Support page out to the support site on admin_init, before
	 * any output has been sent.
	 */
	public function handle_support_redirect() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check, no state change.
		if ( ! isset( $_GET['page'] ) || sanitize_key( wp_unslash( $_GET['page'] ) ) !== self::SUPPORT_SLUG ) {
			return;
		}

		$redirect_url = NavigationHelper::support_url();

		add_filter(
			'allowed_redirect_hosts',
			function ( $hosts ) {
				$hosts[] = 'wpadminify.com';
				$hosts[] = 'wordpress.org';
				return $hosts;
			}
		);

		wp_safe_redirect( $redirect_url, 301 );
		exit;
	}

	/** Support opens off-site, so open it in a new tab. */
	public function print_support_new_tab_script() {
		?>
		<script type="text/javascript">
			jQuery(document).ready(function($) {
				$('a[href="admin.php?page=<?php echo esc_js( self::SUPPORT_SLUG ); ?>"]').attr('target', '_blank');
			});
		</script>
		<?php
	}
}
