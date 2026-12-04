<?php
/**
 * Menu module — builders. Data in, data out: no HTML, no caching, no globals.
 *
 *   tiagsspace_menu_sets()            every set a visitor can reach, newest first
 *   tiagsspace_menu_rows( $tab, $sets ) the finished rows of one tab
 *
 * Every rule the menu follows (which sets count, the order of the series, the
 * two rows per year, a medium counting its kinds…) is decided here, so the
 * script only draws, and `wp tiagsspace menu dump` shows exactly what a visitor
 * will read. The rules are Tiago's (29 Nov – 4 Dec 2026); README.md lists them.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every set a visitor can reach: published, in a series, not flagged
 * "hide from archives and feed" (the same rule as tiagsspace_archive_stats()).
 * Newest first, so the first ids of any list are its latest sets.
 *
 * @return array<int, array{type:string,date:string,years:int[],place:int[],medium:int[],branch:int[],thumb:int,teaser:int}>
 */
function tiagsspace_menu_sets() {
	$cfg   = tiagsspace_menu_config();
	$tax   = $cfg['taxonomies'];
	$posts = get_posts( array(
		'post_type'              => $cfg['series'],
		'post_status'            => 'publish',
		'posts_per_page'         => -1,
		'orderby'                => array( 'date' => 'DESC', 'ID' => 'DESC' ),
		'no_found_rows'          => true,
		'update_post_meta_cache' => true,
		'update_post_term_cache' => true,
		// ACF true/false stores '1' when ticked, '0' or no row at all when not: both count as shown.
		'meta_query'             => array(
			'relation' => 'OR',
			array( 'key' => 'hide_post_from_main_page_archives_and_feed', 'compare' => 'NOT EXISTS' ),
			array( 'key' => 'hide_post_from_main_page_archives_and_feed', 'value' => '1', 'compare' => '!=' ),
		),
	) );

	$ids_of = function ( $post_id, $taxonomy ) {
		$terms = get_the_terms( $post_id, $taxonomy );
		return ( $terms && ! is_wp_error( $terms ) ) ? array_map( 'intval', wp_list_pluck( $terms, 'term_id' ) ) : array();
	};

	$sets = array();
	foreach ( $posts as $p ) {
		$years = array();
		$time  = get_the_terms( $p->ID, $tax['time'] );
		if ( $time && ! is_wp_error( $time ) ) {
			foreach ( $time as $t ) {
				if ( preg_match( '/^\d{4}$/', $t->name ) ) {
					$years[] = (int) $t->name;
				}
			}
		}
		$sets[ $p->ID ] = array(
			'type'   => $p->post_type,
			'date'   => substr( $p->post_date, 0, 10 ),
			'years'  => $years,
			'place'  => $ids_of( $p->ID, $tax['place'] ),
			'medium' => $ids_of( $p->ID, $tax['medium'] ),
			'branch' => 'log' === $p->post_type ? $ids_of( $p->ID, $tax['branch'] ) : array(),
			'thumb'  => (int) get_post_thumbnail_id( $p->ID ),
			'teaser' => tiagsspace_teaser_attachment_id( get_post_meta( $p->ID, 'video_thumbnail', true ) ),
		);
	}
	return $sets;
}

/**
 * The finished rows of one tab.
 *
 * @param string $tab  series | time | place | medium | links | about
 * @param array  $sets tiagsspace_menu_sets()
 * @return array[]
 */
function tiagsspace_menu_rows( $tab, $sets ) {
	switch ( $tab ) {
		case 'series':
			return tiagsspace_menu_rows_series( $sets );
		case 'time':
			return tiagsspace_menu_rows_time( $sets );
		case 'place':
			return tiagsspace_menu_rows_place( $sets );
		case 'medium':
			return tiagsspace_menu_rows_medium( $sets );
		case 'links':
			return tiagsspace_menu_rows_links( tiagsspace_menu_links() );
		case 'about':
			return tiagsspace_menu_rows_links( tiagsspace_menu_about() );
	}
	return array();
}

// ----- Shared pieces of a row -----

/**
 * What every row about sets carries: how many sets, how many of them have a
 * picture, and the ids of the latest pictures for its strip (at most strip_max;
 * the script writes "+N" for the rest).
 */
function tiagsspace_menu_row_sets( $ids, $sets ) {
	$max  = tiagsspace_menu_config()['strip_max'];
	$pics = array_values( array_filter( $ids, function ( $id ) use ( $sets ) {
		return ! empty( $sets[ $id ]['thumb'] );
	} ) );
	return array(
		'count'    => count( $ids ),
		'pictures' => count( $pics ),
		'sets'     => array_slice( $pics, 0, $max ),
	);
}

