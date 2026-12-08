<?php
/**
 * Sample content for trying the theme: folders, a dozen fictional apps with generated icons,
 * screenshots, banners and small placeholder .apk files, a few comments and a Contact page.
 *
 * Run from the command line (the theme must be active):
 *   php scripts/sample-content.php --url=https://example.test          add the samples
 *   php scripts/sample-content.php --url=https://example.test --remove remove them again
 *
 * --url is the site address (it sets HTTP_HOST for wp-config.php). --wp=/path/to/wordpress
 * points at the WordPress folder when the theme isn't in the usual wp-content/themes/ place.
 *
 * Everything it makes is marked with the meta key _apkx_sample, and --remove deletes only those
 * items. The .apk files are placeholders (a zip with a text manifest), not installable apps.
 * This script is a development tool: it isn't included in the release zip.
 *
 * @package apkexplorer
 * @author  Vincent Layte (https://vincelayte.me/)
 */

// phpcs:disable WordPress.WP.AlternativeFunctions, WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.WP.GlobalVariablesOverride.Prohibited -- CLI tool.

if ( 'cli' !== PHP_SAPI ) {
	exit( 1 );
}

$apkx_args = getopt( '', [ 'url:', 'wp:', 'remove' ] );
$apkx_url  = parse_url( (string) ( $apkx_args['url'] ?? 'http://localhost' ) );
$apkx_wp   = rtrim( (string) ( $apkx_args['wp'] ?? dirname( __DIR__, 4 ) ), '/\\' );

if ( ! is_readable( $apkx_wp . '/wp-load.php' ) ) {
	fwrite( STDERR, "wp-load.php not found in {$apkx_wp}. Pass --wp=/path/to/wordpress.\n" );
	exit( 1 );
}

$_SERVER['HTTP_HOST']      = ( $apkx_url['host'] ?? 'localhost' ) . ( isset( $apkx_url['port'] ) ? ':' . $apkx_url['port'] : '' );
$_SERVER['REQUEST_SCHEME'] = $apkx_url['scheme'] ?? 'http';
$_SERVER['HTTPS']          = 'https' === $_SERVER['REQUEST_SCHEME'] ? 'on' : 'off';
$_SERVER['REQUEST_URI']    = '/';
define( 'WP_USE_THEMES', false );
require $apkx_wp . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/post.php';

if ( ! class_exists( 'APKX\AppData' ) ) {
	fwrite( STDERR, "Activate the APK Explorer theme first.\n" );
	exit( 1 );
}

$apkx_admin = get_users(
	[
		'role'   => 'administrator',
		'number' => 1,
		'fields' => 'ID',
	]
);
wp_set_current_user( (int) ( $apkx_admin[0] ?? 0 ) );

const APKX_SAMPLE = '_apkx_sample';

if ( isset( $apkx_args['remove'] ) ) {
	apkx_sample_remove();
	exit( 0 );
}

if ( get_posts(
	[
		'post_type'   => 'any',
		'post_status' => 'any',
		'meta_key'    => APKX_SAMPLE,
		'numberposts' => 1,
		'fields'      => 'ids',
	]
) ) {
	fwrite( STDERR, "Sample content is already there. Run with --remove first to start again.\n" );
	exit( 1 );
}

apkx_sample_add();
exit( 0 );

/* -------------------------------------------------------------------------------- content */

/**
 * The folders: slug => [ name, parent slug, colour, description ].
 */
function apkx_sample_folders(): array {
	return [
		'games'        => [ 'Games', '', '', 'Arcade and puzzle games for Android.' ],
		'arcade'       => [ 'Arcade', 'games', '#f97316', 'Quick, reflex-driven games.' ],
		'puzzle'       => [ 'Puzzle', 'games', '#8b5cf6', 'Brain teasers and word games.' ],
		'productivity' => [ 'Productivity', '', '#0ea5e9', 'Notes, timers and habit tracking.' ],
		'tools'        => [ 'Tools', '', '', 'Small utilities that do one job well.' ],
		'media'        => [ 'Media', '', '#ec4899', 'Music, radio and photos.' ],
	];
}

/**
 * The apps. Days are "days ago" for the latest release.
 */
