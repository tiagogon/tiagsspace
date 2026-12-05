<?php
/*
Author: Eddie Machado
URL: htp://themble.com/bones/

This is where you can drop your custom functions or
just edit things like thumbnail sizes, header images,
sidebars, comments, ect.
*/

// Theme helper functions
require_once('library/helpers.php');          // WP cleanup, pagination, content filters

// Video Player module (portable: Plyr + HLS)
require_once('library/video/player.php');     // video module: film (Edge) + gallery renderers, HLS / MP4 helpers
require_once('library/video/enqueues.php');   // tiagsspace_asset_ver(): ?ver= on every theme asset
require_once('library/video/hls-import.php'); // Media Library .hlspack.zip → HLS attachment
require_once('library/video/hls-subtitles.php'); // EXT-X-MEDIA subtitle renditions in a bundle
require_once('library/film-captions.php');    // ACF glue: caption rows → subtitle renditions
require_once('library/audio/peaks.php');      // Audio peaks: loudness shape per file, ffmpeg on upload (cron) + wp tiagsspace audio-peaks
require_once('library/audio/player.php');     // Audio player: the envelope (gallery tiles, mixes), render_audio_player()
require_once('library/media/icons.php');      // Player icons: the one inline sprite + tiagsspace_player_icon()
require_once('library/media/behaviour.php');  // Gallery videos: Ambient / Player / Custom from ACF + post type (legacy ticks read)
require_once('library/media/content.php');    // <audio> in post text -> the mix player, at render time (singular views only)
require_once('library/media/registry.php');   // Player kinds + tiagsspace_media_open() (the outer element, the loader once)
require_once('library/media/enqueue.php');    // <html> tg-media / tg-touch, the module loader and its version
require_once('library/page-title/page-title.php'); // Page title: header line, entry titles, hover labels (crumbs + renderer)
require_once('library/places/places.php');       // Places: each place's spot (looked up in the background, confirmed in the admin), the coast; wp tiagsspace places
require_once('library/menu/menu.php');         // The menu: rows built here, drawn by library/js/menu/ (REST, cache, small pictures, wp tiagsspace menu)

// Admin Functions
require_once('library/admin.php');              // custom admin functions
require_once('library/theme-settings.php');     // Appearance → Theme Settings (one option, schema-driven)

// Theme modules
require_once('library/custom-post-types.php');  // CPT registrations, main loop/feed/archive inclusion
require_once('library/custom-taxonomies.php');  // Taxonomy registrations, admin filters
require_once('library/template-functions.php'); // Template helpers (taxonomy lists, colors, stats)
require_once('library/seo-and-feed.php');       // Share image, OG image, %%label%%, language, TDM reservation, RSS feed
require_once('library/seo-schema.php');         // Yoast schema pieces: Person alternateName, films VideoObject
require_once('library/gallery-functions.php');  // Gallery admin UI, AJAX handlers
require_once('library/gallery-bw.php');         // Gallery editor: save images in black and white (-bw files, colour deleted)
require_once('library/query-filters.php');      // Hide posts from archives, cache purge
require_once('library/acf-fields.php');         // ACF field groups (registered via PHP)
require_once('library/duplicate-post.php');     // Duplicate any post to a new draft (row/bulk/editor)
require_once('library/media-attach-to-post.php'); // "Add to existing post" media-modal CTA (re-parent attachments)
require_once('library/trash-post.php');          // Trash post with attached-media choice (row/bulk/editor)
require_once('library/redirects.php');           // Redirects of this installation (one list: PHP + generated nginx snippet)
require_once('library/migrate-cidade.php');      // One-off: post type cityburns → cidade (wp tiagsspace cidade-migrate)
require_once('library/move-sets.php');          // Move sets between series, keeping id and slug (wp tiagsspace move-set)

