<?php
/**
 * POST /wp-json/apkx/v1/contact (DESIGN.md §5.2, §11.3): the Contact page form and the
 * "Report a problem" dialog on app pages.
 *
 * @package apkexplorer
 * @author  Vincent Layte (https://vincelayte.me/)
 */

namespace APKX\Rest;

use APKX\PostTypes;
use APKX\Captcha;
use APKX\Enquiries;
use APKX\Mail;
use APKX\Settings;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * Contact form handler.
 */
final class ContactController {

	private const RATE_LIMIT    = 5;  // Sent messages per IP per window.
	private const ATTEMPT_LIMIT = 15; // Attempts (incl. failed validation or captcha) per IP per window.
	private const RATE_WINDOW   = 600;
	private const MIN_SECONDS   = 3;

	/**
	 * Register hooks.
	 */
	public function hooks(): void {
		add_action( 'rest_api_init', [ $this, 'routes' ] );
	}

	/**
	 * Register the route.
	 */
	public function routes(): void {
		register_rest_route(
			'apkx/v1',
			'/contact',
			[
				'methods'             => 'POST',
				'callback'            => [ $this, 'rest' ],
				// Public form: protected by the nonce check, honeypot, timing, captcha and rate limit.
				'permission_callback' => '__return_true',
			]
		);
	}

	/**
	 * REST callback.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function rest( WP_REST_Request $request ) {
		if ( ! wp_verify_nonce( (string) $request->get_header( 'X-WP-Nonce' ), 'wp_rest' ) ) {
			return new WP_Error( 'apkx_bad_nonce', __( 'Your session expired. Please reload the page and try again.', 'apkexplorer' ), [ 'status' => 400 ] );
		}

		$params = $request->get_json_params();
		if ( ! is_array( $params ) ) {
			$params = $request->get_body_params();
		}

		$result = self::handle( is_array( $params ) ? $params : [], (float) ( $params['elapsed'] ?? 0 ) );

		return is_wp_error( $result ) ? $result : new WP_REST_Response( [ 'ok' => true ], 200 );
	}

	/**
	 * Validate, spam-check, rate-limit, mail and store.
	 *
	 * @param array $params  Raw (unslashed) fields.
	 * @param float $elapsed Seconds the visitor spent on the form.
	 * @return true|WP_Error
	 */
	public static function handle( array $params, float $elapsed ) {
		$str = static fn( string $key ): string => is_scalar( $params[ $key ] ?? null ) ? (string) $params[ $key ] : '';

		// Spam: honeypot and minimum fill time.
		if ( '' !== trim( $str( 'website' ) ) || $elapsed < self::MIN_SECONDS ) {
			return new WP_Error( 'apkx_spam', __( 'Your message could not be sent.', 'apkexplorer' ), [ 'status' => 400 ] );
		}

		// Rate limits per IP per 10 minutes: 5 sent messages, and ATTEMPT_LIMIT attempts of any kind.
		// Counting attempts too stops a bot from failing the captcha endlessly, since each failed
		// try would otherwise cost an outbound call to Cloudflare/Google.
		$ip_hash     = md5( self::client_ip() . wp_salt( 'nonce' ) );
		$ip_key      = 'apkx_rl_' . $ip_hash;
		$attempt_key = 'apkx_ra_' . $ip_hash;
		$count       = (int) get_transient( $ip_key );
		$attempts    = (int) get_transient( $attempt_key );
		if ( $count >= self::RATE_LIMIT || $attempts >= self::ATTEMPT_LIMIT ) {
			return new WP_Error( 'apkx_rate_limited', __( 'Too many attempts. Please try again in a few minutes.', 'apkexplorer' ), [ 'status' => 429 ] );
		}
		set_transient( $attempt_key, $attempts + 1, self::RATE_WINDOW );

		// An unknown topic falls back to the first one.
		$page   = self::own_url( $str( 'page' ) );
		$topics = array_values( array_unique( array_map( 'strval', (array) Settings::get( 'contact.topics', [] ) ) ) );
		$topic  = sanitize_text_field( $str( 'topic' ) );
		if ( ! in_array( $topic, $topics, true ) ) {
			$topic = (string) ( $topics[0] ?? '' );
		}

		$data = [
			'topic'   => $topic,
			'name'    => sanitize_text_field( $str( 'name' ) ),
			'email'   => sanitize_email( $str( 'email' ) ),
			'message' => sanitize_textarea_field( $str( 'message' ) ),
			// "Report a problem": the app the visitor was looking at (published apps only).
			'app_id'  => self::app_id( (int) $str( 'app_id' ) ),
			// Only a page of this site, and not absurdly long; anything else is dropped.
			'page'    => $page,
		];

		$errors = [];
		$len    = static fn( string $s ): int => mb_strlen( $s );
		if ( $len( $data['name'] ) < 2 || $len( $data['name'] ) > 100 ) {
			$errors['name'] = __( 'Please enter your name (2–100 characters).', 'apkexplorer' );
		}
		if ( ! is_email( $data['email'] ) ) {
			$errors['email'] = __( 'Please enter a valid email address.', 'apkexplorer' );
		}
		if ( $len( $data['message'] ) < 10 || $len( $data['message'] ) > 5000 ) {
			$errors['message'] = __( 'Please enter a message (10–5000 characters).', 'apkexplorer' );
		}
		if ( $errors ) {
			return new WP_Error(
				'apkx_invalid',
				__( 'Please check the highlighted fields.', 'apkexplorer' ),
				[
					'status' => 422,
					'fields' => $errors,
				]
			);
		}

		// Turnstile or reCAPTCHA, when ticked for the contact form under APK Explorer → Captcha.
		if ( Captcha::enabled_for( 'contact' ) ) {
			$verified = Captcha::verify( $params, self::client_ip() );
			if ( is_wp_error( $verified ) ) {
				return $verified;
			}
		}

		set_transient( $ip_key, $count + 1, self::RATE_WINDOW );

		Mail::reset();
		$sent = self::send( $data );
		if ( ! $sent ) {
			$data['mail_error'] = sanitize_text_field( Mail::last_error() );
		}
		Enquiries::store( $data, $sent );

		return true;
	}

