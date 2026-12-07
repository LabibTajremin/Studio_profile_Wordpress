/**
 * Starts the third-party scripts functions.php held back
 * (mk_theme_delay_third_party): at the visitor's first scroll, tap, click
 * or key press, or six seconds after the page has loaded.
 */
( function () {
	var started = false;
	var events = [ 'scroll', 'pointerdown', 'keydown', 'touchstart', 'mousemove' ];
	function start() {
		if ( started ) {
			return;
		}
		started = true;
		events.forEach( function ( name ) {
			window.removeEventListener( name, start, true );
		} );
		Array.prototype.forEach.call( document.querySelectorAll( 'script[type="text/mk-delayed"][data-mk-src]' ), function ( old ) {
			var script = document.createElement( 'script' );
			Array.prototype.forEach.call( old.attributes, function ( attr ) {
				if ( 'type' !== attr.name && 'data-mk-src' !== attr.name ) {
					script.setAttribute( attr.name, attr.value );
				}
			} );
			script.async = true;
			script.src = old.getAttribute( 'data-mk-src' );
			old.parentNode.replaceChild( script, old );
		} );
	}
	events.forEach( function ( name ) {
		window.addEventListener( name, start, { capture: true, passive: true } );
	} );
	window.addEventListener( 'load', function () {
		window.setTimeout( start, 6000 );
	} );
}() );
