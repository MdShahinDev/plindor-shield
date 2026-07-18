<?php
/**
 * Plugin settings: defaults, getters and sanitization.
 *
 * All settings live in a single option (plindor_shield_settings) rather than
 * one autoloaded option per field, which keeps the options table tidy and
 * makes the plugin lighter on every page load.
 *
 * @package Plindor_Shield
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plindor_Shield_Settings {

	const OPTION_KEY = 'plindor_shield_settings';

	/**
	 * Default settings, applied only the very first time the plugin is
	 * activated (see Plindor_Shield_Installer::maybe_seed_defaults()).
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			'enabled'             => 1,
			'restrict_hours'      => 24,
			'allowed_attempts'    => 1,
			'confirmed_statuses'  => array( 'completed' ),
			'debug_logging'       => 0,
			'message'             => __( 'You already have a recent order awaiting confirmation. Please wait {time_remaining} before placing a new order, or wait for your previous order to be confirmed.', 'plindor-shield' ),
			'call_number'         => '',
			'facebook_url'        => '',
		);
	}

	/**
	 * Get all settings, merged over the defaults so newly added keys
	 * always have a sane value even after a plugin update.
	 *
	 * @return array
	 */
	public static function get_all() {
		$saved = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::get_defaults() );
	}

	/**
	 * Get a single setting value.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Fallback if not set.
	 * @return mixed
	 */
	public static function get( $key, $default = null ) {
		$all = self::get_all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : $default;
	}

	/**
	 * Sanitize and save settings posted from the Admin Settings screen.
	 *
	 * @param array $input Raw $_POST data, already unslashed by the caller.
	 * @return array The sanitized settings that were saved.
	 */
	public static function save( $input ) {
		$valid_statuses = array_keys( plindor_shield_get_order_statuses() );

		$confirmed_statuses = array();
		if ( ! empty( $input['confirmed_statuses'] ) && is_array( $input['confirmed_statuses'] ) ) {
			foreach ( $input['confirmed_statuses'] as $status ) {
				$status = sanitize_key( $status );
				if ( in_array( $status, $valid_statuses, true ) ) {
					$confirmed_statuses[] = $status;
				}
			}
		}

		$sanitized = array(
			'enabled'            => empty( $input['enabled'] ) ? 0 : 1,
			'restrict_hours'     => max( 0, (int) ( $input['restrict_hours'] ?? 24 ) ),
			'allowed_attempts'   => max( 1, (int) ( $input['allowed_attempts'] ?? 1 ) ),
			'confirmed_statuses' => $confirmed_statuses,
			'debug_logging'      => empty( $input['debug_logging'] ) ? 0 : 1,
			'message'            => sanitize_textarea_field( $input['message'] ?? self::get_defaults()['message'] ),
			'call_number'        => sanitize_text_field( $input['call_number'] ?? '' ),
			'facebook_url'       => esc_url_raw( $input['facebook_url'] ?? '' ),
		);

		update_option( self::OPTION_KEY, $sanitized );
		return $sanitized;
	}

	/**
	 * Build the customer-facing restriction message with the
	 * {time_remaining} placeholder replaced.
	 *
	 * @param int $seconds_remaining Seconds left in the restriction window.
	 * @return string
	 */
	public static function get_rendered_message( $seconds_remaining ) {
		$message = self::get( 'message' );
		return str_replace(
			'{time_remaining}',
			plindor_shield_format_time_remaining( $seconds_remaining ),
			$message
		);
	}
}
