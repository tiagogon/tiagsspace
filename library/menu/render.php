<?php
/**
 * Menu module — the frame (printed by template-parts/header-menu.php) and its script.
 *
 * The page carries only the frame: the menu's line (an unseen copy of the site's name, then
 * the tabs, tiagsspace_menu_ways_render()) and an empty panel. The plus at the top right
 * (tiagsspace_menu_lines_render(), below) is in the header. The rows come from the REST route when the visitor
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
 * The menu open again before the first paint, after one of its links or on Back (from
 * 1200px): printed inline at the top of <head>, no request. See library/js/menu/menu-restore.js.
 */
add_action( 'wp_head', function () {
	$file = get_template_directory() . '/library/js/menu/menu-restore.js';
	if ( is_readable( $file ) ) {
		echo "<script>\n" . file_get_contents( $file ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput,WordPress.WP.AlternativeFunctions -- the theme's own file
	}
}, 1 );

/**
 * The menu's links are fetched ahead when pointed at for a moment (about 200ms) or pressed
 * (speculation rules, "moderate"), so the next page is usually there at the click. Prefetch
 * only, never prerender: a prerendered page would run menu-restore.js before the click leaves
 * its note. Core's own rule (conservative, the rest of the site) is untouched; core prints
 * none for logged-in users.
 */
add_action( 'wp_load_speculation_rules', function ( $rules ) {
	$site = class_exists( 'WP_URL_Pattern_Prefixer' ) ? ( new WP_URL_Pattern_Prefixer() )->prefix_path_pattern( '/*' ) : '/*';
	$rules->add_rule( 'prefetch', 'tiagsspace-menu', array(
		'source'    => 'document',
		'where'     => array(
			'and' => array(
				array( 'selector_matches' => '#site-menu a' ),
				array( 'href_matches' => $site ),
				array( 'not' => array( 'selector_matches' => '#site-menu a[target], #site-menu a[download]' ) ),
			),
		),
		'eagerness' => 'moderate',
	) );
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
				<a class="menu__home" href="<?php echo esc_url( home_url( '/' ) ); ?>" tabindex="-1" aria-hidden="true"><?php echo tiagsspace_render_crumb( $site, false ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?></a>
				<?php tiagsspace_menu_ways_render(); ?>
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
 * The tabs: an emoji each (or a drawing; icons.php), one row at the top left of the sheet, in
 * the menu's line after the site's name (Tiago, 5 Dec 2026: the sheet comes in from the side,
 * the tabs with it; before, they slid out of the header's icons). Printed by
 * tiagsspace_menu_render(). The word of each tab stays, for screen readers. `hidden` until
 * menu.js runs.
 */
function tiagsspace_menu_ways_render() {
	$words   = tiagsspace_menu_words();
	$current = tiagsspace_menu_current();
	?>
<div class="menu-ways" role="tablist" aria-label="<?php echo esc_attr( $words['tablist'] ); ?>" hidden>
	<?php foreach ( $words['tabs'] as $key => $word ) : ?>
	<button type="button" class="menu-ways__tab" role="tab" id="menu-tab-<?php echo esc_attr( $key ); ?>" data-tab="<?php echo esc_attr( $key ); ?>" aria-controls="menu-panel" aria-selected="<?php echo $key === $current['tab'] ? 'true' : 'false'; ?>" tabindex="<?php echo $key === $current['tab'] ? '0' : '-1'; ?>"><span class="menu-ways__icon" aria-hidden="true"><?php echo tiagsspace_menu_icon( $key ); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed markup from icons.php ?></span><span class="sr-only"><?php echo esc_html( $word ); ?></span></button>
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
 * circled X, turned to a plus at rest and upright while open), at the angles of 'lines_turn'.
 */
function tiagsspace_menu_lines_render() {
	$words = tiagsspace_menu_words();
	?>
<button type="button" class="menu-lines" aria-controls="site-menu" aria-expanded="false" aria-label="<?php echo esc_attr( $words['lines']['open'] ); ?>"<?php echo empty( tiagsspace_menu_config()['folder'] ) ? '' : ' data-tab="links"'; ?> hidden><?php
	$marks = tiagsspace_menu_config()['marks'];
	$turn  = isset( $marks['lines_turn'] ) ? array_values( (array) $marks['lines_turn'] ) : array();
	$turn  = 2 === count( $turn ) ? array(
		'turn-rest' => (float) $turn[0] . 'deg',
		'turn-open' => (float) $turn[1] . 'deg',
	) : array();
	$mark  = ( 'marks' === tiagsspace_menu_icon_style() && ! empty( $marks['lines'] ) ) ? tiagsspace_menu_mark( $marks['lines'], 'menu-lines__mark', $turn ) : '';
	if ( $mark ) :
		echo $mark; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in tiagsspace_menu_mark()
	else :
		?><svg class="menu-lines__svg" viewBox="0 0 36 36" width="42" height="42" aria-hidden="true" focusable="false"><path class="menu-lines__l menu-lines__l1" d="M4 10H32"/><path class="menu-lines__l menu-lines__l2" d="M4 18H32"/><path class="menu-lines__l menu-lines__l3" d="M4 26H32"/></svg><?php endif; ?></button>
	<?php
}
