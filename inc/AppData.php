<?php
/**
 * App data for the SPA and the REST API (DESIGN.md §10): the flat app payload, computed file
 * size and SHA-256, the download counter, APK uploads, the folder tree and the sidebar menu.
 *
 * @package apkexplorer
 * @author  Vincent Layte (https://vincelayte.me/)
 */

namespace APKX;

defined( 'ABSPATH' ) || exit;

/**
 * Builds and caches app payloads.
 */
final class AppData {

	public const DOWNLOADS   = '_apkx_downloads';
	public const SHA_META    = '_apkx_sha256';
	public const APK_MIME    = 'application/vnd.android.package-archive';
	private const APK_SUBDIR = 'apk';

	/**
	 * Payload cache per request: "id:full" → array.
	 *
	 * @var array<string, array>
	 */
	private static array $cache = [];

	/**
	 * Whether the upload in progress is an APK (switches the upload folder).
	 *
	 * @var bool
	 */
	private static bool $apk_upload = false;

	/**
	 * Register hooks.
	 */
	public function hooks(): void {
		add_action( 'rest_api_init', [ $this, 'rest_fields' ] );
		add_filter( 'upload_mimes', [ $this, 'mimes' ] );
		add_filter( 'wp_check_filetype_and_ext', [ $this, 'check_apk' ], 10, 4 );
		// Media Library uploads and sideloads (e.g. media_handle_sideload) both go through these.
		add_filter( 'wp_handle_upload_prefilter', [ $this, 'before_upload' ] );
		add_filter( 'wp_handle_sideload_prefilter', [ $this, 'before_upload' ] );
		add_filter( 'wp_handle_upload', [ $this, 'after_upload' ] );
		add_filter( 'wp_handle_sideload', [ $this, 'after_upload' ] );
		add_filter( 'upload_dir', [ $this, 'upload_dir' ] );
	}

	/* ------------------------------------------------------------------ REST */

	/**
	 * Flat REST fields on /wp/v2/apk_app, so the SPA needs no extra calls (§10.5).
	 */
	public function rest_fields(): void {
		$keys = [ 'icon_url', 'featured_image_url', 'version', 'version_code', 'package', 'min_sdk', 'size_bytes', 'size_human', 'download_url', 'sha256', 'download_count', 'categories', 'versions', 'screenshots', 'install_steps', 'features', 'changelog_html', 'github_url' ];
		foreach ( $keys as $key ) {
			register_rest_field(
				PostTypes::APP,
				$key,
				[
					'get_callback' => static fn( array $post ) => self::payload( (int) $post['id'], true )[ $key ] ?? null,
					'schema'       => [ 'context' => [ 'view', 'edit' ] ],
				]
			);
		}
	}

	/* --------------------------------------------------------------- payload */

