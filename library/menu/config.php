<?php
/**
 * Menu module — the words and the fixed values.
 *
 * Everything a person might want to change without reading the rest lives here:
 * which post types are series, which are closed, a series' name in the menu,
 * the Links tab, every word the menu shows. The 'options' below are the values
 * Tiago settled on the menu's design page (3 Dec 2026, removed since; git history
 * has it).
 *
 * Read library/menu/README.md before changing anything else in this folder.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The menu's fixed values.
 *
 * @return array
 */
function tiagsspace_menu_config() {
	return array(
		// The series, in no particular order: rows.php orders them (open first,
		// newest post on top; then the Log; then the closed ones, last ended first).
		// A new series is one entry here (and its own name in tiagsspace_series_ui_name()).
		'series'    => array( 'hyper', 'strings', 'dusk', 'films', '4k-lento', 'log', 'cidade', 'campo' ),
		// Series that are finished: shown last, with both years.
		'closed'    => array( 'cidade', 'campo' ),
		// A series' name in the menu when it differs from tiagsspace_series_ui_name().
		// Films are shown as a series called Movimento (Tiago, 3 Dec 2026); the post type
		// and its /films/ address stay as they are.
		'names'     => array(
			'films'    => 'Movimento',
			'4k-lento' => '4K Lento',
		),
		// The taxonomies the menu reads (keys used in the data).
		'taxonomies' => array(
			'time'   => 'from',
			'place'  => 'places',
			'medium' => 'medium',
			'branch' => 'log-branch',
		),
		// Pictures in a row: at most this many are sent; the row's count says the rest ("+N").
		'strip_max' => 24,
		// The menu's own small copy of each set's archive picture: twice the row's 56px.
		'thumb_height' => 112,
		// How long the built data may live without being rebuilt (the safety net when a
		// change is missed by every hook; see cache.php).
		'ttl'       => 12 * HOUR_IN_SECONDS,
		// The folder before the site's name, with Series … Medium sliding out beside it (true),
		// or no folder: the plus (the lines) at the top right is the only way in, opens on the
		// page's own tab, and all six tabs slide out to its left (false; Tiago, 4 Dec 2026).
		'folder'    => false,
		// The tabs' icons and the folder before the site's name: 'marks' (on trial, Tiago,
		// 4 Dec 2026: set P4 "Faces and voices" of library/images/graphics.html, illustrations
		// from his animated picture), 'emoji' ("Tiago's line, option 2") or 'drawn' (the line
		// drawings of library/menu/icons.php).
		'icons'     => 'marks',
		// The illustrations: a file name in library/images/menu-marks/ (without .png), drawn
		// in the page's ink. The folder is a word set in the site's Lora instead ('word').
		'marks'     => array(
			'folder' => array( 'word' => 'THG' ),
			'series' => '12-lambda',
			'time'   => '16-swirl',
			'place'  => '24-winding-line',
			'medium' => '23-face-headphones',
			'links'  => '14-paperclip',
			'about'  => '17-face',
			// The menu's lines at the top right: the plus, turning a quarter into a cross that
			// closes while the menu is open (Tiago, 4 Dec 2026, chosen on graphics.html)
			'lines'  => '09-plus',
			// Before the site's name, when there is no folder: a mark only, no link (Tiago,
			// 4 Dec 2026: THG drawn like the picture's TSH; the torn flag 08 before). Empty for none.
			'name'   => '25-thg',
		),
		// The emojis: each tab's, and the folder's shut and open faces. The tab's word
		// (tiagsspace_menu_words() 'tabs') is what screen readers say.
		'emoji'     => array(
			'folder' => array( '📁', '📂' ),
			'series' => '🗃️',
			'time'   => '🗓️',
			'place'  => '📌',
			'medium' => '🏷️',
			'links'  => '🔗',
			'about'  => '📟',
		),
	);
}

/**
 * The Links tab: the links that leave the site, [ type, name, url ]. The type is written
 * once, on its first row. The Index, About and Email are on the About tab (below).
 *
 * @return array<int, array{type:string,name:string,url:string}>
 */
