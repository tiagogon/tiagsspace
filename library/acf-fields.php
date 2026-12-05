<?php
/**
 * ACF Field Groups (registered via PHP)
 *
 * This file registers all ACF field groups in code instead of the database,
 * so they are version-controlled and deploy automatically with the theme.
 *
 * To add new field groups:
 * 1. Define them here using acf_add_local_field_group()
 * 2. Use unique keys prefixed with 'group_' (groups) and 'field_' (fields)
 * 3. Never change keys of existing fields — it breaks saved data
 *
 * Field groups:
 *  1. Attachment settings        — per-attachment gallery/display options
 *  2. Background & Around        — background image, hide nav, hide from archives
 * 2b. Set language               — en / pt / mixed, drives <html lang>, og:locale, %%label%%
 *  3. Gallery                    — gallery layout, ordering, animation, columns
 *  4. Index thumbnail options    — video/animated thumbnails, column size
 *  5. Taxonomy Options           — is_archived flag for log-branch
 * 5b. Place on the map           — lat / lng on places terms (the menu's Place map)
 *  6. Video Player Options       — self-host file, player config, caption colour/contrast (films/hyper)
 * 6b. Caption tracks            — WebVTT subtitles, on the .m3u8 attachment
 *  7. Video player per attachment — per-video player overrides
 *  8. Video player(s) per post   — per-post video player overrides
 *
 * @see https://www.advancedcustomfields.com/resources/register-fields-via-php/
 */