	/**
	 * The app as the SPA uses it. List payloads leave out the long fields.
	 *
	 * @param int  $post_id App ID.
	 * @param bool $full    Include content, screenshots, install steps and changelog.
	 */
	public static function payload( int $post_id, bool $full = false ): array {
		$key = $post_id . ':' . ( $full ? 'full' : 'list' );
		if ( isset( self::$cache[ $key ] ) ) {
			return self::$cache[ $key ];
		}

		$post = get_post( $post_id );
		if ( ! $post || PostTypes::APP !== $post->post_type ) {
			return [];
		}

		$app      = Settings::app( $post_id );
		$versions = [];
		foreach ( (array) $app['versions'] as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			// An uploaded APK wins; otherwise a remote URL (e.g. a GitHub release asset).
			$file = (int) ( $row['file'] ?? 0 );
			$url  = ! $file && RemoteApk::valid( $row['url'] ?? '' ) ? (string) $row['url'] : '';
			if ( $file ) {
				$size = self::file_size( $file );
				$sha  = self::sha256( $file );
			} elseif ( '' !== $url ) {
				$info = RemoteApk::info( $post_id, $url );
				$size = $info['size'];
				$sha  = $info['sha256'];
			} else {
				$size = 0;
				$sha  = '';
			}
			$has        = $file || '' !== $url;
			$versions[] = [
				'version'      => (string) ( $row['version'] ?? '' ),
				'version_code' => (int) ( $row['version_code'] ?? 0 ),
				'date'         => (string) ( $row['date'] ?? '' ),
				'min_sdk'      => (int) ( $row['min_sdk'] ?? 0 ),
				'size_bytes'   => $size,
				'size_human'   => $size ? size_format( $size, 1 ) : '',
				'sha256'       => $sha,
				'notes'        => (string) ( $row['notes'] ?? '' ),
				'download_url' => $has ? self::download_path( $post, (string) ( $row['version'] ?? '' ) ) : '',
				'has_file'     => $has,
			];
		}
		$latest = $versions[0] ?? null;
		$thumb  = get_post_thumbnail_id( $post );

		$data = [
			'id'                 => $post_id,
			'slug'               => $post->post_name,
			'title'              => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
			'excerpt'            => html_entity_decode( wp_strip_all_tags( get_the_excerpt( $post ) ), ENT_QUOTES, 'UTF-8' ),
			'link'               => self::path( (string) get_permalink( $post ) ),
			'date'               => get_post_time( 'c', true, $post ),
			'modified'           => get_post_modified_time( 'c', true, $post ),
			'icon_url'           => $app['icon'] ? (string) wp_get_attachment_image_url( (int) $app['icon'], 'medium' ) : '',
			'featured_image_url' => $thumb ? (string) wp_get_attachment_image_url( $thumb, 'large' ) : '',
			'version'            => $latest['version'] ?? '',
			'version_code'       => $latest['version_code'] ?? 0,
			'package'            => (string) $app['package'],
			'min_sdk'            => $latest['min_sdk'] ?? 0,
			'size_bytes'         => $latest['size_bytes'] ?? 0,
			'size_human'         => $latest['size_human'] ?? '',
			'download_url'       => $latest && $latest['has_file'] ? self::download_path( $post, '' ) : '',
			'sha256'             => $latest['sha256'] ?? '',
			'download_count'     => self::downloads( $post_id ),
			'categories'         => self::categories( $post_id ),
			'versions'           => $versions,
			'features'           => array_values( array_map( 'strval', (array) $app['features'] ) ),
			'github_url'         => (string) $app['github_url'],
			'comments_open'      => comments_open( $post ),
			'comment_count'      => (int) get_comments_number( $post ),
		];

		if ( $full ) {
			$data['content_html']   = post_password_required( $post ) ? '' : (string) apply_filters( 'the_content', $post->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core hook.
			$data['changelog_html'] = '' !== trim( (string) $app['changelog'] ) ? wpautop( wp_kses_post( (string) $app['changelog'] ) ) : '';
			$data['screenshots']    = self::screenshots( (array) $app['screenshots'] );
			$data['install_steps']  = array_values(
				array_map(
					static fn( $step ): array => [
						'title'     => (string) ( $step['title'] ?? '' ),
						'body'      => (string) ( $step['body'] ?? '' ),
						'image_url' => ! empty( $step['image'] ) ? (string) wp_get_attachment_image_url( (int) $step['image'], 'large' ) : '',
					],
					array_filter( (array) $app['install_steps'], 'is_array' )
				)
			);
		}

		self::$cache[ $key ] = $data;
		return $data;
	}

	/**
	 * Every published app (list payloads), newest first.
	 *
	 * @return array<int, array>
	 */
	public static function all(): array {
		$ids = get_posts(
			[
				'post_type'        => PostTypes::APP,
				'post_status'      => 'publish',
				'posts_per_page'   => 500,
				'fields'           => 'ids',
				'orderby'          => 'modified',
				'order'            => 'DESC',
				'no_found_rows'    => true,
				'suppress_filters' => false,
			]
		);
		update_meta_cache( 'post', $ids );
		update_object_term_cache( $ids, PostTypes::APP );
		return array_values( array_filter( array_map( static fn( $id ): array => self::payload( (int) $id ), $ids ) ) );
	}

	/**
	 * Drop cached payloads (after a save).
	 */
	public static function flush(): void {
		self::$cache = [];
	}

	/**
	 * Site-relative path of a URL on this site.
	 *
	 * @param string $url URL.
	 */
	public static function path( string $url ): string {
		return '' !== $url ? (string) wp_make_link_relative( $url ) : '';
	}

	/**
	 * /download/{slug}/[{version}/].
	 *
	 * @param \WP_Post $post    App.
	 * @param string   $version Version ('' = latest).
	 */
	private static function download_path( \WP_Post $post, string $version ): string {
		$path = '/download/' . rawurlencode( $post->post_name ) . '/';
		if ( '' !== $version ) {
			$path .= rawurlencode( $version ) . '/';
		}
		return self::path( home_url( $path ) );
	}

	/**
	 * The app's folders, with their full slug path.
	 *
	 * @param int $post_id App ID.
	 */
	private static function categories( int $post_id ): array {
		$terms = get_the_terms( $post_id, PostTypes::FOLDER );
		if ( ! is_array( $terms ) ) {
			return [];
		}
		return array_values(
			array_map(
				static fn( \WP_Term $t ): array => [
					'id'     => $t->term_id,
					'name'   => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ),
					'slug'   => $t->slug,
					'path'   => self::term_path( $t ),
					'parent' => $t->parent,
				],
				$terms
			)
		);
	}

