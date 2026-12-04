<!doctype html>
<html <?php language_attributes(); ?> class="no-js">

	<head>
		<?php // ----- META ----- ?>
		<meta charset="utf-8">
		<meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1">
		<?php /* Title handled by add_theme_support('title-tag') */ ?>
		<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">


		<?php wp_head(); ?>
					


	</head>

	<body <?php body_class();?> >

		<?php if (function_exists('wp_body_open')) { wp_body_open(); } ?>

		<header id="site-header" class="header-front-page container-fluid" role="banner">

			<div class="row">

				<div class="topbar-left col-32">

					<?php
					// An illustration before the site's name (library/menu/config.php 'marks' 'name')
					echo tiagsspace_menu_name_mark(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in tiagsspace_menu_mark()
					get_template_part( 'template-parts/header', 'title' );
					?>

				</div>

				<?php if ( ! empty( tiagsspace_menu_config()['folder'] ) ) : ?>
				<div id="topbar" class="col-16 ml-auto">
						<?php
						// The menu icon: the folder, 📁 (📂 while the menu is open), or the drawn folder
						// (library/menu/icons.php, tiagsspace_menu_config() 'icons'). A link to the Index page,
						// which library/js/menu/menu.js turns into the menu's button (.is-open while open;
						// styles in _region-header-nav.scss).
						?>
						<a class="menu-toggle" href="<?php echo esc_url( tiagsspace_menu_index_url() ); ?>">
							<?php tiagsspace_menu_folder_render(); ?>
							<span class="sr-only"><?php echo esc_html( tiagsspace_menu_words()['menu'] ); ?></span>
						</a>
						<?php tiagsspace_menu_ways_render( 'left' ); // Series, Time, Place, Medium: an icon each, slid out from behind the folder ?>
				</div>
				<?php endif; // without the folder (config.php 'folder'), the plus at the right is the only way in ?>

				<div id="topbar-right">
						<?php
						tiagsspace_menu_lines_render(); // the plus (or lines) that turns into a cross while the menu is open
						tiagsspace_menu_ways_render( 'right' ); // the tabs of config.php 'right' (all six without the folder): slid out from behind it
						?>
				</div>

			</div> <!-- row -->

		</header> <!-- end header -->

		<?php get_template_part( 'template-parts/header', 'menu' ); ?>


		<?php get_template_part( 'template-parts/header', 'lower' ); ?>
