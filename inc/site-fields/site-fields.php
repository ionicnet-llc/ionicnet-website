<?php
/**
 * Site Fields
 * File: /inc/site-fields/site-fields.php
 * Version: 1.1 (12/17/26): the services boxes are edited on the home page (were on the Solutions page)
 *
 * The ACF field groups the page templates use, as local JSON in this folder. They keep the group and field keys of the
 * groups made in ACF > Field Groups, so everything already saved stays, and the copy here wins over the database copy.
 *
 *   home-hero.json            Home: Hero Image                        group_680167e238d27
 *   home-logos-intro.json     Home: Client Logos, Title and Text      group_663a38d7f08fe  (was Customer Logos)
 *   home-logos.json           Home: Client Logos                      group_69eb7debac417  (was Home Case Studies)
 *   home-services-intro.json  Home: Services, Title and Text          group_68001a11f13e5  (was Home Services Section)
 *   home-services.json        Home: Services, Boxes                   group_6813862c85aff  (was Services Section, on Solutions)
 *   about.json                About: the two biographies              group_682d1926ec231
 *   contact-sidebar.json      Contact Sidebar                         group_68002264c0439
 *   other-projects.json       Other Projects: Info Boxes              group_68029067aeef4
 *   portfolio.json            Portfolio                               group_5bb14b329d9c8
 *
 * Fields no template used were left out: logos2 (home), the first services repeater (home, always empty),
 * services_section_title and services_intro (Solutions), case_study and wcag_pass (Portfolio). Groups not brought over, for the same
 * reason: Alerts, Essential reads, Stats, Mission, Why Us. Their saved content stays in the database.
 *
 * Case Studies (inc/case-studies) and Page Sections (inc/page-sections) load their own groups.
 * functions.php: require_once get_theme_file_path( 'inc/site-fields/site-fields.php' );
 */

defined( 'ABSPATH' ) || exit;

add_action( 'acf/include_fields', function (): void {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}
	$files = [ 'home-hero', 'home-logos-intro', 'home-logos', 'home-services-intro', 'home-services', 'about', 'contact-sidebar', 'other-projects', 'portfolio' ];
	foreach ( $files as $name ) {
		$file = __DIR__ . '/' . $name . '.json';
		if ( ! is_readable( $file ) ) {
			continue;
		}
		$group = json_decode( (string) file_get_contents( $file ), true );
		if ( is_array( $group ) && ! empty( $group['key'] ) ) {
			acf_add_local_field_group( $group );
		}
	}
} );

/**
 * One time (12/17/26): copy the services boxes saved on the Solutions page (986) to the home page.
 * Skipped when the home page already has boxes. The Solutions copy stays in the database, unused once that page has
 * Page Sections. Remove this block after it has run.
 */
add_action( 'init', function (): void {
	if ( get_option( 'ionicnet_services_moved' ) ) {
		return;
	}
	$home = (int) get_option( 'page_on_front' );
	$from = 986;
	if ( ! $home || ! get_post_meta( $from, 'services', true ) ) {
		return;
	}
	if ( ! get_post_meta( $home, 'services', true ) ) {
		foreach ( get_post_meta( $from ) as $key => $values ) {
			if ( preg_match( '/^_?services(_\d+_\w+)?$/', $key ) ) {
				update_post_meta( $home, $key, wp_slash( maybe_unserialize( $values[0] ) ) );
			}
		}
	}
	update_option( 'ionicnet_services_moved', 1, true );
	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		wp_cache_clear_cache(); // WP Super Cache
	}
} );