// Disable comments entirely
add_action('init', function() {
	$types = ['post', 'page', 'films', 'dusk', 'hyper', 'strings', '4k-lento', 'log', 'cidade', 'campo'];
	foreach ($types as $type) {
		remove_post_type_support($type, 'comments');
		remove_post_type_support($type, 'trackbacks');
	}
});
add_filter('comments_open', '__return_false', 20, 2);
add_filter('pings_open', '__return_false', 20, 2);
add_filter('comments_array', '__return_empty_array', 10, 2);
add_action('admin_menu', function() { remove_menu_page('edit-comments.php'); });
add_action('wp_before_admin_bar_render', function() { global $wp_admin_bar; $wp_admin_bar->remove_menu('comments'); });
add_action('admin_init', function() {
	if (global_redirect_check('edit-comments.php')) {
		wp_safe_redirect(admin_url());
		exit;
	}
});
function global_redirect_check($page) {
	global $pagenow;
	return $pagenow === $page;
}

// Custom Backend Footer
add_filter('admin_footer_text', 'wp_bootstrap_custom_admin_footer');
function wp_bootstrap_custom_admin_footer() {
	echo '<span id="footer-thankyou">Follow your vision!</span>';
}

// adding it to the admin area
add_filter('admin_footer_text', 'wp_bootstrap_custom_admin_footer');

// Let WordPress handle the document <title> tag in a modern way
add_theme_support('title-tag');

// Enqueue CSS and Scripts
function tiagsspace_enqueue_assets() {
    $template_dir = get_template_directory_uri();

    // ----- CSS ----- (order matters)
    // Plyr (the engine under the archive teasers and the media players) is only REGISTERED here:
    // archive-grid.php enqueues it when it prints a teaser, and the media players' loader brings
    // it with the page's first player (library/media/enqueue.php). Pages with neither load none.
    wp_register_style('plyr', $template_dir . '/library/js/plyr/plyr.css', [], tiagsspace_asset_ver('/library/js/plyr/plyr.css'));
    // Versioned by filemtime: the server sends a 1-year Cache-Control on static files, so an
    // unversioned URL leaves visitors on a stale stylesheet after every recompile.
    wp_enqueue_style('theme-style', $template_dir . '/library/styles/main.min.css', [], tiagsspace_asset_ver('/library/styles/main.min.css'));

    // ----- jQuery -----
    // Use local jQuery to match existing theme expectations
    wp_deregister_script('jquery');
    wp_register_script('jquery', $template_dir . '/library/js/jquery/jquery.min.js', [], tiagsspace_asset_ver('/library/js/jquery/jquery.min.js'), false); // header
    wp_enqueue_script('jquery');

    // ----- JS -----
    // Modernizr (must be in header)
    wp_enqueue_script('modernizr', $template_dir . '/library/js/modernizr/modernizr.min.js', [], tiagsspace_asset_ver('/library/js/modernizr/modernizr.min.js'), false);

    // Picturefill (polyfill) for legacy browsers that need it
    wp_enqueue_script('picturefill', $template_dir . '/library/js/picturefill/picturefill.min.js', [], tiagsspace_asset_ver('/library/js/picturefill/picturefill.min.js'), true);
    // HTML5 shiv for <picture> element creation (before polyfill execution)
    wp_add_inline_script('picturefill', 'document.createElement("picture");', 'before');

        // Classie removed: no longer needed; use classList/jQuery

        // Header helpers to replace inline scripts
        wp_enqueue_script('header-helpers', $template_dir . '/library/js/header-helpers.js', array(), tiagsspace_asset_ver('/library/js/header-helpers.js'), true);
    // Plyr: registered only (see the CSS note above)
    wp_register_script('plyr', $template_dir . '/library/js/plyr/plyr.js', [], tiagsspace_asset_ver('/library/js/plyr/plyr.js'), true);
    // Listings load it up front: Infinite Scroll may bring the first teaser on a later page.
    if (is_home() || is_front_page() || is_archive() || is_search()) {
        wp_enqueue_script('plyr');
        wp_enqueue_style('plyr');
    }

    // Bootstrap
    wp_enqueue_script('bootstrap', $template_dir . '/library/js/bootstrap.min.js', ['jquery'], tiagsspace_asset_ver('/library/js/bootstrap.min.js'), true);

    // Theme's Masonry package + the theme's setup around it (tiagsspaceMasonry(): lays out at
    // once, exact columns, relayout on height changes). In the header so the inline init right
    // after each grid runs before the first paint. No imagesLoaded: every grid item reserves its
    // height, so Masonry does not wait for images (Infinite Scroll bundles its own copy).
    wp_enqueue_script('masonry-pkgd', $template_dir . '/library/js/masonry/masonry.pkgd.min.js', ['jquery'], tiagsspace_asset_ver('/library/js/masonry/masonry.pkgd.min.js'), false);
    wp_enqueue_script('tiagsspace-masonry', $template_dir . '/library/js/masonry-grid.js', ['jquery', 'masonry-pkgd'], tiagsspace_asset_ver('/library/js/masonry-grid.js'), false);

}

