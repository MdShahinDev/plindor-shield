<?php
/**
 * Plugin Name:        Plindor Shield for WooCommerce
 * Plugin URI:         http://getordershield.vercel.app/
 * Description:        Detects and restricts fake / duplicate WooCommerce orders by IP address and billing phone number. Works with  WooCommerce checkout, CartFlows and custom order forms.
 * Version:            1.0.0
 * Requires at least:  5.8
 * Requires PHP:       7.4
 * Requires Plugins:   woocommerce
 * Author:             Md Shahin
 * Author URI:         https://shahinme.vercel.app/
 * License:            GPL v2 or later
 * License URI:        https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:        plindor-shield
 * Domain Path:        /languages
 *
 * WC requires at least: 4.0
 * WC tested up to:       9.4
 *
 * @package Plindor_Shield
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Declare WooCommerce HPOS compatibility.
 */
add_action( 'before_woocommerce_init', function () {

    if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {

        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'custom_order_tables',
            __FILE__,
            true
        );

    }

} );

/**
 * Core plugin constants.
 */
define( 'PLINDOR_SHIELD_VERSION', '1.1.0' );
define( 'PLINDOR_SHIELD_FILE', __FILE__ );
define( 'PLINDOR_SHIELD_PATH', plugin_dir_path( __FILE__ ) );
define( 'PLINDOR_SHIELD_URL', plugin_dir_url( __FILE__ ) );
define( 'PLINDOR_SHIELD_BASENAME', plugin_basename( __FILE__ ) );
define( 'PLINDOR_SHIELD_DB_VERSION', '1.1.0' );

/**
 * Composer-free autoload of plugin classes.
 *
 * The plugin intentionally avoids a build step / Composer dependency so it
 * stays as light as possible. Every class file follows the
 * WordPress "class-{name}.php" naming convention and is required directly
 * by Plindor_Shield_Loader.
 */
require_once PLINDOR_SHIELD_PATH . 'includes/helpers.php';
require_once PLINDOR_SHIELD_PATH . 'includes/class-loader.php';

/**
 * Check WooCommerce is active and new enough before booting anything that
 * touches WooCommerce classes/hooks. This protects sites where the
 * "Requires Plugins" header (WP 6.5+) is not yet enforced, or where
 * WooCommerce is deactivated after Plindor_Shield was already running.
 *
 * @return bool
 */
function plindor_shield_meets_requirements() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return false;
	}
	return true;
}

/**
 * Show an admin notice when WooCommerce is missing/inactive.
 */
function plindor_shield_missing_wc_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	?>
	<div class="notice notice-error">
		<p>
			<?php
			echo wp_kses(
				sprintf(
					/* translators: %s: WooCommerce plugin name */
					__( 'Plindor Shield requires %s to be installed and active. Plindor Shield has been deactivated.', 'plindor-shield' ),
					'<strong>WooCommerce</strong>'
				),
				array( 'strong' => array() )
			);
			?>
		</p>
	</div>
	<?php
}

/**
 * Bootstrap the plugin once all plugins are loaded.
 */
function plindor_shield_init() {
	if ( ! plindor_shield_meets_requirements() ) {
		add_action( 'admin_notices', 'plindor_shield_missing_wc_notice' );

		// Safety: if WooCommerce was deactivated after Plindor_Shield was
		// already running, deactivate Plindor_Shield too instead of fataling.
		if ( is_admin() && current_user_can( 'activate_plugins' ) ) {
			deactivate_plugins( PLINDOR_SHIELD_BASENAME );
			unset( $_GET['activate'] );
		}
		return;
	}

	Plindor_Shield_Loader::instance()->run();
}
add_action( 'plugins_loaded', 'plindor_shield_init', 20 );

/**
 * Activation hook: create/upgrade the database table(s) and seed defaults.
 * Tables are created on every activation so re-activating after a
 * deactivation re-uses the existing data.
 */
function plindor_shield_activate() {
	require_once PLINDOR_SHIELD_PATH . 'includes/class-database.php';
	require_once PLINDOR_SHIELD_PATH . 'includes/class-settings.php';
	require_once PLINDOR_SHIELD_PATH . 'includes/class-installer.php';
	Plindor_Shield_Installer::activate();
}
register_activation_hook( __FILE__, 'plindor_shield_activate' );

/**
 * Deactivation hook. Deliberately does nothing destructive: data, settings
 * and database tables are preserved so the plugin can be safely
 * reactivated without losing history.
 */
function plindor_shield_deactivate() {
	// Intentionally left blank - see class-uninstaller.php / uninstall.php
	// for the data-retention policy explanation.
}
register_deactivation_hook( __FILE__, 'plindor_shield_deactivate' );