	/**
	 * "games/arcade" for a folder.
	 *
	 * @param \WP_Term $term Folder.
	 */
	public static function term_path( \WP_Term $term ): string {
		$slugs = [ $term->slug ];
		foreach ( get_ancestors( $term->term_id, PostTypes::FOLDER, 'taxonomy' ) as $id ) {
			$parent = get_term( $id, PostTypes::FOLDER );
			if ( $parent instanceof \WP_Term ) {
				array_unshift( $slugs, $parent->slug );
			}
		}
		return implode( '/', $slugs );
	}

	/**
	 * Screenshot URLs with their size.
	 *
	 * @param int[] $ids Attachment IDs.
	 */
	private static function screenshots( array $ids ): array {
		$out = [];
		foreach ( $ids as $id ) {
			$full = wp_get_attachment_image_src( (int) $id, 'full' );
			if ( ! $full ) {
				continue;
			}
			$thumb = wp_get_attachment_image_src( (int) $id, 'medium_large' );
			$out[] = [
				'url'   => $full[0],
				'w'     => (int) $full[1],
				'h'     => (int) $full[2],
				'thumb' => $thumb ? $thumb[0] : $full[0],
			];
		}
		return $out;
	}

	/* ------------------------------------------------------- file size, hash */

	/**
	 * File size in bytes of an attachment.
	 *
	 * @param int $attachment_id Attachment ID.
	 */
	public static function file_size( int $attachment_id ): int {
		$path = get_attached_file( $attachment_id );
		if ( $path && is_readable( $path ) ) {
			return (int) filesize( $path );
		}
		$meta = wp_get_attachment_metadata( $attachment_id );
		return (int) ( $meta['filesize'] ?? 0 );
	}

	/**
	 * SHA-256 of an attachment, computed once and kept in attachment meta (with the file's
	 * size and mtime, so a replaced file is hashed again).
	 *
	 * @param int $attachment_id Attachment ID.
	 */
	public static function sha256( int $attachment_id ): string {
		$path = get_attached_file( $attachment_id );
		if ( ! $path || ! is_readable( $path ) ) {
			$saved = get_post_meta( $attachment_id, self::SHA_META, true );
			return is_array( $saved ) ? (string) ( $saved['hash'] ?? '' ) : '';
		}
		$stamp = filesize( $path ) . ':' . filemtime( $path );
		$saved = get_post_meta( $attachment_id, self::SHA_META, true );
		if ( is_array( $saved ) && ( $saved['stamp'] ?? '' ) === $stamp && ! empty( $saved['hash'] ) ) {
			return (string) $saved['hash'];
		}
		$hash = (string) hash_file( 'sha256', $path );
		update_post_meta(
			$attachment_id,
			self::SHA_META,
			[
				'hash'  => $hash,
				'stamp' => $stamp,
			]
		);
		return $hash;
	}

	/* ------------------------------------------------------------ downloads */

	/**
	 * Download count of an app.
	 *
	 * @param int $post_id App ID.
	 */
	public static function downloads( int $post_id ): int {
		return (int) get_post_meta( $post_id, self::DOWNLOADS, true );
	}

