<?php
/**
 * Menu module — GET /wp-json/tiagsspace/v1/menu
 *
 * Public and read-only: the same data any visitor can read on the archive pages.
 * Kept by browsers for five minutes; ETag is the data's hash, so asking again
 * with If-None-Match gets a 304 until something in the menu changes. Never indexed.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'tiagsspace/v1', '/menu', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => 'tiagsspace_menu_rest',
	) );
} );

/**
 * @param WP_REST_Request $request
 * @return WP_REST_Response
 */
function tiagsspace_menu_rest( $request ) {
	$data = tiagsspace_menu_data();
	$etag = '"' . $data['hash'] . '"';
	$headers = array(
		'ETag'          => $etag,
		'Cache-Control' => 'public, max-age=300',
		'X-Robots-Tag'  => 'noindex',
	);
	$asked = (string) $request->get_header( 'if_none_match' );
	if ( $asked && in_array( $etag, array_map( 'trim', explode( ',', $asked ) ), true ) ) {
		return new WP_REST_Response( null, 304, $headers );
	}
	return new WP_REST_Response( $data, 200, $headers );
}

/** The route's address, with the version when the cache has one (render.php). */
function tiagsspace_menu_rest_url() {
	$hash = tiagsspace_menu_hash();
	$url  = rest_url( 'tiagsspace/v1/menu' );
	return $hash ? add_query_arg( 'v', $hash, $url ) : $url;
}
