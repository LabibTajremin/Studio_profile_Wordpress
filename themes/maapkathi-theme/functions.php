<?php
/**
 * Theme bootstrap: setup, asset enqueues, and template-rendering hooks.
 *
 * @package maapkathi-theme
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Maapkathi\Core\Theme\ThemeVarsBuilder;
use Maapkathi\Core\Theme\ThemeSettings;
use Maapkathi\Core\Theme\Fonts;
use Maapkathi\Core\Theme\LogoFonts;
use Maapkathi\Core\Support\Branding;

/**
 * Last-resort asset version, used only if both filemtime() and the
 * style.css Version header are unavailable. Never leave this empty — an
 * empty version makes WordPress drop the ?ver= cache-buster completely.
 */
if ( ! defined( 'MK_THEME_VERSION' ) ) {
	define( 'MK_THEME_VERSION', '1.2.0' );
}

require get_template_directory() . '/inc/asset-cache.php';
require get_template_directory() . '/parts/nav.php';

/**
 * The theme renders; the plugin owns the data. If the plugin is ever
 * deactivated the site must degrade to plain-but-working rather than
 * white-screening, so every plugin call below is guarded on this.
 */
function mk_theme_plugin_active(): bool {
	return class_exists( ThemeSettings::class ) && class_exists( ThemeVarsBuilder::class );
}

add_action(
	'after_setup_theme',
	static function (): void {
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
		add_theme_support( 'custom-logo' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'automatic-feed-links' );

		// Image sizes matching the media-ratio hints in §3.5.
		add_image_size( 'mk-project-cover', 1200, 1500, true );   // 4:5
		add_image_size( 'mk-member-photo', 600, 800, true );      // 3:4
		add_image_size( 'mk-hero', 2400, 1350, true );            // 16:9

		register_nav_menus(
			array(
				'primary' => __( 'Primary', 'maapkathi' ),
				'footer'  => __( 'Footer', 'maapkathi' ),
			)
		);
	}
);

