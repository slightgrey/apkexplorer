<?php
/**
 * The SPA's boot data and route (DESIGN.md §11.1).
 *
 * index.php prints { site, settings, tree, menu, apps, route, … } as JSON; SPA navigation gets
 * { route, title, head } from Spa.php. Never put captcha secrets, the SMTP password or Custom
 * Code in here.
 *
 * @package apkexplorer
 * @author  Vincent Layte (https://vincelayte.me/)
 */

namespace APKX;

defined( 'ABSPATH' ) || exit;

/**
 * Boot data builder.
 */
final class Boot {

	public const JSON_FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;

	/**
	 * Everything the SPA needs on first load.
	 */
	public static function data(): array {
		$apps = AppData::all();
		return [
			'site'     => self::site(),
			'settings' => self::public_settings(),
			'tree'     => AppData::tree( $apps ),
			'menu'     => AppData::menu(),
			'apps'     => $apps,
			'route'    => self::route(),
			'rest'     => esc_url_raw( rest_url( 'apkx/v1/' ) ),
			'nonce'    => wp_create_nonce( 'wp_rest' ),
			'ajax'     => admin_url( 'admin-ajax.php' ),
			'captcha'  => Captcha::client_config(),
			'user'     => self::user(),
			'comments' => [
				'requireNameEmail' => (bool) get_option( 'require_name_email' ),
				'threadDepth'      => get_option( 'thread_comments' ) ? max( 1, (int) get_option( 'thread_comments_depth' ) ) : 1,
			],
		];
	}

