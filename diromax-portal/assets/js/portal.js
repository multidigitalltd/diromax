/**
 * Diromax client portal — progressive enhancements only.
 * Everything works without this file; it adds the report's print button, a "copy payment details" button and the signature drawing pad (without it,
 * the "cannot draw" box signs with the typed name), and turns the notes at
 * the bottom of the case page. No innerHTML, no
 * dependencies.
 */
( function () {
	'use strict';

	function setupPrint() {
		var button = document.querySelector( '[data-dxp-print]' );

		if ( button && window.print ) {
			button.hidden = false;
			button.addEventListener( 'click', function () {
				window.print();
			} );
		}
	}

	function setupCopy() {
		var button = document.querySelector( '[data-dxp-copy]' );

		if ( ! button || ! navigator.clipboard ) {
			return;
		}

		var source = document.getElementById( button.getAttribute( 'data-dxp-copy' ) );
		var label = button.textContent;

		button.hidden = false;
		button.addEventListener( 'click', function () {
			navigator.clipboard.writeText( source ? source.innerText : '' ).then( function () {
				button.textContent = button.getAttribute( 'data-dxp-copied' ) || label;
				window.setTimeout( function () {
					button.textContent = label;
				}, 1800 );
			} ).catch( function () {} );
		} );
	}

	// "Show password" (standard 4.5.5): the button toggles the field's type.
	function setupReveal() {
		Array.prototype.slice.call( document.querySelectorAll( '[data-dxp-reveal]' ) ).forEach( function ( button ) {
			var field = document.getElementById( button.getAttribute( 'data-dxp-reveal' ) );

			if ( ! field ) {
				return;
			}

			button.hidden = false;
			button.addEventListener( 'click', function () {
				var show = 'password' === field.type;

				field.type = show ? 'text' : 'password';
				button.setAttribute( 'aria-pressed', show ? 'true' : 'false' );
				button.textContent = button.getAttribute( show ? 'data-dxp-hide' : 'data-dxp-show' );
			} );
		} );
	}

	// Signature pad: draw with a finger, a pen or a mouse; the PNG goes into the hidden field.
	function setupPads() {
		Array.prototype.slice.call( document.querySelectorAll( '[data-dxp-pad]' ) ).forEach( function ( pad ) {
			var canvas = pad.querySelector( 'canvas' );
			var value = pad.querySelector( '[data-dxp-pad-value]' );
			var clear = pad.querySelector( '[data-dxp-pad-clear]' );
			var context = canvas && canvas.getContext ? canvas.getContext( '2d' ) : null;
			var drawing = false;
			var drawn = false;
			var last = null;

			if ( ! context || ! value || ! canvas.toDataURL ) {
				return;
			}

			function point( event ) {
				var box = canvas.getBoundingClientRect();
				return {
					x: ( event.clientX - box.left ) * ( canvas.width / box.width ),
					y: ( event.clientY - box.top ) * ( canvas.height / box.height )
				};
			}

			function reset() {
				context.clearRect( 0, 0, canvas.width, canvas.height );
				value.value = '';
				drawn = false;
			}

			context.lineWidth = 3;
			context.lineCap = 'round';
			context.lineJoin = 'round';
			context.strokeStyle = '#15171c';

			canvas.addEventListener( 'pointerdown', function ( event ) {
				drawing = true;
				last = point( event );
				canvas.setPointerCapture( event.pointerId );
				event.preventDefault();
			} );
			canvas.addEventListener( 'pointermove', function ( event ) {
				var next;

				if ( ! drawing ) {
					return;
				}

				next = point( event );
				context.beginPath();
				context.moveTo( last.x, last.y );
				context.lineTo( next.x, next.y );
				context.stroke();
				last = next;
				drawn = true;
			} );
			[ 'pointerup', 'pointercancel' ].forEach( function ( type ) {
				canvas.addEventListener( type, function () {
					if ( drawing && drawn ) {
						value.value = canvas.toDataURL( 'image/png' );
					}
					drawing = false;
				} );
			} );

			if ( clear ) {
				clear.addEventListener( 'click', reset );
			}

			pad.hidden = false;
		} );
	}

	// The email for a document to sign links to ?sign=<id> (a #sign-<id>
	// works too): open that form, and put the keyboard on it, which also
	// scrolls it into view.
	function openLinked() {
		var hash   = /^#sign-(\d+)$/.exec( window.location.hash );
		var query  = /[?&]sign=(\d+)(&|$)/.exec( window.location.search );
		var id     = hash ? hash[ 1 ] : ( query ? query[ 1 ] : '' );
		var target = id ? document.getElementById( 'sign-' + id ) : null;

		if ( target && 'DETAILS' === target.tagName ) {
			target.open = true;
			target.querySelector( 'summary' ).focus();
		}
	}

	// The notes at the bottom of the case page take turns (spec 36): a new
	// note every 7 seconds, held while the pointer or the keyboard is on them,
	// while they are off screen and while the tab is hidden. A button stops
	// and starts the turns (WCAG 2.2.2); with less motion asked for they never
	// turn on their own and nothing moves. Without this, today's note shows.
	function setupNotes() {
		Array.prototype.slice.call( document.querySelectorAll( '[data-dxp-notes]' ) ).forEach( function ( root ) {
			var notes   = Array.prototype.slice.call( root.querySelectorAll( '.dxp-memo' ) );
			var stack   = root.querySelector( '.dxp-notes__stack' );
			var nav     = root.querySelector( '.dxp-notes__nav' );
			var play    = root.querySelector( '[data-dxp-notes-play]' );
			var prev    = root.querySelector( '[data-dxp-notes-prev]' );
			var next    = root.querySelector( '[data-dxp-notes-next]' );
			var at      = root.querySelector( '[data-dxp-notes-at]' );
			var calm    = !! ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches );
			var index   = 0;
			var stopped = calm;
			var pointer = false;
			var focused = false;
			var seen    = true;
			var timer   = 0;

			if ( notes.length < 2 || ! stack || ! nav || ! play || ! prev || ! next ) {
				return;
			}

			function turning() {
				return ! stopped && ! pointer && ! focused && seen && ! document.hidden;
			}

			function show( to ) {
				notes[ index ].classList.remove( 'is-on' );
				index = ( to + notes.length ) % notes.length;
				notes[ index ].classList.add( 'is-on' );

				if ( at ) {
					at.textContent = String( index + 1 );
				}

				if ( ! calm && notes[ index ].animate ) {
					notes[ index ].animate(
						[ { transform: 'translate(-18px, -22px) rotate(-9deg) scale(1.04)' }, { transform: 'none' } ],
						{ duration: 480, easing: 'cubic-bezier(.2, .75, .25, 1)' }
					);
				}
			}

			// One place that sets the timer, the button and what is read out:
			// a note the visitor turns is read; a note that turns on its own is not.
			function sync() {
				window.clearTimeout( timer );
				play.classList.toggle( 'is-paused', stopped );
				play.setAttribute( 'aria-label', play.getAttribute( stopped ? 'data-dxp-start' : 'data-dxp-stop' ) || '' );
				stack.setAttribute( 'aria-live', turning() ? 'off' : 'polite' );

				if ( turning() ) {
					timer = window.setTimeout( function () {
						show( index + 1 );
						sync();
					}, 7000 );
				}
			}

			play.addEventListener( 'click', function () {
				stopped = ! stopped;
				sync();
			} );
			prev.addEventListener( 'click', function () {
				show( index - 1 );
			} );
			next.addEventListener( 'click', function () {
				show( index + 1 );
			} );
			root.addEventListener( 'mouseenter', function () {
				pointer = true;
				sync();
			} );
			root.addEventListener( 'mouseleave', function () {
				pointer = false;
				sync();
			} );
			root.addEventListener( 'focusin', function () {
				focused = true;
				sync();
			} );
			root.addEventListener( 'focusout', function ( event ) {
				focused = !! ( event.relatedTarget && root.contains( event.relatedTarget ) );
				sync();
			} );
			document.addEventListener( 'visibilitychange', sync );

			if ( 'IntersectionObserver' in window ) {
				new window.IntersectionObserver( function ( entries ) {
					seen = entries[ entries.length - 1 ].isIntersecting;
					sync();
				} ).observe( root );
			}

			nav.hidden = false;
			sync();
		} );
	}

	setupPrint();
	setupCopy();
	setupReveal();
	setupPads();
	setupNotes();
	openLinked();
}() );
