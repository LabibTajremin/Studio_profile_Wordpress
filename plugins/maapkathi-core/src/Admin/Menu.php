<?php
/**
 * Custom top-level "Maapkathi" admin menu and its top-level screen renderers.
 *
 * @package Maapkathi\Core
 */

declare( strict_types = 1 );

namespace Maapkathi\Core\Admin;

use Maapkathi\Core\Roles\Roles;
use Maapkathi\Core\Theme\HexColor;
use Maapkathi\Core\Theme\ThemeSettings;
use Maapkathi\Core\Storage\Adapters\LocalStorageAdapter;
use Maapkathi\Core\Admin\Screens\HeroScreen;
use Maapkathi\Core\Admin\Screens\ApprovalsScreen;
use Maapkathi\Core\Admin\Screens\UsersScreen;
use Maapkathi\Core\Admin\Screens\SiteTextScreen;
use Maapkathi\Core\Admin\Screens\FooterScreen;
use Maapkathi\Core\Admin\Screens\HomepageScreen;
use Maapkathi\Core\Admin\Screens\SectionsScreen;
use Maapkathi\Core\Admin\Screens\SettingsScreen;
use Maapkathi\Core\Admin\Screens\InquiriesScreen;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Custom top-level "Maapkathi" admin menu (§9) with the 17 screens from
 * §3.3. Projects/Services/Team/Testimonials/Clients/Awards/FAQs/Values/
 * Stats/Process-Steps are native WordPress post-type screens nested here
 * via PostTypes::show_in_menu('maapkathi') — sortable/filterable list
 * tables and full create/edit/delete come from WordPress core, with the
 * extra typed fields added by Fields\MetaBoxes. Every screen here still
 * checks capability on both render and any write action.
 */
final class Menu {

	/**
	 * Wires up the admin_menu and admin_enqueue_scripts hooks.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		// After every content type has added its own entry.
		add_action( 'admin_menu', array( $this, 'order_menu' ), 999 );
		add_action( 'admin_head', array( $this, 'print_menu_styles' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * The Maapkathi menu, in groups, top to bottom. Every screen has one
	 * job and every setting one screen:
	 *
	 * - Site: what the site looks like and shows — the homepage and its
	 *   sections (with each section's own options), the hero, the global
	 *   look (colours, fonts, header, motion) and the footer.
	 * - Content: the items the sections and pages list.
	 * - Text: wording that is not part of an item.
	 * - Inbox: what visitors and editors send in.
	 * - Admin: studio details, contact, map, SEO, behaviour; people.
	 *
	 * Anything not listed (a content type added later) joins the end of
	 * Content, so nothing ever drops out of the menu.
	 *
	 * @return array<string,array{label:string,items:array<int,string>}>
	 */
	public static function menu_groups(): array {
		return array(
			'site'    => array(
				'label' => __( 'Site', 'maapkathi' ),
				'items' => array( 'maapkathi-homepage', 'maapkathi-hero', 'maapkathi-appearance', 'maapkathi-footer' ),
			),
			'content' => array(
				'label' => __( 'Content', 'maapkathi' ),
				'items' => array(
					'edit.php?post_type=mk_project',
					'edit.php?post_type=mk_reel',
					'edit.php?post_type=mk_service',
					'edit.php?post_type=mk_process_step',
					'edit.php?post_type=mk_member',
					'edit.php?post_type=mk_testimonial',
					'edit.php?post_type=mk_client',
					'edit.php?post_type=mk_partner',
					'edit.php?post_type=mk_award',
					'edit.php?post_type=mk_value',
					'edit.php?post_type=mk_stat',
					'edit.php?post_type=mk_faq',
					'edit.php',
				),
			),
			'text'    => array(
				'label' => __( 'Text', 'maapkathi' ),
				'items' => array( 'maapkathi-sections', 'maapkathi-site-text' ),
			),
			'inbox'   => array(
				'label' => __( 'Inbox', 'maapkathi' ),
				'items' => array( 'maapkathi-inquiries', 'maapkathi-approvals' ),
			),
			'admin'   => array(
				'label' => __( 'Admin', 'maapkathi' ),
				'items' => array( 'maapkathi-settings', 'maapkathi-users', 'profile.php' ),
			),
		);
	}

