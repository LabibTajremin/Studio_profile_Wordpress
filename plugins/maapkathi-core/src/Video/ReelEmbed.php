<?php
/**
 * Turns a reel / short-video link into an embeddable player URL.
 *
 * @package maapkathi-core
 */

declare( strict_types = 1 );

namespace Maapkathi\Core\Video;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One parser for every platform the Reels section accepts: Facebook,
 * Instagram, TikTok, YouTube (Shorts and normal videos) and Vimeo.
 *
 * Pure string work, no HTTP. The template only ever renders the embed URL
 * built here, never the raw link the admin pasted, so an arbitrary URL can
 * never end up as an iframe src on the public site.
 */
final class ReelEmbed {

	private const FACEBOOK_HOSTS  = array( 'facebook.com', 'www.facebook.com', 'm.facebook.com', 'web.facebook.com', 'mbasic.facebook.com', 'fb.watch', 'www.fb.watch' );
	private const INSTAGRAM_HOSTS = array( 'instagram.com', 'www.instagram.com', 'm.instagram.com' );
	private const TIKTOK_HOSTS    = array( 'tiktok.com', 'www.tiktok.com', 'm.tiktok.com' );
	private const TIKTOK_SHORT    = array( 'vm.tiktok.com', 'vt.tiktok.com' );
	private const YOUTUBE_HOSTS   = array( 'youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'www.youtube-nocookie.com' );
	private const VIMEO_HOSTS     = array( 'vimeo.com', 'www.vimeo.com', 'player.vimeo.com' );

	/**
	 * Parses a link.
	 *
	 * @param string $url Link as pasted by the admin.
	 * @return array{platform:string,id:string,embed:string,thumb:string}|null
	 *         Null when the link is not a video on a supported platform.
	 */
	public static function parse( string $url ): ?array {
		$url = trim( $url );
		if ( '' === $url ) {
			return null;
		}

		// Pasted without a scheme ("www.tiktok.com/@a/video/1").
		if ( ! preg_match( '#^https?://#i', $url ) ) {
			$url = 'https://' . ltrim( $url, '/' );
		}

		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
			return null;
		}

		$scheme = strtolower( (string) ( $parts['scheme'] ?? '' ) );
		if ( 'http' !== $scheme && 'https' !== $scheme ) {
			return null;
		}

		$host  = strtolower( (string) $parts['host'] );
		$path  = (string) ( $parts['path'] ?? '' );
		$query = array();
		parse_str( (string) ( $parts['query'] ?? '' ), $query );

		if ( in_array( $host, self::YOUTUBE_HOSTS, true ) ) {
			return self::youtube( $host, $path, $query );
		}
		if ( in_array( $host, self::TIKTOK_HOSTS, true ) ) {
			return self::tiktok( $path );
		}
		if ( in_array( $host, self::INSTAGRAM_HOSTS, true ) ) {
			return self::instagram( $path );
		}
		if ( in_array( $host, self::VIMEO_HOSTS, true ) ) {
			return self::vimeo( $path );
		}
		if ( in_array( $host, self::FACEBOOK_HOSTS, true ) ) {
			return self::facebook( $host, $path, $query );
		}

		return null;
	}

	/**
	 * The embeddable player URL for a link, or '' when unsupported.
	 *
	 * @param string $url Link as pasted.
	 * @return string
	 */
	public static function embed_url( string $url ): string {
		$parsed = self::parse( $url );
		return null === $parsed ? '' : $parsed['embed'];
	}

	/**
	 * A silent, looping player for the reel playing inside its card on
	 * the homepage, or '' where the platform cannot do that.
	 *
	 * Browsers only start a video by themselves when it is muted, so every
	 * URL here asks for muted autoplay and, where the platform allows it,
	 * no controls (the card is the control: tapping it opens the full
	 * player with sound). Instagram's embed cannot autoplay at all, so an
	 * Instagram reel keeps its cover.
	 *
	 * @param array{platform:string,id:string,embed:string,thumb:string} $parsed Result of parse().
	 * @return string
	 */
	public static function preview_url( array $parsed ): string {
		$id = rawurlencode( $parsed['id'] );

		switch ( $parsed['platform'] ) {
			case 'youtube':
				return 'https://www.youtube-nocookie.com/embed/' . $id . '?autoplay=1&mute=1&loop=1&playlist=' . $id . '&controls=0&playsinline=1&rel=0&modestbranding=1&disablekb=1&iv_load_policy=3';
			case 'vimeo':
				return 'https://player.vimeo.com/video/' . $id . '?autoplay=1&muted=1&loop=1&playsinline=1&title=0&byline=0&portrait=0&dnt=1';
			case 'tiktok':
				return 'https://www.tiktok.com/player/v1/' . $id . '?autoplay=1&loop=1&controls=0&progress_bar=0&play_button=0&volume_control=0&fullscreen_button=0&timestamp=0&description=0&music_info=0&rel=0';
			case 'facebook':
				return str_replace( '&autoplay=true&allowfullscreen=true', '&autoplay=true&mute=1', $parsed['embed'] );
			default:
				return '';
		}
	}

