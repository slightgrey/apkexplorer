<?php
/**
 * APKs hosted elsewhere (a version row's `url`, usually a GitHub release asset).
 *
 * Nothing is downloaded: when the app is saved, the size and SHA-256 are read once from the
 * GitHub REST API (release asset `size` and `digest`), or the size from a HEAD request for other
 * hosts, and kept in the app's post meta. Pages only read that meta, never the network.
 *
 * @package apkexplorer
 * @author  Vincent Layte (https://vincelayte.me/)
 */

namespace APKX;

defined( 'ABSPATH' ) || exit;

/**
 * Remote APK info.
 */
final class RemoteApk {

	public const META = '_apkx_remote';

	private const TIMEOUT = 10;

	/**
	 * Whether a URL can be used as a download target (https only).
	 *
	 * @param mixed $url URL.
	 */
	public static function valid( mixed $url ): bool {
		return is_string( $url ) && '' !== $url && 'https' === strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) ) && '' !== (string) wp_parse_url( $url, PHP_URL_HOST );
	}

	/**
	 * Saved size and SHA-256 of a remote APK.
	 *
	 * @param int    $app_id App ID.
	 * @param string $url    Download URL.
	 * @return array{size: int, sha256: string}
	 */
	public static function info( int $app_id, string $url ): array {
		$saved = self::saved( $app_id );
		$entry = $saved[ md5( $url ) ] ?? [];
		return [
			'size'   => (int) ( $entry['size'] ?? 0 ),
			'sha256' => (string) ( $entry['sha256'] ?? '' ),
		];
	}

	/**
	 * Look up the URLs an app uses (on save). Known URLs with a size are not fetched again;
	 * URLs the app no longer uses are dropped.
	 *
	 * @param int      $app_id App ID.
	 * @param string[] $urls   Download URLs.
	 */
	public static function refresh( int $app_id, array $urls ): void {
		$saved = self::saved( $app_id );
		$next  = [];
		foreach ( array_unique( array_filter( $urls, [ self::class, 'valid' ] ) ) as $url ) {
			$key   = md5( $url );
			$known = ! empty( $saved[ $key ]['size'] );
			// A /releases/latest/ URL points at a different file after each release: check it again.
			if ( $known && ! str_contains( $url, '/releases/latest/' ) ) {
				$next[ $key ] = $saved[ $key ];
				continue;
			}
			$found        = self::lookup( $url );
			$next[ $key ] = $found['size'] || ! $known
				? array_merge( [ 'url' => $url ], $found, [ 'checked' => time() ] )
				: $saved[ $key ]; // Lookup failed (rate limit, offline): keep what we had.
		}

		if ( $next ) {
			update_post_meta( $app_id, self::META, $next );
		} else {
			delete_post_meta( $app_id, self::META );
		}
	}

	/**
	 * Save one URL's size and SHA-256 that are already known (e.g. from a release listing),
	 * so the next refresh() keeps them without asking GitHub again.
	 *
	 * @param int    $app_id App ID.
	 * @param string $url    Download URL.
	 * @param int    $size   Size in bytes.
	 * @param string $sha    SHA-256 (hex) or ''.
	 */
	public static function remember( int $app_id, string $url, int $size, string $sha ): void {
		if ( ! self::valid( $url ) ) {
			return;
		}
		$saved               = self::saved( $app_id );
		$saved[ md5( $url ) ] = [
			'url'     => $url,
			'size'    => $size,
			'sha256'  => preg_match( '/^[0-9a-f]{64}$/', $sha ) ? $sha : '',
			'checked' => time(),
		];
		update_post_meta( $app_id, self::META, $saved );
	}

	/**
	 * The hex SHA-256 from a GitHub asset digest ("sha256:…"), or ''.
	 *
	 * @param string $digest Digest.
	 */
	public static function digest_sha( string $digest ): string {
		$sha = str_starts_with( $digest, 'sha256:' ) ? strtolower( substr( $digest, 7 ) ) : '';
		return preg_match( '/^[0-9a-f]{64}$/', $sha ) ? $sha : '';
	}

	/**
	 * Saved entries of an app.
	 *
	 * @param int $app_id App ID.
	 */
	private static function saved( int $app_id ): array {
		$saved = get_post_meta( $app_id, self::META, true );
		return is_array( $saved ) ? $saved : [];
	}

	/**
	 * Size and SHA-256 of one URL: from GitHub for a release asset, else the size from HEAD.
	 *
	 * @param string $url Download URL.
	 * @return array{size: int, sha256: string}
	 */
	private static function lookup( string $url ): array {
		$github = self::github( $url );
		if ( $github['size'] ) {
			return $github;
		}
		return [
			'size'   => self::head_size( $url ),
			'sha256' => '',
		];
	}

	/**
	 * Release asset info for github.com/{owner}/{repo}/releases/download/{tag}/{name}
	 * or …/releases/latest/download/{name}.
	 *
	 * @param string $url Download URL.
	 * @return array{size: int, sha256: string}
	 */
	private static function github( string $url ): array {
		$none = [
			'size'   => 0,
			'sha256' => '',
		];
		if ( 'github.com' !== strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) ) {
			return $none;
		}
		$path = (string) wp_parse_url( $url, PHP_URL_PATH );
		if ( preg_match( '#^/([^/]+)/([^/]+)/releases/latest/download/([^/]+)$#', $path, $m ) ) {
			$endpoint = sprintf( 'repos/%s/%s/releases/latest', $m[1], $m[2] );
			$name     = rawurldecode( $m[3] );
		} elseif ( preg_match( '#^/([^/]+)/([^/]+)/releases/download/([^/]+)/([^/]+)$#', $path, $m ) ) {
			$endpoint = sprintf( 'repos/%s/%s/releases/tags/%s', $m[1], $m[2], $m[3] );
			$name     = rawurldecode( $m[4] );
		} else {
			return $none;
		}

		$release = GitHub::api( $endpoint );
		if ( ! is_array( $release ) ) {
			return $none;
		}
		foreach ( (array) ( $release['assets'] ?? [] ) as $asset ) {
			if ( ! is_array( $asset ) || ( $asset['name'] ?? '' ) !== $name ) {
				continue;
			}
			return [
				'size'   => (int) ( $asset['size'] ?? 0 ),
				'sha256' => self::digest_sha( (string) ( $asset['digest'] ?? '' ) ),
			];
		}
		return $none;
	}

	/**
	 * Content-Length from a HEAD request (redirects followed).
	 *
	 * @param string $url Download URL.
	 */
	private static function head_size( string $url ): int {
		$response = wp_safe_remote_head(
			$url,
			[
				'timeout'     => self::TIMEOUT,
				'redirection' => 5,
				'headers'     => [ 'User-Agent' => 'apkexplorer' ],
			]
		);
		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return 0;
		}
		$length = wp_remote_retrieve_header( $response, 'content-length' );
		return (int) ( is_array( $length ) ? end( $length ) : $length );
	}
}
