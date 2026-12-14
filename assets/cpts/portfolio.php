<?php
// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the Portfolio Custom Post Type and its Category taxonomy.
 */
function register_portfolio_cpt() {

	// Portfolio CPT
	register_post_type( 'portfolio', array(
		'labels' => array(
			'name'               => __( 'Portfolio', 'ionicnet' ),
			'singular_name'      => __( 'Portfolio Item', 'ionicnet' ),
			'add_new_item'       => __( 'Add New Portfolio Item', 'ionicnet' ),
			'edit_item'          => __( 'Edit Portfolio Item', 'ionicnet' ),
			'new_item'           => __( 'New Portfolio Item', 'ionicnet' ),
		),
		'public'              => false,
		'show_ui'             => true,
		'show_in_menu'        => true,
		'exclude_from_search' => true,
		'publicly_queryable'  => false,
		'has_archive'         => false,
		'rewrite'             => false,
		'supports'            => array( 'title', 'editor', 'thumbnail' ),
		'menu_position'       => 20,
		'menu_icon'           => 'dashicons-portfolio',
		'show_in_rest'        => true, // Optional if using block editor
		'capability_type'     => 'post',
		'map_meta_cap'        => true,
	) );

	// Portfolio Category Taxonomy
	register_taxonomy( 'portfolio_category', 'portfolio', array(
		'labels' => array(
			'name'              => __( 'Categories', 'ionicnet' ),
			'singular_name'     => __( 'Category', 'ionicnet' ),
			'search_items'      => __( 'Search Categories', 'ionicnet' ),
			'all_items'         => __( 'All Categories', 'ionicnet' ),
			'edit_item'         => __( 'Edit Category', 'ionicnet' ),
			'update_item'       => __( 'Update Category', 'ionicnet' ),
			'add_new_item'      => __( 'Add New Category', 'ionicnet' ),
			'new_item_name'     => __( 'New Category Name', 'ionicnet' ),
			'menu_name'         => __( 'Categories', 'ionicnet' ),
		),
		'hierarchical'      => true,
		'show_ui'           => true,
		'show_admin_column' => true,
		'public'            => false,
		'rewrite'           => false,
		'show_in_rest'      => true, // optional
	) );
}
add_action( 'init', 'register_portfolio_cpt' );
