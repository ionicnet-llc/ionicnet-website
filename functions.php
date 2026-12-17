<?php

require_once get_theme_file_path( 'assets/wp-functions/cleanup.php' );
require_once get_theme_file_path( 'assets/cpts/portfolio.php' );
require_once get_theme_file_path( 'assets/cpts/guides.php' );
require_once get_theme_file_path( 'inc/case-studies/case-studies.php' );
require_once get_theme_file_path( 'inc/js-bundle/js-bundle.php' );
require_once get_theme_file_path( 'inc/fonts/fonts.php' );
require_once get_theme_file_path( 'inc/icons/icons.php' ); // Font Awesome icons this website uses (local font)
require_once get_theme_file_path( 'inc/ion-lightbox/ion-lightbox.php' );
require_once get_theme_file_path( 'inc/site-fields/site-fields.php' ); // ACF fields of the page templates (local JSON)
require_once get_theme_file_path( 'inc/page-sections/page-sections.php' ); // Page Sections: buttons, boxes, columns, tabs, accordions, tables
require_once get_theme_file_path( 'inc/announcements/announcements.php' ); // Announcements bar at the top of the website
require_once get_theme_file_path( 'inc/ionic-seo/ionic-seo.php' );
require_once get_theme_file_path( 'inc/image-optimizer/image-optimizer.php' );

/* Favicon: ionicnet-icon.svg (browsers) and apple-touch-icon.png (phones). favicon.ico is copied to the website's root folder for anything that asks for /favicon.ico. */
add_action( 'login_head', 'ionicnet_favicon', 100 );
add_action( 'admin_head', 'ionicnet_favicon', 100 );
add_action( 'wp_head', 'ionicnet_favicon', 100 );
function ionicnet_favicon() {
	$file = get_theme_file_path( 'assets/images/ionicnet-icon.svg' );
	if ( ! file_exists( $file ) ) {
		return;
	}
	printf( '<link rel="icon" type="image/svg+xml" href="%s">' . "\n", esc_url( get_theme_file_uri( 'assets/images/ionicnet-icon.svg' ) . '?ver=' . filemtime( $file ) ) );
	printf( '<link rel="apple-touch-icon" href="%s">' . "\n", esc_url( get_theme_file_uri( 'assets/images/apple-touch-icon.png' ) ) );
}

add_theme_support( 'title-tag' );
add_theme_support( 'post-thumbnails' );

register_nav_menus( array(
	'navbar'  => __( 'Navbar 1', 'ionicnet' ),
	'navbar2' => __( 'Navbar 2', 'ionicnet' ),
	'navbar3' => __( 'Navbar 3', 'ionicnet' ),
) );

/**
 * TinyMCE: strip pasted HTML down to basic tags (tables kept), and drop pasted class/id attributes.
 */
function configure_tinymce( $in ) {
	$in['paste_preprocess'] = "function(plugin, args){
    var whitelist = 'p,a,strong,em,ul,li,ol,br,hr';
    var stripped = jQuery('<div>' + args.content + '</div>');
    var els = stripped.find('*').not(whitelist);
    for (var i = els.length - 1; i >= 0; i--) {
      var e = els[i];
      var tag = e.tagName.toLowerCase();
      if (tag !== 'table' && tag !== 'tr' && tag !== 'td' && tag !== 'th' && tag !== 'tbody' && tag !== 'thead' && tag !== 'tfoot') {
        jQuery(e).replaceWith(e.innerHTML);
      }
    }
    stripped.find('*').removeAttr('id').removeAttr('class').removeAttr('dir').removeAttr('data-saferedirecturl').removeAttr('role').removeAttr('data-sheets-value').removeAttr('data-sheets-hyperlink').removeAttr('data-sheets-hyperlinkruns');
    args.content = stripped.html();
  }";
	return $in;
}
add_filter( 'tiny_mce_before_init', 'configure_tinymce' );

/* TinyMCE: turn <b> into <strong> and <i> into <em>. */
function custom_content_modifications_tinymce( $init ) {
	$init['setup'] = "function(editor){
        editor.on('BeforeSetContent', function(event){
            event.content = event.content.replace(/<b>(.*?)<\/b>/gi, '<strong>$1</strong>');
            event.content = event.content.replace(/<i>(.*?)<\/i>/gi, '<em>$1</em>');
        });
    }";
	$init['valid_elements'] = '*[*]';
	return $init;
}
add_filter( 'tiny_mce_before_init', 'custom_content_modifications_tinymce' );

/* Reset meta box positions for user 1, so the edit screens keep the order fields were built in. */
function prefix_reset_metabox_positions() {
	delete_user_meta( 1, 'meta-box-order_post' );
	delete_user_meta( 1, 'meta-box-order_page' );
	delete_user_meta( 1, 'meta-box-order_custom_post_type' );
}
add_action( 'admin_init', 'prefix_reset_metabox_positions' );

/* Encode email addresses in ACF fields (Email Address Encoder plugin). */
if ( function_exists( 'eae_encode_emails' ) ) {
	add_filter( 'acf/load_value', 'eae_encode_emails' );
}

/**
 * Main menu walker: disclosure buttons for submenus (no ARIA menu roles, which are meant for app menus).
 */
class Custom_Aria_Walker extends Walker_Nav_Menu {

	public function start_lvl( &$output, $depth = 0, $args = null ) {
		$indent  = str_repeat( "\t", $depth );
		$output .= "\n$indent<ul class=\"submenu\">\n";
	}

	public function end_lvl( &$output, $depth = 0, $args = null ) {
		$indent  = str_repeat( "\t", $depth );
		$output .= "$indent</ul>\n";
	}

	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
		$classes      = (array) $item->classes;
		$has_children = in_array( 'menu-item-has-children', $classes, true );
		$is_current   = in_array( 'current-menu-item', $classes, true );
		$is_active    = $is_current || in_array( 'current-menu-ancestor', $classes, true ) || in_array( 'current_page_parent', $classes, true );
		$indent       = str_repeat( "\t", $depth );
		$title        = apply_filters( 'the_title', $item->title, $item->ID );

		$output .= $indent . '<li class="' . ( $is_active ? 'menu-item is-active' : 'menu-item' ) . '">' . "\n";
		if ( $has_children ) {
			$output .= '<div>';
		}

		$output .= '<a href="' . esc_url( $item->url ?: '#' ) . '" class="' . ( $is_active ? 'menu-link is-active' : 'menu-link' ) . '"' . ( $is_current ? ' aria-current="page"' : '' ) . '>' . esc_html( $title ) . '</a>';

		if ( $has_children ) {
			$output .= '<button type="button" class="menu-trigger" aria-expanded="false">';
			$output .= '<span class="ion-sr-only">' . esc_html( sprintf( __( '%s submenu', 'ionicnet' ), wp_strip_all_tags( $title ) ) ) . '</span>';
			$output .= '<i class="arrow" aria-hidden="true"></i>';
			$output .= '</button>';
			$output .= '</div>';
		}
	}

	public function end_el( &$output, $item, $depth = 0, $args = null ) {
		$output .= "</li>\n";
	}
}

/* Remove automatic "sizes" CSS on images. */
add_filter( 'wp_img_tag_add_auto_sizes', '__return_false' );
