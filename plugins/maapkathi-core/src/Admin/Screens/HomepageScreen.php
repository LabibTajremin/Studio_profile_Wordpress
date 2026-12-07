<?php
/**
 * Homepage screen: every homepage section in one place.
 *
 * @package Maapkathi\Core
 */

declare( strict_types = 1 );

namespace Maapkathi\Core\Admin\Screens;

use Maapkathi\Core\Roles\Roles;
use Maapkathi\Core\Sections\SectionLayout;
use Maapkathi\Core\Sections\SectionRegistry;
use Maapkathi\Core\Support\SiteText;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one place the homepage is controlled from.
 *
 * Before this, a homepage section was spread over four screens: its order
 * and on/off switch on Appearance (and again on the Section Builder), a
 * second on/off switch on Settings, its heading on Sections, and some of
 * its wording on Site Text — with no way to tell which switch won. Now
 * each section is one row: its position, its switch, all of its wording,
 * and a link to the items it shows. One Save stores all of it.
 */
final class HomepageScreen {

	public const SLUG = 'maapkathi-homepage';

	/**
	 * Wire the hooks.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		add_action( 'admin_menu', array( $this, 'register_old_slug' ), 20 );
	}

	/**
	 * The Section Builder screen became this one. Its old address is kept
	 * as a hidden page that forwards here, so bookmarks and old links land
	 * on the right screen instead of "not allowed".
	 *
	 * @return void
	 */
	public function register_old_slug(): void {
		$hook = add_submenu_page( 'options.php', __( 'Homepage', 'maapkathi' ), '', Roles::CAP_MANAGE_SETTINGS, 'maapkathi-section-builder', '__return_null' );
		if ( $hook ) {
			add_action(
				'load-' . $hook,
				static function (): void {
					wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG ) );
					exit;
				}
			);
		}
	}

	/**
	 * Wording that belongs to a section but is not its heading or the line
	 * under it, edited inside that section's row.
	 *
	 * @return array<string,string[]> Section type => Site Text keys.
	 */
	public static function extra_text_keys(): array {
		return array(
			'reels'    => array( 'home_reels_footnote' ),
			'partners' => array( 'home_partners_subtitle' ),
			'cta'      => array( 'home_cta_button_label' ),
		);
	}

	/**
	 * Every Site Text key this screen edits, so the Site Text screen can
	 * leave them out rather than offer a second place to change them.
	 *
	 * @return string[]
	 */
	public static function owned_text_keys(): array {
		$keys = array();

		foreach ( SectionRegistry::all() as $type => $section ) {
			if ( 'home' !== $section['page'] || 'hero' === $type ) {
				continue;
			}
			$keys[] = $section['text_key'];
			if ( ! empty( $section['subtitle_key'] ) ) {
				$keys[] = (string) $section['subtitle_key'];
			}
		}

		foreach ( self::extra_text_keys() as $extra ) {
			$keys = array_merge( $keys, $extra );
		}

		return array_values( array_unique( array_filter( $keys ) ) );
	}

	/**
	 * Where a section's items are edited.
	 *
	 * @param string $type Section type.
	 * @return array{url:string,count:int}|null Null for a text-only section.
	 */
	public static function content_link( string $type ): ?array {
		if ( 'hero' === $type ) {
			$slides = function_exists( 'mk_setting' ) ? (array) mk_setting( 'hero_slides', array() ) : array();
			return array(
				'url'   => admin_url( 'admin.php?page=maapkathi-hero' ),
				'count' => count( $slides ),
			);
		}

		if ( 'categories' === $type ) {
			$count = wp_count_terms( array( 'taxonomy' => 'mk_project_category' ) );
			return array(
				'url'   => admin_url( 'edit-tags.php?taxonomy=mk_project_category&post_type=mk_project' ),
				'count' => is_numeric( $count ) ? (int) $count : 0,
			);
		}

		$post_types = array(
			'clients'      => 'mk_client',
			'projects'     => 'mk_project',
			'reels'        => 'mk_reel',
			'services'     => 'mk_service',
			'stats'        => 'mk_stat',
			'values'       => 'mk_value',
			'team'         => 'mk_member',
			'testimonials' => 'mk_testimonial',
			'awards'       => 'mk_award',
			'faq'          => 'mk_faq',
			'partners'     => 'mk_partner',
		);
		if ( ! isset( $post_types[ $type ] ) || ! post_type_exists( $post_types[ $type ] ) ) {
			return null;
		}

		$counts = wp_count_posts( $post_types[ $type ] );

		return array(
			'url'   => admin_url( 'edit.php?post_type=' . $post_types[ $type ] ),
			'count' => (int) ( $counts->publish ?? 0 ),
		);
	}

	/**
	 * Checks capability, saves on submit, and renders the screen.
	 *
	 * @return void
	 */
	public function render(): void {
		if ( ! current_user_can( Roles::CAP_MANAGE_SETTINGS ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'maapkathi' ) );
		}

		$notice       = '';
		$field_errors = array();

		if ( isset( $_POST['mk_homepage_nonce'] ) && check_admin_referer( 'mk_save_homepage', 'mk_homepage_nonce' ) ) {
			$field_errors = $this->save();
			$notice       = $field_errors
				? __( 'Saved, but some link names were already in use — see below.', 'maapkathi' )
				: __( 'Saved.', 'maapkathi' );
		}

		$layout   = SectionLayout::get();
		$registry = SectionRegistry::all();
		$state    = SectionRegistry::get();
		$stored   = get_option( SiteText::OPTION, array() );
		$text     = is_array( $stored ) ? $stored : array();
		$labels   = array();
		foreach ( SiteText::schema() as $fields ) {
			foreach ( $fields as $field ) {
				$labels[ $field['key'] ] = $field['label'];
			}
		}
		$orphans = $this->orphaned_menu_items( $layout );

		require MK_PLUGIN_DIR . 'src/Admin/views/homepage.php';
	}

	/**
	 * Stores the posted layout, section settings and wording.
	 *
	 * @return array<string,string> Per-section link-name errors.
	 */
	private function save(): array {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified in render().
		$raw_types = isset( $_POST['mk_section_type'] ) && is_array( $_POST['mk_section_type'] ) ? wp_unslash( $_POST['mk_section_type'] ) : array();
		$orders    = isset( $_POST['mk_section_order'] ) && is_array( $_POST['mk_section_order'] ) ? array_map( 'absint', wp_unslash( $_POST['mk_section_order'] ) ) : array();
		$switches  = isset( $_POST['mk_section_enabled'] ) && is_array( $_POST['mk_section_enabled'] ) ? array_map( 'absint', wp_unslash( $_POST['mk_section_enabled'] ) ) : array();
		$sections  = isset( $_POST['mk_sections'] ) && is_array( $_POST['mk_sections'] ) ? wp_unslash( $_POST['mk_sections'] ) : array();
		$extras    = isset( $_POST['mk_text'] ) && is_array( $_POST['mk_text'] ) ? wp_unslash( $_POST['mk_text'] ) : array();
		$autoplay  = isset( $_POST['mk_reels_autoplay'] ) ? '1' === sanitize_text_field( wp_unslash( $_POST['mk_reels_autoplay'] ) ) : null;
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		// Only when the field was on the form (the original Reels row), so
		// a save without it leaves the setting alone.
		if ( null !== $autoplay ) {
			$site                   = get_option( 'mk_site_settings', array() );
			$site                   = is_array( $site ) ? $site : array();
			$site['reels_autoplay'] = $autoplay;
			update_option( 'mk_site_settings', $site );
		}

		$types = array();
		foreach ( $raw_types as $id => $type ) {
			$types[ sanitize_key( (string) $id ) ] = sanitize_key( (string) $type );
		}

		// A request without the rows (an old cached copy of a screen, say)
		// must not wipe the layout.
		if ( $types ) {
			$this->persist( SectionLayout::from_ordinals( $types, $orders, $switches ) );
		}

		return $this->save_wording( $sections, $extras );
	}

	/**
	 * Stores every homepage section's heading, label, subtitle, heading
	 * switch and link name, plus its extra wording.
	 *
	 * The original instance of a type keeps its heading (and, where it has
	 * one, the line under it) in Site Text, exactly where the theme and
	 * every earlier save put it; a copy keeps its own. Sections not on this
	 * screen (the inner pages) are carried over untouched.
	 *
	 * @param array<string,mixed> $sections Posted section fields keyed by instance id.
	 * @param array<string,mixed> $extras   Posted extra Site Text keyed by key.
	 * @return array<string,string> Link-name errors.
	 */
	private function save_wording( array $sections, array $extras ): array {
		$registry = SectionRegistry::all();
		$text     = get_option( SiteText::OPTION, array() );
		$text     = is_array( $text ) ? $text : array();
		$input    = array();

		foreach ( SectionRegistry::get() as $id => $current ) {
			$input[ $id ] = $current;

			$posted = $sections[ $id ] ?? null;
			if ( ! is_array( $posted ) || 'home' !== ( $registry[ $current['type'] ]['page'] ?? '' ) ) {
				continue;
			}

			$type        = $current['type'];
			$is_original = ( $id === $type );
			$title       = (string) ( $posted['title'] ?? '' );
			$subtitle    = (string) ( $posted['subtitle'] ?? '' );

			if ( $is_original && '' !== $registry[ $type ]['text_key'] ) {
				$text[ $registry[ $type ]['text_key'] ] = 'tagline' === $type ? sanitize_textarea_field( $title ) : sanitize_text_field( $title );
				$title                                  = '';
			}
			if ( $is_original && ! empty( $registry[ $type ]['subtitle_key'] ) ) {
				$text[ (string) $registry[ $type ]['subtitle_key'] ] = sanitize_textarea_field( $subtitle );
				$subtitle = '';
			}

			$input[ $id ] = array(
				'title'      => $title,
				'subtitle'   => $subtitle,
				'eyebrow'    => (string) ( $posted['eyebrow'] ?? '' ),
				'show_title' => ! empty( $posted['show_title'] ),
				'anchor'     => (string) ( $posted['anchor'] ?? $current['anchor'] ),
			);
		}

		$allowed = array();
		foreach ( self::extra_text_keys() as $keys ) {
			$allowed = array_merge( $allowed, $keys );
		}
		foreach ( $extras as $key => $value ) {
			if ( in_array( $key, $allowed, true ) ) {
				$text[ $key ] = sanitize_text_field( (string) $value );
			}
		}

		update_option( SiteText::OPTION, $text );

		$sanitized = SectionRegistry::sanitize( $input );
		update_option( SectionRegistry::OPTION, $sanitized['values'] );

		return $sanitized['errors'];
	}

	/**
	 * Validates and stores a layout, and clears out any per-section records
	 * belonging to sections that no longer exist.
	 *
	 * @param array<int|string,mixed> $raw Raw layout rows.
	 * @return array<int,array{id:string,type:string,enabled:bool}>
	 */
	private function persist( array $raw ): array {
		$layout = SectionLayout::sanitize( $raw );

		update_option( SectionLayout::OPTION, $layout );

		// A deleted section's title, subtitle and anchor go with it —
		// otherwise the options table accumulates rows for sections nobody
		// can see or edit any more (FR-03 AC-4).
		$live    = array_column( $layout, 'id' );
		$stored  = get_option( SectionRegistry::OPTION, array() );
		$stored  = is_array( $stored ) ? $stored : array();
		$types   = SectionRegistry::all();
		$cleaned = array();

		foreach ( $stored as $id => $row ) {
			$is_inner_page = isset( $types[ $id ] ) && 'home' !== $types[ $id ]['page'];

			if ( in_array( $id, $live, true ) || $is_inner_page ) {
				$cleaned[ $id ] = $row;
			}
		}

		if ( $cleaned !== $stored ) {
			update_option( SectionRegistry::OPTION, $cleaned );
		}

		return $layout;
	}

	/**
	 * Menu items pointing at a section that is no longer on the page.
	 *
	 * Deleting a section must not break the site: the link simply resolves
	 * to the top of the page, and the admin is told which items are now
	 * pointing nowhere so they can tidy up (FR-03.7).
	 *
	 * @param array<int,array{id:string,type:string,enabled:bool}> $layout Current layout.
	 * @return string[] Menu item titles.
	 */
	private function orphaned_menu_items( array $layout ): array {
		$anchors = array();
		$state   = SectionRegistry::get();

		foreach ( $layout as $row ) {
			if ( isset( $state[ $row['id'] ] ) ) {
				$anchors[] = $state[ $row['id'] ]['anchor'];
			}
		}

		$orphans = array();

		foreach ( wp_get_nav_menus() as $menu ) {
			$items = wp_get_nav_menu_items( $menu->term_id );
			if ( ! is_array( $items ) ) {
				continue;
			}

			foreach ( $items as $item ) {
				$fragment = (string) wp_parse_url( (string) $item->url, PHP_URL_FRAGMENT );

				if ( '' === $fragment || in_array( $fragment, $anchors, true ) ) {
					continue;
				}

				$orphans[] = $item->title;
			}
		}

		return array_values( array_unique( $orphans ) );
	}
}