	/**
	 * Whether a link is a TikTok short link (vm./vt.tiktok.com, tiktok.com/t/…),
	 * which carries no video id and has to be followed once to get one.
	 *
	 * @param string $url Link as pasted.
	 * @return bool
	 */
	public static function is_tiktok_short_link( string $url ): bool {
		$parts = wp_parse_url( preg_match( '#^https?://#i', trim( $url ) ) ? trim( $url ) : 'https://' . trim( $url ) );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
			return false;
		}
		$host = strtolower( (string) $parts['host'] );

		return in_array( $host, self::TIKTOK_SHORT, true )
			|| ( in_array( $host, self::TIKTOK_HOSTS, true ) && str_starts_with( (string) ( $parts['path'] ?? '' ), '/t/' ) );
	}

	/**
	 * Whether a link is a Facebook share or short link (/share/r/…,
	 * /share/v/…, fb.watch/…). Facebook's "Share → Copy link" hands these
	 * out, but its video player cannot open them ("Video unavailable"), so
	 * they are followed once at save time to the real /reel/ or /videos/
	 * address.
	 *
	 * @param string $url Link as pasted.
	 * @return bool
	 */
	public static function is_facebook_share_link( string $url ): bool {
		$parts = wp_parse_url( preg_match( '#^https?://#i', trim( $url ) ) ? trim( $url ) : 'https://' . trim( $url ) );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
			return false;
		}
		$host = strtolower( (string) $parts['host'] );

		return str_contains( $host, 'fb.watch' )
			|| ( in_array( $host, self::FACEBOOK_HOSTS, true ) && (bool) preg_match( '#^/share/(?:r|v)/#', (string) ( $parts['path'] ?? '' ) ) );
	}

	/**
	 * Human-readable platform name.
	 *
	 * @param string $platform Platform id from parse().
	 * @return string
	 */
	public static function platform_label( string $platform ): string {
		$labels = array(
			'facebook'  => 'Facebook',
			'instagram' => 'Instagram',
			'tiktok'    => 'TikTok',
			'youtube'   => 'YouTube',
			'vimeo'     => 'Vimeo',
		);

		return $labels[ $platform ] ?? '';
	}

	/**
	 * YouTube: /shorts/ID, /watch?v=ID, youtu.be/ID, /embed/ID, /live/ID.
	 *
	 * @param string              $host  Lower-cased host.
	 * @param string              $path  URL path.
	 * @param array<string,mixed> $query Parsed query string.
	 * @return array{platform:string,id:string,embed:string,thumb:string}|null
	 */
	private static function youtube( string $host, string $path, array $query ): ?array {
		$id = '';

		if ( 'youtu.be' === $host ) {
			$id = explode( '/', trim( $path, '/' ) )[0];
		} elseif ( preg_match( '#^/(?:shorts|embed|live|v)/([^/?]+)#', $path, $m ) ) {
			$id = $m[1];
		} elseif ( '/watch' === rtrim( $path, '/' ) && isset( $query['v'] ) && is_string( $query['v'] ) ) {
			$id = $query['v'];
		}

		if ( ! preg_match( '/^[A-Za-z0-9_-]{11}$/', $id ) ) {
			return null;
		}

		return array(
			'platform' => 'youtube',
			'id'       => $id,
			'embed'    => 'https://www.youtube-nocookie.com/embed/' . $id . '?autoplay=1&playsinline=1&rel=0&modestbranding=1',
			'thumb'    => 'https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg',
		);
	}

	/**
	 * TikTok: /@user/video/ID, /embed/v2/ID, /player/v1/ID.
	 *
	 * @param string $path URL path.
	 * @return array{platform:string,id:string,embed:string,thumb:string}|null
	 */
	private static function tiktok( string $path ): ?array {
		if ( ! preg_match( '#/(?:video|v2|v1|v)/(\d{8,25})#', $path, $m ) ) {
			return null;
		}

		return array(
			'platform' => 'tiktok',
			'id'       => $m[1],
			'embed'    => 'https://www.tiktok.com/player/v1/' . $m[1] . '?autoplay=1&rel=0&description=0&music_info=0',
			'thumb'    => '',
		);
	}

	/**
	 * Instagram: /reel/CODE, /reels/CODE, /p/CODE, /tv/CODE (optionally after a username).
	 *
	 * @param string $path URL path.
	 * @return array{platform:string,id:string,embed:string,thumb:string}|null
	 */
	private static function instagram( string $path ): ?array {
		if ( ! preg_match( '#/(?:reels?|p|tv)/([A-Za-z0-9_-]{5,40})#', $path, $m ) ) {
			return null;
		}

		return array(
			'platform' => 'instagram',
			'id'       => $m[1],
			'embed'    => 'https://www.instagram.com/p/' . $m[1] . '/embed/',
			'thumb'    => '',
		);
	}

	/**
	 * Vimeo: vimeo.com/ID or player.vimeo.com/video/ID.
	 *
	 * @param string $path URL path.
	 * @return array{platform:string,id:string,embed:string,thumb:string}|null
	 */
	private static function vimeo( string $path ): ?array {
		if ( ! preg_match( '#^/(?:video/)?(\d{5,12})(?:/|$)#', $path, $m ) ) {
			return null;
		}

		return array(
			'platform' => 'vimeo',
			'id'       => $m[1],
			'embed'    => 'https://player.vimeo.com/video/' . $m[1] . '?autoplay=1&playsinline=1',
			'thumb'    => '',
		);
	}

	/**
	 * Facebook: /reel/ID, /…/videos/…, /watch/?v=ID, /share/r/…, /share/v/…, fb.watch/….
	 *
	 * Facebook's own video plugin takes the whole public link, so the link
	 * is rebuilt from its parts (never passed through raw) and handed over.
	 *
	 * @param string              $host  Lower-cased host.
	 * @param string              $path  URL path.
	 * @param array<string,mixed> $query Parsed query string.
	 * @return array{platform:string,id:string,embed:string,thumb:string}|null
	 */
	private static function facebook( string $host, string $path, array $query ): ?array {
		$id = '';

		if ( str_contains( $host, 'fb.watch' ) ) {
			$id = trim( $path, '/' );
			if ( ! preg_match( '/^[A-Za-z0-9_-]{3,40}$/', $id ) ) {
				return null;
			}
			$canonical = 'https://fb.watch/' . $id . '/';
		} elseif ( preg_match( '#^/(?:reel|reels)/(\d{5,25})#', $path, $m ) ) {
			$id        = $m[1];
			$canonical = 'https://www.facebook.com/reel/' . $id;
		} elseif ( preg_match( '#^/share/(?:r|v)/([A-Za-z0-9_-]{3,40})#', $path, $m ) ) {
			$id        = $m[1];
			$canonical = 'https://www.facebook.com' . rtrim( $m[0], '/' ) . '/';
		} elseif ( preg_match( '#^/watch/?$#', $path ) && isset( $query['v'] ) && is_string( $query['v'] ) && preg_match( '/^\d{5,25}$/', $query['v'] ) ) {
			$id        = $query['v'];
			$canonical = 'https://www.facebook.com/watch/?v=' . $id;
		} elseif ( preg_match( '#^/[A-Za-z0-9_.-]+/videos/(?:[A-Za-z0-9_.-]+/)?(\d{5,25})#', $path, $m ) ) {
			$id        = $m[1];
			$canonical = 'https://www.facebook.com' . preg_replace( '#[^A-Za-z0-9_./-]#', '', $m[0] ) . '/';
		} else {
			return null;
		}

		return array(
			'platform' => 'facebook',
			'id'       => $id,
			'embed'    => 'https://www.facebook.com/plugins/video.php?href=' . rawurlencode( $canonical ) . '&show_text=false&autoplay=true&allowfullscreen=true',
			'thumb'    => '',
		);
	}
}
