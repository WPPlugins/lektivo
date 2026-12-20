/* global jQuery */
/**
 * Persists dismissal when the WordPress core notice dismiss control is used.
 *
 * @param {jQuery} $ jQuery instance.
 * @package
 */

( function ( $ ) {
	$( function () {
		const config = window.lektivoAutoUpdatesNotice;
		if ( ! config || ! config.ajaxUrl ) {
			return;
		}

		$( document ).on(
			'click',
			'.lektivo-auto-updates-notice .notice-dismiss',
			function () {
				$.post( config.ajaxUrl, {
					action: config.action,
					nonce: config.nonce,
				} );
			}
		);
	} );
} )( jQuery );