add_action(
	'wp_enqueue_scripts',
	static function (): void {
		// Assets are versioned in the PATH rather than a ?ver= query
		// string, because production strips query strings from static
		// resources and so never picked up a deploy. See
		// inc/asset-cache.php for the whole story.
		wp_enqueue_style( 'maapkathi-tokens', mk_asset_url( '/assets/css/tokens.css' ), array(), mk_asset_version( '/assets/css/tokens.css' ) );
		wp_enqueue_style( 'maapkathi-base', mk_asset_url( '/assets/css/base.css' ), array( 'maapkathi-tokens' ), mk_asset_version( '/assets/css/base.css' ) );
		wp_enqueue_style( 'maapkathi-sections', mk_asset_url( '/assets/css/sections.css' ), array( 'maapkathi-base' ), mk_asset_version( '/assets/css/sections.css' ) );
		wp_enqueue_style( 'maapkathi-motion', mk_asset_url( '/assets/css/motion.css' ), array( 'maapkathi-base' ), mk_asset_version( '/assets/css/motion.css' ) );

		// The Premium site style, layered over everything else. Only loaded
		// when chosen, so the Classic look pays nothing for it.
		if ( function_exists( 'mk_site_style' ) && 'luxe' === mk_site_style() ) {
			wp_enqueue_style( 'maapkathi-luxe', mk_asset_url( '/assets/css/luxe.css' ), array( 'maapkathi-sections', 'maapkathi-motion' ), mk_asset_version( '/assets/css/luxe.css' ) );
		}

		wp_enqueue_script( 'maapkathi-motion-engine', mk_asset_url( '/assets/js/motion-engine.js' ), array(), mk_asset_version( '/assets/js/motion-engine.js' ), true );
		wp_enqueue_script( 'maapkathi-theme-toggle', mk_asset_url( '/assets/js/theme-toggle.js' ), array(), mk_asset_version( '/assets/js/theme-toggle.js' ), true );

		// Lightbox only where a gallery can actually appear.
		if ( is_singular( array( 'mk_project', 'mk_service' ) ) || mk_theme_has_gallery_section() ) {
			wp_enqueue_script( 'maapkathi-lightbox', mk_asset_url( '/assets/js/lightbox.js' ), array(), mk_asset_version( '/assets/js/lightbox.js' ), true );
		}

		// The gallery script only ships where a gallery section renders.
		if ( mk_theme_has_gallery_section() ) {
			wp_enqueue_script( 'maapkathi-gallery', mk_asset_url( '/assets/js/gallery.js' ), array(), mk_asset_version( '/assets/js/gallery.js' ), true );
			wp_localize_script(
				'maapkathi-gallery',
				'mkGallery',
				array(
					'endpoint' => esc_url_raw( rest_url( 'maapkathi/v1/gallery' ) ),
					'label'    => __( 'Load more', 'maapkathi' ),
					'loading'  => __( 'Loading…', 'maapkathi' ),
				)
			);
		}

		// The rail arrows only exist where the rail does (GR-06).
		if ( mk_theme_has_showcase_rail() ) {
			wp_enqueue_script( 'maapkathi-showcase', mk_asset_url( '/assets/js/showcase.js' ), array(), mk_asset_version( '/assets/js/showcase.js' ), true );
			wp_localize_script(
				'maapkathi-showcase',
				'mkShowcase',
				array(
					'previous' => __( 'Previous projects', 'maapkathi' ),
					'next'     => __( 'Next projects', 'maapkathi' ),
				)
			);
		}

		// The reels carousel only ships where the reels section renders.
		if ( mk_theme_has_reels_section() ) {
			wp_enqueue_script( 'maapkathi-reels', mk_asset_url( '/assets/js/reels.js' ), array(), mk_asset_version( '/assets/js/reels.js' ), true );
		}

		// The testimonials carousel only ships where testimonials render.
		if ( is_front_page() && mk_theme_section_type_enabled( 'testimonials' ) ) {
			wp_enqueue_script( 'maapkathi-testimonials', mk_asset_url( '/assets/js/testimonials.js' ), array(), mk_asset_version( '/assets/js/testimonials.js' ), true );
		}

		// The marquee script only exists to pause the band in a hidden tab,
		// so it is pointless anywhere the band is not a marquee.
		if ( mk_theme_has_partner_marquee() ) {
			wp_enqueue_script( 'maapkathi-partners-marquee', mk_asset_url( '/assets/js/partners-marquee.js' ), array(), mk_asset_version( '/assets/js/partners-marquee.js' ), true );
		}

		// The subscribe script is only useful where the newsletter column
		// actually renders, which is the Modern footer with column 4 set to
		// the newsletter (GR-06: no script on a page that cannot use it).
		if ( mk_theme_has_subscribe_form() ) {
			wp_enqueue_script( 'maapkathi-subscribe', mk_asset_url( '/assets/js/subscribe.js' ), array(), mk_asset_version( '/assets/js/subscribe.js' ), true );
			wp_localize_script(
				'maapkathi-subscribe',
				'mkSubscribe',
				array(
					'endpoint' => esc_url_raw( rest_url( 'maapkathi/v1/subscribe' ) ),
					'sending'  => __( 'Sending…', 'maapkathi' ),
					'invalid'  => __( 'Please enter a valid email address.', 'maapkathi' ),
					'failed'   => __( 'Something went wrong. Please try again.', 'maapkathi' ),
				)
			);
		}

		// Dashicons power the optional service icons, and are a separate
		// ~45KB render-blocking request — only load them on the two
		// templates that can actually render one.
		if ( ( is_front_page() || is_page_template( 'page-services.php' ) || is_singular( 'mk_service' ) ) && mk_theme_uses_dashicons() ) {
			wp_enqueue_style( 'dashicons' );
		}

		$fonts_url = mk_theme_google_fonts_url();
		if ( $fonts_url ) {
			wp_enqueue_style( 'maapkathi-google-fonts', $fonts_url, array(), mk_asset_version( '/style.css' ) );
		}

		// A custom wordmark face served from somewhere other than Google.
		// The URL is host-allowlisted at save time (ThemeSettings), so by
		// the time it reaches here it is one we are willing to load.
		$logo_font_url = mk_theme_logo_font_url();
		if ( $logo_font_url ) {
			wp_enqueue_style( 'maapkathi-logo-font', $logo_font_url, array(), mk_asset_version( '/style.css' ) );
		}
	}
);

/**
 * Whether the current request renders post/page content that may contain
 * Gutenberg blocks. Only those templates need WordPress's block CSS.
 *
 * The homepage, archives and the hand-built templates render entirely from
 * this theme's own markup and CPT fields — `the_content()` is never called
 * — so the block stylesheets are pure dead weight there.
 *
 * @return bool
 */
