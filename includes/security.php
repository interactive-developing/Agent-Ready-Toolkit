<?php
/**
 * 2. Security: Application Passwords.
 *
 * @package AgentReadyToolkit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Turns Application Passwords off for the whole site when chosen.
 *
 * @param bool $available Whether Application Passwords are available.
 * @return bool
 */
function artk_filter_apppw_available( $available ) {
	return 'off' === artk_opt( 'apppw' ) ? false : $available;
}
add_filter( 'wp_is_application_passwords_available', 'artk_filter_apppw_available' );

/**
 * Limits Application Passwords to administrators when chosen.
 *
 * @param bool    $available Whether they are available for the user.
 * @param WP_User $user      The user.
 * @return bool
 */
function artk_filter_apppw_available_for_user( $available, $user ) {
	if ( 'admins' === artk_opt( 'apppw' ) ) {
		return $available && user_can( $user, 'manage_options' );
	}
	return $available;
}
add_filter( 'wp_is_application_passwords_available_for_user', 'artk_filter_apppw_available_for_user', 10, 2 );
