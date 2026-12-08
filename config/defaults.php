<?php
/**
 * Default values per section, merged under saved values by Settings::merge().
 *
 * @package apkexplorer
 * @author  Vincent Layte (https://vincelayte.me/)
 */

defined( 'ABSPATH' ) || exit;

return [
	'general'     => [
		'logo'            => 0,
		'subtitle'        => 'Android apps by Vince',
		'github_url'      => '',
		'window_dots'     => true,
		'color_mode'      => 'system',
		'tagline'         => '',
		'seo_description' => '',
		'share_image'     => 0,
	],
	'explorer'    => [
		'default_view' => 'grid',
		'default_sort' => 'modified',
		'sort_dir'     => 'desc',
		'new_days'     => 14,
		'quick_access' => 6,
		'folder_color' => '',
	],
	'apppage'     => [
		'download_label' => 'Download v{version}',
		'install_alert'  => 'Installing APKs from outside the Play Store requires allowing your browser to install unknown apps.',
		'install_steps'  => [
			[
				'title' => 'Download the APK',
				'body'  => 'Tap “Download” and wait for the file to finish.',
			],
			[
				'title' => 'Allow unknown apps',
				'body'  => 'Settings → Apps → Special access → Install unknown apps → your browser → Allow.',
			],
			[
				'title' => 'Open the file',
				'body'  => 'Open the downloaded file from your notifications or the Files app.',
			],
			[
				'title' => 'Install',
				'body'  => 'Tap Install, then Open.',
			],
		],
		'show_sha'       => true,
		'show_comments'  => true,
	],
	'contact'     => [
		'emails'         => '',
		'intro'          => 'Questions, bug reports or ideas for an app: send a message and I’ll get back to you.',
		'topics'         => [ 'General question', 'Problem with an app', 'Feature request' ],
		'problem_topic'  => 'Problem with an app',
		'report_problem' => true,
		'success'        => 'Thanks! Your message has been sent.',
		'error'          => 'Sorry, your message could not be sent. Please try again.',
	],
	'performance' => [
		'minify_html'       => true,
		'disable_emojis'    => true,
		'disable_oembed'    => true,
		'remove_block_css'  => true,
		'remove_jquery'     => true,
		'disable_dashicons' => true,
		'clean_head'        => true,
		'disable_xmlrpc'    => true,
		'feed_links'        => true,
		'heartbeat_front'   => false,
		'heartbeat_admin'   => 60,
		'fonts_preload'     => true,
		'preconnect'        => [],
		'prefetch'          => true,
		'delay_code'        => false,
	],
	'captcha'     => [
		'provider'          => 'none',
		'turnstile_site'    => '',
		'turnstile_secret'  => '',
		'recaptcha_version' => 'v3',
		'recaptcha_site'    => '',
		'recaptcha_secret'  => '',
		'form_login'        => true,
		'form_register'     => true,
		'form_lostpassword' => true,
		'form_comments'     => true,
		'form_contact'      => true,
	],
	'mail'        => [
		'mailer'      => 'phpmail',
		'from_email'  => '',
		'from_name'   => '',
		'smtp_host'   => '',
		'smtp_port'   => 587,
		'smtp_secure' => 'tls',
		'smtp_user'   => '',
		'smtp_pass'   => '',
	],
	'code'        => [
		'head'      => '',
		'body_open' => '',
		'footer'    => '',
	],
	'app'         => [
		'icon'          => 0,
		'package'       => '',
		'github_url'    => '',
		'features'      => [],
		'screenshots'   => [],
		'versions'      => [],
		'install_steps' => [],
		'changelog'     => '',
	],
];
