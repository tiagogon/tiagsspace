<?php
/**
 * Places module — entry point (required from functions.php).
 *
 * Where each `places` term is on the earth: its confirmed spot, how a new place gets
 * one (looked up in the background, then confirmed by hand), and the coast those spots
 * are drawn on. The menu's Place map is the first reader; others may follow. Readers
 * call the functions below and nothing else: the menu reads places, places never read
 * the menu.
 *
 *   geo.php           the model: spot, kind, waiting state, the lookup job, the hooks
 *   geocoder.php      the outside lookup service (Nominatim), the only file that knows it
 *   admin.php         the admin notice, the place's edit page, the block editor message
 *   admin-list.php    the Places screen: views by state, the Map column, row actions, overview map
 *   cli.php           wp tiagsspace places import | status | lookup
 *   places-geo.json   the 74 places of 29 Nov 2026, read by `wp tiagsspace places import`
 *   land.json         the whole map's coast, a simple line (Natural Earth, public domain)
 *   land-fine.json    the fine coast, for a zoomed map; both built by bin/menu-land.py
 *
 * Read README.md before changing it.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TIAGSSPACE_PLACES_TAX', 'places' );

require_once __DIR__ . '/geocoder.php';
require_once __DIR__ . '/geo.php';
require_once __DIR__ . '/admin.php';
require_once __DIR__ . '/admin-list.php';
require_once __DIR__ . '/cli.php';

/**
 * A place's confirmed spot, or null: no spot confirmed yet, or "No dot" decided.
 *
 * @return array{lat: float, lng: float, kind: string}|null
 */
function tiagsspace_place_geo( $term_id ) {
	$kind = (string) get_term_meta( $term_id, 'geo_kind', true );
	if ( 'none' === $kind ) {
		return null;
	}
	$lat = get_term_meta( $term_id, 'lat', true );
	$lng = get_term_meta( $term_id, 'lng', true );
	if ( ! is_numeric( $lat ) || ! is_numeric( $lng ) ) {
		return null;
	}
	return array(
		'lat'  => round( (float) $lat, 5 ),
		'lng'  => round( (float) $lng, 5 ),
		'kind' => in_array( $kind, tiagsspace_place_geo_kinds(), true ) ? $kind : 'point',
	);
}

/**
 * Confirm a place's spot. Written through ACF when it is there, so the place's edit
 * page shows the values as its own; any waiting suggestion is dropped.
 */
function tiagsspace_place_set_geo( $term_id, $lat, $lng, $kind = 'point' ) {
	$kind = in_array( $kind, tiagsspace_place_geo_kinds(), true ) ? $kind : 'point';
	tiagsspace_place_geo_write( $term_id, array(
		'lat'      => round( (float) $lat, 5 ),
		'lng'      => round( (float) $lng, 5 ),
		'geo_kind' => $kind,
	) );
	tiagsspace_place_geo_set_state( $term_id, '' );
}

/**
 * "No dot": the place stays off every map, as a decision (never looked up again).
 */
function tiagsspace_place_set_no_dot( $term_id ) {
	tiagsspace_place_geo_write( $term_id, array( 'lat' => null, 'lng' => null, 'geo_kind' => 'none' ) );
	tiagsspace_place_geo_set_state( $term_id, '' );
}

/**
 * The kinds a spot can be. "none" is not one: it is the No dot decision.
 */
function tiagsspace_place_geo_kinds() {
	return array( 'point', 'region', 'country' );
}

/**
 * A file of this module, with its ?ver= (tiagsspace_asset_ver()).
 */
function tiagsspace_places_asset_url( $path ) {
	return add_query_arg( 'ver', tiagsspace_asset_ver( $path ), get_template_directory_uri() . $path );
}

/**
 * The coast for the whole map (a simple line), versioned.
 */
function tiagsspace_places_land_url() {
	return tiagsspace_places_asset_url( '/library/places/land.json' );
}

/**
 * The fine coast, drawn once a map is zoomed, versioned.
 */
function tiagsspace_places_land_fine_url() {
	return tiagsspace_places_asset_url( '/library/places/land-fine.json' );
}

/**
 * The projection the coast was drawn in (library/js/places/projection.js), versioned.
 */
function tiagsspace_places_projection_url() {
	return tiagsspace_places_asset_url( '/library/js/places/projection.js' );
}
