<?php
/**
 * Phone navigation: an app-style bar along the bottom of the screen.
 *
 * Two pages on the left, the logo in the middle (it goes home), one page
 * and "Menu" on the right; "Menu" opens the full menu with every page.
 * The pages are the first ones from the site's menu, with "Contact" kept
 * on the bar wherever it sits in the menu. Shown below 900px only; wider
 * screens keep the menu in the header.
 *
 * @package maapkathi-theme
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'mk_tabbar_icon' ) ) {
	/**
	 * A small line icon for a menu page, picked from its label or address.
	 *
	 * @param string $label Page label.
	 * @param string $href  Page address.
	 * @return string SVG markup (fixed, safe).
	 */
	function mk_tabbar_icon( string $label, string $href ): string {
		$text  = strtolower( $label . ' ' . $href );
		// Each entry: words that pick it (a regular expression), then the icon.
		$paths = array(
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

$mk_tab_items = mk_nav_items();
if ( ! $mk_tab_items ) {
	return;
}

// Contact stays on the bar wherever it is in the menu; the two slots on
// the left take the first other pages.
$mk_tab_contact = null;
foreach ( $mk_tab_items as $mk_tab_i => $mk_tab_item ) {
	if ( preg_match( '/contact|যোগাযোগ/iu', $mk_tab_item['label'] . ' ' . $mk_tab_item['href'] ) ) {
		$mk_tab_contact = $mk_tab_item;
		unset( $mk_tab_items[ $mk_tab_i ] );
		break;
	}
}
$mk_tab_items = array_values( $mk_tab_items );
$mk_tab_left  = array_slice( $mk_tab_items, 0, 2 );
$mk_tab_right = $mk_tab_contact ? $mk_tab_contact : ( $mk_tab_items[2] ?? null );

$mk_tab_here = untrailingslashit( (string) wp_parse_url( add_query_arg( array() ), PHP_URL_PATH ) );

$mk_tab_link = static function ( array $item ) use ( $mk_tab_here ): void {
	$current = untrailingslashit( (string) wp_parse_url( $item['href'], PHP_URL_PATH ) ) === $mk_tab_here;
	printf(
		'<a class="mk-tabbar__item" href="%1$s"%2$s>%3$s<span class="mk-tabbar__label">%4$s</span></a>',
		esc_url( $item['href'] ),
		$current ? ' aria-current="page"' : '',
		mk_tabbar_icon( $item['label'], $item['href'] ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG from mk_tabbar_icon().
		esc_html( $item['label'] )
	);
};

$mk_tab_light = mk_logo_light_url();
$mk_tab_dark  = mk_logo_dark_url();
$mk_tab_name  = mk_setting( 'studio_name', get_bloginfo( 'name' ) );
?>
<nav class="mk-tabbar" aria-label="<?php esc_attr_e( 'Quick navigation', 'maapkathi' ); ?>">
	<?php foreach ( $mk_tab_left as $mk_tab_item ) : ?>
		<?php $mk_tab_link( $mk_tab_item ); ?>
	<?php endforeach; ?>

	<a class="mk-tabbar__home" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"<?php echo is_front_page() ? ' aria-current="page"' : ''; ?>>
		<span class="mk-tabbar__logo">
			<?php if ( $mk_tab_light || $mk_tab_dark ) : ?>
				<img class="mk-logo__img--light" src="<?php echo esc_url( $mk_tab_light ? $mk_tab_light : $mk_tab_dark ); ?>"<?php mk_theme_the_logo_attrs( (string) ( $mk_tab_light ? $mk_tab_light : $mk_tab_dark ) ); ?> alt="" loading="lazy" fetchpriority="low" />
				<img class="mk-logo__img--dark" src="<?php echo esc_url( $mk_tab_dark ? $mk_tab_dark : $mk_tab_light ); ?>"<?php mk_theme_the_logo_attrs( (string) ( $mk_tab_dark ? $mk_tab_dark : $mk_tab_light ) ); ?> alt="" loading="lazy" fetchpriority="low" />
			<?php else : ?>
				<img src="<?php echo esc_url( mk_default_mark_url() ); ?>" alt="" loading="lazy" />
			<?php endif; ?>
		</span>
		<span class="screen-reader-text"><?php echo esc_html( sprintf( /* translators: %s: studio name. */ __( '%s — home', 'maapkathi' ), $mk_tab_name ) ); ?></span>
	</a>

	<?php if ( $mk_tab_right ) : ?>
		<?php $mk_tab_link( $mk_tab_right ); ?>
	<?php endif; ?>

	<?php // Opens the full menu; while it is open, the same button closes it ("Close"). ?>
	<button type="button" class="mk-tabbar__item mk-menu-toggle--tab" data-mk-menu-open aria-expanded="false" aria-controls="mk-mobile-menu">
		<svg class="mk-tabbar__icon-open" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
		<svg class="mk-tabbar__icon-close" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18"/></svg>
		<span class="mk-tabbar__label mk-tabbar__label-open"><?php esc_html_e( 'Menu', 'maapkathi' ); ?></span>
		<span class="mk-tabbar__label mk-tabbar__label-close"><?php esc_html_e( 'Close', 'maapkathi' ); ?></span>
	</button>
</nav>
