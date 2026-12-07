/**
 * Diromax portal admin — progressive enhancements only.
 * Shows the entry fields that apply to the chosen type, and asks for
 * confirmation before destructive buttons. Forms work without it.
 */
( function () {
	'use strict';

	function syncEntry( container, type ) {
		Array.prototype.forEach.call( container.querySelectorAll( '[data-dxa-for]' ), function ( field ) {
			var types = field.getAttribute( 'data-dxa-for' ).split( ' ' );
			field.hidden = types.indexOf( type ) === -1;
		} );
	}

	// The type is a select, or a group of radios ("מה קרה?").
	Array.prototype.forEach.call( document.querySelectorAll( '[data-dxa-entry]' ), function ( container ) {
		var control = container.querySelector( '[data-dxa-type]' );

		function current() {
			var picked = control ? control.querySelector( 'input:checked' ) : null;

			if ( picked ) {
				return picked.value;
			}

			return control && 'SELECT' === control.tagName ? control.value : container.getAttribute( 'data-dxa-entry' );
		}

		syncEntry( container, current() );

		if ( control ) {
			control.addEventListener( 'change', function () {
				syncEntry( container, current() );
			} );
		}
	} );

	// Wide tables scroll sideways on a small screen instead of widening the page.
	// The templates wrap them already (no layout shift); this wraps any other,
	// and lets the keyboard reach a box that really scrolls.
	Array.prototype.forEach.call( document.querySelectorAll( '.dxa table.widefat' ), function ( table ) {
		var box = table.parentNode;

		if ( ! box.classList.contains( 'dxa-scroll' ) ) {
			box           = document.createElement( 'div' );
			box.className = 'dxa-scroll';
			table.parentNode.insertBefore( box, table );
			box.appendChild( table );
		}

		if ( box.scrollWidth > box.clientWidth ) {
			box.tabIndex = 0;
		}
	} );

	// Filter the ledger by type and text, without reloading.
	Array.prototype.forEach.call( document.querySelectorAll( '[data-dxa-filter]' ), function ( bar ) {
		var table = document.getElementById( bar.getAttribute( 'data-dxa-filter' ) );
		var type  = bar.querySelector( '[data-dxa-filter-type]' );
		var value = function () {
			var picked = type.querySelector ? type.querySelector( 'input:checked' ) : null;

			return picked ? picked.value : type.value;
		};
		var text  = bar.querySelector( '[data-dxa-filter-text]' );
		var count = bar.querySelector( '[data-dxa-filter-count]' );
		var rows;

		if ( ! table || ! type || ! text || ! count ) {
			return;
		}

		rows = Array.prototype.slice.call( table.querySelectorAll( 'tbody > tr[data-dxa-row]' ) );

		function rowText( row ) {
			// Every cell but the last, which holds the action forms.
			return Array.prototype.slice.call( row.cells, 0, -1 ).map( function ( cell ) {
				return cell.textContent;
			} ).join( ' ' ).toLowerCase();
		}

		function apply() {
			var wanted = value();
			var words  = text.value.trim().toLowerCase();
			var shown  = 0;

			rows.forEach( function ( row ) {
				// "All" shows the rows marked as the default set, else every row.
				var group = row.getAttribute( 'data-dxa-row' );
				var inSet = '' === wanted ? ! row.hasAttribute( 'data-dxa-extra' ) : group === wanted;
				var match = inSet && ( '' === words || -1 !== rowText( row ).indexOf( words ) );

				row.hidden = ! match;
				shown     += match ? 1 : 0;
			} );

			count.textContent = '' === wanted && '' === words ? '' : bar.getAttribute( 'data-dxa-count' ).replace( '%1$d', String( shown ) ).replace( '%2$d', String( rows.length ) );
		}

		bar.hidden = false;
		apply();
		type.addEventListener( 'change', apply );
		text.addEventListener( 'input', apply );
	} );

	// Signature lines on the pages of a PDF (spec 26): the manager clicks the
	// line where one signs with a pen, on a preview of the chosen file. pdf.js
	// loads only when a PDF is chosen; without it the fixed places still work.
	Array.prototype.forEach.call( document.querySelectorAll( '[data-dxa-marker]' ), function ( marker ) {
		var form   = marker.closest( 'form' );
		var file   = form ? form.querySelector( 'input[type="file"]' ) : null;
		var select = form ? form.querySelector( 'select[name="sign_spot"]' ) : null;
		var option = select ? select.querySelector( '[data-dxa-marker-option]' ) : null;
		var fixed  = form ? form.querySelector( '[data-dxa-marker-fixed]' ) : null;
		var bar    = marker.querySelector( '.dxa-marker__bar' );
		var sheet  = marker.querySelector( '[data-dxa-marker-sheet]' );
		var canvas = sheet ? sheet.querySelector( 'canvas' ) : null;
		var label  = marker.querySelector( '[data-dxa-marker-page]' );
		var list   = marker.querySelector( '[data-dxa-marker-list]' );
		var status = marker.querySelector( '[data-dxa-marker-status]' );
		var value  = marker.querySelector( '[data-dxa-marker-value]' );
		var prev   = marker.querySelector( '[data-dxa-marker-prev]' );
		var next   = marker.querySelector( '[data-dxa-marker-next]' );
		var add    = marker.querySelector( '[data-dxa-marker-add]' );
		var most   = 6;
		var mm     = 25.4 / 72;
		var state  = { pdf: null, page: 1, width: 595, height: 842, marks: [], chosen: '', task: null, drag: null, library: null, load: 0 };

		if ( ! form || ! file || ! select || ! option || ! fixed || ! bar || ! sheet || ! canvas || ! label || ! list || ! status || ! value || ! prev || ! next || ! add || ! window.Promise ) {
			return;
		}

		state.chosen = select.value;

		function text( name ) {
			return marker.getAttribute( 'data-' + name ) || '';
		}

		function fill( template, first, second ) {
			return template.replace( /%1\$d|%d/g, String( first ) ).replace( '%2$d', String( second ) );
		}

		function say( message ) {
			status.textContent = message;
		}

		function fraction( number ) {
			return Math.round( Math.min( 1, Math.max( 0, number ) ) * 10000 ) / 10000;
		}

		// The hidden field, and the place list: "on the lines I marked" while there are lines.
		function save() {
			value.value = state.marks.length ? JSON.stringify( state.marks.map( function ( mark ) {
				return { page: mark.page, x: fraction( mark.x ), y: fraction( mark.y ) };
			} ) ) : '';

			if ( state.marks.length ) {
				if ( select.value !== option.value ) {
					state.chosen = select.value;
				}

				option.hidden   = false;
				option.disabled = false;
				select.value    = option.value;
			} else {
				if ( select.value === option.value ) {
					select.value = state.chosen;
				}

				option.hidden   = true;
				option.disabled = true;
			}

			fixed.hidden = select.value === option.value;
		}

		// A mark is the box the drawn signature takes (50 x 16.7 mm), standing on the line.
		function place( button, mark ) {
			var width  = 50 / ( state.width * mm ) * 100;
			var height = ( 50 / 3 ) / ( state.height * mm ) * 100;

			button.style.width  = width + '%';
			button.style.height = height + '%';
			button.style.left   = ( mark.x * 100 - width / 2 ) + '%';
			button.style.top    = ( mark.y * 100 - height ) + '%';
		}

		function draw( focus ) {
			Array.prototype.forEach.call( sheet.querySelectorAll( '.dxa-mark' ), function ( old ) {
				sheet.removeChild( old );
			} );
			list.textContent = '';

			state.marks.forEach( function ( mark, index ) {
				var item   = document.createElement( 'li' );
				var remove = document.createElement( 'button' );
				var button;

				item.appendChild( document.createTextNode( fill( text( 'item' ), index + 1, mark.page ) + ' ' ) );
				remove.type        = 'button';
				remove.className   = 'dxa-marker__remove';
				remove.textContent = text( 'remove' );
				remove.setAttribute( 'aria-label', text( 'remove' ) + ': ' + fill( text( 'item' ), index + 1, mark.page ) );
				remove.addEventListener( 'click', function () {
					drop( index );
				} );
				item.appendChild( remove );
				list.appendChild( item );

				if ( mark.page !== state.page ) {
					return;
				}

				button             = document.createElement( 'button' );
				button.type        = 'button';
				button.className   = 'dxa-mark';
				button.textContent = String( index + 1 );
				button.setAttribute( 'aria-label', fill( text( 'mark' ), index + 1 ) );
				button.setAttribute( 'data-index', String( index ) );
				place( button, mark );
				sheet.appendChild( button );

				if ( focus === index ) {
					button.focus();
				}
			} );
		}

		function addMark( x, y ) {
			if ( state.marks.length >= most ) {
				say( text( 'full' ) );
				return;
			}

			state.marks.push( { page: state.page, x: fraction( x ), y: fraction( y ) } );
			save();
			draw( state.marks.length - 1 );
			say( fill( text( 'added' ), state.marks.length, state.page ) );
		}

		function drop( index ) {
			state.marks.splice( index, 1 );
			save();
			draw();
			say( text( 'removed' ) );
			add.focus();
		}

		function render() {
			var pdf  = state.pdf;
			var page = state.page;

			if ( ! pdf ) {
				return;
			}

			marker.removeAttribute( 'data-dxa-marker-ready' );
			label.textContent = fill( text( 'page' ), page, pdf.numPages );
			prev.disabled     = page <= 1;
			next.disabled     = page >= pdf.numPages;

			pdf.getPage( page ).then( function ( proxy ) {
				var base, scale, view;

				// Another page or file was asked for meanwhile: this one must not
				// paint, or marks made next would go on the page the label shows
				// over the page drawn.
				if ( pdf !== state.pdf || page !== state.page ) {
					return null;
				}

				base  = proxy.getViewport( { scale: 1 } );
				scale = ( sheet.clientWidth || 600 ) / base.width * ( window.devicePixelRatio || 1 );
				view  = proxy.getViewport( { scale: scale } );

				if ( state.task ) {
					state.task.cancel();
				}

				state.width   = base.width;
				state.height  = base.height;
				canvas.width  = Math.floor( view.width );
				canvas.height = Math.floor( view.height );
				state.task    = proxy.render( { canvas: canvas, viewport: view } );
				draw();

				return state.task.promise;
			} ).then( function () {
				if ( pdf === state.pdf && page === state.page ) {
					marker.setAttribute( 'data-dxa-marker-ready', String( page ) );
				}
			}, function () {} );
		}

		function show( visible ) {
			bar.hidden   = ! visible;
			sheet.hidden = ! visible;
			list.hidden  = ! visible;
		}

		function library() {
			if ( ! state.library ) {
				state.library = import( text( 'lib' ) ).then( function ( pdfjs ) {
					pdfjs.GlobalWorkerOptions.workerSrc = text( 'worker' );
					return pdfjs;
				} );
			}

			return state.library;
		}

		file.addEventListener( 'change', function () {
			var chosen = file.files && file.files[ 0 ];
			var load   = ++state.load;

			if ( state.pdf ) {
				state.pdf.destroy();
			}

			state.pdf   = null;
			state.marks = [];
			save();
			draw();

			if ( ! chosen || ! chosen.arrayBuffer || ! ( 'application/pdf' === chosen.type || /\.pdf$/i.test( chosen.name ) ) ) {
				marker.hidden = true;
				return;
			}

			marker.hidden = false;
			show( false );
			say( text( 'loading' ) );

			Promise.all( [ library(), chosen.arrayBuffer() ] ).then( function ( loaded ) {
				return loaded[ 0 ].getDocument( { data: new Uint8Array( loaded[ 1 ] ) } ).promise;
			} ).then( function ( pdf ) {
				if ( load !== state.load ) {
					pdf.destroy();
					return;
				}

				state.pdf  = pdf;
				state.page = pdf.numPages;
				show( true );
				say( '' );
				render();
			}, function () {
				if ( load === state.load ) {
					say( text( 'failed' ) );
				}
			} );
		} );

		prev.addEventListener( 'click', function () {
			state.page = Math.max( 1, state.page - 1 );
			render();
		} );

		next.addEventListener( 'click', function () {
			state.page = Math.min( state.pdf ? state.pdf.numPages : 1, state.page + 1 );
			render();
		} );

		add.addEventListener( 'click', function () {
			addMark( 0.5, 0.5 );
		} );

		select.addEventListener( 'change', function () {
			if ( select.value !== option.value ) {
				state.chosen = select.value;
			}

			fixed.hidden = select.value === option.value;
		} );

		function point( event ) {
			var box = canvas.getBoundingClientRect();

			return { x: ( event.clientX - box.left ) / box.width, y: ( event.clientY - box.top ) / box.height };
		}

		sheet.addEventListener( 'click', function ( event ) {
			var at;

			if ( event.target === canvas ) {
				at = point( event );
				addMark( at.x, at.y );
			}
		} );

		// Drag a mark; the line is where the box stands.
		sheet.addEventListener( 'pointerdown', function ( event ) {
			var button = event.target.closest ? event.target.closest( '.dxa-mark' ) : null;

			if ( button ) {
				state.drag = { button: button, index: Number( button.getAttribute( 'data-index' ) ) };
				button.setPointerCapture( event.pointerId );
				event.preventDefault();
			}
		} );

		sheet.addEventListener( 'pointermove', function ( event ) {
			var drag = state.drag;
			var at;

			if ( drag ) {
				at    = point( event );
				drag.button.style.cursor = 'grabbing';
				state.marks[ drag.index ].x = fraction( at.x );
				state.marks[ drag.index ].y = fraction( at.y );
				place( drag.button, state.marks[ drag.index ] );
			}
		} );

		sheet.addEventListener( 'pointerup', function () {
			if ( state.drag ) {
				state.drag.button.style.cursor = '';
				state.drag.button.focus();
				state.drag = null;
				save();
			}
		} );

		// Arrows move a mark (Shift: further); Delete removes it.
		sheet.addEventListener( 'keydown', function ( event ) {
			var button = event.target.closest ? event.target.closest( '.dxa-mark' ) : null;
			var step   = event.shiftKey ? 0.025 : 0.005;
			var moves  = { ArrowLeft: [ -step, 0 ], ArrowRight: [ step, 0 ], ArrowUp: [ 0, -step ], ArrowDown: [ 0, step ] };
			var index;

			if ( ! button ) {
				return;
			}

			index = Number( button.getAttribute( 'data-index' ) );

			if ( 'Delete' === event.key || 'Backspace' === event.key ) {
				event.preventDefault();
				drop( index );
			} else if ( moves[ event.key ] ) {
				event.preventDefault();
				state.marks[ index ].x = fraction( state.marks[ index ].x + moves[ event.key ][ 0 ] );
				state.marks[ index ].y = fraction( state.marks[ index ].y + moves[ event.key ][ 1 ] );
				place( button, state.marks[ index ] );
				save();
			}
		} );
	} );

	Array.prototype.forEach.call( document.querySelectorAll( '[data-dxa-confirm]' ), function ( button ) {
		button.addEventListener( 'click', function ( event ) {
			if ( ! window.confirm( button.getAttribute( 'data-dxa-confirm' ) ) ) {
				event.preventDefault();
			}
		} );
	} );

	// A quick-add button or a "mark as paid" link opened this form: start
	// typing in its first field. Last, because moving a table into its scroll
	// box above would drop the focus from a field inside it.
	( function () {
		var box   = document.querySelector( 'details[data-dxa-focus][open]' );
		var field = box ? box.querySelector( 'input:not([type="hidden"]), select, textarea' ) : null;

		if ( field ) {
			field.focus();
		}
	}() );
}() );
