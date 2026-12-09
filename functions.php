<?php
/**
 * Theme bootstrap.
 *
 * @package apkexplorer
 * @author  Vincent Layte (https://vincelayte.me/)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'APKX_VERSION', '1.1.0' );
define( 'APKX_DIR', __DIR__ );

$apkx_autoload = __DIR__ . '/vendor/autoload.php';

if ( is_readable( $apkx_autoload ) ) {
	require_once $apkx_autoload;
} else {
	// Composer only holds dev tools, so the theme also runs without vendor/ (e.g. on live).
	spl_autoload_register(
		static function ( string $class_name ): void {
			if ( ! str_starts_with( $class_name, 'APKX\\' ) ) {
				return;
			}
			$file = __DIR__ . '/inc/' . str_replace( '\\', '/', substr( $class_name, 5 ) ) . '.php';
			if ( is_readable( $file ) ) {
				require_once $file;
			}
		}
	);
}

( new APKX\Theme() )->boot();
