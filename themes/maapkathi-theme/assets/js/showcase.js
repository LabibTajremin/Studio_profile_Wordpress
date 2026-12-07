/**
 * Featured-work rail: arrows, depth and parallax, drag, and a slow glide.
 *
 * The rail itself scrolls with no JavaScript — touch, trackpad, scrollbar
 * and keyboard all work from CSS alone. This file adds on top:
 * - arrows (created here, so a failed script leaves no dead controls);
 * - the scroll effect: tiles shrink and dim as they leave the container
 *   and their photographs drift against the scroll (parallax), driven by
 *   two CSS variables per tile, updated once per frame while scrolling;
 * - mouse drag to scroll on a desktop;
 * - a slow glide, one tile every few seconds while the rail is on screen,
 *   which stops for good the moment the visitor touches, drags, scrolls
 *   or hovers it, and never runs with reduced motion.
 */
( function () {
	'use strict';

	var GLIDE_MS = 4200;

	function reduceMotion() {
		return !! ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches );
	}

	var ARROWS = {
		prev: 'M15 5 8 12l7 7',
		next: 'M9 5l7 7-7 7'
	};

	function button( direction, label ) {
		var el = document.createElement( 'button' );
		el.type = 'button';
		el.className = 'mk-showcase-rail__nav mk-showcase-rail__nav--' + direction;
		el.setAttribute( 'aria-label', label );
		el.innerHTML =
			'<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">' +
			'<path d="' + ARROWS[ direction ] + '" stroke-linecap="round" stroke-linejoin="round" />' +
			'</svg>';
		return el;
	}

	function setup( rail ) {
		var track = rail.querySelector( '.mk-showcase' );
		if ( ! track ) {
			return;
		}

		var strings = window.mkShowcase || {};
		var prev = button( 'prev', strings.previous || 'Previous' );
		var next = button( 'next', strings.next || 'Next' );

		function step() {
			// One tile plus its gap, so a click advances by exactly one
			// snap position rather than an arbitrary pixel amount.
			var item = track.querySelector( '.mk-showcase__item' );
			if ( ! item ) {
				return track.clientWidth;
			}
			var styles = window.getComputedStyle( track );
			var gap = parseFloat( styles.columnGap || styles.gap || '0' ) || 0;
			return item.getBoundingClientRect().width + gap;
		}

		function sync() {
			// A 2px tolerance: fractional layout widths mean scrollLeft can
			// stop just short of the true maximum, which would leave the
			// arrow enabled at the end of the rail with nothing to do.
			var max = track.scrollWidth - track.clientWidth;
			prev.disabled = track.scrollLeft <= 2;
			next.disabled = track.scrollLeft >= max - 2;

			// With everything already visible there is nothing to scroll,
			// so neither arrow earns its place.
			var overflows = max > 2;
			prev.hidden = ! overflows;
			next.hidden = ! overflows;
		}

		function scrollBy( amount ) {
			track.scrollBy( { left: amount, behavior: reduceMotion() ? 'auto' : 'smooth' } );
		}

		/**
		 * The rail bleeds to the screen edges with padding that puts its
		 * first tile back under the heading. Snap points must sit at that
		 * same inset, so the padding is measured and copied over, and only
		 * then is snapping switched on (see sections.css).
		 */
		function alignSnap() {
			var inset = window.getComputedStyle( track ).paddingLeft;
			track.style.scrollPaddingInline = inset;
			track.classList.add( 'is-snapping' );
		}

		/* ---- Depth and parallax ---------------------------------------- */

		var items = Array.prototype.slice.call( track.querySelectorAll( '.mk-showcase__item' ) );
		var frame = 0;
		var scrollingTimer = 0;

		function paint() {
			frame = 0;
			if ( reduceMotion() ) {
				return;
			}
			// The window the tiles should sit in: the container's edges,
			// i.e. the rail's own box (the track bleeds past it).
			var box = rail.getBoundingClientRect();
			var mid = box.left + box.width / 2;
			items.forEach( function ( item ) {
				var r = item.getBoundingClientRect();
				var outside = Math.max( 0, box.left - r.left ) + Math.max( 0, r.right - box.right );
				var edge = Math.min( 1, outside / ( r.width || 1 ) );
				var shift = Math.max( -1, Math.min( 1, ( r.left + r.width / 2 - mid ) / ( box.width || 1 ) ) );
				item.style.setProperty( '--mk-edge', edge.toFixed( 3 ) );
				item.style.setProperty( '--mk-shift', shift.toFixed( 3 ) );
			} );
		}

		function schedulePaint() {
			if ( ! frame ) {
				frame = window.requestAnimationFrame( paint );
			}
		}

		function onScroll() {
			sync();
			schedulePaint();
			// While moving, the photographs follow the frame exactly rather
			// than easing after it.
			track.classList.add( 'is-scrolling' );
			window.clearTimeout( scrollingTimer );
			scrollingTimer = window.setTimeout( function () {
				track.classList.remove( 'is-scrolling' );
			}, 120 );
		}

		/* ---- Glide ------------------------------------------------------ */

		var stopped = reduceMotion() || items.length < 2;
		var inView = false;
		var hovering = false;
		var glideTimer = 0;

		function stopForGood() {
			stopped = true;
			window.clearInterval( glideTimer );
		}

		function glide() {
			if ( stopped || hovering || ! inView || document.hidden ) {
				return;
			}
			var max = track.scrollWidth - track.clientWidth;
			if ( max <= 2 ) {
				return;
			}
			if ( track.scrollLeft >= max - 2 ) {
				track.scrollTo( { left: 0, behavior: 'smooth' } );
			} else {
				scrollBy( step() );
			}
		}

		if ( ! stopped ) {
			glideTimer = window.setInterval( glide, GLIDE_MS );
			if ( 'IntersectionObserver' in window ) {
				new IntersectionObserver(
					function ( entries ) {
						inView = entries[ 0 ].isIntersecting;
					},
					{ threshold: 0.5 }
				).observe( track );
			} else {
				inView = true;
			}
			rail.addEventListener( 'mouseenter', function () {
				hovering = true;
			} );
			rail.addEventListener( 'mouseleave', function () {
				hovering = false;
			} );
			rail.addEventListener( 'focusin', stopForGood );
			track.addEventListener( 'touchstart', stopForGood, { passive: true } );
			track.addEventListener( 'wheel', function ( event ) {
				if ( Math.abs( event.deltaX ) > Math.abs( event.deltaY ) ) {
					stopForGood();
				}
			}, { passive: true } );
		}

		/* ---- Drag with a mouse ------------------------------------------ */

		var drag = null;
		var dragged = false;
		track.addEventListener( 'pointerdown', function ( event ) {
			if ( 'mouse' !== event.pointerType || 0 !== event.button ) {
				return;
			}
			drag = { x: event.clientX, left: track.scrollLeft };
			dragged = false;
		} );
		window.addEventListener( 'pointermove', function ( event ) {
			if ( ! drag ) {
				return;
			}
			var dx = event.clientX - drag.x;
			if ( ! dragged && Math.abs( dx ) > 6 ) {
				dragged = true;
				stopForGood();
				track.classList.add( 'is-dragging' );
			}
			if ( dragged ) {
				track.scrollLeft = drag.left - dx;
			}
		} );
		window.addEventListener( 'pointerup', function () {
			if ( ! drag ) {
				return;
			}
			drag = null;
			if ( dragged ) {
				// Let the snap settle the rail on the nearest tile.
				var left = track.scrollLeft;
				track.classList.remove( 'is-dragging' );
				track.scrollLeft = left;
			}
		} );
		// A drag must not also follow the link it ended on.
		track.addEventListener( 'click', function ( event ) {
			if ( dragged ) {
				event.preventDefault();
				dragged = false;
			}
		}, true );
		// Images are draggable by default, which would hijack the gesture.
		track.addEventListener( 'dragstart', function ( event ) {
			event.preventDefault();
		} );

		prev.addEventListener( 'click', function () {
			stopForGood();
			scrollBy( -step() );
		} );
		next.addEventListener( 'click', function () {
			stopForGood();
			scrollBy( step() );
		} );

		track.addEventListener( 'scroll', onScroll, { passive: true } );
		window.addEventListener( 'resize', function () {
			alignSnap();
			sync();
			schedulePaint();
		} );
		window.addEventListener( 'scroll', schedulePaint, { passive: true } );

		rail.appendChild( prev );
		rail.appendChild( next );
		alignSnap();
		sync();
		paint();

		// Images arriving late change scrollWidth, so re-check once they do.
		if ( 'ResizeObserver' in window ) {
			new ResizeObserver( function () {
				sync();
				schedulePaint();
			} ).observe( track );
		}
	}

	function init() {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-mk-showcase]' ), setup );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