function mk_theme_needs_block_styles(): bool {
	return (bool) apply_filters( 'mk_needs_block_styles', is_singular( array( 'post', 'page' ) ) );
}

/**
 * Drops core CSS/JS the rendered page provably does not use.
 *
 * Measured on the live homepage before this ran: 9.2KB of inline
 * `global-styles` presets (the --wp--preset--* block, generated from core
 * defaults this classic theme never references), plus the block-library
 * stylesheets and the emoji script. All of it is render-blocking or
 * parser-blocking on the LCP-critical page.
 *
 * Everything here is reversible through the `mk_needs_block_styles`
 * filter, and block styles are still loaded wherever block content can
 * actually appear.
 */
add_action(
	'wp_enqueue_scripts',
	static function (): void {
		if ( is_admin() || mk_theme_needs_block_styles() ) {
			return;
		}

		foreach ( array( 'wp-block-library', 'wp-block-library-theme', 'global-styles', 'classic-theme-styles' ) as $handle ) {
			wp_dequeue_style( $handle );
		}
	},
	100
);

// The emoji polyfill is a script, an inline blob and a DNS prefetch on every
// page; this theme's content has no need for it.
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );

/**
 * Resource hints and an LCP preload.
 *
 * Google Fonts costs a DNS lookup plus a TLS handshake to two hosts before
 * a single glyph can render, which is worth several hundred ms on mobile.
 * The hero image is almost always the LCP element, and the browser cannot
 * discover it until it has parsed the stylesheet that positions it — so it
 * is preloaded explicitly.
 */
add_action(
	'wp_head',
	static function (): void {
		if ( mk_theme_google_fonts_url() ) {
			echo "<link rel='preconnect' href='https://fonts.googleapis.com' />\n";
			echo "<link rel='preconnect' href='https://fonts.gstatic.com' crossorigin />\n";
		}

		if ( ! is_front_page() ) {
			return;
		}

		$lcp = mk_theme_hero_lcp_image();
		if ( $lcp ) {
			// Same srcset the <img> carries, so a phone preloads the small
			// file it will actually use instead of the full-size original.
			$img = mk_theme_image_attrs( $lcp, '100vw' );
			if ( '' !== $img['srcset'] ) {
				printf(
					"<link rel='preload' as='image' href='%s' imagesrcset='%s' imagesizes='100vw' fetchpriority='high' />\n",
					esc_url( $lcp ),
					esc_attr( $img['srcset'] )
				);
			} else {
				printf( "<link rel='preload' as='image' href='%s' fetchpriority='high' />\n", esc_url( $lcp ) );
			}
		}
	},
	0
);

/**
 * URL of the first hero slide's image — the homepage's LCP candidate.
 *
 * Mirrors the resolution order parts/hero.php uses for the first slide, so
 * the preload always points at the image actually rendered. Returns '' for
 * a video-or-embed first slide, where the poster is what paints and the
 * markup already carries fetchpriority.
 *
 * @return string
 */
function mk_theme_hero_lcp_image(): string {
	if ( ! function_exists( 'mk_setting' ) ) {
		return '';
	}

	$slides = (array) mk_setting( 'hero_slides', array() );
	$slides = array_values(
		array_filter(
			$slides,
			static fn( $slide ) => ! isset( $slide['is_active'] ) || $slide['is_active']
		)
	);

	$first = $slides[0] ?? null;
	if ( ! is_array( $first ) ) {
		return '';
	}

	$kind = $first['media_kind'] ?? 'image';

	if ( 'image' === $kind ) {
		return (string) ( $first['image_url'] ?? '' );
	}
	if ( 'gif' === $kind ) {
		return (string) ( $first['gif_url'] ?? '' );
	}

	return mk_theme_video_poster( $first );
}

/**
 * The still image shown for a video slide until (or instead of) the video.
 *
 * The poster field is free text, and a video link pasted into it used to
 * be printed as an <img src> and a CSS background — which downloads a
 * YouTube web page as an "image", shows nothing, and costs a request. Only
 * an actual image is used; failing that, YouTube's own cover for the
 * video; failing that, '' (the caller supplies its placeholder).
 *
 * @param array<string,mixed> $slide Hero slide.
 * @return string
 */
