<?php
/**
 * "Order Ip List" screen - shows tracked orders with Whitelist / Block /
 * Delete actions, per the project brief (Admin Features #4-5).
 *
 * An extra "Block Phone" action is included alongside the originally
 * specified IP actions. This follows directly from the project's own
 * clarification that a "Fake Order" is identified by IP + Billing Phone
 * together, and the approved core logic flow explicitly checks
 * "Is Phone Blocked?" as its own gate - so the admin needs a way to set
 * that block from this screen.
 *
 * @package Plindor_Shield
 * @var array  $data    {rows, total}
 * @var int    $per_page
 * @var int    $page
 * @var string $search
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$total_pages = max( 1, (int) ceil( $data['total'] / $per_page ) );
?>
<div class="wrap plindor-shield-wrap plindor-shield-orders-screen">
	<?php
	plindor_shield_admin_header( 'plindor-shield-orders' );
	plindor_shield_admin_notices();
	?>

	<div class="plindor-shield-orders-hero">
		<h1><?php esc_html_e( 'WooCommerce Order Protection Manager', 'plindor-shield' ); ?></h1>
		<p><?php esc_html_e( 'Live monitoring audit of all active incoming Orders. Use protection actions to manage IP addresses and phone numbers.', 'plindor-shield' ); ?></p>
	</div>

	<div class="plindor-shield-orders-panel">
		<div class="plindor-shield-orders-toolbar">
			<form method="get" class="plindor-shield-search-form plindor-shield-orders-search">
				<input type="hidden" name="page" value="plindor-shield-orders" />
				<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Filter order ID, customer name, IP...', 'plindor-shield' ); ?>" />
				<button type="submit" class="screen-reader-text"><?php esc_html_e( 'Search', 'plindor-shield' ); ?></button>
			</form>
			<p class="plindor-shield-orders-count"><?php
				/* translators: %s: number of tracked checkouts. */
				printf( esc_html__( 'Displaying %s tracked checkouts', 'plindor-shield' ), '<strong>' . esc_html( number_format_i18n( $data['total'] ) ) . '</strong>' );
			?></p>
		</div>

		<table class="widefat plindor-shield-table plindor-shield-orders-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Order ID', 'plindor-shield' ); ?></th>
					<th><?php esc_html_e( 'Customer Name', 'plindor-shield' ); ?></th>
					<th><?php esc_html_e( 'Order Time', 'plindor-shield' ); ?></th>
					<th><?php esc_html_e( 'Origin IP', 'plindor-shield' ); ?></th>
					<th><?php esc_html_e( 'Customer Phone', 'plindor-shield' ); ?></th>
					<th><?php esc_html_e( 'Status', 'plindor-shield' ); ?></th>
					<th><?php esc_html_e( 'Actions', 'plindor-shield' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $data['rows'] ) ) : ?>
					<tr>
						<td colspan="7" class="plindor-shield-empty"><?php esc_html_e( 'No orders tracked yet.', 'plindor-shield' ); ?></td>
					</tr>
				<?php else : ?>
					<?php foreach ( $data['rows'] as $row ) : ?>
						<?php
						$order_edit_url = function_exists( 'wc_get_order' ) ? get_edit_post_link( $row['order_id'] ) : '';
						$whitelist_url  = wp_nonce_url(
							add_query_arg(
								array(
									'action'      => 'plindor_shield_list_action',
									'action_type' => 'whitelist_ip',
									'value'       => $row['ip_address'],
									'order_id'    => $row['order_id'],
								),
								admin_url( 'admin-post.php' )
							),
							'plindor_shield_list_action'
						);
						$block_ip_url   = wp_nonce_url(
							add_query_arg(
								array(
									'action'      => 'plindor_shield_list_action',
									'action_type' => 'block_ip',
									'value'       => $row['ip_address'],
									'order_id'    => $row['order_id'],
								),
								admin_url( 'admin-post.php' )
							),
							'plindor_shield_list_action'
						);
						$block_phone_url = wp_nonce_url(
							add_query_arg(
								array(
									'action'      => 'plindor_shield_list_action',
									'action_type' => 'block_phone',
									'value'       => $row['billing_phone'],
									'order_id'    => $row['order_id'],
								),
								admin_url( 'admin-post.php' )
							),
							'plindor_shield_list_action'
						);
						$delete_url      = wp_nonce_url(
							add_query_arg(
								array(
									'action' => 'plindor_shield_delete_order_row',
									'row_id' => $row['id'],
								),
								admin_url( 'admin-post.php' )
							),
							'plindor_shield_delete_order_row'
						);
						?>
						<tr>
							<td>
								<?php if ( $order_edit_url ) : ?>
									<a href="<?php echo esc_url( $order_edit_url ); ?>">#<?php echo esc_html( $row['order_id'] ); ?></a>
								<?php else : ?>
									#<?php echo esc_html( $row['order_id'] ); ?>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( $row['customer_name'] ); ?></td>
							<td><?php echo esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $row['order_time'] ) ); ?></td>
							<td><?php echo esc_html( $row['ip_address'] ); ?></td>
							<td><?php echo esc_html( $row['billing_phone'] ); ?></td>
							<td><span class="plindor-shield-pill plindor-shield-pill--<?php echo esc_attr( $row['order_status'] ); ?>"><?php echo esc_html( $row['order_status'] ); ?></span></td>
							<td class="plindor-shield-actions plindor-shield-icon-actions">
								<a href="<?php echo esc_url( $whitelist_url ); ?>" class="plindor-shield-icon-action is-whitelist" title="<?php esc_attr_e( 'Whitelist customer IP', 'plindor-shield' ); ?>" aria-label="<?php esc_attr_e( 'Whitelist customer IP', 'plindor-shield' ); ?>"><svg viewBox="0 0 12 12" aria-hidden="true"><path d="M12 3 5.5 5.8v5.1c0 4.3 2.8 8.2 6.5 10.1 3.7-1.9 6.5-5.8 6.5-10.1V5.8L12 3Z"/><path d="m9 12 2 2 4-4"/></svg></a>
								<a href="<?php echo esc_url( $block_ip_url ); ?>" class="plindor-shield-icon-action is-block plindor-shield-confirm-block" title="<?php esc_attr_e( 'Block customer IP', 'plindor-shield' ); ?>" aria-label="<?php esc_attr_e( 'Block customer IP', 'plindor-shield' ); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8"/><path d="m6.3 6.3 11.4 11.4"/></svg></a>
								<?php if ( '' !== $row['billing_phone'] ) : ?>
									<a href="<?php echo esc_url( $block_phone_url ); ?>" class="plindor-shield-icon-action is-phone plindor-shield-confirm-block" title="<?php esc_attr_e( 'Block phone number', 'plindor-shield' ); ?>" aria-label="<?php esc_attr_e( 'Block phone number', 'plindor-shield' ); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8.2 4.5 6.3 6.4c-.7.7-.8 1.8-.3 2.7 2 4 5.2 7.2 9.2 9.2.9.5 2 .4 2.7-.3l1.9-1.9-3.1-3.1-1.8 1c-1.7-.9-3-2.2-3.9-3.9l1-1.8-3.8-3.8Z"/><path d="m15.5 5.5 4 4"/></svg></a>
								<?php else : ?>
									<span class="plindor-shield-icon-action is-disabled" title="<?php esc_attr_e( 'No phone number available', 'plindor-shield' ); ?>" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M8.2 4.5 6.3 6.4c-.7.7-.8 1.8-.3 2.7 2 4 5.2 7.2 9.2 9.2.9.5 2 .4 2.7-.3l1.9-1.9-3.1-3.1-1.8 1c-1.7-.9-3-2.2-3.9-3.9l1-1.8-3.8-3.8Z"/></svg></span>
								<?php endif; ?>
								<a href="<?php echo esc_url( $delete_url ); ?>" class="plindor-shield-icon-action is-delete plindor-shield-confirm-delete" title="<?php esc_attr_e( 'Delete tracked order', 'plindor-shield' ); ?>" aria-label="<?php esc_attr_e( 'Delete tracked order', 'plindor-shield' ); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 7h14M10 11v5M14 11v5M9 7l.7-2h4.6l.7 2M7.5 7l.6 12h7.8l.6-12"/></svg></a>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>

		<?php if ( $total_pages > 1 ) : ?>
			<div class="plindor-shield-pagination">
				<?php
					echo paginate_links( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					array(
						'base'      => add_query_arg( array( 'page' => 'plindor-shield-orders', 'paged' => '%#%' ), admin_url( 'admin.php' ) ),
						'format'    => '',
						'current'   => $page,
						'total'     => $total_pages,
						'add_args'  => '' !== $search ? array( 's' => $search ) : false,
						'prev_text' => __( '&laquo; Previous', 'plindor-shield' ),
						'next_text' => __( 'Next &raquo;', 'plindor-shield' ),
					)
				);
				?>
			</div>
		<?php endif; ?>
	</div>
</div>
