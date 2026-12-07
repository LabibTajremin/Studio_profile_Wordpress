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
		mk_theme_nav_icon( $item['label'], $item['href'] ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG from mk_theme_nav_icon().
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
