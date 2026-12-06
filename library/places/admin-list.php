<?php
/**
 * Places module — the Places screen (Posts → Places, edit-tags.php?taxonomy=places).
 *
 *   Views     above the table: All · On the map · To answer · Being looked up · No dot ·
 *             Not looked up, with counts (`?geo=<view>`), so the places still missing a
 *             spot are one click away.
 *   Column    "Map": each place's state in words, the suggestion's address, and a link
 *             to the spot (or the suggestion) on OpenStreetMap.
 *   Actions   on a row waiting for an answer: Confirm (suggested only) and No dot, the
 *             same handler as the notice (admin.php), as nonced links.
 *   Overview  a map of the coast over the table: every confirmed place a dot, every
 *             suggestion a ring, each a link to its place (geo-admin.js draws it).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The views of the Places screen: key => [ label, the states it holds ].
 */
function tiagsspace_places_list_views() {
	return array(
		'confirmed' => array( 'On the map', array( 'confirmed' ) ),
		'waiting'   => array( 'To answer', array( 'suggested', 'notfound' ) ),
		'pending'   => array( 'Being looked up', array( 'pending' ) ),
		'none'      => array( 'No dot', array( 'none' ) ),
		'unchecked' => array( 'Not looked up', array( 'unchecked' ) ),
	);
}

/**
 * Is this request the Places screen?
 */
function tiagsspace_places_is_list_screen() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	return $screen && 'edit-tags' === $screen->base && TIAGSSPACE_PLACES_TAX === $screen->taxonomy;
}

/**
 * The view asked for (`?geo=`), or ''.
 */
