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
		$term = get_queried_object();
		return array( 'tab' => 'time', 'key' => ( $term && preg_match( '/^\d{4}$/', $term->name ) ) ? 'd' . $term->name : '' );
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
