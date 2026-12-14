<?php
/**
 * IonLightbox - accessible image and video lightbox (vanilla JS, no jQuery)
 * File: /inc/ion-lightbox/ion-lightbox.php
 * Version: 1.1
 * Date: 11/7/26
 *
 * On by default on every site. In the Classic Editor:
 *   Single image  Insert it with "Link To: Media File". It opens in the lightbox.
 *   Gallery       [gallery] links to the media file by default (no link attribute needed), and its
 *                 images open as one gallery with Previous / Next. link="none" keeps a gallery unlinked.
 *   Captions      The image caption or gallery caption shows under the image.
 *   Turn it off   Add class="no-lightbox" to the link (or to a wrapper) to open the file normally instead.
 *
 * Video, by hand in the Text tab:
 *   <a href="https://www.youtube.com/watch?v=ID" data-lightbox data-title="Video title">Watch the video</a>
 *   YouTube, Vimeo and .mp4 / .webm files work. data-track="captions.vtt" adds captions to a video file.
 *
 * ion-lightbox.js joins production.js and ion-lightbox.css joins production.css (inc/js-bundle).
 * Nothing is enqueued or printed separately.
 *
 * Options (optional), e.g. in functions.php:
 *   add_filter( 'ionic_lightbox_config', fn( $c ) => [ 'loop' => false ] + $c );
 *   Keys: loop (true), autoplay (false), labels (button and message text).
 *
 * 1.1: theme module (bundled); binds Classic Editor images and [gallery] links to media files; galleries link to the file by default.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Script and styles join the theme bundles.
add_filter( 'ionic_bundle_scripts', function ( $files ) {
	$files['lightbox'] = __DIR__ . '/ion-lightbox.js';
	return $files;
} );

add_filter( 'ionic_bundle_styles', function ( $files ) {
	$files['lightbox'] = __DIR__ . '/ion-lightbox.css';
	return $files;
} );

// Optional settings for the script. Nothing is printed unless a site sets some.
add_action( 'wp_enqueue_scripts', function (): void {
	$config = (array) apply_filters( 'ionic_lightbox_config', [] );
	if ( $config ) {
		wp_localize_script( ionic_bundle_handle( 'lightbox' ), 'IonLightboxConfig', $config );
	}
}, 20 );

// [gallery] links to the media file unless the shortcode says otherwise (link="none" or link="post").
add_filter( 'shortcode_atts_gallery', function ( $out, $pairs, $atts ) {
	if ( empty( $atts['link'] ) ) {
		$out['link'] = 'file';
	}
	return $out;
}, 10, 3 );
