<?php
/**
 * Menu module — the tabs' icons and the folder before the site's name.
 *
 * Two looks, one switch: tiagsspace_menu_config() 'icons'.
 * - 'emoji' (Tiago, 4 Dec 2026, chosen on library/images/graphics.html, "Tiago's line,
 *   option 2"): the emojis of tiagsspace_menu_config() 'emoji', drawn by the visitor's own
 *   emoji font (core's emoji replacer is off, library/helpers.php). The folder is 📁, 📂
 *   while the menu is open.
 * - 'drawn' (kept for later): drawn like the cursors and the menu's lines, set 3 "lines only"
 *   of graphics.html: the 36-unit grid, nothing inside, the cursor's line in the page's ink at
 *   any size (non-scaling, _region-header-nav.scss) and a few ink dots; the folder is the
 *   folder cursor's outline.
 *
 * A new tab's icon is one emoji in config.php, and one drawing here (`menu-icon__l` for a
 * line, `menu-icon__i` for an ink dot).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** 'emoji' or 'drawn'. */
function tiagsspace_menu_icon_style() {
	$cfg = tiagsspace_menu_config();
	return ( isset( $cfg['icons'] ) && 'drawn' === $cfg['icons'] ) ? 'drawn' : 'emoji';
}

/**
 * Each tab's drawing, the inside of a 36-unit svg ('drawn').
 *
 * @return array<string, string>
 */
function tiagsspace_menu_icon_drawings() {
	return array(
		// Books on a shelf, the last one leaning
		'series' => '<path class="menu-icon__l" d="M9 7V29.5M14.5 7V29.5M20 9.5V29.5M23.5 9.5L29.5 28.5M5 30.5H31"/>',
		// A clock's hands
		'time'   => '<circle class="menu-icon__l" cx="18" cy="18" r="12.5"/><path class="menu-icon__l" d="M18 11V18H24"/>',
		// Cross-hairs on a dot
		'place'  => '<circle class="menu-icon__l" cx="18" cy="18" r="8.5"/><path class="menu-icon__l" d="M18 4V9.5M18 26.5V32M4 18H9.5M26.5 18H32"/><circle class="menu-icon__i" cx="18" cy="18" r="1.9"/>',
		// A viewfinder
		'medium' => '<path class="menu-icon__l" d="M5 11V7Q5 5 7 5H11M25 5H29Q31 5 31 7V11M31 25V29Q31 31 29 31H25M11 31H7Q5 31 5 29V25"/><circle class="menu-icon__l" cx="18" cy="18" r="5.5"/>',
		// An arrow going out
		'links'  => '<path class="menu-icon__l" d="M9 27L26.5 9.5M13 9H27V23"/>',
		// An i
		'about'  => '<circle class="menu-icon__l" cx="18" cy="18" r="12.5"/><path class="menu-icon__l" d="M18 16.5V25"/><circle class="menu-icon__i" cx="18" cy="11.6" r="1.5"/>',
	);
}

/**
 * One tab's icon (decorative: the tab's word is beside it for screen readers).
 *
 * @param string $key A tab key (series, time, place, medium, links, about).
 * @return string Empty when the tab has none.
 */
function tiagsspace_menu_icon( $key ) {
	if ( 'emoji' === tiagsspace_menu_icon_style() ) {
		$emoji = tiagsspace_menu_config()['emoji'];
		if ( empty( $emoji[ $key ] ) || ! is_string( $emoji[ $key ] ) ) {
			return '';
		}
		return '<span class="menu-emoji">' . esc_html( $emoji[ $key ] ) . '</span>';
	}
	$drawings = tiagsspace_menu_icon_drawings();
	if ( ! isset( $drawings[ $key ] ) ) {
		return '';
	}
	return '<svg class="menu-icon" viewBox="0 0 36 36" width="42" height="42" aria-hidden="true" focusable="false">' . $drawings[ $key ] . '</svg>';
}

/**
 * The folder inside the menu's toggle (header.php): 📁 and 📂 stacked, the open one shown
 * while the menu is open; or the drawn folder, whose front's edge drops into it. Opening is
 * the class .is-open on the toggle (library/js/menu/menu.js); styles in _region-header-nav.scss.
 */
function tiagsspace_menu_folder_render() {
	if ( 'emoji' === tiagsspace_menu_icon_style() ) {
		$faces = (array) tiagsspace_menu_config()['emoji']['folder'];
		$shut  = $faces[0];
		$open  = isset( $faces[1] ) ? $faces[1] : $faces[0];
		echo '<span class="menu-folder-emoji" aria-hidden="true"><span class="menu-folder-emoji__shut">' . esc_html( $shut ) . '</span><span class="menu-folder-emoji__open">' . esc_html( $open ) . '</span></span>';
		return;
	}
	echo '<svg class="menu-folder" viewBox="0 0 36 36" width="42" height="42" aria-hidden="true" focusable="false"><path d="M3 28V8Q3 6 5 6H12.5Q14 6 15 7.5L15.8 8.5H31Q33 8.5 33 10.5V28Q33 30 31 30H5Q3 30 3 28Z"/><g class="menu-folder__front"><path d="M3 15Q3 13 5 13H31Q33 13 33 15"/></g></svg>';
}
