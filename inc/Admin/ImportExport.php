<?php
/**
 * JSON export/import of every apkx_* option (DESIGN.md §12). Apps are content: move them with
 * Tools → Export / Import.
 *
 * Exports contain the captcha secrets and the SMTP password: keep export files private.
 *
 * @package apkexplorer
 * @author  Vincent Layte (https://vincelayte.me/)
 */

namespace APKX\Admin;

use APKX\Schema;
use APKX\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Moves settings between sites (Laragon → live) without a plugin.
 */
final class ImportExport {

	/**
	 * Build the export array.
	 */
	public static function export(): array {
		$data = [
			'_meta'   => [
				'theme'    => 'apkexplorer',
				'version'  => APKX_VERSION,
				'site'     => home_url( '/' ),
				'exported' => gmdate( 'c' ),
			],
			'options' => [],
		];

		foreach ( Schema::option_sections() as $section ) {
			$data['options'][ $section ] = Settings::raw( $section );
		}

		return $data;
	}

	/**
	 * Suggested download file name.
	 */
	public static function filename(): string {
		return 'apkx-settings-' . sanitize_file_name( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) . '-' . gmdate( 'Ymd-His' ) . '.json';
	}

	/**
	 * Import an export array. Values go through the schema sanitisers again.
	 *
	 * @param mixed $data Decoded JSON.
	 * @return bool False when the data is not an APK Explorer export.
	 */
	public static function import( mixed $data ): bool {
		if ( ! is_array( $data ) || ( $data['_meta']['theme'] ?? '' ) !== 'apkexplorer' || ! is_array( $data['options'] ?? null ) ) {
			return false;
		}

		foreach ( Schema::option_sections() as $section ) {
			if ( isset( $data['options'][ $section ] ) && is_array( $data['options'][ $section ] ) ) {
				// update_option runs the registered sanitize_callback (Sanitizer::option).
				update_option( Schema::option_name( $section ), $data['options'][ $section ], 'code' !== $section );
			}
		}

		Settings::flush();
		return true;
	}
}
