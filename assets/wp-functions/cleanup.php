<?php
// ==========================================
// Remove WordPress header and admin clutter
// ==========================================

// Remove default head links
remove_action( 'wp_head', 'feed_links_extra', 3 );
remove_action( 'wp_head', 'feed_links', 2 );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'index_rel_link' );
remove_action( 'wp_head', 'parent_post_rel_link', 10, 0 );
remove_action( 'wp_head', 'start_post_rel_link', 10, 0 );
remove_action( 'wp_head', 'adjacent_posts_rel_link', 10, 0 );
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'rel_canonical' );
remove_action( 'wp_head', 'wp_shortlink_wp_head', 10, 0 );
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'admin_print_styles', 'print_emoji_styles' );
remove_action( 'rest_api_init', 'wp_oembed_register_route' );
remove_filter( 'oembed_dataparse', 'wp_filter_oembed_result', 10 );
remove_action( 'wp_head', 'rest_output_link_wp_head', 10 );
remove_action( 'wp_head', 'wp_oembed_add_discovery_links', 10 );
remove_action( 'wp_head', 'wp_oembed_add_host_js' );

// Remove menu IDs for cleaner HTML
add_filter( 'nav_menu_item_id', fn() => '', 100 );

// Remove unwanted admin bar links
add_action( 'wp_before_admin_bar_render', function() {
	global $wp_admin_bar;
	foreach ( [
		'new-content', 'updates', 'comments', 'wporg', 'documentation',
		'support-forums', 'feedback', 'themes', 'customize', 'menus',
		'widgets', 'about'
	] as $id ) {
		$wp_admin_bar->remove_menu( $id );
	}
});

// Remove dashboard meta boxes
add_action( 'admin_init', function() {
	foreach ( [
		'dashboard_incoming_links' => 'normal',
		'dashboard_plugins'        => 'normal',
		'dashboard_primary'        => 'normal',
		'dashboard_secondary'      => 'normal',
		'dashboard_quick_press'    => 'side',
		'dashboard_recent_drafts'  => 'side',
		'dashboard_recent_comments'=> 'normal',
	] as $box => $context ) {
		remove_meta_box( $box, 'dashboard', $context );
	}
});

// Remove comments and posts menus
add_action( 'admin_menu', function() {
	remove_menu_page( 'edit-comments.php' );
	remove_menu_page( 'edit-posts.php' );
});

// Disable comments support
add_action( 'init', function() {
	remove_post_type_support( 'post', 'comments' );
	remove_post_type_support( 'page', 'comments' );
}, 100 );

// Disable help tabs
add_filter( 'contextual_help', function( $old_help, $screen_id, $screen ) {
	$screen->remove_help_tabs();
	return $old_help;
}, 10, 3 );

// Reorder admin menu
add_filter( 'custom_menu_order', fn() => true );
add_filter( 'menu_order', function( $menu_order ) {
	$new_positions = [
		'upload.php'               => 5,
		'profile.php'              => 25,
		'edit.php?post_type=page'  => 2,
	];

	$move_element = function( &$array, $a, $b ) {
		$out = array_splice( $array, $a, 1 );
		array_splice( $array, $b, 0, $out );
	};

	foreach ( $new_positions as $value => $new_index ) {
		if ( ( $current_index = array_search( $value, $menu_order, true ) ) !== false ) {
			$move_element( $menu_order, $current_index, $new_index );
		}
	}
	return $menu_order;
});

// Disable pingback
add_filter( 'xmlrpc_enabled', '__return_false' );

// Automatically disable comments and pings on all new posts
add_filter( 'wp_insert_post_data', function( $data, $postarr ) {
	if ( isset( $data['post_type'] ) && $data['post_type'] !== 'revision' ) {
		$data['comment_status'] = 'closed';
		$data['ping_status']    = 'closed';
	}
	return $data;
}, 10, 2 );

// Remove Gutenberg and block CSS
add_action( 'wp_enqueue_scripts', function() {
	wp_dequeue_style( 'wp-block-library' );
	wp_dequeue_style( 'wp-block-library-theme' );
	wp_dequeue_style( 'wc-block-style' );
	wp_dequeue_style( 'global-styles' );
}, 100 );

// Hide featured image box in admin for posts
add_action( 'admin_head', function() {
	global $post;
	if ( is_admin() && $post && $post->post_type === 'post' ) {
		echo '<style>#postimagediv {display:none !important;}</style>';
	}
});

// Remove tags support from posts
add_action( 'init', function() {
	unregister_taxonomy_for_object_type( 'post_tag', 'post' );
});

// Enable responsive embeds and clean HTML5 script/style
add_action( 'after_setup_theme', function() {
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'html5', [ 'script', 'style' ] );
});
