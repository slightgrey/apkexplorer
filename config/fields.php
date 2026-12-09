<?php
/**
 * Field schema per settings section (DESIGN.md §12).
 *
 * One definition drives the admin UI (src/admin/fields.jsx), sanitising (Admin\Sanitizer)
 * and the default merge (Settings). Sections with 'storage' => 'meta' live in post meta
 * instead of an option (the `app` section is the App details meta box, §10.3).
 * Section keys must be lowercase letters only: they are part of the REST route.
 *
 * @package apkexplorer
 * @author  Vincent Layte (https://vincelayte.me/)
 */

defined( 'ABSPATH' ) || exit;

$apkx_sdk_choices = [
	'21' => 'Android 5.0 (21)',
	'22' => 'Android 5.1 (22)',
	'23' => 'Android 6.0 (23)',
	'24' => 'Android 7.0 (24)',
	'25' => 'Android 7.1 (25)',
	'26' => 'Android 8.0 (26)',
	'27' => 'Android 8.1 (27)',
	'28' => 'Android 9 (28)',
	'29' => 'Android 10 (29)',
	'30' => 'Android 11 (30)',
	'31' => 'Android 12 (31)',
	'32' => 'Android 12L (32)',
	'33' => 'Android 13 (33)',
	'34' => 'Android 14 (34)',
	'35' => 'Android 15 (35)',
	'36' => 'Android 16 (36)',
	// Last, so new rows still default to the first choice. The importer uses it when Gradle doesn't say.
	''   => 'Unknown',
];

