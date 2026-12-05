<?php
/**
 * Places module — the model: a place's spot, its waiting state, and how a new place
 * gets a suggestion in the background.
 *
 * Term meta on `places`:
 *   lat, lng      (ACF, group "Place on the map")  the confirmed spot, the only thing readers use
 *   geo_kind      (ACF)                            point / region / country, or none = "No dot"
 *   _tiagsspace_geo_state    pending / suggested / notfound; absent once confirmed or decided
 *   _tiagsspace_geo_suggest  { lat, lng, kind, label, query, at, reason } from the lookup
 *   _tiagsspace_geo_tries    failed lookups in a row (service unreachable)
 *   _tiagsspace_geo_retry    no new try before this time
 *
 * A place is:
 *   confirmed  lat / lng are numeric and geo_kind is not none
 *   no dot     geo_kind = none
 *   waiting    _tiagsspace_geo_state is set (pending: not looked up yet; suggested / notfound:
 *              looked up, waiting for an answer in the admin)
 *   unchecked  none of these: an old place nobody queued (`wp tiagsspace places lookup --missing`)
 *
 * A suggestion never reaches a page: readers only see the confirmed spot. The places
 * the admin notice asks about are found by their state (tiagsspace_place_geo_waiting()).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TIAGSSPACE_GEO_STATE', '_tiagsspace_geo_state' );
define( 'TIAGSSPACE_GEO_SUGGEST', '_tiagsspace_geo_suggest' );
define( 'TIAGSSPACE_GEO_TRIES', '_tiagsspace_geo_tries' );
define( 'TIAGSSPACE_GEO_RETRY', '_tiagsspace_geo_retry' );
define( 'TIAGSSPACE_GEO_LOOKUP_HOOK', 'tiagsspace_place_geo_lookup' );
define( 'TIAGSSPACE_GEO_MAX_TRIES', 5 );

/**
 * The ACF field keys of group 5b in library/acf-fields.php, by meta name.
 */
function tiagsspace_place_geo_fields() {
	return array(
		'lat'      => 'field_675b0a1e4c202',
		'lng'      => 'field_675b0a1e4c203',
		'geo_kind' => 'field_675b0a1e4c204',
	);
}

/**
 * Write lat / lng / geo_kind (null deletes). Through ACF when it is there, so its field
 * references are kept and the edit page shows the values.
 */
function tiagsspace_place_geo_write( $term_id, $values ) {
	$fields = tiagsspace_place_geo_fields();
	foreach ( $values as $name => $value ) {
		if ( ! isset( $fields[ $name ] ) ) {
			continue;
		}
		if ( function_exists( 'update_field' ) ) {
			if ( null === $value ) {
				delete_field( $fields[ $name ], 'term_' . (int) $term_id );
			} else {
				update_field( $fields[ $name ], $value, 'term_' . (int) $term_id );
			}
		} elseif ( null === $value ) {
			delete_term_meta( $term_id, $name );
		} else {
			update_term_meta( $term_id, $name, $value );
		}
	}
}

/**
 * Is this term a place?
 */
function tiagsspace_is_place( $term_id ) {
	$term = get_term( (int) $term_id );
	return $term && ! is_wp_error( $term ) && TIAGSSPACE_PLACES_TAX === $term->taxonomy;
}

/**
 * One word for where a place stands: confirmed, none, pending, suggested, notfound, unchecked.
 */
function tiagsspace_place_geo_status( $term_id ) {
	if ( 'none' === get_term_meta( $term_id, 'geo_kind', true ) ) {
		return 'none';
	}
	if ( is_numeric( get_term_meta( $term_id, 'lat', true ) ) && is_numeric( get_term_meta( $term_id, 'lng', true ) ) ) {
		return 'confirmed';
	}
	$state = (string) get_term_meta( $term_id, TIAGSSPACE_GEO_STATE, true );
	return in_array( $state, array( 'pending', 'suggested', 'notfound' ), true ) ? $state : 'unchecked';
}

/**
 * The lookup's answer for a place, or null.
 */
function tiagsspace_place_geo_suggestion( $term_id ) {
	$s = get_term_meta( $term_id, TIAGSSPACE_GEO_SUGGEST, true );
	return is_array( $s ) ? $s : null;
}

/**
 * The one writer of the waiting state. '' clears it (and the suggestion, the tries).
 */
