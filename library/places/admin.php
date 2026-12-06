<?php
/**
 * Places module — the admin: where a new place's suggested spot is confirmed.
 *
 *   The notice      every admin screen, while places wait for an answer: Confirm · Edit ·
 *                   No dot per place, Later for the whole notice (a day, or until another
 *                   place joins). Forms to admin-post.php; library/js/places/geo-admin.js
 *                   answers them in place.
 *   The edit page   Places → a place: under the ACF fields (lat, lng, kind), a box with the
 *                   lookup's answer, Use suggestion, Search again and a preview on the
 *                   menu's own coast. Update saves what is in the fields: saving is confirming.
 *   The editor      after a post is saved, a note about its places still waiting
 *                   (library/js/places/geo-editor.js): places are mostly made there.
 *
 * Every handler checks a nonce and `edit_term` on the place (`edit_post` on the post).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Words of the admin, in one place.
 */
function tiagsspace_places_admin_words() {
	return array(
		'title'        => 'Places on the map',
		'lead'         => 'New places were looked up in the background. A place shows on the map only once you confirm it.',
		'confirm'      => 'Confirm',
		'edit'         => 'Edit',
		'none'         => 'No dot',
		'later'        => 'Later',
		'nothing'      => 'nothing found',
		'unreachable'  => 'the lookup service could not be reached',
		'kinds'        => array( 'point' => 'point', 'region' => 'region', 'country' => 'country' ),
		'box'          => 'Spot on the map',
		'lookup'       => 'Lookup',
		's_confirmed'  => 'On the map at %1$s, %2$s (%3$s).',
		's_none'       => 'No dot: this place stays off the map.',
		's_pending'    => 'Being looked up in the background. The answer will show here and in the admin notice.',
		's_suggested'  => 'Suggested: %1$s (%2$s). Not on the map until you use it and press Update.',
		's_notfound'   => 'Nothing found for “%s”. Search with other words, type the coordinates, or choose No dot as the kind.',
		's_unreach'    => 'The lookup service could not be reached for “%s”. Search again, or type the coordinates.',
		's_unchecked'  => 'Not looked up. Search below, or type the coordinates.',
		'use'          => 'Use suggestion',
		'search'       => 'Search again',
		'search_btn'   => 'Search',
		'searching'    => 'Searching…',
		'found'        => '%d found. Choose one to put it in the fields.',
		'found_none'   => 'Nothing found.',
		'search_fail'  => 'The lookup service could not be reached. Try again in a moment.',
		'whole'        => 'Whole map',
		'close'        => 'Close up',
		'save_hint'    => 'Update saves what is in the fields above: that is the spot the map shows.',
		'map_label'    => 'Preview of the spot on the map',
		'ed_pending'   => 'New place %s: its spot on the map is being looked up. You will be asked to confirm it in the admin.',
		'ed_suggested' => '%s has a suggested spot on the map, waiting for you to confirm it.',
		'ed_notfound'  => 'No spot was found for %s. Choose one on its page, or mark it No dot.',
		'ed_open'      => 'Open the place',
	);
}

/**
 * Can the current user edit places?
 */
function tiagsspace_places_can_edit() {
	$tax = get_taxonomy( TIAGSSPACE_PLACES_TAX );
	return $tax && current_user_can( $tax->cap->edit_terms );
}

/**
 * The places the notice lists on this request: the waiting ones, unless Later still
 * holds (and no place joined since), without the place whose edit page this is.
 *
 * @return int[]
 */
function tiagsspace_places_notice_ids() {
	static $ids = null;
	if ( null !== $ids ) {
		return $ids;
	}
	$ids = array();
	if ( ! is_admin() || ! tiagsspace_places_can_edit() ) {
		return $ids;
	}
	$waiting = tiagsspace_place_geo_waiting();
	if ( ! $waiting ) {
		return $ids;
	}
	$later = get_user_meta( get_current_user_id(), 'tiagsspace_geo_later', true );
	if ( is_array( $later ) && ! empty( $later['until'] ) && $later['until'] > time()
		&& ! array_diff( $waiting, array_map( 'intval', (array) $later['ids'] ) ) ) {
		return $ids;
	}
	$here = tiagsspace_places_edit_page_term();
	$ids  = array_values( array_diff( $waiting, array( $here ) ) );
	return $ids;
}