function apkx_sample_apps(): array {
	return [
		[
			'title'     => 'Pixel Hopper',
			'slug'      => 'pixel-hopper',
			'folders'   => [ 'arcade' ],
			'colors'    => [ '#fb923c', '#ea580c' ],
			'excerpt'   => 'A one-thumb platformer: hop between moving blocks and don’t look down.',
			'features'  => [ 'One-thumb controls', 'Offline', '60 levels', 'No ads' ],
			'downloads' => 1842,
			'days'      => 3,
			'min_sdk'   => '24',
			'github'    => 'https://github.com/example/pixel-hopper',
			'versions'  => [
				[ '2.1.0', 21, "World 6: Cloud Factory (10 new levels)\nSmoother jumps on 120 Hz screens\nFixed the pause menu on tablets" ],
				[ '2.0.0', 20, "New level editor\nDaily challenge\nNew soundtrack" ],
				[ '1.4.2', 14, 'Bug fixes' ],
			],
			'overview'  => '<p>Pixel Hopper is a tiny platformer built for one thumb. Tap to hop, hold to hop higher, and time your landings on blocks that slide, crumble and spin.</p><h3>What’s inside</h3><ul><li>60 hand-made levels across six worlds</li><li>A daily challenge with a fresh layout every day</li><li>A level editor to build and share your own runs</li></ul><p>No accounts, no ads and no internet connection needed.</p>',
			'comments'  => [ [ 'Sam', 'World 6 is brutal in the best way. Love the new jump feel.' ], [ 'Riya', 'Runs great on my old phone. Thanks for keeping it offline!' ] ],
		],
		[
			'title'     => 'Neon Drift',
			'slug'      => 'neon-drift',
			'folders'   => [ 'arcade' ],
			'colors'    => [ '#22d3ee', '#7c3aed' ],
			'excerpt'   => 'Endless top-down racer through a glowing synthwave city.',
			'features'  => [ 'Endless mode', 'Ghost races', 'Controller support' ],
			'downloads' => 976,
			'days'      => 21,
			'min_sdk'   => '26',
			'versions'  => [
				[ '1.3.0', 13, "Night rain weather\nGamepad support\nLower battery use" ],
				[ '1.2.0', 12, 'Ghost races against your best run' ],
			],
			'overview'  => '<p>Drift through neon streets, chain near-misses for boost and see how far you can go before the timer runs out.</p><p>Race your own ghost, or plug in a controller and play on a TV.</p>',
		],
		[
			'title'     => 'Tile Twist',
			'slug'      => 'tile-twist',
			'folders'   => [ 'puzzle' ],
			'colors'    => [ '#a78bfa', '#6d28d9' ],
			'excerpt'   => 'Rotate tiles to connect the colours. Calm, clever and short.',
			'features'  => [ '300 puzzles', 'Hints', 'Colour-blind palette', 'Offline' ],
			'downloads' => 2410,
			'days'      => 9,
			'min_sdk'   => '23',
			'versions'  => [
				[ '3.0.1', 31, "Fixed hint counter\nFaster start" ],
				[ '3.0.0', 30, "100 new puzzles\nColour-blind palette\nNew icon" ],
				[ '2.5.0', 25, 'Dark mode' ],
			],
			'overview'  => '<p>Every board is a loop waiting to be closed. Rotate the tiles until every colour connects. Each puzzle takes a minute or two, so it fits into a coffee break.</p>',
			'comments'  => [ [ 'Morgan', 'The colour-blind palette makes this playable for me. Thank you.' ] ],
		],
		[
			'title'     => 'Word Garden',
			'slug'      => 'word-garden',
			'folders'   => [ 'puzzle' ],
			'colors'    => [ '#86efac', '#16a34a' ],
			'excerpt'   => 'Grow a garden by finding words in a grid of letters.',
			'features'  => [ 'Daily word', 'Five languages', 'Offline' ],
			'downloads' => 655,
			'days'      => 47,
			'min_sdk'   => '24',
			'versions'  => [
				[ '1.1.0', 11, "Spanish and German word lists\nBigger letters option" ],
				[ '1.0.0', 10, 'First release' ],
			],
			'overview'  => '<p>Swipe across letters to make words. Each word you find plants something new in your garden, and longer words grow rarer flowers.</p>',
		],
		[
			'title'     => 'Quick Notes',
			'slug'      => 'quick-notes',
			'folders'   => [ 'productivity' ],
			'colors'    => [ '#fde047', '#eab308' ],
			'excerpt'   => 'Plain-text notes that open instantly, with folders and search.',
			'features'  => [ 'Markdown', 'Search', 'Home-screen widget', 'Export to .txt' ],
			'downloads' => 3120,
			'days'      => 1,
			'min_sdk'   => '26',
			'github'    => 'https://github.com/example/quick-notes',
			'versions'  => [
				[ '4.2.0', 42, "Home-screen widget\nPin notes to the top\nFaster search" ],
				[ '4.1.3', 41, 'Fixed export on Android 14' ],
				[ '4.0.0', 40, "Folders\nMarkdown preview" ],
			],
			'overview'  => '<p>Quick Notes opens straight to a blank note. Type, close, done. Notes are plain text on your phone and can be exported at any time.</p><h3>Highlights</h3><ul><li>Folders and full-text search</li><li>Markdown preview</li><li>A home-screen widget for new notes</li></ul>',
			'comments'  => [ [ 'Alex', 'The widget is exactly what I wanted.' ], [ 'Jo', 'Would love a sync option one day, but plain files are great.' ] ],
		],
		[
			'title'     => 'Focus Timer',
			'slug'      => 'focus-timer',
			'folders'   => [ 'productivity' ],
			'colors'    => [ '#f87171', '#dc2626' ],
			'excerpt'   => 'A simple Pomodoro timer with stats and gentle sounds.',
			'features'  => [ 'Pomodoro', 'Weekly stats', 'Do Not Disturb' ],
			'downloads' => 1290,
			'days'      => 12,
			'min_sdk'   => '28',
			'versions'  => [
				[ '2.0.0', 20, "Weekly stats\nAutomatic Do Not Disturb\nNew sounds" ],
				[ '1.5.0', 15, 'Custom session lengths' ],
			],
			'overview'  => '<p>Work for 25 minutes, rest for 5, repeat. Focus Timer keeps count, turns on Do Not Disturb while you work and shows how your week went.</p>',
			'steps'     => [
				[ 'Download the APK', 'Tap Download on this page and open the file when it finishes.' ],
				[ 'Allow the install', 'If Android asks, allow your browser to install apps, then tap Install.' ],
				[ 'Allow notifications', 'On first launch, allow notifications so the timer can tell you when a session ends.' ],
			],
		],
		[
			'title'     => 'Habit Streak',
			'slug'      => 'habit-streak',
			'folders'   => [ 'productivity' ],
			'colors'    => [ '#34d399', '#0d9488' ],
			'excerpt'   => 'Track daily habits and keep your streaks going.',
			'features'  => [ 'Reminders', 'Streak calendar', 'Backup to file' ],
			'downloads' => 410,
			'days'      => 68,
			'min_sdk'   => '26',
			'versions'  => [
				[ '1.0.2', 3, 'Reminder fixes' ],
			],
			'overview'  => '<p>Add a habit, tick it off each day, and watch the calendar fill up. Gentle reminders help you keep the streak alive.</p>',
		],
		[
			'title'     => 'Pocket Scanner',
			'slug'      => 'pocket-scanner',
			'folders'   => [ 'tools' ],
			'colors'    => [ '#60a5fa', '#1d4ed8' ],
			'excerpt'   => 'Scan documents to PDF with automatic edge detection.',
			'features'  => [ 'Edge detection', 'Multi-page PDF', 'Works offline' ],
			'downloads' => 2275,
			'days'      => 6,
			'min_sdk'   => '29',
			'versions'  => [
				[ '1.8.0', 18, "Multi-page PDFs\nBetter edge detection in low light" ],
				[ '1.7.1', 17, 'Fixed rotation on some Samsung phones' ],
			],
			'overview'  => '<p>Point your camera at a page and Pocket Scanner finds the edges, straightens it and saves a clean PDF. Nothing leaves your phone.</p>',
		],
		[
			'title'     => 'Unit Converter',
			'slug'      => 'unit-converter',
			'folders'   => [ 'tools' ],
			'colors'    => [ '#94a3b8', '#475569' ],
			'excerpt'   => 'Length, weight, temperature, currency and more, in one tap.',
			'features'  => [ '30 unit types', 'Favourites', 'Tiny download' ],
			'downloads' => 880,
			'days'      => 95,
			'min_sdk'   => '21',
			'versions'  => [
				[ '5.0.0', 50, "Material You colours\nFavourites row" ],
				[ '4.9.0', 49, 'Cooking units' ],
			],
			'overview'  => '<p>Pick a category, type a number, and every unit updates as you type. Favourites keep the ones you use most one tap away.</p>',
		],
		[
			'title'     => 'Battery Watch',
			'slug'      => 'battery-watch',
			'folders'   => [ 'tools' ],
			'colors'    => [ '#a3e635', '#4d7c0f' ],
			'excerpt'   => 'See what drains your battery and get a charge alarm.',
			'features'  => [ 'Charge alarm', 'Usage graph', 'No tracking' ],
			'downloads' => 530,
			'days'      => 33,
			'min_sdk'   => '26',
			'versions'  => [
				[ '1.2.0', 12, "Charge alarm at a chosen level\nNew usage graph" ],
			],
			'overview'  => '<p>Battery Watch shows which apps used the most power today and can sound an alarm when charging reaches the level you pick.</p>',
		],
		[
			'title'     => 'Lo-fi Radio',
			'slug'      => 'lofi-radio',
			'folders'   => [ 'media' ],
			'colors'    => [ '#f9a8d4', '#be185d' ],
			'excerpt'   => 'Calm background music streams for working and studying.',
			'features'  => [ 'Sleep timer', 'Background play', 'Android Auto' ],
			'downloads' => 1530,
			'days'      => 15,
			'min_sdk'   => '26',
			'versions'  => [
				[ '3.1.0', 31, "Android Auto\nSleep timer fade-out" ],
				[ '3.0.0', 30, 'New player screen' ],
			],
			'overview'  => '<p>Pick a station and let it play. Lo-fi Radio keeps playing in the background, fades out with the sleep timer and works in the car.</p>',
			'comments'  => [ [ 'Chris', 'My go-to study app.' ] ],
		],
		[
			'title'     => 'Photo Frame',
			'slug'      => 'photo-frame',
			'folders'   => [ 'media', 'tools' ],
			'colors'    => [ '#fdba74', '#c2410c' ],
			'excerpt'   => 'Turn an old phone or tablet into a digital photo frame.',
			'features'  => [ 'Slideshow', 'Night dimming', 'Local folders' ],
			'downloads' => 365,
			'days'      => 4,
			'min_sdk'   => '24',
			'versions'  => [
				[ '0.9.0', 9, "First public beta\nNight dimming" ],
			],
			'overview'  => '<p>Choose a folder of photos and Photo Frame plays them as a slideshow, dimming the screen at night. Made for old phones and tablets in a drawer.</p>',
		],
	];
}

