<?php
/**
 * A fresh REST nonce and signed-in state for the SPA's forms.
 *
 * Page caches (nginx, Cloudflare "Cache Everything", caching plugins) can serve the same HTML to
 * every visitor, so the nonce and user printed in the boot JSON may belong to someone else, or
 * be past its 12–24 hour life. A logged-in visitor posting with a logged-out page's nonce gets
 * core's "Cookie check failed". The comment and contact forms ask here first: a POST to
 * admin-ajax.php is never cached, and it runs with the visitor's own cookies.
 *
 * @package apkexplorer
 * @author  Vincent Layte (https://vincelayte.me/)
 */

namespace APKX;

defined( 'ABSPATH' ) || exit;

/**
 * Session endpoint (admin-ajax action apkx_session).
 */
final class Session {

	public const ACTION = 'apkx_session';

	/**
	 * Register the logged-in and logged-out handlers.
	 */
	public function hooks(): void {
		add_action( 'wp_ajax_' . self::ACTION, [ $this, 'respond' ] );
		add_action( 'wp_ajax_nopriv_' . self::ACTION, [ $this, 'respond' ] );
	}

	/**
	 * Send { nonce, user } for whoever is asking. POST only, so no cache keeps the answer.
	 */
	public function respond(): void {
		nocache_headers();
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- compared to a literal.
			wp_send_json_error( null, 405 );
		}
		wp_send_json_success(
			[
				'nonce' => wp_create_nonce( 'wp_rest' ),
				'user'  => Boot::user(),
			]
		);
	}
}
