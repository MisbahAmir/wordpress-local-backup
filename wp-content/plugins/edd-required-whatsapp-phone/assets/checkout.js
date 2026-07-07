/**
 * Injects WhatsApp description below the phone field on EDD block checkout.
 * EDD does not output the description for address fields on block checkout.
 */
(function () {
	'use strict';

	function injectDescription() {
		if ( typeof eddRwp === 'undefined' || ! eddRwp.description ) {
			return;
		}
		var wrap = document.getElementById( 'edd-card-phone-wrap' );
		if ( ! wrap ) {
			return;
		}
		var next = wrap.nextElementSibling;
		if ( next && next.classList && next.classList.contains( 'edd-rwp-description' ) ) {
			return;
		}
		var p = document.createElement( 'p' );
		p.className = 'edd-description edd-rwp-description';
		p.textContent = eddRwp.description;
		wrap.parentNode.insertBefore( p, wrap.nextSibling );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', injectDescription );
	} else {
		injectDescription();
	}

	if ( typeof jQuery !== 'undefined' ) {
		jQuery( document.body ).on( 'edd_checkout_updated', injectDescription );
	}
})();