// Theme supports
add_action('after_setup_theme', function(){
    add_theme_support('title-tag');
    add_theme_support('editor-styles');
    add_editor_style('library/styles/editor-style.css');
});
add_action('wp_enqueue_scripts', 'tiagsspace_enqueue_assets');

// Preload the one font face every page paints above the fold (Lora 400 normal, latin
// subset) so it is fetched before the stylesheet is parsed; with font-display: swap this
// removes the fallback-serif flash on first visits. Other faces/subsets load on demand.
add_action('wp_head', function () {
    echo '<link rel="preload" href="' . esc_url(get_template_directory_uri() . '/library/fonts/lora/lora-latin-400-normal.woff2') . '" as="font" type="font/woff2" crossorigin>' . "\n";
}, 1);

// Image fade-in: printed inline at the top of <head> (no request) so its one load
// listener exists before the first <img> is parsed. See library/js/image-fade.js.
add_action('wp_head', function () {
    $file = get_template_directory() . '/library/js/image-fade.js';
    if (is_readable($file)) {
        echo "<script>\n" . file_get_contents($file) . "</script>\n";
    }
}, 1);

// Helper: render responsive image with full srcset so browser can pick optimal size
// Uses <img> with srcset/sizes instead of <picture> for better resolution selection
// $img_attrs: extra attributes for the <img>, e.g. loading / decoding / fetchpriority (escaped here).
/**
 * The srcset of an attachment, smallest first: thumbnail, small, medium, large, xlarge,
 * then the original. One list for the grid (tiagsspace_render_picture_from_attachment())
 * and the lightbox links (gallery-item.php), so both offer the same files.
 *
 * Each size only when its file exists: for a missing size WordPress returns the ORIGINAL
 * under the size's width, which would let the browser fetch the full upload for a
 * 1200-1920px slot. xlarge (1920w) stops retina screens from downloading originals for
 * slots up to 1920 device px.
 *
 * @return array { srcset: string (URLs escaped), smallest: string (escaped URL, '' if none) }
 */
function tiagsspace_attachment_srcset($attachment_id) {
    $srcset_parts = array();
    $smallest = '';

    $meta = wp_get_attachment_metadata($attachment_id);
    $all_sizes = array('thumbnail', 'small', 'medium', 'large', 'xlarge');
    foreach ($all_sizes as $size) {
        if ('xlarge' === $size && empty($meta['sizes']['xlarge'])) {
            continue;
        }
        $attrs = wp_get_attachment_image_src($attachment_id, $size);
        if ($attrs && !empty($attrs[0]) && !empty($attrs[1])) {
            $srcset_parts[] = esc_url($attrs[0]) . ' ' . intval($attrs[1]) . 'w';
            if (empty($smallest)) {
                $smallest = esc_url($attrs[0]);
            }
        }
    }

    // The original as the last option
    $full = wp_get_attachment_image_src($attachment_id, false);
    if ($full && !empty($full[0]) && !empty($full[1])) {
        $srcset_parts[] = esc_url($full[0]) . ' ' . intval($full[1]) . 'w';
        if (empty($smallest)) {
            $smallest = esc_url($full[0]);
        }
    }

    return array(
        'srcset'   => implode(', ', array_unique($srcset_parts)),
        'smallest' => $smallest,
    );
}

