/**
 * The theme's Masonry setup, shared by the single-set galleries
 * (template-parts/entry-gallery.php) and the archive grid
 * (template-parts/archive-grid.php).
 *
 *   var msnry = tiagsspaceMasonry( element, options );
 *
 * Same options as Masonry. The instance is the jQuery one, so the scripts that
 * read $grid.data( 'masonry' ) (gallery editor, reorder keys) keep working.
 *
 * 1. Lays out at once. No imagesLoaded: every item reserves its height with
 *    the .imgcontainer `padding-bottom: <ratio>%` box, so the images are not
 *    needed to place it. Waiting for them held the layout until every image on
 *    the page had downloaded.
 *
 * 2. Exact columns. Masonry reads its column from the sizer's computed width,
 *    which the browser rounds to 1/64 px; on a fine sizer (1/48) the error
 *    grows with each column, up to ~0.25px at the right edge: hairlines in
 *    edge-to-edge galleries. The column is snapped to an exact fraction of the
 *    container (only without a gutter, which the theme never sets).
 *
 * 3. One ResizeObserver per grid relays out (instantly, once per frame) when
 *    an item's HEIGHT changes while its width does not: a 3D model or an audio
 *    player settling, a caption reflowing when the web font arrives. A width
 *    change is a window resize, which Masonry handles itself; reacting to it
 *    too would lay out twice. Items added later (Infinite Scroll) are observed
 *    after each layout.
 *
 * 4. The grid's own width changing while the window's does not (the menu docked
 *    beside the page, library/js/menu/menu.js) relays out at once: a second
 *    ResizeObserver on the grid element. A window resize is left to Masonry.
 *
 * 5. Every grid is kept in a list: tiagsspaceMasonry.layoutAll() lays them all out
 *    at once, synchronously (the menu calls it right after narrowing the page, so
 *    it can keep the visitor's place in the same frame).
 *    layoutAll( { near: el, margin: px } ) places at once only what decides where
 *    `el` lands and what is seen around it: every item above it (their heights
 *    move it) and the items down to `margin` below it. The rest is placed in the
 *    next frames, out of sight, in chunks; each grid's height waits for its last
 *    item, so the page never gets shorter under the visitor. A layout() in between
 *    drops what was waiting (it starts over); layoutItems() (appended(), Infinite
 *    Scroll) places it first, so new items go below it.
 */