/* ---------------------------------------------------------------------------------- adding */

/**
 * Create everything.
 */
function apkx_sample_add(): void {
	$folders = [];
	foreach ( apkx_sample_folders() as $slug => [ $name, $parent, $color, $desc ] ) {
		$term = wp_insert_term(
			$name,
			'app_category',
			[
				'slug'        => $slug,
				'parent'      => $parent ? $folders[ $parent ] : 0,
				'description' => $desc,
			]
		);
		if ( is_wp_error( $term ) ) {
			$existing = get_term_by( 'slug', $slug, 'app_category' );
			if ( ! $existing ) {
				fwrite( STDERR, "Folder {$name}: " . $term->get_error_message() . "\n" );
				exit( 1 );
			}
			$folders[ $slug ] = (int) $existing->term_id;
			continue; // A folder that was already there isn't ours, so it isn't marked.
		}
		$folders[ $slug ] = (int) $term['term_id'];
		update_term_meta( $folders[ $slug ], APKX_SAMPLE, 1 );
		if ( $color ) {
			update_term_meta( $folders[ $slug ], 'apkx_folder_color', $color );
		}
	}
	echo 'Folders: ', count( $folders ), "\n";

	$font = apkx_sample_font();
	foreach ( apkx_sample_apps() as $app ) {
		apkx_sample_app( $app, $folders, $font );
	}

	// A Contact page, unless the site already has one using the Contact template.
	if ( ! APKX\AppData::contact_page_id() ) {
		$page = wp_insert_post(
			[
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => 'Contact',
				'post_name'    => 'contact',
				'post_content' => '<p>Questions about an app, or found a bug? Send a message and I’ll get back to you.</p>',
			]
		);
		update_post_meta( $page, '_wp_page_template', 'templates/page-contact.php' );
		update_post_meta( $page, APKX_SAMPLE, 1 );
		echo "Contact page: {$page}\n";
	}

	APKX\AppData::flush();
	echo "Done. Remove it all again with --remove.\n";
}

