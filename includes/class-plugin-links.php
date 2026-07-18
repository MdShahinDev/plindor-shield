<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plindor_Shield_Plugin_Links {

	public static function init() {
		add_filter(
			'plugin_action_links_' . plugin_basename( PLINDOR_SHIELD_FILE ),
			array( __CLASS__, 'settings_link' )
		);

		add_filter(
			'plugin_row_meta',
			array( __CLASS__, 'plugin_row_meta' ),
			10,
			2
		);
	}

	public static function settings_link( $links ) {

		$settings = sprintf(
			'<a href="%s">%s</a>',
			admin_url( 'admin.php?page=plindor-shield-settings' ),
			__( 'Settings', 'plindor-shield' )
		);

		array_unshift( $links, $settings );

		return $links;
	}

	public static function plugin_row_meta( $links, $file ) {

		if ( plugin_basename( PLINDOR_SHIELD_FILE ) !== $file ) {
			return $links;
		}

		$links[] = sprintf(
			'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
			'https://getordershield.vercel.app/docs',
			__( 'Docs & FAQs', 'plindor-shield' )
		);
        $links[] = sprintf(
		'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
		'https://www.youtube.com/@mshahinme',
		__( 'Video Tutorials', 'plindor-shield' )
	);

		return $links;
	}
}