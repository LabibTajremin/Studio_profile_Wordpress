<?php
/**
 * Per-section options on the Homepage screen.
 *
 * A setting that only affects one homepage section lives with that
 * section, inside its row on the Homepage screen, and nowhere else:
 * Featured work's layout, the Partners band, client names, reels
 * autoplay, and the Services / "What we stand for" icons. The values keep
 * the storage they always had (site settings or theme settings), so
 * nothing moves in the database; only the place they are edited did.
 *
 * @package Maapkathi\Core
 */

declare( strict_types = 1 );

namespace Maapkathi\Core\Admin;

use Maapkathi\Core\Theme\ThemeSettings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders and saves the options that belong to one homepage section.
 */
final class SectionOptions {

	/**
	 * Section types that have options of their own.
	 */
	public const TYPES = array( 'projects', 'reels', 'clients', 'services', 'values', 'partners' );

	/**
	 * Whether a section type has options of its own.
	 *
	 * @param string $type Section type.
	 * @return bool
	 */
	public static function has( string $type ): bool {
		return in_array( $type, self::TYPES, true );
	}

	/**
	 * Prints a section's options.
	 *
	 * @param string $type Section type.
	 * @return void
	 */
	public static function render( string $type ): void {
		if ( ! self::has( $type ) ) {
			return;
		}

		$settings = get_option( 'mk_site_settings', array() );
		$settings = is_array( $settings ) ? $settings : array();
		$theme    = ThemeSettings::get();

		require MK_PLUGIN_DIR . 'src/Admin/views/section-options/' . $type . '.php';
	}

	/**
	 * Stores whichever section options were on the posted form.
	 *
	 * Every key is written only when its field was posted, so a save from
	 * a form without a given section's options leaves them untouched. The
	 * caller has verified the nonce.
	 *
	 * @return void
	 */
	public static function save(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified by the calling screen.
		$post = wp_unslash( $_POST );
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		$post = is_array( $post ) ? $post : array();

		$site = get_option( 'mk_site_settings', array() );
		$site = is_array( $site ) ? $site : array();

		foreach ( self::site_rules() as $key => $rule ) {
			if ( array_key_exists( $key, $post ) ) {
				$site[ $key ] = $rule( $post[ $key ] );
			}
		}
		update_option( 'mk_site_settings', $site );

		$posted_theme = $post['mk_theme_settings'] ?? null;
		if ( is_array( $posted_theme ) ) {
			$theme = ThemeSettings::get();
			foreach ( array( 'services_icon_size', 'services_icon_position', 'values_icon_size' ) as $key ) {
				if ( array_key_exists( $key, $posted_theme ) ) {
					$theme[ $key ] = $posted_theme[ $key ];
				}
			}
			update_option( ThemeSettings::OPTION, ThemeSettings::sanitize( $theme ) );
		}
	}

	/**
	 * How each site-settings key is cleaned. Bounds mirror the ranges the
	 * fields offer, so a hand-edited form cannot post a 400px logo band.
	 *
	 * @return array<string,callable(mixed):mixed>
	 */
	private static function site_rules(): array {
		$choice = static fn( array $allowed, string $fallback ) => static fn( $value ) => in_array( (string) $value, $allowed, true ) ? (string) $value : $fallback;
		$range  = static fn( int $min, int $max ) => static fn( $value ) => max( $min, min( $max, absint( $value ) ) );
		$flag   = static fn( $value ) => '1' === (string) $value;

		return array(
			// Featured work.
			'projects_layout'     => $choice( array( 'showcase', 'grid', 'gallery' ), 'showcase' ),
			'gallery_max_columns' => $range( 2, 5 ),
			'gallery_gutter'      => $range( 0, 48 ),
			'gallery_per_load'    => $range( 1, 60 ),
			'gallery_click'       => $choice( array( 'lightbox', 'link' ), 'lightbox' ),
			// Reels.
			'reels_autoplay'      => $flag,
			// Clients.
			'clients_show_name'   => $flag,
			// Our Partners (FR-10).
			'partners_source'     => $choice( array( 'partners', 'clients', 'both' ), 'partners' ),
			'partners_layout'     => $choice( array( 'grid', 'marquee' ), 'grid' ),
			'partners_per_row'    => $range( 2, 6 ),
			'partners_max_logo_h' => $range( 24, 160 ),
			'partners_speed'      => $range( 10, 120 ),
			'partners_greyscale'  => $flag,
			'partners_background' => $choice( array( 'none', 'surface', 'accent' ), 'none' ),
		);
	}
}
