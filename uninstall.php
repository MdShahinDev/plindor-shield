<?php
/**
 * Fired when the plugin is uninstalled via the Plugins screen.
 *
 * @package Plindor_Shield
 */

// If uninstall.php is not called by WordPress, exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

require_once __DIR__ . '/includes/class-uninstaller.php';
Plindor_Shield_Uninstaller::uninstall();
