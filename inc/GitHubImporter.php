<?php
/**
 * Creates an app from a public GitHub repository, and adds new releases to an app later.
 *
 * Text comes from fastlane metadata (if the repo has it) or the repo and its README; images are
 * sideloaded into the Media Library; versions are the newest releases with an .apk asset and point
 * at GitHub (RemoteApk), so no APK is stored on the site.
 *
 * @package apkexplorer
 * @author  Vincent Layte (https://vincelayte.me/)
 */

namespace APKX;

use APKX\Admin\Sanitizer;
use APKX\Admin\SettingsRegistry;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * GitHub importer.
 */
final class GitHubImporter {

	/** Lower-case "owner/repo" of an imported or synced app. */
	public const REPO_META = '_apkx_github_repo';

	private const MAX_RELEASES = 10;
	private const MAX_SHOTS    = 8;
	private const MAX_NOTES    = 20;

	/** API calls an import makes after the repo lookup: releases, file tree, README. */
	private const CALLS_AFTER_REPO = 3;

	/** Fastlane / F-Droid metadata folders, in order. */
	private const FASTLANE = [ 'fastlane/metadata/android/en-US', 'metadata/en-US', 'fastlane/metadata/android/en' ];

	/** Topics that say nothing about the app. */
	private const GENERIC_TOPICS = [ 'android', 'android-app', 'android-application', 'app', 'apk', 'kotlin', 'java', 'kotlin-android', 'jetpack-compose', 'gradle', 'mobile', 'open-source', 'opensource' ];

	private const IMAGE_HOSTS = [ 'raw.githubusercontent.com' ];

	/* ---------------------------------------------------------------- import */

	/**
	 * Create a draft app from a repository URL.
	 *
	 * @param string $url       Repository URL.
	 * @param int    $folder_id Folder term ID (0 = none).
	 * @return array{id: int, versions: int, screenshots: int, icon: bool}|WP_Error
	 */
	public static function import( string $url, int $folder_id ) {
		self::allow_time( 120 );

		$parsed = GitHub::parse_repo( $url );
		if ( ! $parsed ) {
			return new WP_Error( 'apkx_github_url', __( 'Enter a GitHub repository URL, like https://github.com/owner/repo.', 'apkexplorer' ) );
		}

		$repo = GitHub::api( 'repos/' . rawurlencode( $parsed['owner'] ) . '/' . rawurlencode( $parsed['repo'] ) );
		if ( is_wp_error( $repo ) ) {
			return $repo;
		}
		if ( ! empty( $repo['private'] ) ) {
			return new WP_Error( 'apkx_github_private', __( 'This repository is private. Only public repositories can be imported.', 'apkexplorer' ) );
		}

		// The file list and README calls fail quietly (they're optional), so running out of requests
		// part-way would create a half-empty draft. Stop now if the rest of the import can't finish.
		$rate = GitHub::last_rate();
		if ( $rate && $rate['remaining'] < self::CALLS_AFTER_REPO ) {
			return new WP_Error(
				'apkx_github_rate',
				sprintf(
					/* translators: 1: requests left, 2: time. */
					__( 'Only %1$d GitHub requests are left until %2$s, not enough to import this app (it needs 3 more). Nothing was created. A token (APKX_GITHUB_TOKEN in wp-config.php) raises the limit to 5,000 an hour.', 'apkexplorer' ),
					$rate['remaining'],
					wp_date( get_option( 'time_format' ), $rate['reset'] )
				),
				[ 'status' => 429 ]
			);
		}

		// Canonical names (the URL may use another case or an old name that GitHub redirects).
		[ $owner, $name ] = array_pad( explode( '/', (string) ( $repo['full_name'] ?? '' ), 2 ), 2, '' );
		if ( '' === $owner || '' === $name ) {
			return new WP_Error( 'apkx_github_json', __( 'GitHub sent an unexpected response.', 'apkexplorer' ) );
		}
		$full   = $owner . '/' . $name;
		$branch = (string) ( $repo['default_branch'] ?? 'main' );

		$existing = self::find( $full );
		if ( $existing ) {
			return new WP_Error(
				'apkx_github_exists',
				/* translators: %s: app title. */
				sprintf( __( 'This repository is already on the site as “%s”. Use “Update from GitHub” on that app to add new releases.', 'apkexplorer' ), get_the_title( $existing ) ),
				[ 'edit' => get_edit_post_link( $existing, 'raw' ) ]
			);
		}

		$releases = GitHub::api( 'repos/' . self::path( $full ) . '/releases?per_page=30' );
		if ( is_wp_error( $releases ) ) {
			return $releases;
		}

		$gradle = self::gradle_info( $owner, $name, $branch );
		$rows   = self::release_rows( $releases, $gradle['min_sdk'] );
		if ( ! $rows ) {
			return new WP_Error( 'apkx_github_no_apk', __( 'No published release of this repository has an .apk file attached, so there is nothing to download.', 'apkexplorer' ) );
		}

		$tree     = self::tree( $full, $branch );
		$fastlane = self::fastlane( $owner, $name, $branch, $tree );
		$title    = '' !== $fastlane['title'] ? $fastlane['title'] : self::humanise( $name, true );
		$excerpt  = '' !== $fastlane['short'] ? $fastlane['short'] : trim( (string) ( $repo['description'] ?? '' ) );
		$content  = self::readme_html( $owner, $name, $branch );
		if ( '' === $content && '' !== $fastlane['full'] ) {
			$content = wpautop( wp_kses_post( $fastlane['full'] ) );
		}

		$post_id = wp_insert_post(
			[
				'post_type'    => PostTypes::APP,
				'post_status'  => 'draft',
				'post_title'   => wp_strip_all_tags( $title ),
				'post_name'    => sanitize_title( $name ),
				'post_excerpt' => sanitize_textarea_field( $excerpt ),
				'post_content' => $content,
			],
			true
		);
		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}
		if ( $folder_id && term_exists( $folder_id, PostTypes::FOLDER ) ) {
			wp_set_object_terms( $post_id, [ $folder_id ], PostTypes::FOLDER );
		}

