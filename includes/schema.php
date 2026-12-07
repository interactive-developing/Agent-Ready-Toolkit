<?php
/**
 * 6. Organization schema.
 *
 * - Yoast SEO: extends Yoast's Organization node.
 * - Rank Math: extends Rank Math's Organization node.
 * - No supported SEO plugin: prints its own Organization JSON-LD on the front page.
 *
 * @package AgentReadyToolkit
 */

defined( 'ABSPATH' ) || exit;

/**
 * The extra Organization properties from the settings. Empty values are left out.
 *
 * @return array
 */
function artk_organization_extra() {
	$opt   = artk_opt();
	$extra = array();

	$map = array(
		'description' => 'org_description',
		'legalName'   => 'org_legal_name',
		'vatID'       => 'org_vat_id',
		'email'       => 'org_email',
		'telephone'   => 'org_telephone',
	);
	foreach ( $map as $prop => $key ) {
		$value = trim( (string) $opt[ $key ] );
		if ( '' !== $value ) {
			$extra[ $prop ] = $value;
		}
	}

	if ( '' !== $opt['org_street'] || '' !== $opt['org_city'] ) {
		$extra['address'] = array_filter(
			array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => $opt['org_street'],
				'postalCode'      => $opt['org_postal_code'],
				'addressLocality' => $opt['org_city'],
				'addressRegion'   => $opt['org_region'],
				'addressCountry'  => $opt['org_country'],
			)
		);
	}

	if ( '' !== $opt['org_email'] || '' !== $opt['org_telephone'] ) {
		$extra['contactPoint'] = array_filter(
			array(
				'@type'             => 'ContactPoint',
				'contactType'       => $opt['org_contact_type'],
				'telephone'         => $opt['org_telephone'],
				'email'             => $opt['org_email'],
				'availableLanguage' => $opt['org_language'],
			)
		);
	}

	$same_as = array_values( array_filter( array_map( 'esc_url_raw', preg_split( '/\s+/', (string) $opt['org_same_as'] ) ) ) );
	if ( $same_as ) {
		$extra['sameAs'] = $same_as;
	}

	/**
	 * Filters the Organization properties the plugin adds.
	 *
	 * @param array $extra schema.org properties.
	 */
	return (array) apply_filters( 'artk_organization_extra', $extra );
}

/**
 * Yoast SEO: extends the Organization node.
 *
 * @param array $data Yoast's Organization node.
 * @return array
 */
function artk_schema_yoast( $data ) {
	if ( ! artk_opt( 'org_enable' ) || ! is_array( $data ) ) {
		return $data;
	}
	return artk_merge_organization( $data, artk_organization_extra() );
}
add_filter( 'wpseo_schema_organization', 'artk_schema_yoast' );

/**
 * Rank Math: extends every Organization node in the JSON-LD.
 *
 * @param array $data Rank Math's JSON-LD entities.
 * @return array
 */
function artk_schema_rank_math( $data ) {
	if ( ! artk_opt( 'org_enable' ) || ! is_array( $data ) ) {
		return $data;
	}
	$extra = artk_organization_extra();
	foreach ( $data as $key => $entity ) {
		if ( is_array( $entity ) && isset( $entity['@type'] ) && artk_is_organization_type( $entity['@type'] ) ) {
			$data[ $key ] = artk_merge_organization( $entity, $extra );
		}
	}
	return $data;
}
add_filter( 'rank_math/json_ld', 'artk_schema_rank_math', 99 );

/**
 * Should the plugin print its own Organization JSON-LD?
 *
 * Yes when neither Yoast nor Rank Math is active.
 *
 * @return bool
 */
function artk_schema_standalone() {
	$standalone = ! in_array( artk_seo_plugin(), array( 'yoast', 'rankmath' ), true );
	/**
	 * Filters whether the plugin prints its own Organization JSON-LD.
	 *
	 * @param bool $standalone True when neither Yoast SEO nor Rank Math is active.
	 */
	return (bool) apply_filters( 'artk_schema_standalone', $standalone );
}

/**
 * Prints an Organization JSON-LD block on the front page when no supported SEO plugin is active.
 */
function artk_schema_print_standalone() {
	if ( ! artk_opt( 'org_enable' ) || ! is_front_page() || ! artk_schema_standalone() ) {
		return;
	}

	$name = trim( (string) artk_opt( 'org_legal_name' ) );
	$node = array(
		'@context' => 'https://schema.org',
		'@type'    => 'Organization',
		'@id'      => home_url( '/#organization' ),
		'name'     => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		'url'      => home_url( '/' ),
	);
	if ( '' === $node['name'] && '' !== $name ) {
		$node['name'] = $name;
	}
	$logo = get_site_icon_url( 512 );
	if ( $logo ) {
		$node['logo'] = $logo;
	}

	$node = artk_merge_organization( $node, artk_organization_extra() );

	echo "\n<script type=\"application/ld+json\" class=\"artk-schema\">" . wp_json_encode( $node, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n";
}
add_action( 'wp_head', 'artk_schema_print_standalone', 20 );
