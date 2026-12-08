<?php
/**
 * "APK Explorer" admin menu (DESIGN.md §12). Every screen is the same React app (src/admin),
 * which reads and saves settings through apkx/v1/admin (Rest\SettingsController).
 *
 * @package apkexplorer
 * @author  Vincent Layte (https://vincelayte.me/)
 */

namespace APKX\Admin;

use APKX\AppData;
use APKX\Assets;
use APKX\Enquiries;
use APKX\PostTypes;
use APKX\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Admin menu, mount point and the React app's config.
 */
final class Menu {

	public const PARENT = 'apkx-general';

	/**
	 * Register hooks.
	 */
	public function hooks(): void {
		add_action( 'admin_menu', [ $this, 'register' ] );
		add_action( 'admin_menu', [ $this, 'enquiries_last' ], 999 );
		add_filter( 'parent_file', [ $this, 'highlight' ] );
		add_filter( 'submenu_file', [ $this, 'highlight' ] );
	}

	/**
	 * WordPress adds the Enquiries post type (show_in_menu => apkx-general) before the
	 * settings pages, and the top-level link always opens the first submenu item.
	 * Move Enquiries to the end so Theme Settings comes first.
	 */
	public function enquiries_last(): void {
		global $submenu;

		if ( empty( $submenu[ self::PARENT ] ) || ! is_array( $submenu[ self::PARENT ] ) ) {
			return;
		}

		$slug  = 'edit.php?post_type=' . Enquiries::POST_TYPE;
		$items = [];
		$moved = [];
		foreach ( $submenu[ self::PARENT ] as $item ) {
			if ( isset( $item[2] ) && $slug === $item[2] ) {
				$moved[] = $item;
			} else {
				$items[] = $item;
			}
		}
		$submenu[ self::PARENT ] = array_merge( $items, $moved ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- reordering our own submenu.
	}

	/**
	 * Add the top-level menu and sub-pages.
	 */
	public function register(): void {
		add_menu_page(
			__( 'APK Explorer', 'apkexplorer' ),
			__( 'APK Explorer', 'apkexplorer' ),
			'manage_options',
			self::PARENT,
			[ $this, 'render' ],
			'dashicons-admin-customizer',
			59
		);

		// The menu shows only "Theme Settings" (General) and Enquiries; the React app's sidebar
		// lists every section. The others are hidden pages (empty parent), so their URLs
		// (admin.php?page=apkx-captcha, …) still load, reload and work with back/forward.
		foreach ( Schema::option_sections() as $section ) {
			$general = 'general' === $section;
			$title   = $general ? __( 'Theme Settings', 'apkexplorer' ) : Schema::title( $section );
			$hook    = add_submenu_page(
				$general ? self::PARENT : '',
				$title,
				$title,
				'manage_options',
				'apkx-' . $section,
				[ $this, 'render' ]
			);
			if ( ! $general && $hook ) {
				// WordPress finds no title for hidden pages, so the browser tab would be blank.
				add_action(
					'load-' . $hook,
					static function () use ( $title ): void {
						$GLOBALS['title'] = $title; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- admin page title for our hidden page.
					}
				);
			}
		}
	}

	/**
	 * Keep APK Explorer open and "Theme Settings" current on the hidden section pages.
	 *
	 * Core recomputes the parent (get_admin_page_parent()) after the parent_file filter, and hidden
	 * pages live under the '' parent, so map '' to our menu too, but only on our own pages.
	 *
	 * @param string|null $file Parent or submenu file.
	 */
	public function highlight( $file ) {
		global $plugin_page, $_wp_real_parent_file;
		if ( ! is_string( $plugin_page ) || ! str_starts_with( $plugin_page, 'apkx-' ) ) {
			return $file;
		}
		$_wp_real_parent_file[''] = self::PARENT; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- only on apkx-* pages.
		return self::PARENT;
	}

	/**
	 * Sidebar groups: section => [dashicon, description].
	 *
	 * @return array<string, array<string, array{0:string,1:string}>>
	 */
	public static function nav(): array {
		return [
			__( 'Site', 'apkexplorer' )     => [
				'general'  => [ 'dashicons-admin-settings', __( 'Logo, title bar, status bar, SEO and sharing.', 'apkexplorer' ) ],
				'explorer' => [ 'dashicons-category', __( 'How the file explorer opens: view, sort, Quick access and folder colour.', 'apkexplorer' ) ],
				'apppage'  => [ 'dashicons-smartphone', __( 'The app Properties view: download button, install steps, SHA-256 and comments.', 'apkexplorer' ) ],
				'contact'  => [ 'dashicons-email-alt', __( 'The contact form and “Report a problem”: recipients, topics and messages.', 'apkexplorer' ) ],
			],
			__( 'Advanced', 'apkexplorer' ) => [
				'performance' => [ 'dashicons-performance', __( 'Speed tweaks for the front end. The defaults suit most sites.', 'apkexplorer' ) ],
				'captcha'     => [ 'dashicons-shield', __( 'Spam protection: Cloudflare Turnstile or Google reCAPTCHA, ticked per form.', 'apkexplorer' ) ],
				'mail'        => [ 'dashicons-email', __( 'How the site sends email: PHP mail or SMTP, and the From address.', 'apkexplorer' ) ],
				'code'        => [ 'dashicons-editor-code', __( 'Tracking and verification snippets, such as Google Tag Manager.', 'apkexplorer' ) ],
			],
		];
	}

	/**
	 * Current section from the page slug.
	 */
	public static function current_section(): string {
		$page    = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only routing.
		$section = str_starts_with( $page, 'apkx-' ) ? substr( $page, strlen( 'apkx-' ) ) : 'general';
		return in_array( $section, Schema::option_sections(), true ) ? $section : 'general';
	}

	/**
	 * Mount point for the React app.
	 */
	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		printf(
			'<div class="wrap apkx-admin"><h1 class="screen-reader-text">%s</h1><div id="apkx-admin-root"><p class="tw:text-sm tw:text-neutral-500">%s</p></div></div>',
			esc_html( Schema::title( self::current_section() ) ),
			esc_html__( 'Loading theme settings…', 'apkexplorer' )
		);
		if ( ! Assets::manifest() && ! Assets::dev_origin() ) {
			printf( '<div class="notice notice-error"><p>%s</p></div>', esc_html__( 'The theme assets are missing: run npm run build in the theme folder.', 'apkexplorer' ) );
		}
	}