		// Images: icon, banner, screenshots. A missing or broken image is skipped. With no square
		// icon image in the repo (e.g. only a vector launcher icon), the icon stays empty and the
		// theme shows its generic APK tile.
		$slug = sanitize_title( $name );
		$icon = 0;
		foreach ( self::icon_paths( $fastlane['dir'], $tree ) as $path ) {
			$icon = self::sideload( GitHub::raw_url( $owner, $name, $branch, $path ), $slug . '-icon', $title . ' icon', $post_id, true );
			if ( $icon ) {
				break;
			}
		}
		if ( '' !== $fastlane['dir'] ) {
			foreach ( [ 'featureGraphic.png', 'featureGraphic.jpg' ] as $file ) {
				$banner = self::sideload( GitHub::raw_url( $owner, $name, $branch, $fastlane['dir'] . '/images/' . $file ), $slug . '-banner', $title, $post_id );
				if ( $banner ) {
					set_post_thumbnail( $post_id, $banner );
					break;
				}
			}
		}
		$shots = [];
		foreach ( self::screenshot_urls( $owner, $name, $branch, $fastlane['dir'], $tree, $content ) as $i => $shot ) {
			$id = self::sideload( $shot, $slug . '-screen-' . ( $i + 1 ), $title . ' screenshot ' . ( $i + 1 ), $post_id );
			if ( $id ) {
				$shots[] = $id;
			}
		}

