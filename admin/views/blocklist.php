<?php
/**
 * "Block Ip List" screen.
 *
 * Per Question 7 (Block List Logic): a manual block stays in effect
 * until the admin removes it here - there is no automatic expiry or
 * auto-unblocking on order completion.
 *
 * @package Plindor_Shield
 * @var array $rows
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap plindor-shield-wrap">
	<?php
	plindor_shield_admin_header( 'plindor-shield-blocklist' );
	plindor_shield_admin_notices();
	?>
	<!-- New Added -->
		<div class="plindor-shield-orders-hero">
		<h1><?php esc_html_e( 'WooCommerce Order Protection Manager', 'plindor-shield' ); ?></h1>
		<p><?php esc_html_e( 'These IP addresses and phone numbers cannot place any new orders. A block stays in place until you remove it below - it is never lifted automatically, even if an order is later completed.', 'plindor-shield' ); ?></p>
		</div>
	<div class="plindor-shield-panel">
		<table class="widefat plindor-shield-table plindor-shield-orders-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Type', 'plindor-shield' ); ?></th>
					<th><?php esc_html_e( 'Value', 'plindor-shield' ); ?></th>
					<th><?php esc_html_e( 'Order Id', 'plindor-shield' ); ?></th>
					<th><?php esc_html_e( 'Name', 'plindor-shield' ); ?></th>
					<th><?php esc_html_e( 'Order Time', 'plindor-shield' ); ?></th>
					<th><?php esc_html_e( 'Ip Address', 'plindor-shield' ); ?></th>
					<th><?php esc_html_e( 'Billing Phone', 'plindor-shield' ); ?></th>
					<th><?php esc_html_e( 'Status', 'plindor-shield' ); ?></th>
					<th><?php esc_html_e( 'Actions', 'plindor-shield' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $rows ) ) : ?>
					<tr>
						<td colspan="9" class="plindor-shield-empty"><?php esc_html_e( 'No blocked IPs or phone numbers yet.', 'plindor-shield' ); ?></td>
					</tr>
				<?php else : ?>
					<?php foreach ( $rows as $row ) : ?>
						<?php
						$order_edit_url = ! empty( $row['order_id'] ) && function_exists( 'wc_get_order' ) ? get_edit_post_link( $row['order_id'] ) : '';
						$remove_url = wp_nonce_url(
							add_query_arg(
								array(
									'action' => 'plindor_shield_remove_list_row',
									'row_id' => $row['list_id'],
								),
								admin_url( 'admin-post.php' )
							),
							'plindor_shield_remove_list_row'
						);
						?>
						<tr>
							<td><span class="plindor-shield-pill plindor-shield-pill--<?php echo esc_attr( $row['value_type'] ); ?>"><?php echo esc_html( strtoupper( $row['value_type'] ) ); ?></span></td>
							<td><?php echo esc_html( $row['value'] ); ?></td>
							<td>
								<?php if ( ! empty( $row['order_id'] ) && $order_edit_url ) : ?>
									<a href="<?php echo esc_url( $order_edit_url ); ?>">#<?php echo esc_html( $row['order_id'] ); ?></a>
								<?php elseif ( ! empty( $row['order_id'] ) ) : ?>
									#<?php echo esc_html( $row['order_id'] ); ?>
								<?php else : ?>
									-
								<?php endif; ?>
							</td>
							<td><?php echo ! empty( $row['customer_name'] ) ? esc_html( $row['customer_name'] ) : '-'; ?></td>
							<td><?php echo ! empty( $row['order_time'] ) ? esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $row['order_time'] ) ) : '-'; ?></td>
							<td><?php echo ! empty( $row['ip_address'] ) ? esc_html( $row['ip_address'] ) : '-'; ?></td>
							<td><?php echo ! empty( $row['billing_phone'] ) ? esc_html( $row['billing_phone'] ) : '-'; ?></td>
							<td>
								<?php if ( ! empty( $row['order_status'] ) ) : ?>
									<span class="plindor-shield-pill plindor-shield-pill--<?php echo esc_attr( $row['order_status'] ); ?>"><?php echo esc_html( $row['order_status'] ); ?></span>
								<?php else : ?>
									-
								<?php endif; ?>
							</td>
							<td class="plindor-shield-actions">
								<a href="<?php echo esc_url( $remove_url ); ?>" class="button button-small plindor-shield-action-button plindor-shield-action-button--delete plindor-shield-confirm-delete"><?php esc_html_e( 'Remove', 'plindor-shield' ); ?></a>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</div>
