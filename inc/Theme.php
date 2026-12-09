<?php
/**
 * Boots every theme service.
 *
 * @package apkexplorer
 * @author  Vincent Layte (https://vincelayte.me/)
 */

namespace APKX;

defined( 'ABSPATH' ) || exit;

/**
 * Theme entry point.
 */
final class Theme {

	/**
	 * Register hooks for all services.
	 */
	public function boot(): void {
		add_action( 'after_setup_theme', [ $this, 'setup' ] );
		add_action( 'init', [ Admin\SettingsRegistry::class, 'register' ] );
		add_action( 'after_switch_theme', [ $this, 'activate' ] );
		add_action( 'switch_theme', 'flush_rewrite_rules' );

		( new PostTypes() )->hooks();
		( new Routes() )->hooks();
		( new AppData() )->hooks();
		( new Download() )->hooks();
		( new Assets() )->hooks();
		( new Performance() )->hooks();
		( new Minify() )->hooks();
		( new CustomCode() )->hooks();
		( new Seo() )->hooks();
		( new Spa() )->hooks();
		( new SecurityHeaders() )->hooks();
		( new Mail() )->hooks();
		( new LoginCaptcha() )->hooks();
		( new Enquiries() )->hooks();
		( new Session() )->hooks();
		( new Rest\ContactController() )->hooks();
		( new Rest\CommentsController() )->hooks();
		( new Rest\TreeController() )->hooks();
		( new Rest\SettingsController() )->hooks();
		( new Rest\GitHubController() )->hooks();
		( new Updater() )->hooks();

		if ( is_admin() ) {
			( new Admin\Menu() )->hooks();
			( new Admin\AppMetaBox() )->hooks();
			( new Admin\GitHubImport() )->hooks();
			( new Admin\TermColor() )->hooks();
			( new Admin\EnquiryView() )->hooks();
			( new Admin\EnquiryList() )->hooks();
		}
	}

	/**
	 * Theme supports and menus.
	 */
	public function setup(): void {
		load_theme_textdomain( 'apkexplorer', APKX_DIR . '/languages' );

		add_theme_support( 'title-tag' );
		// Feed links print only with this; Performance → "Keep RSS feed links" removes them.
		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'html5', [ 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ] );
		remove_theme_support( 'core-block-patterns' );

		register_nav_menus(
			[
				'primary' => __( 'Sidebar pages', 'apkexplorer' ),
			]
		);
	}

	/**
	 * On activation: register the rewrites and flush them once, and protect the APK folder.
	 */
	public function activate(): void {
		( new PostTypes() )->register();
		Routes::add_rules();
		flush_rewrite_rules();
		AppData::write_htaccess();
	}
}
