/**
 * PopupReply for Contact Form 7 — frontend modal.
 *
 * Vanilla JavaScript. No jQuery, no Colorbox, no external libraries.
 * Listens to native Contact Form 7 DOM events and shows the response
 * message in a single reusable, accessible modal dialog.
 */
( function () {
	'use strict';

	var DATA = window.PopupReplyData || {};
	var G = DATA.global || {};
	var I18N = DATA.i18n || {};

	/**
	 * CF7 event name -> popup type.
	 */
	var EVENT_TYPE = {
		wpcf7mailsent: 'success',
		wpcf7invalid: 'validation',
		wpcf7mailfailed: 'error',
		wpcf7spam: 'warning'
	};

	var modal = null; // Cached DOM references, built once.
	var isOpen = false;
	var lastFocused = null; // Element focused before the modal opened.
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

	/**
	 * Per-form settings map (filled in by an inline script in the footer).
	 */
	function forms() {
		return ( window.PopupReplyData && window.PopupReplyData.forms ) || {};
	}

	/**
	 * Resolve the settings for a given CF7 form id.
	 */
	function formSettings( formId ) {
		var map = forms();
		return map[ formId ] || map[ String( formId ) ] || { mode: 'global' };
	}

	/**
	 * Decide whether a popup should appear for this event.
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
	 * Resolve the popup message. Per-form success override wins; otherwise
	 * the message comes straight from the CF7 API response.
	 */
	function messageFor( type, fs, detail, formEl ) {
		if ( 'success' === type && fs.custom_success_message ) {
			return fs.custom_success_message;
		}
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
	 */
	function open( type, message, title, cssClass ) {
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
			lastFocused = document.activeElement;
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
		if ( lastFocused && 'function' === typeof lastFocused.focus ) {
			lastFocused.focus();
		}
		lastFocused = null;
		log( 'closed' );
	}

	/**
	 * Find the CF7 form element for an event.
	 */
	function resolveFormEl( e ) {
		var t = e.target;
		if ( t && t.closest ) {
			return t.closest( 'form.wpcf7-form' ) || t.closest( '.wpcf7' ) || t;
		}
		return t;
	}

	/**
	 * Find the CF7 form id for an event.
	 */
	function resolveFormId( e, formEl ) {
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
	 * Handle a single CF7 response event.
	 */
	function handle( eventName, e ) {
		var type = EVENT_TYPE[ eventName ];
		if ( ! type ) {
			return;
		}

		var formEl = resolveFormEl( e );
		var formId = resolveFormId( e, formEl );

		// Suppress duplicate dispatches for the same submit.
		var sig = formId + ':' + eventName;
		var now = Date.now();
		if ( sig === dedupe.sig && ( now - dedupe.at ) < 600 ) {
			log( 'duplicate suppressed', sig );
			return;
		}
		dedupe.sig = sig;
		dedupe.at = now;

		var fs = formSettings( formId );

		if ( ! shouldShow( type, fs ) ) {
			log( 'skipped', type, 'form', formId );
			return;
		}

		// Optionally hide the inline CF7 response so the popup is the only one.
		if ( ! G.show_original_response && formEl && formEl.querySelector ) {
			var out = formEl.querySelector( '.wpcf7-response-output' );
			if ( out ) {
				out.style.display = 'none';
			}
		}

		open(
			type,
			messageFor( type, fs, e.detail, formEl ),
			titleFor( type, fs ),
			fs.custom_css_class || ''
		);
	}

	/**
	 * Attach the CF7 event listeners.
	 */
	function init() {
		if ( ! G.enabled ) {
			log( 'disabled globally' );
			return;
		}
		Object.keys( EVENT_TYPE ).forEach( function ( name ) {
			document.addEventListener( name, function ( e ) {
				handle( name, e );
			}, false );
		} );
		log( 'initialised' );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