/**
 * One app with its media, versions and comments.
 *
 * @param array       $app     App definition.
 * @param array       $folders Folder slug → term ID.
 * @param string|null $font    TTF path for text, or null.
 */
function apkx_sample_app( array $app, array $folders, ?string $font ): void {
	$released = time() - $app['days'] * DAY_IN_SECONDS - wp_rand( 0, 8 ) * HOUR_IN_SECONDS;
	$created  = $released - ( count( $app['versions'] ) * 40 + 20 ) * DAY_IN_SECONDS;

	$id = wp_insert_post(
		[
			'post_type'      => 'apk_app',
			'post_status'    => 'publish',
			'post_title'     => $app['title'],
			'post_name'      => $app['slug'],
			'post_excerpt'   => $app['excerpt'],
			'post_content'   => $app['overview'],
			'post_date'      => wp_date( 'Y-m-d H:i:s', $created ),
			'post_date_gmt'  => gmdate( 'Y-m-d H:i:s', $created ),
			'comment_status' => 'open',
		],
		true
	);
	if ( is_wp_error( $id ) ) {
		fwrite( STDERR, $app['title'] . ': ' . $id->get_error_message() . "\n" );
		return;
	}
	update_post_meta( $id, APKX_SAMPLE, 1 );
	wp_set_object_terms( $id, array_map( static fn( $s ) => $folders[ $s ], $app['folders'] ), 'app_category' );

	[ $c1, $c2 ] = $app['colors'];
	$icon        = apkx_sample_upload( apkx_sample_icon( $c1, $c2, $app['title'], $font ), "{$app['slug']}-icon.png", $app['title'] . ' icon', $id );
	$banner      = apkx_sample_upload( apkx_sample_banner( $c1, $c2, $app['title'], $app['excerpt'], $font ), "{$app['slug']}-banner.png", $app['title'], $id );
	set_post_thumbnail( $id, $banner );

	$shots = [];
	for ( $i = 0; $i < 3; $i++ ) {
		$shots[] = apkx_sample_upload( apkx_sample_screenshot( $c1, $c2, $app['title'], $app['features'], $i, $font ), "{$app['slug']}-screen-" . ( $i + 1 ) . '.png', $app['title'] . ' screenshot ' . ( $i + 1 ), $id );
	}

	$versions = [];
	$date     = $released;
	foreach ( $app['versions'] as $n => [ $version, $code, $notes ] ) {
		$file       = apkx_sample_upload( apkx_sample_apk( $app, $version ), "{$app['slug']}-{$version}.apk", "{$app['title']} {$version}", $id );
		$versions[] = [
			'version'      => $version,
			'version_code' => $code,
			'date'         => wp_date( 'Y-m-d', $date ),
			'file'         => $file,
			'min_sdk'      => $app['min_sdk'],
			'notes'        => $notes,
		];
		APKX\AppData::sha256( $file );
		$date -= ( 30 + 15 * $n ) * DAY_IN_SECONDS;
	}

	$steps = [];
	foreach ( $app['steps'] ?? [] as [ $title, $body ] ) {
		$steps[] = [
			'title' => $title,
			'body'  => $body,
			'image' => 0,
		];
	}

	update_post_meta(
		$id,
		APKX\Admin\SettingsRegistry::APP_META,
		APKX\Admin\Sanitizer::section(
			'app',
			[
				'icon'          => $icon,
				'package'       => 'com.example.' . str_replace( '-', '', $app['slug'] ),
				'github_url'    => $app['github'] ?? '',
				'features'      => $app['features'],
				'screenshots'   => $shots,
				'versions'      => $versions,
				'install_steps' => $steps,
				'changelog'     => '',
			]
		)
	);
	update_post_meta( $id, APKX\AppData::DOWNLOADS, $app['downloads'] );

	// "Updated" is the latest release, so the Recent view and the NEW badge have something to show.
	global $wpdb;
	$wpdb->update(
		$wpdb->posts,
		[
			'post_modified'     => wp_date( 'Y-m-d H:i:s', $released ),
			'post_modified_gmt' => gmdate( 'Y-m-d H:i:s', $released ),
		],
		[ 'ID' => $id ]
	);
	clean_post_cache( $id );

	foreach ( $app['comments'] ?? [] as $k => [ $author, $text ] ) {
		$when = $released + ( $k + 1 ) * 7 * HOUR_IN_SECONDS;
		$cid  = wp_insert_comment(
			[
				'comment_post_ID'      => $id,
				'comment_author'       => $author,
				'comment_author_email' => strtolower( $author ) . '@example.com',
				'comment_content'      => $text,
				'comment_approved'     => 1,
				'comment_date'         => wp_date( 'Y-m-d H:i:s', min( $when, time() ) ),
				'comment_date_gmt'     => gmdate( 'Y-m-d H:i:s', min( $when, time() ) ),
			]
		);
		add_comment_meta( $cid, APKX_SAMPLE, 1 );
	}

	echo "  {$app['title']} (#{$id}): ", count( $versions ), " version(s)\n";
}

