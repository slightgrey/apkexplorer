<?php
/**
 * Folder colour on the Folders add/edit screens (term meta apkx_folder_color, DESIGN.md §10.2).
 *
 * @package apkexplorer
 * @author  Vincent Layte (https://vincelayte.me/)
 */

namespace APKX\Admin;

use APKX\PostTypes;

defined( 'ABSPATH' ) || exit;

/**
 * Colour input for folders.
 */
final class TermColor {

	private const NONCE = 'apkx_folder_color_nonce';

	/**
	 * Register hooks.
	 */
	public function hooks(): void {
		$tax = PostTypes::FOLDER;
		add_action( "{$tax}_add_form_fields", [ $this, 'add_field' ] );
		add_action( "{$tax}_edit_form_fields", [ $this, 'edit_field' ] );
		add_action( "created_{$tax}", [ $this, 'save' ] );
		add_action( "edited_{$tax}", [ $this, 'save' ] );
		add_filter( "manage_edit-{$tax}_columns", [ $this, 'columns' ] );
		add_filter( "manage_{$tax}_custom_column", [ $this, 'column' ], 10, 3 );
	}

	/**
	 * Add-folder form.
	 */
	public function add_field(): void {
		wp_nonce_field( 'apkx_folder_color', self::NONCE );
		?>
		<div class="form-field">
			<label for="apkx-folder-color"><?php esc_html_e( 'Folder colour', 'apkexplorer' ); ?></label>
			<input type="color" id="apkx-folder-color" name="apkx_folder_color" value="#f5b82e">
			<label><input type="checkbox" name="apkx_folder_color_default" value="1" checked> <?php esc_html_e( 'Use the default colour', 'apkexplorer' ); ?></label>
		</div>
		<?php
	}

	/**
	 * Edit-folder form.
	 *
	 * @param \WP_Term $term Folder.
	 */
	public function edit_field( \WP_Term $term ): void {
		$color = (string) get_term_meta( $term->term_id, PostTypes::FOLDER_COLOR, true );
		?>
		<tr class="form-field">
			<th scope="row"><label for="apkx-folder-color"><?php esc_html_e( 'Folder colour', 'apkexplorer' ); ?></label></th>
			<td>
				<?php wp_nonce_field( 'apkx_folder_color', self::NONCE ); ?>
				<input type="color" id="apkx-folder-color" name="apkx_folder_color" value="<?php echo esc_attr( '' !== $color ? $color : '#f5b82e' ); ?>">
				<label><input type="checkbox" name="apkx_folder_color_default" value="1" <?php checked( '' === $color ); ?>> <?php esc_html_e( 'Use the default colour', 'apkexplorer' ); ?></label>
				<p class="description"><?php esc_html_e( 'The folder icon colour in the explorer.', 'apkexplorer' ); ?></p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Save the colour.
	 *
	 * @param int $term_id Folder ID.
	 */
	public function save( int $term_id ): void {
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ self::NONCE ] ) ), 'apkx_folder_color' ) || ! current_user_can( 'manage_categories' ) ) {
			return;
		}
		$color = isset( $_POST['apkx_folder_color'] ) ? (string) sanitize_hex_color( wp_unslash( $_POST['apkx_folder_color'] ) ) : '';
		if ( ! empty( $_POST['apkx_folder_color_default'] ) || '' === $color ) {
			delete_term_meta( $term_id, PostTypes::FOLDER_COLOR );
			return;
		}
		update_term_meta( $term_id, PostTypes::FOLDER_COLOR, $color );
	}

	/**
	 * Colour swatch column.
	 *
	 * @param array $columns Columns.
	 */
	public function columns( array $columns ): array {
		$out = [];
		foreach ( $columns as $key => $label ) {
			if ( 'name' === $key ) {
				$out['apkx_color'] = '<span class="screen-reader-text">' . esc_html__( 'Colour', 'apkexplorer' ) . '</span>';
			}
			$out[ $key ] = $label;
		}
		return $out;
	}

	/**
	 * Swatch.
	 *
	 * @param string $content Column content.
	 * @param string $column  Column key.
	 * @param int    $term_id Folder ID.
	 */
	public function column( string $content, string $column, int $term_id ): string {
		if ( 'apkx_color' !== $column ) {
			return $content;
		}
		$color = (string) get_term_meta( $term_id, PostTypes::FOLDER_COLOR, true );
		return sprintf(
			'<span style="display:inline-block;width:16px;height:16px;border-radius:4px;background:%s;border:1px solid rgba(0,0,0,.15)" title="%s"></span>',
			esc_attr( '' !== $color ? $color : '#f5b82e' ),
			esc_attr( '' !== $color ? $color : __( 'Default', 'apkexplorer' ) )
		);
	}
}
