/* global WPSPEmailUnlock */
( function ( WPSPEmailUnlock ) {
	'use strict';

	if ( ! WPSPEmailUnlock ) {
		return;
	}

	const STORE_KEY = 'emailUnlockTokens';

	const readTokens = () => {
		try {
			const parsed = JSON.parse( window.localStorage.getItem( STORE_KEY ) || '{}' );
			return parsed && 'object' === typeof parsed ? parsed : {};
		} catch ( error ) {
			return {};
		}
	};

	const writeTokens = ( tokens ) => {
		try {
			window.localStorage.setItem( STORE_KEY, JSON.stringify( tokens ) );
		} catch ( error ) {
			// Storage is unavailable, so the visitor will simply be asked again next time.
		}
	};

	// Locked content arrives as HTML set with innerHTML, and a browser never runs scripts that way. Each one is
	// replaced by a fresh copy so it runs, exactly as it would have on the page itself.
	const runScripts = ( root ) => {
		root.querySelectorAll( 'script' ).forEach( ( old ) => {
			const fresh = document.createElement( 'script' );
			Array.prototype.forEach.call( old.attributes, ( attr ) => fresh.setAttribute( attr.name, attr.value ) );
			fresh.text = old.text;
			old.parentNode.replaceChild( fresh, old );
		} );
	};

	const request = ( data ) => fetch( WPSPEmailUnlock.ajaxUrl, {
		method: 'POST',
		headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
		body: new URLSearchParams( data ),
	} ).then( ( res ) => res.json() );

	const showContent = ( wrap, html ) => {
		wrap.classList.remove( 'is-checking' );
		wrap.classList.add( 'is-unlocked' );
		wrap.removeAttribute( 'data-wpsp-email-unlock' );
		wrap.innerHTML = html;
		runScripts( wrap );
	};

	const initLocker = ( wrap ) => {
		const postId = wrap.dataset.post;
		const key = wrap.dataset.key;
		const id = postId + ':' + key;
		const form = wrap.querySelector( '.wpsp-email-unlock__form' );
		const response = wrap.querySelector( '.wpsp-email-unlock__response' );
		const button = wrap.querySelector( '.wpsp-email-unlock__button' );

		const setMessage = ( text ) => {
			response.textContent = text;
			response.hidden = false;
		};

		const tokens = readTokens();
		if ( tokens[ id ] ) {
			wrap.classList.add( 'is-checking' );
			request( { action: 'wpsp_email_unlock_reveal', post_id: postId, key: key, token: tokens[ id ] } )
				.then( ( res ) => {
					if ( res && res.success ) {
						showContent( wrap, res.data.html );
						return;
					}
					delete tokens[ id ];
					writeTokens( tokens );
					wrap.classList.remove( 'is-checking' );
				} )
				.catch( () => wrap.classList.remove( 'is-checking' ) );
		}

		form.addEventListener( 'submit', ( event ) => {
			event.preventDefault();

			const emailField = form.elements.email;
			const consent = form.elements.consent;

			if ( ! emailField.value.trim() || ! emailField.validity.valid ) {
				setMessage( WPSPEmailUnlock.i18n.invalidEmail );
				return;
			}
			// Only a required box blocks the form; an optional one may stay empty.
			if ( consent && consent.required && ! consent.checked ) {
				setMessage( WPSPEmailUnlock.i18n.consentRequired );
				return;
			}

			button.disabled = true;

			const requestOptin = () => request( {
				action: 'wpsp_email_unlock_optin',
				nonce: WPSPEmailUnlock.nonce,
				post_id: postId,
				key: key,
				email: emailField.value.trim(),
				wpsp_eu_hp: form.elements.wpsp_eu_hp ? form.elements.wpsp_eu_hp.value : '',
				consent: consent && consent.checked ? '1' : '',
			} );

			// The nonce printed in the page can stop matching the request (cached page, login change, tab left
			// open): fetch a fresh one with the same cookies and send the opt-in once more.
			requestOptin()
				.then( ( res ) => {
					if ( res && ! res.success && res.data && 'bad_nonce' === res.data.code ) {
						return request( { action: 'wpsp_email_unlock_nonce' } ).then( ( nonceRes ) => {
							if ( nonceRes && nonceRes.success && nonceRes.data && nonceRes.data.nonce ) {
								WPSPEmailUnlock.nonce = nonceRes.data.nonce;
								return requestOptin();
							}
							return res;
						} );
					}
					return res;
				} )
				.then( ( res ) => {
					if ( res && res.success ) {
						const stored = readTokens();
						stored[ id ] = res.data.token;
						writeTokens( stored );
						showContent( wrap, res.data.html );
						return;
					}
					setMessage( res && res.data && res.data.message ? res.data.message : WPSPEmailUnlock.i18n.genericError );
					button.disabled = false;
				} )
				.catch( () => {
					setMessage( WPSPEmailUnlock.i18n.genericError );
					button.disabled = false;
				} );
		} );
	};

	const start = () => {
		document.querySelectorAll( '[data-wpsp-email-unlock]' ).forEach( initLocker );
	};

	// The script can run after DOMContentLoaded has already fired (optimisation plugins load scripts late);
	// waiting for an event that has passed would leave every locker without its handlers.
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}

} )( window.WPSPEmailUnlock || null );