function mk_theme_video_poster( array $slide ): string {
	$poster = trim( (string) ( $slide['video_poster'] ?? '' ) );
	if ( '' !== $poster && mk_theme_is_image_url( $poster ) ) {
		return $poster;
	}

	if ( class_exists( \Maapkathi\Core\Video\ReelEmbed::class ) ) {
		foreach ( array( $poster, (string) ( $slide['video_url'] ?? '' ) ) as $link ) {
			$parsed = '' !== $link ? \Maapkathi\Core\Video\ReelEmbed::parse( $link ) : null;
			if ( $parsed && '' !== $parsed['thumb'] ) {
				return $parsed['thumb'];
			}
		}
	}

	return '';
}

/**
 * Whether a URL points at an image file (by extension) or a media-library
 * attachment.
 *
 * @param string $url URL.
 * @return bool
 */
function mk_theme_is_image_url( string $url ): bool {
	$path = (string) wp_parse_url( $url, PHP_URL_PATH );
	if ( preg_match( '/\.(jpe?g|png|gif|webp|avif|svg)$/i', $path ) ) {
		return true;
	}

	return mk_theme_attachment_id( $url ) > 0;
}

/**
 * Media-library attachment id for an uploaded file's URL, or 0.
 *
 * Settings store image URLs, not ids, so the responsive sizes WordPress
 * already generated for an upload were never used: the homepage sent the
 * full-size original (over 1MB for the hero) to every phone. Memoised per
 * request; the lookup itself is one indexed meta query.
 *
 * @param string $url Attachment URL (full size or any generated size).
 * @return int
 */
function mk_theme_attachment_id( string $url ): int {
	static $cache = array();

	if ( '' === $url ) {
		return 0;
	}
	if ( ! isset( $cache[ $url ] ) ) {
		$uploads = wp_get_upload_dir();
		$id      = 0;
		if ( str_starts_with( $url, (string) $uploads['baseurl'] ) ) {
			$id = attachment_url_to_postid( $url );
			if ( ! $id ) {
				// A generated size (photo-1024x459.png) maps to its original.
				$id = attachment_url_to_postid( (string) preg_replace( '/-\d+x\d+(?=\.[a-z]+$)/i', '', $url ) );
			}
		}
		$cache[ $url ] = (int) $id;
	}

	return $cache[ $url ];
}

/**
 * The srcset, sizes and intrinsic size for an image URL, when it is a media
 * library upload; empty strings and zeros otherwise.
 *
 * @param string $url   Image URL.
 * @param string $sizes The `sizes` attribute to pair with the srcset.
 * @return array{srcset:string,sizes:string,width:int,height:int}
 */
function mk_theme_image_attrs( string $url, string $sizes ): array {
	$out = array(
		'srcset' => '',
		'sizes'  => '',
		'width'  => 0,
		'height' => 0,
	);

	$id = mk_theme_attachment_id( $url );
	if ( ! $id ) {
		return $out;
	}

	// Defaults merged in: the stubs promise width/height, but an SVG or a
	// half-processed upload can have metadata without them.
	$meta = wp_get_attachment_metadata( $id );
	if ( is_array( $meta ) ) {
		$dims = wp_parse_args(
			$meta,
			array(
				'width'  => 0,
				'height' => 0,
			)
		);

		$out['width']  = (int) $dims['width'];
		$out['height'] = (int) $dims['height'];
	}

	$srcset = wp_get_attachment_image_srcset( $id, 'full' );
	if ( is_string( $srcset ) && '' !== $srcset ) {
		$out['srcset'] = $srcset;
		$out['sizes']  = $sizes;
	}

	return $out;
}

/**
 * Prints srcset/sizes attributes (with a leading space) for an image URL,
 * or nothing when it is not a media-library upload.
 *
 * @param string $url   Image URL.
 * @param string $sizes The `sizes` attribute.
 * @return void
 */
function mk_theme_the_srcset( string $url, string $sizes ): void {
	$img = mk_theme_image_attrs( $url, $sizes );
	if ( '' === $img['srcset'] ) {
		return;
	}
	printf( ' srcset="%s" sizes="%s"', esc_attr( $img['srcset'] ), esc_attr( $img['sizes'] ) );
}

/**
 * Width/height and a srcset sized to how the logo actually renders.
 *
 * The header shows the logo 36px tall (base.css), but the uploaded file
 * was sent at full size — a 225KB PNG that was the homepage's largest
 * paint on phones. With a srcset whose `sizes` is the rendered width, the
 * browser picks the smallest generated copy that is sharp at its pixel
 * density.
 *
 * @param string $url Logo URL.
 * @return void
 */
