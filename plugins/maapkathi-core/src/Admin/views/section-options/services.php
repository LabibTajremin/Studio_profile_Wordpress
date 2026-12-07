<?php
/**
 * Homepage screen: Services options, shown inside that section's row.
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
			<input type="number" min="24" max="160" name="mk_theme_settings[services_icon_size]" value="<?php echo esc_attr( (string) $theme['services_icon_size'] ); ?>" /> px
			<p class="description"><?php esc_html_e( 'Applies to the Services section on the homepage and the Services page. Shrinks to 60% of this on phones so the icon and title stay side by side.', 'maapkathi' ); ?></p>
		</td>
	</tr>
	<tr>
		<th><?php esc_html_e( 'Icon position', 'maapkathi' ); ?></th>
		<td>
			<?php
			$mk_icon_positions = array(
				'beside' => __( 'Beside the title', 'maapkathi' ),
				'above'  => __( 'Above the title', 'maapkathi' ),
			);
			foreach ( $mk_icon_positions as $mk_position_id => $mk_position_label ) :
				?>
				<label style="margin-right:1.5em"><input type="radio" name="mk_theme_settings[services_icon_position]" value="<?php echo esc_attr( $mk_position_id ); ?>" <?php checked( (string) $theme['services_icon_position'], $mk_position_id ); ?> /> <?php echo esc_html( $mk_position_label ); ?></label>
			<?php endforeach; ?>
		</td>
	</tr>
</table>
