<?php
/**
 * "Our Partners" logo band (FR-10).
 *
 * Sits directly above the footer, on the page background, which is what
 * separates the last section from the footer when both are accent-tinted.
 * Its logos come from partners, clients, or both, whichever the admin
 * chose. Renders nothing at all when no logos are configured — no empty
 * band, no heading floating over nothing (FR-10.9).
 *
 * @package maapkathi-theme
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The band sits above the footer on every page, outside the homepage
// loop, so it follows the Partners switch on the Homepage screen itself.
$mk_partners_source = (string) mk_setting( 'partners_source', 'partners' );
$mk_partners_on     = ! class_exists( '\\Maapkathi\\Core\\Sections\\SectionLayout' ) || \Maapkathi\Core\Sections\SectionLayout::is_type_enabled( 'partners' );
$mk_partners        = $mk_partners_on ? mk_content( 'logo_wall', $mk_partners_source ) : array();

if ( ! $mk_partners ) {
	return;
}

$mk_partners_layout  = (string) mk_setting( 'partners_layout', 'marquee' );
$mk_partners_per_row = (int) mk_setting( 'partners_per_row', 5 );
$mk_partners_logo_h  = (int) mk_setting( 'partners_max_logo_h', 48 );
$mk_partners_grey    = (bool) mk_setting( 'partners_greyscale', true );
$mk_partners_speed   = (int) mk_setting( 'partners_speed', 40 );
$mk_partners_bg      = (string) mk_setting( 'partners_background', 'none' );
$mk_partners_section = mk_section( 'partners' );

$mk_partner_classes = array( 'mk-section', 'mk-partners' );
if ( 'none' !== $mk_partners_bg ) {
	$mk_partner_classes[] = 'mk-partners--bg-' . $mk_partners_bg;
}
if ( $mk_partners_grey ) {
	$mk_partner_classes[] = 'mk-partners--greyscale';
}

/**
 * Renders one partner tile.
 *
 * A partner without a website renders as a plain image rather than as an
 * empty anchor, which would otherwise be a keyboard tab stop that does
 * nothing (FR-10.8).
 *
 * @param \WP_Post $partner Partner post.
 * @return void
 */
$mk_render_partner = static function ( \WP_Post $partner ): void {
	$name = get_the_title( $partner );
	$url  = mk_meta( $partner->ID, 'mk_website' );
	// The dedicated logo field, falling back to the featured image — the
	// alt text and that fallback are both resolved plugin-side.
	$logo = mk_logo_image( $partner, 'medium', array( 'class' => 'mk-partners__logo' ) );
	?>
	<li class="mk-partners__item">
		<?php if ( $url ) : ?>
			<a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer" title="<?php echo esc_attr( $name ); ?>">
				<?php echo $logo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built by get_the_post_thumbnail(). ?>
			</a>
		<?php else : ?>
			<?php echo $logo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built by get_the_post_thumbnail(). ?>
		<?php endif; ?>
	</li>
	<?php
};
?>
<section
	id="<?php echo esc_attr( $mk_partners_section['anchor'] ); ?>"
	class="<?php echo esc_attr( implode( ' ', $mk_partner_classes ) ); ?>"
	style="--mk-partners-logo-h: <?php echo esc_attr( (string) $mk_partners_logo_h ); ?>px; --mk-partners-per-row: <?php echo esc_attr( (string) $mk_partners_per_row ); ?>; --mk-partners-speed: <?php echo esc_attr( (string) $mk_partners_speed ); ?>s;"
	data-scroll-reveal
>
	<div class="mk-container">
		<?php mk_the_section_heading( 'partners' ); ?>

		<?php if ( 'marquee' === $mk_partners_layout ) : ?>
			<?php
			// The track holds the list twice so the animation can translate
			// exactly one copy's width and loop with no visible jump. The
			// duplicate is hidden from assistive tech so the logos are not
			// announced a second time.
			?>
			<div class="mk-partners__marquee" data-mk-marquee>
				<ul class="mk-partners__track">
					<?php foreach ( $mk_partners as $mk_partner ) : ?>
						<?php $mk_render_partner( $mk_partner ); ?>
					<?php endforeach; ?>
				</ul>
				<ul class="mk-partners__track" aria-hidden="true">
					<?php foreach ( $mk_partners as $mk_partner ) : ?>
						<?php $mk_render_partner( $mk_partner ); ?>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php else : ?>
			<ul class="mk-partners__grid">
				<?php foreach ( $mk_partners as $mk_partner ) : ?>
					<?php $mk_render_partner( $mk_partner ); ?>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
</section>
