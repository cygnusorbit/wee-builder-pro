/* Off Canvas Options: tabs, dependent rows, colour, image and range fields. */
( function ( $ ) {
	'use strict';
	var box = document.querySelector( '.wee-oc-box' );
	if ( !box ) {
		return;
	}
	function value( key ) {
		var row = box.querySelector( '.wee-oc-row[data-key="' + key + '"]' );
		if ( !row ) {
			return '';
		}
		var field = row.querySelector( 'input[type=radio]:checked' ) || row.querySelector( 'select, input' );
		return field ? field.value : '';
	}
	function sync() {
		box.querySelectorAll( '.wee-oc-row[data-show]' ).forEach( function ( row ) {
			var rules = JSON.parse( row.getAttribute( 'data-show' ) );
			row.hidden = !Object.keys( rules ).every( function ( key ) {
				var now = value( key );
				return rules[ key ][ 0 ] === '!' ? now !== '' : rules[ key ].indexOf( now ) !== -1;
			} );
		} );
	}
	box.addEventListener( 'click', function ( event ) {
		var tab = event.target.closest( '.wee-oc-box__tab' );
		if ( tab ) {
			box.querySelectorAll( '.wee-oc-box__tab' ).forEach( function ( other ) {
				other.classList.toggle( 'is-on', other === tab );
				other.setAttribute( 'aria-selected', String( other === tab ) );
			} );
			box.querySelectorAll( '.wee-oc-box__panel' ).forEach( function ( panel ) {
				panel.hidden = panel.getAttribute( 'data-panel' ) !== tab.getAttribute( 'data-tab' );
			} );
			return;
		}
		var browse = event.target.closest( '.wee-oc-browse' );
		if ( browse && window.wp && window.wp.media ) {
			var input = browse.parentNode.querySelector( 'input' );
			var frame = window.wp.media( { multiple: false, library: { type: 'image' } } );
			frame.on( 'select', function () {
				input.value = frame.state().get( 'selection' ).first().toJSON().url;
				input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			} );
			frame.open();
		}
	} );
	box.addEventListener( 'input', function ( event ) {
		var pair = event.target.closest( '.wee-oc-range' );
		if ( pair ) {
			var other = pair.querySelector( event.target.type === 'range' ? 'input[type=number]' : 'input[type=range]' );
			other.value = event.target.value;
		}
		sync();
	} );
	box.addEventListener( 'change', sync );
	$( box ).find( '.wee-oc-color' ).wpColorPicker();
	sync();
}( window.jQuery ) );
