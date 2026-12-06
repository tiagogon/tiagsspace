<?php
/**
 * Menu module — where the visitor is: which tab opens first and which row is marked.
 *
 * Worked out per page (each cached page carries its own), from the main query.
 * Keys are the rows' keys (rows.php): a series' post type, "log-<branch id>",
 * a place's or medium's term id, "d<year>" (Dated), "p<year>" (Posted),
 * "p<year>-<month>" (a month).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @return array{tab:string,key:string}
 */
function tiagsspace_menu_current() {
	$cfg = tiagsspace_menu_config();
	$tax = $cfg['taxonomies'];
	$at  = array( 'tab' => 'series', 'key' => '' );

	// The About and Index pages: the About tab, where both are rows
	if ( is_page( array( 'about', 'index' ) ) ) {
		return array( 'tab' => 'about', 'key' => '' );
	}

	if ( is_tax( $tax['branch'] ) ) {
		return array( 'tab' => 'series', 'key' => 'log-' . get_queried_object_id() );
	}
	if ( is_tax( $tax['place'] ) ) {
		return array( 'tab' => 'place', 'key' => (string) get_queried_object_id() );
	}
	if ( is_tax( $tax['medium'] ) ) {
		return array( 'tab' => 'medium', 'key' => (string) get_queried_object_id() );
	}
	if ( is_tax( $tax['time'] ) ) {
		return array( 'tab' => 'time', 'key' => '' );   // the Dated rows are gone for now (rows.php): no row to mark
	}
	if ( is_date() ) {
		$y = (int) get_query_var( 'year' );
		$m = (int) get_query_var( 'monthnum' );
		if ( ! $y ) {
			return $at;
		}
		return array( 'tab' => 'time', 'key' => ( is_month() && $m ) ? 'p' . $y . '-' . $m : 'p' . $y );
	}
	foreach ( $cfg['series'] as $type ) {
		if ( is_post_type_archive( $type ) || is_singular( $type ) ) {
			return array( 'tab' => 'series', 'key' => $type );
		}
	}
	return $at;
}

/**
 * The tab the menu opens on by itself on this page, or '' (Tiago, 6 Dec 2026): a series'
 * archive, a Log branch, a Place, a Medium and a year or month of publication. menu-restore.js
 * opens it only on a window of 1600px or more, never after the visitor closed the menu by hand
 * in that tab, and never when the page's own history entry says it was closed.
 *
 * @return string
 */
function tiagsspace_menu_opens_here() {
	$cfg = tiagsspace_menu_config();
	$tax = $cfg['taxonomies'];
	$yes = is_post_type_archive( $cfg['series'] )
		|| is_tax( array( $tax['place'], $tax['medium'], $tax['branch'] ) )
		|| ( is_date() && get_query_var( 'year' ) );
	if ( ! $yes ) {
		return '';
	}
	$at = tiagsspace_menu_current();
	return $at['tab'];
}