	/**
	 * Add one download.
	 *
	 * @param int $post_id App ID.
	 */
	public static function increment( int $post_id ): void {
		update_post_meta( $post_id, self::DOWNLOADS, self::downloads( $post_id ) + 1 );
	}

	/* --------------------------------------------------------------- uploads */

	/**
	 * Allow .apk uploads for people who can edit posts.
	 *
	 * @param array $mimes Allowed types.
	 */
	public function mimes( array $mimes ): array {
		if ( current_user_can( 'edit_posts' ) ) {
			$mimes['apk'] = self::APK_MIME;
		}
		return $mimes;
	}

	/**
	 * An APK is a ZIP, so PHP's type check reports application/zip (or java-archive) and
	 * WordPress would refuse it. Accept those for the .apk extension.
	 *
	 * @param array       $data     Checked ext/type.
	 * @param string      $file     Temp path.
	 * @param string      $filename Original name.
	 * @param array|null  $mimes    Allowed mimes.
	 */
	public function check_apk( array $data, string $file, string $filename, $mimes ): array {
		if ( ! str_ends_with( strtolower( $filename ), '.apk' ) || ! current_user_can( 'edit_posts' ) ) {
			return $data;
		}
		$real = function_exists( 'finfo_open' ) && is_readable( $file ) ? (string) mime_content_type( $file ) : '';
		if ( '' === $real || in_array( $real, [ 'application/zip', 'application/java-archive', 'application/octet-stream', self::APK_MIME ], true ) ) {
			return [
				'ext'             => 'apk',
				'type'            => self::APK_MIME,
				'proper_filename' => $data['proper_filename'] ?? false,
			];
		}
		return $data;
	}

	/**
	 * APK uploads go to uploads/apk/ (where .htaccess forces the download).
	 *
	 * @param array $file Upload.
	 */
	public function before_upload( array $file ): array {
		self::$apk_upload = str_ends_with( strtolower( (string) ( $file['name'] ?? '' ) ), '.apk' );
		return $file;
	}

	/**
	 * Back to the normal folder after the upload.
	 *
	 * @param array $upload Result.
	 */
	public function after_upload( array $upload ): array {
		if ( self::$apk_upload && empty( $upload['error'] ) && ! is_readable( self::apk_dir() . '/.htaccess' ) ) {
			self::write_htaccess();
		}
		self::$apk_upload = false;
		return $upload;
	}

	/**
	 * The upload folder for the current upload.
	 *
	 * @param array $dirs Upload dirs.
	 */
	public function upload_dir( array $dirs ): array {
		if ( ! self::$apk_upload ) {
			return $dirs;
		}
		$dirs['subdir'] = '/' . self::APK_SUBDIR;
		$dirs['path']   = $dirs['basedir'] . '/' . self::APK_SUBDIR;
		$dirs['url']    = $dirs['baseurl'] . '/' . self::APK_SUBDIR;
		return $dirs;
	}

	/**
	 * Absolute path of the APK upload folder (uploads/apk).
	 */
	public static function apk_dir(): string {
		return trailingslashit( wp_get_upload_dir()['basedir'] ) . self::APK_SUBDIR;
	}

