/* Slide switches on the Theme Builder screen (ES5; Chrome, Safari, Firefox, Edge). */
( function () {
	'use strict';
	document.addEventListener( 'click', function ( event ) {
		var node = event.target;
		while ( node && node !== document && !( node.getAttribute && node.getAttribute( 'role' ) === 'switch' ) ) {
			node = node.parentNode;
		}
		if ( !node || node === document ) {
			return;
		}
		var on = node.getAttribute( 'aria-checked' ) !== 'true';
		node.setAttribute( 'aria-checked', on ? 'true' : 'false' );
		var target = document.getElementById( node.getAttribute( 'data-target' ) || '' );
		if ( target ) {
			target.value = on ? '1' : '0';
		}
	} );

	// Condition rows: replace the plain value box by a picker (post type and
	// role selects; search boxes for posts, terms and users). Without
	// JavaScript the text box stays and still works.
	function enhance( row ) {
		var P = window.weeProPicker;
		var type = row.querySelector( 'select[name$="[type]"]' );
		var input = row.querySelector( 'input[name$="[value]"]' );
		if ( !P || !type || !input ) {
			return;
		}
		var holder = null;
		function rebuild( keepValue ) {
			if ( holder && holder.parentNode ) {
				holder.parentNode.removeChild( holder );
			}
			if ( !keepValue ) {
				input.value = '';
			}
			var kind = P.kindOf( type.value );
			input.type = 'hidden';
			holder = P.valueControl( kind, input.value, function ( value ) {
				input.value = value;
			} );
			row.appendChild( holder );
		}
		type.addEventListener( 'change', function () {
			rebuild( false );
		} );
		rebuild( true );
	}
	var rows = document.querySelectorAll( '.wee-tb__rule' );
	for ( var i = 0; i < rows.length; i++ ) {
		enhance( rows[ i ] );
	}
	// wee-patch-1416 / wee-patch-1417: [+] adds a row under this one, [-] removes it.
	function limit( form ) {
		var buttons = form.querySelectorAll( '.wee-tb__rule .wee-tb__add' );
		for ( var b = 0; b < buttons.length; b++ ) {
			buttons[ b ].disabled = buttons.length >= parseInt( buttons[ b ].getAttribute( 'data-max' ), 10 );
		}
	}
	function newRow( form ) {
		var row = document.importNode( form.querySelector( '.wee-tb__tpl' ).content, true ).querySelector( '.wee-tb__rule' );
		// A number no row has used, so removed rows never cause two with one name.
		var next = 0;
		form.querySelectorAll( '.wee-tb__rule [name$="[mode]"]' ).forEach( function ( field ) {
			next = Math.max( next, parseInt( field.name.slice( 6 ), 10 ) + 1 );
		} );
		row.querySelectorAll( '[name]' ).forEach( function ( field ) {
			field.name = field.name.replace( '__i__', String( next ) );
		} );
		return row;
	}
	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest ? event.target.closest( '.wee-tb__add, .wee-tb__del' ) : null;
		if ( !button ) {
			return;
		}
		var form = button.closest( 'form' );
		var row = button.closest( '.wee-tb__rule' );
		var count = form.querySelectorAll( '.wee-tb__rule' ).length;
		if ( button.classList.contains( 'wee-tb__add' ) ) {
			if ( count >= parseInt( button.getAttribute( 'data-max' ), 10 ) ) {
				return;
			}
			var added = newRow( form );
			row.parentNode.insertBefore( added, row.nextSibling );
			enhance( added );
			added.querySelector( 'select' ).focus();
		} else if ( count > 1 ) {
			var other = row.previousElementSibling && row.previousElementSibling.matches( '.wee-tb__rule' ) ? row.previousElementSibling : row.nextElementSibling;
			row.parentNode.removeChild( row );
			other.querySelector( '.wee-tb__del' ).focus();
		} else {
			// The last row stays, emptied.
			var empty = newRow( form );
			row.parentNode.replaceChild( empty, row );
			enhance( empty );
			empty.querySelector( '.wee-tb__del' ).focus();
		}
		limit( form );
	} );

	// wee-patch-1414: rows added later, in the settings popup.
	document.addEventListener( 'wee:tb-added', function ( event ) {
		var added = event.target.querySelectorAll( '.wee-tb__rule' );
		for ( var j = 0; j < added.length; j++ ) {
			enhance( added[ j ] );
		}
	} );
}() );