/**
 * Upload a temp file through the normal media path and mark it as sample content.
 *
 * @param string $tmp    Temp file.
 * @param string $name   File name.
 * @param string $title  Attachment title.
 * @param int    $parent Parent post.
 */
function apkx_sample_upload( string $tmp, string $name, string $title, int $parent ): int {
	$file = [
		'name'     => $name,
		'tmp_name' => $tmp,
		'size'     => filesize( $tmp ),
		'error'    => 0,
	];
	$id   = media_handle_sideload( $file, $parent, $title );
	if ( is_wp_error( $id ) ) {
		fwrite( STDERR, "{$name}: " . $id->get_error_message() . "\n" );
		exit( 1 );
	}
	update_post_meta( $id, APKX_SAMPLE, 1 );
	return (int) $id;
}

/**
 * A placeholder APK: a zip with a manifest note and some padding, so sizes differ.
 *
 * @param array  $app     App definition.
 * @param string $version Version.
 */
function apkx_sample_apk( array $app, string $version ): string {
	$tmp = wp_tempnam( $app['slug'] . '.apk' );
	$zip = new ZipArchive();
	$zip->open( $tmp, ZipArchive::OVERWRITE );
	$zip->addFromString( 'README.txt', "{$app['title']} {$version}\n\nSample file made by the APK Explorer theme's sample content script. It is not an installable Android app.\n" );
	$zip->addFromString( 'classes.dex', random_bytes( wp_rand( 300, 2400 ) * 1024 ) );
	$zip->setCompressionName( 'classes.dex', ZipArchive::CM_STORE );
	$zip->close();
	return $tmp;
}

/* ----------------------------------------------------------------------------------- images */

/**
 * A bold TTF font for text in the images, if the system has one.
 */
