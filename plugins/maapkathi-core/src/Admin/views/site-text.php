<?php
/**
 * Site Text screen markup.
 *
 * @package Maapkathi\Core
 */

declare( strict_types = 1 );

use Maapkathi\Core\Support\SiteText;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * View variables provided by SiteTextScreen::render().
 *
 * @var array<string,string> $values
 * @var string $notice
 */
?>
<div class="wrap mk-admin">
	<h1><?php esc_html_e( 'Site Text', 'maapkathi' ); ?></h1>
	<p class="mk-admin-intro"><?php esc_html_e( 'Every piece of wording on the public site, grouped by page. Editing a heading or label here updates it on the site straight away. This changes only the words — not which content appears.', 'maapkathi' ); ?></p>
	<?php
	if ( $notice ) :
		?>
		<div class="notice notice-success"><p><?php echo esc_html( $notice ); ?></p></div><?php endif; ?>

	<form method="post">
		<?php wp_nonce_field( 'mk_save_site_text', 'mk_site_text_nonce' ); ?>

		<?php
		$mk_owned = \Maapkathi\Core\Admin\Screens\HomepageScreen::owned_text_keys();
		foreach ( SiteText::schema() as $group => $fields ) :
			$fields = array_values( array_filter( $fields, static fn( $f ) => ! in_array( $f['key'], $mk_owned, true ) ) );
			if ( ! $fields ) {
				continue;
			}
			?>
			<h2><?php echo esc_html( $group ); ?></h2>
			<?php if ( 'Home' === $group ) : ?>
				<p class="description">
					<?php
					echo wp_kses(
						sprintf(
							/* translators: %s: link to the Homepage screen. */
							esc_html__( 'Section headings and their wording are on the %s screen.', 'maapkathi' ),
							'<a href="' . esc_url( admin_url( 'admin.php?page=maapkathi-homepage' ) ) . '">' . esc_html__( 'Homepage', 'maapkathi' ) . '</a>'
						),
						array( 'a' => array( 'href' => array() ) )
					);
					?>
				</p>
			<?php endif; ?>
			<table class="form-table">
				<?php foreach ( $fields as $field ) : ?>
					<tr>
						<th><label for="<?php echo esc_attr( $field['key'] ); ?>"><?php echo esc_html( $field['label'] ); ?></label></th>
						<td><input type="text" id="<?php echo esc_attr( $field['key'] ); ?>" name="<?php echo esc_attr( $field['key'] ); ?>" value="<?php echo esc_attr( $values[ $field['key'] ] ?? '' ); ?>" class="large-text" /></td>
					</tr>
				<?php endforeach; ?>
			</table>
		<?php endforeach; ?>

		<?php submit_button( __( 'Save site text', 'maapkathi' ) ); ?>
	</form>
</div>