	/**
	 * Puts the Maapkathi submenu in the order of menu_groups(), with a
	 * small heading over each group. A heading is only added above a group
	 * the current user can see at least one entry of.
	 *
	 * @return void
	 */
	public function order_menu(): void {
		global $submenu;

		if ( empty( $submenu['maapkathi'] ) || ! is_array( $submenu['maapkathi'] ) ) {
			return;
		}

		$by_slug = array();
		foreach ( $submenu['maapkathi'] as $entry ) {
			$by_slug[ (string) $entry[2] ] = $entry;
		}

		$ordered = array();
		if ( isset( $by_slug['maapkathi'] ) ) {
			$ordered[] = $by_slug['maapkathi'];
			unset( $by_slug['maapkathi'] );
		}

		$groups = self::menu_groups();
		foreach ( $groups as $key => $group ) {
			$items = array();
			foreach ( $group['items'] as $slug ) {
				if ( isset( $by_slug[ $slug ] ) ) {
					$items[] = $by_slug[ $slug ];
					unset( $by_slug[ $slug ] );
				}
			}
			// Content types the list does not know about yet.
			if ( 'content' === $key ) {
				foreach ( $by_slug as $slug => $entry ) {
					if ( str_starts_with( $slug, 'edit.php' ) ) {
						$items[] = $entry;
						unset( $by_slug[ $slug ] );
					}
				}
			}
			if ( $items ) {
				$ordered[] = array( $group['label'], 'read', '#mk-menu-group-' . $key, $group['label'] );
				$ordered   = array_merge( $ordered, $items );
			}
		}

		// Anything else keeps its place at the end rather than vanishing.
		foreach ( $by_slug as $entry ) {
			$ordered[] = $entry;
		}

		$submenu['maapkathi'] = $ordered; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- reordering our own submenu is the point.
	}

	/**
	 * Styles the group headings in the Maapkathi submenu. Printed on every
	 * admin page, because the menu is on every admin page.
	 *
	 * @return void
	 */
	public function print_menu_styles(): void {
		echo '<style id="mk-menu-groups">'
			. '#toplevel_page_maapkathi .wp-submenu a[href^="#mk-menu-group-"]{pointer-events:none;cursor:default;margin-top:.55em;padding-top:.35em;font-size:10px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;opacity:.55;box-shadow:none}'
			. '#toplevel_page_maapkathi .wp-submenu li:has(> a[href^="#mk-menu-group-"]){border-top:1px solid rgba(255,255,255,.08)}'
			. '#toplevel_page_maapkathi .wp-submenu a[href^="#mk-menu-group-"]:focus{box-shadow:none}'
			. '</style>';
	}

