<?php
/**
 * Menu module — entry point (required from functions.php).
 *
 * The menu is one register with five ways in, Series · Time · Place · Medium ·
 * Links, the same table each time. The server
 * decides every row; the script (library/js/menu/) only draws them.
 *
 *   config.php   words, series, Links, fixed values — start here to change anything
 *   rows.php     builders: the sets, the rows of each tab (no HTML, no cache)
 *   data.php     the data the script reads, built and cached
 *   cache.php    when the cache is thrown away and rebuilt
 *   thumbs.php   the strips' small pictures (own files, own meta)
 *   current.php  the tab that opens first and the row marked, per page
 *   rest.php     GET /wp-json/tiagsspace/v1/menu
 *   render.php   the frame (header-menu.php), the folder's address, the script
 *   cli.php      wp tiagsspace menu dump | rebuild | thumbs | places-geo
 *
 * Read README.md before changing it.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/rows.php';
require_once __DIR__ . '/thumbs.php';
require_once __DIR__ . '/data.php';
require_once __DIR__ . '/cache.php';
require_once __DIR__ . '/current.php';
require_once __DIR__ . '/rest.php';
require_once __DIR__ . '/icons.php';
require_once __DIR__ . '/render.php';
require_once __DIR__ . '/cli.php';

/**
 * Store a place's coordinates (the ACF fields lat / lng, library/acf-fields.php).
 * Through ACF when it is there, so the term screen shows them as its own.
 */
function tiagsspace_menu_set_place_geo( $term_id, $lat, $lng ) {
	$values = array( 'field_675b0a1e4c202' => round( (float) $lat, 5 ), 'field_675b0a1e4c203' => round( (float) $lng, 5 ) );
	foreach ( $values as $key => $value ) {
		if ( function_exists( 'update_field' ) ) {
			update_field( $key, $value, 'term_' . (int) $term_id );
		} else {
			update_term_meta( $term_id, 'field_675b0a1e4c202' === $key ? 'lat' : 'lng', $value );
		}
	}
}
