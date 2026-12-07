<?php
/**
 * Homepage screen: Clients options, shown inside that section's row.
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
		<th><?php esc_html_e( 'Show client names', 'maapkathi' ); ?></th>
		<td>
			<label><input type="hidden" name="clients_show_name" value="0" /><input type="checkbox" name="clients_show_name" value="1" <?php checked( ! isset( $settings['clients_show_name'] ) || $settings['clients_show_name'] ); ?> /> <?php esc_html_e( 'On', 'maapkathi' ); ?></label>
			<p class="description"><?php esc_html_e( 'Show each client\'s name next to their logo in the "Trusted by" row. Turn this off for a logos-only wall. Clients with no logo uploaded always show their name, so the row never becomes a line of blank tiles.', 'maapkathi' ); ?></p>
		</td>
	</tr>
</table>
