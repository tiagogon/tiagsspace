<?php
/**
 * Menu module — the small pictures of the strips.
 *
 * A strip shows each set's archive picture (its featured image) 56px tall. The
 * smallest WordPress size (`thumbnail`, 480 wide) would make one opening of the
 * menu pull several MB, so each archive picture gets one small copy, 112px tall
 * (twice the strip), and only archive pictures do (about 530 files, ~3 MB).
 *
 * Kept OUT of the attachment's `sizes` on purpose: a size there would slip into
 * core's srcsets, and `wp media regenerate` or the black-and-white rebuild
 * (wp_create_image_subsizes()) would drop it. It lives in its own meta,
 * `_tiagsspace_menu_thumb` = { file, w, h } (file name beside the attachment's
 * file), is deleted with the attachment and remade when the file is replaced.
 *
 * Made on the menu's rebuild (cron, cache.php) and by `wp tiagsspace menu thumbs`,
 * never in a visitor's request.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const TIAGSSPACE_MENU_THUMB_META = '_tiagsspace_menu_thumb';

/**
 * The small copy, if it exists: { src, w, h } or null.
 */
function tiagsspace_menu_thumb_get( $attachment_id ) {
	$meta = get_post_meta( $attachment_id, TIAGSSPACE_MENU_THUMB_META, true );
	if ( ! is_array( $meta ) || empty( $meta['file'] ) ) {
		return null;
	}
	$url = wp_get_attachment_url( $attachment_id );
	if ( ! $url ) {
		return null;
	}
	return array(
		'src' => trailingslashit( dirname( $url ) ) . rawurlencode( $meta['file'] ),
		'w'   => (int) $meta['w'],
		'h'   => (int) $meta['h'],
	);
}

/** Path of the small copy on disk, or ''. */
function tiagsspace_menu_thumb_path( $attachment_id ) {
	$meta = get_post_meta( $attachment_id, TIAGSSPACE_MENU_THUMB_META, true );
	$file = get_attached_file( $attachment_id );
	if ( ! is_array( $meta ) || empty( $meta['file'] ) || ! $file ) {
		return '';
	}
	return trailingslashit( dirname( $file ) ) . wp_basename( $meta['file'] );
}

/**
 * Make (or remake, with $force) the small copy of one image.
 *
 * @return true|WP_Error
 */
function tiagsspace_menu_thumb_make( $attachment_id, $force = false ) {
	$attachment_id = (int) $attachment_id;
	if ( ! $force && tiagsspace_menu_thumb_get( $attachment_id ) && file_exists( tiagsspace_menu_thumb_path( $attachment_id ) ) ) {
		return true;
	}
	if ( ! wp_attachment_is_image( $attachment_id ) ) {
		return new WP_Error( 'not_image', 'Not an image.' );
	}
	$file = get_attached_file( $attachment_id );
	if ( ! $file || ! file_exists( $file ) ) {
		return new WP_Error( 'missing', 'The file is missing.' );
	}
	$editor = wp_get_image_editor( $file );
	if ( is_wp_error( $editor ) ) {
		return $editor;
	}
	$editor->maybe_exif_rotate();
	$size   = $editor->get_size();
	$height = (int) tiagsspace_menu_config()['thumb_height'];
	if ( empty( $size['height'] ) || empty( $size['width'] ) ) {
		return new WP_Error( 'size', 'No size.' );
	}
	if ( $size['height'] > $height ) {
		$resized = $editor->resize( null, $height, false );
		if ( is_wp_error( $resized ) ) {
			return $resized;
		}
	}
	$editor->set_quality( 82 );

	tiagsspace_menu_thumb_delete( $attachment_id );
	$saved = $editor->save( $editor->generate_filename( 'menu' ) );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}
	update_post_meta( $attachment_id, TIAGSSPACE_MENU_THUMB_META, array(
		'file' => wp_basename( $saved['path'] ),
		'w'    => (int) $saved['width'],
		'h'    => (int) $saved['height'],
	) );
	return true;
}

/** Delete the small copy's file and meta. */
function tiagsspace_menu_thumb_delete( $attachment_id ) {
	$path = tiagsspace_menu_thumb_path( $attachment_id );
	if ( $path && file_exists( $path ) ) {
		wp_delete_file( $path );
	}
	delete_post_meta( $attachment_id, TIAGSSPACE_MENU_THUMB_META );
}

/**
 * Make the missing small copies of the menu's sets, at most $limit in one go.
 *
 * @return array{made:int,left:int,failed:array<int,string>}
 */
function tiagsspace_menu_thumbs_make_missing( $limit = 0, $force = false ) {
	$made = 0;
	$failed = array();
	$todo = array();
	foreach ( tiagsspace_menu_sets() as $s ) {
		if ( $s['thumb'] && ( $force || ! tiagsspace_menu_thumb_get( $s['thumb'] ) ) ) {
			$todo[ $s['thumb'] ] = true;
		}
	}
	$todo = array_keys( $todo );
	foreach ( $todo as $i => $id ) {
		if ( $limit && $made + count( $failed ) >= $limit ) {
			break;
		}
		$r = tiagsspace_menu_thumb_make( $id, $force );
		if ( is_wp_error( $r ) ) {
			$failed[ $id ] = $r->get_error_message();
		} else {
			$made++;
		}
	}
	return array( 'made' => $made, 'left' => max( 0, count( $todo ) - $made - count( $failed ) ), 'failed' => $failed );
}

// The copy goes with its attachment.
add_action( 'delete_attachment', 'tiagsspace_menu_thumb_delete' );

// A file replaced in place (the gallery editor's black-and-white save,
// library/gallery-bw.php): the old copy shows the old picture. Remade by the
// menu's next rebuild (cache.php flushes on the same action).
add_action( 'tiagsspace_attachment_file_replaced', function ( $attachment_id ) {
	tiagsspace_menu_thumb_delete( $attachment_id );
}, 5 );
