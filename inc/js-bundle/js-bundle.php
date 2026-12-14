<?php
/**
 * IonicNet JS + CSS Bundle
 * File: /inc/js-bundle/js-bundle.php
 * Version: 1.1
 * Date: 11/5/26
 *
 * Joins the theme's scripts into assets/js/production.js and the module stylesheets plus site.css into
 * assets/css/production.css, and loads only those files.
 *
 * Scripts
 *   assets/js/main.js         Your own site scripts. Edit this one by hand.
 *   module scripts            Each module adds its file with the 'ionic_bundle_scripts' filter.
 *   assets/js/production.js   Built automatically. Never edit it.
 *
 * Styles (header.php loads only production.css)
 *   assets/css/styles.css     The IonicNet framework. Always joined FIRST (its @import lines must stay at the top).
 *   module stylesheets        Each module adds its file with the 'ionic_bundle_styles' filter, e.g.
 *                             inc/mega-nav/mega-nav.css. They keep the module's styles with the module, so the
 *                             folder can be copied to another site with its CSS.
 *   assets/css/site.css       Your site styles. Always joined LAST, so its rules win over the modules'.
 *   assets/css/production.css Built automatically and minified (the source files stay readable). Never edit it.
 *   Relative url() paths in a module stylesheet (e.g. flags/4x3/us.svg) are rewritten to point at the module folder.
 *
 * On each page load the save times of the source files are compared with the last build (a few
 * microseconds). When a file changed, or a module was added or removed, the file is rebuilt and the
 * version number changes, so browsers fetch the new copy and keep it cached until the next change.
 * After a rebuild, WP Super Cache's saved pages are cleared, so they don't keep pointing at the old version.
 *
 * If PHP cannot write to assets/js/ or assets/css/, the source files load one by one instead, so the site keeps working.
 *
 * A module adds its files like this (key => absolute path):
 *   add_filter( 'ionic_bundle_scripts', function ( $files ) { $files['slider'] = __DIR__ . '/fs-static.js'; return $files; } );
 *   add_filter( 'ionic_bundle_styles',  function ( $files ) { $files['slider'] = __DIR__ . '/slider.css';   return $files; } );
 * and attaches page data to the script bundle with:
 *   wp_localize_script( ionic_bundle_handle( 'slider' ), 'myData', $data );
 *
 * 1.1: production.css (styles.css + module stylesheets + site.css), one stylesheet request, minified; clears WP Super Cache after a rebuild.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const IONIC_BUNDLE_HANDLE = 'ionic-production';

/* ------------------------------------------------------------------ */
/* Shared                                                              */
/* ------------------------------------------------------------------ */

/** Fingerprint of a file list: every file's key, path, save time and size. */
function ionic_bundle_fingerprint( array $files, string $extra = '' ): string {
	$stamp = $extra;
	foreach ( $files as $key => $path ) {
		$stamp .= $key . '|' . $path . '|' . filemtime( $path ) . '|' . filesize( $path ) . ';';
	}
	return md5( $stamp );
}

/** Path relative to the theme folder, for the comments in the built files. */
function ionic_bundle_relative( string $path ): string {
	return ltrim( str_replace( wp_normalize_path( get_template_directory() ), '', wp_normalize_path( $path ) ), '/' );
}

/** URL of a file inside the theme. */
function ionic_bundle_url( string $path ): string {
	return get_template_directory_uri() . '/' . ionic_bundle_relative( $path );
}

