/**
 * Diromax chat (spec 31), for the portal and the staff screens. Without
 * this file the chat is the messages tab with plain forms, and the chat
 * button is a link to it. With it: new messages appear by themselves, a
 * message is sent without reloading, Enter sends (Shift+Enter is a new
 * line; on a touch screen Enter is a new line), an emoji picker, "read"
 * marks, and the chat button opens the chat over the page. While the chat
 * is on screen the other side's messages reach it here instead of by
 * email; when it closes or goes out of view, a beacon says so and email
 * resumes at once.
 * No innerHTML: new bubbles are copies of a server <template>, filled with
 * textContent. No dependencies.
 */
( function () {
	'use strict';

	var FAST = 4000;
	var SLOW = 15000;
	var BADGE = 60000;
	var touch = window.matchMedia && window.matchMedia( '(pointer: coarse)' ).matches;

	if ( ! window.fetch || ! window.Promise ) {
		return;
	}

	function call( api, nonce, method, query, body ) {
		var url = api + ( query ? ( api.indexOf( '?' ) === -1 ? '?' : '&' ) + query : '' );
		var options = {
			method: method,
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': nonce, Accept: 'application/json' }
		};

		if ( body ) {
			options.headers[ 'Content-Type' ] = 'application/json';
			options.body = JSON.stringify( body );
		}

		return window.fetch( url, options ).then( function ( response ) {
			return response.json().catch( function () {
				return {};
			} ).then( function ( data ) {
				return { ok: response.ok, status: response.status, data: data || {} };
			} );
		} );
	}

	function Chat( root ) {
		var self = this;

		this.root = root;
		this.api = root.getAttribute( 'data-dxc-api' );
		this.nonce = root.getAttribute( 'data-dxc-nonce' );
		this.away = root.getAttribute( 'data-dxc-away' );
		this.present = false;
		this.after = Number( root.getAttribute( 'data-dxc-after' ) ) || 0;
		this.seen = Number( root.getAttribute( 'data-dxc-seen' ) ) || 0;
		this.list = root.querySelector( '[data-dxc-list]' );
		this.scroller = root.querySelector( '[data-dxc-scroll]' );
		this.empty = root.querySelector( '[data-dxc-empty]' );
		this.form = root.querySelector( '[data-dxc-form]' );
		this.field = this.form ? this.form.querySelector( '[data-dxc-field]' ) : null;
		this.send = this.form ? this.form.querySelector( '[data-dxc-send]' ) : null;
		this.error = root.querySelector( '[data-dxc-error]' );
		this.end = root.querySelector( '[data-dxc-end]' );
		this.template = root.querySelector( 'template[data-dxc-tpl]' );
		this.timer = 0;
		// Is the chat on the person's screen? The window replaces this.
		this.shown = function () {
			return ! document.hidden;
		};
		this.wait = FAST;
		this.running = false;
		this.busy = false;

		root.classList.add( 'is-live' );

		if ( this.form && this.field ) {
			this.form.addEventListener( 'submit', function ( event ) {
				event.preventDefault();
				self.post();
			} );
			this.field.addEventListener( 'keydown', function ( event ) {
				if ( 'Enter' === event.key && ! event.shiftKey && ! event.isComposing && ! touch ) {
					event.preventDefault();

					if ( self.field.value.trim() ) {
						self.post();
					}
				}
			} );
			this.field.addEventListener( 'input', function () {
				self.grow();
			} );
			this.grow();
			setupEmoji( this );
		}
	}

	Chat.prototype.grow = function () {
		this.field.style.height = 'auto';
		this.field.style.height = Math.min( this.field.scrollHeight + 2, 160 ) + 'px';
	};

	Chat.prototype.say = function ( text ) {
		if ( this.error ) {
			this.error.textContent = text || '';
		}
	};

	Chat.prototype.bottom = function ( force ) {
		var box = this.scroller;

		if ( box && ( force || box.scrollHeight - box.scrollTop - box.clientHeight < 120 ) ) {
			box.scrollTop = box.scrollHeight;
		}
	};

	Chat.prototype.last = function () {
		var items = this.list.querySelectorAll( '.dxc-msg' );

		return items.length ? items[ items.length - 1 ] : null;
	};

	Chat.prototype.lastDay = function () {
		var days = this.list.querySelectorAll( '[data-dxc-day]' );

		return days.length ? days[ days.length - 1 ].getAttribute( 'data-dxc-day' ) : '';
	};

	// Show a message. Only what came from the server in order moves the cursor
	// ($moves): a message just sent may have a newer ID than one not fetched yet.
	Chat.prototype.add = function ( message, fresh, moves ) {
		var previous = this.last();
		var newDay = message.day !== this.lastDay();
		var item;
		var day;

		if ( ! this.template || this.list.querySelector( '[data-dxc-id="' + message.id + '"]' ) ) {
			return;
		}

		if ( newDay ) {
			day = document.createElement( 'li' );
			day.className = 'dxc-day';
			day.setAttribute( 'data-dxc-day', message.day );
			day.appendChild( document.createElement( 'span' ) ).textContent = message.day_label;
			this.list.appendChild( day );
		}

		item = this.template.content.firstElementChild.cloneNode( true );
		fill( item, message, ! message.mine && ( newDay || ! previous || previous.getAttribute( 'data-dxc-author' ) !== message.author ), message.id <= this.seen, this.root );

		if ( fresh ) {
			item.classList.add( 'is-new' );
		}

		this.list.appendChild( item );

		if ( false !== moves ) {
			this.after = Math.max( this.after, message.id );
		}

		if ( this.empty ) {
			this.empty.hidden = true;
		}

		// Closing the conversation closes what is on screen, a message that just came in too.
		if ( this.end ) {
			this.end.hidden = false;
			this.end.querySelector( '[data-dxc-up-to]' ).value = String( this.after );
		}
	};

	Chat.prototype.marks = function ( seen ) {
		var read = this.root.getAttribute( 'data-dxc-read' );

		this.seen = Math.max( this.seen, seen || 0 );
		Array.prototype.forEach.call( this.list.querySelectorAll( '.dxc-msg.is-ours' ), function ( item ) {
			var tick = item.querySelector( '[data-dxc-tick]' );

			if ( tick && ! tick.classList.contains( 'is-read' ) && Number( item.getAttribute( 'data-dxc-id' ) ) <= this.seen ) {
				tick.classList.add( 'is-read' );
				tick.querySelector( '[data-dxc-tick-text]' ).textContent = read;
			}
		}, this );
	};

	// Ask for what came after the last message shown; the first call of a window loads the open conversation.
	Chat.prototype.pull = function () {
		var self = this;

		return call( this.api, this.nonce, 'GET', 'after=' + this.after + '&active=1' ).then( function ( result ) {
			var messages = result.ok && result.data.messages ? result.data.messages : [];
			var fresh = self.after > 0;

			if ( ! result.ok ) {
				return Promise.reject( result );
			}

			// An answer that arrives after the chat left the screen must not keep the person "in" it.
			self.present = true;

			if ( ! self.shown() ) {
				self.leave();
			}

			messages.forEach( function ( message ) {
				self.add( message, fresh );
			} );
			self.marks( result.data.seen );

			if ( messages.length ) {
				self.bottom( false );
			}

			return messages.length;
		} );
	};

	Chat.prototype.start = function () {
		this.running = true;
		this.wait = FAST;
		this.tick();
	};

	Chat.prototype.stop = function () {
		this.running = false;
		window.clearTimeout( this.timer );
	};

	Chat.prototype.tick = function () {
		var self = this;

		window.clearTimeout( this.timer );

		if ( ! this.running || document.hidden ) {
			return;
		}

		this.timer = window.setTimeout( function () {
			self.pull().then( function ( count ) {
				// Quick while people write, slower when it is quiet; at once when a full batch says more are waiting.
				self.wait = count >= 100 ? 0 : count ? FAST : Math.min( SLOW, self.wait + 2000 );
				self.tick();
			}, function () {
				self.wait = SLOW;
				self.tick();
			} );
		}, this.wait );
	};

	// The chat left the screen: the server emails this person again from now on.
	Chat.prototype.leave = function () {
		var data;

		if ( ! this.present || ! this.away ) {
			return;
		}

		this.present = false;
		data = new window.FormData();
		data.append( '_wpnonce', this.nonce );

		if ( navigator.sendBeacon && navigator.sendBeacon( this.away, data ) ) {
			return;
		}

		window.fetch( this.away, { method: 'POST', body: data, credentials: 'same-origin', keepalive: true } ).catch( function () {} );
	};

	Chat.prototype.post = function () {
		var self = this;
		var text = this.field.value;

		if ( this.busy || ! text.trim() ) {
			return;
		}

		this.busy = true;
		this.send.disabled = true;
		this.say( '' );
		closeEmoji( this, false );

		call( this.api, this.nonce, 'POST', '', { body: text } ).then( function ( result ) {
			self.busy = false;
			self.send.disabled = false;

			if ( result.ok && result.data.message ) {
				self.field.value = '';
				self.grow();
				self.field.focus();

				// Fetch from the cursor: a message from the other side may have come in just before this one.
				self.pull().then( function () {
					self.bottom( true );
				}, function () {
					self.add( result.data.message, true, false );
					self.bottom( true );
				} );
				self.wait = FAST;
				self.tick();
				return;
			}

			// A page left open past its sign-in nonce: the plain form still works.
			if ( 401 === result.status || 'rest_cookie_invalid_nonce' === result.data.code ) {
				self.form.submit();
				return;
			}

			self.say( result.data.message || self.root.getAttribute( 'data-dxc-failed' ) );
		}, function () {
			self.busy = false;
			self.send.disabled = false;
			self.say( self.root.getAttribute( 'data-dxc-failed' ) );
		} );
	};

	function fill( item, message, who, read, root ) {
		var tick = item.querySelector( '[data-dxc-tick]' );
		var time = item.querySelector( '[data-dxc-time]' );
		var name = item.querySelector( '[data-dxc-who]' );
		var article = item.querySelector( 'article' );
		var list;

		item.className = 'dxc-msg ' + ( message.ours ? 'is-ours' : 'is-theirs' ) + ( message.big ? ' is-big' : '' );
		item.setAttribute( 'data-dxc-id', String( message.id ) );
		item.setAttribute( 'data-dxc-author', message.author );
		article.setAttribute( 'aria-label', message.label );
		name.hidden = ! who;
		name.querySelector( 'strong' ).textContent = message.author;
		name.querySelector( '.dxc-tag' ).textContent = message.tag;
		item.querySelector( '[data-dxc-body]' ).textContent = message.body;
		item.querySelector( '[data-dxc-note]' ).textContent = message.note;
		time.setAttribute( 'datetime', message.iso );
		time.setAttribute( 'title', message.when );
		time.textContent = message.time;

		if ( message.ours ) {
			tick.hidden = false;
			tick.classList.toggle( 'is-read', read );
			tick.querySelector( '[data-dxc-tick-text]' ).textContent = root.getAttribute( read ? 'data-dxc-read' : 'data-dxc-sent' );
		} else {
			tick.parentNode.removeChild( tick );
		}

		if ( message.files && message.files.length ) {
			list = document.createElement( 'ul' );
			list.className = 'dxc-files';
			message.files.forEach( function ( file ) {
				var row = list.appendChild( document.createElement( 'li' ) );
				var link = row.appendChild( document.createElement( file.url ? 'a' : 'span' ) );

				if ( file.url ) {
					link.href = file.url;
				}
				link.setAttribute( 'dir', 'auto' );
				link.textContent = file.name;

				if ( file.note ) {
					row.appendChild( document.createTextNode( ' ' ) );
					row.appendChild( document.createElement( 'span' ) ).className = 'dxc-note';
					row.lastChild.textContent = file.note;
				}
			} );
			item.querySelector( '[data-dxc-body]' ).insertAdjacentElement( 'afterend', list );
		}
	}

	// Emoji: the button opens the grid above the line; a pick goes in where the cursor is.
	function setupEmoji( chat ) {
		var toggle = chat.form.querySelector( '[data-dxc-emoji-toggle]' );
		var panel = chat.form.querySelector( '[data-dxc-emoji]' );
		var picks = panel ? Array.prototype.slice.call( panel.querySelectorAll( '[data-dxc-pick]' ) ) : [];
		var rtl = 'rtl' === window.getComputedStyle( chat.form ).direction;

		if ( ! toggle || ! panel || ! picks.length ) {
			return;
		}

		chat.emoji = { toggle: toggle, panel: panel };
		toggle.hidden = false;

		toggle.addEventListener( 'click', function () {
			if ( panel.hidden ) {
				panel.hidden = false;
				toggle.setAttribute( 'aria-expanded', 'true' );
				panel.querySelector( '[tabindex="0"]' ).focus();
			} else {
				closeEmoji( chat, true );
			}
		} );

		panel.addEventListener( 'click', function ( event ) {
			var pick = event.target.closest( '[data-dxc-pick]' );
			var field = chat.field;
			var start = field.selectionStart;
			var end = field.selectionEnd;

			if ( ! pick ) {
				return;
			}

			field.value = field.value.slice( 0, start ) + pick.textContent + field.value.slice( end );
			field.setSelectionRange( start + pick.textContent.length, start + pick.textContent.length );
			chat.grow();

			// A mouse or a finger goes on typing; the keyboard stays in the grid to pick more.
			if ( event.detail > 0 ) {
				field.focus();
			}
		} );

		panel.addEventListener( 'keydown', function ( event ) {
			var index = picks.indexOf( document.activeElement );
			var columns = picks.filter( function ( pick ) {
				return pick.offsetTop === picks[ 0 ].offsetTop;
			} ).length || 1;
			var step = {
				ArrowLeft: rtl ? 1 : -1,
				ArrowRight: rtl ? -1 : 1,
				ArrowDown: columns,
				ArrowUp: -columns
			}[ event.key ];
			var next = index;

			if ( 'Escape' === event.key ) {
				event.preventDefault();
				event.stopPropagation();
				closeEmoji( chat, false );
				chat.field.focus();
				return;
			}

			if ( 'Home' === event.key ) {
				next = 0;
			} else if ( 'End' === event.key ) {
				next = picks.length - 1;
			} else if ( step ) {
				next = Math.min( picks.length - 1, Math.max( 0, index + step ) );
			} else {
				return;
			}

			event.preventDefault();
			picks[ index ].tabIndex = -1;
			picks[ next ].tabIndex = 0;
			picks[ next ].focus();
		} );

		document.addEventListener( 'click', function ( event ) {
			if ( ! panel.hidden && ! panel.contains( event.target ) && ! toggle.contains( event.target ) ) {
				closeEmoji( chat, false );
			}
		} );
	}

	function closeEmoji( chat, focus ) {
		if ( chat.emoji && ! chat.emoji.panel.hidden ) {
			chat.emoji.panel.hidden = true;
			chat.emoji.toggle.setAttribute( 'aria-expanded', 'false' );

			if ( focus ) {
				chat.emoji.toggle.focus();
			}
		}
	}

	// The messages tab: live while the page is in view.
	function setupPage( root ) {
		var chat = new Chat( root );

		// Opening the tab marked the chat as on screen.
		chat.present = true;
		chat.bottom( true );
		chat.start();
		document.addEventListener( 'visibilitychange', function () {
			if ( document.hidden ) {
				chat.leave();
			} else {
				chat.wait = 0;
			}
			chat.tick();
		} );
		window.addEventListener( 'pagehide', function () {
			chat.leave();
		} );
	}

	// The chat button: opens the chat over the page; its badge keeps count meanwhile.
	function setupDrawer( button ) {
		var dialog = document.getElementById( button.getAttribute( 'data-dxc-open' ) );
		var root = dialog ? dialog.querySelector( '[data-dxc]' ) : null;
		var badge = button.querySelector( '[data-dxc-unread]' );
		var count = button.querySelector( '[data-dxc-unread-n]' );
		var last = Number( button.getAttribute( 'data-dxc-last' ) ) || 0;
		var chat = null;
		var loaded = false;
		var timer = 0;

		if ( ! root || 'function' !== typeof dialog.showModal ) {
			return;
		}

		button.setAttribute( 'role', 'button' );
		button.setAttribute( 'aria-haspopup', 'dialog' );

		function show( unread ) {
			badge.hidden = unread < 1;
			count.textContent = String( unread );
		}

		// While the window is closed, a light check each minute updates the badge.
		function watch() {
			window.clearTimeout( timer );
			timer = window.setTimeout( function () {
				if ( dialog.open || document.hidden ) {
					watch();
					return;
				}

				call( root.getAttribute( 'data-dxc-api' ), root.getAttribute( 'data-dxc-nonce' ), 'GET', 'after=' + last + '&active=0' ).then( function ( result ) {
					if ( result.ok ) {
						( result.data.messages || [] ).forEach( function ( message ) {
							last = Math.max( last, message.id );
						} );
						show( result.data.unread || 0 );
					}
					watch();
				}, watch );
			}, BADGE );
		}

		function open( event ) {
			event.preventDefault();

			if ( ! chat ) {
				chat = new Chat( root );
				chat.shown = function () {
					return dialog.open && ! document.hidden;
				};
			}

			dialog.showModal();

			if ( loaded ) {
				chat.wait = 0;
				chat.start();
				chat.bottom( true );
				show( 0 );
				return;
			}

			chat.pull().then( function () {
				loaded = true;
				chat.empty.hidden = chat.after > 0;
				show( 0 );

				// Closed before the chat loaded: do not start asking.
				if ( ! dialog.open ) {
					return;
				}

				chat.bottom( true );
				chat.start();

				if ( chat.field ) {
					chat.field.focus();
				}
			}, function () {
				// The chat cannot load here: go to the messages tab, unless the window was closed meanwhile.
				if ( dialog.open ) {
					dialog.close();
					window.location.href = button.href;
				}
			} );
		}

		button.addEventListener( 'click', open );
		button.addEventListener( 'keydown', function ( event ) {
			if ( ' ' === event.key ) {
				open( event );
			}
		} );
		dialog.querySelector( '[data-dxc-close]' ).addEventListener( 'click', function () {
			dialog.close();
		} );
		dialog.addEventListener( 'click', function ( event ) {
			// A click on the dimmed page around the window closes it.
			if ( event.target === dialog ) {
				dialog.close();
			}
		} );
		dialog.addEventListener( 'close', function () {
			if ( chat ) {
				chat.stop();
				chat.leave();
				closeEmoji( chat, false );
				last = Math.max( last, chat.after );
			}
			watch();
		} );
		document.addEventListener( 'visibilitychange', function () {
			if ( chat && dialog.open ) {
				if ( document.hidden ) {
					chat.leave();
				} else {
					chat.wait = 0;
				}
				chat.tick();
			}
		} );
		window.addEventListener( 'pagehide', function () {
			if ( chat && dialog.open ) {
				chat.leave();
			}
		} );
		watch();
	}

	// Another way into the same window, such as the project manager's card: it presses the chat button.
	function setupAlso( link ) {
		var button = document.querySelector( '[data-dxc-open="' + link.getAttribute( 'data-dxc-also' ) + '"]' );

		if ( ! button || 'button' !== button.getAttribute( 'role' ) ) {
			return;
		}

		link.setAttribute( 'role', 'button' );
		link.setAttribute( 'aria-haspopup', 'dialog' );

		function open( event ) {
			event.preventDefault();
			button.click();
		}

		link.addEventListener( 'click', open );
		link.addEventListener( 'keydown', function ( event ) {
			if ( ' ' === event.key ) {
				open( event );
			}
		} );
	}

	Array.prototype.forEach.call( document.querySelectorAll( '[data-dxc="page"]' ), setupPage );
	Array.prototype.forEach.call( document.querySelectorAll( '[data-dxc-open]' ), setupDrawer );
	Array.prototype.forEach.call( document.querySelectorAll( '[data-dxc-also]' ), setupAlso );
}() );
