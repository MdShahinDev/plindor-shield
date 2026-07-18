<?php
/**
 * Uninstall handler.
 *
 * Removes plugin options and custom database tables when the plugin is
 * deleted from the WordPress Plugins screen. Deactivation remains
 * non-destructive; uninstall is the explicit cleanup step.
 *
 * @package Plindor_Shield
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plindor_Shield_Uninstaller {

	/**
	 * Run from uninstall.php.
	 */
	public static function uninstall() {
		if ( is_multisite() && function_exists( 'get_sites' ) ) {
			$site_ids = get_sites( array( 'fields' => 'ids' ) );

			foreach ( $site_ids as $site_id ) {
				switch_to_blog( (int) $site_id );
				self::delete_site_data();
				restore_current_blog();
			}

			delete_site_option( 'plindor_shield_db_version' );
			delete_site_option( 'plindor_shield_settings' );
			return;
		}

		self::delete_site_data();
	}

	/**
	 * Delete all data stored for the current site.
	 */
	private static function delete_site_data() {
		global $wpdb;

		delete_option( 'plindor_shield_settings' );
		delete_option( 'plindor_shield_db_version' );

		// Also remove legacy option names from older plugin versions.
		delete_option( 'ordershield_settings' );
		delete_option( 'ordershield_db_version' );

		$tables = array(
			$wpdb->prefix . 'plindor_shield_orders',
			$wpdb->prefix . 'plindor_shield_list',
			$wpdb->prefix . 'plindor_shield_logs',
			$wpdb->prefix . 'plindor_shield_metrics',
			// Legacy table names from older plugin versions.
			$wpdb->prefix . 'ordershield_orders',
			$wpdb->prefix . 'ordershield_list',
			$wpdb->prefix . 'ordershield_logs',
			$wpdb->prefix . 'ordershield_metrics',
		);

		foreach ( $tables as $table ) {
			$wpdb->query( "DROP TABLE IF EXISTS {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
		}
	}
}
