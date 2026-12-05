<?php
/**
 * Menu module — when the cached data is thrown away and rebuilt.
 *
 * One cache entry (data.php), deleted by tiagsspace_menu_flush() whenever
 * something a visitor sees in the menu may have changed, then rebuilt by one cron
 * run 30 seconds later (WordPress refuses a duplicate single event within ten
 * minutes, so a burst of saves gives one rebuild). The entry also expires after
 * 12 hours, so a change every hook below missed mends itself within half a day.
 *
 * Why these hooks and not just save_post (README.md, "Cache"):
 * - the archive's own signal, the option tiagsspace_archive_stats_salt, is bumped
 *   on every publish / unpublish AND by library/move-sets.php and the migrations,
 *   which write to the database without any save hook;
 * - terms are set on a post by the editor, bulk edit, WP-CLI or a plugin, all
 *   through wp_set_object_terms() (set_object_terms), not always with a save;
 * - the gallery editor's "Set as featured image" changes _thumbnail_id alone.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const TIAGSSPACE_MENU_REBUILD_HOOK = 'tiagsspace_menu_rebuild';

/**
 * Throw the menu's data away and schedule its rebuild.
 */
function tiagsspace_menu_flush() {
	delete_transient( TIAGSSPACE_MENU_TRANSIENT );
	if ( ! wp_next_scheduled( TIAGSSPACE_MENU_REBUILD_HOOK ) ) {
		wp_schedule_single_event( time() + 30, TIAGSSPACE_MENU_REBUILD_HOOK );
	}
}

/**
 * The cron rebuild: the small pictures still missing, still and moving (a few at a
 * time; if some are left, the data is built again in the next run so it picks
 * them up).
 */
add_action( TIAGSSPACE_MENU_REBUILD_HOOK, function () {
	$thumbs = tiagsspace_menu_thumbs_make_missing( 60 );
	$loops  = tiagsspace_menu_loops_make_missing( 3 );
	delete_transient( TIAGSSPACE_MENU_TRANSIENT );
	tiagsspace_menu_data();
	if ( $thumbs['left'] > 0 || $loops['left'] > 0 ) {
		wp_schedule_single_event( time() + 60, TIAGSSPACE_MENU_REBUILD_HOOK );
	}
} );

/** True for a post the menu shows a row or a picture for (a published set, not a revision). */
function tiagsspace_menu_counts_post( $post_id ) {
	$post = get_post( $post_id );
	return $post
		&& 'publish' === $post->post_status
		&& ! wp_is_post_revision( $post )
		&& ! wp_is_post_autosave( $post )
		&& in_array( $post->post_type, tiagsspace_menu_config()['series'], true );
}

// The archive changed: a set published or unpublished, or moved between series.
add_action( 'update_option_tiagsspace_archive_stats_salt', 'tiagsspace_menu_flush' );
add_action( 'add_option_tiagsspace_archive_stats_salt', 'tiagsspace_menu_flush' );

// A published set's terms changed (time, place, medium, branch).
add_action( 'set_object_terms', function ( $object_id, $terms, $tt_ids, $taxonomy, $append, $old_tt_ids ) {
	if ( ! in_array( $taxonomy, tiagsspace_menu_config()['taxonomies'], true ) ) {
		return;
	}
	$new = array_map( 'intval', (array) $tt_ids );
	$old = array_map( 'intval', (array) $old_tt_ids );
	sort( $new );
	sort( $old );
	if ( $new !== $old && tiagsspace_menu_counts_post( $object_id ) ) {
		tiagsspace_menu_flush();
	}
}, 10, 6 );

// A published set's archive picture, moving picture or "hide from archives" changed.
$tiagsspace_menu_meta_watch = function ( $meta_id, $object_id, $meta_key ) {
	if ( in_array( $meta_key, array( '_thumbnail_id', 'video_thumbnail', 'hide_post_from_main_page_archives_and_feed' ), true )
		&& tiagsspace_menu_counts_post( $object_id ) ) {
		tiagsspace_menu_flush();
	}
};
add_action( 'added_post_meta', $tiagsspace_menu_meta_watch, 10, 3 );
add_action( 'updated_post_meta', $tiagsspace_menu_meta_watch, 10, 3 );
add_action( 'deleted_post_meta', function ( $meta_ids, $object_id, $meta_key ) use ( $tiagsspace_menu_meta_watch ) {
	$tiagsspace_menu_meta_watch( 0, $object_id, $meta_key );
}, 10, 3 );

// A set's title is not in the menu, but its date is (Time's Posted rows): a
// published set's date changed.
add_action( 'post_updated', function ( $post_id, $after, $before ) {
	if ( $after->post_date !== $before->post_date && tiagsspace_menu_counts_post( $post_id ) ) {
		tiagsspace_menu_flush();
	}
}, 10, 3 );

// A term of the menu's taxonomies was added, renamed, moved or deleted.
$tiagsspace_menu_term_watch = function ( $term_id, $tt_id, $taxonomy ) {
	if ( in_array( $taxonomy, tiagsspace_menu_config()['taxonomies'], true ) ) {
		tiagsspace_menu_flush();
	}
};
add_action( 'created_term', $tiagsspace_menu_term_watch, 10, 3 );
add_action( 'edited_term', $tiagsspace_menu_term_watch, 10, 3 );
add_action( 'delete_term', $tiagsspace_menu_term_watch, 10, 3 );

// A term field the menu reads: a branch archived, a place's spot or its No dot (library/places/).
$tiagsspace_menu_term_meta_watch = function ( $meta_id, $term_id, $meta_key ) {
	if ( in_array( $meta_key, array( 'is_archived', 'lat', 'lng', 'geo_kind' ), true ) ) {
		tiagsspace_menu_flush();
	}
};
add_action( 'added_term_meta', $tiagsspace_menu_term_meta_watch, 10, 3 );
add_action( 'updated_term_meta', $tiagsspace_menu_term_meta_watch, 10, 3 );
add_action( 'deleted_term_meta', function ( $meta_ids, $term_id, $meta_key ) use ( $tiagsspace_menu_term_meta_watch ) {
	$tiagsspace_menu_term_meta_watch( 0, $term_id, $meta_key );
}, 10, 3 );

// A picture replaced in place (the black-and-white save): its small copy and URL change.
add_action( 'tiagsspace_attachment_file_replaced', 'tiagsspace_menu_flush' );

// The Index / About pages' addresses (Links tab).
add_action( 'post_updated', function ( $post_id, $after, $before ) {
	if ( 'page' === $after->post_type && $after->post_name !== $before->post_name && in_array( $before->post_name, array( 'index', 'about' ), true ) ) {
		tiagsspace_menu_flush();
	}
}, 10, 3 );