function mk_theme_the_logo_attrs( string $url ): void {
	$img = mk_theme_image_attrs( $url, '' );
	if ( $img['width'] < 1 || $img['height'] < 1 ) {
		return;
	}

	$rendered = (int) ceil( 36 * $img['width'] / $img['height'] );
	printf( ' width="%d" height="%d"', (int) $img['width'], (int) $img['height'] );
	if ( '' !== $img['srcset'] ) {
		printf( ' srcset="%s" sizes="%dpx"', esc_attr( $img['srcset'] ), (int) $rendered );
	}
}

/**
 * Whether any service or value still uses a legacy dashicon, the only
 * thing on the front end that needs the ~36KB render-blocking dashicons
 * stylesheet. Icons from the bundled library are inline SVG.
 *
 * @return bool
 */
function mk_theme_uses_dashicons(): bool {
	$found = get_posts(
		array(
			'post_type'              => array( 'mk_service', 'mk_value' ),
			'post_status'            => 'publish',
			'posts_per_page'         => 1,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			'meta_query'             => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- one LIMIT 1 lookup, only on the pages that can show icons.
				array(
					'key'     => 'mk_icon',
					'value'   => '',
					'compare' => '!=',
				),
			),
		)
	);

	return (bool) apply_filters( 'mk_uses_dashicons', ! empty( $found ) );
}

/**
 * Google Fonts stop blocking the first paint.
 *
 * The stylesheet is fetched at full priority but applied only once it has
 * arrived (media="print" → "all"), so text paints straight away in the
 * fallback face and swaps — the families are requested with
 * display=swap anyway. A <noscript> copy keeps the fonts without JS.
 */
add_filter(
	'style_loader_tag',
	static function ( string $tag, string $handle ): string {
		if ( ! in_array( $handle, array( 'maapkathi-google-fonts', 'maapkathi-logo-font' ), true ) || is_admin() ) {
			return $tag;
		}
		if ( ! str_contains( $tag, "media='all'" ) && ! str_contains( $tag, 'media="all"' ) ) {
			return $tag;
		}

		$async = str_replace(
			array( "media='all'", 'media="all"' ),
			array( "media='print' onload=\"this.media='all'\"", "media=\"print\" onload=\"this.media='all'\"" ),
			$tag
		);

		return $async . '<noscript>' . trim( $tag ) . "</noscript>\n";
	},
	10,
	2
);

/**
 * Google Fonts URL for the active pair only — never the whole registry.
 */
function mk_theme_google_fonts_url(): string {
	if ( ! mk_theme_plugin_active() ) {
		return '';
	}

	$settings = ThemeSettings::get();
	$families = array();

	foreach ( array( 'headings', 'body', 'nav', 'buttons', 'hero', 'accents' ) as $area ) {
		$override = $settings['font_overrides'][ $area ]['fontId'] ?? '';
		if ( $override ) {
			$families[] = $override;
		}
	}
	$families[] = $settings['font_pair_id'];

	$names = array();
	foreach ( array_unique( $families ) as $pair_id ) {
		$pair = Fonts::by_id( (string) $pair_id );
		if ( ! $pair ) {
			continue;
		}
		foreach ( array( $pair['display'], $pair['body'] ) as $stack ) {
			if ( preg_match( '/"([^"]+)"/', $stack, $m ) ) {
				$names[] = $m[1];
			}
		}
	}

	// No early return on an empty pairing: a custom wordmark face may still
	// need requesting even when the pair itself resolves to nothing.
	$names = array_unique( array_filter( $names ) );

	$parts = array();
	foreach ( $names as $name ) {
		$parts[] = 'family=' . rawurlencode( $name ) . ':wght@400;500;600;700';
	}

	// The wordmark face, when it is not already one of the pairing's two.
	// Its weight is requested explicitly: the admin can pick 100 or 900,
	// and asking only for 400-700 would silently render a synthesised face.
	$logo_family = LogoFonts::google_family( $settings );
	if ( '' !== $logo_family && ! in_array( $logo_family, $names, true ) ) {
		$weight  = (int) $settings['logo_font_weight'];
		$weights = array_unique( array( 400, 600, 700, $weight ) );
		sort( $weights );
		$parts[] = 'family=' . rawurlencode( $logo_family ) . ':wght@' . implode( ';', $weights );
	}

	if ( ! $parts ) {
		return '';
	}

	return 'https://fonts.googleapis.com/css2?' . implode( '&', $parts ) . '&display=swap';
}

