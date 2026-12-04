<?php
/**
 * Menu module — the frame (printed by template-parts/header-menu.php) and its script.
 *
 * The page carries only the frame: the menu's line (the site's name, a link home) and an
 * empty panel. The tabs are an emoji each (or a drawing, icons.php) in the header, beside the folder and beside the
 * menu's lines (tiagsspace_menu_ways_render(), tiagsspace_menu_lines_render(), below). The rows come from the REST route when the visitor
 * is about to open the menu (library/js/menu/menu.js), so a cached page never holds
 * stale counts and a page that is never opened costs nothing.
 *
 * The folder in the header (header.php) is a link to the Index page: without the script,
 * or before it has run, it opens the page that lists everything. menu.js turns it into
 * the menu's button.
 *
 * The frame is a dialog, not modal to assistive technology (no aria-modal): while it is
 * open the page behind is made inert by the script, and the folder, outside the dialog,
 * must stay reachable to close it.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The Index page's address: the folder's link, and the Links tab's first row. */
function tiagsspace_menu_index_url() {
	$index = get_page_by_path( 'index' );
	return $index ? get_permalink( $index ) : home_url( '/index/' );
}

/** The menu's script: an ES module, on every front-end page (the folder is on every page). */
add_action( 'wp_enqueue_scripts', function () {
	$path = '/library/js/menu/menu.js';
	wp_enqueue_script_module( 'tiagsspace-menu', get_template_directory_uri() . $path, array(), tiagsspace_asset_ver( $path ) );
} );

/**
 * A theme file's address with its version (the server keeps static files a year): the map's
 * script and its coast, fetched by menu.js the first time Place is shown.
 */
function tiagsspace_menu_asset_url( $path ) {
	return add_query_arg( 'ver', tiagsspace_asset_ver( $path ), get_template_directory_uri() . $path );
}

/**
 * Print the frame.
 */
