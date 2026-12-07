<?php
/**
 * 7. Markdown content negotiation and 8. Markdown for a WooCommerce product page.
 *
 * @package AgentReadyToolkit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sends "Accept: text/markdown" requests to the page's .md version (303) and adds "Vary: Accept".
 *
 * Only runs when the site serves Markdown versions (Elementor Pro, or the
 * artk_markdown_available filter). Never on .md URLs or HEAD requests.
 */
function artk_markdown_negotiation() {
	if ( ! artk_opt( 'md_negotiation' ) || ! artk_markdown_available() || is_admin() || wp_doing_ajax() ) {
		return;
	}

	$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
	if ( '.md' === substr( artk_request_path(), -3 ) || 'HEAD' === $method ) {
		return;
	}

	if ( is_front_page() ) {
		$md_url = home_url( '/' . ltrim( (string) artk_opt( 'md_front' ), '/' ) );
	} elseif ( is_singular() ) {
		$path = untrailingslashit( (string) wp_parse_url( get_permalink(), PHP_URL_PATH ) );
		if ( '' === $path ) {
			return;
		}
		$md_url = home_url( $path . '.md' );
	} else {
		return;
	}

	/**
	 * Filters the Markdown URL for the current page. Return '' to skip the redirect.
	 *
	 * @param string $md_url The .md URL.
	 */
	$md_url = (string) apply_filters( 'artk_markdown_url', $md_url );
	if ( '' === $md_url ) {
		return;
	}

	header( 'Vary: Accept', false );

	$accept = isset( $_SERVER['HTTP_ACCEPT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT'] ) ) : '';
	if ( ! artk_prefers_markdown( $accept ) ) {
		return;
	}

	// The redirect must never end up in the page cache and be sent to normal visitors.
	artk_do_not_cache( 'artk markdown redirect' );
	header( 'Cache-Control: private, no-store, max-age=0', true );

	wp_safe_redirect( $md_url, 303, 'Agent Ready Toolkit' );
	exit;
}
add_action( 'template_redirect', 'artk_markdown_negotiation', 1 );

/**
 * Plain text from HTML on one line.
 *
 * @param string $html HTML.
 * @return string
 */
function artk_plain_text( $html ) {
	return trim( preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES, 'UTF-8' ) ) );
}

/**
 * Serves /<slug>.md for a page with WooCommerce products (name, price, link, short description).
 *
 * For pages Elementor makes no .md version of, such as pages built with WooCommerce widgets.
 */
function artk_serve_products_markdown() {
	$slug = trim( (string) artk_opt( 'md_products_page' ), '/ ' );
	if ( '' === $slug || ! function_exists( 'wc_get_product' ) ) {
		return;
	}

	$path = artk_request_path();
	if ( '' === $path || '.md' !== substr( $path, -3 ) ) {
		return;
	}

	$page = get_page_by_path( $slug, OBJECT, 'page' );
	if ( ! ( $page instanceof WP_Post ) || 'publish' !== $page->post_status || '' !== $page->post_password ) {
		return;
	}

	$page_url = get_permalink( $page );
	if ( untrailingslashit( (string) wp_parse_url( $page_url, PHP_URL_PATH ) ) . '.md' !== $path ) {
		return;
	}

	// Runs before WooCommerce registers its post types (init 5). Register early for correct permalinks.
	if ( class_exists( 'WC_Post_Types' ) ) {
		WC_Post_Types::register_taxonomies();
		WC_Post_Types::register_post_types();
	}

	$title = html_entity_decode( get_the_title( $page ), ENT_QUOTES, 'UTF-8' );
	$desc  = artk_meta_description( $page );
	$yaml  = function ( $s ) {
		return str_replace( array( '\\', '"', "\n" ), array( '\\\\', '\"', ' ' ), (string) $s );
	};

	$md = "---\ntitle: \"" . $yaml( $title ) . "\"\n";
	if ( '' !== $desc ) {
		$md .= 'description: "' . $yaml( $desc ) . "\"\n";
	}
	$md .= 'url: ' . esc_url_raw( $page_url ) . "\n---\n\n# " . $title . "\n\n";
	if ( '' !== $desc ) {
		$md .= $desc . "\n\n";
	}

	/**
	 * Filters how many products the Markdown page lists.
	 *
	 * @param int $limit Default 50.
	 */
	$limit = max( 1, (int) apply_filters( 'artk_products_markdown_limit', 50 ) );

	// Straight from the database, past plugins that change product queries (for example Memberships).
	global $wpdb;
	$ids = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Read-only, served once per agent request.
		$wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status = 'publish' AND post_password = '' ORDER BY menu_order ASC, post_title ASC LIMIT %d",
			$limit
		)
	);

	foreach ( array_filter( array_map( 'wc_get_product', array_map( 'intval', $ids ) ) ) as $product ) {
		if ( 'hidden' === $product->get_catalog_visibility() ) {
			continue;
		}
		$md   .= '## ' . artk_plain_text( $product->get_name() ) . "\n\n";
		$price = artk_plain_text( $product->get_price_html() );
		if ( '' !== $price ) {
			/* translators: %s: product price. */
			$md .= '- ' . sprintf( __( 'Price: %s', 'agent-ready-toolkit' ), $price ) . "\n";
		}
		/* translators: %s: product URL. */
		$md   .= '- ' . sprintf( __( 'Link: %s', 'agent-ready-toolkit' ), esc_url_raw( $product->get_permalink() ) ) . "\n\n";
		$short = $product->get_short_description();
		$short = artk_plain_text( '' !== $short ? $short : $product->get_description() );
		if ( '' !== $short ) {
			$md .= $short . "\n\n";
		}
	}

	status_header( 200 );
	header( 'Content-Type: text/markdown; charset=utf-8' );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Robots-Tag: noindex' );
	header( 'Link: <' . esc_url_raw( $page_url ) . '>; rel="canonical"' );
	echo $md; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text from strip_tags/esc_url_raw, served as text/markdown with nosniff.
	exit;
}
add_action( 'init', 'artk_serve_products_markdown', 1 );