	/**
	 * Registers the "Maapkathi" top-level menu and its 17 §3.3 submenu pages.
	 *
	 * @return void
	 */
	public function register_menu(): void {
		$cap = Roles::CAP_EDIT_CONTENT;

		add_menu_page(
			__( 'Maapkathi', 'maapkathi' ),
			__( 'Maapkathi', 'maapkathi' ),
			$cap,
			'maapkathi',
			array( $this, 'render_dashboard' ),
			'dashicons-admin-multisite',
			3
		);

		// #1 Dashboard (the top-level page itself).
		add_submenu_page( 'maapkathi', __( 'Dashboard', 'maapkathi' ), __( 'Dashboard', 'maapkathi' ), $cap, 'maapkathi', array( $this, 'render_dashboard' ) );

		// Homepage: every homepage section's order, on/off switch, wording
		// and items, in one place (it replaced the Section Builder, the
		// Appearance section table and the Settings section switches).
		add_submenu_page( 'maapkathi', __( 'Homepage', 'maapkathi' ), __( 'Homepage', 'maapkathi' ), Roles::CAP_MANAGE_SETTINGS, HomepageScreen::SLUG, array( $this, 'render_homepage' ) );

		// #8 Blog (list) — core 'post' type menu can't take show_in_menu, so
		// alias it in here explicitly; #9 Blog editor is WP's native
		// post-new.php/post.php, reached from that list as usual.
		add_submenu_page( 'maapkathi', __( 'Blog', 'maapkathi' ), __( 'Blog', 'maapkathi' ), $cap, 'edit.php' );

		// #11 Hero.
		add_submenu_page( 'maapkathi', __( 'Hero', 'maapkathi' ), __( 'Hero', 'maapkathi' ), $cap, 'maapkathi-hero', array( $this, 'render_hero' ) );

		// Enquiries inbox — carries an unread count bubble, the same
		// affordance WordPress uses for pending comments, so a new
		// enquiry is impossible to miss.
		$unread      = InquiriesScreen::unread_count();
		$inbox_label = __( 'Enquiries', 'maapkathi' );
		if ( $unread > 0 ) {
			$inbox_label .= sprintf(
				' <span class="awaiting-mod"><span class="pending-count">%d</span></span>',
				$unread
			);
		}
		add_submenu_page( 'maapkathi', __( 'Enquiries', 'maapkathi' ), $inbox_label, $cap, 'maapkathi-inquiries', array( $this, 'render_inquiries' ) );

		// #12 Approvals.
		add_submenu_page( 'maapkathi', __( 'Approvals', 'maapkathi' ), __( 'Approvals', 'maapkathi' ), Roles::CAP_APPROVE_REVISIONS, 'maapkathi-approvals', array( $this, 'render_approvals' ) );

		// #13 Users.
		add_submenu_page( 'maapkathi', __( 'Users', 'maapkathi' ), __( 'Users', 'maapkathi' ), Roles::CAP_MANAGE_USERS, 'maapkathi-users', array( $this, 'render_users' ) );

		// #14 Appearance.
		add_submenu_page( 'maapkathi', __( 'Design', 'maapkathi' ), __( 'Design', 'maapkathi' ), Roles::CAP_MANAGE_APPEARANCE, 'maapkathi-appearance', array( $this, 'render_appearance' ) );

		// Headings of the inner pages (the homepage's are on Homepage).
		add_submenu_page( 'maapkathi', __( 'Page headings', 'maapkathi' ), __( 'Page headings', 'maapkathi' ), Roles::CAP_MANAGE_SETTINGS, 'maapkathi-sections', array( $this, 'render_sections' ) );

		add_submenu_page( 'maapkathi', __( 'Footer', 'maapkathi' ), __( 'Footer', 'maapkathi' ), Roles::CAP_MANAGE_APPEARANCE, 'maapkathi-footer', array( $this, 'render_footer' ) );

		add_submenu_page( 'maapkathi', __( 'Site Text', 'maapkathi' ), __( 'Site Text', 'maapkathi' ), Roles::CAP_MANAGE_SETTINGS, 'maapkathi-site-text', array( $this, 'render_site_text' ) );

		// #16 Settings.
		add_submenu_page( 'maapkathi', __( 'Settings', 'maapkathi' ), __( 'Settings', 'maapkathi' ), Roles::CAP_MANAGE_SETTINGS, 'maapkathi-settings', array( $this, 'render_settings' ) );

		// #17 Account — WordPress already owns this at profile.php; alias it
		// in so it's reachable from the Maapkathi menu without duplicating
		// WP's own password/profile security logic.
		add_submenu_page( 'maapkathi', __( 'Account', 'maapkathi' ), __( 'Account', 'maapkathi' ), 'read', 'profile.php' );
	}

	/**
	 * Whether the current screen is the add/edit screen of one of the
	 * plugin's own content types.
	 *
	 * Those screens are rendered by WordPress at post.php / post-new.php,
	 * so their hook suffix never contains "maapkathi" — but they carry the
	 * plugin's meta boxes, and the media and icon pickers inside them need
	 * the same bundle the plugin's own screens load.
	 *
	 * @param string $hook Current admin page hook suffix.
	 * @return bool
	 */
	private function is_mk_post_screen( string $hook ): bool {
		if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
			return false;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		return $screen instanceof \WP_Screen && str_starts_with( (string) $screen->post_type, 'mk_' );
	}