	/**
	 * Send the notification email.
	 *
	 * @param array $data Sanitised fields.
	 */
	private static function send( array $data ): bool {
		$to = array_filter( array_map( 'trim', explode( ',', (string) Settings::get( 'contact.emails' ) ) ), 'is_email' );
		if ( ! $to ) {
			$to = [ (string) get_option( 'admin_email' ) ];
		}

		$app = $data['app_id'] ? get_post( $data['app_id'] ) : null;
		/* translators: 1: topic, 2: name */
		$subject = sprintf( __( 'New enquiry — %1$s — %2$s', 'apkexplorer' ), $data['topic'], $data['name'] );
		$lines   = [
			__( 'Topic:', 'apkexplorer' ) . ' ' . $data['topic'],
			__( 'Name:', 'apkexplorer' ) . ' ' . $data['name'],
			__( 'Email:', 'apkexplorer' ) . ' ' . $data['email'],
		];
		if ( $app ) {
			$lines[] = __( 'App:', 'apkexplorer' ) . ' ' . get_the_title( $app ) . ' — ' . get_permalink( $app );
		}
		$lines[] = __( 'Page:', 'apkexplorer' ) . ' ' . ( '' !== $data['page'] ? $data['page'] : home_url( '/' ) );
		$lines[] = '';
		$lines[] = $data['message'];
		$body    = implode( "\n", $lines );
		$headers = [
			'Content-Type: text/plain; charset=UTF-8',
			sprintf( 'Reply-To: %s <%s>', str_replace( [ "\r", "\n", '<', '>' ], '', $data['name'] ), $data['email'] ),
		];

		return (bool) wp_mail( $to, $subject, $body, $headers );
	}

	/**
	 * The "sent from" URL, kept only when it is a page of this site (it comes from the visitor's
	 * browser, so it could otherwise point anywhere, e.g. a phishing page shown in the admin).
	 *
	 * @param string $url Raw URL.
	 */
	private static function own_url( string $url ): string {
		$url = esc_url_raw( trim( $url ), [ 'http', 'https' ] );
		if ( '' === $url || strlen( $url ) > 500 ) {
			return '';
		}
		$host = (string) wp_parse_url( $url, PHP_URL_HOST );
		return strtolower( $host ) === strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ? $url : '';
	}

	/**
	 * A published app's ID, or 0.
	 *
	 * @param int $id Raw ID.
	 */
	private static function app_id( int $id ): int {
		return $id > 0 && PostTypes::APP === get_post_type( $id ) && 'publish' === get_post_status( $id ) ? $id : 0;
	}

	/**
	 * Visitor IP (REMOTE_ADDR; filterable for proxies such as Cloudflare).
	 */
	public static function client_ip(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return (string) apply_filters( 'apkx_client_ip', $ip );
	}
}
