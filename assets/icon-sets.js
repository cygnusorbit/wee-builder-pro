/* Edit Icon Set: pick or drop an Icomoon zip. */
( function () {
	'use strict';
	const drop = document.querySelector( '.wee-ico__drop' );
	if ( ! drop ) { return; }
	const file = drop.querySelector( '.wee-ico__file' );
	const msg = drop.querySelector( '.wee-ico__msg' );
	function send( f ) {
		if ( ! f ) { return; }
		const body = new FormData();
		body.set( 'action', 'wee_icon_upload' );
		body.set( 'id', drop.dataset.id );
		body.set( '_ajax_nonce', drop.dataset.nonce );
		body.set( 'zip', f );
		msg.textContent = '…';
		fetch( window.ajaxurl, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( r ) { return r.json(); } )
			.then( function ( r ) {
				if ( r.success ) { window.location.reload(); return; }
				msg.textContent = r.data;
			} )
			.catch( function ( e ) { msg.textContent = e.message; } );
	}
	drop.querySelector( '.wee-ico__pick' ).addEventListener( 'click', function () { file.click(); } );
	file.addEventListener( 'change', function () { send( file.files[ 0 ] ); file.value = ''; } );
	[ 'dragover', 'drop' ].forEach( function ( type ) {
		drop.addEventListener( type, function ( e ) {
			e.preventDefault();
			e.stopPropagation();
			if ( type === 'drop' ) { send( e.dataTransfer.files[ 0 ] ); }
		} );
	} );
}() );
