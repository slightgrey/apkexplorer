<?php
/**
 * Extra URLs for the SPA views (DESIGN.md §11.1): /recent/, /popular/, /search/?q= and
 * /download/{slug}/[{version}/]. Archives the explorer has no view for become 404s.
 *
 * @package apkexplorer
 * @author  Vincent Layte (https://vincelayte.me/)
 */

namespace APKX;

defined( 'ABSPATH' ) || exit;

/**
 * Rewrites, query vars, titles and robots for the custom views.
 */
final class Routes {

	public const VIEWS = [ 'recent', 'popular', 'search' ];

	/**
	 * Register hooks.
	 */
	public function hooks(): void {
		add_action( 'init', [ self::class, 'add_rules' ] );
		add_filter( 'query_vars', [ $this, 'query_vars' ] );
		add_action( 'template_redirect', [ $this, 'redirect' ], 5 );
		add_filter( 'redirect_canonical', [ $this, 'keep_view_urls' ] );
		add_filter( 'document_title_parts', [ $this, 'title' ] );
		add_filter( 'wp_robots', [ $this, 'robots' ] );
	}

	/**
	 * Rewrite rules (also called on theme activation before the flush).
	 */
	public static function add_rules(): void {
		add_rewrite_rule( '^recent/?$', 'index.php?apkx_view=recent', 'top' );
		add_rewrite_rule( '^popular/?$', 'index.php?apkx_view=popular', 'top' );
		add_rewrite_rule( '^search/?$', 'index.php?apkx_view=search', 'top' );
		add_rewrite_rule( '^download/([^/]+)/?$', 'index.php?apkx_download=$matches[1]', 'top' );
		add_rewrite_rule( '^download/([^/]+)/([^/]+)/?$', 'index.php?apkx_download=$matches[1]&apkx_version=$matches[2]', 'top' );
	}

	/**
	 * Public query vars.
	 *
	 * @param string[] $vars Vars.
	 * @return string[]
	 */
	public function query_vars( array $vars ): array {
		return array_merge( $vars, [ 'apkx_view', 'apkx_download', 'apkx_version' ] );
	}

	/**
	 * The current custom view (recent, popular, search) or ''.
	 */
	public static function view(): string {
		$view = (string) get_query_var( 'apkx_view' );
		return in_array( $view, self::VIEWS, true ) ? $view : '';
	}

	/**
	 * The search text for /search/?q=.
	 */
	public static function search_query(): string {
		$q = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only search.
		return mb_substr( $q, 0, 100 );
	}

	/**
	 * Core searches (?s=) go to /search/?q=, and archives without an explorer view become 404s.
	 */
	public function redirect(): void {
		if ( self::view() || is_admin() ) {
			return;
		}

		if ( is_search() ) {
			wp_safe_redirect( add_query_arg( 'q', rawurlencode( get_search_query( false ) ), home_url( '/search/' ) ), 301 );
			exit;
		}

		if ( is_author() || is_date() || is_category() || is_tag() || is_post_type_archive() || ( is_home() && ! is_front_page() ) ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
		}
	}

	/**
	 * Keep /recent/ etc. as they are (no canonical redirect to the home page).
	 *
	 * @param string|false $url Redirect URL.
	 * @return string|false
	 */
	public function keep_view_urls( $url ) {
		return self::view() || get_query_var( 'apkx_download' ) ? false : $url;
	}

	/**
	 * Document titles for the custom views.
	 *
	 * @param array $parts Title parts.
	 */
	public function title( array $parts ): array {
		switch ( self::view() ) {
			case 'recent':
				$parts['title'] = __( 'Recently updated', 'apkexplorer' );
				break;
			case 'popular':
				$parts['title'] = __( 'Most downloaded', 'apkexplorer' );
				break;
			case 'search':
				$q              = self::search_query();
				$parts['title'] = '' !== $q
					/* translators: %s: search text */
					? sprintf( __( 'Search results for “%s”', 'apkexplorer' ), $q )
					: __( 'Search', 'apkexplorer' );
				break;
			default:
				return $parts;
		}
		unset( $parts['tagline'] );
		return $parts;
	}

	/**
	 * Search results are not indexed.
	 *
	 * @param array $robots Robots directives.
	 */
	public function robots( array $robots ): array {
		if ( 'search' === self::view() ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}
		return $robots;
	}
}
