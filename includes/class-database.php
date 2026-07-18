<?php
/**
 * Database access layer.
 *
 * Every query in the plugin goes through this class so there is a single
 * place that knows the table names and uses $wpdb->prepare() consistently.
 *
 * @package Plindor_Shield
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plindor_Shield_Database {

	/**
	 * @return string Orders tracking table name (with prefix).
	 */
	public static function orders_table() {
		global $wpdb;
		return $wpdb->prefix . 'plindor_shield_orders';
	}

	/**
	 * @return string IP / phone list table name (whitelist + blocklist).
	 */
	public static function list_table() {
		global $wpdb;
		return $wpdb->prefix . 'plindor_shield_list';
	}

	/**
	 * @return string Debug log table name.
	 */
	public static function logs_table() {
		global $wpdb;
		return $wpdb->prefix . 'plindor_shield_logs';
	}

	/**
	 * @return string Lightweight security-event metrics table name.
	 */
	public static function metrics_table() {
		global $wpdb;
		return $wpdb->prefix . 'plindor_shield_metrics';
	}

	/* ------------------------------------------------------------------ *
	 * Orders table
	 * ------------------------------------------------------------------ */

	/**
	 * Insert a new tracked order row, or update it if this order_id is
	 * already tracked (keeps the table free of duplicates on retries).
	 *
	 * @param array $data order_id, customer_name, ip_address, billing_phone, order_status, order_time.
	 * @return int|false Row ID on success.
	 */
	public static function upsert_order( $data ) {
		global $wpdb;
		$table = self::orders_table();

		$existing = $wpdb->get_var(
			$wpdb->prepare( "SELECT id FROM {$table} WHERE order_id = %d", $data['order_id'] ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);

		$fields = array(
			'order_id'      => (int) $data['order_id'],
			'customer_name' => isset( $data['customer_name'] ) ? sanitize_text_field( $data['customer_name'] ) : '',
			'ip_address'    => isset( $data['ip_address'] ) ? sanitize_text_field( $data['ip_address'] ) : '',
			'billing_phone' => isset( $data['billing_phone'] ) ? sanitize_text_field( $data['billing_phone'] ) : '',
			'order_status'  => isset( $data['order_status'] ) ? sanitize_key( $data['order_status'] ) : '',
			'order_time'    => isset( $data['order_time'] ) ? $data['order_time'] : current_time( 'mysql' ),
			'updated_at'    => current_time( 'mysql' ),
		);

		if ( $existing ) {
			$wpdb->update( $table, $fields, array( 'id' => $existing ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			return (int) $existing;
		}

		$fields['created_at'] = current_time( 'mysql' );
		$wpdb->insert( $table, $fields ); // phpcs:ignore WordPress.DB.SlowDBQuery
		return $wpdb->insert_id;
	}

	/**
	 * Update only the cached order_status for a tracked order (called on
	 * woocommerce_order_status_changed).
	 *
	 * @param int    $order_id WooCommerce order ID.
	 * @param string $status   New status slug (no "wc-" prefix).
	 */
	public static function update_order_status( $order_id, $status ) {
		global $wpdb;
		$table = self::orders_table();
		$wpdb->update( // phpcs:ignore WordPress.DB.SlowDBQuery
			$table,
			array(
				'order_status' => sanitize_key( $status ),
				'updated_at'   => current_time( 'mysql' ),
			),
			array( 'order_id' => (int) $order_id )
		);
	}

	/**
	 * Count previous orders for this IP and/or phone whose cached status is
	 * NOT in the list of "confirmed" statuses, i.e. orders that still count
	 * as active/restricting. The current order itself is excluded.
	 *
	 * @param string $ip                 IP address to match.
	 * @param string $phone              Normalized phone to match.
	 * @param array  $confirmed_statuses Statuses that release the restriction.
	 * @param int    $exclude_order_id   Order ID to exclude (the one being placed).
	 * @return int
	 */
	public static function count_active_orders( $ip, $phone, $confirmed_statuses, $exclude_order_id = 0 ) {
		global $wpdb;
		$table = self::orders_table();

		$confirmed_statuses = array_map( 'sanitize_key', (array) $confirmed_statuses );

		$where  = array();
		$params = array();

		$match = array();
		if ( '' !== $ip ) {
			$match[]  = 'ip_address = %s';
			$params[] = $ip;
		}
		if ( '' !== $phone ) {
			$match[]  = 'billing_phone = %s';
			$params[] = $phone;
		}
		if ( empty( $match ) ) {
			return 0;
		}
		$where[] = '(' . implode( ' OR ', $match ) . ')';

		if ( ! empty( $confirmed_statuses ) ) {
			$placeholders = implode( ',', array_fill( 0, count( $confirmed_statuses ), '%s' ) );
			$where[]      = "order_status NOT IN ({$placeholders})";
			$params       = array_merge( $params, $confirmed_statuses );
		}

		if ( $exclude_order_id ) {
			$where[]  = 'order_id != %d';
			$params[] = (int) $exclude_order_id;
		}

		$sql = "SELECT COUNT(*) FROM {$table} WHERE " . implode( ' AND ', $where );
		return (int) $wpdb->get_var( $wpdb->prepare( $sql, $params ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Get the most recent order_time for this IP/phone, used to calculate
	 * whether the configured waiting period has elapsed.
	 *
	 * @param string $ip    IP address.
	 * @param string $phone Normalized phone.
	 * @param int    $exclude_order_id Order ID to exclude.
	 * @return string|null MySQL datetime string, or null if no prior order.
	 */
	public static function get_last_order_time( $ip, $phone, $exclude_order_id = 0 ) {
		global $wpdb;
		$table = self::orders_table();

		$match  = array();
		$params = array();
		if ( '' !== $ip ) {
			$match[]  = 'ip_address = %s';
			$params[] = $ip;
		}
		if ( '' !== $phone ) {
			$match[]  = 'billing_phone = %s';
			$params[] = $phone;
		}
		if ( empty( $match ) ) {
			return null;
		}

		$where = '(' . implode( ' OR ', $match ) . ')';
		if ( $exclude_order_id ) {
			$where   .= ' AND order_id != %d';
			$params[] = (int) $exclude_order_id;
		}

		$sql = "SELECT order_time FROM {$table} WHERE {$where} ORDER BY order_time DESC LIMIT 1";
		return $wpdb->get_var( $wpdb->prepare( $sql, $params ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Paginated list of tracked orders for the admin "Order IP List" screen.
	 *
	 * @param int $per_page Rows per page.
	 * @param int $page     1-indexed page number.
	 * @param string $search Optional search across name/ip/phone.
	 * @return array{rows: array, total: int}
	 */
	public static function get_orders_page( $per_page = 20, $page = 1, $search = '' ) {
		global $wpdb;
		$table      = self::orders_table();
		$list_table = self::list_table();
		$offset = max( 0, ( $page - 1 ) * $per_page );

		$where  = array(
			"NOT EXISTS (
				SELECT 1
				FROM {$list_table} list_ip
				WHERE list_ip.value_type = 'ip'
				AND list_ip.value = os_orders.ip_address
				AND list_ip.status IN ('whitelist', 'blocked')
			)",
			"NOT EXISTS (
				SELECT 1
				FROM {$list_table} list_phone
				WHERE list_phone.value_type = 'phone'
				AND list_phone.value = os_orders.billing_phone
				AND list_phone.status IN ('whitelist', 'blocked')
			)",
		);
		$params = array();
		$search = trim( (string) $search );
		if ( '' !== $search ) {
			$like            = '%' . $wpdb->esc_like( $search ) . '%';
			$normalized_phone = plindor_shield_normalize_phone( $search );
			$order_id_search = ltrim( $search, '#' );
			$order_like       = '%' . $wpdb->esc_like( $order_id_search ) . '%';
			$where[]          = '(os_orders.customer_name LIKE %s OR os_orders.ip_address LIKE %s OR os_orders.billing_phone LIKE %s OR os_orders.billing_phone LIKE %s OR os_orders.order_id LIKE %s)';
			$params           = array( $like, $like, $like, '%' . $wpdb->esc_like( $normalized_phone ) . '%', $order_like );
		}

		$where_sql = 'WHERE ' . implode( ' AND ', $where );

		$count_sql = "SELECT COUNT(*) FROM {$table} os_orders {$where_sql}";
		$total     = $params ? $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) ) : $wpdb->get_var( $count_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		$sql           = "SELECT os_orders.* FROM {$table} os_orders {$where_sql} ORDER BY os_orders.order_time DESC LIMIT %d OFFSET %d";
		$query_params  = array_merge( $params, array( $per_page, $offset ) );
		$rows          = $wpdb->get_results( $wpdb->prepare( $sql, $query_params ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		return array(
			'rows'  => $rows ? $rows : array(),
			'total' => (int) $total,
		);
	}

	/**
	 * Delete a tracked order row by its internal row id.
	 *
	 * @param int $row_id Row primary key.
	 */
	public static function delete_order_row( $row_id ) {
		global $wpdb;
		$wpdb->delete( self::orders_table(), array( 'id' => (int) $row_id ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	/**
	 * Get every tracked order for the Data Control CSV export.
	 *
	 * @return array
	 */
	public static function get_all_orders() {
		global $wpdb;
		$table = self::orders_table();
		$rows  = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY order_time DESC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
		return $rows ? $rows : array();
	}

	/* ------------------------------------------------------------------ *
	 * List table (whitelist / blocklist, IP or phone)
	 * ------------------------------------------------------------------ */

	/**
	 * Look up the current status ('whitelist'|'blocked') for a value.
	 *
	 * @param string $type  'ip' or 'phone'.
	 * @param string $value The IP or normalized phone value.
	 * @return string|null
	 */
	public static function get_list_status( $type, $value ) {
		global $wpdb;
		$table = self::list_table();
		return $wpdb->get_var(
			$wpdb->prepare(
				"SELECT status FROM {$table} WHERE value_type = %s AND value = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$type,
				$value
			)
		);
	}

	/**
	 * Add or move a value to the whitelist or blocklist. A value can only
	 * be in one list at a time, so this replaces any existing entry.
	 *
	 * @param string $type   'ip' or 'phone'.
	 * @param string $value  Value to store.
	 * @param string $status 'whitelist' or 'blocked'.
	 * @param string $note   Optional note (e.g. originating order ID).
	 */
	public static function set_list_status( $type, $value, $status, $note = '' ) {
		global $wpdb;
		$table = self::list_table();

		$existing_id = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$table} WHERE value_type = %s AND value = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$type,
				$value
			)
		);

		$fields = array(
			'value_type' => sanitize_key( $type ),
			'value'      => sanitize_text_field( $value ),
			'status'     => sanitize_key( $status ),
			'note'       => sanitize_text_field( $note ),
			'updated_at' => current_time( 'mysql' ),
		);

		if ( $existing_id ) {
			$wpdb->update( $table, $fields, array( 'id' => $existing_id ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			return;
		}

		$fields['created_at'] = current_time( 'mysql' );
		$wpdb->insert( $table, $fields ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	/**
	 * Remove a value from whichever list it's on.
	 *
	 * @param int $row_id Row primary key.
	 */
	public static function delete_list_row( $row_id ) {
		global $wpdb;
		$wpdb->delete( self::list_table(), array( 'id' => (int) $row_id ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	/**
	 * Get all rows for a given status, used by the Whitelist / Blocklist
	 * admin screens.
	 *
	 * @param string $status 'whitelist' or 'blocked'.
	 * @return array
	 */
	public static function get_list_rows( $status ) {
		global $wpdb;
		$table = self::list_table();
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE status = %s ORDER BY updated_at DESC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$status
			),
			ARRAY_A
		);
	}

	/**
	 * Get every whitelist/blocklist row for the Data Control CSV export.
	 *
	 * @return array
	 */
	public static function get_all_list_rows() {
		global $wpdb;
		$table = self::list_table();
		$rows  = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY updated_at DESC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
		return $rows ? $rows : array();
	}

	/**
	 * Build CSV-ready customer data rows with block/whitelist status.
	 *
	 * @return array
	 */
	public static function get_customer_data_export_rows() {
		$orders    = self::get_all_orders();
		$list_rows = self::get_all_list_rows();
		$statuses  = array(
			'ip'    => array(),
			'phone' => array(),
		);
		$matched_list_ids = array();

		foreach ( $list_rows as $list_row ) {
			$type = isset( $list_row['value_type'] ) ? $list_row['value_type'] : '';
			if ( isset( $statuses[ $type ] ) && isset( $list_row['value'] ) ) {
				$statuses[ $type ][ $list_row['value'] ] = $list_row;
			}
		}

		$rows = array();
		foreach ( $orders as $order ) {
			$ip_row    = ! empty( $order['ip_address'] ) && isset( $statuses['ip'][ $order['ip_address'] ] ) ? $statuses['ip'][ $order['ip_address'] ] : array();
			$phone_row = ! empty( $order['billing_phone'] ) && isset( $statuses['phone'][ $order['billing_phone'] ] ) ? $statuses['phone'][ $order['billing_phone'] ] : array();

			if ( ! empty( $ip_row['id'] ) ) {
				$matched_list_ids[] = (int) $ip_row['id'];
			}
			if ( ! empty( $phone_row['id'] ) ) {
				$matched_list_ids[] = (int) $phone_row['id'];
			}

			$rows[] = array(
				'record_type'        => 'order',
				'order_id'           => isset( $order['order_id'] ) ? $order['order_id'] : '',
				'customer_name'      => isset( $order['customer_name'] ) ? $order['customer_name'] : '',
				'ip_address'         => isset( $order['ip_address'] ) ? $order['ip_address'] : '',
				'ip_list_status'     => isset( $ip_row['status'] ) ? $ip_row['status'] : '',
				'billing_phone'      => isset( $order['billing_phone'] ) ? $order['billing_phone'] : '',
				'phone_list_status'  => isset( $phone_row['status'] ) ? $phone_row['status'] : '',
				'order_status'       => isset( $order['order_status'] ) ? $order['order_status'] : '',
				'order_time'         => isset( $order['order_time'] ) ? $order['order_time'] : '',
				'list_value_type'    => '',
				'list_value'         => '',
				'list_status'        => '',
				'list_note'          => '',
				'list_created_at'    => '',
				'list_updated_at'    => '',
				'order_created_at'   => isset( $order['created_at'] ) ? $order['created_at'] : '',
				'order_updated_at'   => isset( $order['updated_at'] ) ? $order['updated_at'] : '',
			);
		}

		foreach ( $list_rows as $list_row ) {
			if ( ! empty( $list_row['id'] ) && in_array( (int) $list_row['id'], $matched_list_ids, true ) ) {
				continue;
			}

			$value_type = isset( $list_row['value_type'] ) ? $list_row['value_type'] : '';
			$value      = isset( $list_row['value'] ) ? $list_row['value'] : '';
			$status     = isset( $list_row['status'] ) ? $list_row['status'] : '';

			$rows[] = array(
				'record_type'        => 'list',
				'order_id'           => '',
				'customer_name'      => '',
				'ip_address'         => 'ip' === $value_type ? $value : '',
				'ip_list_status'     => 'ip' === $value_type ? $status : '',
				'billing_phone'      => 'phone' === $value_type ? $value : '',
				'phone_list_status'  => 'phone' === $value_type ? $status : '',
				'order_status'       => '',
				'order_time'         => '',
				'list_value_type'    => $value_type,
				'list_value'         => $value,
				'list_status'        => $status,
				'list_note'          => isset( $list_row['note'] ) ? $list_row['note'] : '',
				'list_created_at'    => isset( $list_row['created_at'] ) ? $list_row['created_at'] : '',
				'list_updated_at'    => isset( $list_row['updated_at'] ) ? $list_row['updated_at'] : '',
				'order_created_at'   => '',
				'order_updated_at'   => '',
			);
		}

		return $rows;
	}

	/**
	 * Get whitelist/blocklist rows with matching tracked order details.
	 *
	 * @param string $status 'whitelist' or 'blocked'.
	 * @return array
	 */
	public static function get_list_rows_with_orders( $status ) {
		global $wpdb;
		$list_table   = self::list_table();
		$orders_table = self::orders_table();

		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT
					os_list.id AS list_id,
					os_list.value_type,
					os_list.value,
					os_list.note,
					os_list.created_at AS list_created_at,
					os_list.updated_at AS list_updated_at,
					os_orders.id AS order_row_id,
					os_orders.order_id,
					os_orders.customer_name,
					os_orders.order_time,
					os_orders.ip_address,
					os_orders.billing_phone,
					os_orders.order_status
				FROM {$list_table} os_list
				LEFT JOIN {$orders_table} os_orders
					ON (
						(os_list.value_type = 'ip' AND os_list.value = os_orders.ip_address)
						OR (os_list.value_type = 'phone' AND os_list.value = os_orders.billing_phone)
					)
				WHERE os_list.status = %s
				ORDER BY os_list.updated_at DESC, os_orders.order_time DESC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$status
			),
			ARRAY_A
		);
	}

	/**
	 * @param string $status 'whitelist' or 'blocked'.
	 * @return int
	 */
	public static function count_list( $status ) {
		global $wpdb;
		$table = self::list_table();
		return (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE status = %s", $status ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
	}

	/**
	 * @return int Total tracked orders.
	 */
	public static function count_orders() {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::orders_table() ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Count entries of one list type, such as blocked IPs or phones.
	 *
	 * @param string $status List status.
	 * @param string $type   Value type.
	 * @return int
	 */
	public static function count_list_by_type( $status, $type ) {
		global $wpdb;
		$table = self::list_table();
		return (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE status = %s AND value_type = %s", $status, $type ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
	}

	/**
	 * Record a non-identifying security event for dashboard analytics.
	 *
	 * @param string $event_type Check or block event.
	 * @param string $reason     Validation reason.
	 * @param string $ip         Customer IP address.
	 * @param string $phone      Customer phone number.
	 */
	public static function record_security_event( $event_type, $reason, $ip = '', $phone = '' ) {
		global $wpdb;
		$subject = trim( (string) $ip ) . '|' . trim( (string) $phone );
		$wpdb->insert(
			self::metrics_table(),
			array(
				'event_type'   => sanitize_key( $event_type ),
				'event_reason' => sanitize_key( $reason ),
				'subject_hash' => '|' === $subject ? '' : hash( 'sha256', $subject ),
				'created_at'   => current_time( 'mysql' ),
			)
		); // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	/**
	 * Return the dashboard totals and daily activity for the requested period.
	 *
	 * @param int $days Number of days to include.
	 * @return array
	 */
	public static function get_dashboard_analytics( $days = 14 ) {
		global $wpdb;

		$days         = max( 1, (int) $days );
		$metrics_table = self::metrics_table();
		$orders_table  = self::orders_table();
		$today         = current_time( 'timestamp' );
		$start         = wp_date( 'Y-m-d 00:00:00', strtotime( '-' . ( $days - 1 ) . ' days', $today ) );
		$series        = array();

		for ( $offset = $days - 1; $offset >= 0; $offset-- ) {
			$date = wp_date( 'Y-m-d', strtotime( '-' . $offset . ' days', $today ) );
			$series[ $date ] = array(
				'label'   => wp_date( 'M j', strtotime( $date . ' 12:00:00' ) ),
				'orders'  => 0,
				'checks'  => 0,
				'blocked' => 0,
			);
		}

		$order_rows = $wpdb->get_results(
			$wpdb->prepare( "SELECT DATE(order_time) AS day, COUNT(*) AS total FROM {$orders_table} WHERE order_time >= %s GROUP BY DATE(order_time)", $start ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);
		foreach ( $order_rows as $row ) {
			if ( isset( $series[ $row['day'] ] ) ) {
				$series[ $row['day'] ]['orders'] = (int) $row['total'];
			}
		}

		$metric_rows = $wpdb->get_results(
			$wpdb->prepare( "SELECT DATE(created_at) AS day, event_type, COUNT(*) AS total FROM {$metrics_table} WHERE created_at >= %s GROUP BY DATE(created_at), event_type", $start ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);
		foreach ( $metric_rows as $row ) {
			if ( isset( $series[ $row['day'] ] ) && isset( $series[ $row['day'] ][ $row['event_type'] ] ) ) {
				$series[ $row['day'] ][ $row['event_type'] ] = (int) $row['total'];
			}
		}

		$top_reason = $wpdb->get_row(
			"SELECT event_reason, COUNT(*) AS total FROM {$metrics_table} WHERE event_type = 'blocked' GROUP BY event_reason ORDER BY total DESC LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		return array(
			'total_checks'       => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$metrics_table} WHERE event_type = 'check'" ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
			'total_blocked'      => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$metrics_table} WHERE event_type = 'blocked'" ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
			'protected_customers' => (int) $wpdb->get_var( "SELECT COUNT(DISTINCT subject_hash) FROM {$metrics_table} WHERE event_type = 'blocked' AND subject_hash != ''" ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
			'top_reason'         => $top_reason ? $top_reason : array( 'event_reason' => '', 'total' => 0 ),
			'series'             => array_values( $series ),
		);
	}

	/**
	 * Delete all customer/list data managed from the Data Control screen.
	 */
	public static function erase_customer_data() {
		global $wpdb;
		$wpdb->query( 'TRUNCATE TABLE ' . self::orders_table() ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$wpdb->query( 'TRUNCATE TABLE ' . self::list_table() ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$wpdb->query( 'TRUNCATE TABLE ' . self::metrics_table() ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/* ------------------------------------------------------------------ *
	 * Logs table
	 * ------------------------------------------------------------------ */

	/**
	 * Insert a debug log row.
	 *
	 * @param string $message Human readable message.
	 * @param array  $context Extra structured context (json encoded).
	 */
	public static function add_log( $message, $context = array() ) {
		global $wpdb;
		$wpdb->insert( // phpcs:ignore WordPress.DB.SlowDBQuery
			self::logs_table(),
			array(
				'message'    => sanitize_text_field( $message ),
				'context'    => wp_json_encode( $context ),
				'created_at' => current_time( 'mysql' ),
			)
		);
	}

	/**
	 * Paginated log rows, most recent first.
	 *
	 * @param int $per_page Rows per page.
	 * @param int $page     1-indexed page number.
	 * @return array{rows: array, total: int}
	 */
	public static function get_logs_page( $per_page = 50, $page = 1 ) {
		global $wpdb;
		$table  = self::logs_table();
		$offset = max( 0, ( $page - 1 ) * $per_page );

		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$rows  = $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} ORDER BY id DESC LIMIT %d OFFSET %d", $per_page, $offset ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		return array(
			'rows'  => $rows ? $rows : array(),
			'total' => $total,
		);
	}

	/**
	 * @return int Total retained debug logs.
	 */
	public static function count_logs() {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::logs_table() ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Delete every row from the logs table (the "Clear logs" button).
	 */
	public static function clear_logs() {
		global $wpdb;
		$wpdb->query( 'TRUNCATE TABLE ' . self::logs_table() ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}
}
