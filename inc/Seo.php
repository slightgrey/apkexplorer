<?php
/**
 * Meta tags and JSON-LD when no SEO plugin is active (DESIGN.md §13).
 *
 * Home: WebSite with a SearchAction. App pages: SoftwareApplication. Spa.php copies the
 * output of wp_head into SPA navigations, so these tags stay right after client-side moves.
 *
 * @package apkexplorer
 * @author  Vincent Layte (https://vincelayte.me/)
 */

namespace APKX;

defined( 'ABSPATH' ) || exit;

/**
 * SEO output.
 */
final class Seo {

	/**
	 * Register hooks.
	 */
	public function hooks(): void {
		add_action( 'wp_head', [ $this, 'meta' ], 2 );
		add_action( 'wp_head', [ $this, 'json_ld' ], 20 );
		add_action( 'template_redirect', [ $this, 'maybe_take_canonical' ] );
	}

	/**
	 * Yoast, Rank Math or SEOPress active.
	 */
	public static function plugin_active(): bool {
		return defined( 'WPSEO_VERSION' ) || class_exists( 'RankMath' ) || defined( 'SEOPRESS_VERSION' );
	}

	/**
	 * We print our own canonical when no plugin is active, so drop core's.
	 */
	public function maybe_take_canonical(): void {
		if ( ! self::plugin_active() ) {
			remove_action( 'wp_head', 'rel_canonical' );
		}
	}

