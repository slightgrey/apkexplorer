<?php
/**
 * Captcha on wp-login.php: Login, Register and Lost password, each with its own tick under
 * APK Explorer → Captcha (DESIGN.md §12.3).
 *
 * Kill switch if a bad key locks you out: define( 'APKX_CAPTCHA_DISABLED', true ); in wp-config.php.
 *
 * @package apkexplorer
 * @author  Vincent Layte (https://vincelayte.me/)
 */

namespace APKX;

use WP_Error;
use WP_User;

defined( 'ABSPATH' ) || exit;

/**
 * Login-screen captcha.
 */
final class LoginCaptcha {

	/**
	 * Register hooks.
	 */
	public function hooks(): void {
		add_action( 'login_form', [ $this, 'widget_login' ] );
		add_action( 'register_form', [ $this, 'widget_register' ] );
		add_action( 'lostpassword_form', [ $this, 'widget_lostpassword' ] );
		add_action( 'login_enqueue_scripts', [ $this, 'scripts' ] );
		add_filter( 'authenticate', [ $this, 'check_login' ], 30, 3 );
		add_filter( 'registration_errors', [ $this, 'check_register' ], 10, 3 );
		add_action( 'lostpassword_post', [ $this, 'check_lostpassword' ], 10, 1 );
	}

	/**
	 * The form shown on this wp-login.php screen.
	 */
	private static function current_form(): string {
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : 'login'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- routing only.
		return match ( $action ) {
			'register'                    => 'register',
			'lostpassword', 'retrievepassword' => 'lostpassword',
			default                       => 'login',
		};
	}

	/**
	 * Provider script on wp-login.php, only when the current form is ticked.
	 */
	public function scripts(): void {
		if ( ! Captcha::enabled_for( self::current_form() ) ) {
			return;
		}
		$cfg = Captcha::client_config();
		if ( ! $cfg ) {
			return;
		}
		if ( 'turnstile' === $cfg['provider'] ) {
			wp_enqueue_script( 'apkx-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/api.js', [], null, [ 'strategy' => 'defer' ] ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- third-party script.
			return;
		}
		if ( 'v3' === $cfg['version'] ) {
			wp_enqueue_script( 'apkx-recaptcha', 'https://www.google.com/recaptcha/api.js?render=' . rawurlencode( $cfg['siteKey'] ), [], null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- third-party script.
			// v3 has no widget: fetch a token just before the form submits.
			wp_add_inline_script(
				'apkx-recaptcha',
				sprintf(
					'document.addEventListener("submit",function(e){var f=e.target,i=f.querySelector("input[name=g-recaptcha-response]");if(!i||i.value)return;e.preventDefault();grecaptcha.ready(function(){grecaptcha.execute(%s,{action:"login"}).then(function(t){i.value=t;HTMLFormElement.prototype.submit.call(f);});});},true);',
					wp_json_encode( $cfg['siteKey'] )
				)
			);
			return;
		}
		wp_enqueue_script( 'apkx-recaptcha', 'https://www.google.com/recaptcha/api.js', [], null, [ 'strategy' => 'defer' ] ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- third-party script.
	}

	/**
	 * Login form widget.
	 */
	public function widget_login(): void {
		$this->widget( 'login' );
	}

	/**
	 * Register form widget.
	 */
	public function widget_register(): void {
		$this->widget( 'register' );
	}

	/**
	 * Lost password form widget.
	 */
	public function widget_lostpassword(): void {
		$this->widget( 'lostpassword' );
	}

	/**
	 * Print the widget box (or the hidden v3 field).
	 *
	 * @param string $form Form key.
	 */
	private function widget( string $form ): void {
		if ( ! Captcha::enabled_for( $form ) ) {
			return;
		}
		$cfg = Captcha::client_config();
		if ( ! $cfg ) {
			return;
		}
		if ( 'turnstile' === $cfg['provider'] ) {
			printf( '<div class="cf-turnstile" data-sitekey="%s" style="margin:0 0 16px"></div>', esc_attr( $cfg['siteKey'] ) );
		} elseif ( 'v3' === $cfg['version'] ) {
			echo '<input type="hidden" name="g-recaptcha-response" value="">';
		} else {
			printf( '<div class="g-recaptcha" data-sitekey="%s" style="margin:0 0 16px;transform:scale(.9);transform-origin:0 0"></div>', esc_attr( $cfg['siteKey'] ) );
		}
	}

	/**
	 * Verify on login (after the username/password check has run).
	 *
	 * @param WP_User|WP_Error|null $user     Result so far.
	 * @param string                $username Username.
	 * @param string                $password Password.
	 * @return WP_User|WP_Error|null
	 */
	public function check_login( $user, $username, $password ) {
		// Only a real form post: not cookie checks, XML-RPC or application passwords.
		if ( empty( $_POST['log'] ) || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- core login form has no nonce.
			return $user;
		}
		if ( ! Captcha::enabled_for( 'login' ) ) {
			return $user;
		}
		$ok = $this->verify();
		return true === $ok ? $user : $ok;
	}

	/**
	 * Verify on registration.
	 *
	 * @param WP_Error $errors Errors.
	 * @param string   $login  Username.
	 * @param string   $email  Email.
	 */
	public function check_register( WP_Error $errors, $login, $email ): WP_Error {
		if ( Captcha::enabled_for( 'register' ) ) {
			$ok = $this->verify();
			if ( true !== $ok ) {
				$errors->add( $ok->get_error_code(), $ok->get_error_message() );
			}
		}
		return $errors;
	}

	/**
	 * Verify on lost password.
	 *
	 * @param WP_Error $errors Errors.
	 */
	public function check_lostpassword( $errors ): void {
		if ( ! $errors instanceof WP_Error || ! Captcha::enabled_for( 'lostpassword' ) ) {
			return;
		}
		$ok = $this->verify();
		if ( true !== $ok ) {
			$errors->add( $ok->get_error_code(), $ok->get_error_message() );
		}
	}

	/**
	 * Check the posted token. One generic message for every failure.
	 *
	 * @return true|WP_Error
	 */
	private function verify() {
		$ip     = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$result = Captcha::verify( wp_unslash( $_POST ), (string) apply_filters( 'apkx_client_ip', $ip ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- the token is only passed to the provider.
		if ( true === $result ) {
			return true;
		}
		return new WP_Error( 'apkx_captcha', '<strong>' . esc_html__( 'Error:', 'apkexplorer' ) . '</strong> ' . esc_html__( 'The spam check failed. Please try again.', 'apkexplorer' ) );
	}
}
