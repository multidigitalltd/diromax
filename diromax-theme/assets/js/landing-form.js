/**
 * Diromax landing page: sends the check form, and keeps focus inside its sheet.
 *
 * diromax-landing.js (served as delivered) runs the sheet, the steps and the
 * validation, and calls window.DiromaxLanding.send( form ) on a valid step 3
 * (handoff-landing/docs/FORM.md §4). This file defines send(): a fresh nonce
 * from admin-ajax.php, made for whoever sends the form (a full-page cache
 * never serves a stale one), then the form with fetch. While it is on its way the button rests; when it fails, a line above
 * the buttons says why, with the phone where calling helps, and what was
 * typed stays.
 *
 * It also adds what the approved page left out and nobody sees (WORDPRESS.md
 * §10): while the sheet is open the rest of the page is inert and focus stays
 * in it; on close, focus goes back to the button that opened it; on the
 * thank-you panel, focus moves to its heading so a screen reader reads it.
 *
 * Expects window.dxLanding = { submit, nonce, error, phone, tel }.
 */
( function () {
	'use strict';

	var root = document.documentElement;
	var cfg = window.dxLanding;
	var api = window.DiromaxLanding || {};

	window.DiromaxLanding = api;

	/*
	 * 1. Sending.
	 */
	if ( cfg && window.fetch && window.FormData ) {
		var nonceRequest = null;

		/**
		 * A fresh nonce, fetched once per page; the printed one if that fails.
		 *
		 * @return {Promise<string>}
		 */
		var getNonce = function () {
			if ( ! nonceRequest ) {
				nonceRequest = fetch( cfg.nonce, { credentials: 'same-origin' } )
					.then( function ( res ) {
						return res.ok ? res.json() : {};
					} )
					.then( function ( data ) {
						return ( data && data.nonce ) || '';
					} )
					.catch( function () {
						return '';
					} );
			}
			return nonceRequest;
		};

		/**
		 * Show the error line, or hide it. A message that ends "call us:"
		 * gets the phone number as a link.
		 *
		 * @param {HTMLFormElement} form    The check form.
		 * @param {string}          message Text; empty hides the line.
		 */
		var setError = function ( form, message ) {
			var line = form.querySelector( '[data-dx-form-error]' );
			if ( ! line ) {
				return;
			}
			line.textContent = '';
			// Shown first and filled after, so the alert is announced.
			line.hidden = ! message;
			if ( ! message ) {
				return;
			}
			line.appendChild( document.createTextNode( message ) );
			if ( message.slice( -1 ) !== ':' ) {
				return;
			}
			line.appendChild( document.createTextNode( ' ' ) );
			var link = document.createElement( 'a' );
			link.href = cfg.tel;
			link.textContent = cfg.phone;
			line.appendChild( link );
		};

		api.send = function ( form ) {
			var button = form.querySelector( '.lp-send' );

			setError( form, '' );
			if ( button ) {
				button.disabled = true;
			}

			return getNonce()
				.then( function ( nonce ) {
					var data = new FormData( form );
					var has = data.getAll( 'has' );

					if ( nonce ) {
						data.set( 'nonce', nonce );
					}
					// Several boxes share the name "has"; PHP keeps them all only as has[].
					data.delete( 'has' );
					has.forEach( function ( value ) {
						data.append( 'has[]', value );
					} );

					return fetch( cfg.submit, {
						method: 'POST',
						body: data,
						credentials: 'same-origin',
						headers: { Accept: 'application/json' },
					} );
				} )
				.then( function ( res ) {
					return res
						.json()
						.catch( function () {
							return null;
						} )
						.then( function ( body ) {
							if ( ! res.ok || ! body || ! body.success ) {
								throw new Error( ( body && body.data && body.data.message ) || '' );
							}
						} );
				} )
				.then(
					function () {
						if ( button ) {
							button.disabled = false;
						}
					},
					function ( err ) {
						if ( button ) {
							button.disabled = false;
						}
						setError( form, ( err && err.message ) || cfg.error );
						if ( window.turnstile && window.turnstile.reset ) {
							try {
								window.turnstile.reset();
							} catch ( e ) {}
						}
						throw err;
					}
				);
		};
	}

	/*
	 * 2. Where the lead came from (standard 15.2.2): the utm_* of the page,
	 * kept for the session, and the site that sent the visitor (host only).
	 */
	( function source() {
		var utm = '';
		var ref = '';
		try {
			var params = new URLSearchParams( window.location.search );
			var parts = [ 'utm_source', 'utm_medium', 'utm_campaign' ].map( function ( key ) {
				return ( params.get( key ) || '' ).slice( 0, 60 );
			} );
			if ( parts.join( '' ) ) {
				utm = parts.join( ' / ' );
				window.sessionStorage.setItem( 'dx_utm', utm );
			} else {
				utm = window.sessionStorage.getItem( 'dx_utm' ) || '';
			}
			ref = document.referrer ? new URL( document.referrer ).hostname : '';
			ref = ref === window.location.hostname ? '' : ref;
		} catch ( err ) {
			utm = '';
		}
		Array.prototype.forEach.call( document.querySelectorAll( '[data-dx-utm]' ), function ( field ) {
			field.value = utm;
		} );
		Array.prototype.forEach.call( document.querySelectorAll( '[data-dx-ref]' ), function ( field ) {
			field.value = ref;
		} );
	}() );

	/*
	 * 3. Focus while the sheet is open.
	 */
	( function sheetFocus() {
		var sheet = document.getElementById( 'check' );
		var panel = sheet ? sheet.querySelector( '.l2-panel' ) : null;
		var opener = null;
		var wasOpen = false;

		if ( ! sheet || ! panel || ! window.MutationObserver ) {
			return;
		}

		function behind() {
			var wrap = sheet.parentNode;
			return Array.prototype.filter.call( wrap.children, function ( el ) {
				return el !== sheet;
			} ).concat( Array.prototype.slice.call( document.querySelectorAll( 'body > .dx-skip' ) ) );
		}

		function sync() {
			var open = root.classList.contains( 'lp-open' );

			if ( open === wasOpen ) {
				return;
			}
			wasOpen = open;

			if ( open ) {
				// Still the button (or address bar) that opened it: the script moves focus 80ms later.
				opener = document.activeElement !== document.body ? document.activeElement : null;
			}

			behind().forEach( function ( el ) {
				el.inert = open;
			} );

			if ( ! open && opener && opener.focus && document.contains( opener ) ) {
				opener.focus( { preventScroll: true } );
				opener = null;
			}
		}

		function thanks() {
			var heading = panel.querySelector( '.lp-done h3' );
			if ( ! panel.hasAttribute( 'data-done' ) || ! heading ) {
				return;
			}
			heading.setAttribute( 'tabindex', '-1' );
			heading.focus( { preventScroll: true } );
		}

		new MutationObserver( sync ).observe( root, { attributes: true, attributeFilter: [ 'class' ] } );
		new MutationObserver( thanks ).observe( panel, { attributes: true, attributeFilter: [ 'data-done' ] } );

		// Back from a submission without the script: the sheet is already open on its result.
		sync();
		if ( wasOpen ) {
			thanks();
		}
	}() );
}() );
