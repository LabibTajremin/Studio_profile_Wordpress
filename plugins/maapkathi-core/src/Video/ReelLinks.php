<?php
/**
 * Save-time helpers for reels: short-link expansion and cover fetching.
 *
 * @package maapkathi-core
 */

declare( strict_types = 1 );

namespace Maapkathi\Core\Video;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runs after a reel's fields are saved.
 *
 * - A TikTok short link (vm.tiktok.com/…) carries no video id, so it is
 *   followed once and replaced with the full link it points to. Facebook
 *   share links (/share/r/…, fb.watch/…) likewise, because Facebook's
 *   player only opens the reel's real address.
 * - With no featured image set, the cover is fetched from the platform
 *   when it publishes one without an API key (YouTube, TikTok, Vimeo) and
 *   stored in the media library, so it never depends on a CDN URL that
 *   later expires.
 * - An admin notice says so when a link cannot be played, rather than the
 *   reel silently missing from the homepage.
 *
 * All network calls are best-effort: a failure leaves the reel as it was.
 */
final class ReelLinks {

	private const POST_TYPE = 'mk_reel';

	/**
	 * Wire the hooks.
	 */
	public function register_hooks(): void {
		// After MetaBoxes::save() (priority 10) has stored the link.
		add_action( 'save_post_' . self::POST_TYPE, array( $this, 'after_save' ), 20, 2 );
		add_action( 'admin_notices', array( $this, 'notice' ) );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( $this, 'column' ), 10, 2 );
	}

	/**
	 * Expands short links and fetches a cover image.
	 *
	 * @param int      $post_id Post id.
	 * @param \WP_Post $post    Post.
	 */
	public function after_save( int $post_id, \WP_Post $post ): void {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || 'auto-draft' === $post->post_status ) {
			return;
		}

		$url = (string) get_post_meta( $post_id, 'mk_reel_url', true );
		if ( '' === $url ) {
			return;
		}

		if ( ReelEmbed::is_tiktok_short_link( $url ) ) {
			$full = $this->follow_redirect( $url );
			if ( '' !== $full && null !== ReelEmbed::parse( $full ) ) {
				$url = esc_url_raw( strtok( $full, '?' ) );
				update_post_meta( $post_id, 'mk_reel_url', $url );
			}
		}

		// Facebook's share links redirect (sometimes twice) to the reel's
		// real address, which is the only form its player accepts.
		if ( ReelEmbed::is_facebook_share_link( $url ) ) {
			$next = $url;
			for ( $hop = 0; $hop < 3 && '' !== $next; $hop++ ) {
				$next = $this->follow_redirect( $next );
				if ( '' !== $next && ! ReelEmbed::is_facebook_share_link( $next ) && null !== ReelEmbed::parse( $next ) ) {
					$url = esc_url_raw( strtok( $next, '?' ) );
					update_post_meta( $post_id, 'mk_reel_url', $url );
					break;
				}
			}
		}

		$parsed = ReelEmbed::parse( $url );
		if ( null === $parsed || '' !== ReelEmbed::cover_url( $post_id, array( 'thumb' => '' ) ) ) {
			return;
		}

		$thumb = $this->thumbnail_for( $parsed, $url );
		if ( '' === $thumb ) {
			return;
		}

		if ( ! function_exists( 'media_sideload_image' ) ) {
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}

		$attachment_id = media_sideload_image( $thumb, $post_id, get_the_title( $post_id ), 'id' );
		if ( is_int( $attachment_id ) && $attachment_id > 0 ) {
			update_post_meta( $post_id, 'mk_reel_cover', $attachment_id );
		}
	}

	/**
	 * The platform's cover image URL, when it offers one without a key.
	 *
	 * @param array{platform:string,id:string,embed:string,thumb:string} $parsed Parsed link.
	 * @param string                                                     $url    Original link.
	 * @return string
	 */
	private function thumbnail_for( array $parsed, string $url ): string {
		if ( '' !== $parsed['thumb'] ) {
			return $parsed['thumb'];
		}

		$endpoint = match ( $parsed['platform'] ) {
			'tiktok' => 'https://www.tiktok.com/oembed?url=' . rawurlencode( $url ),
			'vimeo'  => 'https://vimeo.com/api/oembed.json?url=' . rawurlencode( 'https://vimeo.com/' . $parsed['id'] ),
			default  => '',
		};
		if ( '' === $endpoint ) {
			return '';
		}

		$response = wp_safe_remote_get( $endpoint, array( 'timeout' => 8 ) );
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return '';
		}

		$data  = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$thumb = is_array( $data ) ? (string) ( $data['thumbnail_url'] ?? '' ) : '';

		return str_starts_with( $thumb, 'https://' ) ? $thumb : '';
	}

	/**
	 * Follows one redirect and returns where it points.
	 *
	 * @param string $url Short link.
	 * @return string
	 */
	private function follow_redirect( string $url ): string {
		$response = wp_safe_remote_head(
			$url,
			array(
				'timeout'     => 8,
				'redirection' => 0,
			)
		);
		if ( is_wp_error( $response ) ) {
			return '';
		}

		$location = wp_remote_retrieve_header( $response, 'location' );

		return is_string( $location ) ? $location : '';
	}

	/**
	 * Warns on the reel's edit screen when its link cannot be played.
	 */
	public function notice(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || self::POST_TYPE !== $screen->post_type ) {
			return;
		}

		if ( 'edit' === $screen->base ) {
			$this->guide();
			return;
		}

		if ( 'post' !== $screen->base ) {
			return;
		}

		$post = get_post();
		if ( ! $post ) {
			return;
		}

		$url = (string) get_post_meta( $post->ID, 'mk_reel_url', true );

		// Still a share link after saving: Facebook would not hand over the
		// real address, and its player cannot open a share link.
		if ( ReelEmbed::is_facebook_share_link( $url ) ) {
			printf(
				'<div class="notice notice-warning"><p>%s</p></div>',
				esc_html__( 'This is a Facebook "share" link, which Facebook\'s player cannot play on your site (it shows "Video unavailable"). Open the reel on Facebook in your browser, copy the address from the address bar (it looks like facebook.com/reel/1234567890) and paste that here instead. The video must also be set to Public on Facebook.', 'maapkathi' )
			);
			return;
		}

		if ( '' === $url || null !== ReelEmbed::parse( $url ) ) {
			return;
		}

		printf(
			'<div class="notice notice-warning"><p>%s</p></div>',
			esc_html__( 'This reel link is not a Facebook, Instagram, TikTok, YouTube or Vimeo video link, so the reel will not show on the homepage. Copy the link from the video itself (Share → Copy link).', 'maapkathi' )
		);
	}

	/**
	 * A short setup guide on the Reels list, linking to every place the
	 * section is configured, so nobody has to hunt for them.
	 */
	private function guide(): void {
		$steps = array(
			sprintf(
				/* translators: %s: "Add New Reel" link. */
				__( '%s: paste the video link (Facebook, Instagram, TikTok, YouTube or Vimeo), choose its Thumbnail (cover picture), and optionally a label, price and button.', 'maapkathi' ),
				'<a href="' . esc_url( admin_url( 'post-new.php?post_type=' . self::POST_TYPE ) ) . '">' . esc_html__( 'Add a reel', 'maapkathi' ) . '</a>'
			),
			sprintf(
				/* translators: %s: link to the Homepage screen. */
				__( 'Switch the Reels section on or off, choose its position, and change its heading, the line under it and the note below it — all in one place: %s → Reels.', 'maapkathi' ),
				'<a href="' . esc_url( admin_url( 'admin.php?page=maapkathi-homepage#mk-home-reels' ) ) . '">' . esc_html__( 'Homepage', 'maapkathi' ) . '</a>'
			),
			__( 'Reels appear in the "Order" number you give each one (lowest first).', 'maapkathi' ),
		);

		echo '<div class="notice notice-info"><p><strong>' . esc_html__( 'Reels on your homepage — how to set them up', 'maapkathi' ) . '</strong></p><ol>';
		foreach ( $steps as $step ) {
			echo '<li>' . wp_kses( $step, array( 'a' => array( 'href' => array() ) ) ) . '</li>';
		}
		echo '</ol></div>';
	}

	/**
	 * Adds a Platform column to the Reels list.
	 *
	 * @param array<string,string> $columns Columns.
	 * @return array<string,string>
	 */
	public function columns( array $columns ): array {
		$out = array();
		foreach ( $columns as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'title' === $key ) {
				$out['mk_reel_platform'] = __( 'Platform', 'maapkathi' );
			}
		}

		return $out;
	}

	/**
	 * Renders the Platform column.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Post id.
	 */
	public function column( string $column, int $post_id ): void {
		if ( 'mk_reel_platform' !== $column ) {
			return;
		}

		$parsed = ReelEmbed::parse( (string) get_post_meta( $post_id, 'mk_reel_url', true ) );
		echo null === $parsed
			? '<span style="color:#b32d2e">' . esc_html__( 'Link not playable', 'maapkathi' ) . '</span>'
			: esc_html( ReelEmbed::platform_label( $parsed['platform'] ) );
	}
}
