/**
 * PopupReply for Contact Form 7 and Elementor Forms — frontend modal.
 *
 * Vanilla JavaScript. No jQuery, no Colorbox, no external libraries.
 *
 * One reusable, accessible modal dialog, fed by small per-plugin adapters:
 *  - Contact Form 7: native `wpcf7*` DOM events.
 *  - Elementor Pro Form widget: the response message Elementor appends to
 *    the form (its own events are jQuery-only, which native listeners
 *    cannot see).
 * Every adapter hands its result to report(), which applies the shared
 * rules (enabled, show_for, per-form mode, de-duplication) and opens the
 * modal.
 */
( function () {
	'use strict';

	var DATA = window.PopupReplyData || {};
	var G = DATA.global || {};
	var I18N = DATA.i18n || {};

	var modal = null; // Cached DOM references, built once.
	var isOpen = false;
	var lastFocused = null; // Element to refocus when the modal closes.
	var autoCloseTimer = null;
	var dedupe = { sig: '', at: 0 };

	/**
	 * Console logging, only when debug mode is enabled.
	 */
	function log() {
		if ( G.debug_mode && window.console && window.console.log ) {
			window.console.log.apply( window.console, [ '[PopupReply]' ].concat( [].slice.call( arguments ) ) );
		}
	}

	/* ------------------------------------------------------------------ *
	 * Shared rules
	 * ------------------------------------------------------------------ */

	/**
	 * Decide whether a popup should appear for this response.
	 *
	 * Precedence: a per-form `mode` always overrides the global `show_for`
	 * rule. The `global` mode defers to the site-wide setting.
	 */
	function shouldShow( type, fs ) {
		if ( ! G.enabled ) {
			return false;
		}
		var mode = fs.mode || 'global';
		if ( 'disabled' === mode ) {
			return false;
		}

		var rule;
		if ( 'success' === mode ) {
			rule = 'success';
		} else if ( 'all' === mode ) {
			rule = 'all';
		} else {
			rule = G.show_for || 'all';
		}

		if ( 'all' === rule ) {
			return true;
		}
		if ( 'success' === rule ) {
			return 'success' === type;
		}
		if ( 'errors' === rule ) {
			return 'success' !== type;
		}
		return true;
	}

	/**
	 * Resolve the popup title for a type, honouring per-form overrides.
	 */
	function titleFor( type, fs ) {
		switch ( type ) {
			case 'success':
				return fs.custom_success_title || I18N.title_success || '';
			case 'validation':
				return fs.custom_validation_title || I18N.title_validation || '';
			case 'error':
				return fs.custom_error_title || I18N.title_error || '';
			case 'warning':
				return fs.custom_spam_title || I18N.title_warning || '';
		}
		return '';
	}

	/**
	 * Single entry point for every adapter.
	 *
	 * @param {Object}  r
	 * @param {string}  r.source          Adapter name ('cf7', 'elementor').
	 * @param {string}  r.formKey         Identifies the form on the page.
	 * @param {string}  r.type            success | validation | error | warning.
	 * @param {string}  r.message         Response message (plain text).
	 * @param {Object}  [r.settings]      Per-form settings, { mode: 'global' } by default.
	 * @param {Element} [r.inlineEl]      Inline response to hide when show_original_response is off.
	 * @param {Element} [r.returnFocusEl] Focus target on close when nothing useful had focus.
	 */
	function report( r ) {
		var fs = r.settings || { mode: 'global' };

		// Suppress duplicate dispatches for the same submit.
		var sig = r.source + ':' + r.formKey + ':' + r.type;
		var now = Date.now();
		if ( sig === dedupe.sig && ( now - dedupe.at ) < 600 ) {
			log( 'duplicate suppressed', sig );
			return;
		}
		dedupe.sig = sig;
		dedupe.at = now;

		if ( ! shouldShow( r.type, fs ) ) {
			log( 'skipped', r.source, r.type, 'form', r.formKey );
			return;
		}

		// Optionally hide the inline response so the popup is the only one.
		if ( ! G.show_original_response && r.inlineEl ) {
			r.inlineEl.style.display = 'none';
		}

		var message = ( 'success' === r.type && fs.custom_success_message ) ? fs.custom_success_message : r.message;

		open( r.type, message, titleFor( r.type, fs ), fs.custom_css_class || '', r.returnFocusEl );
	}

	/* ------------------------------------------------------------------ *
	 * Modal
	 * ------------------------------------------------------------------ */

	/**
	 * Visible, focusable descendants of a container.
	 */
	function focusable( container ) {
		var nodes = container.querySelectorAll(
			'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
		);
		return [].slice.call( nodes ).filter( function ( el ) {
			return el.offsetWidth > 0 || el.offsetHeight > 0 || el === document.activeElement;
		} );
	}

	/**
	 * Build the modal DOM once and cache its references.
	 */
	function buildModal() {
		var root = document.createElement( 'div' );
		root.className = 'popupreply-modal';
		root.setAttribute( 'hidden', '' );

		var overlay = document.createElement( 'div' );
		overlay.className = 'popupreply-modal__overlay';

		var dialog = document.createElement( 'div' );
		dialog.className = 'popupreply-modal__dialog';
		dialog.setAttribute( 'role', 'dialog' );
		dialog.setAttribute( 'aria-modal', 'true' );
		dialog.setAttribute( 'aria-labelledby', 'popupreply-title' );
		dialog.setAttribute( 'aria-describedby', 'popupreply-message' );
		dialog.setAttribute( 'tabindex', '-1' );

		var closeBtn = document.createElement( 'button' );
		closeBtn.type = 'button';
		closeBtn.className = 'popupreply-modal__close';
		closeBtn.setAttribute( 'aria-label', I18N.close || 'Close' );
		closeBtn.appendChild( document.createTextNode( '×' ) );

		var header = document.createElement( 'div' );
		header.className = 'popupreply-modal__header';
		var title = document.createElement( 'h2' );
		title.className = 'popupreply-modal__title';
		title.id = 'popupreply-title';
		header.appendChild( title );

		var message = document.createElement( 'div' );
		message.className = 'popupreply-modal__message';
		message.id = 'popupreply-message';

		var actions = document.createElement( 'div' );
		actions.className = 'popupreply-modal__actions';
		var okBtn = document.createElement( 'button' );
		okBtn.type = 'button';
		okBtn.className = 'popupreply-modal__button';
		okBtn.appendChild( document.createTextNode( I18N.close || 'Close' ) );
		actions.appendChild( okBtn );

		dialog.appendChild( closeBtn );
		dialog.appendChild( header );
		dialog.appendChild( message );
		dialog.appendChild( actions );
		root.appendChild( overlay );
		root.appendChild( dialog );
		document.body.appendChild( root );

		overlay.addEventListener( 'click', function () {
			if ( G.close_on_overlay ) {
				close();
			}
		} );
		closeBtn.addEventListener( 'click', close );
		okBtn.addEventListener( 'click', close );

		modal = {
			root: root,
			overlay: overlay,
			dialog: dialog,
			closeBtn: closeBtn,
			title: title,
			message: message,
			actions: actions,
			okBtn: okBtn
		};
		return modal;
	}

	/**
	 * Keydown handler: ESC to close, Tab to keep focus trapped.
	 */
	function onKeydown( e ) {
		if ( ! isOpen ) {
			return;
		}
		if ( 'Escape' === e.key && G.close_on_esc ) {
			e.stopPropagation();
			close();
			return;
		}
		if ( 'Tab' === e.key ) {
			var f = focusable( modal.dialog );
			if ( ! f.length ) {
				e.preventDefault();
				modal.dialog.focus();
				return;
			}
			var first = f[ 0 ];
			var last = f[ f.length - 1 ];
			if ( e.shiftKey && document.activeElement === first ) {
				e.preventDefault();
				last.focus();
			} else if ( ! e.shiftKey && document.activeElement === last ) {
				e.preventDefault();
				first.focus();
			}
		}
	}

	/**
	 * Show or hide the close affordances based on settings.
	 *
	 * A dialog must always be dismissible: if no close method is enabled at
	 * all, the OK button is shown anyway as a safety net.
	 */
	function applyCloseAffordances() {
		var hasOtherExit = G.auto_close || G.close_on_esc || G.close_on_overlay;
		modal.closeBtn.style.display = G.show_close_button ? '' : 'none';
		modal.actions.style.display = ( G.show_close_button || ! hasOtherExit ) ? '' : 'none';
	}

	/**
	 * Open (or update) the modal.
	 *
	 * @param {Element} [returnFocusEl] Used when focus sits on <body> at open
	 *                                  time (e.g. the submit button was
	 *                                  disabled while the form was sending).
	 */
	function open( type, message, title, cssClass, returnFocusEl ) {
		if ( ! modal ) {
			buildModal();
		}

		modal.title.textContent = title;
		modal.message.textContent = message;

		var classes = [
			'popupreply-modal',
			'popupreply-modal--' + type,
			'popupreply-modal--' + ( G.popup_size || 'medium' ),
			'popupreply-modal--style-' + ( G.popup_style || 'clean' )
		];
		if ( cssClass ) {
			classes.push( cssClass );
		}
		modal.root.className = classes.join( ' ' );

		applyCloseAffordances();

		if ( autoCloseTimer ) {
			window.clearTimeout( autoCloseTimer );
			autoCloseTimer = null;
		}

		if ( ! isOpen ) {
			var active = document.activeElement;
			lastFocused = ( active && active !== document.body ) ? active : ( returnFocusEl || null );
			modal.root.removeAttribute( 'hidden' );
			isOpen = true;
			document.addEventListener( 'keydown', onKeydown, true );
			document.body.classList.add( 'popupreply-modal-open' );
		}

		// Move focus into the dialog.
		var f = focusable( modal.dialog );
		( f.length ? f[ 0 ] : modal.dialog ).focus();

		if ( G.auto_close ) {
			var delay = Math.max( 1, parseInt( G.auto_close_delay, 10 ) || 5 ) * 1000;
			autoCloseTimer = window.setTimeout( close, delay );
		}

		log( 'opened', type, title );
	}

	/**
	 * Close the modal and restore focus.
	 */
	function close() {
		if ( ! isOpen || ! modal ) {
			return;
		}
		if ( autoCloseTimer ) {
			window.clearTimeout( autoCloseTimer );
			autoCloseTimer = null;
		}
		modal.root.setAttribute( 'hidden', '' );
		isOpen = false;
		document.removeEventListener( 'keydown', onKeydown, true );
		document.body.classList.remove( 'popupreply-modal-open' );
		if ( lastFocused && document.contains( lastFocused ) && 'function' === typeof lastFocused.focus ) {
			lastFocused.focus();
		}
		lastFocused = null;
		log( 'closed' );
	}

	/* ------------------------------------------------------------------ *
	 * Adapter: Contact Form 7
	 * ------------------------------------------------------------------ */

	/**
	 * CF7 event name -> popup type.
	 */
	var CF7_EVENT_TYPE = {
		wpcf7mailsent: 'success',
		wpcf7invalid: 'validation',
		wpcf7mailfailed: 'error',
		wpcf7spam: 'warning'
	};

	/**
	 * Per-form CF7 settings (filled in by an inline script in the footer).
	 */
	function cf7FormSettings( formId ) {
		var map = ( window.PopupReplyData && window.PopupReplyData.forms ) || {};
		return map[ formId ] || map[ String( formId ) ] || { mode: 'global' };
	}

	function cf7FormEl( e ) {
		var t = e.target;
		if ( t && t.closest ) {
			return t.closest( 'form.wpcf7-form' ) || t.closest( '.wpcf7' ) || t;
		}
		return t;
	}

	function cf7FormId( e, formEl ) {
		if ( e.detail && e.detail.contactFormId ) {
			return parseInt( e.detail.contactFormId, 10 ) || 0;
		}
		if ( formEl && formEl.querySelector ) {
			var hidden = formEl.querySelector( 'input[name="_wpcf7"]' );
			if ( hidden && hidden.value ) {
				return parseInt( hidden.value, 10 ) || 0;
			}
		}
		return 0;
	}

	/**
	 * The message comes straight from the CF7 API response, falling back to
	 * the inline response output.
	 */
	function cf7Message( detail, formEl ) {
		if ( detail && detail.apiResponse && detail.apiResponse.message ) {
			return detail.apiResponse.message;
		}
		if ( formEl && formEl.querySelector ) {
			var out = formEl.querySelector( '.wpcf7-response-output' );
			if ( out ) {
				return ( out.textContent || '' ).trim();
			}
		}
		return '';
	}

	function initCF7() {
		Object.keys( CF7_EVENT_TYPE ).forEach( function ( name ) {
			document.addEventListener( name, function ( e ) {
				var formEl = cf7FormEl( e );
				var formId = cf7FormId( e, formEl );
				var hasQuery = formEl && formEl.querySelector;
				report( {
					source: 'cf7',
					formKey: String( formId ),
					type: CF7_EVENT_TYPE[ name ],
					message: cf7Message( e.detail, formEl ),
					settings: cf7FormSettings( formId ),
					inlineEl: hasQuery ? formEl.querySelector( '.wpcf7-response-output' ) : null,
					returnFocusEl: hasQuery ? formEl.querySelector( '.wpcf7-submit' ) : null
				} );
			}, false );
		} );
	}

	/* ------------------------------------------------------------------ *
	 * Adapter: Elementor Pro Form widget
	 * ------------------------------------------------------------------ */

	/**
	 * Decide which popup type an Elementor Pro form message represents.
	 *
	 * After every AJAX submission Elementor appends exactly one form-level
	 * message as a direct child of the <form class="elementor-form">:
	 *
	 *  - `.elementor-message-success`: the submission went through.
	 *  - `.elementor-message-danger`: something failed. Elementor uses this
	 *    one class for every failure:
	 *      - field validation (server side): the offending field groups also
	 *        get `.elementor-error` (the field's own message sits inline next
	 *        to it). reCAPTCHA failures land here too, since Elementor attaches
	 *        them to the reCAPTCHA field.
	 *      - spam: the honeypot and Akismet report an error that is not tied
	 *        to a visible field, so NO `.elementor-error` appears.
	 *      - server errors (e.g. the Email action could not send) and network
	 *        errors: no `.elementor-error` either.
	 *
	 * Observed on Elementor Pro 4.1.2 (texts are the defaults; site owners
	 * can edit and translate them under the form's Custom Messages):
	 *
	 *   case               class    .elementor-error  text
	 *   success            success  0                 "Your submission was successful."
	 *   field validation   danger   1+                "Your submission failed because of an error."
	 *   honeypot (spam)    danger   0                 "Your submission failed because of an error."
	 *   email not sent     danger   0                 "...because of a server error." + "...because of an error."
	 *
	 * Elementor has no dedicated spam state, and on the page a honeypot hit
	 * looks exactly like a generic error, so 'warning' cannot be detected
	 * reliably.
	 *
	 * @param {Element} msgEl  The appended `.elementor-message` element.
	 * @param {Element} formEl The `form.elementor-form` it belongs to.
	 * @return {?string} 'success' | 'validation' | 'error' | 'warning', or
	 *                   null to show no popup for this message.
	 */
	function classifyElementorMessage( msgEl, formEl ) {
		if ( msgEl.classList.contains( 'elementor-message-success' ) ) {
			return 'success';
		}
		if ( msgEl.classList.contains( 'elementor-message-danger' ) ) {
			// Marked fields mean the visitor can fix the input. Everything else
			// (server, network, honeypot/Akismet) is a plain error: spam cannot
			// be told apart from a generic failure on the page.
			return formEl.querySelector( '.elementor-error' ) ? 'validation' : 'error';
		}
		// Unknown message type (e.g. a future Elementor version): leave it to
		// Elementor's inline message rather than guess.
		return null;
	}

	/**
	 * Plain text of an Elementor message. Elementor joins several error
	 * messages with <br>; keep them on separate lines (the popup message
	 * uses `white-space: pre-line`).
	 */
	function elementorMessageText( msgEl ) {
		var clone = msgEl.cloneNode( true );
		[].forEach.call( clone.querySelectorAll( 'br' ), function ( br ) {
			br.parentNode.replaceChild( document.createTextNode( '\n' ), br );
		} );
		[].forEach.call( clone.querySelectorAll( 'div, p' ), function ( block ) {
			block.insertBefore( document.createTextNode( '\n' ), block.firstChild );
		} );
		return ( clone.textContent || '' ).trim();
	}

	function onElementorMessage( msgEl, formEl ) {
		var type = classifyElementorMessage( msgEl, formEl );
		if ( ! type ) {
			log( 'elementor message not classified', msgEl.className );
			return;
		}

		// The form's own Popup / Redirect action already covers success.
		var widget = formEl.closest( '.elementor-widget-form' );
		if ( 'success' === type && widget && widget.hasAttribute( 'data-popupreply-skip-success' ) ) {
			log( 'elementor success left to the form\'s own action' );
			return;
		}

		var postId = formEl.querySelector( 'input[name="post_id"]' );
		var formId = formEl.querySelector( 'input[name="form_id"]' );

		report( {
			source: 'elementor',
			formKey: ( postId ? postId.value : '' ) + '-' + ( formId ? formId.value : '' ),
			type: type,
			message: elementorMessageText( msgEl ),
			inlineEl: msgEl,
			returnFocusEl: formEl.querySelector( '[type="submit"]' )
		} );
	}

	function initElementor() {
		if ( ! G.elementor_forms || ! window.MutationObserver ) {
			return;
		}
		// Observe the whole document: forms can also live in Elementor popups
		// or arrive later via AJAX. The filter below is cheap and only reacts
		// to form-level messages, not the per-field inline ones.
		new window.MutationObserver( function ( mutations ) {
			mutations.forEach( function ( m ) {
				[].forEach.call( m.addedNodes, function ( node ) {
					if ( 1 !== node.nodeType || ! node.classList.contains( 'elementor-message' ) ) {
						return;
					}
					var parent = node.parentNode;
					if ( parent && parent.matches && parent.matches( 'form.elementor-form' ) ) {
						onElementorMessage( node, parent );
					}
				} );
			} );
		} ).observe( document.body, { childList: true, subtree: true } );
		log( 'elementor adapter on' );
	}

	/* ------------------------------------------------------------------ *
	 * Boot
	 * ------------------------------------------------------------------ */

	function init() {
		if ( ! G.enabled ) {
			log( 'disabled globally' );
			return;
		}
		initCF7();
		initElementor();
		log( 'initialised' );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
