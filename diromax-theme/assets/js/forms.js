/**
 * Diromax: sends the two forms of the design without a reload.
 *
 * Without this file each form is a normal POST that comes back to the same
 * page with its thank-you panel or its error line. With it, the form is sent
 * with fetch and, on success, swapped for its thank-you panel through
 * window.Diromax.formDone() (diromax.js), with focus moved to the panel's
 * heading so a screen reader reads it (docs/design-v4/build-notes.md §7).
 *
 * The nonce is fetched at submit time rather than read from the markup, so a
 * page served from a full-page cache never submits a stale one.
 *
 * Expects window.dxForms = { submit, nonce, error }.
 */
(function () {
	'use strict';

	var cfg = window.dxForms;
	if (!cfg || !window.fetch || !window.FormData) {
		return;
	}

	var nonceRequest = null;

	/**
	 * A fresh nonce, fetched once per page.
	 *
	 * @return {Promise<string>}
	 */
	function getNonce() {
		if (!nonceRequest) {
			nonceRequest = fetch(cfg.nonce, { credentials: 'same-origin' })
				.then(function (r) { return r.ok ? r.json() : {}; })
				.then(function (data) { return (data && data.nonce) || ''; })
				.catch(function () { return ''; });
		}
		return nonceRequest;
	}

	/**
	 * Show the error line above the button, or hide it.
	 *
	 * @param {HTMLFormElement} form    The form.
	 * @param {string}          message Text; empty hides the line.
	 */
	function setError(form, message) {
		var line = form.querySelector('[data-dx-form-error]');
		if (!line) {
			return;
		}
		// Shown first and filled after, so the alert is announced.
		line.hidden = !message;
		line.textContent = message || '';
	}

	/**
	 * Disable the button while the form is on its way.
	 *
	 * @param {HTMLFormElement} form The form.
	 * @param {boolean}         busy Sending.
	 */
	function setBusy(form, busy) {
		var button = form.querySelector('button[type="submit"]');
		form.setAttribute('aria-busy', busy ? 'true' : 'false');
		if (button) {
			button.disabled = busy;
		}
	}

	/**
	 * Swap in the thank-you panel and move focus to its heading.
	 *
	 * @param {HTMLFormElement} form The form.
	 */
	function done(form) {
		if (!window.Diromax || !window.Diromax.formDone(form)) {
			return;
		}
		var panel = form.parentElement.querySelector('[data-dx-success]');
		var heading = panel ? panel.querySelector('h2, h3') : null;
		if (heading) {
			heading.setAttribute('tabindex', '-1');
			heading.focus();
		}
	}

	// A Turnstile token is single-use: a second try needs a fresh one (standard 15.3.4).
	function resetCaptcha(form) {
		var widget = form.querySelector('.cf-turnstile');
		if (widget && window.turnstile && window.turnstile.reset) {
			window.turnstile.reset(widget);
		}
	}

	function send(form) {
		setError(form, '');
		setBusy(form, true);

		getNonce()
			.then(function (token) {
				var body = new FormData(form);
				if (token) {
					body.set('nonce', token);
				}
				return fetch(cfg.submit, { method: 'POST', credentials: 'same-origin', body: body });
			})
			.then(function (r) {
				return r.json().catch(function () { return null; });
			})
			.then(function (res) {
				setBusy(form, false);
				if (res && res.success) {
					done(form);
					return;
				}
				resetCaptcha(form);
				setError(form, (res && res.data && res.data.message) || cfg.error);
			})
			.catch(function () {
				setBusy(form, false);
				resetCaptcha(form);
				setError(form, cfg.error);
			});
	}

	// Warm the nonce once someone starts filling a form, never on page load.
	document.addEventListener('focusin', function (e) {
		if (e.target.closest && e.target.closest('form[data-dx-form]')) {
			getNonce();
		}
	});

	document.addEventListener('submit', function (e) {
		var form = e.target.closest ? e.target.closest('form[data-dx-form]') : null;
		if (!form || form.getAttribute('action') === '#') {
			return;
		}
		e.preventDefault();
		if (form.getAttribute('aria-busy') !== 'true') {
			send(form);
		}
	});

	// Campaign source (standard 15.2.2): utm_* of the landing page, kept for the session.
	(function utm() {
		var value = '';
		try {
			var params = new URLSearchParams(window.location.search);
			var parts = ['utm_source', 'utm_medium', 'utm_campaign'].map(function (key) {
				return (params.get(key) || '').slice(0, 60);
			});
			if (parts.join('')) {
				value = parts.join(' / ');
				window.sessionStorage.setItem('dx_utm', value);
			} else {
				value = window.sessionStorage.getItem('dx_utm') || '';
			}
		} catch (err) {
			value = '';
		}
		Array.prototype.forEach.call(document.querySelectorAll('[data-dx-utm]'), function (field) {
			field.value = value;
		});
	})();
})();
