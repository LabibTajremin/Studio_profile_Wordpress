<?php
/**
 * Versioned, idempotent database schema migrations.
 *
 * @package maapkathi-core
 */

declare( strict_types = 1 );

namespace Maapkathi\Core\Support;

use Maapkathi\Core\Sections\SectionLayout;

use Maapkathi\Core\Footer\FooterSettings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Versioned, idempotent database migrations.
 *
 * Runs on activation AND on every page load where the stored schema version
 * is behind MK_DB_VERSION, so an in-place plugin update (FTP overwrite,
 * Git pull, WP plugin upload) upgrades the database without anyone having
 * to deactivate/reactivate. Safe to run repeatedly on a database that is
 * already fully up to date — every step is written to be re-runnable.
 *
 * ## Why dbDelta() rather than "CREATE TABLE IF NOT EXISTS" / "ADD COLUMN IF NOT EXISTS"
 *
 * dbDelta() already provides exactly the create-if-not-exists semantics we
 * want, and it does it portably:
 *   - a table that does not exist is created;
 *   - a table that exists gains any missing columns and indexes;
 *   - a table that is already correct is left completely untouched.
 *
 * `ADD COLUMN IF NOT EXISTS` is a MariaDB-only extension that MySQL 8
 * rejects outright, so hand-rolling the SQL would make the plugin
 * non-portable for exactly zero benefit (BUILD_INSTRUCTIONS.md §3.6
 * calls this out explicitly). Everything below therefore goes through
 * dbDelta() for schema, and guarded writes for data.
 *
 * ## dbDelta() formatting rules (it is famously picky — do not "tidy" these)
 *   - two spaces after PRIMARY KEY
 *   - the keyword KEY, never INDEX
 *   - lowercase type names
 *   - one field per line
 *   - field types spelled exactly as MariaDB reports them back
 * Getting any of these wrong makes dbDelta re-issue the same ALTER on
 * every single request, forever.
 */
final class Migrations {

	public const OPTION_VERSION = 'mk_db_version';

	/**
	 * Every schema version in order. Add a new entry when the schema
	 * changes and bump MK_DB_VERSION in maapkathi-core.php to match.
	 *
	 * Each step must be idempotent on its own.
	 *
	 * @return array<string, callable():void>
	 */
	private static function steps(): array {
		return array(
			'1.0.0' => array( self::class, 'migrate_1_0_0' ),
			'1.1.0' => array( self::class, 'migrate_1_1_0' ),
			'1.1.1' => array( self::class, 'migrate_1_1_1' ),
			'1.2.0' => array( self::class, 'migrate_1_2_0' ),
			'1.2.1' => array( self::class, 'migrate_1_2_1' ),
		);
	}

	/**
	 * Runs any migration steps newer than the stored version, in order.
	 * Called on activation and (cheaply, version-guarded) on every load.
	 */
	public static function run(): void {
		$installed = (string) get_option( self::OPTION_VERSION, '0.0.0' );
		$target    = (string) MK_DB_VERSION;

		if ( version_compare( $installed, $target, '>=' ) ) {
			return;
		}

		// Guard against two concurrent requests both running migrations on
		// a busy site — shared hosting will happily serve them in parallel.
		$lock = 'mk_migrations_running';
		if ( get_transient( $lock ) ) {
			return;
		}
		set_transient( $lock, 1, 5 * MINUTE_IN_SECONDS );

		try {
			foreach ( self::steps() as $version => $callback ) {
				if ( version_compare( $installed, $version, '<' ) ) {
					call_user_func( $callback );
				}
			}

			update_option( self::OPTION_VERSION, $target );
		} finally {
			delete_transient( $lock );
		}
	}

	/**
	 * Initial schema: the three custom tables from §3.1.
	 * Everything else in the build uses native WordPress storage.
	 */
	private static function migrate_1_0_0(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$prefix          = $wpdb->prefix;

		// VARCHAR(191) on every indexed string column: utf8mb4 reserves 4
		// bytes per character, and older InnoDB caps an index key at 767
		// bytes. 191 * 4 = 764. This is why WordPress core uses 191.
		$inquiries = "CREATE TABLE {$prefix}mk_inquiries (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(191) NOT NULL,
  email VARCHAR(191) NOT NULL,
  phone VARCHAR(64) NULL,
  message LONGTEXT NOT NULL,
  source VARCHAR(191) NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  PRIMARY KEY  (id),
  KEY is_read (is_read),
  KEY created_at (created_at)
) $charset_collate;";

