/* Off Canvas on the site: open, close, links, triggers and display rules. */
( function () {
	'use strict';
	var items = {};
	var push = null;

	function store( area ) {
		return {
			get: function ( key ) {
				try {
					return window[ area ].getItem( key );
				} catch ( e ) {
					return null;
				}
			},
			set: function ( key, value ) {
				try {
					window[ area ].setItem( key, value );
				} catch ( e ) {}
			}
		};
	}
	var local = store( 'localStorage' );
	var session = store( 'sessionStorage' );
	function data( id ) {
		try {
			return JSON.parse( local.get( 'wee_oc_' + id ) ) || {};
		} catch ( e ) {
			return {};
		}
	}
	function remember( id, key, value ) {
		var all = data( id );
		all[ key ] = value;
		local.set( 'wee_oc_' + id, JSON.stringify( all ) );
	}

	/* One animation as Web Animations keyframes, from hidden to shown. */
	function frames( name, dir, bar ) {
		var axis = dir === 'left' || dir === 'right' ? 'X' : 'Y';
		var sign = dir === 'left' || dir === 'top' ? -1 : 1;
		function move( amount ) {
			return dir === 'static' || dir === '' ? 'none' : 'translate' + axis + '(' + ( sign < 0 ? '-' : '' ) + amount + ')';
		}
		var full = bar ? '100%' : ( axis === 'X' ? '100vw' : '100vh' );
		var none = { transform: 'none', opacity: 1 };
		switch ( name ) {
			case 'fade':
				return [ { transform: bar ? 'none' : move( '100px' ), opacity: 0 }, none ];
			case 'slide':
				return [ { transform: move( full ), opacity: 1 }, none ];
			case 'slideShort':
				return bar ? [ { transform: move( '100%' ), opacity: 1 }, none ] : [ { transform: move( '50px' ), opacity: 0 }, none ];
			case 'zoom':
				return [ { transform: move( '100px' ) + ( dir === 'static' || dir === '' ? '' : ' ' ) + 'scale(.3)', opacity: 0 }, none ].map( function ( f ) {
					f.transform = f.transform.replace( 'nonescale', 'scale' );
					return f;
				} );
			case 'bounce':
				return [
					{ transform: dir === 'static' || dir === '' ? 'scale(.3)' : move( full ), opacity: 0, offset: 0 },
					{ transform: dir === 'static' || dir === '' ? 'scale(1.08)' : 'translate' + axis + '(' + ( -sign * 20 ) + 'px)', opacity: 1, offset: 0.6 },
					{ transform: dir === 'static' || dir === '' ? 'scale(.95)' : 'translate' + axis + '(' + ( sign * 8 ) + 'px)', opacity: 1, offset: 0.8 },
					{ transform: 'none', opacity: 1, offset: 1 }
				];
			case 'flash':
				return [ { opacity: 1 }, { opacity: 0 }, { opacity: 1 }, { opacity: 0 }, { opacity: 1 } ];
			case 'rubberBand':
				return [ { transform: 'none' }, { transform: 'scale(1.25,.75)' }, { transform: 'scale(.75,1.25)' }, { transform: 'scale(1.15,.85)' }, { transform: 'none' } ];
			case 'shake':
				return [ 0, -10, 10, -10, 10, -10, 10, 0 ].map( function ( x ) {
					return { transform: 'translateX(' + x + 'px)' };
				} );
			case 'flipinx':
			case 'flipOutX':
				return [ { transform: 'perspective(400px) rotateX(90deg)', opacity: 0 }, { transform: 'perspective(400px) rotateX(0)', opacity: 1 } ];
			case 'flipiny':
			case 'flipOutY':
				return [ { transform: 'perspective(400px) rotateY(90deg)', opacity: 0 }, { transform: 'perspective(400px) rotateY(0)', opacity: 1 } ];
			case 'lightspeedin':
			case 'lightSpeedOut':
				return [ { transform: 'translateX(100%) skewX(-30deg)', opacity: 0 }, { transform: 'none', opacity: 1 } ];
		}
		return null;
	}

	function animate( item, way ) {
		var spec = item.cfg[ way ];
		var list = spec.name ? frames( spec.name, spec.dir, item.cfg.type === 'sliding-bar' ) : null;
		var calm = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		if ( !list || calm || !item.panel.animate ) {
			return 0;
		}
		var ms = Math.max( 100, spec.speed * 1000 );
		item.panel.animate( way === 'exit' ? list.slice().reverse() : list, { duration: ms, easing: spec.timing, fill: way === 'exit' ? 'forwards' : 'none' } );
		return ms;
	}

	/* Sliding bar "Push": the page makes room for the bar. */
	function shift( item, open ) {
		if ( item.cfg.type !== 'sliding-bar' || item.cfg.transition !== 'push' || item.cfg.position === 'bottom' ) {
			return;
		}
		var page = document.querySelector( '.wp-site-blocks, #page' ) || document.body;
		var side = item.cfg.position;
		var size = side === 'top' ? item.panel.offsetHeight : item.panel.offsetWidth;
		var speed = item.cfg[ open ? 'enter' : 'exit' ].speed;
		page.style.transition = 'margin ' + speed + 's';
		if ( side === 'top' ) {
			page.style.marginTop = open ? size + 'px' : '';
		} else {
			page.style.marginLeft = open ? ( side === 'left' ? size : -size ) + 'px' : '';
		}
		push = open ? item : null;
	}

	function links( id ) {
		return document.querySelectorAll( 'a[href$="#wee-oc__' + id + '"]' );
	}

	function open( id, count ) {
		var item = items[ id ];
		if ( !item || item.open || !deviceOk( item ) ) {
			return;
		}
		item.open = true;
		item.last = document.activeElement;
		clearTimeout( item.hide );
		var el = item.el;
		var top = 0;
		Object.keys( items ).forEach( function ( other ) {
			if ( items[ other ] !== item && items[ other ].open ) {
				top = Math.max( top, parseInt( window.getComputedStyle( items[ other ].el ).zIndex, 10 ) || 0 );
			}
		} );
		el.style.zIndex = '';
		el.hidden = false;
		el.classList.remove( 'is-closing' );
		if ( top >= ( parseInt( window.getComputedStyle( el ).zIndex, 10 ) || 0 ) ) {
			el.style.zIndex = top + 1;
		}
		item.panel.getAnimations && item.panel.getAnimations().forEach( function ( a ) {
			a.cancel();
		} );
		void el.offsetWidth;
		el.classList.add( 'is-open' );
		animate( item, 'enter' );
		shift( item, true );
		links( id ).forEach( function ( a ) {
			a.classList.add( 'wee-oc-active' );
		} );
		if ( item.cfg.overlay === 'yes' && item.cfg.overlay_page_scrollbar === 'no' ) {
			document.documentElement.style.overflow = 'hidden';
		}
		if ( item.cfg.type === 'popup' && item.cfg.overlay === 'yes' ) {
			item.panel.focus( { preventScroll: true } );
		}
		remember( id, 'last', Date.now() );
		if ( count !== false ) {
			remember( id, 'opens', ( data( id ).opens || 0 ) + 1 );
		}
		var after = parseFloat( item.cfg.auto_close_after_time );
		if ( after ) {
			item.auto = setTimeout( function () {
				close( id );
			}, after * 1000 );
		}
		var wait = parseFloat( item.cfg.show_close_button_after_time );
		if ( wait && item.button ) {
			item.reveal = setTimeout( function () {
				item.button.classList.remove( 'is-waiting' );
			}, wait * 1000 );
		}
	}

	function close( id ) {
		var item = items[ id ];
		if ( !item || !item.open ) {
			return;
		}
		item.open = false;
		clearTimeout( item.auto );
		clearTimeout( item.reveal );
		var ms = Math.max( animate( item, 'exit' ), 250 );
		item.el.style.setProperty( '--wee-oc-out', ms + 'ms' );
		item.el.classList.remove( 'is-open' );
		item.el.classList.add( 'is-closing' );
		item.hide = setTimeout( function () {
			item.el.hidden = true;
			item.el.classList.remove( 'is-closing' );
			if ( item.button && item.cfg.show_close_button_after_time ) {
				item.button.classList.add( 'is-waiting' );
			}
			item.panel.querySelectorAll( 'video, audio' ).forEach( function ( media ) {
				media.pause();
			} );
		}, ms );
		shift( item, false );
		links( id ).forEach( function ( a ) {
			a.classList.remove( 'wee-oc-active' );
		} );
		if ( !Object.keys( items ).some( function ( k ) {
			return items[ k ].open && items[ k ].cfg.overlay === 'yes' && items[ k ].cfg.overlay_page_scrollbar === 'no';
		} ) ) {
			document.documentElement.style.overflow = '';
		}
		if ( item.el.contains( document.activeElement ) && item.last && item.last.focus ) {
			item.last.focus( { preventScroll: true } );
		}
		remember( id, 'closed', true );
		if ( window.location.hash.indexOf( 'oc__' + id ) !== -1 && window.history.replaceState ) {
			window.history.replaceState( {}, '', window.location.pathname + window.location.search );
		}
	}

	function closeAll( filter ) {
		Object.keys( items ).forEach( function ( id ) {
			if ( items[ id ].open && ( !filter || filter( items[ id ] ) ) ) {
				close( id );
			}
		} );
	}

	function deviceOk( item ) {
		var list = item.cfg.device || [];
		var width = window.innerWidth;
		var now = width <= item.cfg.mobile ? 'mobile' : ( width <= item.cfg.tablet ? 'tablet' : 'desktop' );
		return !list.length || list.indexOf( now ) !== -1;
	}

	/* Frequency, views, sessions, referrer and consent: may a trigger open it now? */
	function mayTrigger( id, cfg ) {
		var saved = data( id );
		var day = 86400000;
		var age = saved.last ? Date.now() - saved.last : Infinity;
		var ok = true;
		var gaps = { day: day, week: 7 * day, month: 30 * day, xdays: day * ( parseInt( cfg.frequency_xdays, 10 ) || 0 ) };
		if ( cfg.frequency === 'close' && saved.closed ) {
			ok = false;
		}
		if ( cfg.frequency === 'once' && saved.opens > 0 ) {
			ok = false;
		}
		if ( cfg.frequency === 'xtimes' && cfg.frequency_xtimes && saved.opens >= parseInt( cfg.frequency_xtimes, 10 ) ) {
			ok = false;
		}
		if ( cfg.frequency === 'session' ) {
			ok = !session.get( 'wee_oc_seen_' + id );
		}
		if ( gaps[ cfg.frequency ] && age < gaps[ cfg.frequency ] ) {
			ok = false;
		}
		if ( cfg.after_x_page_views === 'yes' ) {
			if ( ( saved.views || 0 ) < parseInt( cfg.number_of_page_views, 10 ) ) {
				ok = false;
			}
			remember( id, 'views', ( saved.views || 0 ) + 1 );
		}
		if ( cfg.after_x_sessions === 'yes' ) {
			if ( !session.get( 'wee_oc_session_' + id ) ) {
				session.set( 'wee_oc_session_' + id, '1' );
				remember( id, 'sessions', ( saved.sessions || 0 ) + 1 );
			}
			if ( data( id ).sessions <= parseInt( cfg.number_of_sessions, 10 ) ) {
				ok = false;
			}
		}
		if ( cfg.when_arriving_from && cfg.when_arriving_from.length ) {
			var ref = document.referrer;
			var host = '';
			try {
				host = ref ? new URL( ref ).host : '';
			} catch ( e ) {}
			var from = !host || host === window.location.host ? 'internal' : ( /(^|\.)(google|bing|yahoo|duckduckgo|yandex|baidu)\./.test( host ) ? 'search' : 'external' );
			if ( cfg.when_arriving_from.indexOf( from ) === -1 ) {
				ok = false;
			}
		}
		if ( cfg.until_consent_interaction !== 'none' && document.cookie.indexOf( cfg.cookie + '=' ) !== -1 ) {
			ok = false;
		}
		return ok;
	}

	function triggers( id ) {
		var item = items[ id ];
		var cfg = item.cfg;
		var fired = false;
		function fire() {
			if ( !fired ) {
				fired = true;
				open( id );
				session.set( 'wee_oc_seen_' + id, '1' );
			}
		}
		if ( cfg.on_click === 'yes' && cfg.on_click_element ) {
			document.addEventListener( 'click', function ( event ) {
				var hit = null;
				try {
					hit = event.target.closest( cfg.on_click_element );
				} catch ( e ) {}
				if ( hit ) {
					event.preventDefault();
					open( id, false );
				}
			} );
		}
		var automatic = cfg.on_page_load === 'yes' || cfg.time_on_page === 'yes' || cfg.on_scroll === 'yes' || cfg.exit_intent === 'yes' || cfg.after_inactivity === 'yes' || ( cfg.type === 'sliding-bar' && cfg.off_canvas_state === 'opened' );
		if ( !automatic || !mayTrigger( id, cfg ) ) {
			return;
		}
		if ( cfg.on_page_load === 'yes' || ( cfg.type === 'sliding-bar' && cfg.off_canvas_state === 'opened' ) ) {
			setTimeout( fire, 100 );
		}
		if ( cfg.time_on_page === 'yes' && parseFloat( cfg.time_on_page_duration ) > 0 ) {
			setTimeout( fire, parseFloat( cfg.time_on_page_duration ) * 1000 );
		}
		if ( cfg.on_scroll === 'yes' ) {
			var target = null;
			if ( cfg.scroll_direction === 'down' && cfg.scroll_to === 'element' ) {
				try {
					target = cfg.scroll_element ? document.querySelector( cfg.scroll_element ) : null;
				} catch ( e ) {}
				if ( target && window.IntersectionObserver ) {
					var seen = new IntersectionObserver( function ( entries ) {
						if ( entries.some( function ( entry ) {
							return entry.isIntersecting;
						} ) ) {
							seen.disconnect();
							fire();
						}
					} );
					seen.observe( target );
				}
			} else {
				var last = window.pageYOffset;
				window.addEventListener( 'scroll', function () {
					var y = window.pageYOffset;
					var at = String( cfg.scroll_position || '0' );
					var need = at.indexOf( '%' ) !== -1 ? document.documentElement.scrollHeight * parseFloat( at ) / 100 : parseFloat( at ) || 0;
					if ( ( cfg.scroll_direction === 'up' && y < last ) || ( cfg.scroll_direction === 'down' && y > last && y >= need ) ) {
						fire();
					}
					last = y;
				}, { passive: true } );
			}
		}
		if ( cfg.exit_intent === 'yes' ) {
			document.addEventListener( 'mouseout', function ( event ) {
				if ( !event.relatedTarget && event.target.nodeName !== 'SELECT' && event.clientY <= 0 ) {
					fire();
				}
			} );
		}
		if ( cfg.after_inactivity === 'yes' && parseFloat( cfg.inactivity_duration ) > 0 ) {
			var idle;
			var restart = function () {
				clearTimeout( idle );
				idle = setTimeout( fire, parseFloat( cfg.inactivity_duration ) * 1000 );
			};
			[ 'mousemove', 'mousedown', 'keydown', 'touchstart', 'scroll' ].forEach( function ( type ) {
				window.addEventListener( type, restart, { passive: true } );
			} );
			restart();
		}
	}

	document.querySelectorAll( '.wee-oc[data-wee-oc]' ).forEach( function ( el ) {
		var id = el.getAttribute( 'data-wee-oc' );
		// At the end of <body>, so no parent can clip or restack it.
		document.body.appendChild( el );
		items[ id ] = { el: el, panel: el.querySelector( '.wee-oc__panel' ), button: el.querySelector( '.wee-oc__close' ), cfg: JSON.parse( el.getAttribute( 'data-settings' ) ), open: false };
		var item = items[ id ];
		if ( item.button ) {
			item.button.addEventListener( 'click', function () {
				close( id );
			} );
		}
		el.addEventListener( 'click', function ( event ) {
			if ( event.target === el && item.cfg.overlay_close_on_click === 'yes' ) {
				close( id );
			}
			var anchor = event.target.closest( 'a[href*="#"]' );
			if ( anchor && item.cfg.close_on_anchor_click === 'yes' && anchor.getAttribute( 'href' ).indexOf( 'oc__' ) === -1 ) {
				close( id );
			}
		} );
		item.panel.addEventListener( 'mouseenter', function () {
			clearTimeout( item.auto );
		} );
		item.panel.addEventListener( 'mouseleave', function () {
			var after = parseFloat( item.cfg.auto_close_after_time );
			if ( after && item.open ) {
				item.auto = setTimeout( function () {
					close( id );
				}, after * 1000 );
			}
		} );
		if ( item.cfg.until_consent_interaction === 'until_consent_close' ) {
			document.addEventListener( 'click', function ( event ) {
				if ( event.target.closest( '[data-weelloow-consent]' ) ) {
					close( id );
				}
			} );
		}
		triggers( id );
	} );

	document.addEventListener( 'click', function ( event ) {
		var a = event.target.closest ? event.target.closest( 'a[href*="#wee-"]' ) : null;
		var m = a ? /#wee-(open-|close-)?oc__(\d*)$/.exec( a.getAttribute( 'href' ) ) : null;
		if ( !m ) {
			return;
		}
		event.preventDefault();
		var id = m[ 2 ];
		if ( m[ 1 ] === 'close-' ) {
			if ( id ) {
				close( id );
			} else {
				closeAll();
			}
		} else if ( items[ id ] && items[ id ].open && !m[ 1 ] ) {
			close( id );
		} else {
			open( id, false );
		}
	} );

	document.addEventListener( 'keydown', function ( event ) {
		if ( event.key === 'Escape' ) {
			closeAll( function ( item ) {
				return item.cfg.close_on_esc === 'yes';
			} );
		}
		if ( event.key !== 'Tab' ) {
			return;
		}
		Object.keys( items ).forEach( function ( id ) {
			var item = items[ id ];
			if ( !item.open || item.cfg.type !== 'popup' || item.cfg.overlay !== 'yes' || !item.panel.contains( document.activeElement ) ) {
				return;
			}
			var list = Array.prototype.filter.call( item.panel.querySelectorAll( 'a[href], button, input, select, textarea, [tabindex]:not([tabindex="-1"])' ), function ( node ) {
				return !node.disabled && node.offsetParent !== null;
			} );
			if ( !list.length ) {
				event.preventDefault();
				return;
			}
			var first = list[ 0 ];
			var lastOne = list[ list.length - 1 ];
			if ( event.shiftKey && ( document.activeElement === first || document.activeElement === item.panel ) ) {
				event.preventDefault();
				lastOne.focus();
			} else if ( !event.shiftKey && document.activeElement === lastOne ) {
				event.preventDefault();
				first.focus();
			}
		} );
	} );

	var asked = /#wee-(?:open-)?oc__(\d+)$/.exec( window.location.hash );
	if ( asked ) {
		open( asked[ 1 ], false );
	}
}() );
