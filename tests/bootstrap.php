<?php
/**
 * PHPUnit bootstrap. The tested functions are pure PHP, so WordPress is not loaded.
 *
 * @package AgentReadyToolkit
 */

define( 'ABSPATH', __DIR__ . '/' );

require_once dirname( __DIR__ ) . '/vendor/autoload.php';
require_once dirname( __DIR__ ) . '/includes/functions.php';
