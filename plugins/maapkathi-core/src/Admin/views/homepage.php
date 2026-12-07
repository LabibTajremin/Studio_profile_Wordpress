<?php
/**
 * Homepage screen markup: one row per section, with its position, its
 * on/off switch, all of its wording and a link to its items.
 *
 * @package Maapkathi\Core
 */

declare( strict_types = 1 );

use Maapkathi\Core\Admin\Screens\HomepageScreen;
use Maapkathi\Core\Sections\SectionLayout;
use Maapkathi\Core\Sections\SectionRegistry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * View variables provided by HomepageScreen::render().
 *
 * @var array<int,array{id:string,type:string,enabled:bool}>                                                       $layout
 * @var array<string,array{label:string,anchor:string,text_key:string,page:string,core:bool,subtitle_key?:string}> $registry
 * @var array<string,array{type:string,title:string,subtitle:string,eyebrow:string,show_title:bool,anchor:string}> $state
 * @var array<string,mixed>                                                                                        $text
 * @var array<string,string>                                                                                       $labels
 * @var string[]                                                                                                   $orphans
 * @var string                                                                                                     $notice
 * @var array<string,string>                                                                                       $field_errors
 */
$mk_repeatable = SectionLayout::repeatable_types();
$mk_extras     = HomepageScreen::extra_text_keys();
$mk_site       = get_option( 'mk_site_settings', array() );
$mk_reel_auto  = ! is_array( $mk_site ) || ! isset( $mk_site['reels_autoplay'] ) || (bool) $mk_site['reels_autoplay'];
$mk_text_value = static function ( string $key ) use ( $text ): string {
	return is_string( $text[ $key ] ?? null ) ? (string) $text[ $key ] : '';
};
$mk_number     = 0;
?>
<div class="wrap mk-admin mk-home">
	<h1><?php esc_html_e( 'Homepage', 'maapkathi' ); ?></h1>
	<p class="mk-admin-intro"><?php esc_html_e( 'Everything about your homepage sections, in one place. Each row is one section, top to bottom in the order visitors see them. Change its number (or drag the handle) to move it, switch it on or off, open "Edit text" to change its wording, and use the items link to add or edit what it shows. One Save stores everything.', 'maapkathi' ); ?></p>

	<?php if ( $notice ) : ?>
		<div class="notice <?php echo $field_errors ? 'notice-warning' : 'notice-success'; ?>">
			<p><?php echo esc_html( $notice ); ?> <a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank"><?php esc_html_e( 'View site ↗', 'maapkathi' ); ?></a></p>
		</div>
	<?php endif; ?>

	<?php if ( $orphans ) : ?>
		<div class="notice notice-warning">
			<p>
				<strong><?php esc_html_e( 'Some menu links point at sections that are no longer on the page.', 'maapkathi' ); ?></strong>
				<?php esc_html_e( 'They still work — they just take visitors to the top of the page. You may want to update or remove them:', 'maapkathi' ); ?>
				<?php echo esc_html( implode( ', ', $orphans ) ); ?>
			</p>
		</div>
	<?php endif; ?>

	<form method="post" id="mk-home-form">
		<?php wp_nonce_field( 'mk_save_homepage', 'mk_homepage_nonce' ); ?>

		<div class="mk-home__head" aria-hidden="true">
			<span><?php esc_html_e( 'Order', 'maapkathi' ); ?></span>
			<span><?php esc_html_e( 'Section', 'maapkathi' ); ?></span>
			<span><?php esc_html_e( 'Shown', 'maapkathi' ); ?></span>
		</div>

		<ol class="mk-home__list" id="mk-home-rows">
			<?php foreach ( $layout as $mk_row ) : ?>
				<?php
				$mk_id      = $mk_row['id'];
				$mk_type    = $mk_row['type'];
				$mk_section = $registry[ $mk_type ] ?? null;
				if ( null === $mk_section ) {
					continue;
				}
				$mk_is_hero  = 'hero' === $mk_type;
				$mk_original = $mk_id === $mk_type;
				$mk_st       = $state[ $mk_id ] ?? SectionRegistry::for_section( $mk_id );
				$mk_link     = HomepageScreen::content_link( $mk_type );
				$mk_field    = 'mk_sections[' . $mk_id . ']';
				$mk_dom      = 'mk-home-' . sanitize_html_class( $mk_id );

				// The heading as visitors see it: an original reads Site
				// Text, a copy its own title.
				$mk_heading = $mk_original && '' !== $mk_section['text_key']
					? $mk_text_value( $mk_section['text_key'] )
					: $mk_st['title'];
				$mk_sub_key = $mk_original ? (string) ( $mk_section['subtitle_key'] ?? '' ) : '';
				$mk_sub     = '' !== $mk_sub_key && '' === $mk_st['subtitle'] ? $mk_text_value( $mk_sub_key ) : $mk_st['subtitle'];
				$mk_preview = '' !== trim( $mk_heading ) ? $mk_heading : ( $mk_original && '' !== $mk_section['text_key'] ? mk_text( $mk_section['text_key'] ) : '' );
				++$mk_number;
				?>
				<li class="mk-home__row<?php echo $mk_row['enabled'] ? '' : ' is-off'; ?>" id="<?php echo esc_attr( $mk_dom ); ?>" data-id="<?php echo esc_attr( $mk_id ); ?>" data-type="<?php echo esc_attr( $mk_type ); ?>">
					<div class="mk-home__bar">
						<span class="mk-home__handle" aria-hidden="true" title="<?php esc_attr_e( 'Drag to move', 'maapkathi' ); ?>">⋮⋮</span>

						<input type="hidden" name="mk_section_type[<?php echo esc_attr( $mk_id ); ?>]" value="<?php echo esc_attr( $mk_type ); ?>" />
						<label class="screen-reader-text" for="<?php echo esc_attr( $mk_dom ); ?>-order">
							<?php
							/* translators: %s: section name. */
							printf( esc_html__( 'Position of %s', 'maapkathi' ), esc_html( $mk_section['label'] ) );
							?>
						</label>
						<?php if ( $mk_is_hero ) : ?>
							<span class="mk-home__order mk-home__order--fixed" title="<?php esc_attr_e( 'The hero is always at the top.', 'maapkathi' ); ?>">1</span>
						<?php else : ?>
							<input type="number" min="1" max="999" step="1" class="mk-home__order"
								id="<?php echo esc_attr( $mk_dom ); ?>-order"
								name="mk_section_order[<?php echo esc_attr( $mk_id ); ?>]"
								value="<?php echo esc_attr( (string) $mk_number ); ?>" />
						<?php endif; ?>

						<div class="mk-home__name">
							<strong><?php echo esc_html( $mk_section['label'] ); ?></strong>
							<?php if ( ! $mk_original ) : ?>
								<span class="mk-sections__badge"><?php esc_html_e( 'copy', 'maapkathi' ); ?></span>
							<?php endif; ?>
							<?php if ( '' !== trim( $mk_preview ) && ! $mk_is_hero ) : ?>
								<span class="mk-home__preview">“<?php echo esc_html( wp_trim_words( $mk_preview, 10 ) ); ?>”</span>
							<?php endif; ?>
							<?php if ( $mk_is_hero ) : ?>
								<span class="mk-home__preview"><?php esc_html_e( 'Always at the top', 'maapkathi' ); ?></span>
							<?php endif; ?>
						</div>

						<?php if ( $mk_is_hero ) : ?>
							<?php // The theme always renders the hero, so it has no switch. ?>
							<input type="hidden" name="mk_section_enabled[<?php echo esc_attr( $mk_id ); ?>]" value="1" />
							<span class="mk-home__always"><?php esc_html_e( 'Always on', 'maapkathi' ); ?></span>
						<?php else : ?>
						<label class="mk-home__switch">
							<input type="hidden" name="mk_section_enabled[<?php echo esc_attr( $mk_id ); ?>]" value="0" />
							<input type="checkbox" class="mk-home__enabled" name="mk_section_enabled[<?php echo esc_attr( $mk_id ); ?>]" value="1" <?php checked( $mk_row['enabled'] ); ?> />
							<span class="mk-home__switch-ui" aria-hidden="true"></span>
							<span class="screen-reader-text">
								<?php
								/* translators: %s: section name. */
								printf( esc_html__( 'Show %s', 'maapkathi' ), esc_html( $mk_section['label'] ) );
								?>
							</span>
						</label>
						<?php endif; ?>
					</div>

					<div class="mk-home__links">
						<?php if ( $mk_link ) : ?>
							<a href="<?php echo esc_url( $mk_link['url'] ); ?>">
								<?php
								if ( $mk_is_hero ) {
									/* translators: %d: number of hero slides. */
									printf( esc_html( _n( 'Edit hero slides (%d)', 'Edit hero slides (%d)', $mk_link['count'], 'maapkathi' ) ), (int) $mk_link['count'] );
								} else {
									/* translators: 1: section name, 2: number of published items. */
									printf( esc_html__( 'Edit %1$s items (%2$d)', 'maapkathi' ), esc_html( $mk_section['label'] ), (int) $mk_link['count'] );
								}
								?>
							</a>
							<?php if ( 0 === $mk_link['count'] && ! $mk_is_hero ) : ?>
								<span class="mk-home__warn"><?php esc_html_e( 'Nothing to show yet — this section stays hidden until it has at least one item.', 'maapkathi' ); ?></span>
							<?php endif; ?>
						<?php endif; ?>
						<?php if ( in_array( $mk_type, $mk_repeatable, true ) ) : ?>
							<button type="button" class="button-link mk-home__duplicate"><?php esc_html_e( 'Duplicate', 'maapkathi' ); ?></button>
						<?php endif; ?>
						<?php if ( SectionLayout::is_deletable( $mk_id, $layout ) ) : ?>
							<button type="button" class="button-link delete mk-home__delete"><?php esc_html_e( 'Delete', 'maapkathi' ); ?></button>
						<?php endif; ?>
					</div>

					<?php if ( ! $mk_is_hero ) : ?>
						<details class="mk-home__text"<?php echo isset( $field_errors[ $mk_id ] ) ? ' open' : ''; ?>>
							<summary><?php echo esc_html( 'reels' === $mk_type && $mk_original ? __( 'Edit text and video autoplay', 'maapkathi' ) : __( 'Edit text', 'maapkathi' ) ); ?></summary>
							<div class="mk-home__fields">
								<?php if ( 'tagline' === $mk_type ) : ?>
									<p>
										<label for="<?php echo esc_attr( $mk_dom ); ?>-title"><?php esc_html_e( 'Text', 'maapkathi' ); ?></label>
										<textarea class="large-text" rows="2" id="<?php echo esc_attr( $mk_dom ); ?>-title" name="<?php echo esc_attr( $mk_field ); ?>[title]"><?php echo esc_textarea( $mk_heading ); ?></textarea>
									</p>
								<?php else : ?>
									<p>
										<label for="<?php echo esc_attr( $mk_dom ); ?>-eyebrow"><?php esc_html_e( 'Small label above the heading', 'maapkathi' ); ?></label>
										<input type="text" class="regular-text" id="<?php echo esc_attr( $mk_dom ); ?>-eyebrow" name="<?php echo esc_attr( $mk_field ); ?>[eyebrow]" value="<?php echo esc_attr( $mk_st['eyebrow'] ); ?>" placeholder="<?php echo esc_attr( SectionRegistry::default_eyebrow( $mk_type ) ); ?>" />
										<span class="description"><?php esc_html_e( 'Shown in the Premium style. Empty uses the grey default; a single "-" hides it.', 'maapkathi' ); ?></span>
									</p>
									<p>
										<label for="<?php echo esc_attr( $mk_dom ); ?>-title"><?php esc_html_e( 'Heading', 'maapkathi' ); ?></label>
										<input type="text" class="large-text" id="<?php echo esc_attr( $mk_dom ); ?>-title" name="<?php echo esc_attr( $mk_field ); ?>[title]" value="<?php echo esc_attr( $mk_heading ); ?>" placeholder="<?php echo esc_attr( '' !== $mk_section['text_key'] ? mk_text( $mk_section['text_key'] ) : '' ); ?>" />
									</p>
									<p>
										<label for="<?php echo esc_attr( $mk_dom ); ?>-subtitle"><?php esc_html_e( 'Line under the heading (optional)', 'maapkathi' ); ?></label>
										<textarea class="large-text" rows="2" id="<?php echo esc_attr( $mk_dom ); ?>-subtitle" name="<?php echo esc_attr( $mk_field ); ?>[subtitle]"><?php echo esc_textarea( $mk_sub ); ?></textarea>
									</p>
								<?php endif; ?>

								<?php foreach ( ( $mk_original ? ( $mk_extras[ $mk_type ] ?? array() ) : array() ) as $mk_key ) : ?>
									<p>
										<label for="<?php echo esc_attr( $mk_dom . '-' . $mk_key ); ?>"><?php echo esc_html( $labels[ $mk_key ] ?? $mk_key ); ?></label>
										<input type="text" class="large-text" id="<?php echo esc_attr( $mk_dom . '-' . $mk_key ); ?>" name="mk_text[<?php echo esc_attr( $mk_key ); ?>]" value="<?php echo esc_attr( $mk_text_value( $mk_key ) ); ?>" />
									</p>
								<?php endforeach; ?>

								<?php if ( 'reels' === $mk_type && $mk_original ) : ?>
									<p>
										<label>
											<input type="hidden" name="mk_reels_autoplay" value="0" />
											<input type="checkbox" name="mk_reels_autoplay" value="1" <?php checked( $mk_reel_auto ); ?> />
											<strong><?php esc_html_e( 'Autoplay videos', 'maapkathi' ); ?></strong>
										</label>
										<span class="description"><?php esc_html_e( 'The reel in the middle plays by itself inside its card, without sound, and the carousel moves to the next one every 12 seconds. Tapping it opens the video with sound. Instagram reels cannot autoplay and show their cover. Off: covers only, and the carousel moves every few seconds.', 'maapkathi' ); ?></span>
									</p>
								<?php endif; ?>

								<p>
									<label>
										<input type="hidden" name="<?php echo esc_attr( $mk_field ); ?>[show_title]" value="0" />
										<input type="checkbox" name="<?php echo esc_attr( $mk_field ); ?>[show_title]" value="1" <?php checked( $mk_st['show_title'] ); ?> />
										<?php esc_html_e( 'Show the heading', 'maapkathi' ); ?>
									</label>
								</p>
								<p>
									<label for="<?php echo esc_attr( $mk_dom ); ?>-anchor"><?php esc_html_e( 'Link name (for menu links, e.g. #reels)', 'maapkathi' ); ?></label>
									<input type="text" id="<?php echo esc_attr( $mk_dom ); ?>-anchor" name="<?php echo esc_attr( $mk_field ); ?>[anchor]" value="<?php echo esc_attr( $mk_st['anchor'] ); ?>" pattern="[a-z0-9\-]+" />
									<?php if ( isset( $field_errors[ $mk_id ] ) ) : ?>
										<span class="mk-field-error"><?php echo esc_html( $field_errors[ $mk_id ] ); ?></span>
									<?php endif; ?>
								</p>
							</div>
						</details>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>

		<div class="mk-home__add">
			<?php
			$mk_addable = array_filter(
				$registry,
				static fn( $mk_candidate, $mk_candidate_id ) =>
					'home' === $mk_candidate['page'] && in_array( $mk_candidate_id, $mk_repeatable, true ),
				ARRAY_FILTER_USE_BOTH
			);
			?>
			<label for="mk-home-add-type"><?php esc_html_e( 'Add another section:', 'maapkathi' ); ?></label>
			<select id="mk-home-add-type">
				<?php foreach ( $mk_addable as $mk_type_id => $mk_type_section ) : ?>
					<option value="<?php echo esc_attr( $mk_type_id ); ?>"><?php echo esc_html( $mk_type_section['label'] ); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="button" class="button" id="mk-home-add"><?php esc_html_e( 'Add', 'maapkathi' ); ?></button>
			<span class="description"><?php esc_html_e( 'A new section starts switched off; save, then open its "Edit text".', 'maapkathi' ); ?></span>
		</div>

		<p class="mk-home__save">
			<?php submit_button( __( 'Save homepage', 'maapkathi' ), 'primary', 'submit', false ); ?>
			<span class="mk-home__status" role="status" aria-live="polite"></span>
		</p>

		<p class="description">
			<?php
			echo wp_kses(
				sprintf(
					/* translators: 1: Appearance link, 2: Page headings link, 3: Site Text link. */
					esc_html__( 'Colours, fonts and animation: %1$s. Headings on the other pages: %2$s. All other wording: %3$s.', 'maapkathi' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=maapkathi-appearance' ) ) . '">' . esc_html__( 'Appearance', 'maapkathi' ) . '</a>',
					'<a href="' . esc_url( admin_url( 'admin.php?page=maapkathi-sections' ) ) . '">' . esc_html__( 'Page headings', 'maapkathi' ) . '</a>',
					'<a href="' . esc_url( admin_url( 'admin.php?page=maapkathi-site-text' ) ) . '">' . esc_html__( 'Site Text', 'maapkathi' ) . '</a>'
				),
				array(
					'a' => array( 'href' => array() ),
				)
			);
			?>
		</p>
	</form>
</div>
