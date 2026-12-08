<?php
/**
 * Vite asset loading: dev server via /hot, production via the manifest (DESIGN.md §13).
 *
 * @package apkexplorer
 * @author  Vincent Layte (https://vincelayte.me/)
 */

namespace APKX;

defined( 'ABSPATH' ) || exit;

/**
 * Enqueues the React front end, the admin bundles, fonts and preloads.
 */
final class Assets {

	private const MODULE_HANDLES = [ 'apkx-vite-client', 'apkx-app', 'apkx-admin', 'apkx-appbox' ];

	/**
	 * Critical fonts that get a preload.
	 */
	private const PRELOAD_FONTS = [ 'inter-latin-400-normal.woff2', 'inter-latin-600-normal.woff2' ];

	/**
	 * Font faces: [family, file prefix, weights].
	 */
	private const FONTS = [
		[ 'Inter', 'inter', [ 400, 500, 600 ] ],
		[ 'JetBrains Mono', 'jetbrains-mono', [ 400, 500 ] ],
	];

	/**
	 * Cached manifest.
	 *
	 * @var array|null
	 */
	private static ?array $manifest = null;

	/**
	 * Register hooks.
	 */
	public function hooks(): void {
		add_action( 'wp_enqueue_scripts', [ $this, 'front' ], 20 );
		add_action( 'admin_enqueue_scripts', [ $this, 'admin' ] );
		add_filter( 'script_loader_tag', [ $this, 'module_tag' ], 10, 2 );
		add_action( 'wp_head', [ $this, 'head_early' ], 1 );
		add_action( 'wp_head', [ $this, 'modulepreload' ], 8 );
		add_action( 'admin_head', [ $this, 'admin_head' ], 1 );
	}

