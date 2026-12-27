/* Layouts screens. */
( function () {
	'use strict';
	const root = document.querySelector( '.wee-ly' );
	if ( ! root || ! window.weeLayouts ) { return; }
	const cfg = window.weeLayouts;

	// Row selectors and bulk actions of the sections list.
	function on( b ) { return b.checked; }
	// wee-patch-1227: checkboxes.
	root.addEventListener( 'change', function ( e ) {
		const b = e.target.closest( '[data-select]' );
		if ( ! b ) { return; }
		const all = Array.from( root.querySelectorAll( '[data-select="all"]' ) );
		const rows = Array.from( root.querySelectorAll( '[data-select]:not([data-select="all"])' ) );
		if ( b.dataset.select === 'all' ) {
			rows.concat( all ).forEach( function ( x ) { x.checked = b.checked; } );
			return;
		}
		all.forEach( function ( x ) { x.checked = rows.every( on ); } );
	} );
	root.querySelectorAll( '.wee-ly-bulk' ).forEach( function ( bulk ) { // wee-patch-1413: top and bottom.
		bulk.addEventListener( 'submit', function () {
			bulk.querySelectorAll( 'input[name="ids[]"]' ).forEach( function ( i ) { i.remove(); } );
			root.querySelectorAll( '[data-select]' ).forEach( function ( b ) {
				if ( b.dataset.select === 'all' || ! on( b ) ) { return; }
				const i = document.createElement( 'input' );
				i.type = 'hidden';
				i.name = 'ids[]';
				i.value = b.dataset.select;
				bulk.appendChild( i );
			} );
		} );
	} );

	// wee-patch-1414: section settings in a popup.
	let opener = null;
	function closeSettings() {
		const open = root.querySelector( '.wee-ly-settings' );
		if ( ! open ) { return; }
		open.remove();
		if ( opener ) { opener.focus(); }
	}
	root.addEventListener( 'click', function ( e ) {
		const link = e.target.closest( '.wee-ly-settings-link' );
		if ( link && ! e.metaKey && ! e.ctrlKey && ! e.shiftKey ) {
			e.preventDefault();
			opener = link;
			fetch( link.href, { credentials: 'same-origin' } )
				.then( function ( r ) { return r.text(); } )
				.then( function ( html ) {
					const pop = new DOMParser().parseFromString( html, 'text/html' ).querySelector( '.wee-ly-settings' );
					if ( ! pop ) { throw new Error( 'settings' ); }
					closeSettings();
					root.appendChild( pop );
					pop.dispatchEvent( new CustomEvent( 'wee:tb-added', { bubbles: true } ) );
					pop.querySelector( '.wee-ly-settings-close' ).focus();
				} )
				.catch( function () { window.location.href = link.href; } );
			return;
		}
		if ( e.target.closest( '.wee-ly-settings-close' ) || e.target.classList.contains( 'wee-ly-settings' ) ) {
			e.preventDefault();
			closeSettings();
		}
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'Escape' ) { closeSettings(); }
	} );

	const grid = root.querySelector( '.wee-ly-grid' );
	if ( ! grid ) { return; }
	const modal = root.querySelector( '.wee-ly-modal' );
	let modalId = '';

	function send( data ) {
		const body = new URLSearchParams();
		body.set( 'action', cfg.action );
		body.set( 'nonce', cfg.nonce );
		Object.keys( data ).forEach( function ( k ) {
			if ( Array.isArray( data[ k ] ) ) { data[ k ].forEach( function ( v ) { body.append( k + '[]', v ); } ); } else { body.set( k, data[ k ] ); }
		} );
		return fetch( cfg.url, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( r ) { return r.json(); } )
			.then( function ( r ) {
				if ( ! r || ! r.success ) { throw new Error( 'save' ); }
				if ( r.data.grid !== undefined ) { grid.innerHTML = r.data.grid; }
				return r.data;
			} )
			.catch( function ( e ) { window.alert( cfg.error ); throw e; } );
	}

	root.querySelector( '.wee-ly-new' ).addEventListener( 'submit', function ( e ) {
		e.preventDefault();
		const form = e.target;
		send( { op: 'create', title: form.title.value } ).then( function () { form.reset(); } );
	} );

	root.querySelector( '.wee-ly-order' ).addEventListener( 'click', function () {
		send( { op: 'order', order: Array.from( grid.querySelectorAll( '.wee-ly-box' ) ).map( function ( b ) { return b.dataset.id; } ).filter( function ( id ) { return id !== 'global'; } ) } );
	} );

	function closePickers() {
		grid.querySelectorAll( '.wee-ly-pick, .wee-ly-confirm' ).forEach( function ( p ) { p.hidden = true; } );
		grid.querySelectorAll( '.wee-ly-back' ).forEach( function ( b ) { b.remove(); } );
	}

	function openPicker( box, slot ) {
		closePickers();
		const pick = box.querySelector( '.wee-ly-pick' );
		pick.dataset.slot = slot;
		pick.hidden = false;
		tab( pick, 'new' );
		const back = document.createElement( 'button' );
		back.type = 'button';
		back.className = 'wee-ly-ic wee-ly-back';
		back.setAttribute( 'aria-label', 'Back' );
		back.innerHTML = '<span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span>';
		box.querySelector( '.wee-ly-head' ).prepend( back );
	}

	function tab( pick, name ) {
		pick.querySelectorAll( '.wee-ly-tabs button' ).forEach( function ( b ) { b.classList.toggle( 'is-current', b.dataset.tab === name ); } );
		pick.querySelectorAll( '[data-pane]' ).forEach( function ( p ) { p.hidden = p.dataset.pane !== name; } );
		if ( name !== 'old' ) { return; }
		const pane = pick.querySelector( '[data-pane="old"]' );
		send( { op: 'sections', slot: pick.dataset.slot } ).then( function ( data ) {
			pane.textContent = data.sections.length ? '' : data.none;
			data.sections.forEach( function ( s ) {
				const b = document.createElement( 'button' );
				b.type = 'button';
				b.className = 'wee-ly-existing';
				b.dataset.section = s.id;
				b.textContent = s.title;
				pane.appendChild( b );
			} );
		} );
	}

	function openModal( box ) {
		modalId = box.dataset.id;
		const rules = JSON.parse( box.dataset.rules || '[]' );
		modal.querySelectorAll( '.wee-ly-opt' ).forEach( function ( opt ) {
			opt.querySelectorAll( 'button' ).forEach( function ( b ) {
				const on = rules.some( function ( r ) { return r.type === opt.dataset.type && r.value === opt.dataset.value && r.mode === b.dataset.mode; } );
				b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			} );
		} );
		modal.hidden = false;
	}

	function saveRules() {
		const rules = [];
		modal.querySelectorAll( '.wee-ly-opt button[aria-pressed="true"]' ).forEach( function ( b ) {
			const opt = b.parentElement;
			rules.push( { mode: b.dataset.mode, type: opt.dataset.type, value: opt.dataset.value } );
		} );
		const note = modal.querySelector( '.wee-ly-saving' );
		note.hidden = false;
		send( { op: 'rules', id: modalId, rules: JSON.stringify( rules ) } ).finally( function () { note.hidden = true; } );
	}

	modal.addEventListener( 'click', function ( e ) {
		if ( e.target === modal || e.target.closest( '.wee-ly-close' ) ) { modal.hidden = true; return; }
		const tabButton = e.target.closest( '.wee-ly-modal__tabs button' );
		if ( tabButton ) {
			modal.querySelectorAll( '.wee-ly-modal__tabs button' ).forEach( function ( b ) { b.classList.toggle( 'is-current', b === tabButton ); } );
			modal.querySelectorAll( '.wee-ly-modal__pane' ).forEach( function ( p ) { p.hidden = p.dataset.pane !== tabButton.dataset.tab; } );
			return;
		}
		const choice = e.target.closest( '.wee-ly-opt button' );
		if ( choice ) {
			const on = choice.getAttribute( 'aria-pressed' ) !== 'true';
			choice.parentElement.querySelectorAll( 'button' ).forEach( function ( b ) { b.setAttribute( 'aria-pressed', 'false' ); } );
			choice.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			saveRules();
		}
	} );
	document.addEventListener( 'keydown', function ( e ) { if ( e.key === 'Escape' ) { modal.hidden = true; closePickers(); } } );

	grid.addEventListener( 'click', function ( e ) {
		const box = e.target.closest( '.wee-ly-box' );
		if ( ! box ) { return; }
		const id = box.dataset.id;
		const slot = e.target.closest( '.wee-ly-slot' );
		if ( e.target.closest( '.wee-ly-back' ) ) { closePickers(); return; }
		if ( e.target.closest( '.wee-ly-unlink' ) ) { send( { op: 'unassign', id: id, slot: slot.dataset.slot } ); return; }
		if ( slot && ! slot.classList.contains( 'is-active' ) ) { openPicker( box, slot.dataset.slot ); return; }
		const tabButton = e.target.closest( '.wee-ly-tabs button' );
		if ( tabButton ) { tab( box.querySelector( '.wee-ly-pick' ), tabButton.dataset.tab ); return; }
		const existing = e.target.closest( '.wee-ly-existing' );
		if ( existing ) { send( { op: 'assign', id: id, slot: box.querySelector( '.wee-ly-pick' ).dataset.slot, section: existing.dataset.section } ); return; }
		if ( e.target.closest( '.wee-ly-cog, .wee-ly-cond' ) ) { openModal( box ); return; }
		if ( e.target.closest( '.wee-ly-remove' ) ) { closePickers(); box.querySelector( '.wee-ly-confirm' ).hidden = false; return; }
		if ( e.target.closest( '.wee-ly-no' ) ) { closePickers(); return; }
		if ( e.target.closest( '.wee-ly-yes' ) ) { send( { op: 'delete', id: id } ); }
	} );

	grid.addEventListener( 'submit', function ( e ) {
		e.preventDefault();
		const box = e.target.closest( '.wee-ly-box' );
		// Opened now, while the click still allows a new tab.
		const win = window.open( '', '_blank' );
		send( { op: 'new_section', id: box.dataset.id, slot: box.querySelector( '.wee-ly-pick' ).dataset.slot, title: e.target.title.value } )
			.then( function ( data ) { if ( win ) { win.location = data.edit; } else { window.location = data.edit; } } )
			.catch( function () { if ( win ) { win.close(); } } );
	} );

	grid.addEventListener( 'change', function ( e ) {
		if ( e.target.classList.contains( 'wee-ly-title' ) ) { send( { op: 'rename', id: e.target.closest( '.wee-ly-box' ).dataset.id, title: e.target.value } ); }
	} );

	// Drag by the move handle only, so the name stays selectable.
	let dragged = null;
	grid.addEventListener( 'pointerdown', function ( e ) {
		const handle = e.target.closest( '.wee-ly-drag' );
		if ( handle ) { handle.closest( '.wee-ly-box' ).draggable = true; }
	} );
	grid.addEventListener( 'dragstart', function ( e ) {
		dragged = e.target.closest( '.wee-ly-box' );
		e.dataTransfer.setData( 'text/plain', dragged.dataset.id );
		e.dataTransfer.effectAllowed = 'move';
	} );
	grid.addEventListener( 'dragover', function ( e ) {
		const over = e.target.closest( '.wee-ly-box' );
		if ( ! dragged || ! over ) { return; }
		e.preventDefault();
		if ( over === dragged || over.dataset.id === 'global' ) { return; }
		const after = Array.from( grid.children ).indexOf( dragged ) < Array.from( grid.children ).indexOf( over );
		grid.insertBefore( dragged, after ? over.nextSibling : over );
	} );
	grid.addEventListener( 'drop', function ( e ) { e.preventDefault(); } );
	grid.addEventListener( 'dragend', function () { if ( dragged ) { dragged.draggable = false; dragged = null; } } );
}() );
