/*
 * The settings form of the "WordPress Widget" element (ES5; Chrome, Safari, Firefox, Edge).
 * Registered as a field widget: weeBuilder.fieldWidgets[ 'wee-pro-wp-widget' ]( element, { field, value, onChange } ).
 * The value is a JSON string { "class": "WP_Widget_Search", "instance": { ... } }; the form is the
 * widget's own form (WP_Widget::form), loaded from the server. wee-patch-880.
 */
( function ( w ) {
	'use strict';

	var cfg = w.weeProWpWidgets;
	if ( ! cfg ) {
		return;
	}

	w.weeBuilder = w.weeBuilder || {};
	w.weeBuilder.fieldWidgets = w.weeBuilder.fieldWidgets || {};

	var toggles = 0;
	var NAME = /^widget-[^\[]+\[[^\]]*\]\[([^\]]+)\](\[\])?$/;

	function make( tag, cls, text ) {
		var node = w.document.createElement( tag );
		if ( cls ) {
			node.className = cls;
		}
		if ( text ) {
			node.textContent = text;
		}
		return node;
	}

	function parse( value ) {
		try {
			var data = JSON.parse( typeof value === 'string' ? value : '{}' );
			return {
				cls: data && typeof data.class === 'string' ? data.class : '',
				instance: data && data.instance && typeof data.instance === 'object' && ! Array.isArray( data.instance ) ? data.instance : {}
			};
		} catch ( e ) {
			return { cls: '', instance: {} };
		}
	}

	// Read every field of the widget form into { key: value }.
	function collect( box ) {
		var out = {};
		Array.prototype.forEach.call( box.querySelectorAll( '[name]' ), function ( el ) {
			var m = NAME.exec( el.getAttribute( 'name' ) || '' );
			if ( ! m || el.disabled ) {
				return;
			}
			var key = m[ 1 ];
			var list = !! m[ 2 ];
			if ( ( el.type === 'checkbox' || el.type === 'radio' ) && ! el.checked ) {
				return;
			}
			if ( el.tagName === 'SELECT' && el.multiple ) {
				out[ key ] = Array.prototype.filter.call( el.options, function ( o ) { return o.selected; } ).map( function ( o ) { return o.value; } );
				return;
			}
			if ( list ) {
				out[ key ] = ( out[ key ] || [] ).concat( el.value );
			} else {
				out[ key ] = el.value;
			}
		} );
		return out;
	}

	// Skin the server-rendered form like the other panel fields; every on/off box becomes a slide toggle. wee-patch-881
	function skin( box ) {
		Array.prototype.forEach.call( box.querySelectorAll( 'input, select, textarea' ), function ( el ) {
			var kind = el.type;
			if ( kind === 'checkbox' ) {
				toggle( box, el );
			} else if ( kind !== 'radio' && kind !== 'hidden' && kind !== 'submit' && kind !== 'button' ) {
				el.className = ( el.className ? el.className + ' ' : '' ) + 'wee-input';
			}
		} );
		Array.prototype.forEach.call( box.querySelectorAll( 'label' ), function ( el ) {
			if ( ! el.hidden ) {
				el.className = ( el.className ? el.className + ' ' : '' ) + 'wee-field__label';
			}
		} );
	}

	function toggle( box, input ) {
		var label = input.id ? box.querySelector( 'label[for="' + input.id + '"]' ) : null;
		var wrap = make( 'div', 'wee-toggle' + ( input.checked ? ' is-on' : '' ) );
		var text = make( 'span', 'wee-toggle__label', label ? label.textContent : '' );
		var button = make( 'button', 'wee-toggle__switch' );
		var track = make( 'span', 'wee-toggle__track' );
		var id = 'wee-wpw-t' + ( ++toggles );
		text.id = id;
		button.type = 'button';
		button.setAttribute( 'role', 'switch' );
		button.setAttribute( 'aria-checked', input.checked ? 'true' : 'false' );
		button.setAttribute( 'aria-labelledby', id );
		track.setAttribute( 'aria-hidden', 'true' );
		track.appendChild( make( 'span', 'wee-toggle__thumb' ) );
		button.appendChild( track );
		wrap.appendChild( text );
		wrap.appendChild( button );
		button.addEventListener( 'click', function () {
			input.checked = ! input.checked;
			button.setAttribute( 'aria-checked', input.checked ? 'true' : 'false' );
			wrap.className = 'wee-toggle' + ( input.checked ? ' is-on' : '' );
			input.dispatchEvent( new w.Event( 'change', { bubbles: true } ) );
		} );
		input.hidden = true;
		if ( label ) {
			label.hidden = true;
		}
		input.parentNode.insertBefore( wrap, input );
	}

	w.weeBuilder.fieldWidgets[ 'wee-pro-wp-widget' ] = function ( host, options ) {
		var state = parse( options.value );
		var root = make( 'div', 'wee-wpw' );
		var picker = make( 'select', 'wee-input wee-wpw__class' );
		var box = make( 'div', 'wee-wpw__form' );
		var timer = 0;
		var token = 0;
		var chosen = make( 'option', '', cfg.i18n.choose );
		chosen.value = '';
		picker.appendChild( chosen );
		cfg.classes.forEach( function ( item ) {
			var opt = make( 'option', '', item.label );
			opt.value = item.value;
			picker.appendChild( opt );
		} );
		picker.value = state.cls;
		root.appendChild( picker );
		root.appendChild( box );
		host.appendChild( root );

		function emit() {
			options.onChange( JSON.stringify( { 'class': state.cls, instance: state.instance } ) );
		}

		function load() {
			var mine = ++token;
			box.textContent = '';
			if ( ! state.cls ) {
				return;
			}
			w.fetch( cfg.rest + 'wp-widget-form', {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
				body: JSON.stringify( { 'class': state.cls, instance: state.instance } )
			} ).then( function ( r ) {
				return r.ok ? r.json() : Promise.reject( new Error( String( r.status ) ) );
			} ).then( function ( data ) {
				if ( mine !== token ) {
					return;
				}
				if ( data.html ) {
					box.innerHTML = data.html;
					skin( box );
				} else {
					box.appendChild( make( 'p', 'wee-panel__empty', cfg.i18n.none ) );
				}
			} ).catch( function () {
				if ( mine === token ) {
					box.appendChild( make( 'p', 'wee-panel__empty', cfg.i18n.failed ) );
				}
			} );
		}

		function changed() {
			w.clearTimeout( timer );
			timer = w.setTimeout( function () {
				state.instance = collect( box );
				emit();
			}, 250 );
		}

		picker.addEventListener( 'change', function () {
			state.cls = picker.value;
			state.instance = {};
			emit();
			load();
		} );
		box.addEventListener( 'input', changed );
		box.addEventListener( 'change', changed );
		load();

		return function () {
			w.clearTimeout( timer );
			token++;
		};
	};
}( window ) );
