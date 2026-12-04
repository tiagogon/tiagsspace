<?php
/**
 * Menu module — the tabs' icons.
 *
 * Drawn like the cursors and the menu's lines (Tiago, 4 Dec 2026, "lines only", set 3 of
 * library/images/graphics.html): the 36-unit grid, nothing inside, the cursor's line in the
 * page's ink at any size (non-scaling, _region-header-nav.scss) and a few ink dots. The line
 * folder before the site's name (header.php) is of the same family.
 *
 * A new tab's icon is one entry here: `menu-icon__l` for a line, `menu-icon__i` for an ink dot.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each tab's drawing, the inside of a 36-unit svg.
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
 * One tab's icon as an svg (decorative: the tab's word is beside it for screen readers).
 *
 * @param string $key A tab key (series, time, place, medium, links, about).
 * @return string Empty when the tab has no drawing.
 */
function tiagsspace_menu_icon( $key ) {
	$drawings = tiagsspace_menu_icon_drawings();
	if ( ! isset( $drawings[ $key ] ) ) {
		return '';
	}
	return '<svg class="menu-icon" viewBox="0 0 36 36" width="42" height="42" aria-hidden="true" focusable="false">' . $drawings[ $key ] . '</svg>';
}
