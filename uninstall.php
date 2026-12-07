<?php
/**
 * Agent Ready Toolkit: removes the plugin's data when it is deleted in WP admin.
 *
 * @package AgentReadyToolkit
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'artk_options' );
delete_option( 'artk_webmcp_seen' );

// Transients from 1.x development versions.
global $wpdb;
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_artk\\_md\\_%' OR option_name LIKE '\\_transient\\_timeout\\_artk\\_md\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