function tiagsspace_menu_render() {
	$words   = tiagsspace_menu_words();
	$current = tiagsspace_menu_current();
	// The site's name exactly as the header line writes it ("S" on phones, "Tiags' Space"
	// above): the header's name is the menu's name while the menu opens and closes, and
	// the two swap in one frame at the same pixel (menu.js, setOpen()).
	$site    = tiagsspace_page_title_config( 'site' );
	$site    = is_array( $site ) && isset( $site['label'] ) ? $site : array( 'label' => get_bloginfo( 'name' ) );
	?>
<div class="menu" id="site-menu" role="dialog" aria-label="<?php echo esc_attr( $words['menu'] ); ?>" inert
	data-src="<?php echo esc_url( tiagsspace_menu_rest_url() ); ?>"
	data-tab="<?php echo esc_attr( $current['tab'] ); ?>"
	data-key="<?php echo esc_attr( $current['key'] ); ?>"
	data-map="<?php echo esc_url( tiagsspace_menu_asset_url( '/library/js/menu/menu-map.js' ) ); ?>"
	data-land="<?php echo esc_url( tiagsspace_menu_asset_url( '/library/menu/land.json' ) ); ?>"
	data-words="<?php echo esc_attr( wp_json_encode( $words ) ); ?>">
	<nav class="menu__body" aria-label="<?php echo esc_attr( $words['menu'] ); ?>">
		<div class="menu__head">
			<div class="menu__line">
				<a class="menu__home" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo tiagsspace_render_crumb( $site, false ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?></a>
			</div>
		</div>
		<div class="menu__panel" id="menu-panel" role="tabpanel" aria-labelledby="menu-tab-<?php echo esc_attr( $current['tab'] ); ?>"></div>
	</nav>
</div>
	<?php
}

/**
 * body.menu-folder while the folder stands before the site's name (config.php 'folder'): the
 * name then starts one folder further in, and fades while the tabs are out over it
 * (_region-header-nav.scss, _region-menu.scss).
 */
add_filter( 'body_class', function ( $classes ) {
	if ( ! empty( tiagsspace_menu_config()['folder'] ) ) {
		$classes[] = 'menu-folder';
	} elseif ( tiagsspace_menu_name_mark() ) {
		$classes[] = 'menu-name-mark'; // an illustration before the name, in the folder's place
	}
	return $classes;
} );

/**
 * The tabs: an emoji each (or a drawing; icons.php), in the header (#topbar, #topbar-right: outside the dialog and
 * never made inert, so they work while the menu is open). Series, Time, Place and Medium
 * wait behind the folder at the left and slide out to its right over the site's name;
 * Links and About wait behind the menu's lines at the right and slide out to their left
 * (config.php 'right'). Only while the menu is open (Tiago, 4 Dec 2026). The word of each
 * tab stays, for screen readers. `hidden`
 * until menu.js runs: without the script only the folder shows, a link to the Index page.
 *
 * @param string $side left | right
 */
function tiagsspace_menu_ways_render( $side = 'left' ) {
	$words   = tiagsspace_menu_words();
	$current = tiagsspace_menu_current();
	$right   = isset( $words['right'] ) ? $words['right'] : array();
	$tabs    = array_filter( $words['tabs'], function ( $key ) use ( $right, $side ) {
		return in_array( $key, $right, true ) === ( 'right' === $side );
	}, ARRAY_FILTER_USE_KEY );
	// Distance from the icon they wait behind (1 = the nearest): left to right on the left,
	// right to left on the right
	$keys = array_keys( $tabs );
	$n    = array_flip( 'right' === $side ? array_reverse( $keys ) : $keys );
	?>
<div class="menu-ways" data-side="<?php echo esc_attr( $side ); ?>" role="tablist" aria-label="<?php echo esc_attr( $words['tablist'] ); ?>" style="--count: <?php echo (int) count( $tabs ); ?>" hidden>
	<?php foreach ( $tabs as $key => $word ) : ?>
	<button type="button" class="menu-ways__tab" role="tab" id="menu-tab-<?php echo esc_attr( $key ); ?>" data-tab="<?php echo esc_attr( $key ); ?>" aria-controls="menu-panel" aria-selected="<?php echo $key === $current['tab'] ? 'true' : 'false'; ?>" tabindex="<?php echo $key === $current['tab'] ? '0' : '-1'; ?>" style="--n: <?php echo (int) $n[ $key ] + 1; ?>"><span class="menu-ways__icon" aria-hidden="true"><?php echo tiagsspace_menu_icon( $key ); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed markup from icons.php ?></span><span class="sr-only"><?php echo esc_html( $word ); ?></span></button>
	<?php endforeach; ?>
</div>
	<?php
}

/**
 * The menu's lines at the top right: the second way into the menu (it opens on Links),
 * proposal 1 of library/images/graphics.html. Three lines that meet and cross when the menu
 * opens, and part again when it closes (_region-header-nav.scss, .is-open set by menu.js).
 * Beside the folder they open the menu on Links (data-tab); without it they are the only way
 * in and open on the page's own tab.
 * Drawn like the folder: the 36-unit grid, the cursor's line, the page's ink. With 'icons' =>
 * 'marks' it holds the illustration of tiagsspace_menu_config() 'marks' 'lines' instead (the
 * plus, turning into a cross while open).
 */
function tiagsspace_menu_lines_render() {
	$words = tiagsspace_menu_words();
	?>
<button type="button" class="menu-lines" aria-controls="site-menu" aria-expanded="false" aria-label="<?php echo esc_attr( $words['lines']['open'] ); ?>"<?php echo empty( tiagsspace_menu_config()['folder'] ) ? '' : ' data-tab="links"'; ?> hidden><?php
	$marks = tiagsspace_menu_config()['marks'];
	$mark  = ( 'marks' === tiagsspace_menu_icon_style() && ! empty( $marks['lines'] ) ) ? tiagsspace_menu_mark( $marks['lines'], 'menu-lines__mark' ) : '';
	if ( $mark ) :
		echo $mark; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in tiagsspace_menu_mark()
	else :
		?><svg class="menu-lines__svg" viewBox="0 0 36 36" width="42" height="42" aria-hidden="true" focusable="false"><path class="menu-lines__l menu-lines__l1" d="M4 10H32"/><path class="menu-lines__l menu-lines__l2" d="M4 18H32"/><path class="menu-lines__l menu-lines__l3" d="M4 26H32"/></svg><?php endif; ?></button>
	<?php
}
