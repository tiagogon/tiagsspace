<?php
/**
 * Menu module — the tabs' icons and the folder before the site's name.
 *
 * Three looks, one switch: tiagsspace_menu_config() 'icons'.
 * - 'marks' (on trial, Tiago, 4 Dec 2026, set P4 of library/images/graphics.html): the
 *   illustrations of library/images/menu-marks/ (cut from his animated picture, white on
 *   transparent, 96px), each used as a mask over the page's ink, so they follow light and dark
 *   pages. The folder may be a word set in the site's Lora ('THG', at the size of the picture's
 *   own TSH) or one of the illustrations. Nothing changes when the menu opens.
 * - 'emoji' (Tiago, 4 Dec 2026, chosen on library/images/graphics.html, "Tiago's line,
 *   option 2"): the emojis of tiagsspace_menu_config() 'emoji', drawn by the visitor's own
 *   emoji font (core's emoji replacer is off, library/helpers.php). The folder is 📁, 📂
 *   while the menu is open.
 * - 'drawn' (kept for later): drawn like the cursors and the menu's lines, set 3 "lines only"
 *   of graphics.html: the 36-unit grid, nothing inside, the cursor's line in the page's ink at
 *   any size (non-scaling, _region-header-nav.scss) and a few ink dots; the folder is the
 *   folder cursor's outline.
 *
 * A new tab's icon is one illustration and one emoji in config.php, and one drawing here (`menu-icon__l` for a
 * line, `menu-icon__i` for an ink dot).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** 'marks', 'emoji' or 'drawn'. */
function tiagsspace_menu_icon_style() {
	$cfg = tiagsspace_menu_config();
	return ( isset( $cfg['icons'] ) && in_array( $cfg['icons'], array( 'marks', 'drawn' ), true ) ) ? $cfg['icons'] : 'emoji';
}

/**
 * One illustration of library/images/menu-marks/ as a mask in the ink ('marks').
 *
 * @param string $name  File name without .png.
 * @param string $class The span's class.
 * @param array  $vars  More custom properties for its style, name (without --) => value.
 * @return string Empty when the file is missing.
 */
function tiagsspace_menu_mark( $name, $class, $vars = array() ) {
	$rel = 'library/images/menu-marks/' . sanitize_file_name( $name ) . '.png';
	if ( ! is_file( get_template_directory() . '/' . $rel ) ) {
		return '';
	}
	$url   = add_query_arg( 'ver', tiagsspace_asset_ver( '/' . $rel ), get_template_directory_uri() . '/' . $rel );
	$style = '--mark:url("' . esc_url( $url ) . '")';
	foreach ( $vars as $prop => $value ) {
		$style .= ';--' . sanitize_key( $prop ) . ':' . $value;
	}
	return '<span class="' . esc_attr( $class ) . '" style="' . esc_attr( $style ) . '" aria-hidden="true"></span>';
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
 * The illustration before the site's name ('marks' 'name', only without the folder): a mark,
 * not a link, in the header's line (header.php), so it blends and fades with the title.
 *
 * @return string Empty when there is none.
 */
function tiagsspace_menu_name_mark() {
	$cfg = tiagsspace_menu_config();
	if ( ! empty( $cfg['folder'] ) || 'marks' !== tiagsspace_menu_icon_style() || empty( $cfg['marks']['name'] ) ) {
		return '';
	}
	return tiagsspace_menu_mark( $cfg['marks']['name'], 'menu-name-mark' );
}

/**
 * One tab's icon (decorative: the tab's word is beside it for screen readers).
 *
 * @param string $key A tab key (series, time, place, medium, links, about).
 * @return string Empty when the tab has none.
 */
function tiagsspace_menu_icon( $key ) {
	if ( 'marks' === tiagsspace_menu_icon_style() ) {
		$marks = tiagsspace_menu_config()['marks'];
		return ( empty( $marks[ $key ] ) || ! is_string( $marks[ $key ] ) ) ? '' : tiagsspace_menu_mark( $marks[ $key ], 'menu-mark' );
	}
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
	if ( 'marks' === tiagsspace_menu_icon_style() ) {
		$folder = tiagsspace_menu_config()['marks']['folder'];
		if ( is_array( $folder ) && isset( $folder['word'] ) ) {
			echo '<span class="menu-folder-word" aria-hidden="true"><span>' . esc_html( $folder['word'] ) . '</span></span>';
		} else {
			echo tiagsspace_menu_mark( (string) $folder, 'menu-folder-mark' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside
		}
		return;
	}
	if ( 'emoji' === tiagsspace_menu_icon_style() ) {
		$faces = (array) tiagsspace_menu_config()['emoji']['folder'];
		$shut  = $faces[0];
		$open  = isset( $faces[1] ) ? $faces[1] : $faces[0];
		echo '<span class="menu-folder-emoji" aria-hidden="true"><span class="menu-folder-emoji__shut">' . esc_html( $shut ) . '</span><span class="menu-folder-emoji__open">' . esc_html( $open ) . '</span></span>';
		return;
	}
	echo '<svg class="menu-folder" viewBox="0 0 36 36" width="42" height="42" aria-hidden="true" focusable="false"><path d="M3 28V8Q3 6 5 6H12.5Q14 6 15 7.5L15.8 8.5H31Q33 8.5 33 10.5V28Q33 30 31 30H5Q3 30 3 28Z"/><g class="menu-folder__front"><path d="M3 15Q3 13 5 13H31Q33 13 33 15"/></g></svg>';
}
