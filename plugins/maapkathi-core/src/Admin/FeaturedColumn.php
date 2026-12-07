<?php
/**
 * "Featured" star on the Projects list.
 *
 * Which projects show in Featured work on the homepage is the "Featured on
 * homepage" box on each project. This puts the same switch on the Projects
 * list as a star in its own column: a click turns it on or off, without
 * opening the project.
 *
 * @package Maapkathi\Core
 */

declare( strict_types = 1 );

namespace Maapkathi\Core\Admin;

use Maapkathi\Core\Roles\Roles;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Featured column and its one-click switch.
 */
final class FeaturedColumn {

	private const POST_TYPE = 'mk_project';

	private const META = 'mk_is_featured';

	private const ACTION = 'mk_toggle_featured';

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( $this, 'column' ), 10, 2 );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'toggle' ) );
		add_action( 'admin_head-edit.php', array( $this, 'styles' ) );
	}

	/**
	 * Adds the column, right after the title.
	 *
	 * @param array<string,string> $columns Columns.
	 * @return array<string,string>
	 */
	public function columns( array $columns ): array {
		$out = array();
		foreach ( $columns as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'title' === $key ) {
				$out['mk_featured'] = __( 'Featured on homepage', 'maapkathi' );
			}
		}

		return $out;
	}

	/**
	 * Prints a project's star.
	 *
	 * @param string $column  Column id.
	 * @param int    $post_id Project id.
	 * @return void
	 */
	public function column( string $column, int $post_id ): void {
		if ( 'mk_featured' !== $column ) {
			return;
		}

		$on  = (bool) get_post_meta( $post_id, self::META, true );
		$url = wp_nonce_url(
			add_query_arg(
				array(
					'action' => self::ACTION,
					'post'   => $post_id,
				),
				admin_url( 'admin-post.php' )
			),
			self::ACTION . '_' . $post_id
		);

		printf(
			'<a class="mk-featured-star%1$s" href="%2$s" title="%3$s" aria-label="%3$s">%4$s</a>',
			$on ? ' is-on' : '',
			esc_url( $url ),
			esc_attr( $on ? __( 'Shown in Featured work. Click to remove it.', 'maapkathi' ) : __( 'Not shown in Featured work. Click to show it.', 'maapkathi' ) ),
			$on ? '&#9733;' : '&#9734;'
		);
	}

	/**
	 * Turns a project's Featured switch over and goes back to the list.
	 *
	 * @return void
	 */
	public function toggle(): void {
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		check_admin_referer( self::ACTION . '_' . $post_id );

		if ( ! $post_id || self::POST_TYPE !== get_post_type( $post_id ) || ! current_user_can( Roles::CAP_EDIT_CONTENT ) ) {
			wp_die( esc_html__( 'You cannot change this project.', 'maapkathi' ) );
		}

		update_post_meta( $post_id, self::META, get_post_meta( $post_id, self::META, true ) ? 0 : 1 );

		$back = wp_get_referer();
		wp_safe_redirect( $back ? $back : admin_url( 'edit.php?post_type=' . self::POST_TYPE ) );
		exit;
	}

	/**
	 * Star styling, on the Projects list only.
	 *
	 * @return void
	 */
	public function styles(): void {
		$screen = get_current_screen();
		if ( ! $screen || self::POST_TYPE !== $screen->post_type ) {
			return;
		}
		echo '<style>.column-mk_featured{width:11em;text-align:center}.mk-featured-star{font-size:22px;line-height:1;text-decoration:none;color:#c3c4c7}.mk-featured-star.is-on{color:#dba617}.mk-featured-star:hover{color:#dba617}</style>';
	}
}
