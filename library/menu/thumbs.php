<?php
/**
 * Menu module — the small pictures of the strips, still and moving.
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
	tiagsspace_menu_loop_delete( $attachment_id );
}, 5 );

/* ---------- The moving pictures' small copies ---------- */
// A strip's moving picture (a set's teaser video) shown 56px tall would otherwise be
// Videopack's smallest version, 360p or 480p, 0.3 to 3 MB. Each gets one copy for the
// menu, the same way as the stills: 112px tall (twice the strip), H.264, no sound, the
// whole loop up to 30 s (a cut would break the seam where it loops), `<name>-menu.mp4`
// beside the video, meta `_tiagsspace_menu_loop` = { file }. Made with ffmpeg
// (tiagsspace_audio_tool(), library/audio/peaks.php) by the menu's cron rebuild and
// `wp tiagsspace menu thumbs`, never in a visitor's request; without ffmpeg nothing is
// made and the menu keeps Videopack's version (tiagsspace_menu_teaser(), rows.php).

const TIAGSSPACE_MENU_LOOP_META = '_tiagsspace_menu_loop';

/** Path of the video's small copy on disk, or ''. */
function tiagsspace_menu_loop_path( $video_id ) {
	$meta = get_post_meta( $video_id, TIAGSSPACE_MENU_LOOP_META, true );
	$file = get_attached_file( $video_id );
	if ( ! is_array( $meta ) || empty( $meta['file'] ) || ! $file ) {
		return '';
	}
	return trailingslashit( dirname( $file ) ) . wp_basename( $meta['file'] );
}

/** URL of the video's small copy, or '' (versioned: a remade copy is a new address). */
function tiagsspace_menu_loop_url( $video_id ) {
	$path = tiagsspace_menu_loop_path( $video_id );
	$url  = wp_get_attachment_url( $video_id );
	if ( ! $path || ! $url || ! file_exists( $path ) ) {
		return '';
	}
	return trailingslashit( dirname( $url ) ) . rawurlencode( wp_basename( $path ) ) . '?v=' . filemtime( $path );
}

/**
 * The file to make the copy from: Videopack's smallest MP4 on disk (quick to read),
 * else the video itself.
 */
function tiagsspace_menu_loop_source( $video_id ) {
	$uploads = wp_get_upload_dir();
	$best    = null;
	if ( function_exists( 'tiagsspace_video_mp4_sources' ) ) {
		foreach ( tiagsspace_video_mp4_sources( $video_id )['sources'] as $s ) {
			if ( 'video/mp4' === $s['type'] && ( ! $best || $s['size'] < $best['size'] ) ) {
				$best = $s;
			}
		}
	}
	if ( $best && 0 === strpos( $best['src'], $uploads['baseurl'] ) ) {
		$path = $uploads['basedir'] . rawurldecode( substr( strtok( $best['src'], '?' ), strlen( $uploads['baseurl'] ) ) );
		if ( file_exists( $path ) ) {
			return $path;
		}
	}
	$file = get_attached_file( $video_id );
	return ( $file && file_exists( $file ) ) ? $file : '';
}

/**
 * Make (or remake, with $force) the small copy of one video.
 *
 * @return true|WP_Error
 */
function tiagsspace_menu_loop_make( $video_id, $force = false ) {
	$video_id = (int) $video_id;
	$path     = tiagsspace_menu_loop_path( $video_id );
	if ( ! $force && $path && file_exists( $path ) ) {
		return true;
	}
	$ffmpeg = function_exists( 'tiagsspace_audio_tool' ) ? tiagsspace_audio_tool( 'ffmpeg' ) : '';
	if ( ! $ffmpeg ) {
		return new WP_Error( 'no_ffmpeg', 'ffmpeg is not installed.' );
	}
	$src  = tiagsspace_menu_loop_source( $video_id );
	$file = get_attached_file( $video_id );
	if ( ! $src || ! $file ) {
		return new WP_Error( 'missing', 'The video file is missing.' );
	}
	$name = pathinfo( $file, PATHINFO_FILENAME ) . '-menu.mp4';
	$out  = trailingslashit( dirname( $file ) ) . $name;
	$tmp  = $out . '.part.mp4';
	$h    = 2 * (int) floor( (int) tiagsspace_menu_config()['thumb_height'] / 2 );
	list( $code, , $err ) = tiagsspace_audio_run( array(
		$ffmpeg, '-nostdin', '-y', '-v', 'error',
		'-i', $src,
		'-t', '30', '-an',
		'-vf', "scale=-2:'trunc(min($h,ih)/2)*2':flags=lanczos,format=yuv420p",
		'-c:v', 'libx264', '-profile:v', 'main', '-preset', 'slow',
		'-crf', '28', '-maxrate', '300k', '-bufsize', '600k',
		'-movflags', '+faststart',
		$tmp,
	) );
	if ( 0 !== $code || ! file_exists( $tmp ) || ! filesize( $tmp ) ) {
		if ( file_exists( $tmp ) ) {
			wp_delete_file( $tmp );
		}
		return new WP_Error( 'ffmpeg', 'ffmpeg failed: ' . trim( $err ) );
	}
	tiagsspace_menu_loop_delete( $video_id );
	rename( $tmp, $out );
	update_post_meta( $video_id, TIAGSSPACE_MENU_LOOP_META, array( 'file' => $name ) );
	return true;
}

/** Delete the video's small copy and its meta. */
function tiagsspace_menu_loop_delete( $video_id ) {
	$path = tiagsspace_menu_loop_path( $video_id );
	if ( $path && file_exists( $path ) ) {
		wp_delete_file( $path );
	}
	delete_post_meta( $video_id, TIAGSSPACE_MENU_LOOP_META );
}

/**
 * Make the missing small copies of the menu's moving pictures, at most $limit in one go.
 *
 * @return array{made:int,left:int,failed:array<int,string>}
 */
function tiagsspace_menu_loops_make_missing( $limit = 0, $force = false ) {
	$made   = 0;
	$failed = array();
	$todo   = array();
	foreach ( tiagsspace_menu_sets() as $s ) {
		if ( ! empty( $s['teaser'] ) ) {
			$path = tiagsspace_menu_loop_path( $s['teaser'] );
			if ( $force || ! $path || ! file_exists( $path ) ) {
				$todo[ $s['teaser'] ] = true;
			}
		}
	}
	$todo = array_keys( $todo );
	foreach ( $todo as $id ) {
		if ( $limit && $made + count( $failed ) >= $limit ) {
			break;
		}
		$r = tiagsspace_menu_loop_make( $id, $force );
		if ( is_wp_error( $r ) ) {
			$failed[ $id ] = $r->get_error_message();
			if ( 'no_ffmpeg' === $r->get_error_code() ) {
				break; // none can be made
			}
		} else {
			$made++;
		}
	}
	return array( 'made' => $made, 'left' => max( 0, count( $todo ) - $made - count( $failed ) ), 'failed' => $failed );
}

add_action( 'delete_attachment', 'tiagsspace_menu_loop_delete' );
