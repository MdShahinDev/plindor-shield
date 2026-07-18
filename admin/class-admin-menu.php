<?php
/**
 * Admin menu, screens, and admin-post action handlers.
 *
 * @package Plindor_Shield
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plindor_Shield_Admin_Menu {

	const CAP = 'manage_woocommerce';

	/**
	 * Hook suffixes for every screen this plugin registers, keyed by menu
	 * slug and filled in by register_menu(). Used by enqueue_assets() to
	 * reliably detect "is this one of our screens?" instead of guessing
	 * from the hook suffix string.
	 *
	 * @var array
	 */
	protected static $screen_hooks = array();

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );

		add_action( 'admin_post_plindor_shield_save_settings', array( __CLASS__, 'handle_save_settings' ) );
		add_action( 'admin_post_plindor_shield_list_action', array( __CLASS__, 'handle_list_action' ) );
		add_action( 'admin_post_plindor_shield_delete_order_row', array( __CLASS__, 'handle_delete_order_row' ) );
		add_action( 'admin_post_plindor_shield_remove_list_row', array( __CLASS__, 'handle_remove_list_row' ) );
		add_action( 'admin_post_plindor_shield_clear_logs', array( __CLASS__, 'handle_clear_logs' ) );
		add_action( 'admin_post_plindor_shield_download_customer_data', array( __CLASS__, 'handle_download_customer_data' ) );
		add_action( 'admin_post_plindor_shield_erase_customer_data', array( __CLASS__, 'handle_erase_customer_data' ) );
	}

	/**
	 * Register the top-level menu and its submenus.
	 */
	public static function register_menu() {
		self::$screen_hooks['top'] = add_menu_page(
			__( 'Plindor Shield', 'plindor-shield' ),
			__( 'Plindor Shield', 'plindor-shield' ),
			self::CAP,
			'plindor_shield',
			array( __CLASS__, 'render_dashboard' ),
			'dashicons-shield',
			56
		);

		// NOTE: each add_submenu_page() call returns the *real* hook suffix
		// WordPress will use for that screen. We must capture these rather
		// than reconstruct them, because WordPress derives child hook
		// suffixes from sanitize_title() of the top-level menu *title*
		// ("Plindor Shield" -> "plindor-shield", hyphenated) - not from the
		// literal parent slug ("plindor_shield", underscored) used above.
		// Guessing at the string previously caused admin.css/admin.js to
		// silently fail to load on every screen except the Dashboard.
		self::$screen_hooks['dashboard'] = add_submenu_page( 'plindor_shield', __( 'Dashboard', 'plindor-shield' ), __( 'Dashboard', 'plindor-shield' ), self::CAP, 'plindor_shield', array( __CLASS__, 'render_dashboard' ) );
		self::$screen_hooks['orders']    = add_submenu_page( 'plindor_shield', __( 'Order Ip List', 'plindor-shield' ), __( 'Order Ip List', 'plindor-shield' ), self::CAP, 'plindor-shield-orders', array( __CLASS__, 'render_orders' ) );
		self::$screen_hooks['blocklist'] = add_submenu_page( 'plindor_shield', __( 'Block Ip List', 'plindor-shield' ), __( 'Block Ip List', 'plindor-shield' ), self::CAP, 'plindor-shield-blocklist', array( __CLASS__, 'render_blocklist' ) );
		self::$screen_hooks['whitelist'] = add_submenu_page( 'plindor_shield', __( 'White Ip List', 'plindor-shield' ), __( 'White Ip List', 'plindor-shield' ), self::CAP, 'plindor-shield-whitelist', array( __CLASS__, 'render_whitelist' ) );
		self::$screen_hooks['data']      = add_submenu_page( 'plindor_shield', __( 'Data Control', 'plindor-shield' ), __( 'Data Control', 'plindor-shield' ), self::CAP, 'plindor-shield-data', array( __CLASS__, 'render_data_control' ) );
		self::$screen_hooks['settings']  = add_submenu_page( 'plindor_shield', __( 'Admin Settings', 'plindor-shield' ), __( 'Admin Settings', 'plindor-shield' ), self::CAP, 'plindor-shield-settings', array( __CLASS__, 'render_settings' ) );
		self::$screen_hooks['logs']      = add_submenu_page( 'plindor_shield', __( 'Logs', 'plindor-shield' ), __( 'Logs', 'plindor-shield' ), self::CAP, 'plindor-shield-logs', array( __CLASS__, 'render_logs' ) );
		self::$screen_hooks['about']     = add_submenu_page( 'plindor_shield', __( 'About', 'plindor-shield' ), __( 'About', 'plindor-shield' ), self::CAP, 'plindor-shield-about', array( __CLASS__, 'render_about' ) );
	}

	/**
	 * Enqueue admin CSS/JS only on Plindor_Shield's own screens.
	 *
	 * @param string $hook Current admin page hook suffix.
	 */
	public static function enqueue_assets( $hook ) {
		if ( ! in_array( $hook, self::$screen_hooks, true ) ) {
			return;
		}

		wp_enqueue_style( 'plindor-shield-admin', PLINDOR_SHIELD_URL . 'assets/css/admin.css', array(), PLINDOR_SHIELD_VERSION );
		wp_enqueue_script( 'plindor-shield-admin', PLINDOR_SHIELD_URL . 'assets/js/admin.js', array( 'jquery' ), PLINDOR_SHIELD_VERSION, true );

		wp_localize_script(
			'plindor-shield-admin',
			'PlindorShieldAdmin',
			array(
				'i18n' => array(
					'confirmBlock'  => __( 'Block this IP/phone? It will not be able to place new orders until you remove it from the block list.', 'plindor-shield' ),
					'confirmDelete' => __( 'Delete this row? This cannot be undone.', 'plindor-shield' ),
					'confirmErase'  => __( 'Erase all tracked customer data and IP/phone list entries? This cannot be undone.', 'plindor-shield' ),
				),
			)
		);
	}

	/* ------------------------------------------------------------------ *
	 * Screen renderers
	 * ------------------------------------------------------------------ */

	public static function render_dashboard() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$analytics = Plindor_Shield_Database::get_dashboard_analytics( 14 );
		$stats = array(
			'enabled'             => (bool) Plindor_Shield_Settings::get( 'enabled' ),
			'total_orders'        => Plindor_Shield_Database::count_orders(),
			'protected_customers' => $analytics['protected_customers'],
			'blocked_customers'   => $analytics['total_blocked'],
			'whitelisted'         => Plindor_Shield_Database::count_list( 'whitelist' ),
			'blocked_ips'         => Plindor_Shield_Database::count_list_by_type( 'blocked', 'ip' ),
			'blocked_phones'      => Plindor_Shield_Database::count_list_by_type( 'blocked', 'phone' ),
			'restriction_checks'  => $analytics['total_checks'],
			'total_logs'          => Plindor_Shield_Database::count_logs(),
			'analytics'           => $analytics,
		);
		include PLINDOR_SHIELD_PATH . 'admin/views/dashboard.php';
	}

	public static function render_orders() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$per_page = 20;
		$page     = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$search   = isset( $_GET['s'] ) ? trim( sanitize_text_field( wp_unslash( $_GET['s'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$data = Plindor_Shield_Database::get_orders_page( $per_page, $page, $search );
		include PLINDOR_SHIELD_PATH . 'admin/views/order-ip-list.php';
	}

	public static function render_whitelist() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$rows = Plindor_Shield_Whitelist::get_all();
		include PLINDOR_SHIELD_PATH . 'admin/views/whitelist.php';
	}

	public static function render_blocklist() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$rows = Plindor_Shield_Blocklist::get_all();
		include PLINDOR_SHIELD_PATH . 'admin/views/blocklist.php';
	}

	public static function render_settings() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$settings        = Plindor_Shield_Settings::get_all();
		$order_statuses  = plindor_shield_get_order_statuses();
		include PLINDOR_SHIELD_PATH . 'admin/views/settings.php';
	}

	public static function render_data_control() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$stats = array(
			'total_orders' => Plindor_Shield_Database::count_orders(),
			'whitelisted'  => Plindor_Shield_Database::count_list( 'whitelist' ),
			'blocked'      => Plindor_Shield_Database::count_list( 'blocked' ),
		);
		include PLINDOR_SHIELD_PATH . 'admin/views/data-control.php';
	}

	public static function render_logs() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$per_page = 50;
		$page     = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$data     = Plindor_Shield_Database::get_logs_page( $per_page, $page );
		include PLINDOR_SHIELD_PATH . 'admin/views/logs.php';
	}

	public static function render_about() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		include PLINDOR_SHIELD_PATH . 'admin/views/about.php';
	}

	/* ------------------------------------------------------------------ *
	 * Action handlers (admin-post.php)
	 * ------------------------------------------------------------------ */

	/**
	 * Save the Admin Settings form.
	 */
	public static function handle_save_settings() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'plindor-shield' ) );
		}
		check_admin_referer( 'plindor_shield_save_settings' );

		Plindor_Shield_Settings::save( wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		wp_safe_redirect( admin_url( 'admin.php?page=plindor-shield-settings&updated=1' ) );
		exit;
	}

	/**
	 * Whitelist / Block an IP or phone number from the Order Ip List screen.
	 */
	public static function handle_list_action() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'plindor-shield' ) );
		}
		check_admin_referer( 'plindor_shield_list_action' );

		$action_type = isset( $_GET['action_type'] ) ? sanitize_key( $_GET['action_type'] ) : '';
		$value       = isset( $_GET['value'] ) ? sanitize_text_field( wp_unslash( $_GET['value'] ) ) : '';
		$order_id    = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;
		$note        = $order_id ? sprintf( 'manual (order #%d)', $order_id ) : 'manual';

		if ( '' !== $value ) {
			switch ( $action_type ) {
				case 'whitelist_ip':
					Plindor_Shield_Whitelist::add( 'ip', $value, $note );
					break;
				case 'block_ip':
					Plindor_Shield_Blocklist::block( 'ip', $value, $note );
					break;
				case 'block_phone':
					Plindor_Shield_Blocklist::block( 'phone', plindor_shield_normalize_phone( $value ), $note );
					break;
			}
		}

		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=plindor-shield-orders' ) );
		exit;
	}

	/**
	 * Delete a tracked order row from the Order Ip List screen.
	 */
	public static function handle_delete_order_row() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'plindor-shield' ) );
		}
		check_admin_referer( 'plindor_shield_delete_order_row' );

		$row_id = isset( $_GET['row_id'] ) ? absint( $_GET['row_id'] ) : 0;
		if ( $row_id ) {
			Plindor_Shield_Database::delete_order_row( $row_id );
		}

		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=plindor-shield-orders' ) );
		exit;
	}

	/**
	 * Remove a row from the Whitelist or Blocklist screen.
	 */
	public static function handle_remove_list_row() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'plindor-shield' ) );
		}
		check_admin_referer( 'plindor_shield_remove_list_row' );

		$row_id = isset( $_GET['row_id'] ) ? absint( $_GET['row_id'] ) : 0;
		if ( $row_id ) {
			Plindor_Shield_Database::delete_list_row( $row_id );
		}

		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=plindor-shield-whitelist' ) );
		exit;
	}

	/**
	 * Clear the debug logs table.
	 */
	public static function handle_clear_logs() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'plindor-shield' ) );
		}
		check_admin_referer( 'plindor_shield_clear_logs' );

		Plindor_Shield_Database::clear_logs();

		wp_safe_redirect( admin_url( 'admin.php?page=plindor-shield-logs&cleared=1' ) );
		exit;
	}

	/**
	 * Download tracked customer data and IP/phone list statuses as CSV.
	 */
	public static function handle_download_customer_data() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'plindor-shield' ) );
		}
		check_admin_referer( 'plindor_shield_download_customer_data' );

		$rows     = Plindor_Shield_Database::get_customer_data_export_rows();
		$filename = 'plindor-shield-customer-data-' . gmdate( 'Y-m-d-His' ) . '.csv';
		$headers  = array(
			'record_type',
			'order_id',
			'customer_name',
			'ip_address',
			'ip_list_status',
			'billing_phone',
			'phone_list_status',
			'order_status',
			'order_time',
			'list_value_type',
			'list_value',
			'list_status',
			'list_note',
			'list_created_at',
			'list_updated_at',
			'order_created_at',
			'order_updated_at',
		);

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );

		$output = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		fputcsv( $output, $headers );
		foreach ( $rows as $row ) {
			fputcsv( $output, array_map( 'strval', wp_array_slice_assoc( $row, $headers ) ) );
		}
		fclose( $output ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	/**
	 * Erase tracked customer data and whitelist/blocklist entries.
	 */
	public static function handle_erase_customer_data() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'plindor-shield' ) );
		}
		check_admin_referer( 'plindor_shield_erase_customer_data' );

		Plindor_Shield_Database::erase_customer_data();

		wp_safe_redirect( admin_url( 'admin.php?page=plindor-shield-data&data_erased=1' ) );
		exit;
	}
}
