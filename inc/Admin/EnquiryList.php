<?php
/**
 * Enquiries list (edit.php?post_type=apkx_enquiry), styled like the single enquiry view.
 *
 * WordPress's list table still does the work (search, All/Trash views, bulk trash,
 * pagination, sorting); this adds the APKX header bar, friendlier columns and row links,
 * and admin.css (.apkx-enquiries-screen) gives the table the card look.
 *
 * @package apkexplorer
 * @author  Vincent Layte (https://vincelayte.me/)
 */

namespace APKX\Admin;

use APKX\Enquiries;

defined( 'ABSPATH' ) || exit;

/**
 * Branded enquiries list.
 */
final class EnquiryList {

	/**
	 * Register hooks.
	 */
	public function hooks(): void {
		$type = Enquiries::POST_TYPE;
		add_filter( "manage_{$type}_posts_columns", [ $this, 'columns' ] );
		add_action( "manage_{$type}_posts_custom_column", [ $this, 'column' ], 10, 2 );
		add_filter( "manage_edit-{$type}_sortable_columns", [ $this, 'sortable' ] );
		add_filter( 'list_table_primary_column', [ $this, 'primary_column' ], 10, 2 );
		add_filter( 'post_row_actions', [ $this, 'row_actions' ], 10, 2 );
		add_filter( 'admin_body_class', [ $this, 'body_class' ] );
		add_action( 'all_admin_notices', [ $this, 'header' ] );
		add_filter( "bulk_actions-edit-{$type}", [ $this, 'bulk_actions' ] );
		add_filter( "views_edit-{$type}", [ $this, 'views' ] );
		add_action( 'load-edit.php', [ $this, 'backfill' ] );
		add_action( 'restrict_manage_posts', [ $this, 'filters' ], 10, 2 );
		add_action( 'pre_get_posts', [ $this, 'apply_filters' ] );
	}

