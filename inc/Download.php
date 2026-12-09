<?php
/**
 * GET /download/{slug}/[{version}/] (DESIGN.md §11.2): count, then 302 to the APK.
 *
 * The version must match a row of the app's Versions; a file path, attachment ID or URL is never
 * taken from the request. The target is the row's uploaded APK (headers from uploads/apk/.htaccess,
 * AppData::write_htaccess()) or, without one, the row's https download URL (e.g. GitHub).
 *
 * @package apkexplorer
 * @author  Vincent Layte (https://vincelayte.me/)
 */

namespace APKX;

defined( 'ABSPATH' ) || exit;

/**
 * Download handler.
 */
final class Download {

	private const BOTS = '/bot|crawl|spider|slurp|preview|facebookexternalhit|embedly|whatsapp|telegram|discord|curl|wget|python-requests|headless/i';

	/**
	 * Register hooks.
	 */
	public function hooks(): void {
		// Before redirect_canonical (10) and Spa::respond (99).
		add_action( 'template_redirect', [ $this, 'handle' ], 1 );
	}

	/**
	 * Handle a download request.
	 */
	public function handle(): void {
		$slug = (string) get_query_var( 'apkx_download' );
		if ( '' === $slug ) {
			return;
		}

		$app = get_page_by_path( sanitize_title( $slug ), OBJECT, PostTypes::APP );
		$url = '';
		if ( $app && 'publish' === $app->post_status ) {
			$row = self::find_version( (int) $app->ID, (string) get_query_var( 'apkx_version' ) );
			$url = $row ? self::target( $row ) : '';
		}

		if ( ! $url ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
			return;
		}

		if ( self::countable( (int) $app->ID ) ) {
			AppData::increment( (int) $app->ID );
		}

		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow' );
		wp_redirect( $url, 302 ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- our own upload URL (may be on a CDN host) or the row's saved https URL (e.g. GitHub); never taken from the request.
		exit;
	}

	/**
	 * Where a Versions row downloads from: the uploaded APK, else its https URL.
	 *
	 * @param array $row Versions row.
	 */
	private static function target( array $row ): string {
		$file = (int) ( $row['file'] ?? 0 );
		if ( $file ) {
			return (string) wp_get_attachment_url( $file );
		}
		return RemoteApk::valid( $row['url'] ?? '' ) ? (string) $row['url'] : '';
	}

	/**
	 * Whether a Versions row has something to download.
	 *
	 * @param array $row Versions row.
	 */
	private static function has_target( array $row ): bool {
		return ! empty( $row['file'] ) || RemoteApk::valid( $row['url'] ?? '' );
	}

	/**
	 * The Versions row for a version string ('' = the latest row that has a file).
	 *
	 * @param int    $app_id  App ID.
	 * @param string $version Requested version.
	 */
	public static function find_version( int $app_id, string $version ): ?array {
		$version = (string) preg_replace( '/[^0-9A-Za-z._+-]/', '', $version );
		foreach ( (array) Settings::app( $app_id )['versions'] as $row ) {
			if ( ! is_array( $row ) || ! self::has_target( $row ) ) {
				continue;
			}
			if ( '' === $version || (string) ( $row['version'] ?? '' ) === $version ) {
				return $row;
			}
		}
		return null;
	}

	/**
	 * Count real downloads only: GET, not a bot, not someone who can edit the app.
	 *
	 * @param int $app_id App ID.
	 */
	private static function countable( int $app_id ): bool {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
		$agent  = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		if ( 'GET' !== $method || '' === $agent || preg_match( self::BOTS, $agent ) ) {
			return false;
		}
		return ! current_user_can( 'edit_post', $app_id );
	}
}
