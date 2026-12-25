/* Sliders screens: confirm delete, narrow row details, slide option visibility, pickers (patch 1235). */
( function ( $ ) {
	$( document ).on( 'click', '.wee-sld-confirm', function () {
		return window.confirm( this.dataset.confirm );
	} );

	// wee-patch-1249: copy a shortcode; plain http has no clipboard API.
	$( document ).on( 'click', '.wee-sld-copy', function () {
		const button = this;
		const text = button.previousElementSibling.textContent;
		const label = button.dataset.label || button.textContent;
		button.dataset.label = label;
		const done = () => {
			button.textContent = button.dataset.done;
			window.setTimeout( () => {
				button.textContent = label;
			}, 1500 );
		};
		const fallback = () => {
			const area = document.createElement( 'textarea' );
			area.value = text;
			document.body.appendChild( area );
			area.select();
			if ( document.execCommand( 'copy' ) ) {
				done();
			}
			area.remove();
		};
		if ( window.navigator.clipboard ) {
			window.navigator.clipboard.writeText( text ).then( done, fallback );
		} else {
			fallback();
		}
	} );

	// wee-patch-1248: open and close the Add Slider form.
	$( document ).on( 'click', '.wee-sld-toggle', function () {
		const panel = document.getElementById( this.getAttribute( 'aria-controls' ) );
		panel.hidden = ! panel.hidden;
		this.setAttribute( 'aria-expanded', String( ! panel.hidden ) );
		if ( ! panel.hidden ) {
			panel.querySelector( 'input[type="text"]' ).focus();
		}
	} );

	const box = document.querySelector( '.wee-slide' );
	if ( ! box ) {
		return;
	}
	const sync = () => {
		box.querySelectorAll( '[data-show]' ).forEach( ( el ) => {
			const [ key, values ] = el.dataset.show.split( ':' );
			const on = box.querySelector( 'input[data-key="' + key + '"]:checked' );
			el.hidden = ! on || ! values.split( ' ' ).includes( on.value );
		} );
	};
	box.addEventListener( 'change', sync );
	sync();

	$( '.wee-slide__color' ).wpColorPicker();

	$( box ).on( 'click', '.wee-slide__upload', function () {
		const target = document.getElementById( this.dataset.target );
		const frame = window.wp.media( { library: { type: this.dataset.type }, multiple: false } );
		frame.on( 'select', () => {
			target.value = frame.state().get( 'selection' ).first().get( 'url' );
		} );
		frame.open();
	} );
} )( window.jQuery );