/** First and last year a list of sets went up (the Series tab's From / To). */
function tiagsspace_menu_posted_years( $ids, $sets ) {
	$ys = array();
	foreach ( $ids as $id ) {
		$ys[] = (int) substr( $sets[ $id ]['date'], 0, 4 );
	}
	return $ys ? array( min( $ys ), max( $ys ) ) : array( null, null );
}

/** First and last year of the material in a list of sets (Place and Medium's From / To). */
function tiagsspace_menu_dated_years( $ids, $sets ) {
	$ys = array();
	foreach ( $ids as $id ) {
		foreach ( $sets[ $id ]['years'] as $y ) {
			$ys[] = $y;
		}
	}
	return $ys ? array( min( $ys ), max( $ys ) ) : array( null, null );
}

/** The ids of the sets matching a test, newest first (the order of $sets). */
function tiagsspace_menu_filter( $sets, $test ) {
	$ids = array();
	foreach ( $sets as $id => $s ) {
		if ( $test( $s ) ) {
			$ids[] = $id;
		}
	}
	return $ids;
}

// ----- Series -----

/**
 * One row per series, in three groups (Tiago, 29 Nov 2026): the open series, the
 * one with the most recent post first; then the Log, its branches under it
 * (parent "log", shown by its "+"); then the closed series, last ended first.
 * From / To are always the years of the first and last published set.
 */
function tiagsspace_menu_rows_series( $sets ) {
	$cfg = tiagsspace_menu_config();
	$open = $log = $closed = array();

	foreach ( $cfg['series'] as $type ) {
		$ids = tiagsspace_menu_filter( $sets, function ( $s ) use ( $type ) { return $s['type'] === $type; } );
		if ( ! $ids ) {
			continue;
		}
		list( $from, $to ) = tiagsspace_menu_posted_years( $ids, $sets );
		$is_open = ! in_array( $type, $cfg['closed'], true );
		$row = array(
			'key'  => $type,
			'name' => isset( $cfg['names'][ $type ] ) ? $cfg['names'][ $type ] : tiagsspace_series_ui_name( $type ),
			'url'  => get_post_type_archive_link( $type ),
			'from' => $from,
			'to'   => $to,
			'open' => $is_open,
		) + tiagsspace_menu_row_sets( $ids, $sets );
		$row['_latest'] = $sets[ $ids[0] ]['date'];

		if ( 'log' === $type ) {
			$log[] = $row;
			$log   = array_merge( $log, tiagsspace_menu_rows_branches( $sets, $is_open ) );
		} elseif ( $is_open ) {
			$open[] = $row;
		} else {
			$closed[] = $row;
		}
	}

	usort( $open, function ( $a, $b ) { return strcmp( $b['_latest'], $a['_latest'] ); } );
	usort( $closed, function ( $a, $b ) { return ( $b['to'] - $a['to'] ) ?: ( $b['from'] - $a['from'] ); } );

	return array_map( function ( $r ) {
		unset( $r['_latest'] );
		return $r;
	}, array_merge( $open, $log, $closed ) );
}

/**
 * The Log's branches: open while the branch is not archived (ACF is_archived) and
 * the Log is open; open branches by their most recent post, then archived ones,
 * last ended first. Branches with no set are left out.
 */
function tiagsspace_menu_rows_branches( $sets, $log_open ) {
	$tax   = tiagsspace_menu_config()['taxonomies']['branch'];
	$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false ) );
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	$rows = array();
	foreach ( $terms as $term ) {
		$tid = (int) $term->term_id;
		$ids = tiagsspace_menu_filter( $sets, function ( $s ) use ( $tid ) { return in_array( $tid, $s['branch'], true ); } );
		if ( ! $ids ) {
			continue;
		}
		list( $from, $to ) = tiagsspace_menu_posted_years( $ids, $sets );
		$rows[] = array(
			'key'     => 'log-' . $tid,
			'parent'  => 'log',
			'name'    => $term->name,
			'url'     => get_term_link( $term ),
			'from'    => $from,
			'to'      => $to,
			'open'    => $log_open && ! get_term_meta( $tid, 'is_archived', true ),
			'_latest' => $sets[ $ids[0] ]['date'],
		) + tiagsspace_menu_row_sets( $ids, $sets );
	}
	usort( $rows, function ( $a, $b ) {
		if ( $a['open'] !== $b['open'] ) {
			return $a['open'] ? -1 : 1;
		}
		$by = $a['open'] ? strcmp( $b['_latest'], $a['_latest'] ) : ( $b['to'] - $a['to'] );
		return $by ?: strcmp( $a['name'], $b['name'] );
	} );
	return $rows;
}

