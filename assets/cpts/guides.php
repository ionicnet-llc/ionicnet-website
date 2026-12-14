<?php
// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register Custom Post Type: Guides
 */
function ionicnet_register_guide_cpt() {

	$labels = array(
		'name'                  => __( 'Guides', 'ionicnet' ),
		'singular_name'         => __( 'Guide', 'ionicnet' ),
		'menu_name'             => __( 'Guides', 'ionicnet' ),
		'name_admin_bar'        => __( 'Guide', 'ionicnet' ),
		'add_new'               => __( 'Add New', 'ionicnet' ),
		'add_new_item'          => __( 'Add New Guide', 'ionicnet' ),
		'new_item'              => __( 'New Guide', 'ionicnet' ),
		'edit_item'             => __( 'Edit Guide', 'ionicnet' ),
		'view_item'             => __( 'View Guide', 'ionicnet' ),
		'all_items'             => __( 'All Guides', 'ionicnet' ),
		'search_items'          => __( 'Search Guides', 'ionicnet' ),
		'not_found'             => __( 'No guides found.', 'ionicnet' ),
	);

	$args = array(
		'label'               => __( 'Guides', 'ionicnet' ),
		'labels'              => $labels,
		'public'              => true,
		'has_archive'         => true,
		'rewrite'             => array( 'slug' => 'guides' ),
		'show_in_rest'        => true,
		'menu_icon'           => 'dashicons-welcome-learn-more',
		'supports'            => array( 'title', 'editor', 'excerpt', 'thumbnail', 'custom-fields', 'revisions' ),
		'taxonomies'          => array( 'guide_topic' ),
		'menu_position'       => 21,
		'capability_type'     => 'post',
		'map_meta_cap'        => true,
	);

	register_post_type( 'guide', $args );
}
add_action( 'init', 'ionicnet_register_guide_cpt' );

/**
 * Register Custom Taxonomy: Guide Topics
 */
function ionicnet_register_guide_taxonomy() {

	$labels = array(
		'name'              => __( 'Guide Topics', 'ionicnet' ),
		'singular_name'     => __( 'Guide Topic', 'ionicnet' ),
		'search_items'      => __( 'Search Topics', 'ionicnet' ),
		'all_items'         => __( 'All Topics', 'ionicnet' ),
		'edit_item'         => __( 'Edit Topic', 'ionicnet' ),
		'update_item'       => __( 'Update Topic', 'ionicnet' ),
		'add_new_item'      => __( 'Add New Topic', 'ionicnet' ),
		'new_item_name'     => __( 'New Topic Name', 'ionicnet' ),
		'menu_name'         => __( 'Topics', 'ionicnet' ),
	);

	$args = array(
		'hierarchical'      => true,
		'labels'            => $labels,
		'show_ui'           => true,
		'show_in_rest'      => true,
		'show_admin_column' => true,
		'rewrite'           => array( 'slug' => 'guide-topic' ),
	);

	register_taxonomy( 'guide_topic', array( 'guide' ), $args );
}
add_action( 'init', 'ionicnet_register_guide_taxonomy' );