function tiagsspace_menu_links() {
	$rows  = array(
		array( 'Platforms', 'Instagram', 'https://www.instagram.com/tiagsssss/' ),
		array( 'Platforms', 'SoundCloud', 'https://soundcloud.com/tiagsssss' ),
		array( 'Platforms', 'Mixcast', 'https://podcasts.apple.com/ca/podcast/4k-lento/id1445312236' ),
		array( 'Platforms', 'Tumblr', 'https://tiagssssspace.tumblr.com/' ),
		array( 'Platforms', 'Resident Advisor', 'https://ra.co/dj/tiagsssss' ),
		array( 'Lists', 'Reading', 'https://goodreads.com/tiags' ),
		array( 'Lists', 'Watching', 'https://letterboxd.com/tiagsssss/' ),
		array( 'Lists', 'Collecting', 'https://tiags.tumblr.com/' ),
	);
	return tiagsspace_menu_link_rows( $rows );
}

/**
 * The About tab (opened from the top right with Links, Tiago 4 Dec 2026): the Index
 * page (the Index is a page, linked from here; Tiago, 3 Dec 2026), the About page and the
 * email, in the same rows as Links.
 *
 * @return array<int, array{type:string,name:string,url:string}>
 */
function tiagsspace_menu_about() {
	$about = get_page_by_path( 'about' );
	return tiagsspace_menu_link_rows( array(
		array( 'Pages', 'Index', tiagsspace_menu_index_url() ),
		array( 'About', 'About', $about ? get_permalink( $about ) : home_url( '/about/' ) ),
		array( 'About', 'Email', 'mailto:mail@tiags.space' ),
	) );
}

/** [ type, name, url ] lists as rows. */
function tiagsspace_menu_link_rows( $rows ) {
	return array_map( function ( $r ) {
		return array( 'type' => $r[0], 'name' => $r[1], 'url' => $r[2] );
	}, $rows );
}

/**
 * Every word the menu shows or reads out, in one table, passed to the script
 * (library/js/menu/menu.js). %s is filled by the script.
 *
 * @return array
 */
function tiagsspace_menu_words() {
	$folder = ! empty( tiagsspace_menu_config()['folder'] );
	return array(
		'menu'      => 'Menu',
		'tablist'   => 'Ways into the archive',
		'tabs'      => array(
			'series' => 'Series',
			'time'   => 'Time',
			'place'  => 'Place',
			'medium' => 'Medium',
			'links'  => 'Links',
			'about'  => 'About',
		),
		// The tabs shown at the top right, beside the menu's lines (the rest beside the folder;
		// all of them when there is no folder)
		'right'     => $folder ? array( 'links', 'about' ) : array( 'series', 'time', 'place', 'medium', 'links', 'about' ),
		// The lines at the top right (beside the folder they open on Links; alone, on the
		// page's own tab)
		'lines'     => array( 'open' => $folder ? 'Open the menu on Links' : 'Open the menu', 'close' => 'Close the menu' ),
		'heads'     => array(
			'series' => 'Series',
			'year'   => 'Year',
			'kind'   => 'Kind',
			'place'  => 'Place',
			'medium' => 'Medium',
			'from'   => 'From',
			'to'     => 'To',
			'images' => 'Images',
		),
		'dated'     => 'Dated',
		'posted'    => 'Posted',
		'months'    => array( 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December' ),
		'open'      => 'Show %s’s branches',
		'openKinds' => 'Show %s’s kinds',
		'openMonths' => 'Show the months of %s',
		'loading'   => '...',
		'failed'    => 'The menu could not load.',
		'retry'     => 'Try again',
		'map'       => array(
			'label'    => 'Map of places. Arrows move it, plus and minus zoom, 0 shows the whole map.',
			'places'   => 'Places',
			'zoomIn'   => 'Zoom in',
			'zoomOut'  => 'Zoom out',
			'whole'    => 'Whole map',
			'wheelMac' => '⌘ + scroll to zoom',
			'wheel'    => 'Ctrl + scroll to zoom',
			'touch'    => 'Use two fingers to move the map',
			'dot'      => '%1$s, %2$s sets',
		),
	);
}