	/**
	 * uploads/apk/.htaccess: the APK MIME type and a forced download (Apache).
	 */
	public static function write_htaccess(): void {
		$dir = self::apk_dir();
		if ( ! wp_mkdir_p( $dir ) ) {
			return;
		}
		$rules = implode(
			"\n",
			[
				'# APK Explorer: serve APKs as downloads.',
				'AddType ' . self::APK_MIME . ' .apk',
				'<IfModule mod_headers.c>',
				'  <FilesMatch "\.apk$">',
				'    Header set Content-Disposition attachment',
				'    Header set X-Content-Type-Options nosniff',
				'  </FilesMatch>',
				'</IfModule>',
				'',
			]
		);
		file_put_contents( $dir . '/.htaccess', $rules ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- theme activation, our own folder.
		if ( ! file_exists( $dir . '/index.php' ) ) {
			file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- as above.
		}
	}

	/* ------------------------------------------------------------ tree, menu */

	/**
	 * The folder tree with nested children. Counts include apps in subfolders (an app in two
	 * subfolders of one parent counts once for the parent).
	 *
	 * @param array<int, array>|null $apps List payloads (default: all published apps).
	 */
	public static function tree( ?array $apps = null ): array {
		$terms = get_terms(
			[
				'taxonomy'   => PostTypes::FOLDER,
				'hide_empty' => false,
				'orderby'    => 'name',
			]
		);
		if ( ! is_array( $terms ) ) {
			return [];
		}

		$by_id = [];
		foreach ( $terms as $t ) {
			$by_id[ $t->term_id ] = $t;
		}

		// App IDs per folder, propagated up to every ancestor.
		$sets = [];
		foreach ( $apps ?? self::all() as $app ) {
			foreach ( $app['categories'] as $cat ) {
				$id = (int) $cat['id'];
				while ( $id && isset( $by_id[ $id ] ) ) {
					$sets[ $id ][ $app['id'] ] = true;
					$id                        = (int) $by_id[ $id ]->parent;
				}
			}
		}

		$fallback = (string) Settings::get( 'explorer.folder_color' );
		$nodes    = [];
		foreach ( $terms as $t ) {
			$color                 = (string) get_term_meta( $t->term_id, PostTypes::FOLDER_COLOR, true );
			$nodes[ $t->term_id ] = [
				'id'          => $t->term_id,
				'name'        => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ),
				'slug'        => $t->slug,
				'path'        => self::term_path( $t ),
				'parent'      => (int) $t->parent,
				'description' => wp_strip_all_tags( $t->description ),
				'color'       => '' !== $color ? $color : $fallback,
				'count'       => count( $sets[ $t->term_id ] ?? [] ),
				'children'    => [],
			];
		}

		$roots = [];
		foreach ( $nodes as $id => &$node ) {
			if ( $node['parent'] && isset( $nodes[ $node['parent'] ] ) ) {
				$nodes[ $node['parent'] ]['children'][] = &$node;
			} else {
				$roots[] = &$node;
			}
		}
		unset( $node );

		return json_decode( (string) wp_json_encode( $roots ), true ) ?: [];
	}

	/**
	 * Sidebar "Pages": the Sidebar pages menu, or the published pages when none is assigned.
	 */
	public static function menu(): array {
		$locations = get_nav_menu_locations();
		$items     = ! empty( $locations['primary'] ) ? wp_get_nav_menu_items( $locations['primary'] ) : false;
		$contact   = self::contact_page_id();
		$out       = [];

		if ( is_array( $items ) && $items ) {
			foreach ( $items as $item ) {
				if ( (int) $item->menu_item_parent ) {
					continue;
				}
				$out[] = [
					'title'   => html_entity_decode( (string) $item->title, ENT_QUOTES, 'UTF-8' ),
					'url'     => self::local_or_full( (string) $item->url ),
					'contact' => 'page' === $item->object && (int) $item->object_id === $contact,
				];
			}
			return $out;
		}

		$pages = get_pages(
			[
				'sort_column' => 'menu_order,post_title',
				'parent'      => 0,
				'number'      => 20,
			]
		);
		foreach ( $pages as $page ) {
			if ( (int) get_option( 'page_on_front' ) === $page->ID ) {
				continue;
			}
			$out[] = [
				'title'   => html_entity_decode( get_the_title( $page ), ENT_QUOTES, 'UTF-8' ),
				'url'     => self::path( (string) get_permalink( $page ) ),
				'contact' => $page->ID === $contact,
			];
		}
		return $out;
	}

	/**
	 * A relative path for links on this site, the full URL otherwise.
	 *
	 * @param string $url URL.
	 */
	private static function local_or_full( string $url ): string {
		$host = (string) wp_parse_url( $url, PHP_URL_HOST );
		return '' === $host || strtolower( $host ) === strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ? self::path( $url ) : $url;
	}

	/**
	 * The first published page using the Contact template, or 0.
	 */
	public static function contact_page_id(): int {
		static $id = null;
		if ( null === $id ) {
			$ids = get_posts(
				[
					'post_type'      => 'page',
					'post_status'    => 'publish',
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'meta_key'       => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one small lookup per request.
					'meta_value'     => 'templates/page-contact.php', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- as above.
					'no_found_rows'  => true,
				]
			);
			$id  = (int) ( $ids[0] ?? 0 );
		}
		return $id;
	}
}
