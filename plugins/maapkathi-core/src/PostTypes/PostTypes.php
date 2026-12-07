<?php
/**
 * Custom post type registration.
 *
 * @package maapkathi-core
 */

declare( strict_types = 1 );

namespace Maapkathi\Core\PostTypes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers every custom post type from §3.1. Fields on each CPT are defined
 * separately in Fields\MetaBoxes — native register_post_meta() + meta boxes,
 * version-controlled PHP, no ACF/Carbon Fields dependency (that would be a
 * Composer package this build cannot assume is fetchable at deploy time on
 * shared hosting) and no click-configuration.
 */
final class PostTypes {

	/**
	 * The definitions for every custom post type the plugin registers.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function definitions(): array {
		return array(
			'mk_project'      => array(
				'label'    => __( 'Projects', 'maapkathi' ),
				'singular' => __( 'Project', 'maapkathi' ),
				'slug'     => 'work',
				'icon'     => 'dashicons-portfolio',
				'supports' => array( 'title', 'editor', 'thumbnail', 'revisions' ),
			),
			'mk_service'      => array(
				'label'        => __( 'Services', 'maapkathi' ),
				'singular'     => __( 'Service', 'maapkathi' ),
				'slug'         => 'services',
				'icon'         => 'dashicons-hammer',
				'supports'     => array( 'title', 'editor', 'thumbnail', 'page-attributes', 'revisions' ),
				'hierarchical' => true,
				// No CPT archive: /services is a hand-built WP Page
				// (page-services.php) per §3.2, not a generic archive.
				// Individual services still resolve at /services/{slug}.
				'has_archive'  => false,
			),
			'mk_member'       => array(
				'label'    => __( 'Team Members', 'maapkathi' ),
				'singular' => __( 'Team Member', 'maapkathi' ),
				'slug'     => 'team-member',
				'icon'     => 'dashicons-groups',
				'supports' => array( 'title', 'thumbnail' ),
				'public'   => false,
			),
			'mk_testimonial'  => array(
				'label'    => __( 'Testimonials', 'maapkathi' ),
				'singular' => __( 'Testimonial', 'maapkathi' ),
				'slug'     => 'testimonial',
				'icon'     => 'dashicons-format-quote',
				'supports' => array( 'title' ),
				'public'   => false,
			),
			'mk_client'       => array(
				'label'    => __( 'Clients', 'maapkathi' ),
				'singular' => __( 'Client', 'maapkathi' ),
				'slug'     => 'client',
				'icon'     => 'dashicons-store',
				'supports' => array( 'title', 'thumbnail' ),
				'public'   => false,
			),
			'mk_partner'      => array(
				'label'    => __( 'Partners', 'maapkathi' ),
				'singular' => __( 'Partner', 'maapkathi' ),
				'slug'     => 'partner',
				'icon'     => 'dashicons-networking',
				'supports' => array( 'title', 'thumbnail' ),
				'public'   => false,
			),
			'mk_award'        => array(
				'label'    => __( 'Awards', 'maapkathi' ),
				'singular' => __( 'Award', 'maapkathi' ),
				'slug'     => 'award',
				'icon'     => 'dashicons-awards',
				'supports' => array( 'title', 'thumbnail' ),
				'public'   => false,
			),
			'mk_faq'          => array(
				'label'    => __( 'FAQs', 'maapkathi' ),
				'singular' => __( 'FAQ', 'maapkathi' ),
				'slug'     => 'faq',
				'icon'     => 'dashicons-editor-help',
				'supports' => array( 'title', 'editor' ),
				'public'   => false,
			),
			'mk_value'        => array(
				'label'    => __( 'Values', 'maapkathi' ),
				'singular' => __( 'Value', 'maapkathi' ),
				'slug'     => 'value',
				'icon'     => 'dashicons-heart',
				'supports' => array( 'title', 'editor' ),
				'public'   => false,
			),
			'mk_stat'         => array(
				'label'    => __( 'Stats', 'maapkathi' ),
				'singular' => __( 'Stat', 'maapkathi' ),
				'slug'     => 'stat',
				'icon'     => 'dashicons-chart-bar',
				'supports' => array( 'title' ),
				'public'   => false,
			),
			'mk_reel'         => array(
				'label'    => __( 'Reels', 'maapkathi' ),
				'singular' => __( 'Reel', 'maapkathi' ),
				'slug'     => 'reel',
				'icon'     => 'dashicons-video-alt3',
				// page-attributes gives each reel an "Order" box, which is
				// what Content::items() sorts by first. No "Featured image"
				// box: the picture is the Thumbnail field in the reel's own
				// box, so there is one place to set it.
				'supports' => array( 'title', 'page-attributes' ),
				'public'   => false,
			),
			'mk_process_step' => array(
				'label'    => __( 'Process Steps', 'maapkathi' ),
				'singular' => __( 'Process Step', 'maapkathi' ),
				'slug'     => 'process-step',
				'icon'     => 'dashicons-list-view',
				'supports' => array( 'title', 'editor' ),
				'public'   => false,
			),
		);
	}

	/**
	 * Wire the init hook that registers post types.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_post_types' ) );
		add_filter( 'use_block_editor_for_post_type', array( $this, 'use_block_editor' ), 10, 2 );
	}

	/**
	 * The studio's content types use the classic edit screen.
	 *
	 * In the block editor every field box ("Featured on homepage", a reel's
	 * Thumbnail, prices, links...) sits in a collapsed pane at the very
	 * bottom of the screen, which admins did not find. On the classic
	 * screen the fields are right under the title and text, always open.
	 * REST stays on, so nothing else changes.
	 *
	 * @param bool   $use_block Whether the block editor would be used.
	 * @param string $post_type Post type.
	 * @return bool
	 */
	public function use_block_editor( $use_block, $post_type ): bool {
		if ( array_key_exists( (string) $post_type, self::definitions() ) ) {
			return false;
		}

		return (bool) $use_block;
	}