function tiagsspace_render_picture_from_attachment($attachment_id, $sizes_map, $fallback_sizes_attr, $img_class = '', $img_alt = '', $img_attrs = array()) {
    // Full srcset; the smallest size as src, so Firefox never falls back to the full-size file
    $set = tiagsspace_attachment_srcset($attachment_id);
    $srcset_attr  = $set['srcset'];
    $fallback_src = $set['smallest'];

    // Build alt attribute
    $alt = $img_alt ? esc_attr($img_alt) : esc_attr(get_post_meta($attachment_id, '_wp_attachment_image_alt', true));
    $class_attr = $img_class ? ' class="' . esc_attr($img_class) . '"' : '';
    
    // Return <img> with smallest size as src (fallback) and full srcset - browser will choose optimal image
    $extra_attr = '';
    foreach ((array) $img_attrs as $name => $value) {
        $extra_attr .= ' ' . preg_replace('/[^a-z-]/', '', strtolower($name)) . '="' . esc_attr($value) . '"';
    }

    return '<img src="' . $fallback_src . '" srcset="' . $srcset_attr . '" sizes="' . esc_attr($fallback_sizes_attr) . '"' . $class_attr . ' alt="' . $alt . '"' . $extra_attr . '>';
}


/************* THUMBNAIL SIZE OPTIONS *************/
add_theme_support( 'post-thumbnails' );
add_post_type_support( 'attachment', 'page-attributes' ); // exposes menu_order via REST API

// HD/6
add_image_size( 'thumbnail', 480, 960, false ); // update also on /wp-admin/options-media.php

// container on tablets
add_image_size( 'small', 720, 1440, false );

// container small desktops
add_image_size( 'medium', 940, 1880, false ); // update also on /wp-admin/options-media.php

// container large desktop size
add_image_size( 'large', 1200, 2400, false ); // update also on /wp-admin/options-media.php

// video poster / full-bleed (largest, no crop) — avoids shipping the full original as a poster
add_image_size( 'xlarge', 1920, 3840, false );

// Link previews (og:image) reuse these sizes: seo-and-feed.php picks the largest one under 280 KB
// so WhatsApp renders it. No dedicated share size.

// Disable Wordpress -scaled version created on 5.3 https://make.wordpress.org/core/2019/10/09/introducing-handling-of-big-images-in-wordpress-5-3/
add_filter( 'big_image_size_threshold', '__return_false' );



// Allow wordpress to upload 3D file formats as atthacmenets - Source Chat GTP
function custom_upload_mimes($existing_mimes) {
    // Add GLTF/GLB and OBJ to the list of allowed file types
    $existing_mimes['gltf'] = 'model/gltf';
    $existing_mimes['glb'] = 'model/gltf-binary';
    $existing_mimes['obj'] = 'application/octet-stream';
    return $existing_mimes;
}
add_filter('upload_mimes', 'custom_upload_mimes');

/************* SEARCH FORM LAYOUT *****************/

/****************** password protected post form *****/

add_filter( 'the_password_form', 'custom_password_form' );

function custom_password_form() {
	global $post;
	$label = 'pwbox-'.( empty( $post->ID ) ? rand() : $post->ID );
	$o = '<div class="clearfix"><form class="protected-post-form" action="' . get_option('siteurl') . '/wp-login.php?action=postpass" method="post">
	' . '<p>' . __( "This post is password protected. To view it please enter your password below:" ,'wpbootstrap') . '</p>' . '
	<label for="' . $label . '">' . __( "Password:" ,'wpbootstrap') . ' </label><div class="input-append"><input name="post_password" id="' . $label . '" type="password" size="20" /><input type="submit" name="Submit" class="btn btn-primary" value="' . esc_attr__( "Submit",'wpbootstrap' ) . '" /></div>
	</form></div>
	';
	return $o;
}


/************* YARPP Style Dequeue *************/

add_action('wp_print_styles','lm_dequeue_header_styles');
function lm_dequeue_header_styles()
{
  wp_dequeue_style('yarppWidgetCss');
}