function tiagsspace_place_geo_set_state( $term_id, $state, $suggest = null ) {
	$term_id = (int) $term_id;
	if ( '' === $state ) {
		delete_term_meta( $term_id, TIAGSSPACE_GEO_STATE );
		delete_term_meta( $term_id, TIAGSSPACE_GEO_SUGGEST );
		delete_term_meta( $term_id, TIAGSSPACE_GEO_TRIES );
		delete_term_meta( $term_id, TIAGSSPACE_GEO_RETRY );
	} else {
		update_term_meta( $term_id, TIAGSSPACE_GEO_STATE, $state );
		if ( null !== $suggest ) {
			update_term_meta( $term_id, TIAGSSPACE_GEO_SUGGEST, $suggest );
		} elseif ( 'pending' === $state ) {
			delete_term_meta( $term_id, TIAGSSPACE_GEO_SUGGEST );
		}
	}
}

/**
 * The places waiting for an answer in the admin (suggested or nothing found), in the
 * order they were made. Asked of the database each time, never kept in a list of its
 * own: a list could lose an id to two writes at once, and never get it back (a few
 * dozen places: one small query, only for users who can edit places).
 *
 * @return int[]
 */
function tiagsspace_place_geo_waiting() {
	$ids = get_terms( array(
		'taxonomy'   => TIAGSSPACE_PLACES_TAX,
		'hide_empty' => false,
		'fields'     => 'ids',
		'orderby'    => 'term_id',
		'meta_query' => array( array( 'key' => TIAGSSPACE_GEO_STATE, 'value' => array( 'suggested', 'notfound' ), 'compare' => 'IN' ) ),
	) );
	if ( is_wp_error( $ids ) ) {
		return array();
	}
	// A spot confirmed some other way (REST, MCP, update_field) wins over a state left behind.
	return array_values( array_filter( array_map( 'intval', $ids ), function ( $id ) {
		return in_array( tiagsspace_place_geo_status( $id ), array( 'suggested', 'notfound' ), true );
	} ) );
}

/**
 * Ask for a place to be looked up in the background.
 */
function tiagsspace_place_geo_queue( $term_id ) {
	tiagsspace_place_geo_set_state( $term_id, '' );
	tiagsspace_place_geo_set_state( $term_id, 'pending' );
	tiagsspace_place_geo_schedule( MINUTE_IN_SECONDS );
}

/**
 * One background run in $delay seconds. A run already due by then is kept (a burst of
 * new places gives one run); a later one (a retry an hour away) is brought forward.
 */
function tiagsspace_place_geo_schedule( $delay ) {
	$at   = time() + max( 1, (int) $delay );
	$next = wp_next_scheduled( TIAGSSPACE_GEO_LOOKUP_HOOK );
	if ( $next && $next <= $at ) {
		return;
	}
	if ( $next ) {
		wp_unschedule_event( $next, TIAGSSPACE_GEO_LOOKUP_HOOK );
	}
	wp_schedule_single_event( $at, TIAGSSPACE_GEO_LOOKUP_HOOK );
}

/**
 * Look up the waiting places, at most $limit of them, one a second (geocoder.php).
 * Whatever is left gets another run.
 *
 * @param int   $limit
 * @param int[] $only  Only these places (WP-CLI); empty: every pending place.
 * @return array{suggested: int, notfound: int, failed: int, left: int}
 */
