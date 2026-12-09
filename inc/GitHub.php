<?php
/**
 * Minimal GitHub client for the importer and remote APK lookups: the REST API (with the optional
 * APKX_GITHUB_TOKEN, like the Updater) and raw.githubusercontent.com for repository files.
 *
 * @package apkexplorer
 * @author  Vincent Layte (https://vincelayte.me/)
 */

namespace APKX;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * GitHub HTTP helpers.
 */
final class GitHub {

	private const API     = 'https://api.github.com/';
	private const RAW     = 'https://raw.githubusercontent.com/';
	private const TIMEOUT = 15;
	private const NAME    = '/^[A-Za-z0-9_.-]{1,100}$/';

	/**
	 * Rate limit from the last API response: remaining, limit, reset (Unix time).
	 *
	 * @var array{remaining: int, limit: int, reset: int}|null
	 */
	private static ?array $rate = null;

	/**
	 * Rate limit seen on the last API response (null before any call).
	 *
	 * @return array{remaining: int, limit: int, reset: int}|null
	 */
	public static function last_rate(): ?array {
		return self::$rate;
	}

	/**
	 * The core API rate limit right now (this call doesn't count against it).
	 *
	 * @return array{remaining: int, limit: int, reset: int, token: bool}|WP_Error
	 */
	public static function limits() {
		$data = self::api( 'rate_limit' );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		$core = (array) ( $data['resources']['core'] ?? [] );
		return [
			'remaining' => (int) ( $core['remaining'] ?? 0 ),
			'limit'     => (int) ( $core['limit'] ?? 0 ),
			'reset'     => (int) ( $core['reset'] ?? 0 ),
			'token'     => self::has_token(),
		];
	}

	/**
	 * Whether APKX_GITHUB_TOKEN is set.
	 */
	public static function has_token(): bool {
		return defined( 'APKX_GITHUB_TOKEN' ) && '' !== (string) constant( 'APKX_GITHUB_TOKEN' );
	}

	/**
	 * Owner and repo from a github.com URL ("https://github.com/o/r", ".git" and extra path allowed).
	 *
	 * @param string $url URL.
	 * @return array{owner: string, repo: string}|null
	 */
	public static function parse_repo( string $url ): ?array {
		$url = trim( $url );
		if ( ! preg_match( '#^(?:https?://)?(?:www\.)?github\.com/([^/?\#]+)/([^/?\#]+)#i', $url, $m ) ) {
			return null;
		}
		$owner = $m[1];
		$repo  = (string) preg_replace( '/\.git$/i', '', $m[2] );
		if ( ! preg_match( self::NAME, $owner ) || ! preg_match( self::NAME, $repo ) || in_array( $repo, [ '.', '..' ], true ) ) {
			return null;
		}
		return [
			'owner' => $owner,
			'repo'  => $repo,
		];
	}

	/**
	 * GET an API path ("repos/o/r/releases"). JSON responses are decoded; others return the body.
	 *
	 * @param string $path   API path, without the leading slash.
	 * @param string $accept Accept header.
	 * @return array|string|WP_Error
	 */
	public static function api( string $path, string $accept = 'application/vnd.github+json' ) {
		$headers = [
			'Accept'               => $accept,
			'X-GitHub-Api-Version' => '2022-11-28',
			'User-Agent'           => 'apkexplorer',
		];
		if ( self::has_token() ) {
			$headers['Authorization'] = 'Bearer ' . constant( 'APKX_GITHUB_TOKEN' );
		}

		$response = wp_remote_get(
			self::API . ltrim( $path, '/' ),
			[
				'timeout' => self::TIMEOUT,
				'headers' => $headers,
			]
		);
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'apkx_github_http', sprintf( /* translators: %s: error message. */ __( 'Could not reach GitHub: %s', 'apkexplorer' ), $response->get_error_message() ) );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = (string) wp_remote_retrieve_body( $response );
		if ( '' !== (string) wp_remote_retrieve_header( $response, 'x-ratelimit-limit' ) ) {
			self::$rate = [
				'remaining' => (int) wp_remote_retrieve_header( $response, 'x-ratelimit-remaining' ),
				'limit'     => (int) wp_remote_retrieve_header( $response, 'x-ratelimit-limit' ),
				'reset'     => (int) wp_remote_retrieve_header( $response, 'x-ratelimit-reset' ),
			];
		}
		if ( 404 === $code ) {
			return new WP_Error( 'apkx_github_404', __( 'Not found on GitHub. Check the URL; only public repositories work.', 'apkexplorer' ) );
		}
		if ( 429 === $code || ( 403 === $code && '0' === (string) wp_remote_retrieve_header( $response, 'x-ratelimit-remaining' ) ) ) {
			$reset = self::$rate['reset'] ?? 0;
			return new WP_Error(
				'apkx_github_rate',
				$reset
					/* translators: %s: time. */
					? sprintf( __( 'GitHub rate limit reached. It resets at %s. A token (APKX_GITHUB_TOKEN in wp-config.php) raises the limit from 60 to 5,000 requests an hour.', 'apkexplorer' ), wp_date( get_option( 'time_format' ), $reset ) )
					: __( 'GitHub rate limit reached. Try again later, or define APKX_GITHUB_TOKEN in wp-config.php for 5,000 requests an hour.', 'apkexplorer' ),
				[ 'status' => 429 ]
			);
		}
		if ( 200 !== $code ) {
			/* translators: %d: HTTP status code. */
			return new WP_Error( 'apkx_github_status', sprintf( __( 'GitHub answered with HTTP %d.', 'apkexplorer' ), $code ) );
		}

		if ( str_contains( $accept, 'json' ) && ! str_contains( $accept, 'html' ) ) {
			$data = json_decode( $body, true );
			return is_array( $data ) ? $data : new WP_Error( 'apkx_github_json', __( 'GitHub sent an unexpected response.', 'apkexplorer' ) );
		}
		return $body;
	}

	/**
	 * A file from a repository branch, or null when it doesn't exist.
	 *
	 * @param string $owner  Owner.
	 * @param string $repo   Repo.
	 * @param string $branch Branch.
	 * @param string $path   File path in the repo.
	 */
	public static function raw( string $owner, string $repo, string $branch, string $path ): ?string {
		$response = wp_remote_get(
			self::raw_url( $owner, $repo, $branch, $path ),
			[
				'timeout' => self::TIMEOUT,
				'headers' => [ 'User-Agent' => 'apkexplorer' ],
			]
		);
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return null;
		}
		return (string) wp_remote_retrieve_body( $response );
	}

	/**
	 * raw.githubusercontent.com URL of a repository file.
	 *
	 * @param string $owner  Owner.
	 * @param string $repo   Repo.
	 * @param string $branch Branch.
	 * @param string $path   File path in the repo.
	 */
	public static function raw_url( string $owner, string $repo, string $branch, string $path ): string {
		$encode = static fn( string $p ): string => implode( '/', array_map( 'rawurlencode', explode( '/', trim( $p, '/' ) ) ) );
		return self::RAW . rawurlencode( $owner ) . '/' . rawurlencode( $repo ) . '/' . $encode( $branch ) . '/' . $encode( $path );
	}
}
