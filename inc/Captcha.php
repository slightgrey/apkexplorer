<?php
/**
 * Captcha: Cloudflare Turnstile or Google reCAPTCHA (v2 checkbox or v3 invisible), for the
 * forms ticked under APK Explorer → Captcha: login, register, lost password, comments and the
 * contact form (DESIGN.md §12.3).
 *
 * Emergency kill switch (e.g. a bad key blocks every enquiry): add
 * define( 'APKX_CAPTCHA_DISABLED', true ); to wp-config.php.
 *
 * @package apkexplorer
 * @author  Vincent Layte (https://vincelayte.me/)
 */

namespace APKX;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Provider selection, browser config and server-side verification.
 */
final class Captcha {

	/**
	 * Minimum reCAPTCHA v3 score.
	 */
	private const V3_MIN_SCORE = 0.5;

	/**
	 * The active provider: none, turnstile or recaptcha. A provider without both keys is off.
	 */
	public static function provider(): string {
		if ( defined( 'APKX_CAPTCHA_DISABLED' ) && APKX_CAPTCHA_DISABLED ) {
			return 'none';
		}
		$s        = Settings::section( 'captcha' );
		$provider = (string) ( $s['provider'] ?? 'none' );

		if ( 'turnstile' === $provider && '' !== (string) $s['turnstile_site'] && '' !== (string) $s['turnstile_secret'] ) {
			return 'turnstile';
		}
		if ( 'recaptcha' === $provider && '' !== (string) $s['recaptcha_site'] && '' !== (string) $s['recaptcha_secret'] ) {
			return 'recaptcha';
		}
		return 'none';
	}

	/** Forms that can be protected, each with its own tick. */
	public const FORMS = [ 'login', 'register', 'lostpassword', 'comments', 'contact' ];

	/**
	 * Whether a form shows (and checks) the captcha: a provider is set up and the form is ticked.
	 *
	 * @param string $form One of self::FORMS.
	 */
	public static function enabled_for( string $form ): bool {
		return 'none' !== self::provider() && in_array( $form, self::FORMS, true ) && (bool) Settings::get( 'captcha.form_' . $form );
	}

	/**
	 * The provider's script origin, for a preconnect hint.
	 */
	public static function origin(): string {
		return match ( self::provider() ) {
			'turnstile' => 'https://challenges.cloudflare.com',
			'recaptcha' => 'https://www.google.com',
			default     => '',
		};
	}

	/**
	 * What the SPA forms need in the browser (never a secret), or null when off.
	 * `forms` lists the ticked forms, so the widget only loads where it is used.
	 *
	 * @return array{provider:string, siteKey:string, version:string, forms:string[]}|null
	 */
	public static function client_config(): ?array {
		$provider = self::provider();
		if ( 'none' === $provider ) {
			return null;
		}
		$s = Settings::section( 'captcha' );
		return [
			'provider' => $provider,
			'siteKey'  => (string) ( 'turnstile' === $provider ? $s['turnstile_site'] : $s['recaptcha_site'] ),
			'version'  => 'recaptcha' === $provider ? ( 'v2' === $s['recaptcha_version'] ? 'v2' : 'v3' ) : '',
			'forms'    => array_values( array_filter( self::FORMS, [ self::class, 'enabled_for' ] ) ),
		];
	}

	/**
	 * Verify the token posted with the form.
	 *
	 * @param array  $params Raw (unslashed) form fields.
	 * @param string $ip     Visitor IP.
	 * @return true|WP_Error
	 */
	public static function verify( array $params, string $ip ) {
		$provider = self::provider();
		if ( 'none' === $provider ) {
			return true;
		}

		$field = 'turnstile' === $provider ? 'cf-turnstile-response' : 'g-recaptcha-response';
		$token = is_scalar( $params[ $field ] ?? null ) ? trim( (string) $params[ $field ] ) : '';
		if ( '' === $token ) {
			return new WP_Error( 'apkx_captcha_missing', __( 'Please complete the spam check and try again.', 'apkexplorer' ), [ 'status' => 400 ] );
		}

		$s   = Settings::section( 'captcha' );
		$url = 'turnstile' === $provider
			? 'https://challenges.cloudflare.com/turnstile/v0/siteverify'
			: 'https://www.google.com/recaptcha/api/siteverify';

		$response = wp_remote_post(
			$url,
			[
				'timeout' => 8,
				'body'    => [
					'secret'   => (string) ( 'turnstile' === $provider ? $s['turnstile_secret'] : $s['recaptcha_secret'] ),
					'response' => $token,
					'remoteip' => $ip,
				],
			]
		);

		$body = is_wp_error( $response ) ? null : json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $body ) || empty( $body['success'] ) ) {
			return new WP_Error( 'apkx_captcha_failed', __( 'The spam check failed. Please try again.', 'apkexplorer' ), [ 'status' => 400 ] );
		}

		// v3 is invisible and scores every request; v2 tokens carry no score.
		if ( 'recaptcha' === $provider && isset( $body['score'] ) && (float) $body['score'] < self::V3_MIN_SCORE ) {
			return new WP_Error( 'apkx_captcha_score', __( 'The spam check failed. Please try again.', 'apkexplorer' ), [ 'status' => 400 ] );
		}

		return true;
	}
}
