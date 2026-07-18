<?php
/**
 * Lightweight debug logger.
 *
 * Per the project brief (Admin Settings 6.4): "Debug logging: Log
 * restriction checks to Plugin name -> Logs. Turn on temporarily to
 * troubleshoot, then turn off." Logging is therefore OFF by default and
 * every call here is a no-op unless the admin has explicitly enabled it,
 * which keeps the plugin lightweight in normal operation.
 *
 * @package Plindor_Shield
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plindor_Shield_Logger {

	/**
	 * Write a log entry if debug logging is enabled.
	 *
	 * @param string $message Human readable message.
	 * @param array  $context Extra structured context.
	 */
	public static function log( $message, $context = array() ) {
		if ( ! Plindor_Shield_Settings::get( 'debug_logging' ) ) {
			return;
		}
		Plindor_Shield_Database::add_log( $message, $context );
	}
}
