<?php
/**
 * Settings: defaults, reading options and detecting other plugins.
 *
 * @package AgentReadyToolkit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default private paths. WooCommerce folders are added when WooCommerce is active.
 *
 * @return string One path per line.
 */
function artk_default_robots_paths() {
	$paths = array( '/readme.html' );
	if ( artk_has_wc() ) {
		$paths[] = '/wp-content/uploads/wc-logs/';
		$paths[] = '/wp-content/uploads/woocommerce_transient_files/';
		$paths[] = '/wp-content/uploads/woocommerce_uploads/';
	}
	return implode( "\n", $paths );
}

/**
 * Default settings. Every section is off until it is turned on.
 *
 * Holds no translated strings, because it can run before init.
 *
 * @return array
 */
function artk_defaults() {
	return array(
		// 1. robots.txt.
		'robots_enable'     => 0,
		'robots_paths'      => artk_default_robots_paths(),
		'robots_copy_bots'  => 1,

		// 2. Security.
		'apppw'             => 'keep', // keep | admins | off.

		// 3. Agent Skills.
		'skills_enable'     => 0,
		'skills_name'       => sanitize_title( get_bloginfo( 'name' ) ),
		'skills_desc'       => '',
		'skills_index_desc' => '',
		'skills_body'       => "# {site}\n\n{site} is ...\n\n## Where to start\n\n- Home: {home}\n- Site guide: {home}llms.txt\n- Sitemap: {home}sitemap_index.xml\n\n## Rules\n\n- Content is public and read-only. Do not attempt to sign in.\n- Link back to the specific page when citing content.",

		// 4. WebMCP (Elementor Pro).
		'webmcp_first'      => 0,

		// 5. Performance.
		'srcset_limit'      => 0,
		'global_styles'     => 'keep', // keep | front | all.

		// 6. Organization schema.
		'org_enable'        => 0,
		'org_description'   => '',
		'org_legal_name'    => '',
		'org_vat_id'        => '',
		'org_email'         => '',
		'org_telephone'     => '',
		'org_street'        => '',
		'org_postal_code'   => '',
		'org_city'          => '',
		'org_region'        => '',
		'org_country'       => '',
		'org_contact_type'  => 'customer service',
		'org_language'      => '',
		'org_same_as'       => '',

		// 7. Markdown content negotiation.
		'md_negotiation'    => 0,
		'md_front'          => '/index.md',

		// 8. Markdown for a WooCommerce product page.
		'md_products_page'  => '',

		// 9. Cache exclusions.
		'nocache_enable'    => 0,
		'nocache_paths'     => '',
	);
}

/**
 * Reads one setting, or all settings.
 *
 * @param string|null $key Setting key, or null for all.
 * @return mixed
 */
function artk_opt( $key = null ) {
	static $defaults = null;
	if ( null === $defaults || ! did_action( 'plugins_loaded' ) ) {
		$defaults = artk_defaults();
	}
	$opts = wp_parse_args( (array) get_option( ARTK_OPTION, array() ), $defaults );
	if ( null === $key ) {
		return $opts;
	}
	return isset( $opts[ $key ] ) ? $opts[ $key ] : null;
}

/**
 * Is WooCommerce active? Call after plugins_loaded.
 *
 * @return bool
 */
function artk_has_wc() {
	return class_exists( 'WooCommerce' ) || defined( 'WC_PLUGIN_FILE' );
}

/**
 * Is Elementor Pro active? Needed for WebMCP and for Elementor's Markdown pages.
 *
 * @return bool
 */
function artk_has_elementor_pro() {
	return defined( 'ELEMENTOR_PRO_VERSION' );
}

/**
 * Which SEO plugin handles the site's schema?
 *
 * @return string yoast | rankmath | aioseo | seopress | '' (none).
 */
function artk_seo_plugin() {
	if ( defined( 'WPSEO_VERSION' ) ) {
		return 'yoast';
	}
	if ( defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' ) ) {
		return 'rankmath';
	}
	if ( defined( 'AIOSEO_VERSION' ) ) {
		return 'aioseo';
	}
	if ( defined( 'SEOPRESS_VERSION' ) ) {
		return 'seopress';
	}
	return '';
}

/**
 * Does something on the site serve Markdown versions of pages (/slug.md)?
 *
 * Elementor Pro's Agent Ready does. Other plugins can say so with the
 * artk_markdown_available filter.
 *
 * @return bool
 */
function artk_markdown_available() {
	/**
	 * Filters whether the site serves Markdown versions of pages at /<path>.md.
	 *
	 * @param bool $available True when Elementor Pro is active.
	 */
	return (bool) apply_filters( 'artk_markdown_available', artk_has_elementor_pro() );
}

/**
 * Path part of a URL on this site (handles WordPress in a subfolder).
 *
 * @param string $relative Path relative to the home URL.
 * @return string
 */
function artk_site_path( $relative ) {
	return (string) wp_parse_url( home_url( $relative ), PHP_URL_PATH );
}

/**
 * Path of the current request.
 *
 * @return string
 */
function artk_request_path() {
	if ( empty( $_SERVER['REQUEST_URI'] ) ) {
		return '';
	}
	return (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH );
}

/**
 * Meta description of a post from Yoast, Rank Math, AIOSEO or SEOPress, else the excerpt.
 *
 * @param WP_Post $post The post.
 * @return string
 */
function artk_meta_description( $post ) {
	foreach ( array( '_yoast_wpseo_metadesc', 'rank_math_description', '_aioseo_description', '_seopress_titles_desc' ) as $meta_key ) {
		$value = trim( (string) get_post_meta( $post->ID, $meta_key, true ) );
		// Skip values that still hold template variables (%%title%%, %title%, #post_title).
		if ( '' !== $value && ! preg_match( '/%%?[a-z_]+%%?|#[a-z_]{3,}/i', $value ) ) {
			return $value;
		}
	}
	return trim( (string) $post->post_excerpt );
}
