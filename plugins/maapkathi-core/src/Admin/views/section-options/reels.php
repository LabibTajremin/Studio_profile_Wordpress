<?php
/**
 * Homepage screen: Reels options, shown inside that section's row.
 *
 * Variables supplied by SectionOptions::render().
 *
 * @package Maapkathi\Core
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Site settings and theme settings.
 *
 * @var array<string,mixed> $settings
 * @var array<string,mixed> $theme
 */
?>
<table class="form-table">
	<tr>
		<th><?php esc_html_e( 'Autoplay videos', 'maapkathi' ); ?></th>
		<td>
			<label>
				<input type="hidden" name="reels_autoplay" value="0" />
				<input type="checkbox" name="reels_autoplay" value="1" <?php checked( ! isset( $settings['reels_autoplay'] ) || (bool) $settings['reels_autoplay'] ); ?> />
				<?php esc_html_e( 'On', 'maapkathi' ); ?>
			</label>
			<p class="description"><?php esc_html_e( 'The reel in the middle plays by itself inside its card, without sound, and the carousel moves to the next one every 12 seconds. Tapping it opens the video with sound. Instagram reels cannot autoplay and show their cover. Off: covers only, and the carousel moves every few seconds.', 'maapkathi' ); ?></p>
		</td>
	</tr>
</table>
