<?php
/**
 * GET/POST /wp-json/apkx/v1/comments/{id} (DESIGN.md §5.1, §11.3): the Comments tab.
 *
 * Posting runs the captcha (when ticked for Comments) and then wp_handle_comment_submission(),
 * so core moderation, "comments open", flood control and the name/email rules all still apply.
 *
 * @package apkexplorer
 * @author  Vincent Layte (https://vincelayte.me/)
 */

namespace APKX\Rest;

use APKX\Captcha;
use APKX\PostTypes;
use WP_Comment;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * App comments.
 */
final class CommentsController {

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
		$args = [
			'id' => [
				'type'              => 'integer',
				'required'          => true,
				'validate_callback' => static fn( $id ): bool => self::app_ok( (int) $id ),
			],
		];

		register_rest_route(
			'apkx/v1',
			'/comments/(?P<id>\d+)',
			[
				[
					'methods'             => 'GET',
					'callback'            => [ $this, 'list' ],
					'permission_callback' => '__return_true',
					'args'                => $args,
				],
				[
					'methods'             => 'POST',
					'callback'            => [ $this, 'create' ],
					// Public form: protected by the nonce, captcha and core's flood control.
					'permission_callback' => '__return_true',
					'args'                => $args,
				],
			]
		);
	}

	/**
	 * A published app.
	 *
	 * @param int $id Post ID.
	 */
	private static function app_ok( int $id ): bool {
		return $id > 0 && PostTypes::APP === get_post_type( $id ) && 'publish' === get_post_status( $id );
	}

	/**
	 * Approved comments as a nested tree.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function list( WP_REST_Request $request ): WP_REST_Response {
		$comments = get_comments(
			[
				'post_id' => (int) $request['id'],
				'status'  => 'approve',
				'type'    => 'comment',
				'orderby' => 'comment_date_gmt',
				'order'   => 'ASC',
			]
		);
		$depth    = get_option( 'thread_comments' ) ? max( 1, (int) get_option( 'thread_comments_depth' ) ) : 1;
		$nodes    = [];
		foreach ( $comments as $c ) {
			$nodes[ (int) $c->comment_ID ] = self::shape( $c ) + [ 'children' => [] ];
		}
		$roots = [];
		foreach ( $nodes as $id => &$node ) {
			$parent = (int) $node['parent'];
			if ( $depth > 1 && $parent && isset( $nodes[ $parent ] ) ) {
				$nodes[ $parent ]['children'][] = &$node;
			} else {
				$roots[] = &$node;
			}
		}
		unset( $node );

		return new WP_REST_Response(
			[
				'comments' => json_decode( (string) wp_json_encode( $roots ), true ) ?: [],
				'open'     => comments_open( (int) $request['id'] ),
				'count'    => count( $comments ),
			],
			200
		);
	}

	/**
	 * Post a comment.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function create( WP_REST_Request $request ) {
		if ( ! wp_verify_nonce( (string) $request->get_header( 'X-WP-Nonce' ), 'wp_rest' ) ) {
			return new WP_Error( 'apkx_bad_nonce', __( 'Your session expired. Please reload the page and try again.', 'apkexplorer' ), [ 'status' => 400 ] );
		}
		$params = $request->get_json_params();
		$params = is_array( $params ) ? $params : [];

		if ( Captcha::enabled_for( 'comments' ) ) {
			$verified = Captcha::verify( $params, ContactController::client_ip() );
			if ( is_wp_error( $verified ) ) {
				return $verified;
			}
		}

		$str     = static fn( string $key ): string => is_scalar( $params[ $key ] ?? null ) ? (string) $params[ $key ] : '';
		$comment = wp_handle_comment_submission(
			[
				'comment_post_ID' => (int) $request['id'],
				'author'          => $str( 'author' ),
				'email'           => $str( 'email' ),
				'url'             => '',
				'comment'         => $str( 'comment' ),
				'comment_parent'  => (int) $str( 'parent' ),
			]
		);

		if ( is_wp_error( $comment ) ) {
			$code   = $comment->get_error_code();
			$prefix = __( 'Error:' ); // phpcs:ignore WordPress.WP.I18n.MissingArgDomain -- core's own string, so it matches core's message.
			return new WP_Error(
				'apkx_comment_' . $code,
				// Core prefixes some messages with "Error: ", which reads oddly in the form.
				(string) preg_replace( '/^\s*' . preg_quote( $prefix, '/' ) . '\s*/i', '', wp_strip_all_tags( $comment->get_error_message() ) ),
				[ 'status' => 'comment_flood' === $code ? 429 : 400 ]
			);
		}

		return new WP_REST_Response(
			[
				'comment'  => self::shape( $comment ),
				'approved' => '1' === (string) $comment->comment_approved,
				'message'  => '1' === (string) $comment->comment_approved
					? __( 'Thanks! Your comment is live.', 'apkexplorer' )
					: __( 'Your comment is awaiting moderation.', 'apkexplorer' ),
			],
			201
		);
	}

	/**
	 * Public fields of a comment.
	 *
	 * @param WP_Comment $c Comment.
	 */
	private static function shape( WP_Comment $c ): array {
		return [
			'id'      => (int) $c->comment_ID,
			'parent'  => (int) $c->comment_parent,
			'author'  => html_entity_decode( get_comment_author( $c ), ENT_QUOTES, 'UTF-8' ),
			'date'    => gmdate( 'c', (int) strtotime( $c->comment_date_gmt . ' UTC' ) ),
			'content' => wpautop( wp_kses( $c->comment_content, [] ) ),
		];
	}
}
