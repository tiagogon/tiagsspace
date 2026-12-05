<?php
/**
 * Menu module — the data the script draws, built and cached.
 *
 *   tiagsspace_menu_build()  build it now (rows.php), no cache
 *   tiagsspace_menu_data()   the cached copy, built on a miss
 *
 * The shape (README.md has it in full):
 *
 *   { version, hash, built,
 *     words: { … },                                  config.php
 *     tabs:  { series: [rows], time: [rows], place: [rows], medium: [rows], links: [rows], about: [rows] },
 *     sets:  { "<id>": { image: { src, w, h }, teaser?: { src } } } }
 *
 * `sets` only holds the sets some row shows in its strip. `hash` is the md5 of
 * everything else, so it changes only when what a visitor sees changes; it is the
 * REST ETag and the ?v= the page prints (rest.php, render.php).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const TIAGSSPACE_MENU_DATA_VERSION = 7;   // 2: the About tab (4 Dec 2026); 3: Time, Posted only; 4: Medium alphabetical; 5: the map's line on phones; 6: months in three capitals; 7: the menu's own small moving pictures (5 Dec 2026)
const TIAGSSPACE_MENU_TRANSIENT    = 'tiagsspace_menu_data';

/**
 * Build the menu's data now.
 *
 * @return array
 */
function tiagsspace_menu_build() {
	$sets = tiagsspace_menu_sets();

	// Prime the pictures' attachment posts and meta in two queries, not one per set.
	$thumbs = array_filter( wp_list_pluck( $sets, 'thumb' ) );
	if ( $thumbs ) {
		_prime_post_caches( $thumbs, false, true );
	}

	$tabs = array();
	foreach ( array( 'series', 'time', 'place', 'medium', 'links', 'about' ) as $tab ) {
		$tabs[ $tab ] = tiagsspace_menu_rows( $tab, $sets );
	}

	// The pictures of the sets that some strip shows.
	$shown = array();
	foreach ( $tabs as $rows ) {
		foreach ( $rows as $row ) {
			foreach ( isset( $row['sets'] ) ? $row['sets'] : array() as $id ) {
				$shown[ $id ] = true;
			}
		}
	}
	$pictures = array();
	foreach ( array_keys( $shown ) as $id ) {
		$image = tiagsspace_menu_picture( $sets[ $id ]['thumb'] );
		if ( ! $image ) {
			continue;
		}
		$entry  = array( 'image' => $image );
		$teaser = tiagsspace_menu_teaser( $sets[ $id ]['teaser'] );
		if ( $teaser ) {
			$entry['teaser'] = $teaser;
		}
		$pictures[ (string) $id ] = $entry;
	}

	$data = array(
		'version' => TIAGSSPACE_MENU_DATA_VERSION,
		'words'   => tiagsspace_menu_words(),
		'tabs'    => $tabs,
		'sets'    => (object) $pictures,
	);
	$data['hash']  = substr( md5( wp_json_encode( $data ) ), 0, 12 );
	$data['built'] = gmdate( 'c' );
	return $data;
}

/**
 * The menu's data, from the cache, built on a miss (the cron rebuild in cache.php
 * usually gets there first).
 *
 * @return array
 */
function tiagsspace_menu_data() {
	$data = get_transient( TIAGSSPACE_MENU_TRANSIENT );
	if ( is_array( $data ) && isset( $data['version'], $data['hash'] ) && TIAGSSPACE_MENU_DATA_VERSION === $data['version'] ) {
		return $data;
	}
	$data = tiagsspace_menu_build();
	set_transient( TIAGSSPACE_MENU_TRANSIENT, $data, tiagsspace_menu_config()['ttl'] );
	return $data;
}

/**
 * The current version (the data's hash), for the page's ?v=. Reads the cache only:
 * a page render never builds the data. '' on a miss (the script then asks without
 * a version and the answer carries one).
 */
function tiagsspace_menu_hash() {
	$data = get_transient( TIAGSSPACE_MENU_TRANSIENT );
	// An older version's hash is a miss too: the address would bring back the old rows from a cache
	return ( is_array( $data ) && ! empty( $data['hash'] ) && isset( $data['version'] ) && TIAGSSPACE_MENU_DATA_VERSION === $data['version'] ) ? $data['hash'] : '';
}
