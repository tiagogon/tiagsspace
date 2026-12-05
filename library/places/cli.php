<?php
/**
 * Places module — WP-CLI.
 *
 *   wp tiagsspace places import [<file>] [--dry-run]       spots from a JSON file (default places-geo.json)
 *   wp tiagsspace places status [--format=<format>]        every place: state, spot, kind, suggestion
 *   wp tiagsspace places lookup [<id>…] [--missing]        look places up now; the admin notice then asks
 */

if ( ! defined( 'ABSPATH' ) || ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

WP_CLI::add_command( 'tiagsspace places', function ( $args, $assoc ) {
	$sub = isset( $args[0] ) ? $args[0] : '';

	if ( 'import' === $sub ) {
		$file = isset( $args[1] ) ? $args[1] : __DIR__ . '/places-geo.json';
		$json = is_readable( $file ) ? json_decode( file_get_contents( $file ), true ) : null;
		if ( ! $json || empty( $json['places'] ) ) {
			WP_CLI::error( 'Give a JSON file with { "places": { "<id>": { "name", "lat", "lng", "kind" } } } (library/places/places-geo.json).' );
		}
		$dry  = (bool) \WP_CLI\Utils\get_flag_value( $assoc, 'dry-run', false );
		$set  = 0;
		$none = 0;
		foreach ( $json['places'] as $p ) {
			if ( empty( $p['name'] ) ) {
				continue;
			}
			// By name: the file's ids are production's, and a local copy may differ.
			$term = get_term_by( 'name', $p['name'], TIAGSSPACE_PLACES_TAX );
			if ( ! $term ) {
				WP_CLI::warning( 'No place called ' . $p['name'] );
				continue;
			}
			if ( isset( $p['kind'] ) && 'none' === $p['kind'] ) {
				if ( ! $dry ) {
					tiagsspace_place_set_no_dot( $term->term_id );
				}
				$none++;
				continue;
			}
			if ( ! isset( $p['lat'], $p['lng'] ) ) {
				continue;
			}
			if ( ! $dry ) {
				tiagsspace_place_set_geo( $term->term_id, $p['lat'], $p['lng'], isset( $p['kind'] ) ? $p['kind'] : 'point' );
			}
			$set++;
		}
		WP_CLI::success( sprintf( '%s %d spots and %d No dot.', $dry ? 'Would set' : 'Set', $set, $none ) );
		return;
	}

	if ( 'status' === $sub ) {
		$rows  = array();
		$terms = get_terms( array( 'taxonomy' => TIAGSSPACE_PLACES_TAX, 'hide_empty' => false, 'orderby' => 'name' ) );
		foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
			$geo    = tiagsspace_place_geo( $term->term_id );
			$s      = (array) tiagsspace_place_geo_suggestion( $term->term_id );
			$rows[] = array(
				'id'         => $term->term_id,
				'name'       => $term->name,
				'sets'       => $term->count,
				'state'      => tiagsspace_place_geo_status( $term->term_id ),
				'spot'       => $geo ? sprintf( '%.4f, %.4f', $geo['lat'], $geo['lng'] ) : '',
				'kind'       => $geo ? $geo['kind'] : (string) get_term_meta( $term->term_id, 'geo_kind', true ),
				'suggestion' => isset( $s['label'] ) ? sprintf( '%s (%.4f, %.4f)', $s['label'], $s['lat'], $s['lng'] ) : ( isset( $s['reason'] ) ? $s['reason'] : '' ),
			);
		}
		\WP_CLI\Utils\format_items( \WP_CLI\Utils\get_flag_value( $assoc, 'format', 'table' ), $rows, array_keys( $rows ? $rows[0] : array( 'id' => 1 ) ) );
		$counts = array_count_values( wp_list_pluck( $rows, 'state' ) );
		ksort( $counts );
		WP_CLI::log( http_build_query( $counts, '', ', ' ) );
		return;
	}

	if ( 'lookup' === $sub ) {
		$ids = array_map( 'intval', array_slice( $args, 1 ) );
		if ( \WP_CLI\Utils\get_flag_value( $assoc, 'missing', false ) ) {
			$terms = get_terms( array( 'taxonomy' => TIAGSSPACE_PLACES_TAX, 'hide_empty' => false, 'fields' => 'ids' ) );
			foreach ( is_wp_error( $terms ) ? array() : $terms as $id ) {
				if ( 'unchecked' === tiagsspace_place_geo_status( $id ) ) {
					$ids[] = (int) $id;
				}
			}
		}
		$ids = array_values( array_unique( array_filter( $ids, 'tiagsspace_is_place' ) ) );
		// A confirmed spot or a No dot is a decision: it is changed on the place's page.
		$ids = array_values( array_filter( $ids, function ( $id ) {
			if ( in_array( tiagsspace_place_geo_status( $id ), array( 'confirmed', 'none' ), true ) ) {
				WP_CLI::warning( get_term( $id )->name . ' is already decided; change it on its page.' );
				return false;
			}
			return true;
		} ) );
		if ( ! $ids ) {
			WP_CLI::success( 'Nothing to look up.' );
			return;
		}
		foreach ( $ids as $id ) {
			tiagsspace_place_geo_set_state( $id, '' );
			tiagsspace_place_geo_set_state( $id, 'pending' );
		}
		$r = tiagsspace_place_geo_run( count( $ids ), $ids );
		foreach ( $ids as $id ) {
			$s = (array) tiagsspace_place_geo_suggestion( $id );
			WP_CLI::log( sprintf( '%-24s %-10s %s', get_term( $id )->name, tiagsspace_place_geo_status( $id ), isset( $s['label'] ) ? $s['label'] : '' ) );
		}
		WP_CLI::success( sprintf( '%d suggested, %d not found, %d unreachable. The admin notice asks for each answer.', $r['suggested'], $r['notfound'], $r['failed'] ) );
		return;
	}

	WP_CLI::error( 'Usage: wp tiagsspace places import|status|lookup' );
} );
