/* Sliders on the site: arrows, dots, autoplay, swipe and video. */
( function () {
	'use strict';
	const calm = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	function init( root ) {
		if ( root.dataset.ready ) {
			return;
		}
		root.dataset.ready = '1';
		const slides = Array.from( root.querySelectorAll( '.wee-slider__slide' ) );
		const dots = Array.from( root.querySelectorAll( '.wee-slider__dots button' ) );
		const prev = root.querySelector( '.is-prev.wee-slider__arrow' );
		const next = root.querySelector( '.is-next.wee-slider__arrow' );
		const loop = root.dataset.loop === '1';
		const speed = Math.max( 1000, Number( root.dataset.speed ) || 7000 );
		let at = 0;
		let timer = 0;

		function media( slide, on ) {
			const video = slide.querySelector( 'video' );
			const frame = slide.querySelector( 'iframe' );
			if ( video ) {
				if ( on && video.hasAttribute( 'data-autoplay' ) && ! calm ) {
					video.play().catch( () => {} );
				} else {
					video.pause();
				}
			}
			if ( frame ) {
				if ( on ) {
					frame.src = frame.dataset.src;
				} else {
					frame.removeAttribute( 'src' );
				}
			}
		}

		function show( to ) {
			const last = slides.length - 1;
			const target = loop ? ( to + slides.length ) % slides.length : Math.min( last, Math.max( 0, to ) );
			if ( target !== at ) {
				media( slides[ at ], false );
				at = target;
				media( slides[ at ], true );
			}
			slides.forEach( ( slide, i ) => {
				slide.classList.toggle( 'is-active', i === at );
				slide.classList.toggle( 'is-before', i < at );
				slide.inert = i !== at;
			} );
			dots.forEach( ( dot, i ) => dot.setAttribute( 'aria-current', String( i === at ) ) );
			if ( prev ) {
				prev.disabled = ! loop && at === 0;
				next.disabled = ! loop && at === last;
			}
		}

		function stop() {
			window.clearInterval( timer );
		}

		function play() {
			stop();
			if ( root.dataset.autoplay !== '1' || calm || slides.length < 2 ) {
				return;
			}
			timer = window.setInterval( () => {
				if ( document.hidden ) {
					return;
				}
				if ( ! loop && at === slides.length - 1 ) {
					stop();
					return;
				}
				show( at + 1 );
			}, speed );
		}

		function go( to ) {
			show( to );
			play();
		}

		root.addEventListener( 'click', ( event ) => {
			const dot = event.target.closest( '.wee-slider__dots button' );
			if ( dot ) {
				go( dots.indexOf( dot ) );
			} else if ( event.target.closest( '.wee-slider__arrow' ) ) {
				go( at + ( event.target.closest( '.is-next' ) ? 1 : -1 ) );
			} else if ( event.target.closest( '.wee-slider__down' ) ) {
				window.scrollTo( { top: window.scrollY + root.getBoundingClientRect().bottom, behavior: calm ? 'auto' : 'smooth' } );
			}
		} );
		let start = null;
		root.addEventListener( 'touchstart', ( event ) => {
			start = event.touches[ 0 ].clientX;
		}, { passive: true } );
		root.addEventListener( 'touchend', ( event ) => {
			const moved = start === null ? 0 : event.changedTouches[ 0 ].clientX - start;
			start = null;
			if ( Math.abs( moved ) > 40 ) {
				go( at + ( moved < 0 ? 1 : -1 ) );
			}
		}, { passive: true } );
		root.addEventListener( 'mouseenter', stop );
		root.addEventListener( 'mouseleave', play );

		show( 0 );
		media( slides[ 0 ], true );
		play();
	}

	document.querySelectorAll( '.wee-slider' ).forEach( init );
} )();
