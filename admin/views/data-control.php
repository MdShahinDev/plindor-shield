<?php
/**
 * "Data Control" screen.
 *
 * @package Plindor_Shield
 * @var array $stats
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$download_url = wp_nonce_url( admin_url( 'admin-post.php?action=plindor_shield_download_customer_data' ), 'plindor_shield_download_customer_data' );
$erase_url    = wp_nonce_url( admin_url( 'admin-post.php?action=plindor_shield_erase_customer_data' ), 'plindor_shield_erase_customer_data' );
?>
<div class="wrap plindor-shield-wrap">
	<?php
	plindor_shield_admin_header( 'plindor-shield-data' );
	plindor_shield_admin_notices();
	?>

	<div class="plindor-shield-panel">
		<h2><?php esc_html_e( 'Data Control', 'plindor-shield' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Download or erase the customer order records and IP/phone whitelist or blocklist data stored by Plindor Shield.', 'plindor-shield' ); ?></p>

		<div class="plindor-shield-cards plindor-shield-data-stats">
			<div class="plindor-shield-card">
				<span class="plindor-shield-card-label"><?php esc_html_e( 'Tracked Orders', 'plindor-shield' ); ?></span>
				<span class="plindor-shield-card-value"><?php echo esc_html( number_format_i18n( $stats['total_orders'] ) ); ?></span>
			</div>
			<div class="plindor-shield-card">
				<span class="plindor-shield-card-label"><?php esc_html_e( 'Whitelisted', 'plindor-shield' ); ?></span>
				<span class="plindor-shield-card-value"><?php echo esc_html( number_format_i18n( $stats['whitelisted'] ) ); ?></span>
			</div>
			<div class="plindor-shield-card">
				<span class="plindor-shield-card-label"><?php esc_html_e( 'Blocked', 'plindor-shield' ); ?></span>
				<span class="plindor-shield-card-value"><?php echo esc_html( number_format_i18n( $stats['blocked'] ) ); ?></span>
			</div>
		</div>

		<div class="plindor-shield-data-actions">
			<a href="<?php echo esc_url( $download_url ); ?>" class="button button-primary plindor-shield-data-button">
				<?php esc_html_e( 'Download the customer data', 'plindor-shield' ); ?>
			</a>
			<a href="<?php echo esc_url( $erase_url ); ?>" class="button plindor-shield-action-button plindor-shield-action-button--block plindor-shield-confirm-erase plindor-shield-data-button">
				<?php esc_html_e( 'Erase the Data', 'plindor-shield' ); ?>
			</a>
		</div>
	</div>
</div>
