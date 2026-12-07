<?php
declare( strict_types = 1 );

namespace Maapkathi\Core\Tests\Unit\Video;

use Maapkathi\Core\Video\ReelEmbed;
use PHPUnit\Framework\TestCase;

/**
 * Every platform the Reels section accepts, and the links it must refuse:
 * the embed URL is the only thing that ever becomes an iframe src.
 */
final class ReelEmbedTest extends TestCase {

	/**
	 * @return array<string,array{string,string,string}>
	 */
	public static function accepted(): array {
		return array(
			'facebook reel'      => array( 'https://www.facebook.com/reel/1234567890123', 'facebook', '1234567890123' ),
			'facebook mobile'    => array( 'https://m.facebook.com/reel/1234567890123/?s=x', 'facebook', '1234567890123' ),
			'facebook page vid'  => array( 'https://www.facebook.com/maapkathi/videos/987654321012/', 'facebook', '987654321012' ),
			'facebook watch'     => array( 'https://www.facebook.com/watch/?v=987654321012', 'facebook', '987654321012' ),
			'facebook share'     => array( 'https://www.facebook.com/share/r/1AbCdEfGh/', 'facebook', '1AbCdEfGh' ),
			'fb.watch'           => array( 'https://fb.watch/abcD123/', 'facebook', 'abcD123' ),
			'instagram reel'     => array( 'https://www.instagram.com/reel/C1a2B3c4D5e/?igsh=xyz', 'instagram', 'C1a2B3c4D5e' ),
			'instagram reels'    => array( 'https://instagram.com/reels/C1a2B3c4D5e/', 'instagram', 'C1a2B3c4D5e' ),
			'instagram post'     => array( 'https://www.instagram.com/p/C1a2B3c4D5e/', 'instagram', 'C1a2B3c4D5e' ),
			'tiktok'             => array( 'https://www.tiktok.com/@shop.bd/video/7301234567890123456?lang=en', 'tiktok', '7301234567890123456' ),
			'tiktok no scheme'   => array( 'www.tiktok.com/@shop/video/7301234567890123456', 'tiktok', '7301234567890123456' ),
			'youtube short'      => array( 'https://youtube.com/shorts/dQw4w9WgXcQ?si=abc', 'youtube', 'dQw4w9WgXcQ' ),
			'youtube watch'      => array( 'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=3', 'youtube', 'dQw4w9WgXcQ' ),
			'youtu.be'           => array( 'https://youtu.be/dQw4w9WgXcQ', 'youtube', 'dQw4w9WgXcQ' ),
			'vimeo'              => array( 'https://vimeo.com/76979871', 'vimeo', '76979871' ),
		);
	}

	/**
	 * @dataProvider accepted
	 */
	public function test_accepts_supported_links( string $url, string $platform, string $id ): void {
		$parsed = ReelEmbed::parse( $url );

		$this->assertNotNull( $parsed, $url );
		$this->assertSame( $platform, $parsed['platform'] );
		$this->assertSame( $id, $parsed['id'] );
		$this->assertStringStartsWith( 'https://', $parsed['embed'] );
	}

	/**
	 * @return array<string,array{string}>
	 */
	public static function rejected(): array {
		return array(
			'empty'             => array( '' ),
			'other site'        => array( 'https://example.com/reel/123456' ),
			'lookalike host'    => array( 'https://facebook.com.evil.example/reel/1234567890' ),
			'javascript'        => array( 'javascript:alert(1)' ),
			'facebook profile'  => array( 'https://www.facebook.com/maapkathi' ),
			'instagram profile' => array( 'https://www.instagram.com/maapkathi/' ),
			'tiktok profile'    => array( 'https://www.tiktok.com/@shop' ),
			'tiktok short'      => array( 'https://vm.tiktok.com/ZMabc123/' ),
			'youtube channel'   => array( 'https://www.youtube.com/@channel' ),
			'bad youtube id'    => array( 'https://youtube.com/shorts/"><script>' ),
		);
	}

	/**
	 * @dataProvider rejected
	 */
	public function test_rejects_everything_else( string $url ): void {
		$this->assertNull( ReelEmbed::parse( $url ) );
		$this->assertSame( '', ReelEmbed::embed_url( $url ) );
	}

	public function test_youtube_gets_a_cover_and_privacy_domain(): void {
		$parsed = ReelEmbed::parse( 'https://youtube.com/shorts/dQw4w9WgXcQ' );

		$this->assertStringStartsWith( 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', $parsed['embed'] );
		$this->assertSame( 'https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg', $parsed['thumb'] );
	}

	public function test_facebook_link_is_rebuilt_not_passed_through(): void {
		$embed = ReelEmbed::embed_url( 'https://www.facebook.com/reel/1234567890123?extra="><x' );

		$this->assertStringStartsWith( 'https://www.facebook.com/plugins/video.php?href=', $embed );
		$this->assertStringContainsString( rawurlencode( 'https://www.facebook.com/reel/1234567890123' ), $embed );
		$this->assertStringNotContainsString( 'extra', $embed );
	}

	public function test_tiktok_short_links_are_recognised(): void {
		$this->assertTrue( ReelEmbed::is_tiktok_short_link( 'https://vm.tiktok.com/ZMabc123/' ) );
		$this->assertTrue( ReelEmbed::is_tiktok_short_link( 'https://www.tiktok.com/t/ZTabc123/' ) );
		$this->assertFalse( ReelEmbed::is_tiktok_short_link( 'https://www.tiktok.com/@a/video/7301234567890123456' ) );
	}
}
