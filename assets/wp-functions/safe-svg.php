<?php
// Ensure this code runs only in a secure environment
if (! defined('ABSPATH')){
    exit;
}

// Allow SVG uploads in WordPress
function allow_svg_upload( $file_types ) {
  $file_types[ 'svg' ] = 'image/svg+xml';
  $file_types[ 'svgz' ] = 'image/svg+xml';
  return $file_types;
}
add_filter( 'upload_mimes', 'allow_svg_upload', 10, 1 );

// Correct the MIME type and extension for SVG uploads
function correct_svg_mime_type( $data, $file, $filename, $mimes ) {
  $filetype = wp_check_filetype( $filename, $mimes );

  if ( in_array( $filetype[ 'ext' ], [ 'svg', 'svgz' ] ) ) {
    $data[ 'type' ] = 'image/svg+xml';
    $data[ 'ext' ] = 'svg';
  }

  return $data;
}
add_filter( 'wp_check_filetype_and_ext', 'correct_svg_mime_type', 10, 4 );
// Sanitize SVG uploads
function sanitize_svg_upload( $file, $filename ) {
  $file_extension = pathinfo( $filename, PATHINFO_EXTENSION );

  if ( in_array( $file_extension, array( 'svg', 'svgz' ) ) ) {
    $file[ 'type' ] = 'image/svg+xml';
  }

  return $file;
}
add_filter( 'wp_check_filetype_and_ext', 'sanitize_svg_upload', 10, 4 );

// Display SVG thumbnails in the WordPress Media Library
function svg_media_thumbnails( $response, $attachment, $meta ) {
  if ( $response[ 'type' ] === 'image' && $response[ 'subtype' ] === 'svg+xml' && class_exists( 'SimpleXMLElement' ) ) {
    // SVG files don't have dimensions, so we set an arbitrary size for the thumbnail
    $svg_thumbnail_width = 200; // Change this to the desired width
    $svg_thumbnail_height = 200; // Change this to the desired height

    $response[ 'image' ] = array(
      'src' => $response[ 'url' ],
      'width' => $svg_thumbnail_width,
      'height' => $svg_thumbnail_height,
    );
    $response[ 'thumb' ] = array(
      'src' => $response[ 'url' ],
      'width' => $svg_thumbnail_width,
      'height' => $svg_thumbnail_height,
    );
  }

  return $response;
}
add_filter( 'wp_prepare_attachment_for_js', 'svg_media_thumbnails', 10, 3 );

// Sanitize SVG content
function sanitize_svg( $content ) {
  // Load the SVG content into a DOMDocument
  $dom = new DOMDocument();
  libxml_use_internal_errors( true );
  $dom->loadXML( $content );
  libxml_clear_errors();

  // Remove script elements
  $scripts = $dom->getElementsByTagName( 'script' );
  for ( $i = $scripts->length - 1; $i >= 0; $i-- ) {
    $scripts->item( $i )->parentNode->removeChild( $scripts->item( $i ) );
  }

  // Remove event attributes
  foreach ( $dom->getElementsByTagName( '*' ) as $element ) {
    for ( $i = $element->attributes->length - 1; $i >= 0; $i-- ) {
      $attr = $element->attributes->item( $i );
      if ( preg_match( '/on[a-z]+/', $attr->nodeName ) ) {
        $element->removeAttributeNode( $attr );
      }
    }
  }

  // Return the sanitized SVG content
  return $dom->saveXML( $dom->documentElement );
}

// Add the SVG MIME type to WordPress
function custom_mime_types( $mimes ) {
  $mimes[ 'svg' ] = 'image/svg+xml';
  return $mimes;
}
add_filter( 'mime_types', 'custom_mime_types' );
// end svg