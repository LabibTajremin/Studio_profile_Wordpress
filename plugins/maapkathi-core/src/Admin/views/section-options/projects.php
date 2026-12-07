<?php
/**
 * Homepage screen: Featured work options, shown inside that section's row.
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
		<th><?php esc_html_e( 'Layout style', 'maapkathi' ); ?></th>
		<td>
			<?php
			$mk_project_layouts = array(
				'showcase' => __( 'Showcase — scrolling rail of large photos (default)', 'maapkathi' ),
				'grid'     => __( 'Classic — cards with titles and text', 'maapkathi' ),
				'gallery'  => __( 'Gallery — photos at their own shape', 'maapkathi' ),
			);
			foreach ( $mk_project_layouts as $mk_project_layout_id => $mk_project_layout_label ) :
				?>
				<label style="margin-right:1.5em"><input type="radio" name="projects_layout" value="<?php echo esc_attr( $mk_project_layout_id ); ?>" <?php checked( (string) ( $settings['projects_layout'] ?? 'showcase' ), $mk_project_layout_id ); ?> /> <?php echo esc_html( $mk_project_layout_label ); ?></label>
			<?php endforeach; ?>
			<p class="description"><?php esc_html_e( 'Showcase shows every featured project (at least three) as large photos in one row that scrolls sideways: drag, swipe or use the arrows, and it glides on by itself until someone touches it. Tiles shrink and fade at the edges and the photos drift as it moves; hovering one slides up its title and category. Classic is the older card layout with a title and a line of text under each photo. Gallery keeps every photo at its own shape and packs them together, so wide, tall and square shots can sit in one wall without any of them being cropped.', 'maapkathi' ); ?></p>
		</td>
	</tr>
	<tr>
		<th><?php esc_html_e( 'Most columns', 'maapkathi' ); ?></th>
		<td>
			<input type="number" min="2" max="5" name="gallery_max_columns" value="<?php echo esc_attr( (string) ( $settings['gallery_max_columns'] ?? 4 ) ); ?>" />
			<p class="description"><?php esc_html_e( 'On the widest screens. Narrower screens step down from here automatically, to a single column on small phones.', 'maapkathi' ); ?></p>
		</td>
	</tr>
	<tr>
		<th><?php esc_html_e( 'Gap between photos', 'maapkathi' ); ?></th>
		<td><input type="number" min="0" max="48" name="gallery_gutter" value="<?php echo esc_attr( (string) ( $settings['gallery_gutter'] ?? 16 ) ); ?>" /> px</td>
	</tr>
	<tr>
		<th><?php esc_html_e( 'Photos shown at first', 'maapkathi' ); ?></th>
		<td>
			<input type="number" min="1" max="60" name="gallery_per_load" value="<?php echo esc_attr( (string) ( $settings['gallery_per_load'] ?? 12 ) ); ?>" />
			<p class="description"><?php esc_html_e( 'A "Load more" button appears when there are more than this. Loading more adds to what is already on screen without moving it.', 'maapkathi' ); ?></p>
		</td>
	</tr>
	<tr>
		<th><?php esc_html_e( 'Clicking a photo', 'maapkathi' ); ?></th>
		<td>
			<?php
			$mk_gallery_clicks = array(
				'lightbox' => __( 'Opens it full size', 'maapkathi' ),
				'link'     => __( 'Goes to the project page', 'maapkathi' ),
			);
			foreach ( $mk_gallery_clicks as $mk_click_id => $mk_click_label ) :
				?>
				<label style="margin-right:1.5em"><input type="radio" name="gallery_click" value="<?php echo esc_attr( $mk_click_id ); ?>" <?php checked( (string) ( $settings['gallery_click'] ?? 'lightbox' ), $mk_click_id ); ?> /> <?php echo esc_html( $mk_click_label ); ?></label>
			<?php endforeach; ?>
		</td>
	</tr>
</table>
