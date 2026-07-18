<?php
/**
 * Blocklist management.
 *
 * Per clarification (Question 7 - Block List Logic): a block is always a
 * deliberate admin action taken from the "Order Ip List" screen, and once
 * an IP or phone is blocked it stays blocked indefinitely until the admin
 * removes it from the "Block Ip List" screen. Exceeding the allowed
 * order attempts on its own never adds an entry here - it only triggers
 * the temporary, time-limited SweetAlert restriction (see
 * class-validation.php), which is a separate, self-expiring mechanism.
 *
 * @package Plindor_Shield
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plindor_Shield_Blocklist {

	/**
	 * @param string $type  'ip' or 'phone'.
	 * @param string $value Value to check.
	 * @return bool
	 */
	public static function is_blocked( $type, $value ) {
		if ( '' === $value ) {
			return false;
		}
		return 'blocked' === Plindor_Shield_Database::get_list_status( $type, $value );
	}

	/**
	 * @param string $type  'ip' or 'phone'.
	 * @param string $value Value to block.
	 * @param string $note  Optional note, e.g. order ID it was added from.
	 */
	public static function block( $type, $value, $note = '' ) {
		Plindor_Shield_Database::set_list_status( $type, $value, 'blocked', $note );
	}

	/**
	 * @param int $row_id Row primary key.
	 */
	public static function remove( $row_id ) {
		Plindor_Shield_Database::delete_list_row( $row_id );
	}

	/**
	 * @return array All blocklist rows with matching order details.
	 */
	public static function get_all() {
		return Plindor_Shield_Database::get_list_rows_with_orders( 'blocked' );
	}
}
