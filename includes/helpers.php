<?php
/**
 * Shared helper functions.
 *
 * @package Plindor_Shield
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get the current visitor's IP address.
 *
 * Looks at common reverse-proxy headers first (useful behind Cloudflare /
 * load balancers) but always falls back to REMOTE_ADDR, and validates
 * every candidate with filter_var() so we never store garbage.
 *
 * @return string Sanitized IP address, or '' if none could be determined.
 */
function plindor_shield_get_client_ip() {

	$headers = array(
		'HTTP_CF_CONNECTING_IP', // Cloudflare.
		'HTTP_X_FORWARDED_FOR',
		'HTTP_X_FORWARDED',
		'HTTP_X_REAL_IP',
		'HTTP_CLIENT_IP',
		'REMOTE_ADDR',
	);

	foreach ( $headers as $header ) {
		if ( empty( $_SERVER[ $header ] ) ) {
			continue;
		}

		$value = sanitize_text_field( wp_unslash( $_SERVER[ $header ] ) );

		// X-Forwarded-For can contain a comma separated chain; the first
		// entry is the original client.
		if ( strpos( $value, ',' ) !== false ) {
			$parts = explode( ',', $value );
			$value = trim( $parts[0] );
		}

		if ( filter_var( $value, FILTER_VALIDATE_IP ) ) {
			return $value;
		}
	}

	return '';
}

/**
 * Determine whether the current request is a real wp-admin screen request.
 *
 * Frontend checkouts can use admin-ajax.php or the REST API, and those
 * requests must still be checked by Plindor_Shield. This helper only returns
 * true for normal admin screens, such as staff creating an order manually.
 *
 * @return bool
 */
function plindor_shield_is_admin_screen_request() {
	if ( ! is_admin() ) {
		return false;
	}

	if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
		return false;
	}

	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return false;
	}

	return true;
}

/**
 * Normalize a phone number for comparison purposes (strip everything
 * except digits and a leading +). This keeps "+1 (555) 123-4567" and
 * "15551234567" matching as the same number.
 *
 * @param string $phone Raw phone number.
 * @return string Normalized phone number.
 */
function plindor_shield_normalize_phone( $phone ) {
	$phone = (string) $phone;
	$has_plus = ( 0 === strpos( trim( $phone ), '+' ) );
	$digits   = preg_replace( '/\D/', '', $phone );
	return $has_plus ? '+' . $digits : $digits;
}

/**
 * Get the full list of WooCommerce order statuses as
 * status_key => Label, including any custom statuses registered by other
 * plugins, for use on the settings "confirmed statuses" checkboxes.
 *
 * @return array
 */
function plindor_shield_get_order_statuses() {
	if ( ! function_exists( 'wc_get_order_statuses' ) ) {
		return array();
	}

	$statuses = array();
	foreach ( wc_get_order_statuses() as $key => $label ) {
		// wc_get_order_statuses() keys look like "wc-completed"; our stored
		// order status (from $order->get_status()) is "completed", so we
		// strip the "wc-" prefix to keep both representations identical.
		$clean_key              = preg_replace( '/^wc-/', '', $key );
		$statuses[ $clean_key ] = $label;
	}
	return $statuses;
}

/**
 * Turn a number of seconds into a short human readable string such as
 * "2 hours 15 minutes" used inside the {time_remaining} placeholder.
 *
 * @param int $seconds Seconds remaining.
 * @return string
 */
function plindor_shield_format_time_remaining( $seconds ) {
	$seconds = max( 0, (int) $seconds );

	$hours   = floor( $seconds / HOUR_IN_SECONDS );
	$minutes = floor( ( $seconds % HOUR_IN_SECONDS ) / MINUTE_IN_SECONDS );

	if ( $hours > 0 && $minutes > 0 ) {
		return sprintf(
			/* translators: 1: hours, 2: minutes */
			_n( '%1$d hour', '%1$d hours', $hours, 'plindor-shield' ) . ' ' . _n( '%2$d minute', '%2$d minutes', $minutes, 'plindor-shield' ),
			$hours,
			$minutes
		);
	} elseif ( $hours > 0 ) {
		/* translators: %d: number of hours. */
		return sprintf( _n( '%d hour', '%d hours', $hours, 'plindor-shield' ), $hours );
	}

	$minutes = max( 1, $minutes );
	/* translators: %d: number of minutes. */
	return sprintf( _n( '%d minute', '%d minutes', $minutes, 'plindor-shield' ), $minutes );
}

/**
 * Render the shared Plindor_Shield admin page header (logo mark + title +
 * tab navigation). Used at the top of every admin/views/*.php template.
 *
 * @param string $active_slug The current page slug, for tab highlighting.
 */
function plindor_shield_admin_header( $active_slug ) {
	$tabs = array(
		'plindor_shield'           => __( 'Dashboard', 'plindor-shield' ),
		'plindor-shield-orders'    => __( 'Order Ip List', 'plindor-shield' ),
		'plindor-shield-blocklist' => __( 'Block Ip List', 'plindor-shield' ),
		'plindor-shield-whitelist' => __( 'White Ip List', 'plindor-shield' ),
		'plindor-shield-data'      => __( 'Data Control', 'plindor-shield' ),
		'plindor-shield-settings'  => __( 'Admin Settings', 'plindor-shield' ),
		'plindor-shield-logs'      => __( 'Logs', 'plindor-shield' ),
		'plindor-shield-about'     => __( 'About', 'plindor-shield' ),
	);
	?>
	<?php
}

/**
 * Render any admin-notice style banners queued via the redirect query args
 * used throughout the admin-post.php handlers (e.g. ?updated=1, ?cleared=1).
 */
function plindor_shield_admin_notices() {
	if ( isset( $_GET['updated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'plindor-shield' ) . '</p></div>';
	}
	if ( isset( $_GET['cleared'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Logs cleared.', 'plindor-shield' ) . '</p></div>';
	}
	if ( isset( $_GET['data_erased'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Customer Data Erased Successfully.', 'plindor-shield' ) . '</p></div>';
	}
}
