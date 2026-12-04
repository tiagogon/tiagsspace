<?php
/**
 * Menu module — the frame (printed by template-parts/header-menu.php) and its script.
 *
 * The page carries only the frame: the menu's line (the site's name, a link home, then
 * the five tabs) and an empty panel. The rows come from the REST route when the visitor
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
				<a class="menu__home menu-to-archive" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo tiagsspace_render_crumb( $site, false ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?></a>
				<div class="menu__tabs menu-in" role="tablist" aria-label="<?php echo esc_attr( $words['tablist'] ); ?>">
					<?php foreach ( $words['tabs'] as $key => $word ) : ?>
					<button type="button" class="menu__tab" role="tab" id="menu-tab-<?php echo esc_attr( $key ); ?>" data-tab="<?php echo esc_attr( $key ); ?>" aria-controls="menu-panel" aria-selected="<?php echo $key === $current['tab'] ? 'true' : 'false'; ?>" tabindex="<?php echo $key === $current['tab'] ? '0' : '-1'; ?>"><?php echo esc_html( $word ); ?></button>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
		<div class="menu__panel" id="menu-panel" role="tabpanel" aria-labelledby="menu-tab-<?php echo esc_attr( $current['tab'] ); ?>"></div>
	</nav>
</div>
	<?php
}