	/**
	 * Dev server origin when /hot exists.
	 */
	public static function dev_origin(): ?string {
		$hot = get_theme_file_path( 'hot' );
		if ( ! is_readable( $hot ) ) {
			return null;
		}
		$origin = trim( (string) file_get_contents( $hot ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
		return '' !== $origin ? untrailingslashit( $origin ) : null;
	}

	/**
	 * Parsed dist/.vite/manifest.json.
	 */
	public static function manifest(): array {
		if ( null === self::$manifest ) {
			$file           = get_theme_file_path( 'dist/.vite/manifest.json' );
			$json           = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
			self::$manifest = is_array( $json ) ? $json : [];
		}
		return self::$manifest;
	}

	/**
	 * Front-end React app. Its data is inlined by index.php (Boot::print_data).
	 */
	public function front(): void {
		self::enqueue( 'src/main.jsx', 'apkx-app' );
	}

	/**
	 * Theme Settings app on the theme's screens; admin styles on the Enquiries screens. The App
	 * details box enqueues its own bundle (Admin\AppMetaBox).
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function admin( string $hook ): void {
		$screen = get_current_screen();

		if ( $screen && Enquiries::POST_TYPE === $screen->post_type && in_array( $hook, [ 'post.php', 'edit.php' ], true ) ) {
			self::admin_styles();
			return;
		}

		if ( ! str_contains( $hook, 'apkx-' ) ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_editor();
		$code = wp_enqueue_code_editor( [ 'type' => 'text/html' ] );
		if ( self::enqueue( 'src/admin/main.jsx', 'apkx-admin' ) ) {
			$config               = Admin\Menu::config();
			$config['codeEditor'] = $code;
			wp_add_inline_script( 'apkx-admin', 'window.APKXSettings=' . wp_json_encode( $config, Boot::JSON_FLAGS ) . ';', 'before' );
		}
	}

	/**
	 * The admin stylesheet on its own (no React).
	 */
	public static function admin_styles(): void {
		$dev = self::dev_origin();
		if ( $dev ) {
			wp_enqueue_style( 'apkx-admin-style', $dev . '/src/admin/admin.css', [], null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- dev server.
			return;
		}
		foreach ( self::entry_css( 'src/admin/admin.css' ) as $i => $css ) {
			wp_enqueue_style( 'apkx-admin-style-' . $i, get_theme_file_uri( 'dist/' . $css ), [], null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- hashed filename.
		}
	}

	/**
	 * Font faces for the admin apps, and the React Fast Refresh preamble while Vite runs.
	 */
	public function admin_head(): void {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}
		$ours = str_contains( $screen->id, 'apkx-' )
			|| in_array( $screen->post_type, [ PostTypes::APP, Enquiries::POST_TYPE ], true );
		if ( ! $ours ) {
			return;
		}
		echo '<style id="apkx-fonts">' . self::font_faces() . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from constants and escaped URLs.
		$dev = self::dev_origin();
		if ( $dev ) {
			self::print_preamble( $dev );
		}
	}

	/**
	 * Enqueue a Vite entry from the dev server or the manifest.
	 *
	 * @param string $entry  Source entry path, e.g. src/main.jsx.
	 * @param string $handle Script handle (one of MODULE_HANDLES).
	 * @return bool Whether the entry was found.
	 */
	public static function enqueue( string $entry, string $handle ): bool {
		$dev = self::dev_origin();

		if ( $dev ) {
			wp_enqueue_script( 'apkx-vite-client', $dev . '/@vite/client', [], null, false ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- dev server.
			wp_enqueue_script( $handle, $dev . '/' . $entry, [], null, false ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- dev server.
			return true;
		}

		$manifest = self::manifest();
		if ( empty( $manifest[ $entry ]['file'] ) ) {
			return false;
		}

		$base = get_theme_file_uri( 'dist/' );
		foreach ( self::entry_css( $entry ) as $i => $css ) {
			wp_enqueue_style( $handle . '-' . $i, $base . $css, [], null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- hashed filename.
		}
		// Module scripts are deferred by the browser, so they can sit in <head>.
		wp_enqueue_script( $handle, $base . $manifest[ $entry ]['file'], [], null, false ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- hashed filename.

		return true;
	}

	/**
	 * CSS files of an entry and its static imports.
	 *
	 * @param string $entry Manifest key.
	 * @return string[]
	 */
	private static function entry_css( string $entry ): array {
		$manifest = self::manifest();
		$css      = [];
		$seen     = [];
		$walk     = static function ( string $key ) use ( &$walk, &$css, &$seen, $manifest ): void {
			if ( isset( $seen[ $key ] ) || empty( $manifest[ $key ] ) ) {
				return;
			}
			$seen[ $key ] = true;
			// A CSS-only entry has the stylesheet as its file.
			if ( str_ends_with( (string) ( $manifest[ $key ]['file'] ?? '' ), '.css' ) ) {
				$css[] = $manifest[ $key ]['file'];
			}
			foreach ( $manifest[ $key ]['css'] ?? [] as $file ) {
				$css[] = $file;
			}
			foreach ( $manifest[ $key ]['imports'] ?? [] as $import ) {
				$walk( $import );
			}
		};
		$walk( $entry );
		return array_values( array_unique( $css ) );
	}

	/**
	 * Print Vite bundles as ES modules.
	 *
	 * @param string $tag    Script tag.
	 * @param string $handle Handle.
	 */
	public function module_tag( string $tag, string $handle ): string {
		if ( ! in_array( $handle, self::MODULE_HANDLES, true ) ) {
			return $tag;
		}
		$tag = preg_replace( '/\stype=([\'"])text\/javascript\1/', '', $tag );
		return preg_replace( '/<script(?![^>]*-js-(?:before|after|extra))(?=[^>]*\ssrc=)/', '<script type="module" crossorigin', $tag, 1 );
	}

	/**
	 * Theme class before paint (no flash), no-js → js, refresh preamble (dev), fonts and preloads.
	 */
	public function head_early(): void {
		// DESIGN.md §6: the visitor's saved light/dark/system choice, else the site default
		// (General → Default colour mode), is applied before the first paint. The default is
		// also left on <html> for src/hooks/useTheme.jsx.
		$mode = (string) Settings::get( 'general.color_mode' );
		$mode = in_array( $mode, [ 'system', 'light', 'dark' ], true ) ? $mode : 'system';
		printf( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed script; the value is whitelisted and JSON-encoded.
			"<script>(function(d,f){d.classList.replace('no-js','js');d.setAttribute('data-apkx-color-mode',f);var t=f;try{var s=localStorage.getItem('apkx-theme');if(s==='light'||s==='dark'||s==='system'){t=s}}catch(e){}if(t==='dark'||(t==='system'&&matchMedia('(prefers-color-scheme: dark)').matches)){d.classList.add('dark')}})(document.documentElement,%s);</script>\n",
			wp_json_encode( $mode )
		);

		$dev = self::dev_origin();
		if ( $dev ) {
			self::print_preamble( $dev );
		}

		if ( Settings::get( 'performance.fonts_preload' ) ) {
			foreach ( self::PRELOAD_FONTS as $font ) {
				printf(
					'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
					esc_url( get_theme_file_uri( 'assets/fonts/' . $font ) )
				);
			}
		}

		echo '<style id="apkx-fonts">' . self::font_faces() . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from constants and escaped URLs.
	}

	/**
	 * Print the @vitejs/plugin-react preamble.
	 *
	 * @param string $dev Dev server origin.
	 */
	private static function print_preamble( string $dev ): void {
		printf(
			"<script type=\"module\">import RefreshRuntime from '%s/@react-refresh';RefreshRuntime.injectIntoGlobalHook(window);window.\$RefreshReg\$=()=>{};window.\$RefreshSig\$=()=>(t)=>t;window.__vite_plugin_react_preamble_installed__=true;</script>\n",
			esc_url( $dev )
		);
	}

	/**
	 * @font-face rules for the self-hosted fonts.
	 */
	public static function font_faces(): string {
		$css = '';
		foreach ( self::FONTS as [ $family, $prefix, $weights ] ) {
			foreach ( $weights as $weight ) {
				$url  = esc_url( get_theme_file_uri( "assets/fonts/{$prefix}-latin-{$weight}-normal.woff2" ) );
				$css .= "@font-face{font-family:\"{$family}\";font-style:normal;font-weight:{$weight};font-display:swap;src:url({$url}) format(\"woff2\");}";
			}
		}
		return $css;
	}

	/**
	 * Print modulepreload for the front-end entry's static imports (production only).
	 */
	public function modulepreload(): void {
		if ( self::dev_origin() || Spa::is_spa_request() ) {
			return;
		}
		$manifest = self::manifest();
		$seen     = [];
		$walk     = static function ( string $key ) use ( &$walk, &$seen, $manifest ): void {
			foreach ( $manifest[ $key ]['imports'] ?? [] as $import ) {
				if ( isset( $seen[ $import ] ) || empty( $manifest[ $import ]['file'] ) ) {
					continue;
				}
				$seen[ $import ] = $manifest[ $import ]['file'];
				$walk( $import );
			}
		};
		$walk( 'src/main.jsx' );

		foreach ( $seen as $file ) {
			printf( '<link rel="modulepreload" href="%s" crossorigin>' . "\n", esc_url( get_theme_file_uri( 'dist/' . $file ) ) );
		}
	}

	/**
	 * Built bundle sizes in bytes (for the status panel).
	 *
	 * @return array{js:int, css:int}
	 */
	public static function bundle_sizes(): array {
		$sizes = [
			'js'  => 0,
			'css' => 0,
		];
		$files = [];
		foreach ( self::manifest() as $chunk ) {
			if ( ! empty( $chunk['file'] ) ) {
				$files[] = $chunk['file'];
			}
			foreach ( $chunk['css'] ?? [] as $css ) {
				$files[] = $css;
			}
		}
		foreach ( array_unique( $files ) as $file ) {
			$path = get_theme_file_path( 'dist/' . $file );
			if ( ! is_readable( $path ) ) {
				continue;
			}
			$type = str_ends_with( $file, '.css' ) ? 'css' : 'js';
			if ( 'js' === $type && ! str_ends_with( $file, '.js' ) ) {
				continue;
			}
			$sizes[ $type ] += (int) filesize( $path );
		}
		return $sizes;
	}
}
