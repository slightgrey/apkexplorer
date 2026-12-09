<?php
/**
 * "App details" meta box on the app screen (DESIGN.md §10.3–10.4).
 *
 * The fields are the `app` section of config/fields.php, rendered by the same React field
 * controls as Theme Settings (src/admin/appbox.jsx). The box posts its values as one JSON field,
 * which is sanitised against the schema before it is saved to _apkx_app.
 *
 * @package apkexplorer
 * @author  Vincent Layte (https://vincelayte.me/)
 */

namespace APKX\Admin;

use APKX\AppData;
use APKX\Assets;
use APKX\Boot;
use APKX\PostTypes;
use APKX\RemoteApk;
use APKX\Schema;
use APKX\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * App details meta box.
 */
final class AppMetaBox {

	private const NONCE = 'apkx_app_nonce';
	private const FIELD = 'apkx_app_json';

	/**
	 * Register hooks.
	 */
	public function hooks(): void {
		add_action( 'add_meta_boxes_' . PostTypes::APP, [ $this, 'add' ] );
		add_action( 'save_post_' . PostTypes::APP, [ $this, 'save' ], 10, 2 );
		add_action( 'admin_enqueue_scripts', [ $this, 'assets' ] );
	}

	/**
	 * Add the box under the editor.
	 */
	public function add(): void {
		add_meta_box( 'apkx-app', __( 'App details', 'apkexplorer' ), [ $this, 'render' ], PostTypes::APP, 'normal', 'high' );
	}

	/**
	 * React app, media library and editor on the app screen.
	 *
	 * @param string $hook Admin page hook.
	 */
	public function assets( string $hook ): void {
		$screen = get_current_screen();
		if ( ! $screen || PostTypes::APP !== $screen->post_type || ! in_array( $hook, [ 'post.php', 'post-new.php' ], true ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_editor();
		if ( Assets::enqueue( 'src/admin/appbox.jsx', 'apkx-appbox' ) ) {
			global $post;
			wp_add_inline_script(
				'apkx-appbox',
				'window.APKXAppBox=' . wp_json_encode( self::config( $post instanceof \WP_Post ? (int) $post->ID : 0 ), Boot::JSON_FLAGS ) . ';',
				'before'
			);
		}
	}

	/**
	 * Schema, values and media previews for the React fields.
	 *
	 * @param int $post_id App ID.
	 */
	public static function config( int $post_id ): array {
		$values = $post_id ? Settings::app( $post_id ) : Schema::defaults( 'app' );
		return [
			'fields' => Schema::fields( 'app' ),
			'values' => $values,
			'media'  => (object) self::media( $values ),
			'field'  => self::FIELD,
		];
	}

	/**
	 * Previews for every image and file the values use: id → { url, name, size, sha }.
	 *
	 * @param array $values App values.
	 */
	public static function media( array $values ): array {
		$ids   = [];
		$files = [];
		$ids[] = (int) $values['icon'];
		foreach ( (array) $values['screenshots'] as $id ) {
			$ids[] = (int) $id;
		}
		foreach ( (array) $values['install_steps'] as $row ) {
			$ids[] = (int) ( $row['image'] ?? 0 );
		}
		foreach ( (array) $values['versions'] as $row ) {
			$files[] = (int) ( $row['file'] ?? 0 );
		}

		$out = [];
		foreach ( array_filter( $ids ) as $id ) {
			$url = wp_get_attachment_image_url( $id, 'thumbnail' );
			if ( $url ) {
				$out[ $id ] = [ 'url' => $url ];
			}
		}
		foreach ( array_filter( $files ) as $id ) {
			$path = get_attached_file( $id );
			if ( ! $path ) {
				continue;
			}
			$size       = AppData::file_size( $id );
			$out[ $id ] = [
				'name' => wp_basename( $path ),
				'size' => $size ? size_format( $size, 1 ) : '',
				'sha'  => AppData::sha256( $id ),
			];
		}
		return $out;
	}

	/**
	 * Mount point plus the JSON field the React box keeps up to date.
	 *
	 * @param \WP_Post $post App.
	 */
	public function render( \WP_Post $post ): void {
		wp_nonce_field( 'apkx_app_save', self::NONCE );
		$values = Settings::app( $post->ID );
		printf(
			'<input type="hidden" name="%1$s" id="%1$s" value="%2$s">',
			esc_attr( self::FIELD ),
			esc_attr( (string) wp_json_encode( $values ) )
		);
		echo '<div id="apkx-appbox-root" class="apkx-admin apkx-appbox"><p class="description">' . esc_html__( 'Loading app details…', 'apkexplorer' ) . '</p></div>';
		if ( ! Assets::manifest() && ! Assets::dev_origin() ) {
			echo '<p class="description">' . esc_html__( 'The theme assets are missing: run npm run build in the theme folder.', 'apkexplorer' ) . '</p>';
		}
	}

	/**
	 * Save with nonce, capability, autosave and revision guards.
	 *
	 * @param int      $post_id App ID.
	 * @param \WP_Post $post    App.
	 */
	public function save( int $post_id, \WP_Post $post ): void {
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ self::NONCE ] ) ), 'apkx_app_save' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( PostTypes::APP !== $post->post_type || ! current_user_can( 'edit_post', $post_id ) || ! isset( $_POST[ self::FIELD ] ) ) {
			return;
		}

		$input = json_decode( wp_unslash( $_POST[ self::FIELD ] ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON, sanitised by the schema below.
		if ( ! is_array( $input ) ) {
			return;
		}

		$clean = Sanitizer::section( 'app', $input );
		update_post_meta( $post_id, SettingsRegistry::APP_META, wp_slash( $clean ) );

		// Hash new APKs now, so the first visitor doesn't wait for it; look up size and SHA-256
		// of rows that download from a URL instead (GitHub release assets).
		$urls = [];
		foreach ( (array) ( $clean['versions'] ?? [] ) as $row ) {
			if ( ! empty( $row['file'] ) ) {
				AppData::sha256( (int) $row['file'] );
			} elseif ( ! empty( $row['url'] ) ) {
				$urls[] = (string) $row['url'];
			}
		}
		RemoteApk::refresh( $post_id, $urls );
		Settings::flush();
		AppData::flush();
	}
}
