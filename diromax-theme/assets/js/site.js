/**
 * Diromax: what the site adds to the design's own script (diromax.js).
 *
 * 1. First-visit privacy notice (Multi Digital standard 15.5).
 * 2. Focus in the full-screen mobile menu (docs/design-v4/build-notes.md §12).
 *
 * 1. Privacy notice.
 * Shows the notice when this browser has not acknowledged the current policy
 * version in the last 12 months. The choice lives in localStorage only. The
 * footer's "privacy settings" button reopens it with focus inside; Escape or
 * the button closes it and returns focus to where it was.
 */
( function () {
	'use strict';

	var KEY = 'dx_privacy';
	var YEAR = 365 * 24 * 60 * 60 * 1000;
	var box = document.querySelector( '[data-dx-privacy]' );

	/*
	 * 2. Mobile menu. diromax.js opens and closes it by toggling the class
	 * dx-menu on <html>; this follows that class. While the menu is open,
	 * focus moves into it and the page behind is inert; on close, focus that
	 * was inside the menu returns to the menu button. The menu exists only up
	 * to 860px (diromax.css): when the window grows past that while it is
	 * open (a tablet turned sideways), it is closed, or the page would stay
	 * inert behind a menu that is no longer shown.
	 */
	( function menuFocus() {
		var root = document.documentElement;
		var menu = document.getElementById( 'dx-mnav' );
		var button = document.querySelector( '.mb' );
		var phone = window.matchMedia ? window.matchMedia( '(max-width: 860px)' ) : null;
		var wasOpen = false;

		if ( ! menu || ! button || ! window.MutationObserver ) {
			return;
		}

		function behind() {
			return Array.prototype.slice.call( document.querySelectorAll( 'main, footer.foot, .wa, .dock, .dx-a11y, .dx-privacy, .dx-skip' ) );
		}

		new MutationObserver( function () {
			var open = root.classList.contains( 'dx-menu' );

			if ( open === wasOpen ) {
				return;
			}
			wasOpen = open;

			behind().forEach( function ( el ) {
				el.inert = open;
			} );

			if ( open ) {
				var first = menu.querySelector( 'a' );
				if ( first ) {
					first.focus();
				}
			} else if ( menu.contains( document.activeElement ) ) {
				button.focus();
			}
		} ).observe( root, { attributes: true, attributeFilter: [ 'class' ] } );

		function leftPhone() {
			if ( ! phone.matches && root.classList.contains( 'dx-menu' ) && window.Diromax ) {
				window.Diromax.menu( false );
			}
		}

		if ( phone && phone.addEventListener ) {
			phone.addEventListener( 'change', leftPhone );
		}
	}() );

	if ( ! box ) {
		return;
	}

	var version = box.getAttribute( 'data-dx-privacy' );
	var ok = box.querySelector( '[data-dx-privacy-ok]' );
	var opener = null;

	function stored() {
		try {
			var value = JSON.parse( window.localStorage.getItem( KEY ) || 'null' );
			return value && value.v === version && Date.now() - value.t < YEAR;
		} catch ( e ) {
			return false;
		}
	}

	function remember() {
		try {
			window.localStorage.setItem( KEY, JSON.stringify( { v: version, t: Date.now() } ) );
		} catch ( e ) {
			// Private mode: the notice will simply show again next time.
		}
	}

	function open( focus ) {
		box.hidden = false;
		if ( focus ) {
			opener = document.activeElement;
			box.focus();
		}
	}

	function close() {
		remember();
		box.hidden = true;
		if ( opener && opener.focus ) {
			opener.focus();
		}
		opener = null;
	}

	ok.addEventListener( 'click', close );
	box.addEventListener( 'keydown', function ( event ) {
		if ( 'Escape' === event.key ) {
			close();
		}
	} );

	Array.prototype.slice.call( document.querySelectorAll( '[data-dx-privacy-open]' ) ).forEach( function ( button ) {
		button.hidden = false;
		button.addEventListener( 'click', function () {
			open( true );
		} );
	} );

	if ( ! stored() ) {
		open( false );
	}
}() );