	/**
	 * Description, canonical, Open Graph and Twitter tags.
	 */
	public function meta(): void {
		if ( self::plugin_active() || is_404() ) {
			return;
		}

		$description = '';
		$image       = '';
		$url         = '';
		$type        = 'website';
		$view        = Routes::view();

		if ( $view ) {
			$url = home_url( '/' . $view . '/' );
			if ( 'search' === $view ) {
				$url = '';
			}
		} elseif ( is_front_page() || is_home() ) {
			$description = (string) Settings::get( 'general.seo_description' );
			$url         = home_url( '/' );
		} elseif ( is_singular( PostTypes::APP ) ) {
			$app         = AppData::payload( (int) get_queried_object_id() );
			$description = $app['excerpt'];
			$url         = (string) get_permalink( (int) get_queried_object_id() );
			$image       = $app['featured_image_url'] ? $app['featured_image_url'] : $app['icon_url'];
			$type        = 'article';
		} elseif ( is_tax( PostTypes::FOLDER ) ) {
			$term = get_queried_object();
			if ( $term instanceof \WP_Term ) {
				$url         = (string) get_term_link( $term );
				$description = '' !== trim( $term->description )
					? wp_strip_all_tags( $term->description )
					/* translators: %s: folder name. */
					: sprintf( __( 'Android apps in %s.', 'apkexplorer' ), $term->name );
			}
		} elseif ( is_singular() ) {
			$post_id     = (int) get_queried_object_id();
			$url         = (string) get_permalink( $post_id );
			$description = has_excerpt( $post_id ) ? get_the_excerpt( $post_id ) : '';
			$type        = 'article';
		}

		if ( '' === $image ) {
			$share = (int) Settings::get( 'general.share_image' );
			$image = $share ? (string) wp_get_attachment_image_url( $share, 'large' ) : '';
		}
		$description = trim( wp_strip_all_tags( $description ) );
		$title       = wp_get_document_title();

		if ( $description ) {
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( $description ) );
		}
		if ( $url ) {
			printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $url ) );
		}

		$og = [
			'og:type'        => $type,
			'og:site_name'   => get_bloginfo( 'name' ),
			'og:title'       => $title,
			'og:description' => $description,
			'og:url'         => $url,
			'og:image'       => $image,
			'og:locale'      => str_replace( '-', '_', get_bloginfo( 'language' ) ),
		];
		foreach ( array_filter( $og ) as $property => $content ) {
			printf( '<meta property="%s" content="%s">' . "\n", esc_attr( $property ), esc_attr( $content ) );
		}

		$tw = [
			'twitter:card'        => $image ? 'summary_large_image' : 'summary',
			'twitter:title'       => $title,
			'twitter:description' => $description,
			'twitter:image'       => $image,
		];
		foreach ( array_filter( $tw ) as $name => $content ) {
			printf( '<meta name="%s" content="%s">' . "\n", esc_attr( $name ), esc_attr( $content ) );
		}
	}

	/**
	 * WebSite on the home page, SoftwareApplication on app pages.
	 */
	public function json_ld(): void {
		if ( Routes::view() || is_404() ) {
			return;
		}

		$graph = [];
		$home  = home_url( '/' );

		if ( ( is_front_page() || is_home() ) && ! self::plugin_active() ) {
			$graph[] = [
				'@type'           => 'WebSite',
				'@id'             => $home . '#website',
				'name'            => get_bloginfo( 'name' ),
				'description'     => (string) Settings::get( 'general.seo_description' ),
				'url'             => $home,
				'potentialAction' => [
					'@type'       => 'SearchAction',
					'target'      => [
						'@type'       => 'EntryPoint',
						'urlTemplate' => home_url( '/search/' ) . '?q={search_term_string}',
					],
					'query-input' => 'required name=search_term_string',
				],
			];
		}

		// SEO plugins don't know about APKs, so this one is printed even when a plugin is active.
		if ( is_singular( PostTypes::APP ) ) {
			$graph[] = self::software_application( AppData::payload( (int) get_queried_object_id(), true ) );
		}

		$graph = apply_filters( 'apkx_json_ld_graph', $graph );
		if ( ! $graph ) {
			return;
		}

		printf(
			'<script type="application/ld+json">%s</script>' . "\n",
			wp_json_encode(
				[
					'@context' => 'https://schema.org',
					'@graph'   => array_values( $graph ),
				],
				JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG
			)
		);
	}

	/**
	 * SoftwareApplication for an app payload.
	 *
	 * @param array $app Full app payload (AppData::payload).
	 */
	public static function software_application( array $app ): array {
		$node = [
			'@type'               => 'SoftwareApplication',
			'@id'                 => self::absolute( $app['link'] ) . '#app',
			'name'                => $app['title'],
			'description'         => $app['excerpt'],
			'url'                 => self::absolute( $app['link'] ),
			'operatingSystem'     => 'Android',
			'applicationCategory' => 'MobileApplication',
			'datePublished'       => $app['date'],
			'dateModified'        => $app['modified'],
			'offers'              => [
				'@type'         => 'Offer',
				'price'         => '0',
				'priceCurrency' => 'USD',
			],
		];
		if ( $app['categories'] ) {
			$node['applicationSubCategory'] = $app['categories'][0]['name'];
		}
		if ( $app['version'] ) {
			$node['softwareVersion'] = $app['version'];
		}
		if ( $app['size_bytes'] ) {
			$node['fileSize'] = $app['size_human'];
		}
		if ( $app['download_url'] ) {
			$node['downloadUrl'] = self::absolute( $app['download_url'] );
			$node['installUrl']  = self::absolute( $app['download_url'] );
		}
		if ( $app['icon_url'] ) {
			$node['image'] = $app['icon_url'];
		}
		if ( ! empty( $app['screenshots'] ) ) {
			$node['screenshot'] = array_column( $app['screenshots'], 'url' );
		}
		if ( $app['min_sdk'] ) {
			$node['softwareRequirements'] = 'Android API ' . (int) $app['min_sdk'] . '+';
		}
		if ( $app['github_url'] ) {
			$node['sameAs'] = [ $app['github_url'] ];
		}
		$node['author'] = [
			'@type' => 'Person',
			'name'  => html_entity_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ),
			'url'   => home_url( '/' ),
		];
		return $node;
	}

	/**
	 * A root-relative path (as in the app payload) as a full URL on this site.
	 *
	 * @param string $path Root-relative path.
	 */
	public static function absolute( string $path ): string {
		$home   = wp_parse_url( home_url() );
		$origin = ( $home['scheme'] ?? 'https' ) . '://' . ( $home['host'] ?? '' ) . ( isset( $home['port'] ) ? ':' . $home['port'] : '' );
		return str_starts_with( $path, '/' ) ? $origin . $path : $path;
	}
}
