<?php
/**
 * Places module — the outside lookup service: a place's name in, candidate spots out.
 *
 * Nominatim (OpenStreetMap's search, nominatim.openstreetmap.org). Its usage policy:
 * at most one request a second, a user-agent that names the site, no bulk jobs, cache
 * the answers. This file keeps all of that: one request a second across every caller
 * (the background job, the edit page's Search again), answers kept a day, a user-agent
 * with the site's address. Only the place's name is sent, nothing about anyone.
 *
 * Replacing the service means replacing this file: callers only see
 * tiagsspace_geocoder_search() and its result shape.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TIAGSSPACE_GEOCODER_URL', 'https://nominatim.openstreetmap.org/search' );

/**
 * Look a name up.
 *
 * @param string $query The place's name, or any words ("Finnmark, Norway").
 * @param int    $limit At most this many candidates (1–5).
 * @return array|WP_Error A list of { lat, lng, kind, label }, best first (empty: nothing
 *                        found), or an error when the service could not be reached.
 */
function tiagsspace_geocoder_search( $query, $limit = 1 ) {
	$query = trim( wp_strip_all_tags( (string) $query ) );
	$limit = max( 1, min( 5, (int) $limit ) );
	if ( '' === $query ) {
		return array();
	}

	$cache_key = 'tiagsspace_geocoder_' . md5( strtolower( $query ) . '|' . $limit );
	$cached    = get_transient( $cache_key );
	if ( is_array( $cached ) ) {
		return $cached;
	}

	tiagsspace_geocoder_wait();
	$url = TIAGSSPACE_GEOCODER_URL . '?' . http_build_query( array(
		'q'               => $query,
		'format'          => 'jsonv2',
		'limit'           => $limit,
		'accept-language' => 'en',
	), '', '&', PHP_QUERY_RFC3986 );
	$res = wp_remote_get( $url, array(
		'timeout'    => 10,
		'user-agent' => 'tiags.space places map (+' . home_url( '/' ) . ')',
		'headers'    => array( 'Accept' => 'application/json' ),
	) );

	if ( is_wp_error( $res ) ) {
		return $res;
	}
	$code = (int) wp_remote_retrieve_response_code( $res );
	if ( 200 !== $code ) {
		return new WP_Error( 'geocoder_http', sprintf( 'The lookup service answered %d.', $code ) );
	}
	$json = json_decode( wp_remote_retrieve_body( $res ), true );
	if ( ! is_array( $json ) ) {
		return new WP_Error( 'geocoder_body', 'The lookup service sent something unreadable.' );
	}

	$out = array();
	foreach ( $json as $r ) {
		if ( ! isset( $r['lat'], $r['lon'] ) || ! is_numeric( $r['lat'] ) || ! is_numeric( $r['lon'] ) ) {
			continue;
		}
		$out[] = array(
			'lat'   => round( (float) $r['lat'], 5 ),
			'lng'   => round( (float) $r['lon'], 5 ),
			'kind'  => tiagsspace_geocoder_kind( $r ),
			'label' => isset( $r['display_name'] ) ? (string) $r['display_name'] : $query,
		);
	}
	set_transient( $cache_key, $out, DAY_IN_SECONDS );
	return $out;
}

/**
 * Point, region or country, guessed from what the service says the match is.
 * Nominatim's place_rank: 4 a country, 5–12 a state, region or county, 13 and up a
 * town, a quarter, a building.
 */
function tiagsspace_geocoder_kind( $r ) {
	$type = isset( $r['addresstype'] ) ? (string) $r['addresstype'] : '';
	$rank = isset( $r['place_rank'] ) ? (int) $r['place_rank'] : 30;
	if ( 'country' === $type ) {
		return 'country';
	}
	$regions = array( 'continent', 'state', 'region', 'province', 'county', 'state_district', 'archipelago', 'island', 'sea', 'ocean', 'bay', 'strait', 'peninsula', 'mountain_range', 'desert' );
	if ( in_array( $type, $regions, true ) || ( isset( $r['category'] ) && 'natural' === $r['category'] && $rank < 20 ) || ( $rank > 4 && $rank <= 12 ) ) {
		return 'region';
	}
	return 'point';
}

/**
 * One request a second, whoever asks: wait out what is left of the second since the
 * last one (kept in an option, so cron runs and edit pages share it).
 */
function tiagsspace_geocoder_wait() {
	$last = (float) get_option( 'tiagsspace_geocoder_last', 0 );
	$gap  = microtime( true ) - $last;
	if ( $gap >= 0 && $gap < 1.1 ) {
		usleep( (int) ( ( 1.1 - $gap ) * 1000000 ) );
	}
	update_option( 'tiagsspace_geocoder_last', (string) microtime( true ), false );
}