// ----- Time -----

/**
 * Two rows per year, newest year first (Tiago, 3 Dec 2026), each one count, one
 * strip, one link. Dated: the sets whose material carries the year (the `from`
 * term, /from/2022/; a set can carry several years). Posted: the sets that went up
 * that year (the year archive, /2022/). The year is written on the year's first
 * row only ("year"). A kind with no set has no row. Posted's months are its
 * children (parent = the Posted row's key), newest first, each to /2022/03/; the
 * material is dated by year alone, so months are Posted only.
 */
function tiagsspace_menu_rows_time( $sets ) {
	$words = tiagsspace_menu_words();
	$tax   = tiagsspace_menu_config()['taxonomies']['time'];

	$dated = $posted = array();
	foreach ( $sets as $id => $s ) {
		foreach ( $s['years'] as $y ) {
			$dated[ $y ][] = $id;
		}
		$posted[ (int) substr( $s['date'], 0, 4 ) ][] = $id;
	}
	$years = array_unique( array_merge( array_keys( $dated ), array_keys( $posted ) ) );
	rsort( $years );

	$rows = array();
	foreach ( $years as $y ) {
		$first = true;
		$term  = isset( $dated[ $y ] ) ? get_term_by( 'name', (string) $y, $tax ) : false;
		if ( $term ) {
			$rows[] = array(
				'key'  => 'd' . $y,
				'year' => $y,
				'kind' => 'dated',
				'name' => $words['dated'],
				'url'  => get_term_link( $term ),
			) + tiagsspace_menu_row_sets( $dated[ $y ], $sets );
			$first = false;
		}
		if ( ! empty( $posted[ $y ] ) ) {
			$row = array(
				'key'  => 'p' . $y,
				'kind' => 'posted',
				'name' => $words['posted'],
				'url'  => get_year_link( $y ),
			) + tiagsspace_menu_row_sets( $posted[ $y ], $sets );
			if ( $first ) {
				$row = array( 'year' => $y ) + $row;
			}
			$rows[] = $row;

			$months = array();
			foreach ( $posted[ $y ] as $id ) {
				$months[ (int) substr( $sets[ $id ]['date'], 5, 2 ) ][] = $id;
			}
			krsort( $months );
			foreach ( $months as $m => $ids ) {
				$rows[] = array(
					'key'    => 'p' . $y . '-' . $m,
					'parent' => 'p' . $y,
					'kind'   => 'month',
					'name'   => $words['months'][ $m - 1 ],
					'url'    => get_month_link( $y, $m ),
				) + tiagsspace_menu_row_sets( $ids, $sets );
			}
		}
	}
	return $rows;
}

// ----- Place -----

/**
 * One row per place with sets, most sets first (the script can re-sort by any
 * column head). From / To: the material's years. lat / lng (ACF fields on the
 * term, library/acf-fields.php) put the place on the map; without them, no dot.
 */
function tiagsspace_menu_rows_place( $sets ) {
	$tax   = tiagsspace_menu_config()['taxonomies']['place'];
	$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => true ) );
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	$rows = array();
	foreach ( $terms as $term ) {
		$tid = (int) $term->term_id;
		$ids = tiagsspace_menu_filter( $sets, function ( $s ) use ( $tid ) { return in_array( $tid, $s['place'], true ); } );
		if ( ! $ids ) {
			continue;
		}
		list( $from, $to ) = tiagsspace_menu_dated_years( $ids, $sets );
		$row = array(
			'key'  => (string) $tid,
			'name' => $term->name,
			'url'  => get_term_link( $term ),
			'from' => $from,
			'to'   => $to,
		) + tiagsspace_menu_row_sets( $ids, $sets );
		$lat = get_term_meta( $tid, 'lat', true );
		$lng = get_term_meta( $tid, 'lng', true );
		if ( is_numeric( $lat ) && is_numeric( $lng ) ) {
			$row['lat'] = round( (float) $lat, 5 );
			$row['lng'] = round( (float) $lng, 5 );
		}
		$rows[] = $row;
	}
	usort( $rows, function ( $a, $b ) { return ( $b['count'] - $a['count'] ) ?: strcmp( $a['name'], $b['name'] ); } );
	return $rows;
}

// ----- Medium -----

