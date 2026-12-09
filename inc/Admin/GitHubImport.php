<?php
/**
 * Apps → Fetch From GitHub (create a draft app from a public repository) and the "GitHub" side box
 * with "Update from GitHub" on the app screen. The work is done by APKX\GitHubImporter.
 *
 * @package apkexplorer
 * @author  Vincent Layte (https://vincelayte.me/)
 */

namespace APKX\Admin;

use APKX\GitHub;
use APKX\GitHubImporter;
use APKX\PostTypes;
use APKX\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * GitHub import screen, side box and their handlers.
 */
final class GitHubImport {

	// Not "apkx-…": Menu::highlight() claims those slugs for the APK Explorer settings menu.
	private const PAGE        = 'apkx_github_fetch';
	private const IMPORT      = 'apkx_github_import';
	private const SYNC        = 'apkx_github_sync';
	private const NOTICE      = 'apkx_github_notice_';
	private const NOTICE_TTL  = 60;

	/**
	 * Register hooks.
	 */
	public function hooks(): void {
		add_action( 'admin_menu', [ $this, 'menu' ] );
		add_action( 'admin_post_' . self::IMPORT, [ $this, 'handle_import' ] );
		add_action( 'admin_post_' . self::SYNC, [ $this, 'handle_sync' ] );
		add_action( 'add_meta_boxes_' . PostTypes::APP, [ $this, 'add_box' ] );
		add_action( 'admin_notices', [ $this, 'notices' ] );
	}

	/**
	 * Apps → Fetch From GitHub.
	 */
	public function menu(): void {
		add_submenu_page(
			'edit.php?post_type=' . PostTypes::APP,
			__( 'Fetch From GitHub', 'apkexplorer' ),
			__( 'Fetch From GitHub', 'apkexplorer' ),
			'edit_posts',
			self::PAGE,
			[ $this, 'render' ]
		);
	}

