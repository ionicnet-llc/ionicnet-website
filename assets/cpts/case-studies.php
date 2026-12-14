<?php
// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register Custom Post Type: Case Studies
 */
function ionicnet_register_case_studies_cpt() {

	$labels = array(
		'name'                  => __( 'Case Studies', 'ionicnet' ),
		'singular_name'         => __( 'Case Study', 'ionicnet' ),
		'menu_name'             => __( 'Case Studies', 'ionicnet' ),
		'name_admin_bar'        => __( 'Case Study', 'ionicnet' ),
		'add_new'               => __( 'Add New', 'ionicnet' ),
		'add_new_item'          => __( 'Add New Case Study', 'ionicnet' ),
		'new_item'              => __( 'New Case Study', 'ionicnet' ),
		'edit_item'             => __( 'Edit Case Study', 'ionicnet' ),
		'view_item'             => __( 'View Case Study', 'ionicnet' ),
		'all_items'             => __( 'All Case Studies', 'ionicnet' ),
		'search_items'          => __( 'Search Case Studies', 'ionicnet' ),
		'parent_item_colon'     => __( 'Parent Case Studies:', 'ionicnet' ),
		'not_found'             => __( 'No case studies found.', 'ionicnet' ),
		'not_found_in_trash'    => __( 'No case studies found in Trash.', 'ionicnet' ),
	);

	$args = array(
		'labels'             => $labels,
		'public'             => true,
		'publicly_queryable' => true,
		'show_ui'            => true,
		'show_in_menu'       => true,
		'menu_icon'          => 'dashicons-portfolio',
		'query_var'          => true,
		'rewrite'            => array( 'slug' => 'case-studies' ),
		'capability_type'    => 'post',
		'map_meta_cap'       => true,
		'has_archive'        => false,
		'hierarchical'       => false,
		'menu_position'      => 20,
		'supports'           => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions' ),
		'show_in_rest'       => true, // Gutenberg + REST API
	);

	register_post_type( 'case_study', $args );
}
add_action( 'init', 'ionicnet_register_case_studies_cpt' );
