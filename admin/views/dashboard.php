<?php
/**
 * Dashboard overview screen.
 *
 * @package Plindor_Shield
 * @var array $stats
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$series       = $stats['analytics']['series'];
$max_orders   = max( 1, ...array_column( $series, 'orders' ) );
$max_activity = max( 1, ...array_merge( array_column( $series, 'checks' ), array_column( $series, 'blocked' ) ) );
$points       = array();
$point_count  = max( 1, count( $series ) - 1 );

foreach ( $series as $index => $day ) {
	$x        = 12 + ( $index * 596 / $point_count );
	$y        = 188 - ( (int) $day['orders'] / $max_orders * 150 );
	$points[] = round( $x, 2 ) . ',' . round( $y, 2 );
}

$reason_labels = array(
	'ip_blocked'      => __( 'Blocked IP', 'plindor-shield' ),
	'phone_blocked'   => __( 'Blocked phone', 'plindor-shield' ),
	'limit_reached'   => __( 'Order limit reached', 'plindor-shield' ),
	'within_limit'    => __( 'Order limit check', 'plindor-shield' ),
);
$reason_key = $stats['analytics']['top_reason']['event_reason'];
$top_reason = isset( $reason_labels[ $reason_key ] ) ? $reason_labels[ $reason_key ] : __( 'No blocked check yet', 'plindor-shield' );
?>
<div class="wrap plindor-shield-wrap plindor-shield-dashboard">
	<?php
	plindor_shield_admin_header( 'plindor_shield' );
	plindor_shield_admin_notices();
	?>

	<div class="plindor-shield-dashboard-status <?php echo esc_attr( $stats['enabled'] ? 'is-active' : 'is-inactive' ); ?>">
		<span class="dashicons <?php echo esc_attr( $stats['enabled'] ? 'dashicons-shield' : 'dashicons-warning' ); ?>"></span>
		<span><?php echo esc_html( $stats['enabled'] ? __( 'Protection engine active', 'plindor-shield' ) : __( 'Protection engine paused', 'plindor-shield' ) ); ?></span>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=plindor-shield-settings' ) ); ?>"><?php esc_html_e( 'Manage settings', 'plindor-shield' ); ?></a>
	</div>

	<div class="plindor-shield-metric-grid">
		<div class="plindor-shield-metric-card metric-blue"><span class="dashicons dashicons-cart"></span><p><?php esc_html_e( 'Total Orders', 'plindor-shield' ); ?></p><strong><?php echo esc_html( number_format_i18n( $stats['total_orders'] ) ); ?></strong><small><?php esc_html_e( 'WooCommerce purchases tracked', 'plindor-shield' ); ?></small></div>
		<div class="plindor-shield-metric-card metric-green"><span class="dashicons dashicons-shield"></span><p><?php esc_html_e( 'Protected Customers', 'plindor-shield' ); ?></p><strong><?php echo esc_html( number_format_i18n( $stats['protected_customers'] ) ); ?></strong><small><?php esc_html_e( 'Unique restricted checkout attempts', 'plindor-shield' ); ?></small></div>
		<div class="plindor-shield-metric-card metric-orange"><span class="dashicons dashicons-warning"></span><p><?php esc_html_e( 'Blocked Customers', 'plindor-shield' ); ?></p><strong><?php echo esc_html( number_format_i18n( $stats['blocked_customers'] ) ); ?></strong><small><?php esc_html_e( 'Checkout attempts stopped', 'plindor-shield' ); ?></small></div>
		<div class="plindor-shield-metric-card metric-purple"><span class="dashicons dashicons-yes"></span><p><?php esc_html_e( 'Whitelisted Customers', 'plindor-shield' ); ?></p><strong><?php echo esc_html( number_format_i18n( $stats['whitelisted'] ) ); ?></strong><small><?php esc_html_e( 'Trusted entries bypassing checks', 'plindor-shield' ); ?></small></div>
		<div class="plindor-shield-metric-card metric-red"><span class="dashicons dashicons-admin-site-alt3"></span><p><?php esc_html_e( 'Blocked IPs', 'plindor-shield' ); ?></p><strong><?php echo esc_html( number_format_i18n( $stats['blocked_ips'] ) ); ?></strong><small><?php esc_html_e( 'IP addresses on the block list', 'plindor-shield' ); ?></small></div>
		<div class="plindor-shield-metric-card metric-indigo"><span class="dashicons dashicons-phone"></span><p><?php esc_html_e( 'Blocked Phones', 'plindor-shield' ); ?></p><strong><?php echo esc_html( number_format_i18n( $stats['blocked_phones'] ) ); ?></strong><small><?php esc_html_e( 'Phone numbers on the block list', 'plindor-shield' ); ?></small></div>
		<div class="plindor-shield-metric-card metric-cyan"><span class="dashicons dashicons-fingerprint"></span><p><?php esc_html_e( 'Restriction Checks', 'plindor-shield' ); ?></p><strong><?php echo esc_html( number_format_i18n( $stats['restriction_checks'] ) ); ?></strong><small><?php esc_html_e( 'Live checkout checks completed', 'plindor-shield' ); ?></small></div>
		<div class="plindor-shield-metric-card metric-slate"><span class="dashicons dashicons-media-text"></span><p><?php esc_html_e( 'Total Logs', 'plindor-shield' ); ?></p><strong><?php echo esc_html( number_format_i18n( $stats['total_logs'] ) ); ?></strong><small><?php esc_html_e( 'Debug records retained', 'plindor-shield' ); ?></small></div>
	</div>

	<div class="plindor-shield-dashboard-panels">
		<section class="plindor-shield-insight-panel">
			<div class="plindor-shield-panel-heading">
				<div><h2><?php esc_html_e( 'Orders Tracked', 'plindor-shield' ); ?></h2><p><?php esc_html_e( 'Daily order records from the last 14 days.', 'plindor-shield' ); ?></p></div>
				<span class="plindor-shield-period"><?php esc_html_e( 'Last 14 Days', 'plindor-shield' ); ?></span>
			</div>
			<div class="plindor-shield-summary-line"><div><span><?php esc_html_e( 'Tracked Orders', 'plindor-shield' ); ?></span><strong><?php echo esc_html( number_format_i18n( $stats['total_orders'] ) ); ?></strong></div><div><span><?php esc_html_e( 'Protected Attempts', 'plindor-shield' ); ?></span><strong class="is-blue"><?php echo esc_html( number_format_i18n( $stats['blocked_customers'] ) ); ?></strong></div></div>
			<div class="plindor-shield-line-chart" role="img" aria-label="<?php esc_attr_e( 'Order activity for the last 14 days', 'plindor-shield' ); ?>">
				<svg viewBox="0 0 620 210" preserveAspectRatio="none" aria-hidden="true"><defs><linearGradient id="plindor-shield-order-fill" x1="0" x2="0" y1="0" y2="1"><stop offset="0%" stop-color="#2563eb" stop-opacity=".20"/><stop offset="100%" stop-color="#2563eb" stop-opacity="0"/></linearGradient></defs><path d="M12 188 L<?php echo esc_attr( implode( ' L', $points ) ); ?> L608 188 Z" fill="url(#plindor-shield-order-fill)"/><polyline points="<?php echo esc_attr( implode( ' ', $points ) ); ?>" fill="none" stroke="#2563eb" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
			</div>
			<div class="plindor-shield-chart-labels"><?php foreach ( $series as $day ) : ?><span><?php echo esc_html( $day['label'] ); ?></span><?php endforeach; ?></div>
		</section>

		<section class="plindor-shield-insight-panel">
			<div class="plindor-shield-panel-heading"><div><h2><?php esc_html_e( 'Blocked Attempts', 'plindor-shield' ); ?></h2><p><?php esc_html_e( 'Daily checks and stopped checkout attempts.', 'plindor-shield' ); ?></p></div><span class="plindor-shield-state"><?php echo esc_html( $stats['enabled'] ? __( 'Protection active', 'plindor-shield' ) : __( 'Protection paused', 'plindor-shield' ) ); ?></span></div>
			<div class="plindor-shield-summary-line"><div><span><?php esc_html_e( 'Blocked Attempts', 'plindor-shield' ); ?></span><strong><?php echo esc_html( number_format_i18n( $stats['blocked_customers'] ) ); ?></strong></div><div><span><?php esc_html_e( 'Primary Reason', 'plindor-shield' ); ?></span><strong class="is-danger"><?php echo esc_html( $top_reason ); ?></strong></div></div>
			<div class="plindor-shield-bar-chart" role="img" aria-label="<?php esc_attr_e( 'Restriction checks and blocked attempts for the last 14 days', 'plindor-shield' ); ?>">
				<?php foreach ( $series as $day ) : ?><div class="plindor-shield-bar-group"><div class="plindor-shield-bars"><i class="checks" style="height: <?php echo esc_attr( max( 2, round( $day['checks'] / $max_activity * 100 ) ) ); ?>%"></i><i class="blocked" style="height: <?php echo esc_attr( max( 2, round( $day['blocked'] / $max_activity * 100 ) ) ); ?>%"></i></div><span><?php echo esc_html( $day['label'] ); ?></span></div><?php endforeach; ?>
			</div>
			<div class="plindor-shield-legend"><span><i class="checks"></i><?php esc_html_e( 'Restriction Checks', 'plindor-shield' ); ?></span><span><i class="blocked"></i><?php esc_html_e( 'Blocked Attempts', 'plindor-shield' ); ?></span></div>
		</section>
	</div>
</div>