function apkx_sample_font(): ?string {
	if ( ! function_exists( 'imagettftext' ) ) {
		return null;
	}
	$candidates = [
		'C:/Windows/Fonts/segoeuib.ttf',
		'C:/Windows/Fonts/arialbd.ttf',
		'/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
		'/usr/share/fonts/dejavu/DejaVuSans-Bold.ttf',
		'/usr/share/fonts/TTF/DejaVuSans-Bold.ttf',
		'/System/Library/Fonts/Supplemental/Arial Bold.ttf',
		'/Library/Fonts/Arial Bold.ttf',
	];
	foreach ( $candidates as $path ) {
		if ( is_readable( $path ) ) {
			return $path;
		}
	}
	return null;
}

/**
 * Hex → GD colour.
 *
 * @param GdImage $im    Image.
 * @param string  $hex   #rrggbb.
 * @param int     $alpha 0 (opaque) … 127.
 */
function apkx_sample_color( $im, string $hex, int $alpha = 0 ): int {
	[ $r, $g, $b ] = sscanf( $hex, '#%02x%02x%02x' );
	return imagecolorallocatealpha( $im, $r, $g, $b, $alpha );
}

/**
 * Mix two hex colours.
 *
 * @param string $a Hex.
 * @param string $b Hex.
 * @param float  $t 0 … 1.
 */
function apkx_sample_mix( string $a, string $b, float $t ): string {
	$x = sscanf( $a, '#%02x%02x%02x' );
	$y = sscanf( $b, '#%02x%02x%02x' );
	return sprintf( '#%02x%02x%02x', ...array_map( static fn( $i ) => (int) round( $x[ $i ] + ( $y[ $i ] - $x[ $i ] ) * $t ), [ 0, 1, 2 ] ) );
}

/**
 * Filled rounded rectangle.
 *
 * @param GdImage $im    Image.
 * @param int     $x1    Left.
 * @param int     $y1    Top.
 * @param int     $x2    Right.
 * @param int     $y2    Bottom.
 * @param int     $r     Radius.
 * @param int     $color Colour.
 */
function apkx_sample_rect( $im, int $x1, int $y1, int $x2, int $y2, int $r, int $color ): void {
	$r = min( $r, (int) ( ( $x2 - $x1 ) / 2 ), (int) ( ( $y2 - $y1 ) / 2 ) );
	imagefilledrectangle( $im, $x1 + $r, $y1, $x2 - $r, $y2, $color );
	imagefilledrectangle( $im, $x1, $y1 + $r, $x2, $y2 - $r, $color );
	foreach ( [ [ $x1 + $r, $y1 + $r ], [ $x2 - $r, $y1 + $r ], [ $x1 + $r, $y2 - $r ], [ $x2 - $r, $y2 - $r ] ] as [ $cx, $cy ] ) {
		imagefilledellipse( $im, $cx, $cy, $r * 2, $r * 2, $color );
	}
}

/**
 * Vertical gradient, clipped to a rounded rectangle when $radius > 0.
 *
 * @param GdImage $im     Image.
 * @param int     $x1     Left.
 * @param int     $y1     Top.
 * @param int     $x2     Right.
 * @param int     $y2     Bottom.
 * @param string  $top    Hex at the top.
 * @param string  $bottom Hex at the bottom.
 * @param int     $radius Corner radius.
 */
function apkx_sample_gradient( $im, int $x1, int $y1, int $x2, int $y2, string $top, string $bottom, int $radius = 0 ): void {
	$h = max( 1, $y2 - $y1 );
	for ( $y = $y1; $y <= $y2; $y++ ) {
		$inset = 0;
		if ( $radius ) {
			$dy = max( $y1 + $radius - $y, $y - ( $y2 - $radius ), 0 );
			if ( $dy ) {
				$inset = (int) round( $radius - sqrt( max( 0, $radius * $radius - $dy * $dy ) ) );
			}
		}
		imageline( $im, $x1 + $inset, $y, $x2 - $inset, $y, apkx_sample_color( $im, apkx_sample_mix( $top, $bottom, ( $y - $y1 ) / $h ) ) );
	}
}

/**
 * Text, if a font is available.
 *
 * @param GdImage     $im    Image.
 * @param string|null $font  TTF path.
 * @param float       $size  Size in points.
 * @param int         $x     Left (or centre when $center).
 * @param int         $y     Baseline.
 * @param int         $color Colour.
 * @param string      $text  Text.
 * @param bool        $center Centre on $x.
 */
function apkx_sample_text( $im, ?string $font, float $size, int $x, int $y, int $color, string $text, bool $center = false ): void {
	if ( ! $font ) {
		return;
	}
	if ( $center ) {
		$box = imagettfbbox( $size, 0, $font, $text );
		$x  -= (int) ( ( $box[2] - $box[0] ) / 2 );
	}
	imagettftext( $im, $size, 0, $x, $y, $color, $font, $text );
}

/**
 * Save a GD image to a temp PNG.
 *
 * @param GdImage $im Image.
 */
function apkx_sample_png( $im ): string {
	$tmp = wp_tempnam( 'apkx-sample.png' );
	imagepng( $im, $tmp, 9 );
	return $tmp;
}