/**
 * The admin's own webfont stylesheet for the logo wordmark, if any.
 */
function mk_theme_logo_font_url(): string {
	if ( ! mk_theme_plugin_active() ) {
		return '';
	}

	$settings = ThemeSettings::get();

	if ( LogoFonts::CUSTOM !== ( $settings['logo_font_id'] ?? '' ) ) {
		return '';
	}

	return (string) ( $settings['logo_font_url'] ?? '' );
}

/**
 * Theme-vars block, injected inline in <head> so there is no second
 * request and no flash of unstyled theme (§10).
 *
 * Priority 20 is load-bearing: WordPress prints enqueued stylesheets from
 * wp_print_styles on wp_head at priority 8, and tokens.css declares the
 * same `:root` custom properties as fallbacks. Emitting this block any
 * earlier than 8 puts it *before* tokens.css in the document, and since
 * both selectors are plain `:root` (identical specificity) the later rule
 * wins — so every admin-chosen accent, font, radius and background was
 * being silently overridden by the static fallback. Must stay > 8.
 */
add_action(
	'wp_head',
	static function (): void {
		if ( ! mk_theme_plugin_active() ) {
			return;
		}
		echo '<style id="mk-theme-vars">' . "\n" . ThemeVarsBuilder::build() . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- generated CSS, values validated against the registry.
	},
	20
);

/**
 * Favicon with the §3.5 fallback chain: favicon → light logo → dark logo →
 * built-in mark.
 */
add_action(
	'wp_head',
	static function (): void {
		if ( class_exists( Branding::class ) ) {
			Branding::render_favicon_tags();
		}
	},
	2
);

/**
 * Pre-paint mode script: sets data-theme on <html> before first paint so
 * the visitor's stored light/dark choice never flashes (§3.5, §10).
 */
add_action(
	'wp_head',
	static function (): void {
		$mode = mk_theme_plugin_active() ? ThemeSettings::get()['mode'] : 'system';
		?>
		<script>
		(function () {
			try {
				var stored = localStorage.getItem('mk-theme') || (document.cookie.match(/(?:^|; )mk_theme=([^;]+)/) || [])[1];
				var mode = stored || <?php echo wp_json_encode( $mode ); ?>;
				var resolved = mode === 'system'
					? (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')
					: mode;
				document.documentElement.setAttribute('data-theme', resolved);
			} catch (e) {
				document.documentElement.setAttribute('data-theme', 'light');
			}
		})();
		</script>
		<?php
	},
	0
);

/**
 * Adds data-* attributes on <html> for every setting that drives behaviour
 * rather than a single CSS variable (§11.3).
 */
add_filter(
	'language_attributes',
	static function ( string $output ): string {
		if ( ! mk_theme_plugin_active() ) {
			return $output;
		}
		foreach ( ThemeVarsBuilder::data_attrs_for( ThemeSettings::get() ) as $attr => $value ) {
			$output .= sprintf( ' %s="%s"', esc_attr( $attr ), esc_attr( $value ) );
		}
		return $output;
	}
);

/**
 * 404 the blog routes entirely when the blog is disabled (§3.4) — hiding
 * the nav item alone would leave the URLs publicly reachable.
 */
add_action(
	'template_redirect',
	static function (): void {
		if ( mk_blog_enabled() ) {
			return;
		}

		// Never 404 the front page. Until a static front page is assigned
		// (a fresh install, or before the seeder runs), the site's homepage
		// IS the blog index — so is_home() is true there, and without this
		// guard disabling the blog would 404 the entire site.
		if ( is_front_page() ) {
			return;
		}

		if ( is_home() || is_singular( 'post' ) || is_category() || is_tag() || is_date() || is_author() ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
		}
	}
);

/**
 * Ordered queries for the public archives, so the admin's sort order is
 * respected without the theme building its own WP_Query.
 */
add_action(
	'pre_get_posts',
	static function ( WP_Query $query ): void {
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}

		if ( $query->is_post_type_archive( 'mk_project' ) || $query->is_tax( 'mk_project_category' ) ) {
			$query->set(
				'orderby',
				array(
					'menu_order' => 'ASC',
					'date'       => 'DESC',
				)
			);
		}
	}
);

