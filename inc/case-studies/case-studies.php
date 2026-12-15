<?php
/**
 * Case Studies
 * File: /inc/case-studies/case-studies.php
 * Version: 2.2
 * Date: 12/15/26
 *
 * Custom post type for before / after case studies: archive-case_study.php lists them as cards at /case-studies/,
 * single-case_study.php shows each one.
 *   - Fields: local JSON next to this file (group_ionicnet_case_study.json), in the order they are entered.
 *   - Featured image: the ACF image field _thumbnail_id (exact size), so the core Featured Image box is hidden.
 *   - Uploads from a case study go to wp-content/uploads/case-studies/, so they can be moved as one folder.
 *   - case-studies.css joins production.css (inc/js-bundle). Nothing is enqueued separately.
 *   - Case Studies > Import (case-studies-import.php) creates a case study from a package in import/<name>/.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- Post type ---------- */

function ionicnet_register_case_studies_cpt() {
	$labels = array(
		'name'               => __( 'Case Studies', 'ionicnet' ),
		'singular_name'      => __( 'Case Study', 'ionicnet' ),
		'menu_name'          => __( 'Case Studies', 'ionicnet' ),
		'name_admin_bar'     => __( 'Case Study', 'ionicnet' ),
		'add_new'            => __( 'Add New', 'ionicnet' ),
		'add_new_item'       => __( 'Add New Case Study', 'ionicnet' ),
		'new_item'           => __( 'New Case Study', 'ionicnet' ),
		'edit_item'          => __( 'Edit Case Study', 'ionicnet' ),
		'view_item'          => __( 'View Case Study', 'ionicnet' ),
		'all_items'          => __( 'All Case Studies', 'ionicnet' ),
		'search_items'       => __( 'Search Case Studies', 'ionicnet' ),
		'not_found'          => __( 'No case studies found.', 'ionicnet' ),
		'not_found_in_trash' => __( 'No case studies found in Trash.', 'ionicnet' ),
	);

	register_post_type( 'case_study', array(
		'labels'          => $labels,
		'public'          => true,
		'show_in_menu'    => true,
		'menu_icon'       => 'dashicons-portfolio',
		'rewrite'         => array( 'slug' => 'case-studies' ),
		'capability_type' => 'post',
		'map_meta_cap'    => true,
		'has_archive'     => true,
		'menu_position'   => 20,
		'supports'        => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions' ),
		'show_in_rest'    => true,
	) );
}
add_action( 'init', 'ionicnet_register_case_studies_cpt' );

/* The archive needs new rewrite rules: refresh them when the theme is switched on. */
add_action( 'after_switch_theme', function () {
	ionicnet_register_case_studies_cpt();
	flush_rewrite_rules();
} );

/* Archive: newest first, all on one page up to 24. */
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() && $q->is_main_query() && $q->is_post_type_archive( 'case_study' ) ) {
		$q->set( 'posts_per_page', 24 );
	}
} );

if ( is_admin() ) {
	require_once __DIR__ . '/case-studies-import.php';
}

/* The featured image is the ACF field _thumbnail_id (exact size), so hide the core box. */
add_action( 'add_meta_boxes_case_study', function () {
	remove_meta_box( 'postimagediv', 'case_study', 'side' );
} );

/* ---------- ACF: local JSON kept with this module ---------- */

add_filter( 'acf/settings/load_json', function ( $paths ) {
	$paths[] = __DIR__;
	return $paths;
} );

add_filter( 'acf/settings/save_json/key=group_ionicnet_case_study', fn() => __DIR__ );

/* ---------- Uploads: their own folder ---------- */

add_filter( 'upload_dir', function ( $dirs ) {
	$post_id = isset( $_REQUEST['post_id'] ) ? absint( $_REQUEST['post_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- only reads the post type
	if ( $post_id && 'case_study' === get_post_type( $post_id ) ) {
		$dirs['subdir'] = '/case-studies';
		$dirs['path']   = $dirs['basedir'] . '/case-studies';
		$dirs['url']    = $dirs['baseurl'] . '/case-studies';
	}
	return $dirs;
} );

/* Case-study images are capped at 1290 px wide only, so full-page screenshots keep their full height (inc/image-optimizer). */
add_filter( 'ionic_img_fit_width', function ( $fit, $path ) {
	return $fit || str_contains( wp_normalize_path( (string) $path ), '/uploads/case-studies/' );
}, 10, 2 );

/* ---------- Styles join production.css ---------- */

add_filter( 'ionic_bundle_styles', function ( $files ) {
	$files['case-studies'] = __DIR__ . '/case-studies.css';
	return $files;
} );

/* ---------- Helpers for the template ---------- */

/** Image tag for an ACF image array (or ID), with width/height and lazy loading. Empty when there is no image. */
function ionicnet_case_study_img( $image, string $class = '' ): string {
	$id = is_array( $image ) ? (int) ( $image['ID'] ?? 0 ) : (int) $image;
	if ( ! $id ) {
		return '';
	}
	return wp_get_attachment_image( $id, 'full', false, array( 'class' => $class, 'loading' => 'lazy', 'decoding' => 'async' ) );
}

/** Width and height of an ACF image array (or ID); [0, 0] when unknown. */
function ionicnet_case_study_size( $image ): array {
	$id   = is_array( $image ) ? (int) ( $image['ID'] ?? 0 ) : (int) $image;
	$meta = $id ? wp_get_attachment_metadata( $id ) : false;
	return array( (int) ( $meta['width'] ?? 0 ), (int) ( $meta['height'] ?? 0 ) );
}

/** True for a screenshot more than 1.3 times as tall as it is wide (a full page). */
function ionicnet_case_study_is_tall( $image ): bool {
	[ $w, $h ] = ionicnet_case_study_size( $image );
	return $w && $h > $w * 1.3;
}

/**
 * The same image, linked to the full file so it opens in IonLightbox. Tall screenshots show their top part with "View the full page".
 * $match: the other side's image. When this side is tall and the other is not, the top part is cut to the other image's
 * proportions, so the Before and After screenshots line up.
 */
function ionicnet_case_study_zoom( $image, string $group, string $class = '', $match = 0 ): string {
	$img = ionicnet_case_study_img( $image, $class );
	if ( '' === $img ) {
		return '';
	}
	$id    = is_array( $image ) ? (int) $image['ID'] : (int) $image;
	$tall  = ionicnet_case_study_is_tall( $image );
	$style = '';
	if ( $tall && $match && ! ionicnet_case_study_is_tall( $match ) ) {
		[ $mw, $mh ] = ionicnet_case_study_size( $match );
		if ( $mw && $mh ) {
			$style = ' style="--cs-ratio:' . $mw . '/' . $mh . '"';
		}
	}
	$text = $tall ? '<span class="cs-shot-more">' . esc_html__( 'View the full page', 'ionicnet' ) . '</span>' : '<span class="ion-sr-only"> (' . esc_html__( 'opens a larger view', 'ionicnet' ) . ')</span>';
	return '<a href="' . esc_url( (string) wp_get_attachment_url( $id ) ) . '" data-lightbox="' . esc_attr( $group ) . '" class="cs-shot-link' . ( $tall ? ' is-tall' : '' ) . '"' . $style . '>' . $img . $text . '</a>';
}
