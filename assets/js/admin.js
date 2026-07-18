/**
 * PlindorShield - Admin scripts.
 *
 * Deliberately tiny: just confirmation prompts on destructive actions.
 * No external libraries are loaded in wp-admin, keeping the plugin light.
 */
( function ( $ ) {
	'use strict';

	$( function () {
		var i18n = ( window.PlindorShieldAdmin && window.PlindorShieldAdmin.i18n ) || {};

		$( document ).on( 'click', '.plindor-shield-confirm-block', function ( e ) {
			var message = i18n.confirmBlock || 'Block this IP/phone?';
			if ( ! window.confirm( message ) ) { // eslint-disable-line no-alert
				e.preventDefault();
			}
		} );

		$( document ).on( 'click', '.plindor-shield-confirm-delete', function ( e ) {
			var message = i18n.confirmDelete || 'Delete this row? This cannot be undone.';
			if ( ! window.confirm( message ) ) { // eslint-disable-line no-alert
				e.preventDefault();
			}
		} );

		$( document ).on( 'click', '.plindor-shield-confirm-erase', function ( e ) {
			var message = i18n.confirmErase || 'Erase all tracked customer data? This cannot be undone.';
			if ( ! window.confirm( message ) ) { // eslint-disable-line no-alert
				e.preventDefault();
			}
		} );
	} );
} )( jQuery );