add_action('get_footer','lm_dequeue_footer_styles');
function lm_dequeue_footer_styles()
{
  wp_dequeue_style('yarppRelatedCss');
}




/************* Favicon *************/
// Both icon sets are generated from an Apple emoji by bin/favicon-from-emoji.js
// (💿 for the site in favicon.ico/, 📿 for wp-admin in favicon.ico/adminarea/).
// Re-run the script to change an icon; never hand-edit the PNGs.

/**
 * URL of one icon file, with ?v=<filemtime> so browsers and Google drop a
 * cached icon after a regenerate.
 *
 * @param string $file   e.g. 'favicon-32x32.png'
 * @param string $subdir '' for the front end, '/adminarea' for wp-admin.
 */
function tiagsspace_favicon_url( $file, $subdir = '' ) {
   $rel = '/favicon.ico' . $subdir . '/' . $file;
   $ver = tiagsspace_asset_ver( $rel );
   return get_template_directory_uri() . $rel . ( $ver ? '?v=' . $ver : '' );
}

/**
 * Emit the <link>/<meta> tags for one icon set.
 *
 * @param string $subdir '' for the front end, '/adminarea' for wp-admin.
 */
function tiagsspace_favicon_links( $subdir = '' ) {
   $url = function ( $file ) use ( $subdir ) {
      return tiagsspace_favicon_url( $file, $subdir );
   };

   $tags = array();
   foreach ( array( 57, 60, 72, 76, 114, 120, 144, 152, 180 ) as $s ) {
      $tags[] = '<link rel="apple-touch-icon" sizes="' . $s . 'x' . $s . '" href="' . $url( "apple-icon-{$s}x{$s}.png" ) . '">';
   }
   $tags[] = '<link rel="icon" type="image/png" sizes="192x192" href="' . $url( 'android-icon-192x192.png' ) . '">';
   $tags[] = '<link rel="icon" type="image/png" sizes="96x96" href="' . $url( 'favicon-96x96.png' ) . '">';
   // 48px is the multiple Google's favicon crawler asks for.
   $tags[] = '<link rel="icon" type="image/png" sizes="48x48" href="' . $url( 'android-icon-48x48.png' ) . '">';
   $tags[] = '<link rel="icon" type="image/png" sizes="32x32" href="' . $url( 'favicon-32x32.png' ) . '">';
   $tags[] = '<link rel="icon" type="image/png" sizes="16x16" href="' . $url( 'favicon-16x16.png' ) . '">';
   $tags[] = '<link rel="icon" href="' . $url( 'favicon.ico' ) . '" sizes="any">';
   $tags[] = '<link rel="manifest" href="' . $url( 'manifest.json' ) . '">';
   $tags[] = '<meta name="msapplication-TileImage" content="' . $url( 'ms-icon-144x144.png' ) . '">';

   echo "\t" . implode( "\n\t", $tags ) . "\n";
}

function add_my_favicon() {
   tiagsspace_favicon_links();
}
function add_my_favicon_admin() {
   tiagsspace_favicon_links( '/adminarea' );
   echo "\t" . '<meta name="msapplication-TileColor" content="#3c00f5">' . "\n";
   echo "\t" . '<meta name="theme-color" content="#3c00f5">' . "\n";
}
add_action( 'wp_head', 'add_my_favicon' ); //front end
add_action( 'admin_head', 'add_my_favicon_admin' ); //admin end

/**
 * Root-path icon requests. Firefox iOS (and other clients) fetch /favicon.ico
 * and /apple-touch-icon.png at the domain root instead of reading the <link>
 * tags. With no Site Icon set in the Customizer, WordPress core answers
 * /favicon.ico with a redirect to its own W logo (do_favicon()), so Firefox
 * cached the WordPress logo. Point both at the theme's 💿 set instead.
 */
