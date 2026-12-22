/*
 * Value pickers for display conditions (ES5; Chrome, Safari, Firefox, Edge).
 * Shared by the editor's conditions widget and the Theme Builder screen.
 *
 *   weeProPicker.valueControl( kind, value, onChange ) -> HTMLElement
 *
 * kind: none | post_type | role | id | user | term. Search kinds (id, user,
 * term) query wee-builder-pro/v1/lookup and keep the label of the chosen item.
 */
( function ( w, d ) {
	'use strict';

	var cfg = w.weeProConditions || { rest: '', nonce: '', types: [], postTypes: [], roles: [], i18n: {} };
	var t = cfg.i18n || {};
	var LOOKUP_KIND = { id: 'post', user: 'user', term: 'term' };

	function text( key, fallback ) {
		return typeof t[ key ] === 'string' ? t[ key ] : fallback;
	}

	function make( tag, cls, label ) {
		var node = d.createElement( tag );
		if ( cls ) {
			node.className = cls;
		}
		if ( label ) {
			node.textContent = label;
		}
		return node;
	}

	function lookup( kind, params ) {
		var query = [ 'kind=' + encodeURIComponent( kind ) ];
		Object.keys( params ).forEach( function ( key ) {
			query.push( encodeURIComponent( key ) + '=' + encodeURIComponent( params[ key ] ) );
		} );
		return w.fetch( cfg.rest + 'lookup?' + query.join( '&' ), { credentials: 'same-origin', headers: { 'X-WP-Nonce': cfg.nonce } } )
			.then( function ( response ) {
				return response.ok ? response.json() : [];
			} )
			.then( function ( items ) {
				return Array.isArray( items ) ? items : [];
			} )
			.catch( function () {
				return [];
			} );
	}

	function selectControl( options, value, onChange ) {
		var select = make( 'select', 'wee-pro-pick__select' );
		var blank = make( 'option', '', text( 'choose', 'Choose…' ) );
		blank.value = '';
		select.appendChild( blank );
		options.forEach( function ( option ) {
			var node = make( 'option', '', option.label );
			node.value = option.value;
			select.appendChild( node );
		} );
		select.value = value || '';
		select.addEventListener( 'change', function () {
			onChange( select.value );
		} );
		return select;
	}

	function searchControl( kind, value, onChange ) {
		var wrap = make( 'div', 'wee-pro-pick__search' );
		var input = make( 'input', 'wee-pro-pick__input' );
		var list = make( 'ul', 'wee-pro-pick__results' );
		var timer = null;
		var serial = 0;

		input.type = 'search';
		input.autocomplete = 'off';
		input.placeholder = text( 'search', 'Search…' );
		input.setAttribute( 'aria-label', text( 'search', 'Search…' ) );
		list.setAttribute( 'role', 'listbox' );
		list.hidden = true;
		wrap.appendChild( input );
		wrap.appendChild( list );

		function close() {
			list.hidden = true;
			list.textContent = '';
		}

		function show( items ) {
			list.textContent = '';
			if ( ! items.length ) {
				var none = make( 'li', 'wee-pro-pick__none', text( 'none', 'Nothing found' ) );
				list.appendChild( none );
			}
			items.forEach( function ( item ) {
				var li = make( 'li' );
				var button = make( 'button', 'wee-pro-pick__option' );
				button.type = 'button';
				button.setAttribute( 'role', 'option' );
				button.appendChild( make( 'span', 'wee-pro-pick__label', item.label ) );
				if ( item.hint ) {
					button.appendChild( make( 'span', 'wee-pro-pick__hint', item.hint ) );
				}
				button.addEventListener( 'click', function () {
					input.value = item.label;
					close();
					onChange( item.value );
				} );
				li.appendChild( button );
				list.appendChild( li );
			} );
			list.hidden = false;
		}

		function search() {
			var mine = ++serial;
			lookup( LOOKUP_KIND[ kind ], { q: input.value } ).then( function ( items ) {
				if ( mine === serial ) {
					show( items );
				}
			} );
		}

		input.addEventListener( 'input', function () {
			clearTimeout( timer );
			timer = setTimeout( search, 250 );
		} );
		input.addEventListener( 'focus', function () {
			if ( ! input.value || input.value === input.getAttribute( 'data-label' ) ) {
				search();
			}
		} );
		input.addEventListener( 'keydown', function ( event ) {
			if ( event.key === 'Escape' ) {
				close();
			}
		} );
		d.addEventListener( 'click', function ( event ) {
			if ( ! wrap.contains( event.target ) ) {
				close();
			}
		} );

		if ( value ) {
			input.value = value;
			lookup( LOOKUP_KIND[ kind ], { value: value } ).then( function ( items ) {
				if ( items.length ) {
					input.value = items[ 0 ].label;
					input.setAttribute( 'data-label', items[ 0 ].label );
				}
			} );
		}

		return wrap;
	}

	function valueControl( kind, value, onChange ) {
		if ( kind === 'post_type' ) {
			return selectControl( cfg.postTypes || [], value, onChange );
		}
		if ( kind === 'demo' ) {
			return selectControl( cfg.demos || [], value, onChange );
		}
		if ( kind === 'role' ) {
			return selectControl( cfg.roles || [], value, onChange );
		}
		if ( LOOKUP_KIND[ kind ] ) {
			return searchControl( kind, value, onChange );
		}
		return make( 'span', 'wee-pro-pick__none-needed' );
	}

	function kindOf( type ) {
		var found = ( cfg.types || [] ).filter( function ( item ) {
			return item.type === type;
		} )[ 0 ];
		return found ? found.kind : 'none';
	}

	w.weeProPicker = { valueControl: valueControl, kindOf: kindOf, make: make, text: text, config: cfg };
}( window, document ) );