/**
 * Accessible, predictable excerpt behaviour.
 */
add_filter( 'excerpt_more', static fn() => '…' );
add_filter( 'excerpt_length', static fn() => 28, 999 );

if ( ! function_exists( 'mk_client_initials' ) ) {
	/**
	 * Up to two uppercase initials from a client name, for the colour-mark
	 * placeholder the client-logo wall shows when no logo has been
	 * uploaded (reference: sections.tsx ClientLetterMark).
	 *
	 * @param string $name Client display name.
	 * @return string
	 */
	function mk_client_initials( string $name ): string {
		$words  = preg_split( '/\s+/', trim( $name ) );
		$first  = $words[0][0] ?? '';
		$second = $words[1][0] ?? '';
		return strtoupper( $first . $second );
	}
}

if ( ! function_exists( 'mk_client_mark_color' ) ) {
	/**
	 * A stable colour derived from a client's name, so the same client
	 * always gets the same placeholder mark colour across page loads.
	 *
	 * @param string $name Client display name.
	 * @return string CSS `hsl()` colour value.
	 */
	function mk_client_mark_color( string $name ): string {
		$hues = array( 162, 200, 20, 260, 320, 40 );
		$hue  = $hues[ abs( crc32( $name ) ) % count( $hues ) ];
		return "hsl({$hue} 45% 38%)";
	}
}

/**
 * Whether the footer currently rendering carries the newsletter form.
 *
 * Used to keep the subscribe script off every page that cannot show the
 * form at all (GR-06).
 *
 * @return bool
 */
function mk_theme_has_subscribe_form(): bool {
	if ( ! function_exists( 'mk_footer_settings' ) ) {
		return false;
	}

	$footer = mk_footer_settings();

	return 'modern' === $footer['style'] && 'newsletter' === $footer['col4']['type'];
}

/**
 * Whether a Projects section on this request is set to the Gallery layout.
 *
 * The lightbox is the gallery's only consumer outside single templates, so
 * this keeps it off every page that cannot open one (GR-06).
 *
 * @return bool
 */
function mk_theme_has_gallery_section(): bool {
	if ( ! is_front_page() || ! function_exists( 'mk_setting' ) ) {
		return false;
	}

	return 'gallery' === mk_setting( 'projects_layout', 'showcase' )
		&& mk_theme_section_type_enabled( 'projects' );
}

/**
 * Whether any instance of a homepage section type is switched on.
 *
 * @param string $type Section type.
 * @return bool
 */
function mk_theme_section_type_enabled( string $type ): bool {
	return ! class_exists( \Maapkathi\Core\Sections\SectionLayout::class ) || \Maapkathi\Core\Sections\SectionLayout::is_type_enabled( $type );
}

/**
 * Whether the featured-work section on this request renders as the
 * horizontal showcase rail.
 *
 * Gates the rail's arrow script, which is useless on any other layout.
 *
 * @return bool
 */
function mk_theme_has_showcase_rail(): bool {
	if ( ! is_front_page() || ! function_exists( 'mk_setting' ) ) {
		return false;
	}

	return 'showcase' === mk_setting( 'projects_layout', 'showcase' )
		&& mk_theme_section_type_enabled( 'projects' );
}

/**
 * Whether the reels section renders on this request: the front page, with
 * a switched-on reels section in the layout and at least one playable reel.
 *
 * @return bool
 */
function mk_theme_has_reels_section(): bool {
	if ( ! is_front_page() || ! function_exists( 'mk_section_layout' ) || ! function_exists( 'mk_content' ) ) {
		return false;
	}

	foreach ( mk_section_layout() as $row ) {
		if ( 'reels' === $row['type'] && ! empty( $row['enabled'] ) ) {
			return (bool) mk_content( 'reels' );
		}
	}

	return false;
}

/**
 * Whether the partner band on this request is the auto-scrolling variant.
 *
 * @return bool
 */
function mk_theme_has_partner_marquee(): bool {
	if ( ! function_exists( 'mk_setting' ) || ! function_exists( 'mk_content' ) ) {
		return false;
	}

	if ( ! mk_theme_section_type_enabled( 'partners' ) || 'marquee' !== mk_setting( 'partners_layout', 'marquee' ) ) {
		return false;
	}

	return (bool) mk_content( 'partners' );
}