	/**
	 * Site name, tagline, logo and home URL.
	 */
	public static function site(): array {
		$logo = (int) Settings::get( 'general.logo' );
		return [
			'name'     => html_entity_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ),
			'tagline'  => html_entity_decode( (string) get_bloginfo( 'description' ), ENT_QUOTES, 'UTF-8' ),
			'logo'     => $logo ? (string) wp_get_attachment_image_url( $logo, 'thumbnail' ) : '',
			'home'     => home_url( '/' ),
			'language' => get_bloginfo( 'language' ),
		];
	}

	/**
	 * Settings the front end may see (no recipients, keys or code).
	 */
	public static function public_settings(): array {
		$general  = Settings::section( 'general' );
		$explorer = Settings::section( 'explorer' );
		$page     = Settings::section( 'apppage' );
		$contact  = Settings::section( 'contact' );

		return [
			'general'  => [
				'subtitle'   => (string) $general['subtitle'],
				'githubUrl'  => (string) $general['github_url'],
				'windowDots' => (bool) $general['window_dots'],
				'tagline'    => (string) $general['tagline'],
			],
			'explorer' => [
				'defaultView' => (string) $explorer['default_view'],
				'defaultSort' => (string) $explorer['default_sort'],
				'sortDir'     => (string) $explorer['sort_dir'],
				'newDays'     => (int) $explorer['new_days'],
				'quickAccess' => (int) $explorer['quick_access'],
				'folderColor' => (string) $explorer['folder_color'],
				'prefetch'    => (bool) Settings::get( 'performance.prefetch' ),
			],
			'appPage'  => [
				'downloadLabel' => (string) $page['download_label'],
				'installAlert'  => (string) $page['install_alert'],
				'installSteps'  => array_values( array_filter( (array) $page['install_steps'], 'is_array' ) ),
				'showSha'       => (bool) $page['show_sha'],
				'showComments'  => (bool) $page['show_comments'],
			],
			'contact'  => [
				'intro'         => (string) $contact['intro'],
				'topics'        => array_values( array_map( 'strval', (array) $contact['topics'] ) ),
				'problemTopic'  => (string) $contact['problem_topic'],
				'reportProblem' => (bool) $contact['report_problem'],
				'success'       => (string) $contact['success'],
				'error'         => (string) $contact['error'],
				'pageUrl'       => AppData::contact_page_id() ? AppData::path( (string) get_permalink( AppData::contact_page_id() ) ) : '',
			],
		];
	}

	/**
	 * The signed-in user, for the comment form. A cached page may hold someone else's, so the
	 * forms re-read it from Session.
	 */
	public static function user(): array {
		if ( ! is_user_logged_in() ) {
			return [ 'loggedIn' => false ];
		}
		$user = wp_get_current_user();
		return [
			'loggedIn' => true,
			'name'     => $user->display_name,
		];
	}

	/**
	 * What the current URL shows. Types: home, folder, app, recent, popular, search, page, 404.
	 */
	public static function route(): array {
		$view = Routes::view();
		if ( $view ) {
			return [
				'type' => $view,
				'q'    => 'search' === $view ? Routes::search_query() : '',
			];
		}

		if ( is_404() ) {
			return [ 'type' => '404' ];
		}

		if ( is_singular( PostTypes::APP ) ) {
			$id = (int) get_queried_object_id();
			return [
				'type' => 'app',
				'id'   => $id,
				'app'  => AppData::payload( $id, true ),
			];
		}

		if ( is_tax( PostTypes::FOLDER ) ) {
			$term = get_queried_object();
			return $term instanceof \WP_Term
				? [
					'type' => 'folder',
					'id'   => $term->term_id,
					'path' => AppData::term_path( $term ),
				]
				: [ 'type' => '404' ];
		}

		if ( is_front_page() || is_home() ) {
			return [ 'type' => 'home' ];
		}

		if ( is_singular() ) {
			$post = get_queried_object();
			if ( ! $post instanceof \WP_Post ) {
				return [ 'type' => '404' ];
			}
			return [
				'type'     => 'page',
				'id'       => $post->ID,
				'title'    => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
				'content'  => post_password_required( $post ) ? '' : (string) apply_filters( 'the_content', $post->post_content ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core hook.
				'template' => 'templates/page-contact.php' === get_page_template_slug( $post ) ? 'contact' : 'default',
				'path'     => AppData::path( (string) get_permalink( $post ) ),
			];
		}

		return [ 'type' => '404' ];
	}

	/**
	 * Print the boot data as a JSON script (read by src/main.jsx).
	 */
	public static function print_data(): void {
		printf(
			'<script id="apkx-data" type="application/json">%s</script>' . "\n",
			wp_json_encode( self::data(), self::JSON_FLAGS ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON with HEX_TAG/AMP/QUOT flags.
		);
	}

	/**
	 * Content for visitors and crawlers without JavaScript.
	 */
	public static function print_noscript(): void {
		echo '<noscript><div style="max-width:720px;margin:2rem auto;padding:0 1rem;font-family:system-ui,sans-serif">';
		printf( '<h1>%s</h1>', esc_html( get_bloginfo( 'name' ) ) );

		$route = self::route();
		if ( 'app' === $route['type'] && ! empty( $route['app'] ) ) {
			$app = $route['app'];
			printf( '<h2>%s</h2><p>%s</p>', esc_html( $app['title'] ), esc_html( $app['excerpt'] ) );
			if ( $app['download_url'] ) {
				printf(
					'<p><a href="%s" rel="nofollow">%s</a></p>',
					esc_url( Seo::absolute( $app['download_url'] ) ),
					/* translators: 1: version, 2: size */
					esc_html( sprintf( __( 'Download v%1$s (%2$s)', 'apkexplorer' ), $app['version'], $app['size_human'] ) )
				);
			}
		} elseif ( 'page' === $route['type'] ) {
			printf( '<h2>%s</h2>', esc_html( $route['title'] ) );
			echo wp_kses_post( $route['content'] );
		} else {
			echo '<ul>';
			foreach ( AppData::all() as $app ) {
				printf( '<li><a href="%s">%s</a> v%s</li>', esc_url( Seo::absolute( $app['link'] ) ), esc_html( $app['title'] ), esc_html( $app['version'] ) );
			}
			echo '</ul>';
		}
		echo '</div></noscript>' . "\n";
	}
}
