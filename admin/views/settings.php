<?php
/**
 * "Admin Settings" screen - implements brief sections 6.1 through 6.6.
 *
 * @package Plindor_Shield
 * @var array $settings
 * @var array $order_statuses
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap plindor-shield-wrap">
	<?php
	plindor_shield_admin_header( 'plindor-shield-settings' );
	plindor_shield_admin_notices();
	?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="plindor-shield-panel plindor-shield-settings-form">
		<input type="hidden" name="action" value="plindor_shield_save_settings" />
		<?php wp_nonce_field( 'plindor_shield_save_settings' ); ?>

		<h2><?php esc_html_e( 'Admin Settings', 'plindor-shield' ); ?></h2>

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Enable Plindor Shield', 'plindor-shield' ); ?></th>
				<td>
					<label class="plindor-shield-toggle">
						<input type="checkbox" name="enabled" value="1" <?php checked( $settings['enabled'], 1 ); ?> />
						<span class="plindor-shield-toggle-slider"></span>
					</label>
					<p class="description"><?php esc_html_e( 'On by default after activation. Turn off to stop checking orders without losing any history.', 'plindor-shield' ); ?></p>
				</td>
			</tr>

			<tr>
				<th scope="row"><label for="plindor_shield_restrict_hours"><?php esc_html_e( 'Restriction Window (hours)', 'plindor-shield' ); ?></label></th>
				<td>
					<input type="number" min="0" step="1" id="plindor_shield_restrict_hours" name="restrict_hours" value="<?php echo esc_attr( $settings['restrict_hours'] ); ?>" class="small-text" />
					<p class="description"><?php esc_html_e( 'How many hours a customer must wait before they can order again once the allowed attempts are used up.', 'plindor-shield' ); ?></p>
				</td>
			</tr>

			<tr>
				<th scope="row"><label for="plindor_shield_allowed_attempts"><?php esc_html_e( 'Allowed Attempts', 'plindor-shield' ); ?></label></th>
				<td>
					<input type="number" min="1" step="1" id="plindor_shield_allowed_attempts" name="allowed_attempts" value="<?php echo esc_attr( $settings['allowed_attempts'] ); ?>" class="small-text" />
					<p class="description"><?php esc_html_e( 'How many orders the same IP/phone can place before the restriction kicks in. For example, set to 3 to allow 3 orders without restriction.', 'plindor-shield' ); ?></p>
				</td>
			</tr>

			<tr>
				<th scope="row"><?php esc_html_e( 'Statuses That Count As Confirmed', 'plindor-shield' ); ?></th>
				<td>
					<fieldset>
						<?php foreach ( $order_statuses as $status_key => $status_label ) : ?>
							<label class="plindor-shield-checkbox-row">
								<input type="checkbox" name="confirmed_statuses[]" value="<?php echo esc_attr( $status_key ); ?>" <?php checked( in_array( $status_key, $settings['confirmed_statuses'], true ) ); ?> />
								<?php echo esc_html( $status_label ); ?>
							</label>
						<?php endforeach; ?>
					</fieldset>
					<p class="description"><?php esc_html_e( 'Once an order reaches one of these statuses, it stops counting toward the customer\'s restriction and they can order again. "Completed" is checked by default.', 'plindor-shield' ); ?></p>
				</td>
			</tr>

			<tr>
				<th scope="row"><?php esc_html_e( 'Debug Logging', 'plindor-shield' ); ?></th>
				<td>
					<label class="plindor-shield-checkbox-row">
						<input type="checkbox" name="debug_logging" value="1" <?php checked( $settings['debug_logging'], 1 ); ?> />
						<?php esc_html_e( 'Log every restriction check to Plindor Shield -> Logs', 'plindor-shield' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'Turn this on temporarily to troubleshoot, then turn it off again - logging adds a small amount of overhead to every checkout.', 'plindor-shield' ); ?></p>
				</td>
			</tr>

			<tr>
				<th scope="row"><label for="plindor_shield_message"><?php esc_html_e( 'Customer Message', 'plindor-shield' ); ?></label></th>
				<td>
					<textarea id="plindor_shield_message" name="message" rows="3" class="large-text"><?php echo esc_textarea( $settings['message'] ); ?></textarea>
					<p class="description"><?php esc_html_e( 'Use {time_remaining} anywhere in the message - it will be replaced with how long the customer still has to wait.', 'plindor-shield' ); ?></p>
				</td>
			</tr>

			<tr>
				<th scope="row"><label for="plindor_shield_call_number"><?php esc_html_e( 'Call Button - Phone Number', 'plindor-shield' ); ?></label></th>
				<td>
					<input type="text" id="plindor_shield_call_number" name="call_number" value="<?php echo esc_attr( $settings['call_number'] ); ?>" class="regular-text" placeholder="+1 555 123 4567" />
					<p class="description"><?php esc_html_e( 'Leave blank to hide the call button on the popup.', 'plindor-shield' ); ?></p>
				</td>
			</tr>

			<tr>
				<th scope="row"><label for="plindor_shield_facebook_url"><?php esc_html_e( 'Facebook Button - Page URL', 'plindor-shield' ); ?></label></th>
				<td>
					<input type="url" id="plindor_shield_facebook_url" name="facebook_url" value="<?php echo esc_attr( $settings['facebook_url'] ); ?>" class="regular-text" placeholder="https://facebook.com/yourpage" />
					<p class="description"><?php esc_html_e( 'Leave blank to hide the Facebook button on the popup.', 'plindor-shield' ); ?></p>
				</td>
			</tr>
		</table>

		<?php submit_button( __( 'Save Settings', 'plindor-shield' ) ); ?>
	</form>
</div>
