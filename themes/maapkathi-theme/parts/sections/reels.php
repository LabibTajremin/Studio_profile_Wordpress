<?php
/**
 * Homepage section: reels.
 *
 * A cover-flow carousel of short videos from Facebook, Instagram, TikTok,
 * YouTube or Vimeo. Each card shows its cover, and the centre card plays
 * its video silently inside the card (unless switched off); tapping the
 * centre card plays the video with sound in a dialog, tapping a side card brings it to the
 * centre. Without JavaScript the cards are a plain horizontally scrolling
 * row, and each card links straight to the video on its platform.
 *
 * Rendered once per instance by front-page.php, which passes the
 * instance's id, so every DOM id is derived from $mk_id.
 *
 * @package maapkathi-theme
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Variables supplied by front-page.php.
 *
 * @var string $mk_id Section instance id.
 */
$mk_reels = mk_content( 'reels' );

if ( ! $mk_reels || ! class_exists( '\\Maapkathi\\Core\\Video\\ReelEmbed' ) ) {
	return;
}

$mk_reels_dom   = 'mk-reels-' . sanitize_html_class( $mk_id );
$mk_reels_note  = function_exists( 'mk_text' ) ? mk_text( 'home_reels_footnote' ) : '';
$mk_reels_total = count( $mk_reels );
$mk_reels_label = mk_section( $mk_id )['title'];
// On unless switched off on the Homepage screen (Reels → Edit text and options).
$mk_reels_auto = (bool) mk_setting( 'reels_autoplay', true );
?>
<section id="<?php echo esc_attr( mk_section_anchor( $mk_id ) ); ?>" class="mk-section mk-reels-section" data-scroll-reveal>
	<div class="mk-container">
		<?php mk_the_section_heading( $mk_id ); ?>

		<div class="mk-reels" id="<?php echo esc_attr( $mk_reels_dom ); ?>" data-mk-reels data-autoplay="<?php echo $mk_reels_auto ? '1' : '0'; ?>" aria-roledescription="<?php esc_attr_e( 'carousel', 'maapkathi' ); ?>" aria-label="<?php echo esc_attr( '' !== trim( $mk_reels_label ) ? $mk_reels_label : __( 'Reels', 'maapkathi' ) ); ?>" tabindex="-1">
			<ul class="mk-reels__track">
				<?php foreach ( $mk_reels as $mk_reel_index => $mk_reel ) : ?>
					<?php
					$mk_reel_link   = mk_meta( $mk_reel->ID, 'mk_reel_url' );
					$mk_reel_parsed = \Maapkathi\Core\Video\ReelEmbed::parse( $mk_reel_link );
					if ( null === $mk_reel_parsed ) {
						continue;
					}
					$mk_reel_title    = get_the_title( $mk_reel );
					$mk_reel_category = mk_meta( $mk_reel->ID, 'mk_reel_category' );
					$mk_reel_price    = mk_meta( $mk_reel->ID, 'mk_reel_price' );
					$mk_reel_duration = mk_meta( $mk_reel->ID, 'mk_reel_duration' );
					$mk_reel_cta_url  = mk_meta( $mk_reel->ID, 'mk_reel_cta_url' );
					$mk_reel_cta      = mk_meta( $mk_reel->ID, 'mk_reel_cta_label', __( 'Shop', 'maapkathi' ) );
					$mk_reel_platform = \Maapkathi\Core\Video\ReelEmbed::platform_label( $mk_reel_parsed['platform'] );
					$mk_reel_cover    = get_the_post_thumbnail(
						$mk_reel,
						'medium_large',
						array(
							'class'    => 'mk-reel__cover',
							'alt'      => '',
							'loading'  => 'lazy',
							'decoding' => 'async',
						)
					);
					?>
					<li class="mk-reels__item" data-embed="<?php echo esc_url( $mk_reel_parsed['embed'] ); ?>" data-preview="<?php echo esc_url( \Maapkathi\Core\Video\ReelEmbed::preview_url( $mk_reel_parsed ) ); ?>" data-platform="<?php echo esc_attr( $mk_reel_parsed['platform'] ); ?>" data-platform-label="<?php echo esc_attr( $mk_reel_platform ); ?>" aria-roledescription="<?php esc_attr_e( 'slide', 'maapkathi' ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: 1: position, 2: total. */ __( '%1$d of %2$d', 'maapkathi' ), $mk_reel_index + 1, $mk_reels_total ) ); ?>">
						<article class="mk-reel">
							<?php if ( $mk_reel_cover ) : ?>
								<?php echo $mk_reel_cover; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core-generated <img>. ?>
							<?php elseif ( '' !== $mk_reel_parsed['thumb'] ) : ?>
								<?php // No cover saved yet (the fetch at save time failed): the platform's own still. ?>
								<img class="mk-reel__cover" src="<?php echo esc_url( $mk_reel_parsed['thumb'] ); ?>" alt="" loading="lazy" decoding="async" />
							<?php else : ?>
								<span class="mk-reel__cover mk-reel__cover--empty" aria-hidden="true">
									<span class="mk-reel__platform"><?php echo esc_html( $mk_reel_platform ); ?></span>
								</span>
							<?php endif; ?>

							<a class="mk-reel__play" href="<?php echo esc_url( $mk_reel_link ); ?>" target="_blank" rel="noopener noreferrer">
								<span class="screen-reader-text">
									<?php
									echo esc_html(
										sprintf(
											/* translators: 1: video title, 2: platform name. */
											__( 'Play %1$s (%2$s video)', 'maapkathi' ),
											$mk_reel_title,
											$mk_reel_platform
										)
									);
									?>
								</span>
							</a>

							<span class="mk-reel__chip" aria-hidden="true">
								<svg viewBox="0 0 24 24" focusable="false"><path d="M8 5.5v13l10.5-6.5z" /></svg>
								<?php echo esc_html( '' !== $mk_reel_duration ? $mk_reel_duration : $mk_reel_platform ); ?>
							</span>

							<div class="mk-reel__info">
								<?php if ( '' !== $mk_reel_category ) : ?>
									<span class="mk-reel__eyebrow"><?php echo esc_html( $mk_reel_category ); ?></span>
								<?php endif; ?>
								<h3 class="mk-reel__title"><?php echo esc_html( $mk_reel_title ); ?></h3>
								<?php if ( '' !== $mk_reel_price || '' !== $mk_reel_cta_url ) : ?>
									<div class="mk-reel__row">
										<?php if ( '' !== $mk_reel_price ) : ?>
											<span class="mk-reel__price"><?php echo esc_html( $mk_reel_price ); ?></span>
										<?php endif; ?>
										<?php if ( '' !== $mk_reel_cta_url ) : ?>
											<a class="mk-reel__cta" href="<?php echo esc_url( $mk_reel_cta_url ); ?>">
												<?php echo esc_html( $mk_reel_cta ); ?>
												<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6" /></svg>
											</a>
										<?php endif; ?>
									</div>
								<?php endif; ?>
							</div>
						</article>
					</li>
				<?php endforeach; ?>
			</ul>

			<?php // Created as hidden markup; reels.js reveals it, so a page without the script has no dead buttons. ?>
			<div class="mk-reels__controls" hidden>
				<button type="button" class="mk-reels__btn" data-reels-prev aria-label="<?php esc_attr_e( 'Previous reel', 'maapkathi' ); ?>">
					<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M15 5 8 12l7 7" /></svg>
				</button>
				<div class="mk-reels__dots" data-reels-dots></div>
				<button type="button" class="mk-reels__btn mk-reels__btn--toggle" data-reels-toggle aria-label="<?php esc_attr_e( 'Pause', 'maapkathi' ); ?>" data-label-pause="<?php esc_attr_e( 'Pause', 'maapkathi' ); ?>" data-label-play="<?php esc_attr_e( 'Play', 'maapkathi' ); ?>">
					<svg class="mk-reels__icon-pause" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M9 6v12M15 6v12" /></svg>
					<svg class="mk-reels__icon-play" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M8 5.5v13l10.5-6.5z" /></svg>
				</button>
				<button type="button" class="mk-reels__btn" data-reels-next aria-label="<?php esc_attr_e( 'Next reel', 'maapkathi' ); ?>">
					<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M9 5l7 7-7 7" /></svg>
				</button>
			</div>

			<dialog class="mk-reels__dialog" aria-label="<?php esc_attr_e( 'Video player', 'maapkathi' ); ?>">
				<button type="button" class="mk-reels__close" data-reels-close aria-label="<?php esc_attr_e( 'Close video', 'maapkathi' ); ?>">
					<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18" /></svg>
				</button>
				<div class="mk-reels__frame" data-reels-frame></div>
				<?php // Filled in by reels.js with the open reel's own link; always a new tab, so the site stays open. ?>
				<a class="mk-reels__external" data-reels-external href="#" target="_blank" rel="noopener noreferrer" data-label="<?php /* translators: %s: platform name, e.g. Facebook. */ esc_attr_e( 'Watch more on %s', 'maapkathi' ); ?>">
					<span data-reels-external-text></span>
					<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M14 5h5v5M19 5l-8 8M18 14v5H5V6h5" /></svg>
				</a>
			</dialog>
		</div>

		<?php if ( '' !== trim( $mk_reels_note ) ) : ?>
			<p class="mk-reels__note"><?php echo esc_html( $mk_reels_note ); ?></p>
		<?php endif; ?>
	</div>
</section>
