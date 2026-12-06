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
}() );
