/* WeellooW > Templates: filters, search and the import dialog. Patch 305. */
( function () {
	'use strict';

	var root = document.querySelector( '.wee-tpl' );

	if ( ! root ) {
		return;
	}

	var items   = Array.prototype.slice.call( root.querySelectorAll( '.wee-tpl-item' ) );
	var filters = Array.prototype.slice.call( root.querySelectorAll( '.wee-tpl-filter' ) );
	var search  = root.querySelector( '.wee-tpl-search' );
	var empty   = root.querySelector( '.wee-tpl-empty' );
	var tag     = 'all';
	var lastFocus = null;

	function apply() {
		var q     = search ? search.value.trim().toLowerCase() : '';
		var shown = 0;

		items.forEach( function ( item ) {
			var tags = ( item.getAttribute( 'data-tags' ) || '' ).split( ',' );
			var ok   = 'all' === tag || ( 'imported' === tag ? '1' === item.getAttribute( 'data-imported' ) : tags.indexOf( tag ) !== -1 );

			if ( ok && q ) {
				ok = ( item.getAttribute( 'data-title' ) || '' ).indexOf( q ) !== -1;
			}

			item.hidden = ! ok;
			shown += ok ? 1 : 0;
		} );

		if ( empty ) {
			empty.hidden = shown > 0;
		}
	}

	filters.forEach( function ( btn ) {
		btn.addEventListener( 'click', function () {
			tag = btn.getAttribute( 'data-tag' ) || 'all';
			filters.forEach( function ( b ) {
				var on = b === btn;
				b.classList.toggle( 'is-current', on );
				b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			} );
			apply();
		} );
	} );

	if ( search ) {
		search.addEventListener( 'input', apply );
	}

	function focusables( el ) {
		return Array.prototype.slice.call( el.querySelectorAll( 'a[href],button:not([disabled]),input:not([type=hidden]),select,textarea,[tabindex]:not([tabindex="-1"])' ) );
	}

	function closeModal( modal ) {
		modal.hidden = true;
		document.body.classList.remove( 'wee-tpl-modal-open' );

		if ( lastFocus ) {
			lastFocus.focus();
		}
	}

	function openModal( id, opener ) {
		var modal = document.getElementById( id );

		if ( ! modal ) {
			return;
		}

		lastFocus    = opener;
		modal.hidden = false;
		document.body.classList.add( 'wee-tpl-modal-open' );

		var f = focusables( modal );

		if ( f.length ) {
			f[ 0 ].focus();
		}
	}

	root.addEventListener( 'click', function ( e ) {
		var open = e.target.closest( '[data-wee-tpl-open]' );

		if ( open ) {
			e.preventDefault();
			openModal( open.getAttribute( 'data-wee-tpl-open' ), open );

			return;
		}

		var modal = e.target.closest( '.wee-tpl-modal' );

		if ( modal && ( e.target === modal || e.target.closest( '.wee-tpl-modal__close, .wee-tpl-modal__done' ) ) ) {
			closeModal( modal );
		}
	} );

	document.addEventListener( 'keydown', function ( e ) {
		var modal = root.querySelector( '.wee-tpl-modal:not([hidden])' );

		if ( ! modal ) {
			return;
		}

		if ( 'Escape' === e.key ) {
			closeModal( modal );

			return;
		}

		if ( 'Tab' === e.key ) {
			var f = focusables( modal );

			if ( ! f.length ) {
				return;
			}

			if ( e.shiftKey && document.activeElement === f[ 0 ] ) {
				e.preventDefault();
				f[ f.length - 1 ].focus();
			} else if ( ! e.shiftKey && document.activeElement === f[ f.length - 1 ] ) {
				e.preventDefault();
				f[ 0 ].focus();
			}
		}
	} );
}() );

/* wee-patch-1208: fit each page preview to its card. */
( function () {
	var shots = document.querySelectorAll( '.wee-tpl-shot' );

	function fit( shot ) {
		var frame = shot.querySelector( '.wee-tpl-frame' );

		if ( frame && shot.clientWidth ) {
			frame.style.transform = 'scale(' + Math.max( shot.clientWidth / 1280, shot.clientHeight / 960 ) + ')';
		}
	}

	Array.prototype.forEach.call( shots, function ( shot ) {
		fit( shot );

		if ( window.ResizeObserver ) {
			new window.ResizeObserver( function () {
				fit( shot );
			} ).observe( shot );
		}
	} );
}() );

/* wee-patch-926: the Live kit switch posts its own form when it is switched on. */
( function () {
	document.addEventListener( 'click', function ( e ) {
		var sw = e.target && e.target.closest ? e.target.closest( '[data-wee-live-form]' ) : null;
		var form = sw ? document.getElementById( sw.getAttribute( 'data-wee-live-form' ) ) : null;

		if ( ! sw || ! form || sw.disabled ) {
			return;
		}

		sw.setAttribute( 'aria-checked', 'true' );
		form.submit();
	} );
}() );