	/**
	 * The form.
	 */
	public function render(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		$last = isset( $_GET['repo'] ) ? esc_url_raw( wp_unslash( $_GET['repo'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- refills the form after an error.
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Fetch From GitHub', 'apkexplorer' ); ?></h1>
			<p><?php esc_html_e( 'Create an app from a public GitHub repository. The newest 10 releases that have an .apk file become its versions; downloads go straight to GitHub, so no APK is stored on this site.', 'apkexplorer' ); ?></p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::IMPORT ); ?>">
				<?php wp_nonce_field( self::IMPORT ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="apkx-gh-url"><?php esc_html_e( 'GitHub repository URL', 'apkexplorer' ); ?></label></th>
						<td>
							<input type="url" name="repo" id="apkx-gh-url" class="regular-text code" required placeholder="https://github.com/owner/repo" value="<?php echo esc_attr( $last ); ?>">
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="apkx-gh-folder"><?php esc_html_e( 'Folder', 'apkexplorer' ); ?></label></th>
						<td>
							<?php
							wp_dropdown_categories(
								[
									'taxonomy'          => PostTypes::FOLDER,
									'name'              => 'folder',
									'id'                => 'apkx-gh-folder',
									'hide_empty'        => 0,
									'hierarchical'      => 1,
									'show_option_none'  => __( '— No folder —', 'apkexplorer' ),
									'option_none_value' => 0,
									'orderby'           => 'name',
								]
							);
							?>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Fetch and create draft', 'apkexplorer' ) ); ?>
			</form>

			<h2><?php esc_html_e( 'What is imported', 'apkexplorer' ); ?></h2>
			<ul class="ul-disc">
				<li><?php esc_html_e( 'Title, short description, overview (the README), icon, banner and phone screenshots. Fastlane / F-Droid metadata is used when the repository has it.', 'apkexplorer' ); ?></li>
				<li><?php esc_html_e( 'Package name and minimum Android version from app/build.gradle(.kts), and features from the repository topics.', 'apkexplorer' ); ?></li>
				<li><?php esc_html_e( 'Versions with their release notes, size and SHA-256. Drafts and pre-releases are skipped.', 'apkexplorer' ); ?></li>
				<li><?php esc_html_e( 'The app is saved as a draft and opens for review. Later, “Update from GitHub” on the app adds new releases.', 'apkexplorer' ); ?></li>
			</ul>
			<p class="description"><?php esc_html_e( 'Without a token GitHub allows 60 requests an hour; an import uses about 4. Define APKX_GITHUB_TOKEN in wp-config.php for more. Respect each project’s license when you republish it.', 'apkexplorer' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Form handler: import, then open the new draft.
	 */
	public function handle_import(): void {
		check_admin_referer( self::IMPORT );
		if ( ! current_user_can( 'edit_posts' ) || ! current_user_can( 'upload_files' ) ) {
			wp_die( esc_html__( 'You are not allowed to create apps.', 'apkexplorer' ), 403 );
		}
		$url    = isset( $_POST['repo'] ) ? esc_url_raw( trim( wp_unslash( $_POST['repo'] ) ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- esc_url_raw.
		$folder = isset( $_POST['folder'] ) ? absint( $_POST['folder'] ) : 0;

		$result = GitHubImporter::import( $url, $folder );
		if ( is_wp_error( $result ) ) {
			$data = $result->get_error_data();
			self::flash( 'error', $result->get_error_message(), is_array( $data ) ? (string) ( $data['edit'] ?? '' ) : '' );
			wp_safe_redirect( add_query_arg( 'repo', rawurlencode( $url ), admin_url( 'edit.php?post_type=' . PostTypes::APP . '&page=' . self::PAGE ) ) );
			exit;
		}

		$message = sprintf(
			/* translators: 1: number of versions, 2: number of screenshots. */
			__( 'Imported from GitHub as a draft: %1$d version(s) and %2$d screenshot(s). Check the details, then Publish.', 'apkexplorer' ),
			$result['versions'],
			$result['screenshots']
		);
		self::flash( 'success', $message );
		wp_safe_redirect( (string) get_edit_post_link( $result['id'], 'raw' ) );
		exit;
	}

	/**
	 * Side box on apps that have a GitHub repository URL.
	 *
	 * @param \WP_Post $post App.
	 */
	public function add_box( \WP_Post $post ): void {
		if ( ! GitHub::parse_repo( (string) Settings::app( $post->ID )['github_url'] ) ) {
			return;
		}
		add_meta_box( 'apkx-github', __( 'GitHub', 'apkexplorer' ), [ $this, 'render_box' ], PostTypes::APP, 'side', 'default' );
	}

	/**
	 * "Update from GitHub".
	 *
	 * @param \WP_Post $post App.
	 */
	public function render_box( \WP_Post $post ): void {
		$repo = GitHub::parse_repo( (string) Settings::app( $post->ID )['github_url'] );
		if ( ! $repo ) {
			return;
		}
		$full = $repo['owner'] . '/' . $repo['repo'];
		$url  = wp_nonce_url( admin_url( 'admin-post.php?action=' . self::SYNC . '&post=' . $post->ID ), self::SYNC . '_' . $post->ID );
		printf( '<p><a href="%s" target="_blank" rel="noopener noreferrer" class="code">%s</a></p>', esc_url( 'https://github.com/' . $full ), esc_html( $full ) );
		printf( '<p><a href="%s" class="button">%s</a></p>', esc_url( $url ), esc_html__( 'Update from GitHub', 'apkexplorer' ) );
		printf( '<p class="description">%s</p>', esc_html__( 'Adds new releases (of the newest 10) to the top of Versions. Nothing else changes. Save your edits first: unsaved changes are lost.', 'apkexplorer' ) );
	}

	/**
	 * "Update from GitHub" handler.
	 */
	public function handle_sync(): void {
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked next.
		check_admin_referer( self::SYNC . '_' . $post_id );
		if ( ! $post_id || PostTypes::APP !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die( esc_html__( 'You are not allowed to edit this app.', 'apkexplorer' ), 403 );
		}

		$result = GitHubImporter::sync( $post_id );
		if ( is_wp_error( $result ) ) {
			self::flash( 'error', $result->get_error_message() );
		} elseif ( ! $result['added'] ) {
			self::flash( 'info', __( 'Already up to date: no new releases with an APK on GitHub.', 'apkexplorer' ) );
		} else {
			self::flash(
				'success',
				sprintf(
					/* translators: 1: number of versions, 2: version list. */
					_n( 'Added %1$d new version from GitHub: %2$s.', 'Added %1$d new versions from GitHub: %2$s.', count( $result['added'] ), 'apkexplorer' ),
					count( $result['added'] ),
					implode( ', ', $result['added'] )
				)
			);
		}
		wp_safe_redirect( (string) get_edit_post_link( $post_id, 'raw' ) );
		exit;
	}

	/**
	 * Keep a notice for the current user's next screen.
	 *
	 * @param string $type    success | error | info.
	 * @param string $message Message.
	 * @param string $link    Optional edit link shown after the message.
	 */
	private static function flash( string $type, string $message, string $link = '' ): void {
		set_transient(
			self::NOTICE . get_current_user_id(),
			[
				'type'    => $type,
				'message' => $message,
				'link'    => $link,
			],
			self::NOTICE_TTL
		);
	}

	/**
	 * Show (once) the notice left by a handler.
	 */
	public function notices(): void {
		$key    = self::NOTICE . get_current_user_id();
		$notice = get_transient( $key );
		if ( ! is_array( $notice ) ) {
			return;
		}
		delete_transient( $key );
		$type = in_array( $notice['type'] ?? '', [ 'success', 'error', 'info' ], true ) ? $notice['type'] : 'info';
		$link = '' !== ( $notice['link'] ?? '' ) ? sprintf( ' <a href="%s">%s</a>', esc_url( $notice['link'] ), esc_html__( 'Open it', 'apkexplorer' ) ) : '';
		printf(
			'<div class="notice notice-%1$s is-dismissible"><p>%2$s%3$s</p></div>',
			esc_attr( $type ),
			esc_html( (string) ( $notice['message'] ?? '' ) ),
			$link // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		);
	}
}
