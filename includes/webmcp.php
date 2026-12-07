<?php
/**
 * 4. WebMCP: moves Elementor Pro's WebMCP script first in <head> (defer).
 *
 * Only active with Elementor Pro. The Agent Ready scanner reads the first
 * eight scripts only.
 *
 * @package AgentReadyToolkit
 */

defined( 'ABSPATH' ) || exit;

define( 'ARTK_WEBMCP_HANDLE', 'e-agents-webmcp-tools' );

/**
 * Remembers whether Elementor's WebMCP script was on the front end (shown in admin).
 */
function artk_webmcp_track() {
	if ( is_admin() || wp_doing_ajax() || ! artk_has_elementor_pro() ) {
		return;
	}
	$found = in_array( ARTK_WEBMCP_HANDLE, wp_scripts()->queue, true ) ? 1 : 0;
	$seen  = get_option( 'artk_webmcp_seen' );
	// Write only on change or every 12 hours.
	if ( ! is_array( $seen ) || (int) $seen['found'] !== $found || (int) $seen['time'] < time() - 12 * HOUR_IN_SECONDS ) {
		update_option(
			'artk_webmcp_seen',
			array(
				'found' => $found,
				'time'  => time(),
			),
			false
		);
	}
}
add_action( 'wp_print_scripts', 'artk_webmcp_track', 0 );

/**
 * Puts the WebMCP script first in the head queue with defer.
 */
function artk_webmcp_first() {
	if ( is_admin() || ! artk_has_elementor_pro() || ! artk_opt( 'webmcp_first' ) ) {
		return;
	}

	$scripts = wp_scripts();
	if ( ! in_array( ARTK_WEBMCP_HANDLE, $scripts->queue, true ) ) {
		return;
	}

	$scripts->add_data( ARTK_WEBMCP_HANDLE, 'group', 0 );
	$scripts->add_data( ARTK_WEBMCP_HANDLE, 'strategy', 'defer' );

	$scripts->queue = array_values( array_diff( $scripts->queue, array( ARTK_WEBMCP_HANDLE ) ) );
	array_unshift( $scripts->queue, ARTK_WEBMCP_HANDLE );
}
add_action( 'wp_print_scripts', 'artk_webmcp_first', 1 );
