<?php
/**
 * Registers every apkx_* option and the app post meta (DESIGN.md §10.3, §12).
 *
 * @package apkexplorer
 * @author  Vincent Layte (https://vincelayte.me/)
 */

namespace APKX\Admin;

use APKX\AppData;
use APKX\PostTypes;
use APKX\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Settings API and meta registration.
 */
final class SettingsRegistry {

	public const APP_META = '_apkx_app';

	/**
	 * Register settings and meta.
	 */
	public static function register(): void {
		foreach ( Schema::option_sections() as $section ) {
			register_setting(
				Schema::option_name( $section ),
				Schema::option_name( $section ),
				[
					'type'              => 'array',
					'sanitize_callback' => static fn( $value ) => Sanitizer::option( $section, $value ),
					'default'           => Schema::defaults( $section ),
					'show_in_rest'      => false,
				]
			);
		}

		register_post_meta(
			PostTypes::APP,
			self::APP_META,
			[
				'single'            => true,
				'type'              => 'object',
				'show_in_rest'      => false,
				'auth_callback'     => static fn( $allowed, $key, $post_id ): bool => current_user_can( 'edit_post', (int) $post_id ),
				'sanitize_callback' => static fn( $value ) => Sanitizer::section( 'app', $value ),
			]
		);

		// Changed only by the download route, never by an editor.
		register_post_meta(
			PostTypes::APP,
			AppData::DOWNLOADS,
			[
				'single'        => true,
				'type'          => 'integer',
				'default'       => 0,
				'show_in_rest'  => false,
				'auth_callback' => '__return_false',
			]
		);
	}
}