/**
 * 512×512 app icon: gradient rounded square, initials and a ring.
 *
 * @param string      $c1    Light colour.
 * @param string      $c2    Dark colour.
 * @param string      $title App name.
 * @param string|null $font  TTF path.
 */
function apkx_sample_icon( string $c1, string $c2, string $title, ?string $font ): string {
	$im = imagecreatetruecolor( 512, 512 );
	imagesavealpha( $im, true );
	imagealphablending( $im, false );
	imagefill( $im, 0, 0, imagecolorallocatealpha( $im, 0, 0, 0, 127 ) );
	imagealphablending( $im, true );
	apkx_sample_gradient( $im, 0, 0, 511, 511, $c1, $c2, 112 );

	imagesetthickness( $im, 18 );
	imagearc( $im, 256, 256, 380, 380, 0, 360, apkx_sample_color( $im, '#ffffff', 90 ) );
	imagesetthickness( $im, 1 );

	$initials = implode( '', array_map( static fn( $w ) => mb_substr( $w, 0, 1 ), array_slice( preg_split( '/[\s-]+/', $title ), 0, 2 ) ) );
	if ( $font ) {
		apkx_sample_text( $im, $font, 150, 256, 316, apkx_sample_color( $im, '#ffffff' ), $initials, true );
	} else {
		imagefilledellipse( $im, 256, 256, 180, 180, apkx_sample_color( $im, '#ffffff' ) );
	}
	return apkx_sample_png( $im );
}

/**
 * 1200×630 banner (featured image, also the share image).
 *
 * @param string      $c1      Light colour.
 * @param string      $c2      Dark colour.
 * @param string      $title   App name.
 * @param string      $tagline Short description.
 * @param string|null $font    TTF path.
 */
function apkx_sample_banner( string $c1, string $c2, string $title, string $tagline, ?string $font ): string {
	$im = imagecreatetruecolor( 1200, 630 );
	apkx_sample_gradient( $im, 0, 0, 1199, 629, apkx_sample_mix( $c2, '#000000', 0.45 ), apkx_sample_mix( $c2, '#000000', 0.75 ) );
	// Soft circles for depth.
	imagefilledellipse( $im, 1020, 120, 520, 520, apkx_sample_color( $im, $c1, 105 ) );
	imagefilledellipse( $im, 1120, 560, 380, 380, apkx_sample_color( $im, $c1, 112 ) );
	// Tilted phone outlines on the right; the left is kept quiet because the app page puts the
	// icon over the banner's bottom-left corner.
	foreach ( [ [ 820, 70, 105 ], [ 1000, 150, 95 ] ] as [ $x, $y, $alpha ] ) {
		apkx_sample_rect( $im, $x, $y, $x + 220, $y + 440, 36, apkx_sample_color( $im, '#ffffff', $alpha ) );
		apkx_sample_rect( $im, $x + 14, $y + 40, $x + 206, $y + 400, 20, apkx_sample_color( $im, $c1, 80 ) );
	}
	$white = apkx_sample_color( $im, '#ffffff' );
	apkx_sample_text( $im, $font, 60, 90, 300, $white, $title );
	$lines = explode( "\n", wordwrap( $tagline, 40 ) );
	foreach ( array_slice( $lines, 0, 2 ) as $i => $line ) {
		apkx_sample_text( $im, $font, 24, 92, 352 + $i * 40, apkx_sample_color( $im, '#ffffff', 30 ), $line );
	}
	return apkx_sample_png( $im );
}

/**
 * 540×1170 phone screenshot: a mock screen in the app's colours. Three layouts.
 *
 * @param string      $c1       Light colour.
 * @param string      $c2       Dark colour.
 * @param string      $title    App name.
 * @param array       $features Feature names (used as labels).
 * @param int         $variant  0, 1 or 2.
 * @param string|null $font     TTF path.
 */