function tiagsspace_site_icon_fallback( $url, $size ) {
   // Not has_site_icon(): that calls get_site_icon_url() and would recurse into this filter.
   if ( (int) get_option( 'site_icon' ) > 0 ) {
      return $url;
   }
   return tiagsspace_favicon_url( $size <= 48 ? 'favicon.ico' : 'android-icon-192x192.png' );
}
add_filter( 'get_site_icon_url', 'tiagsspace_site_icon_fallback', 10, 2 );

function tiagsspace_root_touch_icon_redirect() {
   $path = wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH );
   $home = rtrim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
   if ( in_array( $path, array( $home . '/apple-touch-icon.png', $home . '/apple-touch-icon-precomposed.png' ), true ) ) {
      wp_redirect( tiagsspace_favicon_url( 'apple-icon-180x180.png' ), 301 );
      exit;
   }
}
add_action( 'init', 'tiagsspace_root_touch_icon_redirect' );



// List tables: the featured-image column (featured-image-column plugin) asks
// for a 50×50 file, which WordPress serves from a legacy 120×120 crop on old
// uploads. Serve the theme's uncropped `thumbnail` size (480×960) instead; the
// cell and image sizes live in library/styles/admin-media.css (§5).
add_filter( 'featured_image_post_thumbnail_size', 'tiagsspace_list_table_thumbnail_size' );
function tiagsspace_list_table_thumbnail_size( $size ) {
   return 'thumbnail';
}



// remove <p> from the archive description
function custom_archive_description($description) {

    $remove = array( '<p>', '</p>' );

    $description = str_replace( $remove, "", $description );

    return $description;
}
add_filter( 'get_the_archive_description', 'custom_archive_description' );

// remove "Archives:" from the archive title
function custom_archive_title($description) {

    $remove = array( 'Archives: ');

    $description = str_replace( $remove, "", $description );

    return $description;
}
add_filter( 'get_the_archive_title', 'custom_archive_title' );


/************* Misc Hooks *************/

// Change email content type: https://codex.wordpress.org/Plugin_API/Filter_Reference/wp_mail_content_type
add_filter( 'wp_mail_content_type', 'set_content_type' );
function set_content_type( $content_type ) {
    return 'text/html';
}


// INFINITE SCROLL -- https://infinite-scroll.com/ -- add class to next post link taf
add_filter('next_posts_link_attributes', 'posts_link_attributes');

function posts_link_attributes() {
    return 'class="pagination__next view-more-button"';
}

// The link to the previous page of an archive: a class of its own, so it gets
// the "previous" cursor (_component-cursors.scss), as .pagination__next gets "next".
add_filter( 'previous_posts_link_attributes', function () {
    return 'class="pagination__previous"';
} );

// No Picture-in-Picture on any video: Firefox's overlay button, Safari's and
// Chrome's control/menu entry and iOS's automatic PiP all honour the
// `disablepictureinpicture` attribute. The theme prints it on its own <video>
// tags (films, archive teasers, the Index preview); Videopack (gallery videos,
// [KGVID]) writes its own markup, so it is added here, plugin untouched.
// On `kgvid_shortcode`, the last step: Videopack runs wp_kses() over its code
// after `kgvid_single_video_code`, which would strip the attribute again.
add_filter( 'kgvid_shortcode', 'tiagsspace_videopack_disable_pip' );
function tiagsspace_videopack_disable_pip( $code ) {
    return preg_replace_callback( '/<video\b[^>]*>/i', function ( $m ) {
        if ( stripos( $m[0], 'disablepictureinpicture' ) !== false ) {
            return $m[0];
        }
        return preg_replace( '/^<video\b/i', '<video disablepictureinpicture', $m[0] );
    }, $code );
}


// Used for log grouping posts
// ID of the next post on index
function index_next_post_type($current_post_id) {

    $args = array(
        'posts_per_page' => 1,
        'post_type' => array( 'post', 'dusk', 'films', 'hyper', 'strings', 'log', 'cidade', 'campo'),
        'post_status' => array( 'publish' ),
    );
    $inner_query = new WP_Query( $args );


    // WP_Query is not Countable; use post_count for matched posts
    return (int) $inner_query->post_count;
}

// END -- don't add any space after php close ?>
