<?php
/**
 * Icons, hosted with the theme
 * File: /inc/icons/icons.php
 * Version: 1.0 (12/17/26)
 *
 * Only the Font Awesome icons this website uses, in one small local font (ionicnet-icons.woff2), instead of the full
 * Font Awesome from fa672.pages.dev. The markup stays the same: <i class="fa-solid fa-bars" aria-hidden="true"></i>.
 *
 *   Solid:  circle, bars, arrow-up-right-from-square, file-lines, universal-access, user-check, book-open, pen-ruler,
 *           bullhorn, file-pdf, pen-fancy, scale-balanced, check, x
 *   Brands: facebook-square, instagram, linkedin-in, wordpress
 *
 * Any other icon shows nothing until it is added to the font and to icons.css. Each icon has one style: fa-thin,
 * fa-light and fa-regular show the same solid icon.
 * From Font Awesome Free 6.7.2 (the Pro fonts can't be kept in a public repository).
 *
 * icons.css is joined into production.css by inc/js-bundle.
 * functions.php: require_once get_theme_file_path( 'inc/icons/icons.php' );
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'ionic_bundle_styles', function ( $files ) {
	$files['icons'] = __DIR__ . '/icons.css';
	return $files;
} );

// Every page shows icons in the header, so the font is requested before the stylesheet.
add_action( 'ionic_bundle_before_css', function (): void {
	echo '<link rel="preload" href="' . esc_url( get_theme_file_uri( 'inc/icons/ionicnet-icons.woff2' ) ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
} );