		$audit_log = "CREATE TABLE {$prefix}mk_audit_log (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  actor_id BIGINT UNSIGNED NOT NULL,
  action VARCHAR(191) NOT NULL,
  entity VARCHAR(191) NOT NULL,
  entity_id BIGINT UNSIGNED NOT NULL,
  diff LONGTEXT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY  (id),
  KEY entity_lookup (entity,entity_id),
  KEY created_at (created_at)
) $charset_collate;";

		$revisions = "CREATE TABLE {$prefix}mk_revisions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  entity VARCHAR(191) NOT NULL,
  entity_id BIGINT UNSIGNED NOT NULL,
  payload LONGTEXT NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'pending',
  submitted_by BIGINT UNSIGNED NOT NULL,
  reviewed_by BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  note TEXT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY  (id),
  KEY status (status),
  KEY entity_lookup (entity,entity_id)
) $charset_collate;";

		dbDelta( $inquiries );
		dbDelta( $audit_log );
		dbDelta( $revisions );
	}

	/**
	 * Turns the Our Partners band back on.
	 *
	 * The Settings form saved `section_partners_enabled` but never rendered
	 * a checkbox for it, so every Settings save silently stored false and
	 * hid the band. No admin could have switched it off on purpose, so any
	 * stored false is the bug's doing and is reset here once.
	 */
	private static function migrate_1_1_1(): void {
		$settings = get_option( 'mk_site_settings', false );

		if ( is_array( $settings ) && isset( $settings['section_partners_enabled'] ) && ! $settings['section_partners_enabled'] ) {
			$settings['section_partners_enabled'] = true;
			update_option( 'mk_site_settings', $settings );
		}
	}

	/**
	 * One on/off switch per homepage section.
	 *
	 * Settings used to carry its own "section_*_enabled" switch for eleven
	 * sections, on top of the layout's switch, and a section showed only
	 * when both were on. Those switches are gone from the admin, so a
	 * section someone turned off there is turned off in the layout instead
	 * (and the old keys removed), so nothing that was hidden reappears.
	 *
	 * Featured work moves to Showcase, now the scrolling rail of large
	 * photos, whichever layout it had (it can be switched back in
	 * Settings, and only this one update does it). The Reels section is
	 * placed straight after it on a site whose layout predates Reels.
	 *
	 * Also queues demo reels for a site with fewer than three, so the Reels
	 * section is visible straight away (see maybe_add_demo_reel()).
	 */
	private static function migrate_1_2_0(): void {
		// A site whose stored layout predates the Reels section would get
		// it appended at the very bottom; put it straight after Featured
		// work instead, where it was designed to sit.
		$stored = get_option( SectionLayout::OPTION, null );
		if ( is_array( $stored ) && ! in_array( 'reels', array_column( $stored, 'type' ), true ) ) {
			$at = array_search( 'projects', array_column( $stored, 'type' ), true );
			$at = false === $at ? count( $stored ) : (int) $at + 1;
			array_splice(
				$stored,
				$at,
				0,
				array(
					array(
						'id'      => 'reels',
						'type'    => 'reels',
						'enabled' => true,
					),
				)
			);
			update_option( SectionLayout::OPTION, SectionLayout::sanitize( $stored ) );
		}

		$settings = get_option( 'mk_site_settings', false );

		if ( is_array( $settings ) ) {
			$off = array();
			foreach ( $settings as $key => $value ) {
				if ( preg_match( '/^section_([a-z]+)_enabled$/', (string) $key, $m ) ) {
					if ( ! $value ) {
						$off[] = $m[1];
					}
					unset( $settings[ $key ] );
				}
			}

			if ( $off ) {
				$layout = SectionLayout::get();
				foreach ( $layout as $i => $row ) {
					if ( in_array( $row['type'], $off, true ) ) {
						$layout[ $i ]['enabled'] = false;
					}
				}
				update_option( SectionLayout::OPTION, $layout );
			}

			// Every site gets the scrolling rail once, whichever layout it
			// had (Classic cards or Gallery); Settings can switch it back.
			$settings['projects_layout'] = 'showcase';

			// Social links were entered in two places (Settings for the
			// Classic footer and search engines, Footer for the Modern
			// footer). Footer → Social links is now the only one: the
			// Settings links move there when it has none of its own.
			$legacy = isset( $settings['socials'] ) && is_array( $settings['socials'] ) ? array_filter( $settings['socials'] ) : array();
			if ( $legacy ) {
				$footer = FooterSettings::get();
				if ( empty( $footer['socials'] ) ) {
					$footer['socials'] = array();
					foreach ( $legacy as $platform => $url ) {
						$footer['socials'][] = array(
							'platform' => 'twitter' === $platform ? 'x' : (string) $platform,
							'url'      => (string) $url,
							'enabled'  => true,
						);
					}
					update_option( FooterSettings::OPTION, FooterSettings::sanitize( $footer ) );
				}
			}
			unset( $settings['socials'] );

			update_option( 'mk_site_settings', $settings );
		}

		if ( false === get_option( self::DEMO_REEL_OPTION, false ) ) {
			update_option( self::DEMO_REEL_OPTION, 'pending', false );
		}
	}

	/**
	 * Reels moves up from below the call to action, the Partners band scrolls (it can be switched back to a still grid
	 * on the Homepage screen), and each reel's picture moves from the
	 * sidebar's "Featured image" box to the Thumbnail field in the reel's
	 * own box, the one place it is set now. Nothing is deleted: the
	 * featured image stays as it was.
	 */
	private static function migrate_1_2_1(): void {
		// A layout saved while Reels was still appended at the very end
		// (below the closing call to action, where nobody sees it) gets
		// the Reels section moved straight after Featured work, where it
		// was designed to sit. A Reels row the admin placed anywhere
		// above the call to action is left where it is.
		$stored = get_option( SectionLayout::OPTION, null );
		if ( is_array( $stored ) ) {
			$stored = array_values( $stored );
			$types  = array_map( static fn( $row ) => is_array( $row ) ? (string) ( $row['type'] ?? '' ) : '', $stored );
			$reels  = array_search( 'reels', $types, true );
			$cta    = array_search( 'cta', $types, true );
			if ( false !== $reels && false !== $cta && $reels > $cta ) {
				$row = $stored[ $reels ];
				array_splice( $stored, $reels, 1 );
				$types = array_map( static fn( $item ) => is_array( $item ) ? (string) ( $item['type'] ?? '' ) : '', $stored );
				$at    = array_search( 'projects', $types, true );
				$at    = false === $at ? (int) array_search( 'cta', $types, true ) : (int) $at + 1;
				array_splice( $stored, $at, 0, array( $row ) );
				update_option( SectionLayout::OPTION, SectionLayout::sanitize( $stored ) );
			}
		}

		$settings = get_option( 'mk_site_settings', false );
		if ( is_array( $settings ) ) {
			$settings['partners_layout'] = 'marquee';
			update_option( 'mk_site_settings', $settings );
		}

		global $wpdb;
		// Direct query: migrations run before post types are registered.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off migration.
		$rows = $wpdb->get_results(
			"SELECT p.ID AS post_id, m.meta_value AS thumb FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_thumbnail_id' WHERE p.post_type = 'mk_reel'"
		);
		foreach ( (array) $rows as $row ) {
			$post_id = (int) $row->post_id;
			if ( (int) $row->thumb > 0 && ! (int) get_post_meta( $post_id, 'mk_reel_cover', true ) ) {
				update_post_meta( $post_id, 'mk_reel_cover', (int) $row->thumb );
			}
		}
	}

	public const DEMO_REEL_OPTION = 'mk_demo_reel';

	/** The homepage carousel is filled to at least this many reels. */
	public const DEMO_REEL_MINIMUM = 3;

	/**
	 * Tops the site up to three reels with demo reels (public
	 * interior-design videos from YouTube and Vimeo). Reels the site
	 * already has are kept and count towards the three; a site with three
	 * or more gets none. Admins can delete the demo reels like any other.
	 *
	 * Runs once, on the first request of any kind after the update (so a
	 * refresh after uploading the plugin is enough): the option then
	 * records 'done', so deleting the demo reels does not bring them back.
	 * Deferred from the migration itself only because migrations run
	 * before post types are registered.
	 *
	 * @return void
	 */
	public static function maybe_add_demo_reel(): void {
		if ( 'pending' !== get_option( self::DEMO_REEL_OPTION, '' ) || ! post_type_exists( 'mk_reel' ) ) {
			return;
		}
		update_option( self::DEMO_REEL_OPTION, 'done', false );

		// Every reel the site already has, published or not: none of them
		// is touched, they only count towards the three.
		$existing = get_posts(
			array(
				'post_type'      => 'mk_reel',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);

		$missing = self::DEMO_REEL_MINIMUM - count( $existing );
		if ( $missing <= 0 ) {
			return;
		}

		$links = array();
		foreach ( $existing as $reel_id ) {
			$links[] = (string) get_post_meta( (int) $reel_id, 'mk_reel_url', true );
		}

		// Public interior-design videos whose owners allow embedding
		// (checked with each platform's oEmbed). Placeholders only: the
		// titles say so, and they are tagged as demo content.
		$demos = array(
			array( 'https://www.youtube.com/shorts/dxB4hTqS6oU', __( 'Full apartment design (demo)', 'maapkathi' ) ),
			array( 'https://www.youtube.com/shorts/ouCl6xvDK0Q', __( 'Modern apartment tour (demo)', 'maapkathi' ) ),
			array( 'https://vimeo.com/201918571', __( 'Mid-century project tour (demo)', 'maapkathi' ) ),
		);

		$order = count( $existing );
		foreach ( $demos as $demo ) {
			if ( $missing <= 0 ) {
				break;
			}
			if ( in_array( $demo[0], $links, true ) ) {
				continue;
			}

			$id = wp_insert_post(
				array(
					'post_type'   => 'mk_reel',
					'post_status' => 'publish',
					'post_title'  => $demo[1],
					'menu_order'  => ++$order,
					'meta_input'  => array(
						'mk_reel_url'      => $demo[0],
						'mk_reel_category' => __( 'Interior', 'maapkathi' ),
						'_mk_demo_content' => 1,
					),
				),
				true
			);

			// The save hook ran with the link in place, which fetched the
			// cover image from the platform when it was reachable.
			if ( ! is_wp_error( $id ) ) {
				--$missing;
				do_action( 'mk_demo_reel_added', $id );
			}
		}

		// Straight away, whoever's request this is — a cached homepage
		// would otherwise go on showing no reels.
		CachePurge::purge();
	}

	/**
	 * True when every custom table physically exists — used by the
	 * Site Health / Dashboard check so a half-migrated install is visible
	 * rather than failing silently at the first insert.
	 */
	public static function tables_present(): bool {
		global $wpdb;

		foreach ( array( Database::inquiries_table(), Database::audit_log_table(), Database::revisions_table() ) as $table ) {
			$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
			if ( $found !== $table ) {
				return false;
			}
		}

		return true;
	}
	/**
	 * 1.1.0 — footer settings and the newsletter subscribers table (FR-08).
	 *
	 * The footer style is the only setting here that cannot simply take its
	 * shipped default: a fresh install wants the new Modern footer, but a
	 * site that is already live must keep the Classic one until its owner
	 * opts in, or its footer silently changes shape under it (FR-08.1,
	 * GR-03). "Already live" is read as "the site settings option exists",
	 * which is written the first time anyone saves settings or runs setup.
	 */
	private static function migrate_1_1_0(): void {
		global $wpdb;

		if ( false === get_option( FooterSettings::OPTION, false ) ) {
			$footer = FooterSettings::defaults();

			if ( false !== get_option( 'mk_site_settings', false ) ) {
				$footer['style'] = 'classic';
			}

			add_option( FooterSettings::OPTION, $footer );
		}

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$prefix          = $wpdb->prefix;

		// Unique index on email so a double submit cannot create a second
		// row for the same subscriber (spec section 13).
		$subscribers = "CREATE TABLE {$prefix}mk_subscribers (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  email VARCHAR(191) NOT NULL,
  source VARCHAR(191) NULL,
  ip_hash VARCHAR(64) NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY email (email),
  KEY created_at (created_at)
) {$charset_collate};";

		dbDelta( $subscribers );
	}
}
