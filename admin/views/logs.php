<?php
/**
 * "Logs" screen - shows restriction checks logged while Debug Logging is
 * enabled in Admin Settings (section 6.4 of the brief).
 *
 * @package Plindor_Shield
 * @var array $data {rows, total}
 * @var int   $per_page
 * @var int   $page
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$total_pages = max( 1, (int) ceil( $data['total'] / $per_page ) );
$clear_url   = wp_nonce_url( admin_url( 'admin-post.php?action=plindor_shield_clear_logs' ), 'plindor_shield_clear_logs' );
?>
<div class="wrap plindor-shield-wrap">
	<?php
	plindor_shield_admin_header( 'plindor-shield-logs' );
	plindor_shield_admin_notices();
	?>

	<div class="plindor-shield-panel">
		<div class="plindor-shield-panel-toolbar">
			<h2><?php esc_html_e( 'Logs', 'plindor-shield' ); ?></h2>
			<a href="<?php echo esc_url( $clear_url ); ?>" class="button plindor-shield-confirm-delete"><?php esc_html_e( 'Clear Logs', 'plindor-shield' ); ?></a>
		</div>

		<?php if ( ! Plindor_Shield_Settings::get( 'debug_logging' ) ) : ?>
			<div class="notice notice-warning inline">
				<p>
					<?php
					echo wp_kses_post(
						sprintf(
							/* translators: %s: link to Admin Settings */
							__( 'Debug logging is currently off, so new checks will not appear here. Turn it on from %s.', 'plindor-shield' ),
							'<a href="' . esc_url( admin_url( 'admin.php?page=plindor-shield-settings' ) ) . '">' . esc_html__( 'Admin Settings', 'plindor-shield' ) . '</a>'
						)
					);
					?>
				</p>
			</div>
		<?php endif; ?>

		<table class="widefat plindor-shield-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Time', 'plindor-shield' ); ?></th>
					<th><?php esc_html_e( 'Message', 'plindor-shield' ); ?></th>
					<th><?php esc_html_e( 'Context', 'plindor-shield' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $data['rows'] ) ) : ?>
					<tr>
						<td colspan="3" class="plindor-shield-empty"><?php esc_html_e( 'No log entries yet.', 'plindor-shield' ); ?></td>
					</tr>
				<?php else : ?>
					<?php foreach ( $data['rows'] as $row ) : ?>
						<?php $context = json_decode( $row['context'], true ); ?>
						<tr>
							<td><?php echo esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $row['created_at'] ) ); ?></td>
							<td><?php echo esc_html( $row['message'] ); ?></td>
							<td>
								<?php if ( is_array( $context ) ) : ?>
									<code class="plindor-shield-context"><?php echo esc_html( wp_json_encode( $context ) ); ?></code>
								<?php endif; ?>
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
						'base'      => add_query_arg( 'paged', '%#%' ),
						'format'    => '',
						'current'   => $page,
						'total'     => $total_pages,
						'prev_text' => __( '&laquo; Previous', 'plindor-shield' ),
						'next_text' => __( 'Next &raquo;', 'plindor-shield' ),
					)
				);
				?>
			</div>
		<?php endif; ?>
	</div>
</div>
