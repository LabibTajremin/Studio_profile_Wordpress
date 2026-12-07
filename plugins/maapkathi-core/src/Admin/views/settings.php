<?php
/**
 * Settings screen markup.
 *
 * @package Maapkathi\Core
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * View variables provided by SettingsScreen::render().
 *
 * @var array<string,mixed> $settings
 * @var array<string,mixed> $seo
 * @var array<string,mixed> $map
 * @var string $notice
 */
?>
<div class="wrap mk-admin">
	<h1><?php esc_html_e( 'Settings', 'maapkathi' ); ?></h1>
	<p class="mk-admin-intro"><?php esc_html_e( 'Your studio\'s core information: name, logo, favicon, contact details, map, behaviour and SEO. Homepage sections and their options are on the Homepage screen; colours, fonts, header and motion on Design; the footer and social links on Footer.', 'maapkathi' ); ?></p>
	<?php
	if ( $notice ) :
		?>
		<div class="notice notice-success"><p><?php echo esc_html( $notice ); ?></p></div><?php endif; ?>

	<form method="post">
		<?php wp_nonce_field( 'mk_save_settings', 'mk_settings_nonce' ); ?>

		<h2><?php esc_html_e( 'Studio', 'maapkathi' ); ?></h2>
		<table class="form-table">
			<tr><th><?php esc_html_e( 'Studio name', 'maapkathi' ); ?></th><td><input type="text" name="studio_name" value="<?php echo esc_attr( $settings['studio_name'] ?? '' ); ?>" class="regular-text" /></td></tr>
			<tr><th><?php esc_html_e( 'Tagline', 'maapkathi' ); ?></th><td><input type="text" name="tagline" value="<?php echo esc_attr( $settings['tagline'] ?? '' ); ?>" class="regular-text" /></td></tr>
			<tr><th><?php esc_html_e( 'Show title next to logo', 'maapkathi' ); ?></th><td><label><input type="checkbox" name="logo_show_title" value="1" <?php checked( $settings['logo_show_title'] ?? true ); ?> /> <?php esc_html_e( 'On', 'maapkathi' ); ?></label></td></tr>
		</table>

		<h2><?php esc_html_e( 'Branding', 'maapkathi' ); ?></h2>
		<table class="form-table">
			<?php
			$mk_images = array(
				'logo_light' => array( __( 'Logo (light mode)', 'maapkathi' ), __( 'Shown on light backgrounds. Recommended: SVG-crisp PNG, around 400×130.', 'maapkathi' ) ),
				'logo_dark'  => array( __( 'Logo (dark mode)', 'maapkathi' ), __( 'Shown on dark backgrounds. Falls back to the light logo when unset.', 'maapkathi' ) ),
				'favicon'    => array( __( 'Favicon', 'maapkathi' ), __( 'Browser tab icon, square. Falls back to the light logo, then the dark logo, then the built-in mark.', 'maapkathi' ) ),
			);
			foreach ( $mk_images as $mk_key => list( $mk_label, $mk_help ) ) :
				$mk_id  = absint( $settings[ $mk_key ] ?? 0 );
				$mk_src = $mk_id ? wp_get_attachment_image_url( $mk_id, 'medium' ) : '';
				?>
				<tr>
					<th><?php echo esc_html( $mk_label ); ?></th>
					<td>
						<div data-mk-media>
							<input type="hidden" name="<?php echo esc_attr( $mk_key ); ?>" value="<?php echo esc_attr( (string) $mk_id ); ?>" />
							<div class="mk-media__preview">
								<?php if ( $mk_src ) : ?>
									<img src="<?php echo esc_url( $mk_src ); ?>" alt="" />
								<?php endif; ?>
							</div>
							<button type="button" class="button mk-media__choose"><?php esc_html_e( 'Choose image', 'maapkathi' ); ?></button>
							<button type="button" class="button-link mk-media__clear" <?php echo $mk_id ? '' : 'hidden'; ?>><?php esc_html_e( 'Clear', 'maapkathi' ); ?></button>
							<p class="description"><?php echo esc_html( $mk_help ); ?></p>
						</div>
					</td>
				</tr>
			<?php endforeach; ?>
		</table>

		<h2><?php esc_html_e( 'Contact', 'maapkathi' ); ?></h2>
		<table class="form-table">
			<tr><th><?php esc_html_e( 'Email', 'maapkathi' ); ?></th><td><input type="email" name="contact_email" value="<?php echo esc_attr( $settings['contact_email'] ?? '' ); ?>" class="regular-text" /></td></tr>
			<tr><th><?php esc_html_e( 'Phone', 'maapkathi' ); ?></th><td><input type="text" name="contact_phone" value="<?php echo esc_attr( $settings['contact_phone'] ?? '' ); ?>" /></td></tr>
			<tr><th><?php esc_html_e( 'WhatsApp', 'maapkathi' ); ?></th><td><input type="text" name="whatsapp" value="<?php echo esc_attr( $settings['whatsapp'] ?? '' ); ?>" /></td></tr>
			<tr><th><?php esc_html_e( 'Address', 'maapkathi' ); ?></th><td><textarea name="address" rows="2" class="large-text"><?php echo esc_textarea( $settings['address'] ?? '' ); ?></textarea></td></tr>
			<tr>
				<th><?php esc_html_e( 'Social links', 'maapkathi' ); ?></th>
				<td>
					<?php
					echo wp_kses(
						sprintf(
							/* translators: %s: link to the Footer screen. */
							esc_html__( 'Kept in one place: %s → Social links. They show in the footer and tell search engines which profiles are yours.', 'maapkathi' ),
							'<a href="' . esc_url( admin_url( 'admin.php?page=maapkathi-footer' ) ) . '">' . esc_html__( 'Footer', 'maapkathi' ) . '</a>'
						),
						array( 'a' => array( 'href' => array() ) )
					);
					?>
				</td>
			</tr>
		</table>

		<h2><?php esc_html_e( 'Homepage sections', 'maapkathi' ); ?></h2>
		<table class="form-table">
			<tr>
				<th><?php esc_html_e( 'Sections and their options', 'maapkathi' ); ?></th>
				<td>
					<?php
					echo wp_kses(
						sprintf(
							/* translators: %s: link to the Homepage screen. */
							esc_html__( 'Everything about a homepage section — on/off, order, wording and its own options (Featured work layout, Partners logos, client names, reels autoplay, icon sizes) — is on the %s screen, inside that section.', 'maapkathi' ),
							'<a href="' . esc_url( admin_url( 'admin.php?page=maapkathi-homepage' ) ) . '">' . esc_html__( 'Homepage', 'maapkathi' ) . '</a>'
						),
						array( 'a' => array( 'href' => array() ) )
					);
					?>
				</td>
			</tr>
		</table>

		<h2><?php esc_html_e( 'Map', 'maapkathi' ); ?></h2>
		<p class="description"><?php esc_html_e( 'The map shown on your Contact page. It needs no Google account and no API key. If you leave both the address and the coordinates empty, the map is simply not shown — no blank grey box appears on your site.', 'maapkathi' ); ?></p>
		<table class="form-table">
			<tr>
				<th><?php esc_html_e( 'Show map', 'maapkathi' ); ?></th>
				<td>
					<label style="margin-right:1.5em"><input type="hidden" name="mk_map[enabled_contact]" value="0" /><input type="checkbox" name="mk_map[enabled_contact]" value="1" <?php checked( ! empty( $map['enabled_contact'] ) ); ?> /> <?php esc_html_e( 'On the Contact page', 'maapkathi' ); ?></label>
					<label><input type="hidden" name="mk_map[enabled_home]" value="0" /><input type="checkbox" name="mk_map[enabled_home]" value="1" <?php checked( ! empty( $map['enabled_home'] ) ); ?> /> <?php esc_html_e( 'On the homepage', 'maapkathi' ); ?></label>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Provider', 'maapkathi' ); ?></th>
				<td>
					<select name="mk_map[provider]">
						<?php foreach ( \Maapkathi\Core\Map\MapSettings::providers() as $mk_provider_id => $mk_provider_label ) : ?>
							<option value="<?php echo esc_attr( $mk_provider_id ); ?>" <?php selected( (string) $map['provider'], $mk_provider_id ); ?>><?php echo esc_html( $mk_provider_label ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Address', 'maapkathi' ); ?></th>
				<td><input type="text" class="large-text" name="mk_map[address]" value="<?php echo esc_attr( (string) $map['address'] ); ?>" /></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Latitude / Longitude', 'maapkathi' ); ?></th>
				<td>
					<input type="text" name="mk_map[lat]" value="<?php echo esc_attr( (string) $map['lat'] ); ?>" placeholder="23.7806" />
					<input type="text" name="mk_map[lng]" value="<?php echo esc_attr( (string) $map['lng'] ); ?>" placeholder="90.4074" />
					<p class="description"><?php esc_html_e( 'If you fill in both the address and the coordinates, the coordinates win — they point at an exact spot, whereas an address has to be looked up and can land on the wrong side of the street.', 'maapkathi' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Zoom', 'maapkathi' ); ?></th>
				<td><input type="number" min="1" max="20" name="mk_map[zoom]" value="<?php echo esc_attr( (string) $map['zoom'] ); ?>" /></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Height', 'maapkathi' ); ?></th>
				<td>
					<input type="number" min="120" max="1200" name="mk_map[h_desktop]" value="<?php echo esc_attr( (string) $map['h_desktop'] ); ?>" /> <?php esc_html_e( 'px on desktop', 'maapkathi' ); ?>
					&nbsp;
					<input type="number" min="120" max="1200" name="mk_map[h_mobile]" value="<?php echo esc_attr( (string) $map['h_mobile'] ); ?>" /> <?php esc_html_e( 'px on mobile', 'maapkathi' ); ?>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Map style', 'maapkathi' ); ?></th>
				<td>
					<?php
					$mk_map_styles = array(
						'auto'  => __( 'Follow site light/dark mode', 'maapkathi' ),
						'light' => __( 'Always light', 'maapkathi' ),
						'dark'  => __( 'Always dark', 'maapkathi' ),
					);
					foreach ( $mk_map_styles as $mk_style_id => $mk_map_style_label ) :
						?>
						<label style="margin-right:1.5em"><input type="radio" name="mk_map[style]" value="<?php echo esc_attr( $mk_style_id ); ?>" <?php checked( (string) $map['style'], $mk_style_id ); ?> /> <?php echo esc_html( $mk_map_style_label ); ?></label>
					<?php endforeach; ?>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Marker label', 'maapkathi' ); ?></th>
				<td><input type="text" class="regular-text" name="mk_map[marker]" value="<?php echo esc_attr( (string) $map['marker'] ); ?>" placeholder="<?php echo esc_attr( (string) ( $settings['studio_name'] ?? '' ) ); ?>" /></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Directions button', 'maapkathi' ); ?></th>
				<td><label><input type="hidden" name="mk_map[show_directions]" value="0" /><input type="checkbox" name="mk_map[show_directions]" value="1" <?php checked( ! empty( $map['show_directions'] ) ); ?> /> <?php esc_html_e( 'Show an "Open in Google Maps" button', 'maapkathi' ); ?></label></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Google API key', 'maapkathi' ); ?></th>
				<td>
					<input type="text" class="regular-text" name="mk_map[api_key]" value="<?php echo esc_attr( (string) $map['api_key'] ); ?>" autocomplete="off" />
					<p class="description"><?php esc_html_e( 'Only needed for the JavaScript API option. Without a valid key that option falls back to the keyless embed, so your visitors never see an error box.', 'maapkathi' ); ?></p>
				</td>
			</tr>
		</table>

		<h2><?php esc_html_e( 'Behaviour', 'maapkathi' ); ?></h2>
		<table class="form-table">
			<tr><th><?php esc_html_e( 'Blog enabled', 'maapkathi' ); ?></th><td><label><input type="checkbox" name="blog_enabled" value="1" <?php checked( ! empty( $settings['blog_enabled'] ) ); ?> /> <?php esc_html_e( 'On', 'maapkathi' ); ?></label></td></tr>
			<tr><th><?php esc_html_e( 'Vision & Mission section', 'maapkathi' ); ?></th><td><label><input type="checkbox" name="vision_mission_enabled" value="1" <?php checked( ! empty( $settings['vision_mission_enabled'] ) ); ?> /> <?php esc_html_e( 'On', 'maapkathi' ); ?></label></td></tr>
			<tr><th><?php esc_html_e( 'Vision text', 'maapkathi' ); ?></th><td><textarea name="vision_text" rows="2" class="large-text"><?php echo esc_textarea( $settings['vision_text'] ?? '' ); ?></textarea></td></tr>
			<tr><th><?php esc_html_e( 'Mission text', 'maapkathi' ); ?></th><td><textarea name="mission_text" rows="2" class="large-text"><?php echo esc_textarea( $settings['mission_text'] ?? '' ); ?></textarea></td></tr>
			<tr><th><?php esc_html_e( 'Editor verification required', 'maapkathi' ); ?></th><td><label><input type="checkbox" name="editor_verification_required" value="1" <?php checked( ! isset( $settings['editor_verification_required'] ) || $settings['editor_verification_required'] ); ?> /> <?php esc_html_e( 'On', 'maapkathi' ); ?></label></td></tr>
			<tr><th><?php esc_html_e( 'Admin login shield', 'maapkathi' ); ?></th><td><label><input type="checkbox" name="show_admin_shield" value="1" <?php checked( ! empty( $settings['show_admin_shield'] ) ); ?> /> <?php esc_html_e( 'On', 'maapkathi' ); ?></label></td></tr>
		</table>

		<h2><?php esc_html_e( 'SEO defaults', 'maapkathi' ); ?></h2>
		<table class="form-table">
			<tr><th><?php esc_html_e( 'Default title', 'maapkathi' ); ?></th><td><input type="text" name="seo_default_title" value="<?php echo esc_attr( $seo['default_title'] ?? '' ); ?>" class="regular-text" /></td></tr>
			<tr><th><?php esc_html_e( 'Default description', 'maapkathi' ); ?></th><td><textarea name="seo_default_description" rows="2" class="large-text"><?php echo esc_textarea( $seo['default_description'] ?? '' ); ?></textarea></td></tr>
			<tr><th><?php esc_html_e( 'Default OG image URL', 'maapkathi' ); ?></th><td><input type="url" name="seo_og_image" value="<?php echo esc_attr( $seo['og_image'] ?? '' ); ?>" class="regular-text" /></td></tr>
			<tr><th><?php esc_html_e( 'Google Analytics ID', 'maapkathi' ); ?></th><td><input type="text" name="seo_ga_id" value="<?php echo esc_attr( $seo['ga_id'] ?? '' ); ?>" /></td></tr>
			<tr><th><?php esc_html_e( 'Google Tag Manager ID', 'maapkathi' ); ?></th><td><input type="text" name="seo_gtm_id" value="<?php echo esc_attr( $seo['gtm_id'] ?? '' ); ?>" /></td></tr>
			<tr><th><?php esc_html_e( 'Meta Pixel ID', 'maapkathi' ); ?></th><td><input type="text" name="seo_meta_pixel_id" value="<?php echo esc_attr( $seo['meta_pixel_id'] ?? '' ); ?>" /></td></tr>
		</table>

		<p class="description"><?php esc_html_e( 'Logo, favicon, and video uploads are managed from the WordPress Media Library and referenced here in a future iteration of this screen.', 'maapkathi' ); ?></p>

		<?php submit_button( __( 'Save settings', 'maapkathi' ) ); ?>
	</form>
</div>
