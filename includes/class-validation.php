<?php
/**
 * Core restriction logic - this is the flowchart from the project brief:
 *
 *   Is plugin enabled?
 *     -> Is IP/Phone Whitelisted?  YES -> Allow
 *     -> Is IP Blocked?            YES -> Block (manual, permanent)
 *     -> Is Phone Blocked?         YES -> Block (manual, permanent)
 *     -> Count active orders (status NOT in "confirmed" list) for this
 *        IP or this billing phone ("Fake Order = IP + Billing Phone").
 *     -> Allowed attempts reached?
 *          NO  -> Allow
 *          YES -> Has the configured waiting time passed since the last
 *                 matching order?
 *                   YES -> Allow
 *                   NO  -> Restrict (show popup / block order)
 *
 * @package Plindor_Shield
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plindor_Shield_Validation {

	/**
	 * Evaluate whether a new order should be allowed for this IP/phone.
	 *
	 * @param string $ip               Client IP address.
	 * @param string $phone            Raw billing phone (will be normalized).
	 * @param int    $exclude_order_id Order ID to exclude from counts (0 if none yet exists).
	 * @return array{
	 *     allowed: bool,
	 *     reason: string,
	 *     seconds_remaining: int,
	 *     active_count: int,
	 * }
	 */
	public static function evaluate( $ip, $phone, $exclude_order_id = 0 ) {
		$phone = plindor_shield_normalize_phone( $phone );

		if ( ! Plindor_Shield_Settings::get( 'enabled' ) ) {
			return self::result( true, 'disabled' );
		}

		if ( Plindor_Shield_Whitelist::is_whitelisted( 'ip', $ip ) || ( '' !== $phone && Plindor_Shield_Whitelist::is_whitelisted( 'phone', $phone ) ) ) {
			return self::result( true, 'whitelisted' );
		}

		if ( Plindor_Shield_Blocklist::is_blocked( 'ip', $ip ) ) {
			return self::result( false, 'blocked_ip' );
		}

		if ( '' !== $phone && Plindor_Shield_Blocklist::is_blocked( 'phone', $phone ) ) {
			return self::result( false, 'blocked_phone' );
		}

		$confirmed_statuses = Plindor_Shield_Settings::get( 'confirmed_statuses', array() );
		$allowed_attempts   = (int) Plindor_Shield_Settings::get( 'allowed_attempts', 1 );

		$active_count = Plindor_Shield_Database::count_active_orders( $ip, $phone, $confirmed_statuses, $exclude_order_id );

		if ( $active_count < $allowed_attempts ) {
			return self::result( true, 'attempts_not_reached', 0, $active_count );
		}

		$restrict_hours = (float) Plindor_Shield_Settings::get( 'restrict_hours', 24 );
		if ( $restrict_hours <= 0 ) {
			// 0 hours configured = no time-based restriction, only the
			// hard attempt count above applies.
			return self::result( true, 'no_wait_configured', 0, $active_count );
		}

		$last_order_time = Plindor_Shield_Database::get_last_order_time( $ip, $phone, $exclude_order_id );
		if ( ! $last_order_time ) {
			return self::result( true, 'no_prior_order', 0, $active_count );
		}

		$elapsed_seconds   = current_time( 'timestamp' ) - strtotime( $last_order_time ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp
		$window_seconds    = $restrict_hours * HOUR_IN_SECONDS;
		$seconds_remaining = (int) ( $window_seconds - $elapsed_seconds );

		if ( $seconds_remaining <= 0 ) {
			return self::result( true, 'wait_time_passed', 0, $active_count );
		}

		return self::result( false, 'restricted', $seconds_remaining, $active_count );
	}

	/**
	 * Build a result array.
	 *
	 * @param bool   $allowed
	 * @param string $reason
	 * @param int    $seconds_remaining
	 * @param int    $active_count
	 * @return array
	 */
	private static function result( $allowed, $reason, $seconds_remaining = 0, $active_count = 0 ) {
		return array(
			'allowed'           => $allowed,
			'reason'            => $reason,
			'seconds_remaining' => max( 0, (int) $seconds_remaining ),
			'active_count'      => (int) $active_count,
		);
	}
}