/*
 * Marks the body with the chosen site style, which is what every rule in
 * assets/css/luxe.css is scoped to.
 */
add_filter(
	'body_class',
	static function ( array $classes ): array {
		if ( function_exists( 'mk_site_style' ) ) {
			$classes[] = 'mk-style-' . mk_site_style();
		}
		return $classes;
	}
);

/**
 * Third-party scripts that wait until the visitor does something.
 *
 * Google's tag (Site Kit, about 550KB of JavaScript) and Hostinger's Reach
 * widget used to run while the homepage was still loading, and on a phone
 * they were most of the time the page could not respond to a tap, the
 * main reason its speed score was near zero. They now start at the
 * visitor's first scroll, tap, click or key press, or after a few seconds
 * at the latest, so analytics still records every visit. The site's own
 * scripts are not affected.
 *
 * @param string $tag    The <script> tag.
 * @param string $handle Script handle.
 * @param string $src    Script URL.
 * @return string
 */
function mk_theme_delay_third_party( string $tag, string $handle, string $src ): string {
	unset( $handle );
	if ( is_admin() || ! preg_match( '#^https?://(www\.googletagmanager\.com/gtag/js|cdn-reach\.hostinger\.com/)#i', $src ) ) {
		return $tag;
	}

	// Rewrites a tag WordPress already built from an enqueued script; nothing new is printed here.
	return (string) preg_replace( '#<script\b([^>]*?)\ssrc=#i', '<script type="text/mk-delayed"$1 data-mk-src=', $tag, 1 ); // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript
}
add_filter( 'script_loader_tag', 'mk_theme_delay_third_party', 20, 3 );

add_action(
	'wp_enqueue_scripts',
	static function (): void {
		wp_enqueue_script( 'maapkathi-delayed-scripts', mk_asset_url( '/assets/js/delayed-scripts.js' ), array(), mk_asset_version( '/assets/js/delayed-scripts.js' ), true );
	}
);

if ( ! function_exists( 'mk_theme_nav_icon' ) ) {
	/**
	 * A small line icon for a menu page, picked from its label or address
	 * (the phone's bottom bar and the slide-in menu).
	 *
	 * @param string $label Page label.
	 * @param string $href  Page address.
	 * @return string SVG markup (fixed, safe).
	 */
	function mk_theme_nav_icon( string $label, string $href ): string {
		$text = strtolower( trim( $label . ' ' . $href ) );

		// Each entry: words that pick it (a regular expression), then the icon.
		$paths = array(
			array( '^home$|^হোম$', '<path d="M4 11.5 12 5l8 6.5"/><path d="M6.5 10v9.5h11V10"/><path d="M10 19.5v-5h4v5"/>' ),
			array( 'work|project|portfolio|gallery|কাজ|প্রজেক্ট', '<rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/>' ),
			array( 'service|সেবা|সার্ভিস', '<path d="M12 3l2.2 5.3 5.8.5-4.4 3.8 1.3 5.6L12 15.3 7.1 18.2l1.3-5.6L4 8.8l5.8-.5z"/>' ),
			array( 'contact|যোগাযোগ|কন্টাক্ট', '<path d="M4 5.5h16v10H9l-5 4z"/>' ),
			array( 'team|people|টিম', '<circle cx="9" cy="8.5" r="3"/><path d="M3.5 19c.6-3 2.8-4.5 5.5-4.5s4.9 1.5 5.5 4.5"/><circle cx="17" cy="9.5" r="2.3"/><path d="M16.5 14.6c2 .2 3.5 1.6 4 4"/>' ),
			array( 'about|story|আমাদের|সম্পর্কে', '<circle cx="12" cy="12" r="8.5"/><path d="M12 11v5.5M12 7.6v.1"/>' ),
			array( 'blog|news|journal|article|ব্লগ', '<path d="M6 3.5h9l3 3v14H6z"/><path d="M9 10h6M9 13.5h6M9 17h4"/>' ),
			array( 'shop|store|product|দোকান', '<path d="M5 8h14l-1.2 12H6.2z"/><path d="M9 8V6.5a3 3 0 0 1 6 0V8"/>' ),
		);

		$path = '<circle cx="12" cy="12" r="3.5"/>';
		foreach ( $paths as $entry ) {
			if ( preg_match( '/' . $entry[0] . '/u', $text ) ) {
				$path = $entry[1];
				break;
			}
		}

		return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $path . '</svg>';
	}
}
