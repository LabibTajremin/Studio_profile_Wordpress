/**
 * Reels cover-flow carousel.
 *
 * Without this file the reels are a plain horizontally scrolling row and
 * each card links to the video on its platform. With it, the row becomes
 * a cover flow: the active reel in the middle, the others fanned out
 * behind it, autoplay with a pause button, arrows, dots, swipe and arrow
 * keys. Tapping a side card brings it to the middle; tapping the middle
 * card plays the video in a dialog, inside the page.
 *
 * Video autoplay (on unless switched off on the Homepage screen): the
 * middle reel plays its video silently inside the card. Only one player
 * exists at a time, it is created only once the page has finished
 * loading and the section is on screen, and it is removed again when the
 * section scrolls away, the carousel is paused, or the dialog opens, so
 * the page's speed is not paid for reels nobody is looking at. Never with
 * reduced motion.
 */
( function () {
	'use strict';

	var AUTOPLAY_MS = 4500;
	// With the video playing in the card, each reel gets long enough to
	// actually be watched before the carousel moves on.
	var VIDEO_MS = 12000;
	// Wait for the slide to settle before starting its player, so swiping
	// quickly past several reels does not load a player for each.
	var SETTLE_MS = 650;

	var pageLoaded = document.readyState === 'complete';
	window.addEventListener( 'load', function () {
		pageLoaded = true;
	} );

	// How far each step out from the centre sits, as a fraction of the
	// card's width, and how much it shrinks. Index = distance from centre.
	var SHIFT = [ 0, 0.78, 1.4, 1.9 ];
	var SCALE = [ 1, 0.86, 0.74, 0.66 ];

	function reduceMotion() {
		return window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	}

	function setup( root ) {
		var track = root.querySelector( '.mk-reels__track' );
		var items = Array.prototype.slice.call( root.querySelectorAll( '.mk-reels__item' ) );
		var controls = root.querySelector( '.mk-reels__controls' );
		var dotsWrap = root.querySelector( '[data-reels-dots]' );
		var toggle = root.querySelector( '[data-reels-toggle]' );
		var dialog = root.querySelector( '.mk-reels__dialog' );
		var frame = root.querySelector( '[data-reels-frame]' );
		var count = items.length;

		if ( ! track || ! count ) {
			return;
		}

		var active = Math.floor( ( count - 1 ) / 2 );
		var playing = ! reduceMotion() && count > 1;
		var hovering = false;
		var timer = null;
		var dots = [];
		var videos = '1' === root.getAttribute( 'data-autoplay' ) && ! reduceMotion();
		var inView = false;
		var settle = null;
		// The pause button stops the video too; a single reel (no
		// carousel to run) still plays.
		var userPaused = false;

		root.classList.add( 'is-coverflow' );

		if ( controls && count > 1 ) {
			controls.hidden = false;
		}

		items.forEach( function ( item, i ) {
			var dot = document.createElement( 'button' );
			dot.type = 'button';
			dot.className = 'mk-reels__dot';
			dot.setAttribute( 'aria-label', item.getAttribute( 'aria-label' ) || String( i + 1 ) );
			dot.addEventListener( 'click', function () {
				go( i );
				restart();
			} );
			if ( dotsWrap ) {
				dotsWrap.appendChild( dot );
			}
			dots.push( dot );

			// A tap on a side card brings it to the centre; a tap on the
			// centre card plays it. The Shop button keeps its own link.
			var play = item.querySelector( '.mk-reel__play' );
			if ( play ) {
				play.addEventListener( 'click', function ( event ) {
					event.preventDefault();
					if ( i === active ) {
						open( item );
					} else {
						go( i );
						restart();
					}
				} );
			}
		} );

		function offsetOf( i ) {
			// Circular distance, so the row wraps around both ways.
			var d = i - active;
			var half = count / 2;
			if ( d > half ) {
				d -= count;
			} else if ( d < -half ) {
				d += count;
			}
			// With an even count, keep the far card on one side.
			if ( count % 2 === 0 && d === -half ) {
				d = half;
			}
			return d;
		}

		function layout() {
			var card = items[ 0 ].offsetWidth || 260;
			var visible = root.offsetWidth < 640 ? 1 : 3;

			items.forEach( function ( item, i ) {
				var d = offsetOf( i );
				var abs = Math.min( Math.abs( d ), 3 );
				var sign = d < 0 ? -1 : 1;
				var hidden = Math.abs( d ) > visible;
				var x = sign * SHIFT[ abs ] * card;

				item.style.transform =
					'translateX(-50%) translateX(' + x.toFixed( 1 ) + 'px) ' +
					'perspective(1200px) rotateY(' + ( -sign * Math.min( abs, 1 ) * 6 ) + 'deg) ' +
					'scale(' + SCALE[ abs ] + ')';
				item.style.zIndex = String( 10 - abs );
				item.style.opacity = hidden ? '0' : '1';
				item.classList.toggle( 'is-active', d === 0 );
				item.classList.toggle( 'is-hidden', hidden );
				item.setAttribute( 'aria-hidden', d === 0 ? 'false' : 'true' );

				// Only the centre card's links are reachable by keyboard;
				// the arrows move between reels.
				Array.prototype.forEach.call( item.querySelectorAll( 'a' ), function ( link ) {
					if ( d === 0 ) {
						link.removeAttribute( 'tabindex' );
					} else {
						link.setAttribute( 'tabindex', '-1' );
					}
				} );
			} );

			dots.forEach( function ( dot, i ) {
				dot.classList.toggle( 'is-active', i === active );
				dot.setAttribute( 'aria-current', i === active ? 'true' : 'false' );
			} );
		}

		function go( i ) {
			active = ( i + count ) % count;
			layout();
			schedulePreview();
		}

		/* ---- Silent player in the centre card ---------------------------- */

		function stopPreview() {
			Array.prototype.forEach.call( root.querySelectorAll( '.mk-reel__live' ), function ( el ) {
				el.parentNode.removeChild( el );
			} );
		}

		function startPreview() {
			var item = items[ active ];
			var src = item && item.getAttribute( 'data-preview' );
			var reel = item && item.querySelector( '.mk-reel' );

			if ( ! videos || ! inView || ! pageLoaded || userPaused || document.hidden || ( dialog && dialog.open ) || ! src || ! reel ) {
				stopPreview();
				return;
			}
			if ( reel.querySelector( '.mk-reel__live' ) ) {
				return;
			}

			stopPreview();
			var iframe = document.createElement( 'iframe' );
			iframe.className = 'mk-reel__live';
			iframe.src = src;
			iframe.title = ( item.querySelector( '.mk-reel__title' ) || {} ).textContent || 'Video';
			iframe.allow = 'autoplay; encrypted-media; picture-in-picture';
			iframe.referrerPolicy = 'strict-origin-when-cross-origin';
			iframe.tabIndex = -1;
			iframe.setAttribute( 'aria-hidden', 'true' );
			iframe.addEventListener( 'load', function () {
				iframe.classList.add( 'is-loaded' );
			} );
			// Above the cover, below the scrim, the tap target and the text.
			var cover = reel.querySelector( '.mk-reel__cover' );
			reel.insertBefore( iframe, cover ? cover.nextSibling : reel.firstChild );
		}

		function schedulePreview() {
			if ( ! videos ) {
				return;
			}
			window.clearTimeout( settle );
			stopPreviewUnlessActive();
			settle = window.setTimeout( startPreview, SETTLE_MS );
		}

		function stopPreviewUnlessActive() {
			var keep = items[ active ] && items[ active ].querySelector( '.mk-reel__live' );
			Array.prototype.forEach.call( root.querySelectorAll( '.mk-reel__live' ), function ( el ) {
				if ( el !== keep ) {
					el.parentNode.removeChild( el );
				}
			} );
		}

		if ( videos ) {
			if ( 'IntersectionObserver' in window ) {
				new IntersectionObserver(
					function ( entries ) {
						inView = entries[ 0 ].isIntersecting;
						schedulePreview();
					},
					{ threshold: 0.35 }
				).observe( root );
			} else {
				inView = true;
			}
			if ( ! pageLoaded ) {
				window.addEventListener( 'load', schedulePreview );
			}
			document.addEventListener( 'visibilitychange', schedulePreview );
		}

		function tick() {
			if ( playing && ! hovering && ! document.hidden && ! ( dialog && dialog.open ) ) {
				go( active + 1 );
			}
		}

		function restart() {
			window.clearInterval( timer );
			timer = playing ? window.setInterval( tick, videos ? VIDEO_MS : AUTOPLAY_MS ) : null;
		}

		function syncToggle() {
			if ( ! toggle ) {
				return;
			}
			toggle.classList.toggle( 'is-paused', ! playing );
			toggle.setAttribute(
				'aria-label',
				playing ? toggle.getAttribute( 'data-label-pause' ) || 'Pause' : toggle.getAttribute( 'data-label-play' ) || 'Play'
			);
		}

		function open( item ) {
			var src = item.getAttribute( 'data-embed' );
			if ( ! src || ! dialog || ! frame || typeof dialog.showModal !== 'function' ) {
				var link = item.querySelector( '.mk-reel__play' );
				if ( link ) {
					window.open( link.href, '_blank', 'noopener' );
				}
				return;
			}

			var iframe = document.createElement( 'iframe' );
			iframe.src = src;
			iframe.title = ( item.querySelector( '.mk-reel__title' ) || {} ).textContent || 'Video';
			iframe.allow = 'autoplay; encrypted-media; fullscreen; picture-in-picture; clipboard-write';
			iframe.allowFullscreen = true;
			// YouTube and Vimeo play happily in a sandbox that stops their
			// links from taking this tab away from the site (they can still
			// open a new tab). Facebook, Instagram and TikTok refuse to play
			// sandboxed ("Video unavailable"), so they get none; the "Watch
			// more" button under the player is the way out to them, and it
			// always opens a new tab.
			var platform = item.getAttribute( 'data-platform' ) || '';
			if ( 'youtube' === platform || 'vimeo' === platform ) {
				iframe.setAttribute( 'sandbox', 'allow-scripts allow-same-origin allow-popups allow-popups-to-escape-sandbox allow-presentation allow-forms' );
			}
			iframe.referrerPolicy = 'strict-origin-when-cross-origin';
			frame.setAttribute( 'data-platform', item.getAttribute( 'data-platform' ) || '' );

			// "Watch more on Facebook" (or wherever the reel lives): the
			// way out to the platform, always in a new tab.
			var external = dialog.querySelector( '[data-reels-external]' );
			var playLink = item.querySelector( '.mk-reel__play' );
			if ( external && playLink ) {
				external.href = playLink.href;
				var text = external.querySelector( '[data-reels-external-text]' );
				if ( text ) {
					text.textContent = ( external.getAttribute( 'data-label' ) || 'Watch more on %s' ).replace( '%s', item.getAttribute( 'data-platform-label' ) || '' );
				}
			}
			frame.innerHTML = '';
			frame.appendChild( iframe );
			stopPreview();
			dialog.showModal();
		}

		if ( dialog ) {
			// Removing the iframe on close is what stops the audio.
			dialog.addEventListener( 'close', function () {
				if ( frame ) {
					frame.innerHTML = '';
				}
				schedulePreview();
			} );
			dialog.addEventListener( 'click', function ( event ) {
				if ( event.target === dialog ) {
					dialog.close();
				}
			} );
			var close = dialog.querySelector( '[data-reels-close]' );
			if ( close ) {
				close.addEventListener( 'click', function () {
					dialog.close();
				} );
			}
		}

		var prev = root.querySelector( '[data-reels-prev]' );
		var next = root.querySelector( '[data-reels-next]' );
		if ( prev ) {
			prev.addEventListener( 'click', function () {
				go( active - 1 );
				restart();
			} );
		}
		if ( next ) {
			next.addEventListener( 'click', function () {
				go( active + 1 );
				restart();
			} );
		}
		if ( toggle ) {
			toggle.addEventListener( 'click', function () {
				playing = ! playing;
				userPaused = ! playing;
				syncToggle();
				restart();
				schedulePreview();
			} );
		}

		root.addEventListener( 'keydown', function ( event ) {
			if ( dialog && dialog.open ) {
				return;
			}
			if ( 'ArrowLeft' === event.key ) {
				go( active - 1 );
				restart();
			} else if ( 'ArrowRight' === event.key ) {
				go( active + 1 );
				restart();
			}
		} );

		// Pause while the pointer or focus is on the carousel, so a reel
		// does not slide away from under someone reading it.
		track.addEventListener( 'mouseenter', function () {
			hovering = true;
		} );
		track.addEventListener( 'mouseleave', function () {
			hovering = false;
		} );
		root.addEventListener( 'focusin', function () {
			hovering = true;
		} );
		root.addEventListener( 'focusout', function () {
			hovering = false;
		} );

		// Swipe.
		var startX = null;
		var swiped = false;
		track.addEventListener( 'pointerdown', function ( event ) {
			startX = event.clientX;
			swiped = false;
		} );
		track.addEventListener( 'pointerup', function ( event ) {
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
		// A swipe must not also count as a tap on the card under it.
		track.addEventListener(
			'click',
			function ( event ) {
				if ( swiped ) {
					event.preventDefault();
					event.stopPropagation();
					swiped = false;
				}
			},
			true
		);

		window.addEventListener( 'resize', layout );

		layout();
		syncToggle();
		restart();
	}

	function init() {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-mk-reels]' ), setup );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
