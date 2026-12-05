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
 *   cli.php      wp tiagsspace menu dump | rebuild | thumbs
 *
 * Where places are (the Place map's dots and coast) is library/places/.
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