add_action( 'acf/include_fields', function() {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}

	// =========================================================================
	// 1. Attachment settings
	// =========================================================================
	acf_add_local_field_group( array(
		'key' => 'group_55d328d31d76a',
		'title' => 'Attachment settings',
		'fields' => array(
			array(
				'key' => 'field_5589d79cafa95',
				'label' => 'Remove from default gallery',
				'name' => 'remove_from_default_gallery',
				'type' => 'true_false',
			),
			array(
				'key' => 'field_5589dec273634',
				'label' => 'Diferent size on Gallery',
				'name' => 'diferent_size_on_gallery',
				'type' => 'select',
				'instructions' => 'Values also hardcoded on functions.php',
				'choices' => array(
					'0.25' => '4x',
					'0.3333333' => '3x',
					'0.5' => '2x',
					'0.75' => '1.5x',
					1 => 'same',
					2 => '1/2',
					3 => '1/3',
					4 => '1/4',
					'5: 1/5' => '5: 1/5',
				),
				'default_value' => 1,
				'allow_null' => 1,
			),
			array(
				'key' => 'field_5e2c521aa3db0',
				'label' => 'Margin',
				'name' => 'attachment_margin',
				'type' => 'range',
				'min' => -100,
			),
			array(
				'key' => 'field_5e2b8ddb5f771',
				'label' => 'Margin-left',
				'name' => 'attachment_margin_left',
				'type' => 'range',
				'min' => -100,
			),
			array(
				'key' => 'field_5e2b8dc05f76f',
				'label' => 'Margin-right',
				'name' => 'attachment_margin_right',
				'type' => 'range',
				'min' => -100,
			),
			array(
				'key' => 'field_5e2b8c1129125',
				'label' => 'Margin-top',
				'name' => 'attachment_margin_top',
				'type' => 'range',
				'min' => -100,
			),
			array(
				'key' => 'field_5e2b8dd15f770',
				'label' => 'Margin-bottom',
				'name' => 'attachment_margin_bottom',
				'type' => 'range',
				'min' => -100,
			),
			array(
				'key' => 'field_5f580d9a91b01',
				'label' => 'Z Index',
				'name' => 'attachment_z_index',
				'type' => 'range',
				'min' => -100,
			),
			array(
				'key' => 'field_57d5bbad206e7',
				'label' => 'Insert SRC of higher resolution',
				'name' => 'insert_src_of_higher_resolution',
				'type' => 'true_false',
				'instructions' => 'Use this for animated GIFs',
			),
			array(
				'key' => 'field_5a2dc2ca742ed',
				'label' => 'Skip random order',
				'name' => 'skip_random',
				'type' => 'true_false',
			),
		),
		'location' => array(
			array( array( 'param' => 'attachment', 'operator' => '==', 'value' => 'all' ) ),
		),
		'position' => 'acf_after_title',
		'active' => true,
	) );

	// =========================================================================
	// 2. Background & Around
	// =========================================================================
	acf_add_local_field_group( array(
		'key' => 'group_576838826520e',
		'title' => 'Background & Around',
		'fields' => array(
			array(
				'key' => 'field_6004a64a5142b',
				'label' => 'Background Image',
				'name' => 'background_image',
				'type' => 'image',
				'return_format' => 'array',
				'preview_size' => 'thumbnail',
			),
			array(
				'key' => 'field_6921f6b4a85a1',
				'label' => 'Hide Previouse, Next & Related Posts',
				'name' => 'disable_previouse_next_&_related_posts',
				'type' => 'true_false',
				'message' => 'Hide all to share films and content for external submissions',
			),
			array(
				'key' => 'field_6929d49564ca2',
				'label' => 'Hide post from main page archives and feed',
				'name' => 'hide_post_from_main_page_archives_and_feed',
				'type' => 'true_false',
			),
		),
		'location' => array(
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => '4k-lento' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'films' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'hyper' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'strings' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'dusk' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'post' ) ),
		),
		'active' => true,
	) );

	// =========================================================================
	// 2b. Set language — declares the language a set is written in (SEO)
	//     Read by seo-and-feed.php: <html lang>, og:locale, schema inLanguage,
	//     and the language of the %%label%% meta description.
	// =========================================================================
	acf_add_local_field_group( array(
		'key' => 'group_68cd7a1e3f0b2',
		'title' => 'Set language',
		'fields' => array(
			array(
				'key' => 'field_68cd7a1e3f0b3',
				'label' => 'Language of this set',
				'name' => 'set_language',
				'type' => 'select',
				'instructions' => 'English is the site default. "Portuguese" declares the page as pt-PT to browsers, search engines and share cards. "Mixed" keeps the default and leaves lang attributes on individual blocks to you.',
				'choices' => array(
					'en' => 'English',
					'pt' => 'Portuguese',
					'mixed' => 'Mixed',
				),
				'default_value' => 'en',
				'return_format' => 'value',
				'allow_null' => 0,
				'multiple' => 0,
				'ui' => 0,
			),
		),
		'location' => array(
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'post' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'page' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'dusk' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'hyper' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'strings' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'log' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'films' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'cidade' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'campo' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => '4k-lento' ) ),
		),
		'position' => 'side',
		'active' => true,
	) );

	// =========================================================================
	// 3. Gallery
	// =========================================================================
	acf_add_local_field_group( array(
		'key' => 'group_55d328d2d8225',
		'title' => 'Gallery',
		'fields' => array(

			// --- Gallery toggle ---
			array(
				'key' => 'field_544eab85fc4e1',
				'label' => 'Deactivate gallery',
				'name' => 'deactivate_gallery',
				'type' => 'true_false',
			),

			// --- Removed Images (repeater) ---
			array(
				'key' => 'field_5526e975589e8',
				'label' => 'Removed Images',
				'name' => 'removed_images',
				'type' => 'repeater',
				'conditional_logic' => array( array( array( 'field' => 'field_544eab85fc4e1', 'operator' => '!=', 'value' => '1' ) ) ),
				'layout' => 'table',
				'button_label' => 'Remove Image',
				'sub_fields' => array(
					array(
						'key' => 'field_5526e975589e9',
						'label' => 'Image Removed',
						'name' => 'image_removed',
						'type' => 'image',
						'preview_size' => 'thumbnail',
						'library' => 'uploadedTo',
						'return_format' => 'id',
						'parent_repeater' => 'field_5526e975589e8',
					),
				),
			),

			// --- Animation ---
			array(
				'key' => 'field_5aa46b0b71393',
				'label' => 'Animation',
				'name' => 'animation',
				'type' => 'radio',
				'conditional_logic' => array( array( array( 'field' => 'field_544eab85fc4e1', 'operator' => '!=', 'value' => '1' ) ) ),
				'wrapper' => array( 'width' => '33' ),
				'choices' => array(
					'none' => 'None',
					'swap-randomly-positions-constant-frequency' => 'Swap randomly positions on constant frequency',
				),
				'default_value' => 'none',
				'layout' => 'vertical',
			),
			array(
				'key' => 'field_5aa46d3eb1704',
				'label' => 'Animation BPM',
				'name' => 'animation_bpm',
				'type' => 'number',
				'conditional_logic' => array( array( array( 'field' => 'field_5aa46b0b71393', 'operator' => '==', 'value' => 'swap-randomly-positions-constant-frequency' ) ) ),
				'wrapper' => array( 'width' => '33' ),
				'default_value' => 135,
			),
			array(
				'key' => 'field_6396369f3ca45',
				'label' => 'Animation Number of Attachment Shown',
				'name' => 'animation_number_of_attachment_shown',
				'type' => 'number',
				'conditional_logic' => array( array( array( 'field' => 'field_5aa46b0b71393', 'operator' => '==', 'value' => 'swap-randomly-positions-constant-frequency' ) ) ),
				'wrapper' => array( 'width' => '33' ),
			),

			// --- Horizontal gallery ---
			array(
				'key' => 'field_57e18ba7f5f27',
				'label' => 'Horizontal Gallery',
				'name' => 'horizontal_gallery',
				'type' => 'true_false',
				'conditional_logic' => array( array( array( 'field' => 'field_544eab85fc4e1', 'operator' => '!=', 'value' => '1' ) ) ),
			),
			array(
				'key' => 'field_6481d1e5c4c43',
				'label' => 'Horizontal Gallery Style',
				'name' => 'horizontal_gallery_style',
				'type' => 'select',
				'conditional_logic' => array( array( array( 'field' => 'field_57e18ba7f5f27', 'operator' => '==', 'value' => '1' ) ) ),
				'choices' => array(
					'still' => 'still',
					'classic' => 'classic',
				),
				'default_value' => 'still',
			),
			array(
				'key' => 'field_6481ed7621099',
				'label' => 'Duration (+/-100ms)',
				'name' => 'still_duration',
				'type' => 'number',
				'conditional_logic' => array(
					array( array( 'field' => 'field_6481d1e5c4c43', 'operator' => '==', 'value' => 'still' ) ),
				),
				'min' => 400,
				'placeholder' => '1800 when empety - min should be 400',
			),

			// --- Alternative gallery ---
			array(
				'key' => 'field_544eabf7fc4e2',
				'label' => 'Alternative gallery',
				'name' => 'alternative_gallery',
				'type' => 'true_false',
				'instructions' => 'Set for an alternative way to display the images',
				'conditional_logic' => array( array(
					array( 'field' => 'field_544eab85fc4e1', 'operator' => '!=', 'value' => '1' ),
					array( 'field' => 'field_57e18ba7f5f27', 'operator' => '!=', 'value' => '1' ),
				) ),
			),
			array(
				'key' => 'field_546e7e6146bab',
				'label' => 'Container',
				'name' => 'container',
				'type' => 'radio',
				'instructions' => 'With space between images both options run the full width. Container only centres a gallery with no space.',
				'required' => 1,
				'conditional_logic' => array( array(
					array( 'field' => 'field_544eabf7fc4e2', 'operator' => '==', 'value' => '1' ),
					array( 'field' => 'field_544eab85fc4e1', 'operator' => '!=', 'value' => '1' ),
				) ),
				'choices' => array(
					'container' => 'Container',
					'container-fluid' => 'Full Width',
				),
				'default_value' => 'container',
				'layout' => 'horizontal',
			),
			array(
				'key' => 'field_65d0dd039eee6',
				'label' => 'Item Max heigh',
				'name' => 'item_max_heigh',
				'type' => 'select',
				'conditional_logic' => array( array(
					array( 'field' => 'field_544eabf7fc4e2', 'operator' => '==', 'value' => '1' ),
					array( 'field' => 'field_546e7e6146bab', 'operator' => '==', 'value' => 'container-fluid' ),
				) ),
				'choices' => array(
					'max-heigh-90vh-left' => 'Left',
					'max-heigh-90vh-right' => 'Right',
				),
				'default_value' => false,
				'allow_null' => 1,
			),
			array(
				'key' => 'field_5687f3d7ba1c4',
				'label' => 'Deactivat Masonry',
				'name' => 'deactivat_masonry',
				'type' => 'true_false',
				'conditional_logic' => array( array(
					array( 'field' => 'field_544eab85fc4e1', 'operator' => '!=', 'value' => '1' ),
					array( 'field' => 'field_544eabf7fc4e2', 'operator' => '==', 'value' => '1' ),
				) ),
			),
			array(
				// One control for the space between images. The retired "No space"
				// tick (meta `no_space`) is still read: see tiagsspace_gallery_gap_normalise()
				// and the two filters at the end of this file.
				'key' => 'field_558b40147ee22',
				'label' => 'Space between images',
				'name' => 'spacement',
				'type' => 'radio',
				'instructions' => 'Horizontal and vertical. None runs the images edge to edge.',
				'conditional_logic' => array( array(
					array( 'field' => 'field_544eabf7fc4e2', 'operator' => '==', 'value' => '1' ),
					array( 'field' => 'field_544eab85fc4e1', 'operator' => '!=', 'value' => '1' ),
					array( 'field' => 'field_57e18ba7f5f27', 'operator' => '!=', 'value' => '1' ),
				) ),
				'choices' => array(
					'default' => 'Theme default (16px, 12px on small screens)',
					'spacement-0' => 'None',
					'spacement-2' => '2px',
					'spacement-4' => '4px',
					'spacement-8' => '8px',
					'spacement-16' => '16px',
					'spacement-20' => '20px',
				),
				'default_value' => 'default',
				'layout' => 'horizontal',
			),
			array(
				'key' => 'field_547097ad6d13c',
				'label' => 'Link to a image Light Box',
				'name' => 'light_box',
				'type' => 'radio',
				'instructions' => 'Set none to remove link.',
				'required' => 1,
				'conditional_logic' => array( array(
					array( 'field' => 'field_544eabf7fc4e2', 'operator' => '==', 'value' => '1' ),
					array( 'field' => 'field_544eab85fc4e1', 'operator' => '!=', 'value' => '1' ),
				) ),
				'choices' => array(
					'none' => 'None',
					'magnific_popup' => 'Lightbox', // PhotoSwipe since Nov 2026; the stored value keeps its old name
					'intense-images' => 'Intense Images',
				),
				'default_value' => 'magnific_popup',
				'layout' => 'horizontal',
			),

			// --- Responsive columns ---
			array(
				'key' => 'field_547093d2c0863',
				'label' => 'Columns in phones',
				'name' => 'columns_xs',
				'type' => 'number',
				'instructions' => 'If not defined it will have be 1.',
				'conditional_logic' => array( array(
					array( 'field' => 'field_544eabf7fc4e2', 'operator' => '==', 'value' => '1' ),
					array( 'field' => 'field_544eab85fc4e1', 'operator' => '!=', 'value' => '1' ),
				) ),
			),
			array(
				'key' => 'field_5470942bc0867',
				'label' => 'Columns in tablets',
				'name' => 'columns_sm',
				'type' => 'number',
				'instructions' => 'If not defined it will be like in phones.',
				'conditional_logic' => array( array(
					array( 'field' => 'field_544eabf7fc4e2', 'operator' => '==', 'value' => '1' ),
					array( 'field' => 'field_544eab85fc4e1', 'operator' => '!=', 'value' => '1' ),
				) ),
			),
			array(
				'key' => 'field_54709429c0866',
				'label' => 'Columns in desktops',
				'name' => 'columns_md',
				'type' => 'number',
				'instructions' => 'If not defined it will be like in tablets.',
				'conditional_logic' => array( array(
					array( 'field' => 'field_544eabf7fc4e2', 'operator' => '==', 'value' => '1' ),
					array( 'field' => 'field_544eab85fc4e1', 'operator' => '!=', 'value' => '1' ),
				) ),
			),
			array(
				'key' => 'field_54709427c0865',
				'label' => 'Columns in large desktops',
				'name' => 'columns_lg',
				'type' => 'number',
				'instructions' => 'If not defined it will be like in normal desktops',
				'conditional_logic' => array( array(
					array( 'field' => 'field_544eabf7fc4e2', 'operator' => '==', 'value' => '1' ),
					array( 'field' => 'field_544eab85fc4e1', 'operator' => '!=', 'value' => '1' ),
				) ),
			),
		),
		'location' => array(
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'post' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'dusk' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'hyper' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'strings' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'log' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'films' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'cidade' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'campo' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => '4k-lento' ) ),
		),
		'instruction_placement' => 'label',
		'active' => true,
	) );

	// =========================================================================
	// 4. Index thumbnail options
	// =========================================================================
	acf_add_local_field_group( array(
		'key' => 'group_5a161dd5bb6a4',
		'title' => 'Index thumbnail options',
		'fields' => array(
			array(
				'key' => 'field_5a1765b2a6200',
				'label' => 'Video thumbnail',
				'name' => 'video_thumbnail',
				'type' => 'file',
				'return_format' => 'id',
				'instructions' => "Upload MP4 (H.264); .mov won't play in all browsers.",
			),
			array(
				'key' => 'field_5a161de1ff4c4',
				'label' => 'Animated thumbnail',
				'name' => 'animated_thumbnail',
				'type' => 'image',
				'return_format' => 'array',
				'preview_size' => 'thumbnail',
				'library' => 'uploadedTo',
				'mime_types' => '.gif',
			),
			array(
				'key' => 'field_5a161e35ff4c5',
				'label' => 'Column Size Increment',
				'name' => 'column_size_increment',
				'type' => 'number',
				'placeholder' => 'Random(-1.0,1)',
				'min' => -2,
				'max' => 2,
				'step' => 1,
			),
		),
		'location' => array(
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'post' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'films' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'hyper' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'strings' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'log' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'emulsion' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'dusk' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => '4k-lento' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'cidade' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'campo' ) ),
		),
		'position' => 'side',
		'active' => true,
	) );

	// =========================================================================
	// 5. Taxonomy Options (log-branch archived flag)
	// =========================================================================
	acf_add_local_field_group( array(
		'key' => 'group_648b215832720',
		'title' => 'Taxonomy Options',
		'fields' => array(
			array(
				'key' => 'field_648b215886690',
				'label' => 'Is archived',
				'name' => 'is_archived',
				'type' => 'true_false',
			),
		),
		'location' => array(
			array( array( 'param' => 'taxonomy', 'operator' => '==', 'value' => 'log-branch' ) ),
		),
		'active' => true,
	) );

	// =========================================================================
	// 5b. Place on the map (places terms): the place's confirmed spot, read through
	// tiagsspace_place_geo() (library/places/; the menu's Place map is the first
	// reader). A new place is looked up in the background and confirmed in the admin;
	// the 74 places of Nov 2026 come from `wp tiagsspace places import`. Saving the
	// place's edit page confirms what is in these fields (library/places/geo.php).
	// =========================================================================
	acf_add_local_field_group( array(
		'key' => 'group_675b0a1e4c201',
		'title' => 'Place on the map',
		'fields' => array(
			array(
				'key' => 'field_675b0a1e4c202',
				'label' => 'Latitude',
				'name' => 'lat',
				'type' => 'number',
				'instructions' => 'Decimal degrees, north positive (Berlin: 52.52). Empty: looked up in the background, and the suggestion waits for you below.',
				'min' => -90,
				'max' => 90,
				'step' => 'any',
				'wrapper' => array( 'width' => '50' ),
			),
			array(
				'key' => 'field_675b0a1e4c203',
				'label' => 'Longitude',
				'name' => 'lng',
				'type' => 'number',
				'instructions' => 'Decimal degrees, east positive (Berlin: 13.40).',
				'min' => -180,
				'max' => 180,
				'step' => 'any',
				'wrapper' => array( 'width' => '50' ),
			),
			array(
				'key' => 'field_675b0a1e4c204',
				'label' => 'Kind',
				'name' => 'geo_kind',
				'type' => 'select',
				'instructions' => 'No dot: the place stays off the map (not a place on the ground, or too vague). It is never looked up again.',
				'choices' => array(
					'point'   => 'Point (a town, a building)',
					'region'  => 'Region (a coast, an island, a province)',
					'country' => 'Country',
					'none'    => 'No dot',
				),
				'default_value' => 'point',
				'return_format' => 'value',
				'allow_null' => 0,
				'multiple' => 0,
				'ui' => 0,
			),
		),
		'location' => array(
			array( array( 'param' => 'taxonomy', 'operator' => '==', 'value' => 'places' ) ),
		),
		'active' => true,
	) );

	// =========================================================================
	// 6. Video Player Options (films & hyper)
	// =========================================================================
	acf_add_local_field_group( array(
		'key' => 'group_58247bb8c1dbd',
		'title' => 'Video Player Options',
		'fields' => array(
			array(
				'key' => 'field_687d30e9f178d',
				'label' => 'Self Host Film',
				'name' => 'self_host_film',
				'type' => 'file',
				'return_format' => 'id',
				'instructions' => "Select a video (MP4 / H.264 - .mov won't play in all browsers) for the progressive quality ladder, OR an HLS bundle (the .m3u8 attachment created when you upload a .hlspack.zip) for adaptive 4K streaming. The file type is the mode switch: .m3u8 = HLS, any other video = MP4.",
			),
			array(
				'key' => 'field_6318db3971842',
				'label' => 'Film Player Options',
				'name' => 'film_player_options',
				'type' => 'checkbox',
				'instructions' => "Per-film overrides for the video player.\n\n* Background will have the following effect: 1) All player toggles and elements will be turned off (including the play/pause button), 2) The video will automatically loop. 3) The video will be set to autoplay. 4) The video will be muted",
				'choices' => array(
					'loop' => 'Loop',
					'autoplay' => 'Autoplay',
					'muted' => 'Muted',
					'controls' => 'Display controls',
					'keyboard' => 'Keyboard',
				),
				'default_value' => array( 'autopause', 'dnt', 'controls', 'keyboard', 'playsinline' ),
				'layout' => 'vertical',
			),

			// --- Caption styling (read by template-parts/entry-video-player.php) ---
			// Applied to the Plyr overlay only: iPhone hands playback to Apple's
			// native player, which draws captions in the viewer's system style.
			array(
				'key' => 'field_68ce3b1a7d201',
				'label' => 'Caption colour',
				'name' => 'caption_color',
				'type' => 'select',
				'instructions' => 'Text colour of the captions. "Custom" reveals a colour picker.',
				'choices' => array(
					'white' => 'White',
					'yellow' => 'Yellow',
					'custom' => 'Custom…',
				),
				'default_value' => 'white',
				'return_format' => 'value',
				'allow_null' => 0,
				'multiple' => 0,
				'ui' => 0,
			),
			array(
				'key' => 'field_68ce3b1a7d203',
				'label' => 'Custom caption colour',
				'name' => 'caption_color_custom',
				'type' => 'color_picker',
				'default_value' => '#ffe100',
				'return_format' => 'string',
				'enable_opacity' => 0,
				'conditional_logic' => array( array( array(
					'field' => 'field_68ce3b1a7d201', 'operator' => '==', 'value' => 'custom' ) ) ),
			),
			array(
				'key' => 'field_68ce3b1a7d202',
				'label' => 'Caption contrast',
				'name' => 'caption_contrast',
				'type' => 'select',
				'instructions' => "Box: today's look, a translucent grey box behind each line. Shadow: no box, a soft dark shadow behind the text. iPhone uses Apple's player and its own system caption style.",
				'choices' => array(
					'box' => 'Translucent grey box',
					'shadow' => 'Soft text shadow, no box',
				),
				'default_value' => 'box',
				'return_format' => 'value',
				'allow_null' => 0,
				'multiple' => 0,
				'ui' => 0,
			),
		),
		'location' => array(
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'films' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'hyper' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'strings' ) ),
		),
		'active' => true,
	) );

	// =========================================================================
	// 6b. Caption tracks — on the .m3u8 ATTACHMENT, not the film post
	// =========================================================================
	// Captions belong to the video asset, and the HLS bundle they are generated
	// into lives at uploads/hls/<attachment-id>/ — so the attachment ID is the
	// natural key. ACF's attachment location rule compares the FULL mime type
	// whenever the rule value contains a slash (ACF_Location_Attachment::match),
	// so this targets .m3u8 exactly rather than the whole application/* bucket.
	// m3u8 is registered in upload_mimes by library/video/hls-import.php, which
	// is why it appears in ACF's dropdown at all.
	//
	// MP4 films are deliberately NOT covered: Videopack's captions panel is
	// mime-gated to video/*, so it already works there, and a second UI on the
	// same object with no defined precedence would only cause confusion.
	acf_add_local_field_group( array(
		'key' => 'group_69a2f1a4c0e11',
		'title' => 'Caption tracks',
		'fields' => array(
			array(
				'key' => 'field_69a2f1a4c0e15',
				'label' => 'Caption tracks',
				'name' => 'caption_tracks',
				'type' => 'repeater',
				'instructions' => "WebVTT (.vtt) subtitle tracks for this film.\n\nSaving regenerates the subtitle renditions inside the HLS bundle — that is what makes captions work in the iPhone's fullscreen player. No video is re-encoded.\n\nTick Default on the track that should be pre-selected; if none is ticked, the first row wins.",
				'layout' => 'table',
				'button_label' => 'Add caption track',
				'sub_fields' => array(
					array(
						'key' => 'field_69a2f1a4c0e19',
						'label' => 'File',
						'name' => 'caption_file',
						'type' => 'file',
						'return_format' => 'url',
						'required' => 1,
						'mime_types' => 'vtt',
						'instructions' => 'A .vtt file from the Media Library.',
					),
					array(
						'key' => 'field_69a2f1a4c0e1d',
						'label' => 'Language',
						'name' => 'caption_srclang',
						'type' => 'text',
						'required' => 1,
						'maxlength' => 5,
						'placeholder' => 'pt',
						'instructions' => 'Language code, e.g. pt or en.',
					),
					array(
						'key' => 'field_69a2f1a4c0e21',
						'label' => 'Label',
						'name' => 'caption_label',
						'type' => 'text',
						'placeholder' => 'Português',
						'instructions' => 'Shown in the player captions menu.',
					),
					array(
						'key' => 'field_69a2f1a4c0e25',
						'label' => 'Default',
						'name' => 'caption_default',
						'type' => 'true_false',
						'ui' => 1,
					),
				),
			),
		),
		'location' => array(
			array( array( 'param' => 'attachment', 'operator' => '==', 'value' => 'application/vnd.apple.mpegurl' ) ),
		),
		'active' => true,
	) );

	// =========================================================================
	// 7. Video player per attachment
	// =========================================================================
	acf_add_local_field_group( array(
		'key' => 'group_69696da459a63',
		'title' => 'How this video plays in a gallery',
		'fields' => array(
			array(
				'key' => 'field_6a3c1e0b7f001',
				'label' => 'How it plays',
				'name' => 'video_behaviour',
				'type' => 'select',
				'instructions' => 'Moving picture: silent, loops, plays by itself while on screen, nothing to click. Click to play: still until the visitor clicks; a click plays and pauses (with Loop and Mute ticked it also plays by itself while on screen). Old settings: the four ticks below. A video with sound never starts by itself.',
				'choices' => array(
					'default' => 'Same as the post',
					'ambient' => 'Moving picture (silent loop, plays by itself)',
					'player'  => 'Click to play',
					'custom'  => 'Old settings (advanced)',
				),
				'default_value' => 'default',
				'return_format' => 'value',
			),
			array(
				'key' => 'field_69696da4d1811',
				'wrapper' => array( 'class' => 'acf-hidden' ),   // old Video.js option: kept, no longer used
				'label' => 'Alternative video player',
				'name' => 'alternative_video_player_options',
				'type' => 'true_false',
				'instructions' => "Define different player options for all videos on the gallery, unless it's defined on the video attachment.",
				'message' => 'Define player options',
			),
			array(
				'key' => 'field_69696da4d1815',
				'label' => 'Click to play',
				'name' => 'video_controls',
				'type' => 'true_false',
				'message' => 'A click on the picture plays and pauses (off: nothing to click)',
				'conditional_logic' => array( array( array( 'field' => 'field_6a3c1e0b7f001', 'operator' => '==', 'value' => 'custom' ) ) ),
			),
			array(
				'key' => 'field_69696da4d1818',
				'label' => 'Silent',
				'name' => 'video_mute',
				'type' => 'true_false',
				'conditional_logic' => array( array( array( 'field' => 'field_6a3c1e0b7f001', 'operator' => '==', 'value' => 'player' ) ), array( array( 'field' => 'field_6a3c1e0b7f001', 'operator' => '==', 'value' => 'custom' ) ) ),
				'message' => 'Play without sound',
			),
			array(
				'key' => 'field_69696da4d181b',
				'label' => 'Loop',
				'name' => 'video_loop',
				'type' => 'true_false',
				'conditional_logic' => array( array( array( 'field' => 'field_6a3c1e0b7f001', 'operator' => '==', 'value' => 'player' ) ), array( array( 'field' => 'field_6a3c1e0b7f001', 'operator' => '==', 'value' => 'custom' ) ) ),
				'message' => 'Start again at the end',
			),
			array(
				'key' => 'field_69696da4d181e',
				'label' => 'Plays by itself',
				'name' => 'video_autoplay',
				'type' => 'true_false',
				'instructions' => 'Only when Silent is ticked: browsers never start a video with sound by themselves.',
				'conditional_logic' => array( array( array( 'field' => 'field_6a3c1e0b7f001', 'operator' => '==', 'value' => 'custom' ) ) ),
				'message' => 'Plays while on screen, pauses when scrolled away',
			),
			array(
				'key' => 'field_69696da4d1820',
				'label' => 'Pause other videos',
				'name' => 'video_pauseothervideos',
				'type' => 'true_false',
				'wrapper' => array( 'class' => 'acf-hidden' ),   // old Video.js option: kept, no longer used
				'message' => 'Pause other videos playing at the same time',
			),
			array(
				'key' => 'field_69696da4d1823',
				'label' => 'Preload',
				'name' => 'video_preload',
				'type' => 'radio',
				'wrapper' => array( 'class' => 'acf-hidden' ),   // old Video.js option: kept, no longer used
				'choices' => array(
					'metadata' => 'Load just the metadata',
					'auto' => 'Load around 1minute (does not work on mobile)',
				),
				'default_value' => 'metadata',
				'layout' => 'vertical',
			),
			array(
				'key' => 'field_69696da4d1826',
				'label' => 'Video Schema',
				'name' => 'video_schema',
				'type' => 'true_false',
				'instructions' => 'Add video schema for the first video on Twitter and Facebook.',
				'wrapper' => array( 'class' => 'acf-hidden' ),   // old Video.js option: kept, no longer used
			),
		),
		'location' => array(
			array( array( 'param' => 'attachment', 'operator' => '==', 'value' => 'video' ) ),
		),
		'active' => true,
	) );

	// =========================================================================
	// 8. Video player(s) per post
	// =========================================================================
	acf_add_local_field_group( array(
		'key' => 'group_59cf9e9e8f51f',
		'title' => 'Videos in this gallery',
		'fields' => array(
			array(
				'key' => 'field_6a3c1e0b7f002',
				'label' => 'How the videos play',
				'name' => 'post_video_behaviour',
				'type' => 'select',
				'instructions' => 'Moving picture: silent, loops, plays by itself while on screen, nothing to click. Click to play: still until the visitor clicks; a click plays and pauses (with Loop and Mute ticked it also plays by itself while on screen). Old settings: the four ticks below. A video with sound never starts by itself.',
				'choices' => array(
					'default' => 'Same as the site (Log and Blwww: moving picture; everything else: click to play)',
					'ambient' => 'Moving picture (silent loop, plays by itself)',
					'player'  => 'Click to play',
					'custom'  => 'Old settings (advanced)',
				),
				'default_value' => 'default',
				'return_format' => 'value',
			),
			array(
				'key' => 'field_59cf9efdaeb67',
				'wrapper' => array( 'class' => 'acf-hidden' ),   // old Video.js option: kept, no longer used
				'label' => 'Alternative video player(s)',
				'name' => 'alternative_video_player_options_on_post',
				'type' => 'true_false',
				'instructions' => "Define different player options for all videos on the gallery, unless it's defined on the video attachment.",
				'message' => 'Define player options',
			),
			array(
				'key' => 'field_61158e3eeaf05',
				'label' => 'Click to play',
				'name' => 'post_video_controls',
				'type' => 'true_false',
				'message' => 'A click on the picture plays and pauses (off: nothing to click)',
				'conditional_logic' => array( array( array( 'field' => 'field_6a3c1e0b7f002', 'operator' => '==', 'value' => 'custom' ) ) ),
			),
			array(
				'key' => 'field_59cfa9f1c71a2',
				'label' => 'Silent',
				'name' => 'post_video_mute',
				'type' => 'true_false',
				'conditional_logic' => array( array( array( 'field' => 'field_6a3c1e0b7f002', 'operator' => '==', 'value' => 'player' ) ), array( array( 'field' => 'field_6a3c1e0b7f002', 'operator' => '==', 'value' => 'custom' ) ) ),
				'message' => 'Play without sound',
			),
			array(
				'key' => 'field_59cfaa2ee2998',
				'label' => 'Loop',
				'name' => 'post_video_loop',
				'type' => 'true_false',
				'conditional_logic' => array( array( array( 'field' => 'field_6a3c1e0b7f002', 'operator' => '==', 'value' => 'player' ) ), array( array( 'field' => 'field_6a3c1e0b7f002', 'operator' => '==', 'value' => 'custom' ) ) ),
				'message' => 'Start again at the end',
			),
			array(
				'key' => 'field_59cfabb151f72',
				'label' => 'Plays by itself',
				'name' => 'post_video_autoplay',
				'type' => 'true_false',
				'instructions' => 'Only when Silent is ticked: browsers never start a video with sound by themselves.',
				'conditional_logic' => array( array( array( 'field' => 'field_6a3c1e0b7f002', 'operator' => '==', 'value' => 'custom' ) ) ),
				'message' => 'Plays while on screen, pauses when scrolled away',
			),
			array(
				'key' => 'field_59cfadc2bf6ee',
				'label' => 'Pause other videos',
				'name' => 'post_video_pauseothervideos',
				'type' => 'true_false',
				'wrapper' => array( 'class' => 'acf-hidden' ),   // old Video.js option: kept, no longer used
				'message' => 'Pause other videos playing at the same time',
			),
			array(
				'key' => 'field_59cfac1fa478b',
				'label' => 'Preload',
				'name' => 'post_video_preload',
				'type' => 'radio',
				'wrapper' => array( 'class' => 'acf-hidden' ),   // old Video.js option: kept, no longer used
				'choices' => array(
					'metadata' => 'Load just the metadata',
					'auto' => 'Load around 1minute (does not work on mobile)',
				),
				'default_value' => 'metadata',
				'layout' => 'vertical',
			),
			array(
				'key' => 'field_59f4b845db2c6',
				'label' => 'Video Schema',
				'name' => 'video_schema',
				'type' => 'true_false',
				'instructions' => 'Add video schema for the first video on Twitter and Facebook.',
				'wrapper' => array( 'class' => 'acf-hidden' ),   // old Video.js option: kept, no longer used
			),
		),
		'location' => array(
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'post' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'page' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'dusk' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'emulsion' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'log' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'hyper' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'strings' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'films' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'cidade' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'campo' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => '4k-lento' ) ),
		),
		'active' => true,
	) );

} );

