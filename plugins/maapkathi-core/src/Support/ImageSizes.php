<?php
/**
 * Smaller copies of uploaded images, for phones.
 *
 * WordPress makes resized copies of every upload, and the theme hands
 * phones the smallest one that is sharp enough. An upload WordPress made no
 * copies of (a very large PNG on a busy server, an image edited in the
 * media library) has nothing smaller to offer, so every phone downloads the
 * full-size original: on one site, a 1.2MB hero picture, the slowest thing
 * on the homepage. This finishes those uploads: in the admin, one image per
 * page load, it makes the missing copies.
 *
 * Copies of PNG uploads are made as WebP where the server can, which is a
 * fraction of the size for a photo. The uploaded original is never changed.
 *
 * @package Maapkathi\Core
 */

declare( strict_types = 1 );

namespace Maapkathi\Core\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Makes the resized copies an image upload is missing.
 */
final class ImageSizes {

	/**
	 * Marks an attachment as already tried, so a failure is not retried on
	 * every page load.
	 */
	private const TRIED = '_mk_subsizes_tried';

	/**
	 * Set while nothing is left to do, so the admin skips the lookup.
	 */
	private const DONE = 'mk_subsizes_done';

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		add_filter( 'image_editor_output_format', array( $this, 'output_format' ) );
		add_action( 'admin_init', array( $this, 'fill_one' ) );
		// A new upload or edit may need work again.
		add_action( 'add_attachment', array( self::class, 'reset' ) );
		add_action( 'edit_attachment', array( self::class, 'reset' ) );
	}

	/**
	 * Clears the "nothing left" flag.
	 *
	 * @return void
	 */
	public static function reset(): void {
		delete_transient( self::DONE );
	}

	/**
	 * Resized copies of a PNG are saved as WebP when the server supports it.
	 *
	 * @param mixed $formats Source MIME type => output MIME type.
	 * @return array<string,string>
	 */
	public function output_format( $formats ): array {
		$formats = is_array( $formats ) ? $formats : array();
		if ( ! isset( $formats['image/png'] ) && wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
			$formats['image/png'] = 'image/webp';
		}

		return $formats;
	}

	/**
	 * Makes the missing copies of one large image, if any is left.
	 *
	 * @return void
	 */
	public function fill_one(): void {
		if ( wp_doing_ajax() || ! current_user_can( 'upload_files' ) || get_transient( self::DONE ) ) {
			return;
		}

		$ids = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_mime_type' => array( 'image/png', 'image/jpeg', 'image/webp' ),
				'posts_per_page' => 20,
				'fields'         => 'ids',
				'orderby'        => 'ID',
				'order'          => 'DESC',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- admin only, at most once per page load until done.
				'meta_query'     => array(
					array(
						'key'     => self::TRIED,
						'compare' => 'NOT EXISTS',
					),
				),
			)
		);

		foreach ( $ids as $id ) {
			$id = (int) $id;
			// Marked first: should the resize run out of memory, the next
			// page load moves on instead of trying the same image again.
			update_post_meta( $id, self::TRIED, 1 );
			if ( self::needs_sizes( $id ) ) {
				if ( ! function_exists( 'wp_update_image_subsizes' ) ) {
					require_once ABSPATH . 'wp-admin/includes/image.php';
				}
				wp_update_image_subsizes( $id );
				return;
			}
		}

		if ( count( $ids ) < 20 ) {
			set_transient( self::DONE, 1, DAY_IN_SECONDS );
		}
	}

	/**
	 * Whether an image is wider than a phone needs and has no smaller copy.
	 *
	 * @param int $id Attachment id.
	 * @return bool
	 */
	private static function needs_sizes( int $id ): bool {
		$meta = wp_get_attachment_metadata( $id );
		if ( ! is_array( $meta ) ) {
			return false;
		}

		$meta = wp_parse_args(
			$meta,
			array(
				'width' => 0,
				'sizes' => array(),
			)
		);

		return (int) $meta['width'] > 1024 && empty( $meta['sizes'] );
	}
}