	/**
	 * Everything the React app needs that does not change while it runs.
	 */
	public static function config(): array {
		$groups = [];
		foreach ( self::nav() as $label => $items ) {
			$group = [
				'label' => $label,
				'items' => [],
			];
			foreach ( $items as $section => [ $icon, $description ] ) {
				$group['items'][] = [
					'key'         => $section,
					'title'       => Schema::title( $section ),
					'icon'        => $icon,
					'description' => $description,
				];
			}
			$groups[] = $group;
		}

		$fields       = [];
		$field_groups = [];
		$columns      = [];
		$all          = Schema::all();
		foreach ( Schema::option_sections() as $section ) {
			$fields[ $section ] = Schema::fields( $section );
			if ( ! empty( $all[ $section ]['groups'] ) ) {
				$field_groups[ $section ] = $all[ $section ]['groups'];
			}
			if ( ! empty( $all[ $section ]['columns'] ) ) {
				$columns[ $section ] = (int) $all[ $section ]['columns'];
			}
		}

		$enquiries = wp_count_posts( Enquiries::POST_TYPE );
		$apps      = wp_count_posts( PostTypes::APP );
		$built     = ! empty( Assets::manifest() );
		$sizes     = Assets::bundle_sizes();
		$theme     = wp_get_theme( get_template() );

		return [
			'rest'        => esc_url_raw( rest_url( 'apkx/v1/admin/' ) ),
			'nonce'       => wp_create_nonce( 'wp_rest' ),
			'section'     => self::current_section(),
			'groups'      => $groups,
			'fields'      => $fields,
			'fieldGroups' => (object) $field_groups,
			'columns'     => (object) $columns,
			'adminUrl'    => admin_url( 'admin.php' ),
			'homeUrl'     => home_url( '/' ),
			// Default recipient for Mail → Send test email.
			'userEmail'   => (string) wp_get_current_user()->user_email,
			'enquiries'   => [
				'url'   => admin_url( 'edit.php?post_type=' . Enquiries::POST_TYPE ),
				'count' => (int) ( $enquiries->private ?? 0 ),
			],
			'apps'        => [
				'url'   => admin_url( 'edit.php?post_type=' . PostTypes::APP ),
				'new'   => admin_url( 'post-new.php?post_type=' . PostTypes::APP ),
				'count' => (int) ( $apps->publish ?? 0 ),
			],
			'author'      => [
				'name'    => (string) $theme->get( 'Author' ),
				'url'     => (string) $theme->get( 'AuthorURI' ),
				'version' => (string) $theme->get( 'Version' ),
			],
			'unfiltered'  => current_user_can( 'unfiltered_html' ),
			'status'      => [
				[ __( 'PHP', 'apkexplorer' ), PHP_VERSION ],
				[ __( 'Object cache', 'apkexplorer' ), wp_using_ext_object_cache() ? __( 'Persistent', 'apkexplorer' ) : __( 'None', 'apkexplorer' ) ],
				[
					__( 'Permalinks', 'apkexplorer' ),
					get_option( 'permalink_structure' ) ? __( 'Pretty', 'apkexplorer' ) : __( 'Plain: set Settings → Permalinks to “Post name”', 'apkexplorer' ),
				],
				[
					__( 'APK uploads', 'apkexplorer' ),
					is_readable( AppData::apk_dir() . '/.htaccess' ) ? __( 'Protected folder ready', 'apkexplorer' ) : __( 'No .htaccess yet (made on first upload)', 'apkexplorer' ),
				],
				[
					__( 'Assets', 'apkexplorer' ),
					Assets::dev_origin() ? __( 'Vite dev server', 'apkexplorer' ) : ( $built ? __( 'Built', 'apkexplorer' ) : __( 'Missing: run npm run build', 'apkexplorer' ) ),
				],
				[ __( 'JavaScript', 'apkexplorer' ), $built ? size_format( $sizes['js'], 1 ) : '—' ],
				[ __( 'CSS', 'apkexplorer' ), $built ? size_format( $sizes['css'], 1 ) : '—' ],
				[
					__( 'Updates', 'apkexplorer' ),
					\APKX\Updater::disabled()
						? __( 'Off (APKX_UPDATER_DISABLED)', 'apkexplorer' )
						/* translators: %s: GitHub "owner/repo". */
						: sprintf( __( 'GitHub releases: %s', 'apkexplorer' ), \APKX\Updater::repo() ),
				],
			],
		];
	}
}