function tiagsspace_place_geo_run( $limit = 10, $only = array() ) {
	$stats = array( 'suggested' => 0, 'notfound' => 0, 'failed' => 0, 'left' => 0 );
	$args  = array(
		'taxonomy'   => TIAGSSPACE_PLACES_TAX,
		'hide_empty' => false,
		'meta_key'   => TIAGSSPACE_GEO_STATE,
		'meta_value' => 'pending',
		'orderby'    => 'term_id',
	);
	if ( $only ) {
		$args['include'] = array_map( 'intval', $only );
	}
	$terms = get_terms( $args );
	if ( is_wp_error( $terms ) ) {
		return $stats;
	}

	$now        = time();
	$next_retry = 0;
	$done       = 0;
	foreach ( $terms as $term ) {
		$retry = (int) get_term_meta( $term->term_id, TIAGSSPACE_GEO_RETRY, true );
		if ( $retry > $now && ! $only ) {
			$next_retry = $next_retry ? min( $next_retry, $retry ) : $retry;
			continue;
		}
		if ( $done >= $limit ) {
			$stats['left']++;
			continue;
		}
		$done++;

		$found = tiagsspace_geocoder_search( $term->name, 1 );
		if ( is_wp_error( $found ) ) {
			$tries = (int) get_term_meta( $term->term_id, TIAGSSPACE_GEO_TRIES, true ) + 1;
			if ( $tries >= TIAGSSPACE_GEO_MAX_TRIES ) {
				tiagsspace_place_geo_set_state( $term->term_id, 'notfound', array(
					'query'  => $term->name,
					'at'     => $now,
					'reason' => 'unreachable',
				) );
			} else {
				update_term_meta( $term->term_id, TIAGSSPACE_GEO_TRIES, $tries );
				update_term_meta( $term->term_id, TIAGSSPACE_GEO_RETRY, $now + HOUR_IN_SECONDS );
				$next_retry = $next_retry ? min( $next_retry, $now + HOUR_IN_SECONDS ) : $now + HOUR_IN_SECONDS;
			}
			$stats['failed']++;
			continue;
		}
		if ( ! $found ) {
			tiagsspace_place_geo_set_state( $term->term_id, 'notfound', array( 'query' => $term->name, 'at' => $now ) );
			$stats['notfound']++;
			continue;
		}
		tiagsspace_place_geo_set_state( $term->term_id, 'suggested', $found[0] + array( 'query' => $term->name, 'at' => $now ) );
		$stats['suggested']++;
	}

	if ( $stats['left'] ) {
		tiagsspace_place_geo_schedule( 5 );
	} elseif ( $next_retry ) {
		tiagsspace_place_geo_schedule( $next_retry - time() );
	}
	return $stats;
}
add_action( TIAGSSPACE_GEO_LOOKUP_HOOK, function () {
	tiagsspace_place_geo_run();
} );

// ----- How a place gets into the queue -----

// A new place (the block editor's tag box, the Places screen, REST, MCP, WP-CLI). Late,
// so the ACF fields of the Places screen's "Add" form are already saved: a place made
// with its spot typed in is confirmed at once.
add_action( 'created_term', function ( $term_id, $tt_id, $taxonomy ) {
	if ( TIAGSSPACE_PLACES_TAX === $taxonomy && 'unchecked' === tiagsspace_place_geo_status( $term_id ) ) {
		tiagsspace_place_geo_queue( $term_id );
	}
}, 20, 3 );

// A place renamed before its spot was confirmed is looked up again under its new name.
// A confirmed spot never moves on a rename.
add_action( 'edited_term', function ( $term_id, $tt_id, $taxonomy ) {
	if ( TIAGSSPACE_PLACES_TAX !== $taxonomy || ! in_array( tiagsspace_place_geo_status( $term_id ), array( 'suggested', 'notfound' ), true ) ) {
		return;
	}
	$s    = tiagsspace_place_geo_suggestion( $term_id );
	$term = get_term( $term_id );
	if ( $s && $term && ! is_wp_error( $term ) && isset( $s['query'] ) && $s['query'] !== $term->name ) {
		tiagsspace_place_geo_queue( $term_id );
	}
}, 20, 3 );

// The place's edit page saved (its ACF fields): saving is confirming.
//   No dot chosen      → the decision is kept, the coordinates go.
//   lat / lng given     → confirmed.
//   both empty          → looked up again, unless an answer is already waiting for this name
//                          (after an unreachable service, always looked up again).
add_action( 'acf/save_post', function ( $post_id ) {
	if ( ! is_string( $post_id ) || 0 !== strpos( $post_id, 'term_' ) ) {
		return;
	}
	$term_id = (int) substr( $post_id, 5 );
	if ( ! tiagsspace_is_place( $term_id ) ) {
		return;
	}
	$kind = (string) get_term_meta( $term_id, 'geo_kind', true );
	if ( 'none' === $kind ) {
		tiagsspace_place_set_no_dot( $term_id );
		return;
	}
	if ( is_numeric( get_term_meta( $term_id, 'lat', true ) ) && is_numeric( get_term_meta( $term_id, 'lng', true ) ) ) {
		tiagsspace_place_geo_set_state( $term_id, '' );
		return;
	}
	$state = tiagsspace_place_geo_status( $term_id );
	$s     = tiagsspace_place_geo_suggestion( $term_id );
	$term  = get_term( $term_id );
	// The term cache still holds the old name here (core cleans it after edit_term, where ACF
	// saves): a rename is caught by the edited_term hook above, not by this test.
	$same  = $s && isset( $s['query'] ) && empty( $s['reason'] ) && $term && ! is_wp_error( $term ) && $s['query'] === $term->name;
	if ( 'pending' === $state || ( in_array( $state, array( 'suggested', 'notfound' ), true ) && $same ) ) {
		return;
	}
	tiagsspace_place_geo_queue( $term_id );
}, 20 );