	/**
	 * Index enquiries saved before search indexing existed (once; new ones are indexed on save).
	 */
	public function backfill(): void {
		if ( ! self::is_list_screen() || '2' === get_option( 'apkx_enquiry_index' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$ids = get_posts(
			[
				'post_type'        => Enquiries::POST_TYPE,
				'post_status'      => 'any',
				'posts_per_page'   => -1,
				'fields'           => 'ids',
				'suppress_filters' => true,
				'meta_query'       => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- one-time admin backfill.
					[
						'key'     => Enquiries::MAIL_META,
						'compare' => 'NOT EXISTS',
					],
				],
			]
		);
		foreach ( $ids as $id ) {
			$data = (array) get_post_meta( (int) $id, Enquiries::META, true );
			wp_update_post(
				[
					'ID'           => (int) $id,
					'post_content' => Enquiries::search_text( $data ),
				]
			);
			Enquiries::store_filters( (int) $id, $data );
		}
		update_option( 'apkx_enquiry_index', '2', false );
	}

	/**
	 * Topic and email-status dropdowns beside the date filter.
	 *
	 * @param string $post_type Post type of the list.
	 * @param string $which     top|bottom.
	 */
	public function filters( string $post_type, string $which = 'top' ): void {
		if ( Enquiries::POST_TYPE !== $post_type || 'top' !== $which ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only list filters.
		$topic = isset( $_GET['apkx_topic'] ) ? sanitize_text_field( wp_unslash( $_GET['apkx_topic'] ) ) : '';
		$mail  = isset( $_GET['apkx_mail'] ) ? sanitize_key( wp_unslash( $_GET['apkx_mail'] ) ) : '';
		// phpcs:enable

		// Topics from the Contact settings, plus any older ones still on saved enquiries.
		global $wpdb;
		$saved  = (array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value <> ''", Enquiries::TOPIC_META ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- small admin-only lookup.
		$topics = array_values( array_unique( array_merge( array_map( 'strval', (array) \APKX\Settings::get( 'contact.topics', [] ) ), array_map( 'strval', $saved ) ) ) );

		echo '<label class="screen-reader-text" for="apkx-filter-topic">' . esc_html__( 'Filter by topic', 'apkexplorer' ) . '</label>';
		echo '<select name="apkx_topic" id="apkx-filter-topic"><option value="">' . esc_html__( 'All topics', 'apkexplorer' ) . '</option>';
		foreach ( $topics as $t ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $t ), selected( $topic, $t, false ), esc_html( $t ) );
		}
		echo '</select>';

		echo '<label class="screen-reader-text" for="apkx-filter-mail">' . esc_html__( 'Filter by email status', 'apkexplorer' ) . '</label>';
		echo '<select name="apkx_mail" id="apkx-filter-mail">';
		foreach (
			[
				''     => __( 'Any email status', 'apkexplorer' ),
				'sent' => __( 'Delivered', 'apkexplorer' ),
				'fail' => __( 'Not delivered', 'apkexplorer' ),
			] as $value => $label
		) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $value ), selected( $mail, $value, false ), esc_html( $label ) );
		}
		echo '</select>';
	}

	/**
	 * Apply the Topic and Email filters to the list query.
	 *
	 * @param \WP_Query $query Query.
	 */
	public function apply_filters( \WP_Query $query ): void {
		if ( ! is_admin() || ! $query->is_main_query() || Enquiries::POST_TYPE !== $query->get( 'post_type' ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only list filters.
		$topic = isset( $_GET['apkx_topic'] ) ? sanitize_text_field( wp_unslash( $_GET['apkx_topic'] ) ) : '';
		$mail  = isset( $_GET['apkx_mail'] ) ? sanitize_key( wp_unslash( $_GET['apkx_mail'] ) ) : '';
		// phpcs:enable

		$meta = [];
		if ( '' !== $topic ) {
			$meta[] = [
				'key'   => Enquiries::TOPIC_META,
				'value' => $topic,
			];
		}
		if ( in_array( $mail, [ 'sent', 'fail' ], true ) ) {
			$meta[] = [
				'key'   => Enquiries::MAIL_META,
				'value' => 'sent' === $mail ? '1' : '0',
			];
		}
		if ( $meta ) {
			$query->set( 'meta_query', array_merge( [ 'relation' => 'AND' ], $meta ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- admin list filter.
		}
	}

	/**
	 * Every enquiry is stored as private, so the "Private" view just repeats "All".
	 *
	 * @param array $views View links.
	 */
	public function views( array $views ): array {
		unset( $views['private'] );
		return $views;
	}

	/**
	 * Whether the current screen is the enquiries list.
	 */
	private static function is_list_screen(): bool {
		$screen = get_current_screen();
		return $screen && 'edit' === $screen->base && Enquiries::POST_TYPE === $screen->post_type;
	}

	/**
	 * Body class that scopes the list styling in admin.css.
	 *
	 * @param string $classes Space-separated classes.
	 */
	public function body_class( string $classes ): string {
		return self::is_list_screen() ? $classes . ' apkx-enquiries-screen' : $classes;
	}

	/**
	 * The APKX header bar, above the views and the table (admin notices print inside .wrap).
	 */
	public function header(): void {
		if ( ! self::is_list_screen() ) {
			return;
		}
		$counts = wp_count_posts( Enquiries::POST_TYPE );
		$total  = (int) ( $counts->private ?? 0 );
		echo '<div class="apkx-admin apkx-enquiries-head">';
		EnquiryView::header_bar(
			__( 'Enquiries', 'apkexplorer' ),
			static function () use ( $total ): void {
				printf(
					'<span class="tw:mr-2 tw:text-sm tw:text-neutral-300">%s</span>',
					esc_html(
						/* translators: %s: number of enquiries */
						sprintf( _n( '%s enquiry', '%s enquiries', $total, 'apkexplorer' ), number_format_i18n( $total ) )
					)
				);
				printf( '<a class="apkx-button apkx-button-outline-light" href="%s">%s</a>', esc_url( admin_url( 'admin.php?page=apkx-general' ) ), esc_html__( 'Theme settings', 'apkexplorer' ) );
				printf( '<a class="apkx-button apkx-button-light" href="%s" target="_blank" rel="noopener">%s <span aria-hidden="true">↗</span></a>', esc_url( home_url( '/' ) ), esc_html__( 'View site', 'apkexplorer' ) );
			}
		);
		echo '</div>';
	}

	/**
	 * Columns: who, topic, message preview, mail status, received.
	 *
	 * @param array $columns Columns.
	 */
	public function columns( array $columns ): array {
		return [
			'cb'          => $columns['cb'] ?? '',
			'apkx_from'     => __( 'From', 'apkexplorer' ),
			'apkx_topic'    => __( 'Topic', 'apkexplorer' ),
			'apkx_message'  => __( 'Message', 'apkexplorer' ),
			'apkx_mail'     => __( 'Email', 'apkexplorer' ),
			'apkx_received' => __( 'Received', 'apkexplorer' ),
		];
	}

	/**
	 * Received sorts by post date (newest first is the default order).
	 *
	 * @param array $columns Sortable columns.
	 */
	public function sortable( array $columns ): array {
		$columns['apkx_received'] = [ 'date', true ];
		return $columns;
	}

	/**
	 * Row actions sit under the name.
	 *
	 * @param string $column Default primary column.
	 * @param string $screen Screen ID.
	 */
	public function primary_column( string $column, string $screen ): string {
		return 'edit-' . Enquiries::POST_TYPE === $screen ? 'apkx_from' : $column;
	}

	/**
	 * Enquiries are read-only: "Open" instead of Edit, no Quick Edit.
	 *
	 * @param array    $actions Row actions.
	 * @param \WP_Post $post    Post.
	 */
	public function row_actions( array $actions, \WP_Post $post ): array {
		if ( Enquiries::POST_TYPE !== $post->post_type ) {
			return $actions;
		}
		unset( $actions['inline hide-if-no-js'], $actions['edit'], $actions['view'] );
		if ( 'trash' !== $post->post_status ) {
			$actions = [
				'apkx_open' => sprintf( '<a href="%s">%s</a>', esc_url( (string) get_edit_post_link( $post->ID ) ), esc_html__( 'Open', 'apkexplorer' ) ),
			] + $actions;
		}
		return $actions;
	}

	/**
	 * No "Edit" bulk action (there is nothing to edit).
	 *
	 * @param array $actions Bulk actions.
	 */
	public function bulk_actions( array $actions ): array {
		unset( $actions['edit'] );
		return $actions;
	}

	/**
	 * Column values.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Post ID.
	 */
	public function column( string $column, int $post_id ): void {
		$data = (array) get_post_meta( $post_id, Enquiries::META, true );

		switch ( $column ) {
			case 'apkx_from':
				$name  = (string) ( $data['name'] ?? '' );
				$email = (string) ( $data['email'] ?? '' );
				$link  = 'trash' === get_post_status( $post_id ) ? '' : (string) get_edit_post_link( $post_id );
				$label = '' !== $name ? $name : __( '(no name)', 'apkexplorer' );
				echo $link // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the sprintf below.
					? sprintf( '<a class="apkx-enquiry-name row-title" href="%s">%s</a>', esc_url( $link ), esc_html( $label ) )
					: sprintf( '<strong class="apkx-enquiry-name">%s</strong>', esc_html( $label ) );
				$app     = ! empty( $data['app_id'] ) ? get_the_title( (int) $data['app_id'] ) : '';
				$contact = array_filter( [ $email, '' !== $app ? '📱 ' . $app : '' ] );
				if ( $contact ) {
					printf( '<span class="apkx-enquiry-contact">%s</span>', esc_html( implode( ' · ', $contact ) ) );
				}
				break;

			case 'apkx_topic':
				$topic = (string) ( $data['topic'] ?? '' );
				if ( '' !== $topic ) {
					printf( '<span class="apkx-chip">%s</span>', esc_html( $topic ) );
				}
				break;

			case 'apkx_message':
				$message = trim( (string) ( $data['message'] ?? '' ) );
				printf( '<span class="apkx-enquiry-excerpt">%s</span>', esc_html( wp_trim_words( $message, 16, '…' ) ) );
				break;

			case 'apkx_mail':
				$sent = ! empty( $data['mail_sent'] );
				printf(
					'<span class="apkx-status %s"><span class="apkx-status-dot" aria-hidden="true"></span>%s</span>',
					$sent ? 'is-ok' : 'is-warn',
					$sent ? esc_html__( 'Delivered', 'apkexplorer' ) : esc_html__( 'Not delivered', 'apkexplorer' )
				);
				break;

			case 'apkx_received':
				$time = (int) get_post_time( 'U', true, $post_id );
				printf(
					'<time class="apkx-enquiry-time" datetime="%1$s" title="%2$s">%3$s<span>%2$s</span></time>',
					esc_attr( gmdate( 'c', $time ) ),
					esc_attr( wp_date( 'j M Y, g:ia', $time ) ),
					esc_html(
						/* translators: %s: human time difference, e.g. "3 hours" */
						sprintf( __( '%s ago', 'apkexplorer' ), human_time_diff( $time ) )
					)
				);
				break;
		}
	}
}