/**
 * The medium tree, depth first: at each level the terms with most sets first. A
 * term counts its own sets and its kinds' ("Photography" includes the iPhone
 * sets), as tiagsspace_archive_stats() does. A kind's parent is its parent term's
 * key; top-level terms have none and are shown, kinds open with their parent's "+".
 */
function tiagsspace_menu_rows_medium( $sets ) {
	$tax   = tiagsspace_menu_config()['taxonomies']['medium'];
	$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false ) );
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	$kids = array();
	foreach ( $terms as $t ) {
		$kids[ (int) $t->parent ][] = $t;
	}
	$memo = array();
	$sets_of = function ( $term ) use ( &$sets_of, &$memo, $kids, $sets ) {
		$tid = (int) $term->term_id;
		if ( isset( $memo[ $tid ] ) ) {
			return $memo[ $tid ];
		}
		$own = array();
		foreach ( $sets as $id => $s ) {
			if ( in_array( $tid, $s['medium'], true ) ) {
				$own[ $id ] = true;
			}
		}
		foreach ( isset( $kids[ $tid ] ) ? $kids[ $tid ] : array() as $k ) {
			foreach ( $sets_of( $k ) as $id ) {
				$own[ $id ] = true;
			}
		}
		// Back in the order of $sets: newest first.
		return $memo[ $tid ] = array_values( array_filter( array_keys( $sets ), function ( $id ) use ( $own ) { return isset( $own[ $id ] ); } ) );
	};

	$rows = array();
	$walk = function ( $parent ) use ( &$walk, &$rows, $kids, $sets_of, $sets ) {
		$level = array();
		foreach ( isset( $kids[ $parent ] ) ? $kids[ $parent ] : array() as $t ) {
			$ids = $sets_of( $t );
			if ( $ids ) {
				$level[] = array( $t, $ids );
			}
		}
		usort( $level, function ( $a, $b ) { return count( $b[1] ) - count( $a[1] ); } );
		foreach ( $level as $pair ) {
			list( $t, $ids ) = $pair;
			list( $from, $to ) = tiagsspace_menu_dated_years( $ids, $sets );
			$row = array(
				'key'  => (string) $t->term_id,
				'name' => $t->name,
				'url'  => get_term_link( $t ),
				'from' => $from,
				'to'   => $to,
			) + tiagsspace_menu_row_sets( $ids, $sets );
			if ( $parent ) {
				$row = array( 'key' => $row['key'], 'parent' => (string) $parent ) + $row;
			}
			$rows[] = $row;
			$walk( (int) $t->term_id );
		}
	};
	$walk( 0 );
	return $rows;
}

// ----- Links -----

/** The Links and About tabs: type, name, the whole address; external = leaves the site in a new tab. */
function tiagsspace_menu_rows_links( $list ) {
	$home = wp_parse_url( home_url(), PHP_URL_HOST );
	return array_map( function ( $r ) use ( $home ) {
		$host = wp_parse_url( $r['url'], PHP_URL_HOST );
		$r['external'] = $host && $host !== $home;
		return $r;
	}, $list );
}

// ----- Pictures -----

/**
 * The picture a set shows in a strip: the menu's own small copy (thumbs.php) when
 * it exists, else the `thumbnail` size. Never made here: this runs in visitors'
 * requests.
 *
 * @return array{src:string,w:int,h:int}|null
 */
function tiagsspace_menu_picture( $attachment_id ) {
	$small = tiagsspace_menu_thumb_get( $attachment_id );
	if ( $small ) {
		return $small;
	}
	$src = wp_get_attachment_image_src( $attachment_id, 'thumbnail' );
	if ( ! $src || empty( $src[1] ) || empty( $src[2] ) ) {
		return null;
	}
	return array( 'src' => $src[0], 'w' => (int) $src[1], 'h' => (int) $src[2] );
}

/**
 * The moving picture a set plays in a strip: the smallest MP4 of its archive
 * teaser (Videopack's versions, tiagsspace_video_mp4_sources()), or null.
 *
 * @return array{src:string}|null
 */
function tiagsspace_menu_teaser( $video_id ) {
	if ( ! $video_id || ! function_exists( 'tiagsspace_video_mp4_sources' ) ) {
		return null;
	}
	$best = null;
	foreach ( tiagsspace_video_mp4_sources( $video_id )['sources'] as $s ) {
		if ( 'video/mp4' === $s['type'] && ( ! $best || $s['size'] < $best['size'] ) ) {
			$best = $s;
		}
	}
	return $best ? array( 'src' => tiagsspace_versioned_media_url( $best['src'] ) ) : null;
}
