<?php
/**
 * Plugin Name:       Agent Ready Toolkit
 * Plugin URI:        https://intdev.dk/agent-ready/
 * Description:       Makes WordPress sites ready for AI agents: robots.txt rules for AI bots, Agent Skills discovery, Markdown content negotiation, Organization schema, cache exclusions and a live self-check. Works with or without Elementor Pro, Yoast SEO and Rank Math.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Interactive Developing ApS
 * Author URI:        https://intdev.dk
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       agent-ready-toolkit
 * Domain Path:       /languages
 * Update URI:        https://github.com/interactive-developing/Agent-Ready-Toolkit
 *
 * @package AgentReadyToolkit
 */

defined( 'ABSPATH' ) || exit;

define( 'ARTK_VERSION', '1.0.0' );
define( 'ARTK_OPTION', 'artk_options' );
define( 'ARTK_FILE', __FILE__ );
define( 'ARTK_DIR', plugin_dir_path( __FILE__ ) );
define( 'ARTK_URL', plugin_dir_url( __FILE__ ) );

require_once ARTK_DIR . 'includes/functions.php';
require_once ARTK_DIR . 'includes/options.php';
require_once ARTK_DIR . 'includes/robots.php';
require_once ARTK_DIR . 'includes/security.php';
require_once ARTK_DIR . 'includes/agent-skills.php';
require_once ARTK_DIR . 'includes/webmcp.php';
require_once ARTK_DIR . 'includes/performance.php';
require_once ARTK_DIR . 'includes/schema.php';
require_once ARTK_DIR . 'includes/markdown.php';
require_once ARTK_DIR . 'includes/cache.php';

if ( is_admin() ) {
	require_once ARTK_DIR . 'admin/settings.php';
	require_once ARTK_DIR . 'admin/self-check.php';
}

/**
 * Loads the bundled translations.
 *
 * Runs on init priority 0, before the request handlers that print
 * translated Markdown.
 */
function artk_load_textdomain() {
	load_plugin_textdomain( 'agent-ready-toolkit', false, dirname( plugin_basename( ARTK_FILE ) ) . '/languages' );
}
add_action( 'init', 'artk_load_textdomain', 0 );