		update_post_meta(
			$post_id,
			SettingsRegistry::APP_META,
			wp_slash(
				Sanitizer::section(
					'app',
					[
						'icon'          => $icon,
						'package'       => $gradle['package'],
						'github_url'    => 'https://github.com/' . $full,
						'features'      => self::features( (array) ( $repo['topics'] ?? [] ), $name ),
						'screenshots'   => $shots,
						'versions'      => $rows,
						'install_steps' => [],
						'changelog'     => '',
					]
				)
			)
		);
		self::remember( $post_id, $rows );
		update_post_meta( $post_id, self::REPO_META, strtolower( $full ) );
		Settings::flush();
		AppData::flush();

		return [
			'id'          => (int) $post_id,
			'versions'    => count( $rows ),
			'screenshots' => count( $shots ),
			'icon'        => (bool) $icon,
		];
	}

	/* ------------------------------------------------------------------ sync */

	/**
	 * Add the app's new GitHub releases at the top of Versions. Nothing else changes.
	 *
	 * @param int $post_id App ID.
	 * @return array{added: string[]}|WP_Error
	 */
	public static function sync( int $post_id ) {
		self::allow_time( 120 );

		$app    = Settings::app( $post_id );
		$parsed = GitHub::parse_repo( (string) $app['github_url'] );
		if ( ! $parsed ) {
			return new WP_Error( 'apkx_github_url', __( 'This app has no GitHub repository URL.', 'apkexplorer' ) );
		}
		$full = $parsed['owner'] . '/' . $parsed['repo'];

		$releases = GitHub::api( 'repos/' . self::path( $full ) . '/releases?per_page=30' );
		if ( is_wp_error( $releases ) ) {
			return $releases;
		}

		$raw      = get_post_meta( $post_id, SettingsRegistry::APP_META, true );
		$raw      = is_array( $raw ) ? $raw : [];
		$existing = array_values( array_filter( (array) ( $raw['versions'] ?? [] ), 'is_array' ) );
		$known    = array_map( static fn( array $r ): string => self::clean_version( (string) ( $r['version'] ?? '' ) ), $existing );
		$min_sdk  = (string) ( $existing[0]['min_sdk'] ?? '' );

		$new = array_values(
			array_filter(
				self::release_rows( $releases, $min_sdk ),
				static fn( array $r ): bool => ! in_array( $r['version'], $known, true )
			)
		);

		update_post_meta( $post_id, self::REPO_META, strtolower( $full ) );
		if ( ! $new ) {
			return [ 'added' => [] ];
		}

		$raw['versions'] = array_merge( $new, $existing );
		update_post_meta( $post_id, SettingsRegistry::APP_META, wp_slash( Sanitizer::section( 'app', $raw ) ) );
		self::remember( $post_id, $new );
		wp_update_post( [ 'ID' => $post_id ] ); // Bump "modified", so the app shows as updated.
		Settings::flush();
		AppData::flush();

		return [ 'added' => array_column( $new, 'version' ) ];
	}

	/* --------------------------------------------------------------- helpers */

	/**
	 * An app already linked to this repository (by import meta, or by its GitHub URL field).
	 *
	 * @param string $full "owner/repo".
	 */
	private static function find( string $full ): int {
		$key = strtolower( $full );
		$ids = get_posts(
			[
				'post_type'      => PostTypes::APP,
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => self::REPO_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- admin action, once.
				'meta_value'     => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- as above.
			]
		);
		if ( $ids ) {
			return (int) $ids[0];
		}
		$all = get_posts(
			[
				'post_type'      => PostTypes::APP,
				'post_status'    => 'any',
				'posts_per_page' => 500,
				'fields'         => 'ids',
			]
		);
		foreach ( $all as $id ) {
			$parsed = GitHub::parse_repo( (string) Settings::app( (int) $id )['github_url'] );
			if ( $parsed && strtolower( $parsed['owner'] . '/' . $parsed['repo'] ) === $key ) {
				return (int) $id;
			}
		}
		return 0;
	}

	/**
	 * "owner/repo" encoded for an API path.
	 *
	 * @param string $full "owner/repo".
	 */
	private static function path( string $full ): string {
		return implode( '/', array_map( 'rawurlencode', explode( '/', $full, 2 ) ) );
	}

	/**
	 * Version rows for the newest published releases that have an APK.
	 *
	 * @param mixed  $releases Releases from the API.
	 * @param string $min_sdk  Min SDK for every row ('' = unknown).
	 */
	private static function release_rows( $releases, string $min_sdk ): array {
		$rows = [];
		$seen = [];
		foreach ( is_array( $releases ) ? $releases : [] as $release ) {
			if ( count( $rows ) >= self::MAX_RELEASES ) {
				break;
			}
			if ( ! is_array( $release ) || ! empty( $release['draft'] ) || ! empty( $release['prerelease'] ) ) {
				continue;
			}
			$asset   = self::pick_apk( (array) ( $release['assets'] ?? [] ) );
			$version = self::clean_version( (string) ( $release['tag_name'] ?? '' ) );
			if ( ! $asset || '' === $version || isset( $seen[ $version ] ) ) {
				continue;
			}
			$seen[ $version ] = true;
			$date             = substr( (string) ( $release['published_at'] ?? '' ), 0, 10 );
			$rows[]           = [
				'version'      => $version,
				'version_code' => 0,
				'date'         => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? $date : '',
				'file'         => 0,
				'url'          => (string) $asset['browser_download_url'],
				'min_sdk'      => $min_sdk,
				'notes'        => self::notes( (string) ( $release['body'] ?? '' ) ),
				// Not part of the schema (the sanitiser drops them): used by remember().
				'_size'        => (int) ( $asset['size'] ?? 0 ),
				'_sha'         => RemoteApk::digest_sha( (string) ( $asset['digest'] ?? '' ) ),
			];
		}
		return $rows;
	}

	/**
	 * Save the size and SHA-256 of rows built from the release listing.
	 *
	 * @param int   $post_id App ID.
	 * @param array $rows    Rows from release_rows().
	 */
	private static function remember( int $post_id, array $rows ): void {
		foreach ( $rows as $row ) {
			RemoteApk::remember( $post_id, (string) $row['url'], (int) $row['_size'], (string) $row['_sha'] );
		}
	}

	/**
	 * A version string from a tag ("v1.2.0" → "1.2.0"), with the characters download URLs allow.
	 *
	 * @param string $tag Tag or version.
	 */
	private static function clean_version( string $tag ): string {
		$tag = (string) preg_replace( '/^v(?=\d)/i', '', trim( $tag ) );
		return (string) preg_replace( '/[^0-9A-Za-z._+-]/', '', $tag );
	}

	/**
	 * The APK to offer from a release: universal, else one without an ABI in its name,
	 * else arm64, else the largest. Debug builds only when there is nothing else.
	 *
	 * @param array $assets Release assets.
	 */
	private static function pick_apk( array $assets ): ?array {
		$apks = array_values(
			array_filter(
				$assets,
				static fn( $a ): bool => is_array( $a )
					&& preg_match( '/\.apk$/i', (string) ( $a['name'] ?? '' ) )
					&& RemoteApk::valid( $a['browser_download_url'] ?? '' )
					&& 'uploaded' === ( $a['state'] ?? 'uploaded' )
			)
		);
		if ( ! $apks ) {
			return null;
		}
		$release = array_values( array_filter( $apks, static fn( array $a ): bool => ! preg_match( '/debug/i', $a['name'] ) ) );
		if ( $release ) {
			$apks = $release;
		}
		foreach ( $apks as $a ) {
			if ( false !== stripos( $a['name'], 'universal' ) ) {
				return $a;
			}
		}
		$plain = array_values( array_filter( $apks, static fn( array $a ): bool => ! preg_match( '/arm64|armeabi|armv7|armv8|x86|mips/i', $a['name'] ) ) );
		if ( $plain ) {
			return self::largest( $plain );
		}
		foreach ( $apks as $a ) {
			if ( preg_match( '/arm64|armv8/i', $a['name'] ) ) {
				return $a;
			}
		}
		return self::largest( $apks );
	}

	/**
	 * The largest asset.
	 *
	 * @param array $assets Assets.
	 */
	private static function largest( array $assets ): array {
		usort( $assets, static fn( array $a, array $b ): int => (int) ( $b['size'] ?? 0 ) <=> (int) ( $a['size'] ?? 0 ) );
		return $assets[0];
	}

	/**
	 * Release notes as plain lines (markdown, HTML and the "Full Changelog" link removed).
	 *
	 * @param string $markdown Release body.
	 */
	private static function notes( string $markdown ): string {
		$text  = wp_strip_all_tags( str_replace( [ "\r\n", "\r" ], "\n", $markdown ) );
		$lines = [];
		foreach ( explode( "\n", $text ) as $line ) {
			$line = (string) preg_replace( '/!\[[^\]]*\]\([^)]*\)/', '', $line );        // Images.
			$line = (string) preg_replace( '/\[([^\]]*)\]\([^)]*\)/', '$1', $line );     // Links → text.
			$line = (string) preg_replace( '/^\s{0,3}(#{1,6}|>|[-*+]|\d+[.)])\s+/', '', $line ); // Headings, quotes, lists.
			$line = trim( str_replace( [ '**', '__', '`' ], '', $line ) );
			if ( '' === $line || preg_match( '/^(full changelog|-{3,}|\*{3,}|_{3,})/i', $line ) ) {
				continue;
			}
			$lines[] = mb_substr( $line, 0, 200 );
			if ( count( $lines ) >= self::MAX_NOTES ) {
				break;
			}
		}
		return implode( "\n", array_unique( $lines ) );
	}

	/**
	 * Package name and min SDK from the app module's Gradle file.
	 *
	 * @param string $owner  Owner.
	 * @param string $repo   Repo.
	 * @param string $branch Branch.
	 * @return array{package: string, min_sdk: string}
	 */
	private static function gradle_info( string $owner, string $repo, string $branch ): array {
		$out = [
			'package' => '',
			'min_sdk' => '',
		];
		foreach ( [ 'app/build.gradle.kts', 'app/build.gradle' ] as $file ) {
			$gradle = GitHub::raw( $owner, $repo, $branch, $file );
			if ( null === $gradle ) {
				continue;
			}
			if ( preg_match( '/\bapplicationId\s*=?\s*["\']([A-Za-z][\w]*(?:\.[A-Za-z_][\w]*)+)["\']/', $gradle, $m )
				|| preg_match( '/\bnamespace\s*=?\s*["\']([A-Za-z][\w]*(?:\.[A-Za-z_][\w]*)+)["\']/', $gradle, $m ) ) {
				$out['package'] = $m[1];
			}
			if ( preg_match( '/\bminSdk(?:Version)?\s*(?:=\s*|\(\s*|\s+)(\d{2})\b/', $gradle, $m ) ) {
				$out['min_sdk'] = $m[1];
			}
			break;
		}
		return $out;
	}

	/**
	 * Fastlane / F-Droid texts, from the first metadata folder that has any.
	 *
	 * @param string $owner  Owner.
	 * @param string $repo   Repo.
	 * @param string $branch Branch.
	 * @param array  $tree   From tree().
	 * @return array{dir: string, title: string, short: string, full: string}
	 */
	private static function fastlane( string $owner, string $repo, string $branch, array $tree ): array {
		$first = static fn( ?string $text ): string => null === $text ? '' : trim( (string) strtok( trim( $text ), "\n" ) );
		foreach ( self::FASTLANE as $dir ) {
			if ( $tree['complete'] && ! self::tree_has_dir( $tree, $dir ) ) {
				continue; // Not in the repo: skip the raw requests.
			}
			$short = GitHub::raw( $owner, $repo, $branch, $dir . '/short_description.txt' );
			$title = GitHub::raw( $owner, $repo, $branch, $dir . '/title.txt' );
			if ( null === $short && null === $title ) {
				continue;
			}
			return [
				'dir'   => $dir,
				'title' => mb_substr( $first( $title ), 0, 100 ),
				'short' => mb_substr( $first( $short ), 0, 300 ),
				'full'  => trim( (string) GitHub::raw( $owner, $repo, $branch, $dir . '/full_description.txt' ) ),
			];
		}
		return [
			'dir'   => '',
			'title' => '',
			'short' => '',
			'full'  => '',
		];
	}

	/**
	 * The README rendered by GitHub, with relative links made absolute, as safe post HTML.
	 *
	 * @param string $owner  Owner.
	 * @param string $repo   Repo.
	 * @param string $branch Branch.
	 */
	private static function readme_html( string $owner, string $repo, string $branch ): string {
		$html = GitHub::api( 'repos/' . self::path( $owner . '/' . $repo ) . '/readme', 'application/vnd.github.html+json' );
		if ( ! is_string( $html ) || '' === trim( $html ) ) {
			return '';
		}
		$html = (string) preg_replace_callback(
			'/\b(src|href)="([^"]*)"/i',
			static function ( array $m ) use ( $owner, $repo, $branch ): string {
				$url = html_entity_decode( $m[2] );
				if ( '' === $url || preg_match( '#^([a-z][a-z0-9+.-]*:|//|\#)#i', $url ) ) {
					return $m[0];
				}
				$path = ltrim( (string) preg_replace( '#^\./#', '', $url ), '/' );
				$abs  = 'src' === strtolower( $m[1] )
					? GitHub::raw_url( $owner, $repo, $branch, $path )
					: 'https://github.com/' . rawurlencode( $owner ) . '/' . rawurlencode( $repo ) . '/blob/' . rawurlencode( $branch ) . '/' . $path;
				return $m[1] . '="' . esc_url( $abs ) . '"';
			},
			$html
		);
		return trim( wp_kses_post( $html ) );
	}

	/**
	 * Every file path in the repo (one API call), without build output and VCS folders.
	 * 'complete' is false when GitHub truncated the list or the call failed.
	 *
	 * @param string $full   "owner/repo".
	 * @param string $branch Branch.
	 * @return array{paths: string[], complete: bool}
	 */
	private static function tree( string $full, string $branch ): array {
		$data = GitHub::api( 'repos/' . self::path( $full ) . '/git/trees/' . rawurlencode( $branch ) . '?recursive=1' );
		if ( ! is_array( $data ) || ! isset( $data['tree'] ) || ! is_array( $data['tree'] ) ) {
			return [
				'paths'    => [],
				'complete' => false,
			];
		}
		$paths = [];
		foreach ( $data['tree'] as $item ) {
			$path = is_array( $item ) && 'blob' === ( $item['type'] ?? '' ) ? (string) ( $item['path'] ?? '' ) : '';
			if ( '' !== $path && ! preg_match( '#(^|/)(build|\.git|\.gradle|node_modules|\.idea)/#', $path ) ) {
				$paths[] = $path;
			}
		}
		return [
			'paths'    => $paths,
			'complete' => empty( $data['truncated'] ),
		];
	}

	/**
	 * Whether the tree has any file under a folder.
	 *
	 * @param array  $tree From tree().
	 * @param string $dir  Folder.
	 */
	private static function tree_has_dir( array $tree, string $dir ): bool {
		foreach ( $tree['paths'] as $path ) {
			if ( str_starts_with( $path, $dir . '/' ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Icon candidates in order: fastlane icon, Android Studio's 512 px Play Store icon, launcher
	 * icons (highest density first), then images named icon/logo. Vector icons (XML) can't be shown,
	 * so they're not candidates; sideload() also rejects images that aren't roughly square.
	 *
	 * @param string $fastlane Fastlane folder ('' = none).
	 * @param array  $tree     From tree().
	 * @return string[] Repo paths, best first (at most 8).
	 */
	private static function icon_paths( string $fastlane, array $tree ): array {
		$known = [];
		if ( '' !== $fastlane ) {
			$known[] = $fastlane . '/images/icon.png';
		}
		$known[] = 'app/src/main/ic_launcher-playstore.png';
		$known[] = 'app/src/main/ic_launcher-web.png';
		foreach ( [ 'ic_launcher', 'ic_launcher_round' ] as $icon ) {
			foreach ( [ 'mipmap-xxxhdpi', 'mipmap-xxhdpi' ] as $density ) {
				foreach ( [ 'png', 'webp' ] as $ext ) {
					$known[] = "app/src/main/res/{$density}/{$icon}.{$ext}";
				}
			}
		}
		if ( ! $tree['complete'] ) {
			return array_slice( $known, 0, 8 ); // No file list: try the usual places.
		}

		$ranked = [];
		foreach ( $tree['paths'] as $path ) {
			$lower = strtolower( $path );
			$base  = basename( $lower );
			if ( ! preg_match( '/\.(png|webp|jpe?g)$/', $base ) ) {
				continue;
			}
			if ( '' !== $fastlane && strtolower( $fastlane . '/images/icon.png' ) === $lower ) {
				$rank = 0;
			} elseif ( preg_match( '/^ic_launcher[\w-]*-(playstore|web)\.png$/', $base ) ) {
				$rank = 1;
			} elseif ( preg_match( '#/mipmap-(xxx|xx|x)hdpi[^/]*/ic_launcher(_round)?\.(png|webp)$#', $lower, $m ) ) {
				$rank = 2 + strlen( 'xxx' ) - strlen( $m[1] ) + ( empty( $m[2] ) ? 0 : 0.5 ); // xxxhdpi 2, xxhdpi 3, xhdpi 4.
			} elseif ( preg_match( '/^(icon|app[_-]?icon|ic[_-]?launcher|logo|app[_-]?logo)\.(png|webp|jpe?g)$/', $base ) && ! str_contains( $lower, 'screenshot' ) ) {
				$rank = 6;
			} else {
				continue;
			}
			// Prefer the app module, then shallower paths.
			$ranked[ $path ] = [ $rank, str_starts_with( $lower, 'app/' ) ? 0 : 1, substr_count( $path, '/' ) ];
		}
		uasort( $ranked, static fn( array $a, array $b ): int => $a <=> $b );
		return array_slice( array_keys( $ranked ), 0, 8 );
	}

	/**
	 * Screenshot URLs: fastlane phoneScreenshots, else a screenshots/ (or screens/) folder.
	 * Ordered as the README shows them (the author's order), then by name.
	 *
	 * @param string $owner    Owner.
	 * @param string $repo     Repo.
	 * @param string $branch   Branch.
	 * @param string $fastlane Fastlane folder ('' = none).
	 * @param array  $tree     From tree().
	 * @param string $readme   README HTML ('' = none).
	 * @return string[]
	 */
	private static function screenshot_urls( string $owner, string $repo, string $branch, string $fastlane, array $tree, string $readme = '' ): array {
		$image = static fn( string $p ): bool => (bool) preg_match( '/\.(png|jpe?g|webp)$/i', $p );
		$found = [];
		if ( '' !== $fastlane ) {
			$found = array_filter( $tree['paths'], static fn( string $p ): bool => str_starts_with( $p, $fastlane . '/images/phoneScreenshots/' ) && $image( $p ) );
		}
		if ( ! $found ) {
			$found = array_filter(
				$tree['paths'],
				static fn( string $p ): bool => $image( $p )
					&& (bool) preg_match( '#(^|/)(screenshots?|screens)/[^/]+$#i', $p )
					&& ! preg_match( '#(tablet|tv|wear)#i', $p )
			);
		}
		$found = array_values( $found );
		usort(
			$found,
			static function ( string $a, string $b ) use ( $readme ): int {
				$pa = '' !== $readme ? strpos( $readme, rawurlencode( basename( $a ) ) ) : false;
				$pb = '' !== $readme ? strpos( $readme, rawurlencode( basename( $b ) ) ) : false;
				if ( false !== $pa || false !== $pb ) {
					return ( false === $pa ? PHP_INT_MAX : $pa ) <=> ( false === $pb ? PHP_INT_MAX : $pb );
				}
				return strnatcasecmp( $a, $b );
			}
		);
		return array_map(
			static fn( string $p ): string => GitHub::raw_url( $owner, $repo, $branch, $p ),
			array_slice( array_values( $found ), 0, self::MAX_SHOTS )
		);
	}

	/**
	 * Download an image into the Media Library, attached to the app. 0 when it fails.
	 *
	 * @param string $url     Image URL (GitHub hosts only).
	 * @param string $base    File name without extension.
	 * @param string $title   Attachment title.
	 * @param int    $post_id App ID.
	 * @param bool   $square  Only accept a roughly square image of at least 96 px (icons).
	 */
	private static function sideload( string $url, string $base, string $title, int $post_id, bool $square = false ): int {
		if ( ! in_array( strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ), self::IMAGE_HOSTS, true ) ) {
			return 0;
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$tmp = download_url( $url, 30 );
		if ( is_wp_error( $tmp ) ) {
			return 0;
		}
		if ( $square ) {
			$size  = @getimagesize( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- not an image is a normal "no".
			$ratio = $size && $size[1] ? $size[0] / $size[1] : 0;
			if ( ! $size || $size[0] < 96 || $ratio < 0.8 || $ratio > 1.25 ) {
				wp_delete_file( $tmp );
				return 0;
			}
		}
		$ext  = strtolower( (string) pathinfo( (string) wp_parse_url( $url, PHP_URL_PATH ), PATHINFO_EXTENSION ) );
		$ext  = in_array( $ext, [ 'png', 'jpg', 'jpeg', 'webp', 'gif' ], true ) ? $ext : 'png';
		$file = [
			'name'     => sanitize_file_name( $base . '.' . $ext ),
			'tmp_name' => $tmp,
		];
		$id = media_handle_sideload( $file, $post_id, $title );
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $tmp );
			return 0;
		}
		if ( ! wp_attachment_is_image( $id ) ) {
			wp_delete_attachment( $id, true );
			return 0;
		}
		return (int) $id;
	}

	/**
	 * Feature chips from repository topics.
	 *
	 * @param array  $topics Topics.
	 * @param string $repo   Repo name (a topic that only repeats it is dropped).
	 * @return string[]
	 */
	private static function features( array $topics, string $repo ): array {
		$out  = [];
		$self = strtolower( (string) preg_replace( '/[^a-z0-9]/i', '', $repo ) );
		foreach ( $topics as $topic ) {
			$topic = strtolower( (string) $topic );
			if ( '' === $topic || in_array( $topic, self::GENERIC_TOPICS, true ) || preg_replace( '/[^a-z0-9]/', '', $topic ) === $self ) {
				continue;
			}
			$out[] = self::humanise( $topic, false );
			if ( count( $out ) >= 8 ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * Give this request at least $seconds to run. Never lowers a higher (or unlimited) limit set on the host.
	 *
	 * @param int $seconds Minimum seconds.
	 */
	private static function allow_time( int $seconds ): void {
		$current = (int) ini_get( 'max_execution_time' );
		if ( 0 !== $current && $current < $seconds ) {
			@set_time_limit( $seconds ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- may be disabled on the host.
		}
	}

	/**
	 * "layte-phone_beacon" → "Layte Phone Beacon" (words) or "Layte phone beacon".
	 *
	 * @param string $name  Name.
	 * @param bool   $words Capitalise every word.
	 */
	private static function humanise( string $name, bool $words ): string {
		$text = trim( (string) preg_replace( '/[-_\s]+/', ' ', $name ) );
		return $words ? ucwords( $text ) : ucfirst( $text );
	}
}