	/**
	 * Register every custom post type defined by definitions().
	 */
	public function register_post_types(): void {
		foreach ( self::definitions() as $post_type => $definition ) {
			register_post_type( $post_type, $this->args_for( $definition ) );
		}
	}

	/**
	 * Build the register_post_type() args array from a post type definition.
	 *
	 * @param array<string, mixed> $definition Post type definition from definitions().
	 * @return array<string, mixed>
	 */
	private function args_for( array $definition ): array {
		$public = $definition['public'] ?? true;

		return array(
			'label'              => $definition['label'],
			'labels'             => array(
				'name'          => $definition['label'],
				'singular_name' => $definition['singular'],
			),
			'public'             => $public,
			'publicly_queryable' => $public,
			'show_ui'            => true,
			'show_in_menu'       => 'maapkathi', // Nests as a submenu under the custom "Maapkathi" top-level menu (§9).
			'show_in_rest'       => true,
			'menu_icon'          => $definition['icon'],
			// 'custom-fields' is required for WordPress to expose a `meta`
			// property in the REST schema at all — without it, every field
			// Fields\MetaBoxes registers via register_post_meta() is
			// invisible to the block editor's REST-based save, even though
			// register_post_meta() itself succeeds silently. Verified live:
			// WP_REST_Posts_Controller::get_item_schema() gates the whole
			// 'meta' property on post_type_supports( $type, 'custom-fields' ).
			'supports'           => array_unique( array_merge( $definition['supports'], array( 'custom-fields' ) ) ),
			'hierarchical'       => $definition['hierarchical'] ?? false,
			'has_archive'        => $definition['has_archive'] ?? $public,
			'rewrite'            => $public ? array( 'slug' => $definition['slug'] ) : false,
			'capability_type'    => array( 'mk_post', 'mk_posts' ),
			'map_meta_cap'       => true,
			// Deliberately do NOT override 'edit_post' / 'read_post' /
			// 'delete_post' (the singular meta-cap keys). WordPress's
			// _post_type_meta_capabilities() globally registers whatever
			// string is used as their VALUE as an alias requiring a specific
			// post ID (via the $post_type_meta_caps global, consulted on
			// every map_meta_cap() call, for every post type). Reusing our
			// own bare capability strings there — as an earlier version of
			// this file did — silently breaks every bare
			// current_user_can(Roles::CAP_EDIT_CONTENT) check across the
			// entire plugin/admin, including basic login access. Leaving
			// these three unset lets WordPress auto-derive harmless,
			// collision-free per-post-type strings (edit_mk_post, etc.)
			// that are never checked directly by our own code.
			'capabilities'       => array(
				'edit_posts'             => \Maapkathi\Core\Roles\Roles::CAP_EDIT_CONTENT,
				'delete_posts'           => \Maapkathi\Core\Roles\Roles::CAP_EDIT_CONTENT,
				'read_private_posts'     => \Maapkathi\Core\Roles\Roles::CAP_EDIT_CONTENT,
				'edit_others_posts'      => \Maapkathi\Core\Roles\Roles::CAP_PUBLISH_CONTENT,
				'edit_private_posts'     => \Maapkathi\Core\Roles\Roles::CAP_PUBLISH_CONTENT,
				'edit_published_posts'   => \Maapkathi\Core\Roles\Roles::CAP_PUBLISH_CONTENT,
				'publish_posts'          => \Maapkathi\Core\Roles\Roles::CAP_PUBLISH_CONTENT,
				'delete_private_posts'   => \Maapkathi\Core\Roles\Roles::CAP_PUBLISH_CONTENT,
				'delete_published_posts' => \Maapkathi\Core\Roles\Roles::CAP_PUBLISH_CONTENT,
				'delete_others_posts'    => \Maapkathi\Core\Roles\Roles::CAP_PUBLISH_CONTENT,
			),
		);
	}
}
