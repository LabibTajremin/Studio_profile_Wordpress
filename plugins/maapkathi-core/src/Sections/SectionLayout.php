<?php
/**
 * The ordered list of homepage section instances (FR-03).
 *
 * @package maapkathi-core
 */

declare( strict_types = 1 );

namespace Maapkathi\Core\Sections;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Owns which sections the homepage renders, in what order, and whether
 * each is switched on.
 *
 * A section is an *instance* of a type. The distinction matters because
 * FR-03 allows several Services sections on one page: each instance has
 * its own id, its own anchor and its own settings record, and nothing in
 * the theme may assume a type appears only once.
 */
final class SectionLayout {

	public const OPTION = 'mk_section_layout';

	/**
	 * Section types that can be added more than once.
	 *
	 * The rest are singletons — a second hero or a second closing CTA is a
	 * mistake rather than a feature, and allowing it would only produce
	 * pages nobody meant to build.
	 *
	 * @return string[]
	 */
	public static function repeatable_types(): array {
		return array( 'clients', 'projects', 'services', 'values', 'testimonials', 'awards', 'faq', 'partners', 'tagline', 'stats', 'team', 'categories' );
	}

	/**
	 * The layout a site starts with: one instance of each homepage type, in
	 * the order the theme has always rendered them.
	 *
	 * Instance ids equal the type id here, which is what lets a site that
	 * predates the builder keep the per-section titles and anchors it
	 * already had.
	 *
	 * @return array<int,array{id:string,type:string,enabled:bool}>
	 */
	public static function defaults(): array {
		$out = array();

		foreach ( SectionRegistry::all() as $type => $section ) {
			if ( 'home' !== $section['page'] ) {
				continue;
			}

			$out[] = array(
				'id'      => $type,
				'type'    => $type,
				'enabled' => true,
			);
		}

		return $out;
	}

	/**
	 * The current layout.
	 *
	 * Any homepage type missing from a stored layout is added (after the
	 * section it follows by default) rather than dropped, so a plugin update that introduces a new section type
	 * does not require the admin to go and find it.
	 *
	 * @return array<int,array{id:string,type:string,enabled:bool}>
	 */
	public static function get(): array {
		$stored = get_option( self::OPTION, null );

		if ( ! is_array( $stored ) ) {
			return self::defaults();
		}

		$layout = self::sanitize( $stored );
		$types  = array_column( $layout, 'type' );

		// A missing type goes straight after the section that comes before
		// it by default (Reels after Featured work), not to the very end.
		$previous = null;
		foreach ( self::defaults() as $default ) {
			if ( ! in_array( $default['type'], $types, true ) ) {
				$at = null === $previous ? false : array_search( $previous, array_column( $layout, 'type' ), true );
				array_splice( $layout, false === $at ? count( $layout ) : (int) $at + 1, 0, array( $default ) );
				$types[] = $default['type'];
			}
			$previous = $default['type'];
		}

		return $layout;
	}

	/**
	 * Validates a posted layout.
	 *
	 * @param array<int|string,mixed> $input Raw layout rows.
	 * @return array<int,array{id:string,type:string,enabled:bool}>
	 */
	public static function sanitize( array $input ): array {
		$registry = SectionRegistry::all();
		$out      = array();
		$seen     = array();

		foreach ( $input as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$type = (string) ( $row['type'] ?? '' );
			if ( ! isset( $registry[ $type ] ) || 'home' !== $registry[ $type ]['page'] ) {
				continue;
			}

			$id = self::sanitize_id( (string) ( $row['id'] ?? '' ) );
			if ( '' === $id || isset( $seen[ $id ] ) ) {
				$id = self::new_id( $type, array_keys( $seen ) );
			}

			$seen[ $id ] = true;

			$out[] = array(
				'id'      => $id,
				'type'    => $type,
				'enabled' => ! empty( $row['enabled'] ),
			);
		}

		return $out ? $out : self::defaults();
	}

