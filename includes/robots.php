<?php
/**
 * 1. robots.txt: own Disallow rules, also copied into named AI bot groups.
 *
 * @package AgentReadyToolkit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds the configured paths to the virtual robots.txt.
 *
 * Runs last (after Yoast, Rank Math and Elementor), so it sees the final file.
 *
 * @param string $output robots.txt body.
 * @param string $is_public Whether the site is public ("1" or "0").
 * @return string
 */
function artk_filter_robots_txt( $output, $is_public ) {
	if ( ! $is_public || ! artk_opt( 'robots_enable' ) ) {
		return $output;
	}

	$paths       = artk_lines_to_paths( artk_opt( 'robots_paths' ) );
	$admin_path  = (string) wp_parse_url( site_url(), PHP_URL_PATH ) . '/wp-admin/';
	$named_paths = artk_opt( 'robots_copy_bots' ) ? array_values( array_unique( array_merge( array( $admin_path ), $paths ) ) ) : array();

	list( $output, $named ) = artk_robots_apply( $output, $paths, $named_paths );

	$GLOBALS['artk_robots_named_groups'] = $named;

	return $output;
}
add_filter( 'robots_txt', 'artk_filter_robots_txt', PHP_INT_MAX - 10, 2 );
