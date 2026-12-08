<?php
/**
 * The `apk_app` post type ("Apps") and the `app_category` taxonomy ("Folders") (DESIGN.md §10).
 *
 * @package apkexplorer
 * @author  Vincent Layte (https://vincelayte.me/)
 */

namespace APKX;

defined( 'ABSPATH' ) || exit;

/**
 * Content types.
 */
final class PostTypes {

	public const APP    = 'apk_app';
	public const FOLDER = 'app_category';

	/** Term meta: folder colour (hex). */
	public const FOLDER_COLOR = 'apkx_folder_color';

	/**
	 * Register hooks.
	 */
	public function hooks(): void {
		add_action( 'init', [ $this, 'register' ] );
		// The App details box is a classic meta box with a code-free editor beside it, so the
		// app screen uses the classic editor (the post content is the Overview text).
		add_filter( 'use_block_editor_for_post_type', [ $this, 'classic_editor' ], 10, 2 );
		add_filter( 'manage_' . self::APP . '_posts_columns', [ $this, 'columns' ] );
		add_action( 'manage_' . self::APP . '_posts_custom_column', [ $this, 'column' ], 10, 2 );
		add_filter( 'enter_title_here', [ $this, 'title_placeholder' ], 10, 2 );
	}

	/**
	 * Register the post type, taxonomy and term meta.
	 */
	public function register(): void {
		register_post_type(
			self::APP,
			[
				'labels'        => [
					'name'               => __( 'Apps', 'apkexplorer' ),
					'singular_name'      => __( 'App', 'apkexplorer' ),
					'add_new'            => __( 'Add New App', 'apkexplorer' ),
					'add_new_item'       => __( 'Add New App', 'apkexplorer' ),
					'edit_item'          => __( 'Edit App', 'apkexplorer' ),
					'new_item'           => __( 'New App', 'apkexplorer' ),
					'view_item'          => __( 'View App', 'apkexplorer' ),
					'search_items'       => __( 'Search Apps', 'apkexplorer' ),
					'not_found'          => __( 'No apps found.', 'apkexplorer' ),
					'not_found_in_trash' => __( 'No apps found in Trash.', 'apkexplorer' ),
					'all_items'          => __( 'All Apps', 'apkexplorer' ),
					'menu_name'          => __( 'Apps', 'apkexplorer' ),
				],
				'public'        => true,
				'show_in_rest'  => true,
				'rest_base'     => 'apk_app',
				'menu_icon'     => 'dashicons-smartphone',
				'menu_position' => 5,
				'has_archive'   => false,
				'rewrite'       => [
					'slug'       => 'app',
					'with_front' => false,
				],
				'supports'      => [ 'title', 'editor', 'excerpt', 'thumbnail', 'comments', 'revisions' ],
			]
		);

		register_taxonomy(
			self::FOLDER,
			[ self::APP ],
			[
				'labels'            => [
					'name'              => __( 'Folders', 'apkexplorer' ),
					'singular_name'     => __( 'Folder', 'apkexplorer' ),
					'search_items'      => __( 'Search Folders', 'apkexplorer' ),
					'all_items'         => __( 'All Folders', 'apkexplorer' ),
					'parent_item'       => __( 'Parent Folder', 'apkexplorer' ),
					'parent_item_colon' => __( 'Parent Folder:', 'apkexplorer' ),
					'edit_item'         => __( 'Edit Folder', 'apkexplorer' ),
					'update_item'       => __( 'Update Folder', 'apkexplorer' ),
					'add_new_item'      => __( 'Add New Folder', 'apkexplorer' ),
					'new_item_name'     => __( 'New Folder Name', 'apkexplorer' ),
					'menu_name'         => __( 'Folders', 'apkexplorer' ),
				],
				'hierarchical'      => true,
				'public'            => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				// Not "category": core post categories already use /category/.
				'rewrite'           => [
					'slug'         => 'folder',
					'with_front'   => false,
					'hierarchical' => true,
				],
			]
		);

		register_term_meta(
			self::FOLDER,
			self::FOLDER_COLOR,
			[
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => false,
				'sanitize_callback' => static fn( $value ): string => (string) sanitize_hex_color( (string) $value ),
				'auth_callback'     => static fn(): bool => current_user_can( 'manage_categories' ),
			]
		);
	}

	/**
	 * Apps use the classic editor screen.
	 *
	 * @param bool   $use       Whether to use the block editor.
	 * @param string $post_type Post type.
	 */
	public function classic_editor( bool $use, string $post_type ): bool {
		return self::APP === $post_type ? false : $use;
	}

	/**
	 * "App name" placeholder on the title field.
	 *
	 * @param string   $text Placeholder.
	 * @param \WP_Post $post Post.
	 */
	public function title_placeholder( string $text, \WP_Post $post ): string {
		return self::APP === $post->post_type ? __( 'App name', 'apkexplorer' ) : $text;
	}

	/**
	 * Apps list columns: icon, version and downloads.
	 *
	 * @param array $columns Columns.
	 */
	public function columns( array $columns ): array {
		$out = [];
		foreach ( $columns as $key => $label ) {
			if ( 'title' === $key ) {
				$out['apkx_icon'] = '<span class="screen-reader-text">' . esc_html__( 'Icon', 'apkexplorer' ) . '</span>';
			}
			$out[ $key ] = $label;
			if ( 'title' === $key ) {
				$out['apkx_version']   = __( 'Version', 'apkexplorer' );
				$out['apkx_downloads'] = __( 'Downloads', 'apkexplorer' );
			}
		}
		return $out;
	}

	/**
	 * Column values.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id App ID.
	 */
	public function column( string $column, int $post_id ): void {
		$app = Settings::app( $post_id );
		switch ( $column ) {
			case 'apkx_icon':
				if ( $app['icon'] ) {
					echo wp_get_attachment_image( (int) $app['icon'], [ 36, 36 ], false, [ 'style' => 'border-radius:9px;display:block' ] );
				}
				break;
			case 'apkx_version':
				$latest = $app['versions'][0] ?? null;
				echo esc_html( is_array( $latest ) && '' !== (string) ( $latest['version'] ?? '' ) ? 'v' . $latest['version'] : '—' );
				break;
			case 'apkx_downloads':
				echo esc_html( number_format_i18n( AppData::downloads( $post_id ) ) );
				break;
		}
	}
}