// ------------------------------------------------------------
// "Space between images" (field `spacement`): legacy values
// ------------------------------------------------------------

/**
 * Show what is stored as one of the field's choices: the retired "No space"
 * tick as None, the old ': 40px (Theme Gallery)' label and an empty value as
 * Default. Nothing is written here; the post keeps its look until it is saved.
 */
add_filter( 'acf/load_value/key=field_558b40147ee22', function( $value, $post_id ) {
	$no_space = is_numeric( $post_id ) ? get_metadata( 'post', (int) $post_id, 'no_space', true ) : false;
	$gap      = tiagsspace_gallery_gap_normalise( $value, $no_space );
	return 'default' === $gap ? 'default' : 'spacement-' . $gap;
}, 10, 2 );

/**
 * On save the choice is the whole truth, so the retired tick is cleared on the
 * same object. update_metadata(), not update_post_meta(): the latter sends a
 * revision's meta to its parent, and a preview saves to the revision.
 */
add_filter( 'acf/update_value/key=field_558b40147ee22', function( $value, $post_id ) {
	if ( is_numeric( $post_id ) && metadata_exists( 'post', (int) $post_id, 'no_space' ) ) {
		update_metadata( 'post', (int) $post_id, 'no_space', '0' );
	}
	return $value;
}, 10, 2 );

