<?php
/**
 * 5. Performance: leaner srcset and optional removal of block theme global styles.
 *
 * @package AgentReadyToolkit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Keeps only image sizes up to twice the displayed width.
 *
 * @param array $sources    srcset sources.
 * @param array $size_array Width and height of the image.
 * @return array
 */
function artk_filter_srcset( $sources, $size_array ) {
	if ( ! artk_opt( 'srcset_limit' ) || ! is_array( $sources ) ) {
		return $sources;
	}
	$display_width = isset( $size_array[0] ) ? (int) $size_array[0] : 0;
	if ( $display_width <= 0 ) {
		return $sources;
	}
	$max = $display_width * 2;

	return array_filter(
		$sources,
		function ( $source ) use ( $max ) {
			return 'w' !== $source['descriptor'] || (int) $source['value'] <= $max;
		}
	);
}
add_filter( 'wp_calculate_image_srcset', 'artk_filter_srcset', 10, 2 );

/**
 * Removes the block editor's global styles on the front page or everywhere.
 */
function artk_dequeue_global_styles() {
	$mode = artk_opt( 'global_styles' );
	if ( 'all' === $mode || ( 'front' === $mode && is_front_page() ) ) {
		wp_dequeue_style( 'global-styles' );
		wp_dequeue_style( 'classic-theme-styles' );
	}
}
add_action( 'wp_enqueue_scripts', 'artk_dequeue_global_styles', 100 );
