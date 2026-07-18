<?php
/**
 * Whitelist management.
 *
 * A whitelisted IP or phone number can place unlimited orders with no
 * restrictions of any kind, and whitelisting always takes priority over
 * a block (see Plindor_Shield_Validation::check() ordering).
 *
 * @package Plindor_Shield
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plindor_Shield_Whitelist {

	/**
	 * @param string $type  'ip' or 'phone'.
	 * @param string $value Value to check.
	 * @return bool
	 */
	public static function is_whitelisted( $type, $value ) {
		if ( '' === $value ) {
			return false;
		}
		return 'whitelist' === Plindor_Shield_Database::get_list_status( $type, $value );
	}

	/**
	 * @param string $type  'ip' or 'phone'.
	 * @param string $value Value to whitelist.
	 * @param string $note  Optional note, e.g. order ID it was added from.
	 */
	public static function add( $type, $value, $note = '' ) {
		Plindor_Shield_Database::set_list_status( $type, $value, 'whitelist', $note );
	}

	/**
	 * @param int $row_id Row primary key.
	 */
	public static function remove( $row_id ) {
		Plindor_Shield_Database::delete_list_row( $row_id );
	}

	/**
	 * @return array All whitelist rows with matching order details.
	 */
	public static function get_all() {
		return Plindor_Shield_Database::get_list_rows_with_orders( 'whitelist' );
	}
}
