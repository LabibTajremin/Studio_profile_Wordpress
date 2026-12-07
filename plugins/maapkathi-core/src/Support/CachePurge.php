<?php
/**
 * Clears full-page caches when the site's content or settings change.
 *
 * @package maapkathi-core
 */

declare( strict_types = 1 );

namespace Maapkathi\Core\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Page-cache plugins (LiteSpeed on Hostinger, WP Rocket, W3TC, WP Super
 * Cache) purge a page when a *public* post on it changes. Almost nothing
 * on this site's pages is that: reels, services, the hero, section order
 * and texts are non-public post types and options. So adding a reel left
 * the cached homepage without it until the cache expired on its own — the
 * reel "did not show". This purges the whole page cache, once per
 * request, whenever any of it changes.
 */
final class CachePurge {

	/**
	 * Whether a purge is already queued for this request.
	 *
	 * @var bool
	 */
	private bool $queued = false;

	/**
	 * Wire the hooks.
	 */
	public function register_hooks(): void {
		add_action( 'save_post', array( $this, 'on_post' ), 99, 2 );
		add_action( 'trashed_post', array( $this, 'on_post_id' ) );
		add_action( 'deleted_post', array( $this, 'on_post_id' ) );
		add_action( 'updated_option', array( $this, 'on_option' ) );
		add_action( 'added_option', array( $this, 'on_option' ) );
	}

	/**
	 * A Maapkathi post was saved.
	 *
	 * @param int      $post_id Post id.
	 * @param \WP_Post $post    Post.
	 */
	public function on_post( int $post_id, \WP_Post $post ): void {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || 'auto-draft' === $post->post_status ) {
			return;
		}
		if ( self::is_ours( $post->post_type ) ) {
			$this->queue();
		}
	}

	/**
	 * A Maapkathi post was trashed or deleted.
	 *
	 * @param int $post_id Post id.
	 */
	public function on_post_id( int $post_id ): void {
		if ( self::is_ours( (string) get_post_type( $post_id ) ) ) {
			$this->queue();
		}
	}

	/**
	 * A Maapkathi setting changed.
	 *
	 * @param string $option Option name.
	 */
	public function on_option( string $option ): void {
		if ( str_starts_with( $option, 'mk_' ) ) {
			$this->queue();
		}
	}

	/**
	 * Whether a post type is one of this plugin's.
	 *
	 * @param string $post_type Post type.
	 * @return bool
	 */
	private static function is_ours( string $post_type ): bool {
		return str_starts_with( $post_type, 'mk_' ) && 'mk_inquiry' !== $post_type;
	}

	/**
	 * Purges once, at the end of the request, after every change is saved.
	 */
	private function queue(): void {
		// Only changes someone makes while editing the site. A visitor's
		// contact form or newsletter sign-up also writes mk_ data, but
		// changes nothing on a page, and must not empty the cache.
		if ( $this->queued || ! ( current_user_can( 'edit_posts' ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) ) {
			return;
		}
		$this->queued = true;
		add_action( 'shutdown', array( self::class, 'purge' ), 0 );
	}

	/**
	 * Purges every page cache that is installed.
	 */
	public static function purge(): void {
		// LiteSpeed Cache (Hostinger).
		do_action( 'litespeed_purge_all' );

		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
		}
		if ( function_exists( 'w3tc_flush_all' ) ) {
			w3tc_flush_all();
		}
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache();
		}

		/**
		 * Fires after Maapkathi content or settings changed, for any other
		 * cache that needs clearing.
		 */
		do_action( 'mk_page_cache_purged' );
	}
}
