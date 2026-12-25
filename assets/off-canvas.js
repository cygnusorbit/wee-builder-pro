/* Off Canvas list: row selectors and bulk actions. */
( function () {
	'use strict';
	const form = document.querySelector( '.wee-oc' );
	if ( ! form ) { return; }
	function on( b ) { return b.checked; }
	function rows() { return Array.from( form.querySelectorAll( '[data-select]:not([data-select="all"])' ) ); }
	// wee-patch-1227: checkboxes.
	form.addEventListener( 'change', function ( e ) {
		const b = e.target.closest( '[data-select]' );
		if ( ! b ) { return; }
		if ( b.dataset.select === 'all' ) {
			form.querySelectorAll( '[data-select]' ).forEach( function ( x ) { x.checked = b.checked; } );
			return;
		}
		const every = rows().every( on );
		form.querySelectorAll( '[data-select="all"]' ).forEach( function ( x ) { x.checked = every; } );
	} );
	form.addEventListener( 'submit', function () {
		form.querySelectorAll( 'input[name="ids[]"]' ).forEach( function ( i ) { i.remove(); } );
		rows().filter( on ).forEach( function ( b ) {
			const i = document.createElement( 'input' );
			i.type = 'hidden';
			i.name = 'ids[]';
			i.value = b.dataset.select;
			form.appendChild( i );
		} );
	} );
}() );

/* wee-patch-1226: row arrow on narrow screens. */
document.addEventListener( 'click', function ( e ) {
	const b = e.target.closest( '.wee-oc__expand' );
	if ( ! b ) { return; }
	const open = b.getAttribute( 'aria-expanded' ) !== 'true';
	b.setAttribute( 'aria-expanded', String( open ) );
	b.closest( 'tr' ).classList.toggle( 'is-open', open );
} );