	/**
	 * Enqueues the admin CSS/JS bundle on Maapkathi screens only.
	 *
	 * @param string $hook Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_assets( string $hook ): void {
		if ( ! str_contains( $hook, 'maapkathi' ) && ! $this->is_mk_post_screen( $hook ) ) {
			return;
		}

		// The Settings and Hero screens pick images from the Media
		// Library, which needs core's media modal scripts loaded — and so
		// do the logo and icon fields on the content edit screens, which
		// is why those screens are included above. Without it their
		// "Choose image" buttons are inert.
		wp_enqueue_media();

		// Versioned by the file's own timestamp rather than MK_DB_VERSION,
		// which only moves with schema changes: a CSS-only fix would
		// otherwise stay hidden behind a cached copy.
		$admin_css_mtime   = filemtime( MK_PLUGIN_DIR . 'assets/admin/admin.css' );
		$admin_css_version = false !== $admin_css_mtime ? (string) $admin_css_mtime : MK_DB_VERSION;
		wp_enqueue_style( 'maapkathi-admin', MK_PLUGIN_URL . 'assets/admin/admin.css', array(), $admin_css_version );
		wp_enqueue_script( 'maapkathi-admin', MK_PLUGIN_URL . 'assets/admin/admin.js', array( 'jquery' ), MK_DB_VERSION, true );
		wp_localize_script(
			'maapkathi-admin',
			'mkAdmin',
			array(
				'chooseImage' => __( 'Choose image', 'maapkathi' ),
				'useImage'    => __( 'Use this image', 'maapkathi' ),
			)
		);

		// The Homepage screen is the only one that needs a sortable, so its
		// script and jQuery UI stay off every other Maapkathi page.
		if ( str_contains( $hook, HomepageScreen::SLUG ) ) {
			$home_js = MK_PLUGIN_DIR . 'assets/admin/homepage.js';
			wp_enqueue_script( 'maapkathi-homepage', MK_PLUGIN_URL . 'assets/admin/homepage.js', array( 'jquery-ui-sortable' ), (string) ( file_exists( $home_js ) ? filemtime( $home_js ) : MK_DB_VERSION ), true );
			wp_localize_script(
				'maapkathi-homepage',
				'mkHome',
				array(
					'unsaved'       => __( 'Unsaved changes — press Save homepage.', 'maapkathi' ),
					'duplicate'     => __( 'Duplicate', 'maapkathi' ),
					'remove'        => __( 'Delete', 'maapkathi' ),
					'copyBadge'     => __( 'copy', 'maapkathi' ),
					'newBadge'      => __( 'new', 'maapkathi' ),
					'newNote'       => __( 'Save first, then edit its text here.', 'maapkathi' ),
					/* translators: %s: the section's name. */
					'confirmDelete' => __( 'Remove the "%s" section from your homepage?', 'maapkathi' ),
				)
			);
		}
	}

	/**
	 * Renders the Maapkathi dashboard: storage usage and pending-approval count.
	 *
	 * @return void
	 */
	public function render_dashboard(): void {
		if ( ! current_user_can( Roles::CAP_EDIT_CONTENT ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'maapkathi' ) );
		}

		$usage   = ( new LocalStorageAdapter() )->usage();
		$disk_gb = round( $usage['bytes'] / ( 1024 ** 3 ), 2 );
		$percent = round( ( $usage['bytes'] / ( 20 * 1024 ** 3 ) ) * 100, 1 );

		global $wpdb;
		$pending_count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM %i WHERE status = 'pending'",
				\Maapkathi\Core\Support\Database::revisions_table()
			)
		);

		echo '<div class="wrap mk-admin"><h1>' . esc_html__( 'Maapkathi Dashboard', 'maapkathi' ) . '</h1>';
		echo '<p class="mk-admin-intro">' . esc_html__( 'An overview of your site: how much file storage is in use, and anything waiting for your approval. Use the menu on the left to edit content — Hero for the homepage slideshow, Site Text for wording, Settings for studio details, Appearance for colours and fonts.', 'maapkathi' ) . '</p>';
		echo '<p><a href="' . esc_url( home_url( '/' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'View public site ↗', 'maapkathi' ) . '</a></p>';

		echo '<div class="mk-card"><h2>' . esc_html__( 'Storage', 'maapkathi' ) . '</h2>';
		printf(
			'<p>%s / 20 GB (%s%%) &middot; %s %s</p>',
			esc_html( (string) $disk_gb ),
			esc_html( (string) $percent ),
			esc_html( number_format_i18n( $usage['files'] ) ),
			esc_html__( 'files', 'maapkathi' )
		);
		if ( $percent > 80 ) {
			echo '<p class="mk-warning">' . esc_html__( 'Disk usage is above 80%. Consider clearing unused media.', 'maapkathi' ) . '</p>';
		}
		echo '</div>';

		echo '<div class="mk-card"><h2>' . esc_html__( 'Pending approvals', 'maapkathi' ) . '</h2>';
		printf( '<p>%d</p>', esc_html( (string) $pending_count ) );
		if ( $pending_count > 0 ) {
			echo '<p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=maapkathi-approvals' ) ) . '">' . esc_html__( 'Review', 'maapkathi' ) . '</a></p>';
		}
		echo '</div>';

		DemoContent::render_card();

		echo '</div>';
	}

	/**
	 * Renders the Hero carousel screen.
	 *
	 * @return void
	 */
	public function render_hero(): void {
		( new HeroScreen() )->render();
	}

	/**
	 * Renders the Enquiries inbox screen.
	 *
	 * @return void
	 */
	public function render_inquiries(): void {
		( new InquiriesScreen() )->render();
	}

	/**
	 * Renders the Approvals queue screen.
	 *
	 * @return void
	 */
	public function render_approvals(): void {
		( new ApprovalsScreen() )->render();
	}

	/**
	 * Renders the Users screen.
	 *
	 * @return void
	 */
	public function render_users(): void {
		( new UsersScreen() )->render();
	}

	/**
	 * Renders the Site Text screen.
	 *
	 * @return void
	 */
	public function render_site_text(): void {
		( new SiteTextScreen() )->render();
	}

	/**
	 * Renders and saves the Homepage screen.
	 *
	 * @return void
	 */
	public function render_homepage(): void {
		( new HomepageScreen() )->render();
	}

	/**
	 * Renders and saves the Sections screen (FR-02).
	 *
	 * @return void
	 */
	public function render_sections(): void {
		( new SectionsScreen() )->render();
	}

	/**
	 * Renders and saves the Footer screen (FR-08, FR-09).
	 *
	 * @return void
	 */
	public function render_footer(): void {
		( new FooterScreen() )->render();
	}

	/**
	 * Renders the Settings screen.
	 *
	 * @return void
	 */
	public function render_settings(): void {
		( new SettingsScreen() )->render();
	}

	/**
	 * Renders and saves the Appearance (theme + motion) screen.
	 *
	 * @return void
	 */
	public function render_appearance(): void {
		if ( ! current_user_can( Roles::CAP_MANAGE_APPEARANCE ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'maapkathi' ) );
		}

		$field_errors = array();

		if ( isset( $_POST['mk_appearance_nonce'] ) && check_admin_referer( 'mk_save_appearance', 'mk_appearance_nonce' ) ) {
			$raw = wp_unslash( $_POST['mk_theme_settings'] ?? array() );
			// Over the saved values, so settings edited on another screen
			// (the Services and values icons, on Homepage) are kept.
			$raw = array_merge( ThemeSettings::get(), is_array( $raw ) ? $raw : array() );

			// FR-01.6: a hex that will not parse is reported inline and the
			// previously saved value is put back, so a typo cannot quietly
			// blank the header colour. An empty field is not an error — it
			// means "no custom hex", which hands the header to the swatch.
			$posted_hex = isset( $raw['header_hex'] ) ? trim( (string) $raw['header_hex'] ) : '';
			if ( '' !== $posted_hex && ! HexColor::is_valid( $posted_hex ) ) {
				$current                    = ThemeSettings::get();
				$raw['header_hex']          = $current['header_hex'];
				$field_errors['header_hex'] = sprintf(
					/* translators: %s: the rejected value the admin typed. */
					__( '"%s" is not a colour. Use #rgb or #rrggbb — the previous value has been kept.', 'maapkathi' ),
					$posted_hex
				);
			}

			// The one-click premium preset overrides the handful of
			// settings that make up the look; everything else keeps what
			// was posted.
			if ( ! empty( $_POST['mk_apply_luxe_preset'] ) ) {
				$raw = array_merge( $raw, ThemeSettings::luxe_preset() );
			}

			$sanitized = ThemeSettings::sanitize( $raw );
			update_option( ThemeSettings::OPTION, $sanitized );

			if ( $field_errors ) {
				echo '<div class="notice notice-error"><p>' . esc_html__( 'Saved, but one field was rejected — see the error below.', 'maapkathi' ) . '</p></div>';
			} else {
				echo '<div class="notice notice-success"><p>' . esc_html__( 'Saved.', 'maapkathi' ) . ' <a href="' . esc_url( home_url( '/' ) ) . '" target="_blank">' . esc_html__( 'View site ↗', 'maapkathi' ) . '</a></p></div>';
			}
		}

		$settings = ThemeSettings::get();

		require MK_PLUGIN_DIR . 'src/Admin/views/appearance.php';
	}
}
