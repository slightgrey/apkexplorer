<?php
/**
 * GET /wp-json/apkx/v1/tree and /menu (DESIGN.md §11.3). Both are also in the boot data, so
 * first paint needs no request; these refresh them.
 *
 * @package apkexplorer
 * @author  Vincent Layte (https://vincelayte.me/)
 */

namespace APKX\Rest;

use APKX\AppData;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * Public folder tree and sidebar menu.
 */
final class TreeController {

	/**
	 * Register hooks.
	 */
	public function hooks(): void {
		add_action( 'rest_api_init', [ $this, 'routes' ] );
	}

	/**
	 * Register the routes.
	 */
	public function routes(): void {
		register_rest_route(
			'apkx/v1',
			'/tree',
			[
				'methods'             => 'GET',
				'callback'            => static fn(): WP_REST_Response => new WP_REST_Response( AppData::tree(), 200 ),
				'permission_callback' => '__return_true',
			]
		);
		register_rest_route(
			'apkx/v1',
			'/menu',
			[
				'methods'             => 'GET',
				'callback'            => static fn(): WP_REST_Response => new WP_REST_Response( AppData::menu(), 200 ),
				'permission_callback' => '__return_true',
			]
		);
	}
}
