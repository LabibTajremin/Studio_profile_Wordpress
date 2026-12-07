<?php
/**
 * Plugin bootstrap: activation, deactivation and boot wiring.
 *
 * @package maapkathi-core
 */

declare( strict_types = 1 );

namespace Maapkathi\Core;

use Maapkathi\Core\Config\Config;
use Maapkathi\Core\PostTypes\PostTypes;
use Maapkathi\Core\PostTypes\Taxonomies;
use Maapkathi\Core\Support\CachePurge;
use Maapkathi\Core\Support\Database;
use Maapkathi\Core\Support\Security;
use Maapkathi\Core\Roles\Roles;
use Maapkathi\Core\Theme\ThemeSettings;
use Maapkathi\Core\Admin\Menu;
use Maapkathi\Core\Inquiries\Inquiries;
use Maapkathi\Core\Rest\UploadController;
use Maapkathi\Core\Admin\Screens\HomepageScreen;
use Maapkathi\Core\Support\ImageSizes;
use Maapkathi\Core\Support\Migrations;
use Maapkathi\Core\Footer\Subscribers;
use Maapkathi\Core\Gallery\GalleryController;
use Maapkathi\Core\Rest\HealthController;
use Maapkathi\Core\Rest\PlaceholderController;
use Maapkathi\Core\Approval\ApprovalService;
use Maapkathi\Core\Fields\MetaBoxes;
use Maapkathi\Core\Video\ReelLinks;
use Maapkathi\Core\Seo\Seo;
use Maapkathi\Core\Cli\SeedCommand;
use Maapkathi\Core\Setup\SetupWizard;
use Maapkathi\Core\Users\EmailVerification;
use Maapkathi\Core\Mail\Mailer;
use Maapkathi\Core\Admin\AdminSkin;
use Maapkathi\Core\Admin\DemoContent;
use Maapkathi\Core\Admin\FeaturedColumn;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin bootstrap. Wires every subsystem together. Kept intentionally thin —
 * each subsystem owns its own hooks.
 */
final class Plugin {

	/**
	 * Runs on plugin activation: registers roles/tables/post types and
	 * flushes rewrite rules so CPT permalinks work immediately.
	 *
	 * @return void
	 */
	public static function activate(): void {
		Roles::register_roles();
		Database::install();

		// No wp-config.php-constant admin bootstrap here — the first
		// administrator WordPress's own installer created is walked
		// through SetupWizard the first time they open wp-admin instead.

		// Register post types before flushing, or the CPT rewrite rules
		// (/work, /services/{slug}) are absent from the freshly-written
		// rules and every detail page 404s until the next manual flush.
		( new Taxonomies() )->register_taxonomies();
		( new PostTypes() )->register_post_types();
		flush_rewrite_rules();
	}

	/**
	 * Runs on plugin deactivation: flushes rewrite rules to remove the
	 * plugin's CPT permalinks.
	 *
	 * @return void
	 */
	public static function deactivate(): void {
		flush_rewrite_rules();
	}

	/**
	 * Boots the plugin on `plugins_loaded`: loads translations, template
	 * helpers and config, then wires up every subsystem's hooks.
	 *
	 * @return void
	 */
	public static function boot(): void {
		load_plugin_textdomain( 'maapkathi', false, dirname( plugin_basename( MK_PLUGIN_FILE ) ) . '/languages' );

		require_once MK_PLUGIN_DIR . 'src/Support/template-functions.php';

		$config = Config::instance();
		$config->validate_or_notice();

		Database::maybe_upgrade();

		( new Taxonomies() )->register();
		( new PostTypes() )->register();
		( new Roles() )->register_hooks();
		( new ThemeSettings() )->register_hooks();
		( new Inquiries() )->register_hooks();
		( new ApprovalService() )->register_hooks();
		( new UploadController() )->register_hooks();
		( new HealthController() )->register_hooks();
		( new PlaceholderController() )->register_hooks();
		( new MetaBoxes() )->register_hooks();
		( new ReelLinks() )->register_hooks();
		( new CachePurge() )->register_hooks();
		( new ImageSizes() )->register_hooks();
		// After post types are registered (init, 10), on any request, so the
		// demo reels exist the moment the updated plugin first runs.
		add_action( 'init', array( Migrations::class, 'maybe_add_demo_reel' ), 99 );
		( new Seo() )->register_hooks();
		( new Security() )->register_hooks();
		( new Mailer() )->register_hooks();
		( new EmailVerification() )->register_hooks();
		( new Subscribers() )->register_hooks();
		( new GalleryController() )->register_hooks();

		// Elementor: publishes the theme's sections as widgets. Self-guards
		// when Elementor is absent, so this is safe on a plain install.
		\Maapkathi\Core\Elementor\Support::boot();

		if ( is_admin() ) {
			( new Menu() )->register_hooks();
			( new SetupWizard() )->register_hooks();
			( new AdminSkin() )->register_hooks();
			( new DemoContent() )->register_hooks();
			( new HomepageScreen() )->register_hooks();
			( new FeaturedColumn() )->register_hooks();
		}

		if ( defined( 'WP_CLI' ) && WP_CLI && class_exists( '\WP_CLI' ) ) {
			\WP_CLI::add_command( 'maapkathi seed', SeedCommand::class );
		}
	}
}
