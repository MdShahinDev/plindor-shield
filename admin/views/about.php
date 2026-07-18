<?php
/**
 * "About" screen - author information (brief section 6.7).
 *
 * @package Plindor_Shield
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap plindor-shield-wrap">
	<?php
	plindor_shield_admin_header( 'plindor-shield-about' );
	plindor_shield_admin_notices();
	?>

	<div class="plindor-shield-panel plindor-shield-about">
		<h2><?php esc_html_e( 'About Plindor Shield', 'plindor-shield' ); ?></h2>
		<p><?php esc_html_e( 'Plindor Shield detects and restricts fake or duplicate orders by IP address and billing phone number, working across WooCommerce checkout', 'plindor-shield' ); ?></p>

		<table class="form-table about-form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Version', 'plindor-shield' ); ?></th>
				<td><?php echo esc_html( PLINDOR_SHIELD_VERSION ); ?></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Author', 'plindor-shield' ); ?></th>
				<td>Md Shahin</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Author Email', 'plindor-shield' ); ?></th>
				<td><a href="mailto:hello.shahinofficial@gmail.com" target="_blank" rel="noopener noreferrer">hello.shahinofficial@gmail.com</a></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Author URL', 'plindor-shield' ); ?></th>
				<td><a href="https://shahinme.vercel.app/" target="_blank" rel="noopener noreferrer">https://shahinme.vercel.app</a></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'License', 'plindor-shield' ); ?></th>
				<td>GPL v2 or later</td>
			</tr>
		</table>

		<h3><?php esc_html_e( 'Support', 'plindor-shield' ); ?></h3>
		<p><?php esc_html_e( 'Found a bug or have a feature request? Please reach out via the author URL above.', 'plindor-shield' ); ?></p>
	</div>
</div>
