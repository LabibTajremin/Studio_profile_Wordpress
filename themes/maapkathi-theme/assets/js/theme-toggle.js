/**
 * Visitor light/dark toggle (§3.5 ThemeToggle.tsx port). Independent of the
 * admin's `mode` setting. Persists via localStorage + cookie so header.php's
 * pre-paint script can read it before first render (no flash of wrong mode).
 */
( function () {
	'use strict';

	var STORAGE_KEY = 'mk-theme';
	var root = document.documentElement;

	function systemPrefersDark() {
		return window.matchMedia && window.matchMedia( '(prefers-color-scheme: dark)' ).matches;
	}

	function applyTheme( theme ) {
		root.setAttribute( 'data-theme', theme );
	}

	function persist( theme ) {
		try {
			localStorage.setItem( STORAGE_KEY, theme );
		} catch ( e ) {
			/* localStorage may be unavailable (private mode) — cookie still works */
		}
		document.cookie = STORAGE_KEY + '=' + theme + ';path=/;max-age=' + ( 60 * 60 * 24 * 365 ) + ';SameSite=Lax';
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		// The theme toggle is optional — a site can render a header without
		// it. It used to early-return here, which took the mobile menu's
		// wiring down with it, so the menu would not open at all on those
		// sites. Each feature now stands on its own.
		var toggle = document.querySelector( '.mk-theme-toggle' );
		if ( toggle ) {
			toggle.addEventListener( 'click', function () {
				var current = root.getAttribute( 'data-theme' ) === 'dark' ? 'dark' : 'light';
				var next = current === 'dark' ? 'light' : 'dark';
				applyTheme( next );
				persist( next );
			} );
		}

		// The header's hamburger and the "Menu" button on the phone's
		// bottom bar both open the same menu.
		var menuToggles = Array.prototype.slice.call( document.querySelectorAll( '.mk-menu-toggle, [data-mk-menu-open]' ) );
		var menuToggle = menuToggles[ 0 ];
		var mobileMenu = document.getElementById( 'mk-mobile-menu' );
		var opener = null;

		if ( menuToggle && mobileMenu ) {
			var closeBtn = mobileMenu.querySelector( '.mk-mobile-menu__close' );

			var closeTimer = null;
			var panel = mobileMenu.querySelector( '.mk-mobile-menu__panel' );

			// Opens with a slide in from the right: shown first, then moved
			// in a frame later so the transition runs. Closes the same way
			// in reverse, and is hidden once the panel has slid out.
			function showMenu( open ) {
				window.clearTimeout( closeTimer );
				if ( open ) {
					mobileMenu.hidden = false;
					mobileMenu.classList.add( 'is-visible' );
					// Read a layout value so the start position is painted
					// before the panel moves.
					void mobileMenu.offsetWidth;
					mobileMenu.classList.add( 'is-open' );
				} else {
					mobileMenu.classList.remove( 'is-open' );
					closeTimer = window.setTimeout( function () {
						mobileMenu.classList.remove( 'is-visible' );
						mobileMenu.hidden = true;
					}, 480 );
				}
			}

			function setMenu( open ) {
				showMenu( open );
				menuToggles.forEach( function ( button ) {
					button.setAttribute( 'aria-expanded', String( open ) );
				} );

				// The overlay is position:fixed over the whole viewport, so
				// without this the page behind it still scrolls under the
				// menu on touch devices.
				document.body.classList.toggle( 'mk-menu-open', open );

				// Focus follows the overlay: into it on open so the next tab
				// stop is the close button rather than something behind the
				// menu, and back to the hamburger on close.
				if ( open ) {
					if ( closeBtn ) {
						closeBtn.focus();
					}
				} else if ( opener && opener.offsetParent ) {
					opener.focus();
				}
			}

			menuToggles.forEach( function ( button ) {
				button.addEventListener( 'click', function () {
					opener = button;
					setMenu( ! mobileMenu.classList.contains( 'is-open' ) );
				} );
			} );

			// The close button existed in the markup and in the stylesheet
			// but was never wired up. Together with the overlay covering the
			// hamburger (it sits at z-index 200, the header at 100), that
			// left an opened menu with no way out at all.
			if ( closeBtn ) {
				closeBtn.addEventListener( 'click', function () {
					setMenu( false );
				} );
			}

			// Swipe the panel to the right to close it; it follows the finger.
			if ( panel ) {
				var dragStart = null;
				var dragX = 0;
				panel.addEventListener( 'touchstart', function ( event ) {
					dragStart = event.touches[ 0 ].clientX;
					dragX = 0;
				}, { passive: true } );
				panel.addEventListener( 'touchmove', function ( event ) {
					if ( null === dragStart ) {
						return;
					}
					dragX = Math.max( 0, event.touches[ 0 ].clientX - dragStart );
					if ( dragX > 6 ) {
						mobileMenu.classList.add( 'is-dragging' );
						mobileMenu.style.setProperty( '--mk-drag', dragX + 'px' );
					}
				}, { passive: true } );
				panel.addEventListener( 'touchend', function () {
					mobileMenu.classList.remove( 'is-dragging' );
					mobileMenu.style.removeProperty( '--mk-drag' );
					if ( dragX > 70 ) {
						setMenu( false );
					}
					dragStart = null;
					dragX = 0;
				} );
			}

			// A tap on the dimmed page beside the panel closes it.
			mobileMenu.addEventListener( 'click', function ( event ) {
				if ( ! event.target.closest( '.mk-mobile-menu__panel' ) ) {
					setMenu( false );
				}
			} );

			Array.prototype.forEach.call( mobileMenu.querySelectorAll( 'a' ), function ( link ) {
				link.addEventListener( 'click', function () {
					setMenu( false );
				} );
			} );

			document.addEventListener( 'keydown', function ( event ) {
				if ( ( 'Escape' === event.key || 'Esc' === event.key ) && mobileMenu.classList.contains( 'is-open' ) ) {
					setMenu( false );
				}
			} );

			// Rotating to landscape can cross the 900px breakpoint, where the
			// overlay is display:none and the inline nav takes over. Leaving
			// the open state behind would restore a stuck menu on rotating
			// back, and would leave the body scroll-locked in the meantime.
			if ( window.matchMedia ) {
				var wide = window.matchMedia( '(min-width: 900px)' );
				var onWide = function ( event ) {
					if ( event.matches && mobileMenu.classList.contains( 'is-open' ) ) {
						setMenu( false );
					}
				};
				if ( wide.addEventListener ) {
					wide.addEventListener( 'change', onWide );
				} else if ( wide.addListener ) {
					wide.addListener( onWide );
				}
			}
		}

		var copyBtn = document.querySelector( '.mk-copy-login' );
		if ( copyBtn ) {
			copyBtn.addEventListener( 'click', function () {
				var url = copyBtn.getAttribute( 'data-login-url' ) || '';
				if ( navigator.clipboard ) {
					navigator.clipboard.writeText( url );
				}
			} );
		}
	} );
} )();