function tiagsspace_places_list_view() {
	$v = isset( $_GET['geo'] ) ? sanitize_key( wp_unslash( $_GET['geo'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	return isset( tiagsspace_places_list_views()[ $v ] ) ? $v : '';
}

/**
 * Every place's state, once per request: term id => state.
 *
 * @return array<int, string>
 */
function tiagsspace_places_states() {
	static $states = null;
	if ( null !== $states ) {
		return $states;
	}
	$states = array();
	$ids    = get_terms( array(
		'taxonomy'               => TIAGSSPACE_PLACES_TAX,
		'hide_empty'             => false,
		'fields'                 => 'ids',
		'update_term_meta_cache' => true,
		'tiagsspace_geo_all'     => true, // not filtered by the view (below)
	) );
	foreach ( is_wp_error( $ids ) ? array() : $ids as $id ) {
		$states[ (int) $id ] = tiagsspace_place_geo_status( $id );
	}
	return $states;
}

/**
 * An OpenStreetMap address for a spot, zoomed by its kind.
 */
function tiagsspace_places_osm_url( $lat, $lng, $kind = 'point' ) {
	$zoom = array( 'country' => 5, 'region' => 7 );
	$z    = isset( $zoom[ $kind ] ) ? $zoom[ $kind ] : 12;
	$lat  = round( (float) $lat, 5 );
	$lng  = round( (float) $lng, 5 );
	return 'https://www.openstreetmap.org/?mlat=' . $lat . '&mlon=' . $lng . '#map=' . $z . '/' . $lat . '/' . $lng;
}

// ----- Views -----

add_filter( 'views_edit-' . TIAGSSPACE_PLACES_TAX, function ( $views ) {
	if ( ! tiagsspace_places_can_edit() ) {
		return $views;
	}
	$states  = tiagsspace_places_states();
	$current = tiagsspace_places_list_view();
	$base    = admin_url( 'edit-tags.php?taxonomy=' . TIAGSSPACE_PLACES_TAX );
	$link    = function ( $url, $label, $count, $on ) {
		return sprintf(
			'<a href="%s"%s>%s <span class="count">(%d)</span></a>',
			esc_url( $url ),
			$on ? ' class="current" aria-current="page"' : '',
			esc_html( $label ),
			$count
		);
	};
	$views        = array();
	$views['all'] = $link( $base, 'All', count( $states ), '' === $current );
	foreach ( tiagsspace_places_list_views() as $key => $view ) {
		$n = count( array_intersect( $states, $view[1] ) );
		if ( ! $n && $key !== $current ) {
			continue;
		}
		$views[ $key ] = $link( add_query_arg( 'geo', $key, $base ), $view[0], $n, $key === $current );
	}
	return $views;
} );

// The table's query keeps only the view's places (its count and pages follow).
add_filter( 'get_terms_args', function ( $args, $taxonomies ) {
	if ( ! empty( $args['tiagsspace_geo_all'] ) || array( TIAGSSPACE_PLACES_TAX ) !== array_values( (array) $taxonomies )
		|| ! is_admin() || ! tiagsspace_places_is_list_screen() ) {
		return $args;
	}
	$view = tiagsspace_places_list_view();
	if ( ! $view ) {
		return $args;
	}
	$want            = tiagsspace_places_list_views()[ $view ][1];
	$ids             = array_keys( array_filter( tiagsspace_places_states(), function ( $s ) use ( $want ) {
		return in_array( $s, $want, true );
	} ) );
	$args['include'] = $ids ? $ids : array( 0 );
	return $args;
}, 10, 2 );

// ----- Column -----

add_filter( 'manage_edit-' . TIAGSSPACE_PLACES_TAX . '_columns', function ( $columns ) {
	$out = array();
	foreach ( $columns as $key => $label ) {
		$out[ $key ] = $label;
		if ( 'name' === $key ) {
			$out['tg_geo'] = 'Map';
		}
	}
	return $out;
} );

add_filter( 'manage_' . TIAGSSPACE_PLACES_TAX . '_custom_column', function ( $content, $column, $term_id ) {
	if ( 'tg_geo' !== $column ) {
		return $content;
	}
	$w      = tiagsspace_places_admin_words();
	$status = tiagsspace_place_geo_status( $term_id );
	$s      = (array) tiagsspace_place_geo_suggestion( $term_id );
	$kind   = function ( $k ) use ( $w ) {
		return isset( $w['kinds'][ $k ] ) ? $w['kinds'][ $k ] : $k;
	};
	$osm    = function ( $lat, $lng, $k ) {
		return ' <a class="tg-places-osm" href="' . esc_url( tiagsspace_places_osm_url( $lat, $lng, $k ) ) . '" target="_blank" rel="noopener noreferrer">OpenStreetMap<span class="screen-reader-text"> (opens in a new tab)</span> ↗</a>';
	};
	switch ( $status ) {
		case 'confirmed':
			$g = tiagsspace_place_geo( $term_id );
			return '<span class="tg-places-state tg-places-state--confirmed">On the map</span> <span class="tg-places-muted">(' . esc_html( $kind( $g['kind'] ) ) . ')</span><br>' . $osm( $g['lat'], $g['lng'], $g['kind'] );
		case 'suggested':
			$k = $s['kind'] ?? 'point';
			return '<strong class="tg-places-state tg-places-state--waiting">To confirm:</strong> ' . esc_html( $s['label'] ?? '' ) . ' <span class="tg-places-muted">(' . esc_html( $kind( $k ) ) . ')</span><br>'
				. ( isset( $s['lat'], $s['lng'] ) ? $osm( $s['lat'], $s['lng'], $k ) : '' );
		case 'notfound':
			return '<strong class="tg-places-state tg-places-state--waiting">Nothing found</strong>'
				. ( isset( $s['reason'] ) && 'unreachable' === $s['reason'] ? ' <span class="tg-places-muted">(' . esc_html( $w['unreachable'] ) . ')</span>' : '' );
		case 'pending':
			return '<span class="tg-places-state">Being looked up</span>';
		case 'none':
			return '<span class="tg-places-state tg-places-muted">No dot</span>';
		default:
			return '<span class="tg-places-state tg-places-muted">Not looked up</span>';
	}
}, 10, 3 );

// ----- Row actions -----

add_filter( TIAGSSPACE_PLACES_TAX . '_row_actions', function ( $actions, $term ) {
	if ( ! current_user_can( 'edit_term', $term->term_id ) ) {
		return $actions;
	}
	$w      = tiagsspace_places_admin_words();
	$status = tiagsspace_place_geo_status( $term->term_id );
	if ( 'confirmed' === $status || 'none' === $status ) {
		return $actions;
	}
	// Back to this view of the table (a row redrawn by Quick Edit is built in admin-ajax.php).
	$back = admin_url( 'edit-tags.php?taxonomy=' . TIAGSSPACE_PLACES_TAX );
	if ( tiagsspace_places_list_view() ) {
		$back = add_query_arg( 'geo', tiagsspace_places_list_view(), $back );
	}
	$url  = function ( $answer ) use ( $term, $back ) {
		return add_query_arg( array(
			'action'   => 'tiagsspace_place_geo_answer',
			'answer'   => $answer,
			'term'     => (int) $term->term_id,
			'back'     => rawurlencode( $back ),
			'_tgnonce' => wp_create_nonce( 'tiagsspace_place_geo_answer' ),
		), admin_url( 'admin-post.php' ) );
	};
	$add = array();
	if ( 'suggested' === $status ) {
		$add['tg_confirm'] = '<a href="' . esc_url( $url( 'confirm' ) ) . '">' . esc_html( $w['confirm'] ) . '</a>';
	}
	$add['tg_none'] = '<a href="' . esc_url( $url( 'none' ) ) . '">' . esc_html( $w['none'] ) . '</a>';
	return array_merge( $add, $actions );
}, 10, 2 );

// ----- Overview map -----

add_action( 'after-' . TIAGSSPACE_PLACES_TAX . '-table', function () {
	if ( ! tiagsspace_places_can_edit() ) {
		return;
	}
	$dots = array();
	foreach ( tiagsspace_places_states() as $id => $status ) {
		$p = null;
		if ( 'confirmed' === $status ) {
			$p = tiagsspace_place_geo( $id );
		} elseif ( 'suggested' === $status ) {
			$s = (array) tiagsspace_place_geo_suggestion( $id );
			$p = isset( $s['lat'], $s['lng'] ) ? array( 'lat' => $s['lat'], 'lng' => $s['lng'] ) : null;
		}
		if ( ! $p ) {
			continue;
		}
		$term   = get_term( $id );
		$dots[] = array(
			'name' => $term && ! is_wp_error( $term ) ? html_entity_decode( $term->name, ENT_QUOTES ) : '',
			'lat'  => (float) $p['lat'],
			'lng'  => (float) $p['lng'],
			'ring' => 'suggested' === $status,
			'edit' => html_entity_decode( get_edit_term_link( $id, TIAGSSPACE_PLACES_TAX ) ),
		);
	}
	?>
<figure class="tg-places-overview" id="tg-places-overview" hidden
	data-land="<?php echo esc_url( tiagsspace_places_land_url() ); ?>"
	data-projection="<?php echo esc_url( tiagsspace_places_projection_url() ); ?>"
	data-dots="<?php echo esc_attr( wp_json_encode( $dots ) ); ?>">
	<div class="tg-places-overview__draw"></div>
	<figcaption class="description">Every place on the map is a dot, every suggestion waiting for an answer a ring. Point at one for its name; click to open it.</figcaption>
</figure>
	<?php
} );
