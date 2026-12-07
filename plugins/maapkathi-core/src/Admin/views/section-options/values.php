<?php
/**
 * Homepage screen: "What we stand for" options, shown inside that section's row.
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
		<th><?php esc_html_e( 'Icon size', 'maapkathi' ); ?></th>
		<td>
			<input type="number" min="24" max="160" name="mk_theme_settings[values_icon_size]" value="<?php echo esc_attr( (string) $theme['values_icon_size'] ); ?>" /> px
			<p class="description"><?php esc_html_e( 'Pick each item\'s icon on its own edit screen, under Values.', 'maapkathi' ); ?></p>
		</td>
	</tr>
</table>
