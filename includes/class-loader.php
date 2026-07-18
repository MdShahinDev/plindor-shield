<?php
/**
 * Central dependency loader and bootstrapper.
 *
 * @package Plindor_Shield
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plindor_Shield_Loader {

	/**
	 * @var Plindor_Shield_Loader|null
	 */
	private static $instance = null;

	/**
	 * @return Plindor_Shield_Loader
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Load every class file the plugin needs. Kept as plain requires
	 * (no Composer autoloader) to stay as lightweight as possible.
	 */
	private function __construct() {
		$includes = array(
			'class-database.php',
			'class-settings.php',
			'class-logger.php',
			'class-whitelist.php',
			'class-blocklist.php',
			'class-validation.php',
			'class-order-handler.php',
			'class-installer.php',
			'class-plugin-links.php',
		);
		foreach ( $includes as $file ) {
			require_once PLINDOR_SHIELD_PATH . 'includes/' . $file;
		}

		if ( is_admin() ) {
			require_once PLINDOR_SHIELD_PATH . 'admin/class-admin-menu.php';
		}
	}

	/**
	 * Wire up all hooks. Called once from plugins_loaded.
	 */
	public function run() {
		Plindor_Shield_Installer::maybe_upgrade();
		Plindor_Shield_Order_Handler::init();

		if ( is_admin() ) {
			Plindor_Shield_Admin_Menu::init();
			Plindor_Shield_Plugin_Links::init();
		} else {
			add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
		}
	}

	/**
	 * Enqueue the SweetAlert2 popup + frontend script only on pages that
	 * actually need it, keeping the plugin's frontend footprint minimal.
	 *
	 * Site owners using a checkout builder (e.g. a CartFlows step) that
	 * WooCommerce's is_checkout() doesn't recognise can force-load the
	 * assets there with:
	 *   add_filter( 'plindor_shield_load_frontend_assets', '__return_true' );
	 */
	public function enqueue_frontend_assets() {
		$should_load = function_exists( 'is_checkout' ) && is_checkout();

		/**
		 * Filter whether Plindor_Shield's popup assets should load on the
		 * current request.
		 *
		 * @param bool $should_load
		 */
		$should_load = apply_filters( 'plindor_shield_load_frontend_assets', $should_load );

		if ( ! $should_load ) {
			return;
		}

		wp_enqueue_style( 'plindor-shield-sweetalert2', PLINDOR_SHIELD_URL . 'assets/css/sweetalert2.min.css', array(), PLINDOR_SHIELD_VERSION );
		wp_enqueue_style( 'plindor-shield-frontend', PLINDOR_SHIELD_URL . 'assets/css/frontend.css', array( 'plindor-shield-sweetalert2' ), PLINDOR_SHIELD_VERSION );

		wp_enqueue_script( 'plindor-shield-sweetalert2', PLINDOR_SHIELD_URL . 'assets/js/sweetalert2.min.js', array(), PLINDOR_SHIELD_VERSION, true );
		wp_enqueue_script( 'plindor-shield-frontend', PLINDOR_SHIELD_URL . 'assets/js/frontend.js', array( 'jquery', 'plindor-shield-sweetalert2' ), PLINDOR_SHIELD_VERSION, true );

		wp_localize_script(
			'plindor-shield-frontend',
			'PlindorShieldSettings',
			array(
				'callNumber'      => Plindor_Shield_Settings::get( 'call_number' ),
				'facebookUrl'     => Plindor_Shield_Settings::get( 'facebook_url' ),
				'messageTemplate' => Plindor_Shield_Settings::get( 'message' ),
				'i18n'            => array(
					'title'      => __( 'Order Restricted', 'plindor-shield' ),
					'callLabel'  => __( 'Call Us', 'plindor-shield' ),
					'fbLabel'    => __( 'Visit our Facebook Page', 'plindor-shield' ),
					'closeLabel' => __( 'Close', 'plindor-shield' ),
				),
			)
		);
	}
}
