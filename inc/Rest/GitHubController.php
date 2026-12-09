<?php
/**
 * apkx/v1/github/* for Apps → Fetch From GitHub (DESIGN.md §10.4.1): the page imports a list of
 * repositories one request at a time, so each request stays short and it can show progress.
 *
 *   POST /github/import { repo, folder }  → the new draft, or an error (409 = already on the site)
 *   GET  /github/limits                   → GitHub's remaining API requests
 *
 * @package apkexplorer
 * @author  Vincent Layte (https://vincelayte.me/)
 */

namespace APKX\Rest;

use APKX\GitHub;
use APKX\GitHubImporter;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * GitHub import endpoints.
 */
final class GitHubController {

	/** HTTP status per importer error code. */
	private const STATUS = [
		'apkx_github_url'     => 400,
		'apkx_github_private' => 403,
		'apkx_github_404'     => 404,
		'apkx_github_exists'  => 409,
		'apkx_github_no_apk'  => 422,
		'apkx_github_rate'    => 429,
	];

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
			'/github/import',
			[
				'methods'             => 'POST',
				'callback'            => [ $this, 'import' ],
				'permission_callback' => [ $this, 'can_import' ],
				'args'                => [
					'repo'   => [
						'type'     => 'string',
						'required' => true,
					],
					'folder' => [
						'type'    => 'integer',
						'default' => 0,
						'minimum' => 0,
					],
				],
			]
		);
		register_rest_route(
			'apkx/v1',
			'/github/limits',
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'limits' ],
				'permission_callback' => [ $this, 'can_import' ],
			]
		);
	}

	/**
	 * Creating apps and uploading their images.
	 */
	public function can_import(): bool {
		return current_user_can( 'edit_posts' ) && current_user_can( 'upload_files' );
	}

	/**
	 * Import one repository as a draft app.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function import( WP_REST_Request $request ) {
		$result = GitHubImporter::import( esc_url_raw( trim( (string) $request['repo'] ) ), (int) $request['folder'] );
		$rate   = GitHub::last_rate();

		if ( is_wp_error( $result ) ) {
			$code = (string) $result->get_error_code();
			$data = (array) $result->get_error_data();
			return new WP_Error(
				$code,
				$result->get_error_message(),
				[
					'status' => self::STATUS[ $code ] ?? 502,
					'edit'   => (string) ( $data['edit'] ?? '' ),
					'rate'   => $rate,
				]
			);
		}

		return new WP_REST_Response(
			[
				'id'          => $result['id'],
				'title'       => html_entity_decode( get_the_title( $result['id'] ), ENT_QUOTES, 'UTF-8' ),
				'edit'        => (string) get_edit_post_link( $result['id'], 'raw' ),
				'versions'    => $result['versions'],
				'screenshots' => $result['screenshots'],
				'icon'        => $result['icon'],
				'rate'        => $rate,
			],
			201
		);
	}

	/**
	 * GitHub's remaining API requests.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function limits() {
		$limits = GitHub::limits();
		return is_wp_error( $limits ) ? $limits : new WP_REST_Response( $limits, 200 );
	}
}
