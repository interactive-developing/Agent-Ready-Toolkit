<?php
/**
 * 9. Cache exclusions: DONOTCACHEPAGE and no-cache headers for chosen paths.
 *
 * @package AgentReadyToolkit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tells page caches not to store the current page.
 *
 * @param string $reason Reason, passed to LiteSpeed Cache.
 */
function artk_do_not_cache( $reason ) {
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Standard constant read by page cache plugins.
	}
	do_action( 'litespeed_control_set_nocache', $reason ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache's own hook.
	nocache_headers();
}

/**
 * Excludes the configured paths (and everything below them) from page caches.
 */
function artk_cache_exclusions() {
	if ( ! artk_opt( 'nocache_enable' ) ) {
		return;
	}

	$path = trim( artk_request_path(), '/' );
	$home = trim( artk_site_path( '/' ), '/' );
	if ( '' !== $home && ( $path === $home || 0 === strpos( $path, $home . '/' ) ) ) {
		$path = ltrim( substr( $path, strlen( $home ) ), '/' );
	}

	foreach ( artk_lines_to_paths( artk_opt( 'nocache_paths' ) ) as $prefix ) {
		$prefix = trim( $prefix, '/' );
		if ( '' === $prefix ) {
			continue;
		}
		if ( $path === $prefix || 0 === strpos( $path, $prefix . '/' ) ) {
			artk_do_not_cache( 'artk cache exclusion' );
			return;
		}
	}
}
add_action( 'template_redirect', 'artk_cache_exclusions', 0 );
