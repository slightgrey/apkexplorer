<?php
/**
 * The only template: a shell for the React app (DESIGN.md §13).
 *
 * WordPress still runs its main query, so status codes, redirects, titles and the SEO tags in
 * wp_head are right for every URL. The route and data are printed as JSON for src/main.jsx,
 * and a <noscript> fallback lists the content for visitors and crawlers without JavaScript.
 *
 * @package apkexplorer
 * @author  Vincent Layte (https://vincelayte.me/)
 */

use APKX\Boot;

defined( 'ABSPATH' ) || exit;
?>
<!doctype html>
<html <?php language_attributes(); ?> class="no-js">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div id="apkx-root" class="apkx-root"></div>
<?php
Boot::print_data();
Boot::print_noscript();
wp_footer();
?>
</body>
</html>