return [
	'general'     => [
		'title'  => 'General',
		'groups' => [
			'brand'  => [
				'icon'  => 'dashicons-art',
				'title' => 'Brand',
				'help'  => 'The title bar at the top of every page.',
			],
			'status' => [
				'icon'  => 'dashicons-editor-alignleft',
				'title' => 'Status bar',
				'help'  => 'The thin bar at the bottom of the explorer.',
			],
			'seo'    => [
				'icon'  => 'dashicons-search',
				'title' => 'SEO & sharing',
				'help'  => 'How the home page appears in Google and when shared. Only used when no SEO plugin (Yoast, Rank Math) is active.',
			],
		],
		'fields' => [
			[
				'key'   => 'logo',
				'type'  => 'image',
				'label' => 'Logo (optional)',
				'help'  => 'Replaces the coded APK glyph in the title bar. A square image works best.',
				'group' => 'brand',
			],
			[
				'key'         => 'subtitle',
				'type'        => 'text',
				'label'       => 'Title-bar subtitle',
				'help'        => 'Shown after the site name on wider screens. Empty hides it.',
				'group'       => 'brand',
				'allow_empty' => true,
			],
			[
				'key'   => 'github_url',
				'type'  => 'url',
				'label' => 'GitHub URL',
				'help'  => 'The GitHub button in the title bar. Empty hides the button.',
				'group' => 'brand',
			],
			[
				'key'   => 'window_dots',
				'type'  => 'toggle',
				'label' => 'Show the window dots',
				'help'  => 'The three decorative dots at the far left of the title bar.',
				'group' => 'brand',
			],
			[
				'key'     => 'color_mode',
				'type'    => 'select',
				'label'   => 'Default colour mode',
				'help'    => 'What visitors see until they pick Light, Dark or System from the title-bar menu (their choice is remembered). System follows their device setting.',
				'group'   => 'brand',
				'choices' => [
					'system' => 'System (follow the device)',
					'light'  => 'Light',
					'dark'   => 'Dark',
				],
			],
			[
				'key'   => 'tagline',
				'type'  => 'text',
				'label' => 'Tagline',
				'help'  => 'Right side of the status bar when nothing is selected. Empty uses the WordPress tagline.',
				'group' => 'status',
			],
			[
				'key'   => 'seo_description',
				'type'  => 'textarea',
				'label' => 'Home description',
				'group' => 'seo',
			],
			[
				'key'   => 'share_image',
				'type'  => 'image',
				'label' => 'Home share image',
				'help'  => 'Shown when the site is shared on social media. 1200 × 630 works best.',
				'group' => 'seo',
			],
		],
	],
	'explorer'    => [
		'title'  => 'Explorer',
		'fields' => [
			[
				'key'     => 'default_view',
				'type'    => 'select',
				'label'   => 'Default view',
				'help'    => 'Visitors can switch; their choice is remembered. Phones always start in List.',
				'choices' => [
					'grid' => 'Grid',
					'list' => 'List',
				],
			],
			[
				'key'     => 'default_sort',
				'type'    => 'select',
				'label'   => 'Default sort',
				'choices' => [
					'name'      => 'Name',
					'modified'  => 'Date modified',
					'size'      => 'Size',
					'downloads' => 'Downloads',
				],
			],
			[
				'key'     => 'sort_dir',
				'type'    => 'select',
				'label'   => 'Sort direction',
				'choices' => [
					'desc' => 'Descending',
					'asc'  => 'Ascending',
				],
			],
			[
				'key'   => 'new_days',
				'type'  => 'number',
				'label' => '"NEW" badge (days)',
				'help'  => 'Apps updated within this many days get a dot. 0 turns it off.',
				'min'   => 0,
				'max'   => 90,
			],
			[
				'key'   => 'quick_access',
				'type'  => 'number',
				'label' => 'Quick access count',
				'help'  => 'Latest updated apps shown in the strip on the home page. 0 hides the strip.',
				'min'   => 0,
				'max'   => 12,
			],
			[
				'key'   => 'folder_color',
				'type'  => 'color',
				'label' => 'Default folder colour',
				'help'  => 'Empty uses the theme amber. Each folder can also have its own colour (Apps → Folders).',
			],
		],
	],
	'apppage'     => [
		'title'  => 'App page',
		'fields' => [
			[
				'key'   => 'download_label',
				'type'  => 'text',
				'label' => 'Download button label',
				'help'  => '{version} is replaced with the latest version number.',
			],
			[
				'key'   => 'install_alert',
				'type'  => 'textarea',
				'label' => 'Install alert',
				'help'  => 'Shown at the top of the "How to install" tab.',
			],
			[
				'key'       => 'install_steps',
				'type'      => 'repeater',
				'label'     => 'Default install steps',
				'help'      => 'Used when an app has no install steps of its own.',
				'max'       => 8,
				'row_title' => 'title',
				'fields'    => [
					[
						'key'   => 'title',
						'type'  => 'text',
						'label' => 'Title',
					],
					[
						'key'   => 'body',
						'type'  => 'textarea',
						'label' => 'Description',
					],
				],
			],
			[
				'key'   => 'show_sha',
				'type'  => 'toggle',
				'label' => 'Show SHA-256',
				'help'  => 'The file hash on the Downloads tab and in the Properties card.',
			],
			[
				'key'   => 'show_comments',
				'type'  => 'toggle',
				'label' => 'Show the Comments tab',
				'help'  => 'Only when comments are also open on the app.',
			],
		],
	],
	'contact'     => [
		'title'  => 'Contact form',
		'fields' => [
			[
				'key'   => 'emails',
				'type'  => 'email',
				'label' => 'Enquiry email recipient(s)',
				'help'  => 'Comma-separated. Empty uses the site admin email.',
			],
			[
				'key'   => 'intro',
				'type'  => 'textarea',
				'label' => 'Intro text',
				'help'  => 'Shown above the form on the Contact page.',
			],
			[
				'key'   => 'topics',
				'type'  => 'list',
				'label' => 'Topics',
			],
			[
				'key'   => 'problem_topic',
				'type'  => 'text',
				'label' => '"Report a problem" topic',
				'help'  => 'Preselected when the form opens from an app page. Should match one of the topics.',
			],
			[
				'key'   => 'report_problem',
				'type'  => 'toggle',
				'label' => 'Show "Report a problem" on app pages',
			],
			[
				'key'   => 'success',
				'type'  => 'textarea',
				'label' => 'Success message',
			],
			[
				'key'   => 'error',
				'type'  => 'textarea',
				'label' => 'Error message',
			],
		],
	],
	'performance' => [
		'title'   => 'Performance',
		'columns' => 2,
		'groups'  => [
			'cleanup'    => [
				'icon'   => 'dashicons-trash',
				'title'  => 'WordPress clean-up',
				'help'   => 'Removes WordPress extras this theme does not use.',
				'column' => 1,
			],
			'speed'      => [
				'icon'   => 'dashicons-performance',
				'title'  => 'Speed & loading',
				'help'   => 'Smaller pages and faster first paint.',
				'column' => 2,
			],
			'navigation' => [
				'icon'   => 'dashicons-randomize',
				'title'  => 'Navigation',
				'help'   => 'Moving between folders and apps.',
				'column' => 2,
			],
			'heartbeat'  => [
				'icon'   => 'dashicons-heart',
				'title'  => 'Heartbeat',
				'help'   => 'Background check-ins from WordPress (autosave, login checks).',
				'column' => 1,
			],
		],
		'fields'  => [
			[
				'key'   => 'minify_html',
				'group' => 'speed',
				'type'  => 'toggle',
				'label' => 'Minify HTML',
				'help'  => 'Removes comments and extra whitespace from front-end pages. Turn off while debugging markup.',
			],
			[
				'key'   => 'disable_emojis',
				'group' => 'cleanup',
				'type'  => 'toggle',
				'label' => 'Disable emojis',
			],
			[
				'key'   => 'disable_oembed',
				'group' => 'cleanup',
				'type'  => 'toggle',
				'label' => 'Disable oEmbed / wp-embed',
			],
			[
				'key'   => 'remove_block_css',
				'group' => 'cleanup',
				'type'  => 'toggle',
				'label' => 'Remove block library CSS',
			],
			[
				'key'   => 'remove_jquery',
				'group' => 'cleanup',
				'type'  => 'toggle',
				'label' => 'Remove jQuery on the front end',
				'help'  => 'Skipped automatically when an enqueued script depends on jQuery.',
			],
			[
				'key'   => 'disable_dashicons',
				'group' => 'cleanup',
				'type'  => 'toggle',
				'label' => 'Disable Dashicons for visitors',
			],
			[
				'key'   => 'clean_head',
				'group' => 'cleanup',
				'type'  => 'toggle',
				'label' => 'Clean <head>',
				'help'  => 'Removes generator, RSD, WLW manifest, shortlink, REST link/header and adjacent post links.',
			],
			[
				'key'   => 'disable_xmlrpc',
				'group' => 'cleanup',
				'type'  => 'toggle',
				'label' => 'Disable XML-RPC',
			],
			[
				'key'   => 'feed_links',
				'group' => 'cleanup',
				'type'  => 'toggle',
				'label' => 'Keep RSS feed links',
			],
			[
				'key'   => 'heartbeat_front',
				'group' => 'heartbeat',
				'type'  => 'toggle',
				'label' => 'Heartbeat on the front end',
			],
			[
				'key'   => 'heartbeat_admin',
				'group' => 'heartbeat',
				'type'  => 'number',
				'label' => 'Heartbeat interval in admin (seconds)',
				'min'   => 15,
				'max'   => 120,
			],
			[
				'key'   => 'fonts_preload',
				'group' => 'speed',
				'type'  => 'toggle',
				'label' => 'Preload critical fonts',
			],
			[
				'key'   => 'preconnect',
				'group' => 'speed',
				'type'  => 'list',
				'label' => 'Preconnect origins (one per line)',
				'help'  => 'The captcha provider is preconnected automatically when it is on.',
			],
			[
				'key'   => 'prefetch',
				'group' => 'navigation',
				'type'  => 'toggle',
				'label' => 'Prefetch app pages on hover',
			],
			[
				'key'   => 'delay_code',
				'group' => 'speed',
				'type'  => 'toggle',
				'label' => 'Delay Custom Code footer scripts until interaction',
				'help'  => 'Runs them on first scroll, click or keydown, or after 5 seconds.',
			],
		],
	],
	'captcha'     => [
		'title'  => 'Captcha',
		'groups' => [
			'provider' => [
				'icon'  => 'dashicons-shield',
				'title' => 'Provider',
				'help'  => 'One provider and one set of keys for the whole site.',
			],
			'forms'    => [
				'icon'  => 'dashicons-forms',
				'title' => 'Protect these forms',
				'help'  => 'Tick the forms that should show the captcha. An unticked form shows none.',
			],
		],
		'fields' => [
			[
				'key'     => 'provider',
				'type'    => 'select',
				'label'   => 'Provider',
				'help'    => 'The contact form also always runs a honeypot, a timing check and a rate limit.',
				'group'   => 'provider',
				'choices' => [
					'none'      => 'Off',
					'turnstile' => 'Cloudflare Turnstile',
					'recaptcha' => 'Google reCAPTCHA',
				],
			],
			[
				'key'     => 'turnstile_site',
				'type'    => 'text',
				'label'   => 'Turnstile site key',
				'help'    => 'From dash.cloudflare.com → Turnstile.',
				'group'   => 'provider',
				'show_if' => [ 'provider' => 'turnstile' ],
			],
			[
				'key'     => 'turnstile_secret',
				'type'    => 'password',
				'label'   => 'Turnstile secret key',
				'group'   => 'provider',
				'show_if' => [ 'provider' => 'turnstile' ],
			],
			[
				'key'     => 'recaptcha_version',
				'type'    => 'select',
				'label'   => 'reCAPTCHA version',
				'help'    => 'Must match the key type you created at google.com/recaptcha/admin.',
				'group'   => 'provider',
				'choices' => [
					'v3' => 'Invisible (v3)',
					'v2' => 'Checkbox (v2)',
				],
				'show_if' => [ 'provider' => 'recaptcha' ],
			],
			[
				'key'     => 'recaptcha_site',
				'type'    => 'text',
				'label'   => 'reCAPTCHA site key',
				'group'   => 'provider',
				'show_if' => [ 'provider' => 'recaptcha' ],
			],
			[
				'key'     => 'recaptcha_secret',
				'type'    => 'password',
				'label'   => 'reCAPTCHA secret key',
				'help'    => 'v3 also needs a score of at least 0.5.',
				'group'   => 'provider',
				'show_if' => [ 'provider' => 'recaptcha' ],
			],
			[
				'key'   => 'form_login',
				'type'  => 'toggle',
				'label' => 'Login',
				'group' => 'forms',
			],
			[
				'key'   => 'form_register',
				'type'  => 'toggle',
				'label' => 'Register',
				'group' => 'forms',
			],
			[
				'key'   => 'form_lostpassword',
				'type'  => 'toggle',
				'label' => 'Lost password',
				'group' => 'forms',
			],
			[
				'key'   => 'form_comments',
				'type'  => 'toggle',
				'label' => 'Comments',
				'group' => 'forms',
			],
			[
				'key'   => 'form_contact',
				'type'  => 'toggle',
				'label' => 'Contact form',
				'group' => 'forms',
			],
		],
	],
	'mail'        => [
		'title'  => 'Mail',
		'fields' => [
			[
				'key'     => 'mailer',
				'type'    => 'select',
				'label'   => 'Send email with',
				'help'    => 'Used by the contact form and all other WordPress email. Most hosts block or spam-filter PHP mail, so SMTP is recommended. APKX_SMTP_* constants in wp-config.php override these settings.',
				'choices' => [
					'phpmail' => 'PHP mail (WordPress default)',
					'smtp'    => 'SMTP',
				],
			],
			[
				'key'   => 'from_email',
				'type'  => 'email',
				'label' => 'From email',
				'help'  => 'Use an address on this site’s domain. Empty uses the SMTP username, or WordPress’s default.',
			],
			[
				'key'   => 'from_name',
				'type'  => 'text',
				'label' => 'From name',
				'help'  => 'Empty uses the site title.',
			],
			[
				'key'     => 'smtp_host',
				'type'    => 'text',
				'label'   => 'SMTP host',
				'help'    => 'e.g. mail.example.com or smtp.gmail.com.',
				'show_if' => [ 'mailer' => 'smtp' ],
			],
			[
				'key'     => 'smtp_port',
				'type'    => 'number',
				'label'   => 'SMTP port',
				'help'    => '587 for TLS, 465 for SSL.',
				'min'     => 1,
				'max'     => 65535,
				'show_if' => [ 'mailer' => 'smtp' ],
			],
			[
				'key'     => 'smtp_secure',
				'type'    => 'select',
				'label'   => 'Encryption',
				'choices' => [
					'tls'  => 'TLS (STARTTLS)',
					'ssl'  => 'SSL',
					'none' => 'None',
				],
				'show_if' => [ 'mailer' => 'smtp' ],
			],
			[
				'key'     => 'smtp_user',
				'type'    => 'text',
				'label'   => 'SMTP username',
				'help'    => 'Usually the full email address. Empty sends without logging in.',
				'show_if' => [ 'mailer' => 'smtp' ],
			],
			[
				'key'     => 'smtp_pass',
				'type'    => 'password',
				'label'   => 'SMTP password',
				'help'    => 'Stored in the database and included in settings exports: keep export files private.',
				'show_if' => [ 'mailer' => 'smtp' ],
			],
		],
	],
	'code'        => [
		'title'  => 'Custom Code',
		'fields' => [
			[
				'key'   => 'head',
				'type'  => 'code',
				'label' => 'Head',
				'help'  => 'Printed inside <head>, e.g. Google Tag Manager.',
			],
			[
				'key'   => 'body_open',
				'type'  => 'code',
				'label' => 'After <body>',
			],
			[
				'key'   => 'footer',
				'type'  => 'code',
				'label' => 'Footer',
			],
		],
	],
	// App details meta box (post meta _apkx_app on apk_app). Not a settings screen.
	'app'         => [
		'title'   => 'App details',
		'storage' => 'meta',
		'fields'  => [
			[
				'key'   => 'icon',
				'type'  => 'image',
				'label' => 'Icon',
				'help'  => '512 × 512 PNG. Empty shows the generic APK tile.',
			],
			[
				'key'   => 'package',
				'type'  => 'text',
				'label' => 'Package name',
				'help'  => 'e.g. com.vincelayte.moaningbird',
			],
			[
				'key'   => 'github_url',
				'type'  => 'url',
				'label' => 'GitHub URL',
				'help'  => 'Optional. Shown under "Source" on the app page.',
			],
			[
				'key'   => 'features',
				'type'  => 'list',
				'label' => 'Features',
				'help'  => 'Short labels shown as chips on the Overview tab.',
			],
			[
				'key'   => 'screenshots',
				'type'  => 'gallery',
				'label' => 'Screenshots',
				'help'  => 'Phone screenshots, in order. Drag to reorder.',
			],
			[
				'key'       => 'versions',
				'type'      => 'repeater',
				'label'     => 'Versions',
				'help'      => 'One row per release. Row 1 is the latest version. Size and SHA-256 are read from the file, or from GitHub for a release URL (when the app is saved).',
				'row_title' => 'version',
				'add_to'    => 'top',
				'add_label' => 'Add version',
				'fields'    => [
					[
						'key'   => 'version',
						'type'  => 'text',
						'label' => 'Version',
						'help'  => 'e.g. 1.2.0',
					],
					[
						'key'   => 'version_code',
						'type'  => 'number',
						'label' => 'Version code',
						'min'   => 0,
					],
					[
						'key'   => 'date',
						'type'  => 'date',
						'label' => 'Release date',
					],
					[
						'key'    => 'file',
						'type'   => 'file',
						'label'  => 'APK file (upload)',
						'accept' => 'apk',
					],
					[
						'key'   => 'url',
						'type'  => 'url',
						'label' => 'Or download URL',
						'help'  => 'e.g. a GitHub release asset (…/releases/download/v1.2.0/app.apk). Used when no APK file is chosen; nothing is stored on this site. Must be https.',
					],
					[
						'key'     => 'min_sdk',
						'type'    => 'select',
						'label'   => 'Min Android',
						'choices' => $apkx_sdk_choices,
					],
					[
						'key'   => 'notes',
						'type'  => 'textarea',
						'label' => 'Release notes',
						'help'  => 'One change per line.',
					],
				],
			],
			[
				'key'       => 'install_steps',
				'type'      => 'repeater',
				'label'     => 'Install steps',
				'help'      => 'Optional. Empty uses the default steps from APK Explorer → App page.',
				'max'       => 8,
				'row_title' => 'title',
				'fields'    => [
					[
						'key'   => 'title',
						'type'  => 'text',
						'label' => 'Title',
					],
					[
						'key'   => 'body',
						'type'  => 'textarea',
						'label' => 'Description',
					],
					[
						'key'   => 'image',
						'type'  => 'image',
						'label' => 'Image (optional)',
					],
				],
			],
			[
				'key'   => 'changelog',
				'type'  => 'editor',
				'label' => 'Changelog',
				'help'  => 'Optional. When filled in, it replaces the per-version release notes on the Changelog tab.',
			],
		],
	],
];
