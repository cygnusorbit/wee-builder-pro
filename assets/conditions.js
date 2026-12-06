/*
 * The "Display conditions" control of the Wee-Builder editor's Settings tab
 * (ES5; Chrome, Safari, Firefox, Edge). Registered as a field widget:
 * weeBuilder.fieldWidgets[ 'wee-pro-conditions' ]( element, { field, value, onChange } ).
 */
( function ( w ) {
	'use strict';

	var P = w.weeProPicker;
	if ( ! P ) {
		return;
	}

	w.weeBuilder = w.weeBuilder || {};
	w.weeBuilder.fieldWidgets = w.weeBuilder.fieldWidgets || {};

	function clone( rules ) {
		return ( Array.isArray( rules ) ? rules : [] ).map( function ( rule ) {
			return { mode: rule.mode === 'exclude' ? 'exclude' : 'include', type: String( rule.type || '' ), value: String( rule.value || '' ) };
		} );
	}

	function option( select, value, label ) {
		var node = P.make( 'option', '', label );
		node.value = value;
		select.appendChild( node );
	}

	w.weeBuilder.fieldWidgets[ 'wee-pro-conditions' ] = function ( host, options ) {
		var rules = clone( options.value );
		var root = P.make( 'div', 'wee-pro-cond' );
		host.appendChild( root );

		function emit() {
			options.onChange( rules.filter( function ( rule ) {
				return rule.type !== '';
			} ) );
		}

		function draw() {
			root.textContent = '';

			rules.forEach( function ( rule, index ) {
				var row = P.make( 'div', 'wee-pro-cond__row' );

				var mode = P.make( 'select', 'wee-pro-cond__mode' );
				mode.setAttribute( 'aria-label', P.text( 'mode', 'Include or exclude' ) );
				option( mode, 'include', P.text( 'include', 'Include' ) );
				option( mode, 'exclude', P.text( 'exclude', 'Exclude' ) );
				mode.value = rule.mode;
				mode.addEventListener( 'change', function () {
					rule.mode = mode.value;
					emit();
				} );

				var type = P.make( 'select', 'wee-pro-cond__type' );
				type.setAttribute( 'aria-label', P.text( 'condition', 'Condition' ) );
				option( type, '', P.text( 'choose', 'Choose…' ) );
				P.config.types.forEach( function ( item ) {
					option( type, item.type, item.label );
				} );
				type.value = rule.type;
				type.addEventListener( 'change', function () {
					rule.type = type.value;
					rule.value = '';
					emit();
					draw();
				} );

				var remove = P.make( 'button', 'wee-pro-cond__remove', '×' );
				remove.type = 'button';
				remove.setAttribute( 'aria-label', P.text( 'remove', 'Remove condition' ) );
				remove.addEventListener( 'click', function () {
					rules.splice( index, 1 );
					emit();
					draw();
				} );

				row.appendChild( mode );
				row.appendChild( type );
				row.appendChild( P.valueControl( P.kindOf( rule.type ), rule.value, function ( value ) {
					rule.value = value;
					emit();
				} ) );
				row.appendChild( remove );
				root.appendChild( row );
			} );

			if ( ! rules.length ) {
				root.appendChild( P.make( 'p', 'wee-pro-cond__empty', P.text( 'empty', 'No conditions yet: this template is not shown anywhere.' ) ) );
			}

			var add = P.make( 'button', 'wee-pro-cond__add', P.text( 'add', 'Add condition' ) );
			add.type = 'button';
			add.addEventListener( 'click', function () {
				rules.push( { mode: 'include', type: '', value: '' } );
				draw();
			} );
			root.appendChild( add );
		}

		draw();

		return function () {
			root.textContent = '';
		};
	};
}( window ) );
