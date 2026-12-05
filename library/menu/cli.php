<?php
/**
 * Menu module — WP-CLI.
 *
 *   wp tiagsspace menu dump [--tab=<tab>] [--format=json]   what each tab will show (no cache)
 *   wp tiagsspace menu rebuild                               throw the cache away and build it now
 *   wp tiagsspace menu thumbs [--force] [--limit=<n>]        make the strips' small pictures, still and moving
 *   wp tiagsspace menu places-geo <file> [--dry-run]         lat / lng on the places, from a JSON file
 *
 * `dump` is the guard for any change here: run it before and after, and diff.
 */

if ( ! defined( 'ABSPATH' ) || ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

WP_CLI::add_command( 'tiagsspace menu', function ( $args, $assoc ) {
	$sub = isset( $args[0] ) ? $args[0] : '';

	if ( 'dump' === $sub ) {
		$data = tiagsspace_menu_build();
		if ( 'json' === \WP_CLI\Utils\get_flag_value( $assoc, 'format', '' ) ) {
			WP_CLI::line( wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
			return;
		}
		WP_CLI::line( tiagsspace_menu_dump_text( $data, \WP_CLI\Utils\get_flag_value( $assoc, 'tab', '' ) ) );
		return;
	}

	if ( 'rebuild' === $sub ) {
		delete_transient( TIAGSSPACE_MENU_TRANSIENT );
		$data = tiagsspace_menu_data();
		$size = strlen( wp_json_encode( $data ) );
		WP_CLI::success( sprintf( 'Built %s: %d KB, %d pictures.', $data['hash'], round( $size / 1024 ), count( (array) $data['sets'] ) ) );
		return;
	}

	if ( 'thumbs' === $sub ) {
		$force = (bool) \WP_CLI\Utils\get_flag_value( $assoc, 'force', false );
		$limit = (int) \WP_CLI\Utils\get_flag_value( $assoc, 'limit', 0 );
		$r = tiagsspace_menu_thumbs_make_missing( $limit, $force );
		$v = tiagsspace_menu_loops_make_missing( $limit, $force );
		foreach ( $r['failed'] + $v['failed'] as $id => $why ) {
			WP_CLI::warning( "#$id: $why" );
		}
		tiagsspace_menu_flush();
		WP_CLI::success( sprintf( 'Pictures: made %d, %d left, %d failed. Moving pictures: made %d, %d left, %d failed.', $r['made'], $r['left'], count( $r['failed'] ), $v['made'], $v['left'], count( $v['failed'] ) ) );
		return;
	}

	if ( 'places-geo' === $sub ) {
		$file = isset( $args[1] ) ? $args[1] : '';
		$json = ( $file && is_readable( $file ) ) ? json_decode( file_get_contents( $file ), true ) : null;
		if ( ! $json || empty( $json['places'] ) ) {
			WP_CLI::error( 'Give a JSON file with { "places": { "<id>": { "name", "lat", "lng", "kind" } } } (library/menu/places-geo.json).' );
		}
		$dry = (bool) \WP_CLI\Utils\get_flag_value( $assoc, 'dry-run', false );
		$tax = tiagsspace_menu_config()['taxonomies']['place'];
		$set = 0;
		foreach ( $json['places'] as $p ) {
			if ( empty( $p['name'] ) || ( isset( $p['kind'] ) && 'none' === $p['kind'] ) || ! isset( $p['lat'], $p['lng'] ) ) {
				continue;
			}
			// By name: the file's ids are production's, and a local copy may differ.
			$term = get_term_by( 'name', $p['name'], $tax );
			if ( ! $term ) {
				WP_CLI::warning( 'No place called ' . $p['name'] );
				continue;
			}
			if ( ! $dry ) {
				tiagsspace_menu_set_place_geo( $term->term_id, $p['lat'], $p['lng'] );
			}
			$set++;
		}
		WP_CLI::success( sprintf( '%s %d places.', $dry ? 'Would set' : 'Set', $set ) );
		return;
	}

	WP_CLI::error( 'Usage: wp tiagsspace menu dump|rebuild|thumbs|places-geo' );
} );

/**
 * The data as plain text, one line per row, for reading and diffing.
 */
function tiagsspace_menu_dump_text( $data, $only = '' ) {
	// sprintf pads bytes, not letters ("Ourém"): pad by letters.
	$pad = function ( $s, $n ) {
		return $s . str_repeat( ' ', max( 0, $n - mb_strlen( (string) $s ) ) );
	};
	$out = array();
	foreach ( $data['tabs'] as $tab => $rows ) {
		if ( $only && $only !== $tab ) {
			continue;
		}
		$out[] = '== ' . $tab . ' (' . count( $rows ) . ' rows)';
		$depth = array();
		foreach ( $rows as $r ) {
			if ( 'links' === $tab || 'about' === $tab ) {
				$out[] = '  ' . $pad( $r['type'], 10 ) . ' ' . $pad( $r['name'], 18 ) . ' ' . $r['url'];
				continue;
			}
			$depth[ $r['key'] ] = empty( $r['parent'] ) ? 0 : ( isset( $depth[ $r['parent'] ] ) ? $depth[ $r['parent'] ] + 1 : 1 );
			$years  = isset( $r['from'] ) ? ( $r['from'] === $r['to'] ? (string) $r['from'] : $r['from'] . '–' . $r['to'] ) : '';
			$out[]  = sprintf( '  %s %s %s %4d sets %4d pictures%s%s',
				$pad( isset( $r['year'] ) ? $r['year'] : '', 4 ),
				$pad( str_repeat( '  ', $depth[ $r['key'] ] ) . $r['name'], 28 ),
				$pad( $years, 9 ),
				$r['count'],
				$r['pictures'],
				( isset( $r['open'] ) && ! $r['open'] ) ? '  closed' : '',
				isset( $r['lat'] ) ? sprintf( '  @%.3f,%.3f', $r['lat'], $r['lng'] ) : ''
			);
		}
	}
	return implode( "\n", $out );
}
