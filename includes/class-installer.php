<?php
/**
 * Handles plugin activation: database table creation and default settings.
 *
 * Tables are created with dbDelta(), which is non-destructive on
 * activation. Deactivation keeps data in place; uninstall.php performs the
 * explicit cleanup when a site owner deletes the plugin.
 *
 * @package Plindor_Shield
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plindor_Shield_Installer {

	/**
	 * Run on register_activation_hook().
	 */
	public static function activate() {
		self::migrate_legacy_data();
		self::create_tables();
		self::maybe_seed_defaults();
		update_option( 'plindor_shield_db_version', PLINDOR_SHIELD_DB_VERSION );
	}

	/**
	 * Upgrade the schema when a new plugin version adds a table or column.
	 */
	public static function maybe_upgrade() {
		if ( PLINDOR_SHIELD_DB_VERSION === get_option( 'plindor_shield_db_version' ) ) {
			return;
		}

		self::activate();
	}

	/**
	 * Migrate legacy option names and database tables from the old
	 * "ordershield" prefix to the unique "plindor_shield" prefix.
	 *
	 * This runs on every activation but is idempotent: it only acts when
	 * legacy data exists that hasn't been migrated yet.
	 */
	private static function migrate_legacy_data() {
		global $wpdb;

		// --- Migrate options ---
		$old_settings = get_option( 'ordershield_settings', false );
		$new_settings = get_option( 'plindor_shield_settings', false );

		if ( false !== $old_settings && false === $new_settings ) {
			update_option( 'plindor_shield_settings', $old_settings );
		}
		delete_option( 'ordershield_settings' );

		$old_db_version = get_option( 'ordershield_db_version', false );
		$new_db_version = get_option( 'plindor_shield_db_version', false );

		if ( false !== $old_db_version && false === $new_db_version ) {
			update_option( 'plindor_shield_db_version', $old_db_version );
		}
		delete_option( 'ordershield_db_version' );

		// Also clean up site options for multisite.
		if ( is_multisite() ) {
			delete_site_option( 'ordershield_settings' );
			delete_site_option( 'ordershield_db_version' );
		}

		// --- Migrate database tables ---
		$table_map = array(
			'ordershield_orders'  => 'plindor_shield_orders',
			'ordershield_list'    => 'plindor_shield_list',
			'ordershield_logs'    => 'plindor_shield_logs',
			'ordershield_metrics' => 'plindor_shield_metrics',
		);

		foreach ( $table_map as $old_name => $new_name ) {
			$old_table = $wpdb->prefix . $old_name;
			$new_table = $wpdb->prefix . $new_name;

			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $old_table ) );
			if ( $exists ) {
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$wpdb->query( "RENAME TABLE `{$old_table}` TO `{$new_table}`" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			}
		}
	}

	/**
	 * Create (or upgrade) the three plugin tables using dbDelta(), which
	 * is safe to run on every activation: it only creates tables/columns
	 * that don't already exist and never drops data.
	 */
	private static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();

		$orders_table = Plindor_Shield_Database::orders_table();
		$list_table   = Plindor_Shield_Database::list_table();
		$logs_table   = Plindor_Shield_Database::logs_table();

		$sql = "CREATE TABLE {$orders_table} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			order_id BIGINT(20) UNSIGNED NOT NULL,
			customer_name VARCHAR(255) NOT NULL DEFAULT '',
			ip_address VARCHAR(45) NOT NULL DEFAULT '',
			billing_phone VARCHAR(50) NOT NULL DEFAULT '',
			order_status VARCHAR(50) NOT NULL DEFAULT '',
			order_time DATETIME NOT NULL,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY order_id (order_id),
			KEY ip_address (ip_address),
			KEY billing_phone (billing_phone)
		) {$charset_collate};

		CREATE TABLE {$list_table} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			value_type VARCHAR(10) NOT NULL,
			value VARCHAR(255) NOT NULL,
			status VARCHAR(20) NOT NULL,
			note VARCHAR(255) NOT NULL DEFAULT '',
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY value_type_value (value_type, value),
			KEY status (status)
		) {$charset_collate};

		CREATE TABLE {$logs_table} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			message TEXT NOT NULL,
			context LONGTEXT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY created_at (created_at)
		) {$charset_collate};

		CREATE TABLE {$wpdb->prefix}plindor_shield_metrics (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			event_type VARCHAR(20) NOT NULL,
			event_reason VARCHAR(50) NOT NULL DEFAULT '',
			subject_hash CHAR(64) NOT NULL DEFAULT '',
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY event_type_created_at (event_type, created_at),
			KEY subject_hash (subject_hash)
		) {$charset_collate};";

		dbDelta( $sql );
	}

	/**
	 * Seed the plindor_shield_settings option with defaults the very first
	 * time the plugin is activated. Existing settings are never overwritten.
	 */
	private static function maybe_seed_defaults() {
		if ( false !== get_option( 'plindor_shield_settings', false ) ) {
			return; // Already configured - leave the admin's settings alone.
		}
		update_option( 'plindor_shield_settings', Plindor_Shield_Settings::get_defaults() );
	}
}