/**
 * The place whose edit page this is, or 0.
 */
function tiagsspace_places_edit_page_term() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( $screen && 'term' === $screen->base && TIAGSSPACE_PLACES_TAX === $screen->taxonomy && isset( $_GET['tag_ID'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return (int) $_GET['tag_ID']; // phpcs:ignore WordPress.Security.NonceVerification
	}
	return 0;
}

// ----- Assets -----

add_action( 'admin_enqueue_scripts', function () {
	$box    = ( tiagsspace_places_edit_page_term() || tiagsspace_places_is_list_screen() ) && tiagsspace_places_can_edit();
	$notice = (bool) tiagsspace_places_notice_ids();
	if ( ! $box && ! $notice ) {
		return;
	}
	$css = '/library/styles/admin-places.css';
	wp_enqueue_style( 'tiagsspace-places-admin', get_template_directory_uri() . $css, array(), tiagsspace_asset_ver( $css ) );
	$js = '/library/js/places/geo-admin.js';
	wp_enqueue_script_module( 'tiagsspace-places-admin', get_template_directory_uri() . $js, array(), tiagsspace_asset_ver( $js ) );
} );

// ----- The notice -----

add_action( 'admin_notices', function () {
	$ids = tiagsspace_places_notice_ids();
	if ( ! $ids ) {
		return;
	}
	$w    = tiagsspace_places_admin_words();
	$post = admin_url( 'admin-post.php' );
	$back  = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : admin_url();
	$nonce = wp_create_nonce( 'tiagsspace_place_geo_answer' );
	?>
<div class="notice notice-info tg-places-notice" data-tg-places-notice>
	<p><strong><?php echo esc_html( $w['title'] ); ?></strong> <?php echo esc_html( $w['lead'] ); ?></p>
	<ul class="tg-places-notice__list">
		<?php
		foreach ( $ids as $id ) :
			$term = get_term( $id );
			if ( ! $term || is_wp_error( $term ) ) {
				continue;
			}
			$s     = (array) tiagsspace_place_geo_suggestion( $id );
			$found = 'suggested' === tiagsspace_place_geo_status( $id ) && isset( $s['lat'], $s['lng'] );
			$edit  = get_edit_term_link( $id, TIAGSSPACE_PLACES_TAX );
			?>
		<li class="tg-places-notice__row" data-term="<?php echo (int) $id; ?>">
			<form method="post" action="<?php echo esc_url( $post ); ?>" class="tg-places-notice__form">
				<a class="tg-places-notice__name" href="<?php echo esc_url( $edit ); ?>"><?php echo esc_html( $term->name ); ?></a>
				<span class="tg-places-notice__arrow" aria-hidden="true">→</span>
				<?php if ( $found ) : ?>
					<span class="tg-places-notice__label"><?php echo esc_html( $s['label'] ); ?></span>
					<span class="tg-places-notice__kind">(<?php echo esc_html( $w['kinds'][ $s['kind'] ?? 'point' ] ?? ( $s['kind'] ?? 'point' ) ); ?>)</span>
				<?php else : ?>
					<span class="tg-places-notice__label tg-places-notice__label--none"><?php echo esc_html( isset( $s['reason'] ) && 'unreachable' === $s['reason'] ? $w['unreachable'] : $w['nothing'] ); ?></span>
				<?php endif; ?>
				<span class="tg-places-notice__actions">
					<input type="hidden" name="action" value="tiagsspace_place_geo_answer">
					<input type="hidden" name="term" value="<?php echo (int) $id; ?>">
					<input type="hidden" name="back" value="<?php echo esc_attr( $back ); ?>">
					<input type="hidden" name="_tgnonce" value="<?php echo esc_attr( $nonce ); ?>">
					<?php if ( $found ) : ?>
						<button type="submit" name="answer" value="confirm" class="button button-small button-primary"><?php echo esc_html( $w['confirm'] ); ?></button>
					<?php endif; ?>
					<a class="button button-small" href="<?php echo esc_url( $edit ); ?>"><?php echo esc_html( $w['edit'] ); ?></a>
					<button type="submit" name="answer" value="none" class="button button-small"><?php echo esc_html( $w['none'] ); ?></button>
				</span>
			</form>
		</li>
		<?php endforeach; ?>
	</ul>
	<form method="post" action="<?php echo esc_url( $post ); ?>" class="tg-places-notice__later">
		<input type="hidden" name="action" value="tiagsspace_place_geo_answer">
		<input type="hidden" name="back" value="<?php echo esc_attr( $back ); ?>">
		<input type="hidden" name="_tgnonce" value="<?php echo esc_attr( $nonce ); ?>">
		<p><button type="submit" name="answer" value="later" class="button-link"><?php echo esc_html( $w['later'] ); ?></button></p>
	</form>
</div>
	<?php
} );

/**
 * Confirm / No dot / Later, from the notice. A plain form post (then back to the page),
 * or, from geo-admin.js, with `ajax=1` (a JSON answer, the row removed in place).
 */
add_action( 'admin_post_tiagsspace_place_geo_answer', function () {
	// A form post (the notice), or a nonced link (the Places screen's row actions).
	$ajax = ! empty( $_POST['ajax'] );
	$fail = function ( $message, $code = 400 ) use ( $ajax ) {
		if ( $ajax ) {
			wp_send_json_error( array( 'message' => $message ), $code );
		}
		wp_die( esc_html( $message ), '', array( 'response' => $code, 'back_link' => true ) );
	};
	if ( ! isset( $_REQUEST['_tgnonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_REQUEST['_tgnonce'] ) ), 'tiagsspace_place_geo_answer' ) ) {
		$fail( 'This link has expired. Reload the page and try again.', 403 );
	}
	$answer = isset( $_REQUEST['answer'] ) ? sanitize_key( wp_unslash( $_REQUEST['answer'] ) ) : '';

	if ( 'later' === $answer ) {
		if ( ! tiagsspace_places_can_edit() ) {
			$fail( 'You cannot edit places.', 403 );
		}
		update_user_meta( get_current_user_id(), 'tiagsspace_geo_later', array(
			'until' => time() + DAY_IN_SECONDS,
			'ids'   => tiagsspace_place_geo_waiting(),
		) );
	} else {
		$term_id = isset( $_REQUEST['term'] ) ? (int) $_REQUEST['term'] : 0;
		if ( ! tiagsspace_is_place( $term_id ) || ! current_user_can( 'edit_term', $term_id ) ) {
			$fail( 'You cannot edit this place.', 403 );
		}
		if ( 'confirm' === $answer ) {
			$s = tiagsspace_place_geo_suggestion( $term_id );
			if ( 'suggested' !== tiagsspace_place_geo_status( $term_id ) || ! $s || ! isset( $s['lat'], $s['lng'] ) ) {
				$fail( 'This place has no suggestion to confirm any more.', 409 );
			}
			tiagsspace_place_set_geo( $term_id, $s['lat'], $s['lng'], isset( $s['kind'] ) ? $s['kind'] : 'point' );
		} elseif ( 'none' === $answer ) {
			tiagsspace_place_set_no_dot( $term_id );
		} else {
			$fail( 'Unknown answer.' );
		}
	}

	if ( $ajax ) {
		wp_send_json_success( array( 'left' => count( tiagsspace_place_geo_waiting() ) ) );
	}
	$back = isset( $_REQUEST['back'] ) ? esc_url_raw( wp_unslash( $_REQUEST['back'] ) ) : '';
	wp_safe_redirect( $back ? $back : admin_url() );
	exit;
} );

// ----- The place's edit page -----

add_action( TIAGSSPACE_PLACES_TAX . '_edit_form', function ( $term ) {
	if ( ! current_user_can( 'edit_term', $term->term_id ) ) {
		return;
	}
	$w      = tiagsspace_places_admin_words();
	$id     = (int) $term->term_id;
	$status = tiagsspace_place_geo_status( $id );
	$s      = (array) tiagsspace_place_geo_suggestion( $id );
	$geo    = tiagsspace_place_geo( $id );
	$kind   = function ( $k ) use ( $w ) {
		return isset( $w['kinds'][ $k ] ) ? $w['kinds'][ $k ] : $k;
	};
	switch ( $status ) {
		case 'confirmed':
			$line = sprintf( $w['s_confirmed'], $geo['lat'], $geo['lng'], $kind( $geo['kind'] ) );
			break;
		case 'none':
			$line = $w['s_none'];
			break;
		case 'pending':
			$line = $w['s_pending'];
			break;
		case 'suggested':
			$line = sprintf( $w['s_suggested'], $s['label'] ?? '', $kind( $s['kind'] ?? 'point' ) );
			break;
		case 'notfound':
			$line = sprintf( isset( $s['reason'] ) && 'unreachable' === $s['reason'] ? $w['s_unreach'] : $w['s_notfound'], $s['query'] ?? $term->name );
			break;
		default:
			$line = $w['s_unchecked'];
	}
	$suggest = ( 'suggested' === $status && isset( $s['lat'], $s['lng'] ) )
		? array( 'lat' => (float) $s['lat'], 'lng' => (float) $s['lng'], 'kind' => $s['kind'] ?? 'point' )
		: null;
	$words = array_intersect_key( $w, array_flip( array( 'searching', 'found', 'found_none', 'search_fail', 'whole', 'close', 'kinds' ) ) );
	?>
<div class="tg-places-geo" id="tg-places-geo"
	data-term="<?php echo $id; ?>"
	data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
	data-nonce="<?php echo esc_attr( wp_create_nonce( 'tiagsspace_place_geo_search' ) ); ?>"
	data-land="<?php echo esc_url( tiagsspace_places_land_fine_url() ); ?>"
	data-projection="<?php echo esc_url( tiagsspace_places_projection_url() ); ?>"
	data-fields="<?php echo esc_attr( wp_json_encode( tiagsspace_place_geo_fields() ) ); ?>"
	data-suggest="<?php echo esc_attr( wp_json_encode( $suggest ) ); ?>"
	data-words="<?php echo esc_attr( wp_json_encode( $words ) ); ?>">
	<h2><?php echo esc_html( $w['box'] ); ?></h2>
	<table class="form-table" role="presentation"><tbody>
		<tr>
			<th scope="row"><?php echo esc_html( $w['lookup'] ); ?></th>
			<td>
				<p class="tg-places-geo__status tg-places-geo__status--<?php echo esc_attr( $status ); ?>"><?php echo esc_html( $line ); ?>
					<?php
					$at = 'confirmed' === $status ? $geo : $suggest;
					if ( $at ) :
						?>
						<a href="<?php echo esc_url( tiagsspace_places_osm_url( $at['lat'], $at['lng'], $at['kind'] ) ); ?>" target="_blank" rel="noopener noreferrer">OpenStreetMap<span class="screen-reader-text"> (opens in a new tab)</span> ↗</a>
					<?php endif; ?>
					</p>
				<?php if ( $suggest ) : ?>
					<p><button type="button" class="button" data-use-suggestion><?php echo esc_html( $w['use'] ); ?></button></p>
				<?php endif; ?>
				<figure class="tg-places-geo__map" aria-label="<?php echo esc_attr( $w['map_label'] ); ?>" hidden>
					<div class="tg-places-geo__draw"></div>
					<figcaption><button type="button" class="button-link" data-zoom aria-pressed="false"><?php echo esc_html( $w['whole'] ); ?></button></figcaption>
				</figure>
				<p class="description"><?php echo esc_html( $w['save_hint'] ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="tg-places-geo-q"><?php echo esc_html( $w['search'] ); ?></label></th>
			<td>
				<p class="tg-places-geo__search">
					<input type="search" id="tg-places-geo-q" class="regular-text" value="<?php echo esc_attr( $term->name ); ?>" autocomplete="off">
					<button type="button" class="button" data-search><?php echo esc_html( $w['search_btn'] ); ?></button>
				</p>
				<p class="tg-places-geo__found" role="status" aria-live="polite"></p>
				<ul class="tg-places-geo__results"></ul>
			</td>
		</tr>
	</tbody></table>
</div>
	<?php
}, 11 );

// Search again: up to five candidates for any words, through geocoder.php (cached a day,
// one request a second).
add_action( 'wp_ajax_tiagsspace_place_geo_search', function () {
	check_ajax_referer( 'tiagsspace_place_geo_search', '_nonce' );
	$term_id = isset( $_POST['term'] ) ? (int) $_POST['term'] : 0;
	if ( ! tiagsspace_is_place( $term_id ) || ! current_user_can( 'edit_term', $term_id ) ) {
		wp_send_json_error( array( 'message' => 'You cannot edit this place.' ), 403 );
	}
	$q = isset( $_POST['q'] ) ? sanitize_text_field( wp_unslash( $_POST['q'] ) ) : '';
	$r = tiagsspace_geocoder_search( $q, 5 );
	if ( is_wp_error( $r ) ) {
		wp_send_json_error( array( 'message' => $r->get_error_message() ), 502 );
	}
	wp_send_json_success( array( 'results' => $r ) );
} );

// ----- The block editor -----

add_action( 'enqueue_block_editor_assets', function () {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || ! $screen->post_type || ! is_object_in_taxonomy( $screen->post_type, TIAGSSPACE_PLACES_TAX ) || ! tiagsspace_places_can_edit() ) {
		return;
	}
	$js = '/library/js/places/geo-editor.js';
	wp_enqueue_script( 'tiagsspace-places-editor', get_template_directory_uri() . $js, array( 'wp-data', 'wp-editor', 'wp-notices' ), tiagsspace_asset_ver( $js ), true );
	$w = tiagsspace_places_admin_words();
	wp_localize_script( 'tiagsspace-places-editor', 'tiagsspacePlacesEditor', array(
		'ajax'  => admin_url( 'admin-ajax.php' ),
		'nonce' => wp_create_nonce( 'tiagsspace_place_geo_post_places' ),
		'words' => array(
			'pending'   => $w['ed_pending'],
			'suggested' => $w['ed_suggested'],
			'notfound'  => $w['ed_notfound'],
			'open'      => $w['ed_open'],
		),
	) );
} );

// The post's places still waiting (looked up or not), for the note after a save.
add_action( 'wp_ajax_tiagsspace_place_geo_post_places', function () {
	check_ajax_referer( 'tiagsspace_place_geo_post_places', '_nonce' );
	$post_id = isset( $_POST['post'] ) ? (int) $_POST['post'] : 0;
	if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
		wp_send_json_error( array(), 403 );
	}
	$out   = array();
	$terms = get_the_terms( $post_id, TIAGSSPACE_PLACES_TAX );
	foreach ( is_array( $terms ) ? $terms : array() as $term ) {
		$status = tiagsspace_place_geo_status( $term->term_id );
		if ( in_array( $status, array( 'pending', 'suggested', 'notfound' ), true ) ) {
			$out[] = array(
				'id'     => (int) $term->term_id,
				'name'   => $term->name,
				'status' => $status,
				'edit'   => html_entity_decode( get_edit_term_link( $term->term_id, TIAGSSPACE_PLACES_TAX ) ),
			);
		}
	}
	wp_send_json_success( array( 'places' => $out ) );
} );