function apkx_sample_screenshot( string $c1, string $c2, string $title, array $features, int $variant, ?string $font ): string {
	$w  = 540;
	$h  = 1170;
	$im = imagecreatetruecolor( $w, $h );
	$bg = apkx_sample_mix( $c1, '#ffffff', 0.9 );
	imagefilledrectangle( $im, 0, 0, $w, $h, apkx_sample_color( $im, $bg ) );

	$white = apkx_sample_color( $im, '#ffffff' );
	$ink   = apkx_sample_color( $im, '#1f2937' );
	$muted = apkx_sample_color( $im, '#9ca3af' );
	$card  = apkx_sample_color( $im, '#ffffff' );
	$soft  = apkx_sample_color( $im, apkx_sample_mix( $c1, '#ffffff', 0.6 ) );

	// Status bar and app bar.
	apkx_sample_gradient( $im, 0, 0, $w, 200, $c1, $c2 );
	apkx_sample_text( $im, $font, 14, 28, 34, $white, '9:41' );
	imagefilledrectangle( $im, $w - 80, 20, $w - 30, 34, apkx_sample_color( $im, '#ffffff', 40 ) );
	apkx_sample_text( $im, $font, 30, 28, 150, $white, $title );

	if ( 0 === $variant ) {
		// A list of cards.
		for ( $i = 0; $i < 6; $i++ ) {
			$y = 240 + $i * 140;
			apkx_sample_rect( $im, 24, $y, $w - 24, $y + 116, 22, $card );
			apkx_sample_rect( $im, 44, $y + 22, 116, $y + 94, 18, apkx_sample_color( $im, apkx_sample_mix( $c1, $c2, $i / 6 ) ) );
			apkx_sample_text( $im, $font, 18, 138, $y + 52, $ink, $features[ $i % count( $features ) ] );
			apkx_sample_rect( $im, 138, $y + 72, 138 + 120 + ( $i * 37 ) % 160, $y + 84, 6, $soft );
		}
	} elseif ( 1 === $variant ) {
		// A grid of tiles.
		for ( $i = 0; $i < 8; $i++ ) {
			$col = $i % 2;
			$row = intdiv( $i, 2 );
			$x   = 24 + $col * 252;
			$y   = 240 + $row * 222;
			apkx_sample_rect( $im, $x, $y, $x + 240, $y + 206, 26, $card );
			apkx_sample_gradient( $im, $x + 20, $y + 20, $x + 220, $y + 130, apkx_sample_mix( $c1, '#ffffff', 0.3 ), $c1, 18 );
			apkx_sample_rect( $im, $x + 20, $y + 152, $x + 170 - ( $i * 23 ) % 80, $y + 168, 8, $soft );
			apkx_sample_rect( $im, $x + 20, $y + 178, $x + 110, $y + 188, 5, apkx_sample_color( $im, '#e5e7eb' ) );
		}
	} else {
		// A hero dial with buttons.
		imagefilledellipse( $im, 270, 520, 380, 380, $card );
		imagesetthickness( $im, 26 );
		imagearc( $im, 270, 520, 320, 320, -90, 200, apkx_sample_color( $im, $c2 ) );
		imagearc( $im, 270, 520, 320, 320, 200, 270, apkx_sample_color( $im, '#e5e7eb' ) );
		imagesetthickness( $im, 1 );
		apkx_sample_text( $im, $font, 54, 270, 545, $ink, '72%', true );
		apkx_sample_text( $im, $font, 16, 270, 585, $muted, $features[0], true );
		apkx_sample_rect( $im, 60, 800, $w - 60, 880, 40, apkx_sample_color( $im, $c2 ) );
		apkx_sample_text( $im, $font, 22, 270, 850, $white, 'Start', true );
		apkx_sample_rect( $im, 60, 904, $w - 60, 984, 40, $card );
		apkx_sample_text( $im, $font, 22, 270, 954, $ink, $features[1] ?? 'Settings', true );
	}

	// Navigation bar.
	imagefilledrectangle( $im, 0, $h - 110, $w, $h, $card );
	for ( $i = 0; $i < 4; $i++ ) {
		$x = 68 + $i * 135;
		imagefilledellipse( $im, $x, $h - 62, 36, 36, 0 === $i ? apkx_sample_color( $im, $c2 ) : apkx_sample_color( $im, '#d1d5db' ) );
	}
	return apkx_sample_png( $im );
}

/* --------------------------------------------------------------------------------- removing */

/**
 * Delete everything marked as sample content.
 */
function apkx_sample_remove(): void {
	$ids = get_posts(
		[
			'post_type'   => 'any',
			'post_status' => 'any',
			'meta_key'    => APKX_SAMPLE,
			'numberposts' => -1,
			'fields'      => 'ids',
		]
	);
	$ids = array_merge(
		$ids,
		get_posts(
			[
				'post_type'   => 'attachment',
				'post_status' => 'any',
				'meta_key'    => APKX_SAMPLE,
				'numberposts' => -1,
				'fields'      => 'ids',
			]
		)
	);
	$ids = array_unique( $ids );
	foreach ( $ids as $id ) {
		'attachment' === get_post_type( $id ) ? wp_delete_attachment( $id, true ) : wp_delete_post( $id, true );
	}
	foreach ( get_comments( [ 'meta_key' => APKX_SAMPLE ] ) as $c ) {
		wp_delete_comment( $c->comment_ID, true );
	}
	$terms = get_terms(
		[
			'taxonomy'   => 'app_category',
			'hide_empty' => false,
			'meta_key'   => APKX_SAMPLE,
		]
	);
	foreach ( is_array( $terms ) ? $terms : [] as $t ) {
		wp_delete_term( $t->term_id, 'app_category' );
	}
	APKX\AppData::flush();
	echo 'Removed ', count( $ids ), ' posts and files, ', is_array( $terms ) ? count( $terms ) : 0, " folders.\n";
}
