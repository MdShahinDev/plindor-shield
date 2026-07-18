/**
 * PlindorShield - Frontend script.
 *
 * Classic checkout renders PlindorShield's validation error as a normal
 * WooCommerce notice tagged with data-plindor_shield="1". Checkout Block uses
 * the WooCommerce Store API instead, so this script also watches Store API
 * checkout responses for the plindor_shield_blocked error code and replaces
 * the block notice with the same SweetAlert2 popup.
 */
( function ( $ ) {
	'use strict';

	var lastPlindorShieldMessage = '';

	function getSettings() {
		return window.PlindorShieldSettings || {};
	}

	function showPlindorShieldPopup( message ) {
		message = $.trim( message || '' );
		if ( ! message ) {
			return;
		}

		lastPlindorShieldMessage = message;

		if ( typeof window.Swal === 'undefined' ) {
			return; // SweetAlert2 failed to load - the plain notice text is still visible.
		}

		var settings    = getSettings();
		var i18n        = settings.i18n || {};
		var callNumber  = settings.callNumber || '';
		var facebookUrl = settings.facebookUrl || '';

		window.Swal.fire( {
			icon: 'warning',
			title: i18n.title || 'Order Restricted',
			text: message,
			showCloseButton: true,
			showConfirmButton: !! callNumber,
			confirmButtonText: i18n.callLabel || 'Call Us',
			showDenyButton: !! facebookUrl,
			denyButtonText: i18n.fbLabel || 'Visit our Facebook Page',
			customClass: {
				popup: 'plindor-shield-popup',
				confirmButton: 'plindor-shield-call-btn',
				denyButton: 'plindor-shield-fb-btn',
				closeButton: 'plindor-shield-close-btn'
			}
		} ).then( function ( result ) {
			if ( result.isConfirmed && callNumber ) {
				window.location.href = 'tel:' + callNumber.replace( /\s+/g, '' );
			} else if ( result.isDenied && facebookUrl ) {
				window.open( facebookUrl, '_blank', 'noopener' );
			}
		} );
	}

	function getPlindorShieldErrorMessage( data ) {
		var i;

		if ( ! data || typeof data !== 'object' ) {
			return '';
		}

		if ( data.code === 'plindor_shield_blocked' && data.message ) {
			return data.message;
		}

		if ( Array.isArray( data.errors ) ) {
			for ( i = 0; i < data.errors.length; i++ ) {
				if ( data.errors[ i ].code === 'plindor_shield_blocked' && data.errors[ i ].message ) {
					return data.errors[ i ].message;
				}
			}
		}

		return '';
	}

	function isPlindorShieldMessage( message ) {
		var settings = getSettings();
		var template = $.trim( settings.messageTemplate || '' );
		var text     = $.trim( message || '' );
		var parts;
		var before;
		var after;

		if ( ! text || ! template ) {
			return false;
		}

		if ( text === template ) {
			return true;
		}

		parts  = template.split( '{time_remaining}' );
		before = $.trim( parts[0] || '' );
		after  = $.trim( parts.slice( 1 ).join( '{time_remaining}' ) || '' );

		if ( before && text.indexOf( before ) !== 0 ) {
			return false;
		}

		if ( after && text.lastIndexOf( after ) !== text.length - after.length ) {
			return false;
		}

		return !! ( before || after );
	}

	function findPlindorShieldClassicNotice() {
		var $markedNotice = $( '.woocommerce-error li[data-plindor_shield]' ).first();
		var $matchedNotice = $();

		if ( $markedNotice.length ) {
			return $markedNotice;
		}

		$( '.woocommerce-error li' ).each( function () {
			var $notice = $( this );

			if ( isPlindorShieldMessage( $notice.text() ) ) {
				$matchedNotice = $notice;
				return false;
			}
		} );

		return $matchedNotice;
	}

	function maybeRemovePlindorShieldNotice() {
		$( '.wc-block-components-notice-banner.is-error, .woocommerce-error' ).each( function () {
			var $notice = $( this );
			var noticeText = $.trim( $notice.text() );
			var isPlindorShieldNotice = isPlindorShieldMessage( noticeText );

			if (
				( lastPlindorShieldMessage && noticeText.indexOf( lastPlindorShieldMessage ) !== -1 ) ||
				isPlindorShieldNotice
			) {
				if ( isPlindorShieldNotice && ! lastPlindorShieldMessage ) {
					showPlindorShieldPopup( noticeText );
				}

				$notice.remove();
			}
		} );

		removeEmptyWooCommerceNoticeGroups();
	}

	function removeEmptyWooCommerceNoticeGroups() {
		$( '.woocommerce-NoticeGroup, .woocommerce-notices-wrapper' ).each( function () {
			var $group = $( this );

			$group.find( '.woocommerce-error, .woocommerce-message, .woocommerce-info' ).each( function () {
				var $noticeList = $( this );

				if ( ! $.trim( $noticeList.text() ) && ! $noticeList.children().length ) {
					$noticeList.remove();
				}
			} );

			if ( ! $.trim( $group.text() ) && ! $group.find( '.woocommerce-error, .woocommerce-message, .woocommerce-info' ).length ) {
				$group.remove();
			}
		} );
	}

	function watchBlockCheckoutNotices() {
		if ( typeof window.MutationObserver === 'undefined' || ! document.body ) {
			return;
		}

		var observer = new window.MutationObserver( maybeRemovePlindorShieldNotice );
		observer.observe( document.body, {
			childList: true,
			subtree: true
		} );
	}

	function watchStoreApiCheckout() {
		var originalFetch = window.fetch;

		if ( typeof originalFetch !== 'function' ) {
			return;
		}

		window.fetch = function () {
			var fetchArgs = arguments;

			return originalFetch.apply( this, fetchArgs ).then( function ( response ) {
				var url = response && response.url ? response.url : getFetchRequestUrl( fetchArgs[0] );

				if ( url.indexOf( '/wc/store/' ) === -1 || url.indexOf( '/checkout' ) === -1 ) {
					return response;
				}

				response.clone().json().then( function ( data ) {
					var message = getPlindorShieldErrorMessage( data );

					if ( message ) {
						showPlindorShieldPopup( message );
						window.setTimeout( maybeRemovePlindorShieldNotice, 0 );
						window.setTimeout( maybeRemovePlindorShieldNotice, 100 );
					}
				} ).catch( function () {} );

				return response;
			} );
		};
	}

	function getFetchRequestUrl( request ) {
		if ( typeof request === 'string' ) {
			return request;
		}

		if ( request && request.url ) {
			return request.url;
		}

		return '';
	}

	$( document.body ).on( 'checkout_error', function () {
		var $notice = findPlindorShieldClassicNotice();
		if ( ! $notice.length ) {
			return;
		}

		var message = $.trim( $notice.text() );
		$notice.remove();

		showPlindorShieldPopup( message );
		maybeRemovePlindorShieldNotice();
	} );

	$( watchBlockCheckoutNotices );
	watchStoreApiCheckout();
} )( jQuery );