	/**
	 * Whether a section instance may be deleted.
	 *
	 * The first instance of a core type is kept — it can be switched off,
	 * but removing it outright would leave a site with no way back to a
	 * hero or a contact call to action except by editing the database.
	 * Duplicates are always removable.
	 *
	 * @param string                                               $id     Instance id.
	 * @param array<int,array{id:string,type:string,enabled:bool}> $layout Current layout.
	 * @return bool
	 */
	public static function is_deletable( string $id, array $layout ): bool {
		$registry = SectionRegistry::all();

		foreach ( $layout as $row ) {
			if ( $row['id'] !== $id ) {
				continue;
			}

			if ( empty( $registry[ $row['type'] ]['core'] ) ) {
				return true;
			}

			// A core type is protected only in its first instance.
			foreach ( $layout as $candidate ) {
				if ( $candidate['type'] === $row['type'] ) {
					return $candidate['id'] !== $id;
				}
			}
		}

		return false;
	}

	/**
	 * Whether any instance of a section type is switched on.
	 *
	 * The partner band is drawn above the footer on every page rather than
	 * from the homepage loop, so it asks this instead of being skipped by
	 * the loop like the other sections.
	 *
	 * @param string $type Section type.
	 * @return bool
	 */
	public static function is_type_enabled( string $type ): bool {
		foreach ( self::get() as $row ) {
			if ( $type === $row['type'] && $row['enabled'] ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Builds an ordered layout from the Homepage screen's rows: a type, an
	 * order number and an on/off switch per instance id.
	 *
	 * A smaller number comes first; numbers need not be consecutive; ties
	 * keep the order the rows were posted in (the order on screen), so two
	 * sections sharing a number never shuffle. The hero always sorts first,
	 * because the theme renders it above everything regardless.
	 *
	 * @param array<string,string> $types    Instance id => type.
	 * @param array<string,int>    $orders   Instance id => order number.
	 * @param array<string,int>    $switches Instance id => 1 (on) or 0.
	 * @return array<int,array{id:string,type:string,enabled:bool}>
	 */
	public static function from_ordinals( array $types, array $orders, array $switches ): array {
		$rows     = array();
		$position = 0;

		foreach ( $types as $id => $type ) {
			$id      = (string) $id;
			$ordinal = ( 'hero' === $type )
				? 0
				: ( isset( $orders[ $id ] ) ? max( 1, min( 999, (int) $orders[ $id ] ) ) : 999 );

			$rows[] = array(
				'id'       => $id,
				'type'     => (string) $type,
				'enabled'  => ! empty( $switches[ $id ] ),
				'_ordinal' => $ordinal,
				'_seq'     => $position++,
			);
		}

		usort(
			$rows,
			static function ( array $a, array $b ): int {
				return array( $a['_ordinal'], $a['_seq'] ) <=> array( $b['_ordinal'], $b['_seq'] );
			}
		);

		$layout = array();
		foreach ( $rows as $row ) {
			$layout[] = array(
				'id'      => $row['id'],
				'type'    => $row['type'],
				'enabled' => $row['enabled'],
			);
		}

		return $layout;
	}

	/**
	 * A fresh instance id for a type.
	 *
	 * @param string   $type     Section type.
	 * @param string[] $existing Ids already in use.
	 * @return string
	 */
	public static function new_id( string $type, array $existing = array() ): string {
		do {
			$id = $type . '-' . substr( str_replace( '.', '', uniqid( '', true ) ), -6 );
		} while ( in_array( $id, $existing, true ) );

		return $id;
	}

	/**
	 * Normalises an instance id.
	 *
	 * @param string $id Raw id.
	 * @return string Sanitized id, or an empty string when unusable.
	 */
	private static function sanitize_id( string $id ): string {
		$id = strtolower( trim( $id ) );
		$id = (string) preg_replace( '/[^a-z0-9_\-]/', '', $id );

		return $id;
	}
}