// ------------------------------------------------------------
// Previews: never read fields from a revision that has none
// ------------------------------------------------------------

/**
 * On any preview URL (`?preview=true&p=<id>`) ACF reads every field from the
 * post's newest revision, autosaves included (acf_revisions::acf_validate_post_id(),
 * priority 10). The editor's own Preview button copies the fields into that
 * autosave first, but an autosave made in the background, or a preview link
 * opened from elsewhere (Queue Posts' `queue-preview`), leaves a revision with
 * no ACF values at all: every get_field() comes back empty and the post renders
 * with the theme defaults (Nov 2026: Hyper "Arena", Alternative gallery on,
 * shown as Hyper's four-column grid). When the revision ACF picked carries no
 * field reference (`_name` => `field_…`), read the post itself instead.
 */
add_filter( 'acf/validate_post_id', function( $post_id, $_post_id ) {
	static $cache = array();

	if ( ! is_numeric( $post_id ) || ! is_preview() ) {
		return $post_id;
	}
	$post_id = (int) $post_id;
	$parent  = wp_is_post_revision( $post_id );
	if ( ! $parent ) {
		return $post_id;
	}
	if ( ! isset( $cache[ $post_id ] ) ) {
		$has_fields = false;
		foreach ( get_post_meta( $post_id ) as $key => $values ) {
			if ( '_' === $key[0] && isset( $values[0] ) && 0 === strpos( $values[0], 'field_' ) ) {
				$has_fields = true;
				break;
			}
		}
		$cache[ $post_id ] = $has_fields ? $post_id : (int) $parent;
	}
	return $cache[ $post_id ];
}, 11, 2 );