/** Write a file safely: write a temporary file, then swap it in, so a visitor never gets a half-written file. */
function ionic_bundle_write( string $target, string $content ): bool {
	$temp = $target . '.' . wp_generate_password( 6, false ) . '.tmp';
	if ( false === @file_put_contents( $temp, $content, LOCK_EX ) || ! @rename( $temp, $target ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors -- the fallback handles it
		@unlink( $temp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		return false;
	}
	return true;
}

/** After a rebuild: clear WP Super Cache's saved pages so they load the new version. */
function ionic_bundle_rebuilt(): void {
	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		wp_cache_clear_cache();
	}
}

/* ------------------------------------------------------------------ */
/* Scripts: production.js                                              */
/* ------------------------------------------------------------------ */

/**
 * Script files in load order: main.js first, then the modules.
 *
 * @return array<string, string> key => absolute path (missing files are skipped)
 */
function ionic_bundle_files(): array {
	$files = (array) apply_filters( 'ionic_bundle_scripts', [ 'main' => get_theme_file_path( 'assets/js/main.js' ) ] );
	return array_filter( $files, 'is_readable' );
}

/**
 * Build production.js when a source file changed. Returns true when production.js is ready to load.
 */
function ionic_bundle_build( array $files ): bool {
	$target      = get_theme_file_path( 'assets/js/production.js' );
	$fingerprint = ionic_bundle_fingerprint( $files, (string) filemtime( __FILE__ ) ); // an updated bundle module rebuilds too

	if ( is_readable( $target ) && get_option( 'ionic_bundle_fingerprint' ) === $fingerprint ) {
		return true; // up to date
	}

	$js = "/*! production.js - built " . gmdate( 'Y-m-d H:i:s' ) . " UTC by inc/js-bundle. Do not edit: edit the source files listed below. */\n";
	foreach ( $files as $key => $path ) {
		// The leading ; ends any statement a previous file left open.
		$js .= "\n/* ==== {$key}: " . ionic_bundle_relative( $path ) . " ==== */\n;" . trim( (string) file_get_contents( $path ) ) . "\n";
	}

	if ( ! ionic_bundle_write( $target, $js ) ) {
		return false;
	}
	update_option( 'ionic_bundle_fingerprint', $fingerprint, true );
	ionic_bundle_rebuilt();
	return true;
}

/**
 * The script handle a module should attach its wp_localize_script() data to.
 */
function ionic_bundle_handle( string $key = '' ): string {
	return ( $GLOBALS['ionic_bundle_separate'] ?? false ) && '' !== $key ? 'ionic-bundle-' . $key : IONIC_BUNDLE_HANDLE;
}

/**
 * Load production.js in the footer (or the separate files if it can't be written).
 * Priority 0, so modules can attach data to the handle at the default priority.
 */
add_action( 'wp_enqueue_scripts', function (): void {
	$files = ionic_bundle_files();
	if ( ! $files ) {
		return;
	}

	if ( ionic_bundle_build( $files ) ) {
		$target = get_theme_file_path( 'assets/js/production.js' );
		wp_enqueue_script( IONIC_BUNDLE_HANDLE, get_theme_file_uri( 'assets/js/production.js' ), [], (string) filemtime( $target ), true );
		return;
	}

	// Fallback: the folder is not writable. Load each file on its own, in the same order.
	$GLOBALS['ionic_bundle_separate'] = true;
	foreach ( $files as $key => $path ) {
		wp_enqueue_script( 'ionic-bundle-' . $key, ionic_bundle_url( $path ), [], (string) filemtime( $path ), true );
	}
	wp_register_script( IONIC_BUNDLE_HANDLE, false, [], null, true ); // keeps ionic_bundle_handle() valid
}, 0 );

/* ------------------------------------------------------------------ */
/* Styles: production.css                                              */
/* ------------------------------------------------------------------ */

/**
 * Stylesheets in load order: styles.css (framework) first, the modules (in the order they register), then site.css last.
 *
 * @return array<string, string> key => absolute path (missing files are skipped)
 */
function ionic_bundle_style_files(): array {
	$modules = (array) apply_filters( 'ionic_bundle_styles', [] );
	unset( $modules['framework'], $modules['site'] );
	$files = [ 'framework' => get_theme_file_path( 'assets/css/styles.css' ) ] + $modules;
	$files['site'] = get_theme_file_path( 'assets/css/site.css' );
	return array_filter( $files, 'is_readable' );
}

/** Point relative url() paths of a module stylesheet at its own folder (site.css is already in assets/css). */
function ionic_bundle_css_urls( string $css, string $path ): string {
	$base = trailingslashit( dirname( ionic_bundle_url( $path ) ) );
	return preg_replace_callback( '~url\(\s*([\'"]?)([^\'")]+)\1\s*\)~i', static function ( $m ) use ( $base ) {
		$url = trim( $m[2] );
		if ( preg_match( '~^(?:data:|https?:|//|/|#)~i', $url ) ) {
			return $m[0];
		}
		return 'url(' . $m[1] . $base . preg_replace( '~^\./~', '', $url ) . $m[1] . ')';
	}, $css );
}

/**
 * Minify CSS: drop comments (except /*! ones) and extra spaces, and the last ; before }.
 * Text inside quotes and url() is copied as it is. Spaces before a : are kept (".a :hover" differs from ".a:hover"),
 * and + - * / are not touched, so calc() keeps working.
 */
function ionic_bundle_minify_css( string $css ): string {
	$out = '';
	$n   = strlen( $css );
	for ( $i = 0; $i < $n; $i++ ) {
		$c = $css[ $i ];
		// Strings and url(...) are copied unchanged.
		if ( '"' === $c || "'" === $c ) {
			$j = $i + 1;
			while ( $j < $n && $css[ $j ] !== $c ) {
				$j += '\\' === $css[ $j ] ? 2 : 1;
			}
			$out .= substr( $css, $i, $j - $i + 1 );
			$i    = $j;
			continue;
		}
		if ( ( 'u' === $c || 'U' === $c ) && 0 === strncasecmp( substr( $css, $i, 4 ), 'url(', 4 ) ) {
			$j = strpos( $css, ')', $i );
			$j = false === $j ? $n - 1 : $j;
			$out .= substr( $css, $i, $j - $i + 1 );
			$i    = $j;
			continue;
		}
		// Comments: keep /*! ... */ (licenses), drop the rest.
		if ( '/' === $c && $i + 1 < $n && '*' === $css[ $i + 1 ] ) {
			$end = strpos( $css, '*/', $i + 2 );
			$end = false === $end ? $n : $end + 2;
			if ( $i + 2 < $n && '!' === $css[ $i + 2 ] ) {
				$out .= "\n" . substr( $css, $i, $end - $i ) . "\n";
			}
			$i = $end - 1;
			continue;
		}
		// Whitespace: one space at most, none next to { } ; , or after :
		if ( ctype_space( $c ) ) {
			while ( $i + 1 < $n && ctype_space( $css[ $i + 1 ] ) ) {
				$i++;
			}
			$prev = substr( $out, -1 );
			$next = $i + 1 < $n ? $css[ $i + 1 ] : '';
			if ( '' === $out || false !== strpos( "{};,:\n", $prev ) || false !== strpos( '{};,', $next ) ) {
				continue;
			}
			$out .= ' ';
			continue;
		}
		if ( '}' === $c && ';' === substr( $out, -1 ) ) {
			$out = substr( $out, 0, -1 );
		}
		$out .= $c;
	}
	return trim( $out ) . "\n";
}

/**
 * Build production.css when a source file changed. Returns true when production.css is ready to load.
 */
function ionic_bundle_build_css( array $files ): bool {
	$target      = get_theme_file_path( 'assets/css/production.css' );
	// The theme URL is in the rewritten paths; this file's save time and the minify setting change the output too.
	$minify      = (bool) apply_filters( 'ionic_bundle_minify_css', true );
	$fingerprint = ionic_bundle_fingerprint( $files, get_template_directory_uri() . '|' . filemtime( __FILE__ ) . '|' . (int) $minify );

	if ( is_readable( $target ) && get_option( 'ionic_bundle_css_fingerprint' ) === $fingerprint ) {
		return true;
	}

	$css = '';
	$list = [];
	foreach ( $files as $key => $path ) {
		$source = (string) file_get_contents( $path );
		if ( 'site' !== $key && 'framework' !== $key ) { // those two are already in assets/css, next to production.css
			$source = ionic_bundle_css_urls( $source, $path );
		}
		$css   .= "\n/* ==== {$key}: " . ionic_bundle_relative( $path ) . " ==== */\n" . trim( $source ) . "\n";
		$list[] = ionic_bundle_relative( $path );
	}
	/** Minified by default. add_filter( 'ionic_bundle_minify_css', '__return_false' ) keeps it readable for debugging. */
	if ( $minify ) {
		$css = ionic_bundle_minify_css( $css );
	}
	$css = "/*! production.css - built " . gmdate( 'Y-m-d H:i:s' ) . " UTC by inc/js-bundle from: " . implode( ', ', $list ) . ". Do not edit: edit those files. */\n" . $css;

	if ( ! ionic_bundle_write( $target, $css ) ) {
		return false;
	}
	update_option( 'ionic_bundle_css_fingerprint', $fingerprint, true );
	ionic_bundle_rebuilt();
	return true;
}

/**
 * Print the stylesheet link(s). Call in header.php in place of the theme's stylesheet links:
 *   <?php if ( function_exists( 'ionic_bundle_css' ) ) { ionic_bundle_css(); } ?>
 * Prints production.css, or each file on its own when production.css can't be written.
 */
function ionic_bundle_css(): void {
	$files = ionic_bundle_style_files();
	if ( ! $files ) {
		return;
	}
	do_action( 'ionic_bundle_before_css' ); // e.g. inc/fonts preloads Roboto here
	if ( ionic_bundle_build_css( $files ) ) {
		$target = get_theme_file_path( 'assets/css/production.css' );
		echo '<link rel="stylesheet" href="' . esc_url( get_theme_file_uri( 'assets/css/production.css' ) . '?ver=' . filemtime( $target ) ) . '">' . "\n";
		return;
	}
	foreach ( $files as $path ) {
		echo '<link rel="stylesheet" href="' . esc_url( ionic_bundle_url( $path ) . '?ver=' . filemtime( $path ) ) . '">' . "\n";
	}
}

/* ------------------------------------------------------------------ */
/* Admin notice                                                        */
/* ------------------------------------------------------------------ */

/**
 * Notice when a bundle can't be written, so the slower fallback doesn't go unnoticed.
 */
add_action( 'admin_notices', function (): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	foreach ( [ 'assets/js' => 'production.js', 'assets/css' => 'production.css' ] as $dir => $file ) {
		if ( ! wp_is_writable( get_theme_file_path( $dir ) ) ) {
			echo '<div class="notice notice-warning"><p><strong>Bundle:</strong> the theme folder <code>' . esc_html( $dir ) . '</code> is not writable, so its files load separately. Allow PHP to write to that folder to use ' . esc_html( $file ) . '.</p></div>';
		}
	}
} );
