/**
 * Testimonials carousel.
 *
 * Without this file the testimonials are a plain grid. With it, they
 * scroll by themselves: the middle card is lifted forward like a pop-up
 * and the cards either side sit smaller behind it, then the next one
 * comes forward, round and round (three cards go first, middle, last,
 * first...). It pauses while a mouse is over it or keyboard focus is in
 * it, and never moves by itself with reduced motion. Tap a side card or a
 * dot to bring that one forward; swipe on a phone.
 */
( function () {
	'use strict';

	var INTERVAL_MS = 5000;

	function reduceMotion() {
		return window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	}

	function setup( grid ) {
		var cards = Array.prototype.slice.call( grid.querySelectorAll( '.mk-card--testimonial' ) );
		var count = cards.length;
		if ( count < 2 ) {
			return;
		}

		var active = count > 2 ? 1 : 0;
		var hovering = false;
		var timer = null;
		var auto = ! reduceMotion();
		var dots = [];

		grid.classList.add( 'is-carousel' );
		grid.setAttribute( 'aria-roledescription', 'carousel' );

		var dotsWrap = document.createElement( 'div' );
		dotsWrap.className = 'mk-testimonials__dots';
		grid.parentNode.insertBefore( dotsWrap, grid.nextSibling );

		cards.forEach( function ( card, i ) {
			card.setAttribute( 'aria-roledescription', 'slide' );
			card.addEventListener( 'click', function () {
				if ( i !== active ) {
					go( i );
					restart();
				}
			} );

			var dot = document.createElement( 'button' );
			dot.type = 'button';
			dot.className = 'mk-testimonials__dot';
			dot.setAttribute( 'aria-label', String( i + 1 ) + ' / ' + String( count ) );
			dot.addEventListener( 'click', function () {
				go( i );
				restart();
			} );
			dotsWrap.appendChild( dot );
			dots.push( dot );
		} );

		function offsetOf( i ) {
			var d = i - active;
			var half = count / 2;
			if ( d > half ) {
				d -= count;
			} else if ( d < -half ) {
				d += count;
			}
			if ( count % 2 === 0 && d === -half ) {
				d = half;
			}
			return d;
		}

		function layout() {
			var width = cards[ 0 ].offsetWidth || 360;
			var wide = grid.offsetWidth >= 820;
			var shift = wide ? 0.78 : 0.86;

			cards.forEach( function ( card, i ) {
				var d = offsetOf( i );
				var abs = Math.abs( d );
				var hidden = abs > 1;
				var x = d * shift * width;
				var lift = 0 === d ? -14 : 0;
				var scale = 0 === d ? 1.04 : 0.86;

				card.style.transform = 'translate3d(' + x.toFixed( 1 ) + 'px,' + lift + 'px,0) scale(' + scale + ')';
				card.style.zIndex = String( 10 - abs );
				card.style.opacity = hidden ? '0' : ( 0 === d ? '1' : '0.55' );
				card.classList.toggle( 'is-active', 0 === d );
				card.classList.toggle( 'is-hidden', hidden );
				card.setAttribute( 'aria-hidden', 0 === d ? 'false' : 'true' );
			} );

			dots.forEach( function ( dot, i ) {
				dot.classList.toggle( 'is-active', i === active );
				dot.setAttribute( 'aria-current', i === active ? 'true' : 'false' );
			} );
		}

		function go( i ) {
			active = ( i + count ) % count;
			layout();
		}

		function tick() {
			if ( ! hovering && ! document.hidden ) {
				go( active + 1 );
			}
		}

		function restart() {
			window.clearInterval( timer );
			timer = auto ? window.setInterval( tick, INTERVAL_MS ) : null;
		}

		grid.addEventListener( 'pointerenter', function ( event ) {
			hovering = 'mouse' === event.pointerType;
		} );
		grid.addEventListener( 'pointerleave', function () {
			hovering = false;
		} );
		grid.parentNode.addEventListener( 'focusin', function ( event ) {
			try {
				hovering = event.target.matches( ':focus-visible' );
			} catch ( e ) {
				hovering = false;
			}
		} );
		grid.parentNode.addEventListener( 'focusout', function () {
			hovering = false;
		} );

		// Swipe.
		var startX = null;
		var swiped = false;
		grid.addEventListener( 'pointerdown', function ( event ) {
			startX = event.clientX;
			swiped = false;
		} );
		// A swipe must not also count as a tap on the card under it.
		grid.addEventListener(
			'click',
			function ( event ) {
				if ( swiped ) {
					event.stopPropagation();
					swiped = false;
				}
			},
			true
		);
		grid.addEventListener( 'pointerup', function ( event ) {
			if ( null === startX ) {
				return;
			}
			var dx = event.clientX - startX;
			startX = null;
			if ( Math.abs( dx ) > 40 ) {
				swiped = true;
				go( active + ( dx < 0 ? 1 : -1 ) );
				restart();
			}
		} );

		window.addEventListener( 'resize', layout );
		layout();
		restart();
	}

	function init() {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-mk-testimonials]' ), setup );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
