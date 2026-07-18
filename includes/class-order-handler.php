<?php
/**
 * Hooks Plindor_Shield into the WooCommerce order lifecycle.
 *
 * Three layers of defense:
 *
 * 1. Classic checkout validation runs before the order is created and
 *    covers the WooCommerce shortcode checkout and CartFlows checkout steps.
 *
 * 2. Store API validation blocks WooCommerce Checkout Block requests before
 *    an order is created.
 *
 * 3. A backup check tracks every frontend-created order and places blocked
 *    orders on hold if a custom form skips the normal checkout validation.
 *
 * @package Plindor_Shield
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plindor_Shield_Order_Handler {

	/**
	 * Whether this request was already blocked during checkout_process.
	 *
	 * @var bool
	 */
	private static $classic_checkout_blocked = false;

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'woocommerce_checkout_process', array( __CLASS__, 'validate_classic_checkout_process' ), 10 );
		add_action( 'woocommerce_after_checkout_validation', array( __CLASS__, 'validate_checkout' ), 10, 2 );
		add_filter( 'rest_request_before_callbacks', array( __CLASS__, 'validate_store_api_checkout' ), 10, 3 );
		add_action( 'woocommerce_new_order', array( __CLASS__, 'track_new_order' ), 20, 2 );
		add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'on_status_changed' ), 10, 4 );
	}

	/**
	 * Validate early in the classic checkout lifecycle.
	 */
	public static function validate_classic_checkout_process() {
		if ( plindor_shield_is_admin_screen_request() ) {
			return;
		}

		$phone = isset( $_POST['billing_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_phone'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$result = self::evaluate_request( $phone, 0, 'Classic checkout process' );

		if ( $result['allowed'] ) {
			return;
		}

		self::$classic_checkout_blocked = true;

		wc_add_notice( Plindor_Shield_Settings::get_rendered_message( $result['seconds_remaining'] ), 'error', array( 'plindor_shield' => '1' ) );
	}

	/**
	 * PRIMARY validation - runs on WooCommerce's standard checkout
	 * validation hook, before any order is created.
	 *
	 * @param array    $data   Posted checkout data.
	 * @param WP_Error $errors Validation errors collected so far.
	 */
	public static function validate_checkout( $data, $errors ) {
		if ( plindor_shield_is_admin_screen_request() ) {
			return;
		}

		if ( self::$classic_checkout_blocked ) {
			return;
		}

		$phone = isset( $data['billing_phone'] ) ? $data['billing_phone'] : '';
		$result = self::evaluate_request( $phone, 0, 'Checkout validation' );

		if ( $result['allowed'] ) {
			return;
		}

		$message = Plindor_Shield_Settings::get_rendered_message( $result['seconds_remaining'] );

		// The 'plindor_shield' data flag becomes a data-plindor_shield="1"
		// attribute on the rendered <li> (WooCommerce passes WP_Error data
		// straight through to wc_add_notice()), which frontend.js uses to
		// reliably detect this specific notice and replace it with the
		// SweetAlert2 popup, without needing any AJAX round-trip.
		$errors->add( 'plindor_shield_blocked', $message, array( 'plindor_shield' => '1' ) );
	}

	/**
	 * Validate WooCommerce Checkout Block / Store API checkout requests.
	 *
	 * @param mixed           $response Current REST response.
	 * @param array           $handler  Matched REST handler.
	 * @param WP_REST_Request $request  Current REST request.
	 * @return mixed
	 */
	public static function validate_store_api_checkout( $response, $handler, $request ) {
		if ( ! $request instanceof WP_REST_Request ) {
			return $response;
		}

		if ( 'POST' !== $request->get_method() || ! preg_match( '#^/wc/store/v[0-9]+/checkout$#', $request->get_route() ) ) {
			return $response;
		}

		$billing_address = $request->get_param( 'billing_address' );
		$phone           = '';

		if ( is_array( $billing_address ) && isset( $billing_address['phone'] ) && is_scalar( $billing_address['phone'] ) ) {
			$phone = sanitize_text_field( wp_unslash( $billing_address['phone'] ) );
		}

		$result = self::evaluate_request( $phone, 0, 'Store API checkout validation' );

		if ( $result['allowed'] ) {
			return $response;
		}

		return new WP_Error(
			'plindor_shield_blocked',
			Plindor_Shield_Settings::get_rendered_message( $result['seconds_remaining'] ),
			array(
				'status'      => 403,
				'plindor_shield' => true,
			)
		);
	}

	/**
	 * Track every newly created order (regardless of source) in the
	 * Plindor_Shield orders table, and run the BACKUP validation pass.
	 *
	 * @param int      $order_id Order ID.
	 * @param WC_Order|null $order Order object.
	 */
	public static function track_new_order( $order_id, $order = null ) {
		if ( plindor_shield_is_admin_screen_request() ) {
			// Orders created manually by staff in wp-admin are not customer
			// checkouts and should not be tracked against the staff
			// member's own IP address.
			return;
		}

		if ( ! $order instanceof WC_Order ) {
			$order = wc_get_order( $order_id );
		}
		if ( ! $order ) {
			return;
		}

		$ip = $order->get_customer_ip_address();
		if ( ! $ip ) {
			$ip = plindor_shield_get_client_ip();
		}
		$phone = plindor_shield_normalize_phone( $order->get_billing_phone() );
		$name  = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );

		$order_time = $order->get_date_created() ? $order->get_date_created()->date( 'Y-m-d H:i:s' ) : current_time( 'mysql' );

		Plindor_Shield_Database::upsert_order(
			array(
				'order_id'      => $order_id,
				'customer_name' => $name,
				'ip_address'    => $ip,
				'billing_phone' => $phone,
				'order_status'  => $order->get_status(),
				'order_time'    => $order_time,
			)
		);

		self::maybe_backup_block( $order, $ip, $phone );
	}

	/**
	 * Run the shared validation engine for a request.
	 *
	 * @param string $phone            Raw billing phone.
	 * @param int    $exclude_order_id Order ID to exclude.
	 * @param string $source           Human-readable log source.
	 * @return array
	 */
	private static function evaluate_request( $phone, $exclude_order_id, $source ) {
		$ip     = plindor_shield_get_client_ip();
		$result = Plindor_Shield_Validation::evaluate( $ip, $phone, $exclude_order_id );

		if ( Plindor_Shield_Settings::get( 'enabled' ) ) {
			Plindor_Shield_Database::record_security_event( 'check', $result['reason'], $ip, $phone );
			if ( ! $result['allowed'] ) {
				Plindor_Shield_Database::record_security_event( 'blocked', $result['reason'], $ip, $phone );
			}
		}

		Plindor_Shield_Logger::log(
			sprintf(
				'%1$s - IP %2$s, phone %3$s - reason: %4$s',
				$source,
				$ip,
				plindor_shield_normalize_phone( $phone ),
				$result['reason']
			),
			$result
		);

		return $result;
	}

	/**
	 * BACKUP validation pass. Only acts if the order would have been
	 * blocked AND hasn't already been actioned once, so it never fights
	 * with later manual status changes made by the admin.
	 *
	 * @param WC_Order $order Order object.
	 * @param string   $ip    Order's IP address.
	 * @param string   $phone Normalized billing phone.
	 */
	private static function maybe_backup_block( $order, $ip, $phone ) {
		if ( $order->get_meta( '_plindor_shield_backup_checked' ) ) {
			return;
		}
		$order->update_meta_data( '_plindor_shield_backup_checked', 1 );
		$order->save();

		$result = Plindor_Shield_Validation::evaluate( $ip, $phone, $order->get_id() );
		if ( Plindor_Shield_Settings::get( 'enabled' ) ) {
			Plindor_Shield_Database::record_security_event( 'check', $result['reason'], $ip, $phone );
		}

		if ( $result['allowed'] ) {
			return;
		}

		if ( Plindor_Shield_Settings::get( 'enabled' ) ) {
			Plindor_Shield_Database::record_security_event( 'blocked', $result['reason'], $ip, $phone );
		}

		$message = Plindor_Shield_Settings::get_rendered_message( $result['seconds_remaining'] );

		/* translators: %s: restriction message shown to the customer */
		$note = sprintf( __( 'Plindor Shield (backup check) placed this order on hold: %s', 'plindor-shield' ), $message );

		$order->update_status( 'on-hold', $note );

		Plindor_Shield_Logger::log(
			sprintf( 'Backup check placed order #%d on hold (IP %s, reason: %s)', $order->get_id(), $ip, $result['reason'] ),
			$result
		);
	}

	/**
	 * Keep the cached order_status in the Plindor_Shield orders table in
	 * sync whenever WooCommerce transitions an order's status, since the
	 * "confirmed statuses" comparison relies on this cached value.
	 *
	 * @param int      $order_id Order ID.
	 * @param string   $from     Previous status.
	 * @param string   $to       New status.
	 * @param WC_Order $order    Order object.
	 */
	public static function on_status_changed( $order_id, $from, $to, $order ) {
		Plindor_Shield_Database::update_order_status( $order_id, $to );
	}
}
