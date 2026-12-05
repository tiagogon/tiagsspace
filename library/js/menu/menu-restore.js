/**
 * The menu, open again before the first paint (printed inline at the top of <head> by
 * library/menu/render.php; no request).
 *
 * From 1200px the menu stays open while the visitor goes from one of its links to the
 * next page (Tiago, 5 Dec 2026). menu.js leaves a note in sessionStorage on that click
 * ('tiagsspace-menu-next'), and keeps the menu's state in the page's history entry
 * (history.state.tgMenu), so Back or a reload finds it open. Here, before anything is
 * drawn, the <html> classes that show the sheet open and the page narrowed are set, so the
 * first paint is already the final layout (Masonry lays the grids out narrow from the
 * start). menu.js then draws the rows (library/js/menu/menu.js, restore()).
 *
 * Reads sessionStorage and history.state, nothing else; no layout read.
 */
( function () {
	try {
		if ( ! window.matchMedia( '(min-width: 1200px)' ).matches ) {
			return;
		}
		var here = location.href.split( '#' )[ 0 ];
		var note = null;
		var raw = sessionStorage.getItem( 'tiagsspace-menu-next' );
		if ( raw ) {
			sessionStorage.removeItem( 'tiagsspace-menu-next' );   // used once, on the next page only
			var n = JSON.parse( raw );
			if ( n && n.url === here && Date.now() - n.t < 60000 ) {
				note = n;
			}
		}
		if ( ! note && history.state && history.state.tgMenu ) {
			note = history.state.tgMenu;
			note.keys = false;   // Back or a reload: the focus stays on the page
		}
		if ( ! note ) {
			return;
		}
		window.tiagsspaceMenuRestore = note;
		document.documentElement.classList.add( 'menu-open', 'menu-docked', 'menu-restoring' );
	} catch ( e ) {
		// no storage, no history state: the menu opens closed, as on any page
	}
} )();
