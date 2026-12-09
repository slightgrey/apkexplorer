<?php
/**
 * Apps → Fetch From GitHub (create draft apps from public repositories) and the "GitHub" side box
 * with "Update from GitHub" on the app screen. The work is done by APKX\GitHubImporter.
 *
 * The page imports a list of repositories in the browser (assets/js/github-import.js), one
 * request to apkx/v1/github/import per repository (Rest\GitHubController), with a progress bar.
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
	private const PAGE       = 'apkx_github_fetch';
	private const SYNC       = 'apkx_github_sync';
	private const NOTICE     = 'apkx_github_notice_';
	private const NOTICE_TTL = 60;

	/**
	 * Hook suffix of the page.
	 *
	 * @var string
	 */
	private string $hook = '';

	/**
	 * Register hooks.
	 */
	public function hooks(): void {
		add_action( 'admin_menu', [ $this, 'menu' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'assets' ] );
		add_action( 'admin_post_' . self::SYNC, [ $this, 'handle_sync' ] );
		add_action( 'add_meta_boxes_' . PostTypes::APP, [ $this, 'add_box' ] );
		add_action( 'admin_notices', [ $this, 'notices' ] );
	}

	/**
	 * Apps → Fetch From GitHub.
	 */
	public function menu(): void {
		$this->hook = (string) add_submenu_page(
			'edit.php?post_type=' . PostTypes::APP,
			__( 'Fetch From GitHub', 'apkexplorer' ),
			__( 'Fetch From GitHub', 'apkexplorer' ),
			'edit_posts',
			self::PAGE,
			[ $this, 'render' ]
		);
	}

	/**
	 * The page's script, with the REST URLs, nonce and texts.
	 *
	 * @param string $hook Admin page hook.
	 */
	public function assets( string $hook ): void {
		if ( '' === $this->hook || $hook !== $this->hook ) {
			return;
		}
		wp_enqueue_script( 'apkx-github-import', get_template_directory_uri() . '/assets/js/github-import.js', [], APKX_VERSION, true );
		wp_add_inline_script(
			'apkx-github-import',
			'window.APKXGitHubImport=' . wp_json_encode(
				[
					'import' => esc_url_raw( rest_url( 'apkx/v1/github/import' ) ),
					'limits' => esc_url_raw( rest_url( 'apkx/v1/github/limits' ) ),
					'nonce'  => wp_create_nonce( 'wp_rest' ),
					'calls'  => 4, // API requests per import.
					'i18n'   => [
						'found'      => __( '%d repositories found', 'apkexplorer' ),
						'none'       => __( 'No GitHub repositories found yet. Paste URLs or owner/repo, one per line.', 'apkexplorer' ),
						'wildcard'   => __( 'not one repository (skipped)', 'apkexplorer' ),
						'waiting'    => __( 'Waiting', 'apkexplorer' ),
						'working'    => __( 'Fetching from GitHub…', 'apkexplorer' ),
						'done'       => __( 'Draft created', 'apkexplorer' ),
						'details'    => __( '%1$d versions, %2$d screenshots', 'apkexplorer' ),
						'noIcon'     => __( 'no icon image in the repo', 'apkexplorer' ),
						'exists'     => __( 'Already on the site', 'apkexplorer' ),
						'failed'     => __( 'Failed', 'apkexplorer' ),
						'skipped'    => __( 'Not started', 'apkexplorer' ),
						'stopped'    => __( 'Stopped.', 'apkexplorer' ),
						'rateStop'   => __( 'Stopped: GitHub rate limit reached. Run the same list again later; apps already imported are skipped.', 'apkexplorer' ),
						'timeout'    => __( 'No answer from the server. It may still have finished: check Apps, then run the list again (apps already imported are skipped).', 'apkexplorer' ),
						'progress'   => __( '%1$d of %2$d', 'apkexplorer' ),
						'summary'    => __( 'Finished: %1$d created, %2$d already on the site, %3$d failed.', 'apkexplorer' ),
						'rate'       => __( 'GitHub requests left this hour: %1$d of %2$d (resets %3$s).', 'apkexplorer' ),
						'rateNeed'   => __( 'This list needs about %1$d requests but only %2$d are left until %3$s, so it will stop part-way. Add a token (APKX_GITHUB_TOKEN) or import fewer at a time.', 'apkexplorer' ),
						'leave'      => __( 'An import is running. Leave anyway?', 'apkexplorer' ),
						'open'       => __( 'Edit', 'apkexplorer' ),
						'confirm'    => __( 'Create %d draft apps from GitHub?', 'apkexplorer' ),
					],
				]
			) . ';',
			'before'
		);
	}

	/**
	 * The page. Works with the script above; without JavaScript it shows a note.
	 */
	public function render(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		?>
		<div class="wrap" id="apkx-gh">
			<h1><?php esc_html_e( 'Fetch From GitHub', 'apkexplorer' ); ?></h1>
			<p><?php esc_html_e( 'Create draft apps from public GitHub repositories. The newest 10 releases with an .apk file become each app’s versions; downloads go straight to GitHub, so no APK is stored on this site.', 'apkexplorer' ); ?></p>
			<noscript><div class="notice notice-error"><p><?php esc_html_e( 'This page needs JavaScript.', 'apkexplorer' ); ?></p></div></noscript>

			<form id="apkx-gh-form">
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="apkx-gh-repos"><?php esc_html_e( 'GitHub repositories', 'apkexplorer' ); ?></label></th>
						<td>
							<textarea id="apkx-gh-repos" class="large-text code" rows="10" required placeholder="https://github.com/TeamNewPipe/NewPipe&#10;beemdevelopment/Aegis&#10;Seal: video downloader (JunkFood02/Seal)"></textarea>
							<p class="description"><?php esc_html_e( 'One per line: a github.com URL, owner/repo, or any line with (owner/repo) in it. Other lines are ignored.', 'apkexplorer' ); ?></p>
							<p id="apkx-gh-found" class="description" aria-live="polite"></p>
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
							<p class="description"><?php esc_html_e( 'Every app in this list goes into this folder. Import each category as its own list.', 'apkexplorer' ); ?></p>
						</td>
					</tr>
				</table>
				<p class="submit">
					<button type="submit" class="button button-primary" id="apkx-gh-start"><?php esc_html_e( 'Fetch and create drafts', 'apkexplorer' ); ?></button>
					<button type="button" class="button" id="apkx-gh-stop" hidden><?php esc_html_e( 'Stop after this one', 'apkexplorer' ); ?></button>
				</p>
			</form>

			<p id="apkx-gh-rate" class="description"></p>

			<div id="apkx-gh-run" hidden>
				<p>
					<progress id="apkx-gh-bar" max="1" value="0" style="width:100%;max-width:40rem;height:1.25rem"></progress><br>
					<strong id="apkx-gh-count" aria-live="polite"></strong>
				</p>
				<div id="apkx-gh-message" class="notice inline" hidden><p></p></div>
				<table class="widefat striped" style="max-width:60rem">
					<thead><tr>
						<th scope="col"><?php esc_html_e( 'Repository', 'apkexplorer' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Status', 'apkexplorer' ); ?></th>
					</tr></thead>
					<tbody id="apkx-gh-rows"></tbody>
				</table>
			</div>

			<h2><?php esc_html_e( 'What is imported', 'apkexplorer' ); ?></h2>
			<ul class="ul-disc">
				<li><?php esc_html_e( 'Title, short description, overview (the README), icon, banner and phone screenshots. Fastlane / F-Droid metadata is used when the repository has it.', 'apkexplorer' ); ?></li>
				<li><?php esc_html_e( 'Package name and minimum Android version from app/build.gradle(.kts), and features from the repository topics.', 'apkexplorer' ); ?></li>
				<li><?php esc_html_e( 'Versions with their release notes, size and SHA-256. Drafts and pre-releases are skipped.', 'apkexplorer' ); ?></li>
				<li><?php esc_html_e( 'Each app is saved as a draft for review. Repositories already on the site are skipped. Later, “Update from GitHub” on an app adds its new releases.', 'apkexplorer' ); ?></li>
			</ul>
			<p class="description"><?php esc_html_e( 'Each import uses 4 GitHub API requests. Without a token GitHub allows 60 an hour (about 15 imports); define APKX_GITHUB_TOKEN in wp-config.php for 5,000. Respect each project’s license when you republish it.', 'apkexplorer' ); ?></p>
		</div>
		<?php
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