( function ( window, $ ) {
	'use strict';

	if ( ! $ || ! $.fn.masonry ) {
		return;
	}

	function snapColumns( msnry ) {
		var measure = msnry.measureColumns;
		msnry.measureColumns = function () {
			measure.call( this );
			if ( this.containerWidth > 0 && this.columnWidth > 0 && ! this.gutter ) {
				var cols = Math.max( 1, Math.round( this.containerWidth / this.columnWidth ) );
				this.cols = cols;
				this.columnWidth = this.containerWidth / cols;
			}
		};
	}

	function layoutInstant( msnry ) {
		msnry.options.layoutInstant = true;
		msnry.layout();
		delete msnry.options.layoutInstant;
	}

	function watchHeights( msnry ) {
		if ( ! ( 'ResizeObserver' in window ) ) {
			return;
		}
		var sizes = new WeakMap();
		var frame = 0;

		var ro = new ResizeObserver( function ( entries ) {
			var changed = false;
			for ( var i = 0; i < entries.length; i++ ) {
				var box = entries[ i ].borderBoxSize && entries[ i ].borderBoxSize[ 0 ];
				var w = box ? box.inlineSize : entries[ i ].contentRect.width;
				var h = box ? box.blockSize : entries[ i ].contentRect.height;
				var last = sizes.get( entries[ i ].target );
				sizes.set( entries[ i ].target, [ w, h ] );
				if ( last && Math.abs( last[ 0 ] - w ) < 0.5 && Math.abs( last[ 1 ] - h ) >= 0.5 ) {
					changed = true;
				}
			}
			if ( changed && ! frame ) {
				frame = window.requestAnimationFrame( function () {
					frame = 0;
					layoutInstant( msnry );
				} );
			}
		} );

		function observeItems() {
			for ( var i = 0; i < msnry.items.length; i++ ) {
				ro.observe( msnry.items[ i ].element ); // a no-op when already observed
			}
		}
		observeItems();
		msnry.on( 'layoutComplete', observeItems );
	}

	var grids = [];

	/* ---------- Placing in parts (layoutAll( { near, margin } )) ---------- */
	var CHUNK = 200; // items per frame for what waits
	var waiting = []; // { msnry, items, next } (items null: the whole grid)
	var waitFrame = 0;

	// Place items[ from … ] where Masonry's column heights stand, until stop( i ) says to
	// stop before item i. Masonry's own layoutItems(), minus the container's height.
	function place( msnry, items, from, stop ) {
		var queue = [];
		var i = from;
		for ( ; i < items.length && ! ( stop && stop( i ) ); i++ ) {
			var p = msnry._getItemLayoutPosition( items[ i ] );
			p.item = items[ i ];
			p.isInstant = true;
			queue.push( p );
			if ( stop && stop.seen ) {
				stop.seen( items[ i ], p );
			}
		}
		msnry._processLayoutQueue( queue );
		return i;
	}

	function cancel( msnry ) {
		waiting = waiting.filter( function ( w ) {
			return w.msnry !== msnry;
		} );
	}

	// Finish one waiting grid now, or by up to `chunk` items
	function finish( w, chunk ) {
		if ( ! w.items ) {
			layoutInstant( w.msnry );
			return true;
		}
		var start = w.next;
		w.next = place( w.msnry, w.items, w.next, chunk ? function ( i ) {
			return i - start >= chunk;
		} : null );
		if ( w.next < w.items.length ) {
			return false;
		}
		w.msnry._postLayout();
		return true;
	}

	function flush( msnry ) {
		var mine = waiting.filter( function ( w ) {
			return w.msnry === msnry;
		} );
		cancel( msnry );
		mine.forEach( function ( w ) {
			finish( w );
		} );
	}

	function waitLater() {
		if ( waitFrame ) {
			return;
		}
		waitFrame = window.requestAnimationFrame( function () {
			waitFrame = 0;
			var budget = CHUNK;
			while ( waiting.length && budget > 0 ) {
				var w = waiting.shift(); // out first: a whole grid's layout() cancels its own entries
				var before = w.items ? w.next : 0;
				if ( ! finish( w, budget ) ) {
					waiting.unshift( w );
				}
				budget -= w.items ? w.next - before : CHUNK;
			}
			if ( waiting.length ) {
				waitLater();
			}
		} );
	}

	// The item of a grid holding `el` (a grid's items are its children)
	function itemOf( msnry, el ) {
		while ( el && el.parentNode !== msnry.element ) {
			el = el.parentNode;
		}
		return el ? msnry.getItem( el ) : null;
	}

	// One grid, placed in part: its items up to `margin` below `near` now, the rest later.
	// near inside the grid: down to its item and on. near above the grid: what starts within
	// margin of it. Returns nothing; queues the rest.
	function layoutPart( msnry, near, margin ) {
		cancel( msnry );
		msnry._resetLayout();
		msnry._manageStamps();
		var items = msnry._getItemsForLayout( msnry.items );
		msnry._emitCompleteOnItems( 'layout', items );
		var target = itemOf( msnry, near );
		var limit = null; // in px from the grid's top: every column past it, stop
		var stop = function () {
			return limit !== null && Math.min.apply( Math, msnry.colYs ) > limit;
		};
		if ( target ) {
			stop.seen = function ( item, p ) {
				if ( item === target ) {
					limit = p.y + target.size.outerHeight + margin;
				}
			};
		} else {
			limit = near.getBoundingClientRect().bottom + margin - msnry.element.getBoundingClientRect().top;
		}
		var next = place( msnry, items, 0, stop );
		if ( next >= items.length ) {
			msnry._postLayout();
			return;
		}
		waiting.push( { msnry: msnry, items: items, next: next } );
	}

	function watchWidth( msnry ) {
		if ( ! ( 'ResizeObserver' in window ) ) {
			return;
		}
		var winW = window.innerWidth;
		var frame = 0;
		new ResizeObserver( function ( entries ) {
			if ( window.innerWidth !== winW ) { // a window resize: Masonry's own
				winW = window.innerWidth;
				return;
			}
			var w = entries[ 0 ].contentRect.width; // the content box, as Masonry's size.innerWidth
			if ( frame || ! msnry.size || Math.abs( msnry.size.innerWidth - w ) < 0.5 ) {
				return; // laid out at this width already (layoutAll())
			}
			frame = window.requestAnimationFrame( function () {
				frame = 0;
				layoutInstant( msnry );
			} );
		} ).observe( msnry.element );
	}

	window.tiagsspaceMasonry = function ( element, options ) {
		var $grid = $( element );
		if ( ! $grid.length ) {
			return null;
		}
		$grid.masonry( $.extend( {}, options, { initLayout: false } ) );
		var msnry = $grid.data( 'masonry' );
		snapColumns( msnry );
		msnry.layout(); // the first layout is instant
		watchHeights( msnry );
		if ( grids.indexOf( msnry ) < 0 ) {
			grids.push( msnry );
			watchWidth( msnry );
			// What waits is dropped by a new layout and placed first by layoutItems()
			var layout = msnry.layout;
			msnry.layout = function () {
				cancel( this );
				return layout.apply( this, arguments );
			};
			var layoutItems = msnry.layoutItems;
			msnry.layoutItems = function () {
				flush( this );
				return layoutItems.apply( this, arguments );
			};
		}
		return msnry;
	};

	window.tiagsspaceMasonry.layoutAll = function ( opts ) {
		grids = grids.filter( function ( m ) {
			return m.element && m.element.isConnected;
		} );
		var near = opts && opts.near && opts.near.isConnected ? opts.near : null;
		if ( ! near ) {
			grids.forEach( layoutInstant );
			return;
		}
		var margin = opts.margin || window.innerHeight;
		// In page order: a grid's place depends on the grids above it
		grids.sort( function ( a, b ) {
			return a.element.compareDocumentPosition( b.element ) & 4 ? -1 : 1; // 4: b follows a
		} );
		grids.forEach( function ( m ) {
			var where = m.element.compareDocumentPosition( near );
			if ( where & 16 ) { // near inside this grid
				layoutPart( m, near, margin );
			} else if ( where & 4 ) { // near below this grid: its height moves near
				layoutInstant( m );
			} else if ( near.getBoundingClientRect().bottom + margin > m.element.getBoundingClientRect().top ) {
				layoutPart( m, near, margin ); // starts within sight of near
			} else {
				cancel( m );
				waiting.push( { msnry: m, items: null } ); // out of sight: later
			}
		} );
		if ( waiting.length ) {
			waitLater();
		}
	};
} )( window, window.jQuery );
