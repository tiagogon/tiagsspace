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
			note.t = 0;          // and no transition: the page left was not the menu's
		}
		if ( ! note ) {
			return;
		}
		window.tiagsspaceMenuRestore = note;
		var html = document.documentElement;
		html.classList.add( 'menu-open', 'menu-docked', 'menu-restoring' );
		// Arrived from one of the menu's links: the step from the last page is a view transition
		// (where the browser has them between pages), the sheet held still and the page
		// cross-fading (_region-menu.scss, html.menu-vt-page). The last page opted in on the
		// click (menu.js); every other link of the site has no transition.
		if ( note.t && 'onpagereveal' in window && ! window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
			var opt = document.createElement( 'style' );
			opt.id = 'tg-page-vt';
			opt.textContent = '@view-transition{navigation:auto}';
			document.head.appendChild( opt );
			html.classList.add( 'menu-vt-page' );
			window.addEventListener( 'pagereveal', function ( e ) {
				var done = function () { html.classList.remove( 'menu-vt-page' ); opt.remove(); };
				if ( e.viewTransition ) { e.viewTransition.ready.catch( done ); e.viewTransition.finished.then( done, done ); } else { done(); }   // a transition skipped (a hidden tab) is no error
			}, { once: true } );
		}
	} catch ( e ) {
		// no storage, no history state: the menu opens closed, as on any page
	}
} )();