// ------------------------------------------------------------
// Gallery videos: the preset select shows the old tick set as its preset
// ------------------------------------------------------------
// The selects `video_behaviour` (attachment) and `post_video_behaviour` (post) are new (Nov 2026);
// thousands of videos and posts were set with the old ticks and were never migrated. When the
// select was never saved, it shows what the old ticks mean (tiagsspace_gallery_video_legacy_choice()
// in library/media/behaviour.php), so opening and saving an editor changes nothing.
foreach ( array(
	'field_6a3c1e0b7f001' => array( 'alternative_video_player_options', '' ),
	'field_6a3c1e0b7f002' => array( 'alternative_video_player_options_on_post', 'post_' ),
) as $tiagsspace_field_key => $tiagsspace_legacy ) {
	add_filter( 'acf/load_value/key=' . $tiagsspace_field_key, function ( $value, $post_id, $field ) use ( $tiagsspace_legacy ) {
		// ACF has already put the field's default ('default') in $value when nothing is stored,
		// so ask the database whether the select was ever saved.
		if ( ! is_numeric( $post_id ) || metadata_exists( 'post', (int) $post_id, $field['name'] ) || ! function_exists( 'tiagsspace_gallery_video_legacy_choice' ) ) {
			return $value;
		}
		list( $gate, $p ) = $tiagsspace_legacy;
		return tiagsspace_gallery_video_legacy_choice(
			get_post_meta( $post_id, $gate, true ),
			array(
				'controls' => get_post_meta( $post_id, $p . 'video_controls', true ),
				'muted'    => get_post_meta( $post_id, $p . 'video_mute', true ),
				'loop'     => get_post_meta( $post_id, $p . 'video_loop', true ),
				'autoplay' => get_post_meta( $post_id, $p . 'video_autoplay', true ),
			)
		);
	}, 10, 3 );
}
