/**
 * Homepage screen.
 *
 * The rows ARE the form: each posts its own type, order number and on/off
 * switch, so the screen saves correctly with or without this script. What
 * this adds is the convenience: drag a row by its handle (the numbers are
 * rewritten to match), type a number and the row moves there, and add,
 * duplicate or delete sections.
 */
( function () {
	'use strict';

	var form = document.getElementById( 'mk-home-form' );
	var list = document.getElementById( 'mk-home-rows' );
	var i18n = window.mkHome || {};

	if ( ! form || ! list ) {
		return;
	}

	var status = form.querySelector( '.mk-home__status' );
	var dirty = false;

	function rows() {
		return Array.prototype.slice.call( list.querySelectorAll( '.mk-home__row' ) );
	}

	function markDirty() {
		dirty = true;
		if ( status ) {
			status.textContent = i18n.unsaved || '';
		}
	}

	/** Numbers every movable row 2..n in on-screen order (the hero is 1). */
	function renumber() {
		var n = 1;
		rows().forEach( function ( row ) {
			var input = row.querySelector( 'input.mk-home__order' );
			if ( input ) {
				input.value = String( ++n );
			}
		} );
	}

	/**
	 * Moves rows to match the numbers typed into them, then renumbers. The
	 * row just edited lands exactly on the number typed: on a tie it goes
	 * before the other row when moving up, after it when moving down.
	 */
	function sortByNumbers( edited, movingUp ) {
		var all = rows();
		var hero = all.filter( function ( row ) {
			return ! row.querySelector( 'input.mk-home__order' );
		} );
		var movable = all.filter( function ( row ) {
			return !! row.querySelector( 'input.mk-home__order' );
		} );

		movable
			.map( function ( row, index ) {
				var value = parseInt( row.querySelector( 'input.mk-home__order' ).value, 10 );
				return { row: row, n: isNaN( value ) ? 999 : value, index: index };
			} )
			.sort( function ( a, b ) {
				var first = movingUp ? edited : null;
				var last = movingUp ? null : edited;
				return a.n - b.n ||
					( b.row === first ) - ( a.row === first ) ||
					( a.row === last ) - ( b.row === last ) ||
					a.index - b.index;
			} )
			.forEach( function ( item ) {
				list.appendChild( item.row );
			} );

		hero.forEach( function ( row ) {
			list.insertBefore( row, list.firstChild );
		} );

		renumber();
	}

	function newId( type ) {
		return type + '-' + Math.random().toString( 36 ).slice( 2, 8 );
	}

	/** A bare row for a section that does not exist yet (starts off). */
	function newRow( type, label, isCopy ) {
		var id = newId( type );
		var li = document.createElement( 'li' );
		li.className = 'mk-home__row is-off is-new';
		li.setAttribute( 'data-id', id );
		li.setAttribute( 'data-type', type );
		li.innerHTML =
			'<div class="mk-home__bar">' +
			'<span class="mk-home__handle" aria-hidden="true">⋮⋮</span>' +
			'<input type="hidden" class="mk-home__type" />' +
			'<input type="number" min="1" max="999" step="1" class="mk-home__order" />' +
			'<div class="mk-home__name"><strong></strong> <span class="mk-sections__badge"></span>' +
			'<span class="mk-home__preview"></span></div>' +
			'<label class="mk-home__switch"><input type="hidden" class="mk-home__off" value="0" />' +
			'<input type="checkbox" class="mk-home__enabled" value="1" />' +
			'<span class="mk-home__switch-ui" aria-hidden="true"></span></label>' +
			'</div>' +
			'<div class="mk-home__links"><button type="button" class="button-link delete mk-home__delete"></button></div>';

		li.querySelector( '.mk-home__type' ).name = 'mk_section_type[' + id + ']';
		li.querySelector( '.mk-home__type' ).value = type;
		li.querySelector( '.mk-home__order' ).name = 'mk_section_order[' + id + ']';
		li.querySelector( '.mk-home__off' ).name = 'mk_section_enabled[' + id + ']';
		li.querySelector( '.mk-home__enabled' ).name = 'mk_section_enabled[' + id + ']';
		li.querySelector( 'strong' ).textContent = label;
		li.querySelector( '.mk-sections__badge' ).textContent = isCopy ? i18n.copyBadge : i18n.newBadge;
		li.querySelector( '.mk-home__preview' ).textContent = i18n.newNote || '';
		li.querySelector( '.mk-home__delete' ).textContent = i18n.remove || 'Delete';

		return li;
	}

	list.addEventListener( 'change', function ( event ) {
		var target = event.target;
		if ( target.classList.contains( 'mk-home__enabled' ) ) {
			target.closest( '.mk-home__row' ).classList.toggle( 'is-off', ! target.checked );
			markDirty();
		} else if ( target.classList.contains( 'mk-home__order' ) ) {
			var row = target.closest( '.mk-home__row' );
			var prev = rows().indexOf( row ) + 1;
			sortByNumbers( row, parseInt( target.value, 10 ) < prev );
			target.focus();
			markDirty();
		} else {
			markDirty();
		}
	} );

	list.addEventListener( 'input', function ( event ) {
		if ( ! event.target.classList.contains( 'mk-home__order' ) ) {
			markDirty();
		}
	} );

	list.addEventListener( 'click', function ( event ) {
		var row = event.target.closest( '.mk-home__row' );
		if ( ! row ) {
			return;
		}

		if ( event.target.classList.contains( 'mk-home__duplicate' ) ) {
			var label = row.querySelector( '.mk-home__name strong' ).textContent;
			row.parentNode.insertBefore( newRow( row.getAttribute( 'data-type' ), label, true ), row.nextSibling );
			renumber();
			markDirty();
			return;
		}

		if ( event.target.classList.contains( 'mk-home__delete' ) ) {
			var name = row.querySelector( '.mk-home__name strong' ).textContent;
			if ( ! window.confirm( ( i18n.confirmDelete || '%s' ).replace( '%s', name ) ) ) {
				return;
			}
			row.parentNode.removeChild( row );
			renumber();
			markDirty();
		}
	} );

	var addButton = document.getElementById( 'mk-home-add' );
	var addSelect = document.getElementById( 'mk-home-add-type' );
	if ( addButton && addSelect ) {
		addButton.addEventListener( 'click', function () {
			var option = addSelect.options[ addSelect.selectedIndex ];
			list.appendChild( newRow( addSelect.value, option.textContent, false ) );
			renumber();
			markDirty();
		} );
	}

	// Drag and drop with the sortable WordPress already ships.
	if ( window.jQuery && window.jQuery.fn && window.jQuery.fn.sortable ) {
		window.jQuery( list ).sortable( {
			handle: '.mk-home__handle',
			items: '> .mk-home__row:not([data-type="hero"])',
			axis: 'y',
			cursor: 'move',
			update: function () {
				renumber();
				markDirty();
			}
		} );
	}

	// A link to #mk-home-reels (from the Reels screen) opens that row's text.
	if ( window.location.hash ) {
		var target = document.getElementById( window.location.hash.slice( 1 ) );
		var details = target && target.querySelector( 'details' );
		if ( details ) {
			details.open = true;
			target.classList.add( 'is-highlighted' );
		}
	}

	form.addEventListener( 'submit', function () {
		dirty = false;
	} );

	window.addEventListener( 'beforeunload', function ( event ) {
		if ( ! dirty ) {
			return undefined;
		}
		event.preventDefault();
		event.returnValue = '';
		return '';
	} );
} )();
