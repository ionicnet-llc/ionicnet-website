<?php
/**
 * IonicNet Fonts
 * File: /inc/fonts/fonts.php
 * Version: 1.0
 * Date: 12/14/26
 *
 * Self-hosted Kumbh Sans and Outfit (were Google Fonts). fonts.css joins production.css through inc/js-bundle, so it adds no
 * stylesheet request and no request to Google. The latin body font is preloaded so text gets its font sooner.
 */

defined( 'ABSPATH' ) || exit;

// fonts.css joins production.css right after styles.css.
add_filter( 'ionic_bundle_styles', function ( $files ) {
	return [ 'fonts' => __DIR__ . '/fonts.css' ] + $files;
} );

// Preload the font every page needs (latin Kumbh Sans), just before the stylesheet link.
add_action( 'ionic_bundle_before_css', function (): void {
	$file = __DIR__ . '/kumbh-sans/kumbh-sans-latin-wght-normal.woff2';
	if ( is_readable( $file ) ) {
		echo '<link rel="preload" href="' . esc_url( get_theme_file_uri( 'inc/fonts/kumbh-sans/kumbh-sans-latin-wght-normal.woff2' ) ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
	}
} );
