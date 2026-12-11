/**
 * WPSP Email Unlock — settings page script.
 *
 * Starts the WordPress color pickers and scrolls a freshly saved notice into view.
 *
 * @package WPSPEmailUnlock
 */

( function () {
	'use strict';

	// The color fields use WordPress's own Iris-based picker instead of the browser's native one, whose UI varies by OS.
	const initColorPickers = () => {
		if ( ! window.jQuery || ! window.jQuery.fn.wpColorPicker ) {
			return;
		}
		window.jQuery( '.wpsp-email-unlock-settings-panel__color-field' ).wpColorPicker();
	};

	// On a long tab a notice rendered at the very top can go unnoticed when the browser
	// restores the scroll position the admin had when they submitted the form.
	const scrollNoticeIntoView = () => {
		const notice = document.querySelector( '#wpbody-content .notice' );
		if ( notice ) {
			notice.scrollIntoView( { behavior: 'smooth', block: 'start' } );
		}
	};

	document.addEventListener( 'DOMContentLoaded', () => {
		initColorPickers();
		scrollNoticeIntoView();
	} );

} )();
