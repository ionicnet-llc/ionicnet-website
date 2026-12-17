<?php
/**
 * IonicNet Page Sections (ionicnet.com)
 * File: /inc/page-sections/page-sections.php
 * Version: 1.0 (12/17/26), from the library websites' module
 *
 * One flexible content field ("page_sections") to stack sections below (or above) the content of pages, posts and
 * guides. The home page has its own fields (inc/site-fields), so it doesn't get it: see ionic_ps_excluded_templates().
 *
 * Layouts: Buttons, Card Boxes, Icon Boxes, Link Boxes, Content Editor, Columns, Tabs & Accordions (Show As: Accordion,
 * Tabs on Top or Tabs on Side), Table. Each can be added more than once on the same page. Every section has
 * Show This Section, and each item Show This Item: Hide takes it off the page without deleting it.
 *
 * inc/page-sections/
 * ├── page-sections.php        This file: field group, rendering, IDs
 * ├── page-sections.json       ACF field group (loaded from disk, never imported)
 * ├── page-sections.css        Joined into production.css (inc/js-bundle)
 * ├── layouts/{layout}.php     One template per layout (accordions.php is used by tabs.php)
 * ├── accordions.js            Accordions, joined into production.js
 * ├── tabs.js                  Tabs, joined into production.js
 * ├── tables.js                Table layout: cards on phones, joined into production.js
 * └── admin/page-sections-admin.js  Editor: hides unused table columns, marks hidden sections
 *
 * Not brought over from the library websites: Slider and Community Boxes (they need library modules), the sidebar menu
 * switches, and the tools that converted the old accordion and button fields.
 *
 * In templates: ionic_page_sections( 'above' ); ... the_content() ... ionic_page_sections( 'below' );
 * functions.php: require_once get_theme_file_path( 'inc/page-sections/page-sections.php' );
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const IONIC_PS_FIELD = 'page_sections';
const IONIC_PS_KEY   = 'field_ps_sections';

/**
 * Page templates that never use Page Sections (custom designs with their own fields).
 * Used for both the editor (the field group's location rule) and the front end.
 * Per site: add_filter( 'ionic_ps_excluded_templates', function ( $t ) { $t[] = 'page-templates/x.php'; return $t; } );
 *
 * @return string[] Template paths as WordPress stores them (relative to the theme).
 */
function ionic_ps_excluded_templates(): array {
	$templates = [
		'page-templates/home.php',
	];
	return array_values( array_unique( (array) apply_filters( 'ionic_ps_excluded_templates', $templates ) ) );
}

/**
 * Register the field group from the JSON file next to this file.
 */
add_action( 'acf/include_fields', function (): void {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}
	$group = json_decode( (string) file_get_contents( __DIR__ . '/page-sections.json' ), true );
	if ( ! is_array( $group ) || empty( $group['key'] ) ) {
		return;
	}

	// Pages: any template except the excluded ones (built from the list above, so the JSON can't drift).
	$page_rule = [ [ 'param' => 'post_type', 'operator' => '==', 'value' => 'page' ] ];
	foreach ( ionic_ps_excluded_templates() as $template ) {
		$page_rule[] = [ 'param' => 'page_template', 'operator' => '!=', 'value' => $template ];
	}
	$group['location'][0] = $page_rule;

	acf_add_local_field_group( $group );
} );

/**
 * Admin script: hides table columns beyond the chosen column count.
 */
add_action( 'acf/input/admin_enqueue_scripts', function (): void {
	$file = __DIR__ . '/admin/page-sections-admin.js';
	if ( is_readable( $file ) ) {
		wp_enqueue_script( 'ionic-page-sections-admin', get_theme_file_uri( 'inc/page-sections/admin/page-sections-admin.js' ), [ 'acf-input' ], (string) filemtime( $file ), true );
	}
} );

/**
 * All sections saved on a post, in editor order.
 *
 * @return array<int, array> Each row has 'acf_fc_layout' plus its fields.
 */
function ionic_ps_rows( int $post_id ): array {
	if ( ! function_exists( 'get_field' ) || ! $post_id ) {
		return [];
	}
	$rows = get_field( IONIC_PS_FIELD, $post_id );
	if ( ! is_array( $rows ) ) {
		return [];
	}
	// Show switches (11/28/26): a section, or an item in Buttons / boxes, turned to Hide is left out.
	// Read from the saved value itself: only a switch someone turned off ('0') hides. Sections saved
	// before the switch existed have no value, and ACF would read that as off.
	$meta_id = function_exists( 'acf_get_valid_post_id' ) ? acf_get_valid_post_id( $post_id ) : $post_id; // previews
	$meta_id = is_numeric( $meta_id ) ? (int) $meta_id : $post_id;
	$off     = static fn( string $key ): bool => '0' === (string) get_post_meta( $meta_id, IONIC_PS_FIELD . '_' . $key, true );
	foreach ( array_values( $rows ) as $i => $row ) {
		if ( $off( "{$i}_ps_section_show" ) ) {
			unset( $rows[ $i ] ); // keys stay as they are, so IDs and positions don't shift
			continue;
		}
		if ( in_array( $row['acf_fc_layout'] ?? '', [ 'buttons', 'card_boxes', 'icon_boxes', 'link_boxes' ], true ) && is_array( $row['ps_items'] ?? null ) ) {
			foreach ( array_keys( $row['ps_items'] ) as $j ) {
				if ( $off( "{$i}_ps_items_{$j}_ps_show" ) ) {
					unset( $rows[ $i ]['ps_items'][ $j ] );
				}
			}
			$rows[ $i ]['ps_items'] = array_values( $rows[ $i ]['ps_items'] );
		}
	}
	return $rows;
}

/**
 * Turn any text into an ID: lowercase letters, numbers and hyphens, starting with a letter.
 */
function ionic_ps_slug( string $text ): string {
	$slug = sanitize_title( wp_strip_all_tags( $text ) );
	$slug = trim( (string) preg_replace( '/-+/', '-', $slug ), '-' );
	if ( '' !== $slug && ! preg_match( '/^[a-z]/', $slug ) ) {
		$slug = 'id-' . $slug;
	}
	return $slug;
}

/**
 * Every generated ID on a post, worked out once in editor order so the tabs, accordions and
 * links always agree. Duplicates get -2, -3 ... so IDs stay unique on the page.
 *
 * Keys: "s{section}" for section anchors, "s{section}-i{item}" for accordion tabs.
 *
 * @return array<string, string>
 */
function ionic_ps_ids( int $post_id ): array {
	static $cache = [];
	if ( isset( $cache[ $post_id ] ) ) {
		return $cache[ $post_id ];
	}

	$used = [];
	$ids  = [];
	$add  = function ( string $key, string $base ) use ( &$used, &$ids ): void {
		$base = ionic_ps_slug( $base );
		if ( '' === $base ) {
			return;
		}
		$id = $base;
		$n  = 2;
		while ( isset( $used[ $id ] ) ) {
			$id = $base . '-' . $n++;
		}
		$used[ $id ] = true;
		$ids[ $key ] = $id;
	};

	foreach ( ionic_ps_rows( $post_id ) as $s => $row ) {
		$layout = $row['acf_fc_layout'] ?? '';
		$anchor = trim( (string) ( $row['ps_anchor'] ?? '' ) );
		if ( 'editor' === $layout && '' === $anchor ) {
			$anchor = (string) ( $row['ps_title'] ?? '' );
		}
		if ( '' !== $anchor ) {
			$add( "s{$s}", $anchor );
		}
		if ( 'tabs' === $layout ) {
			foreach ( (array) ( $row['ps_items'] ?? [] ) as $i => $item ) {
				$add( "s{$s}-i{$i}", (string) ( $item['ps_item_title'] ?? '' ) );
			}
		}
	}

	return $cache[ $post_id ] = $ids;
}

/**
 * True when editor content has something to show: text, or an image, video, embed or form.
 * Empty paragraphs and &nbsp; left behind by the editor don't count.
 */
function ionic_ps_has_content( $html ): bool {
	$html = (string) $html;
	if ( preg_match( '/<(img|iframe|video|audio|embed|object|svg|form|input|button|table)\b/i', $html ) ) {
		return true;
	}
	$text = str_replace( [ '&nbsp;', "\xC2\xA0" ], ' ', wp_strip_all_tags( $html ) );
	return '' !== trim( $text );
}

/**
 * Get one generated ID ('' when none).
 */
function ionic_ps_id( int $post_id, string $key ): string {
	return ionic_ps_ids( $post_id )[ $key ] ?? '';
}

/**
 * Attributes for a link: href, plus target/rel when it opens a new tab.
 */
function ionic_ps_link_attrs( array $link ): string {
	$attrs = ' href="' . esc_url( $link['url'] ) . '"';
	if ( '_blank' === $link['target'] ) {
		$attrs .= ' target="_blank" rel="noopener"';
	}
	return $attrs;
}

/**
 * Screen-reader note for links that open a new tab.
 */
function ionic_ps_new_tab_note( array $link ): string {
	return '_blank' === $link['target'] ? '<span class="ion-sr-only"> (opens in a new tab)</span>' : '';
}

/**
 * Column classes for "items per row" (1-5).
 */
function ionic_ps_per_row_class( $per_row, string $layout = 'cards' ): string {
	$per_row = max( 1, min( 5, (int) $per_row ) );
	$small   = 'links' === $layout ? 'ion-col-6' : 'ion-col-12';
	$map     = [
		1 => 'ion-col-12',
		2 => $small . ' ion-col-md-6',
		3 => $small . ' ion-col-md-6 ion-col-lg-4',
		4 => $small . ' ion-col-sm-6 ion-col-lg-3',
		5 => $small . ' ion-col-sm-6 ion-col-lg-4 ion-col-xl-fifth',
	];
	return $map[ $per_row ];
}

/**
 * Heading levels for a section: the section title is h2, item titles go one level below it.
 *
 * @return array{section: int, item: int}
 */
function ionic_ps_levels( string $title ): array {
	return '' !== trim( $title ) ? [ 'section' => 2, 'item' => 3 ] : [ 'section' => 2, 'item' => 2 ];
}

/**
 * Open a section wrapper. Returns the closing tag.
 * With a title the wrapper is a <section> labelled by its heading; without one it is a <div>.
 */
function ionic_ps_open( array $row, int $post_id, int $index, string $class ): string {
	$title      = trim( (string) ( $row['ps_title'] ?? '' ) );
	$anchor     = ionic_ps_id( $post_id, "s{$index}" );
	$heading_id = 'ion-ps-h-' . $post_id . '-' . $index;
	$tag        = '' !== $title ? 'section' : 'div';

	printf(
		'<%1$s class="ion-ps %2$s"%3$s%4$s>',
		$tag,
		esc_attr( $class ),
		'' !== $anchor ? ' id="' . esc_attr( $anchor ) . '"' : '',
		'' !== $title ? ' aria-labelledby="' . esc_attr( $heading_id ) . '"' : ''
	);
	if ( '' !== $title ) {
		printf( '<h2 class="ion-ps-title" id="%s">%s</h2>', esc_attr( $heading_id ), wp_kses_post( $title ) );
	}
	return '</' . $tag . '>';
}

/**
 * Output the sections for one position.
 *
 * @param string   $position 'below' (default) or 'above' the page content.
 * @param int|null $post_id  Defaults to the current post.
 */
function ionic_page_sections( string $position = 'below', ?int $post_id = null ): void {
	$post_id = $post_id ?: (int) get_the_ID();
	if ( ! $post_id || post_password_required( $post_id ) ) {
		return;
	}
	if ( 'page' === get_post_type( $post_id ) && in_array( get_page_template_slug( $post_id ), ionic_ps_excluded_templates(), true ) ) {
		return;
	}

	$want_above = 'above' === $position;
	foreach ( ionic_ps_rows( $post_id ) as $index => $row ) {
		if ( ! empty( $row['ps_above'] ) !== $want_above ) {
			continue;
		}
		$layout = sanitize_key( str_replace( '_', '-', (string) ( $row['acf_fc_layout'] ?? '' ) ) );
		$file   = __DIR__ . '/layouts/' . $layout . '.php';
		if ( '' !== $layout && is_readable( $file ) ) {
			ionic_ps_render( $file, $row, $post_id, (int) $index );
		}
	}
}

/**
 * Include a layout template with its own variables.
 */
function ionic_ps_render( string $file, array $row, int $post_id, int $index ): void {
	include $file;
}

/** Scripts: part of production.js (inc/js-bundle). Each one does nothing on pages without its section. */
add_filter( 'ionic_bundle_scripts', function ( $files ) {
	$files['page-sections-accordions'] = __DIR__ . '/accordions.js';
	$files['page-sections-tabs']       = __DIR__ . '/tabs.js';
	$files['page-sections-tables']     = __DIR__ . '/tables.js';
	return $files;
} );

/**
 * Images for these fields must be uploaded at their exact display size (set on each field:
 * 560 × 235 for card and link boxes, 200 × 200 for icons), so WordPress doesn't need to make
 * its extra resized copies. ACF sends the field key with the upload ('_acfuploader'), so this
 * only affects uploads made from these fields; uploads anywhere else keep every size.
 */
const IONIC_PS_EXACT_IMAGE_FIELDS = [ 'field_ps_cb_image', 'field_ps_lb_image', 'field_ps_bt_icon', 'field_ps_ib_icon', 'field_ps_tab_icon' ];

add_filter( 'intermediate_image_sizes_advanced', function ( $sizes ) {
	$field = isset( $_POST['_acfuploader'] ) ? sanitize_key( wp_unslash( $_POST['_acfuploader'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- read only; WordPress checks the upload nonce
	return in_array( $field, IONIC_PS_EXACT_IMAGE_FIELDS, true ) ? [] : $sizes;
} );

/**
 * SVG icons have no pixel size, so ACF would read them as 0 × 0 and reject them.
 * Let SVGs through on the icon fields; PNG and JPG still have to be exactly 200 × 200.
 */
foreach ( [ 'field_ps_bt_icon', 'field_ps_ib_icon', 'field_ps_tab_icon' ] as $ionic_ps_icon_field ) {
	add_filter( "acf/validate_attachment/key={$ionic_ps_icon_field}", function ( $errors, $file ) {
		$type = strtolower( (string) ( $file['type'] ?? '' ) );
		return ( 'svg' === $type || false !== strpos( $type, 'svg' ) ) ? [] : $errors;
	}, 10, 2 );
}
unset( $ionic_ps_icon_field );

// Stylesheet: page-sections.css stays in this folder and is joined into assets/css/production.css by inc/js-bundle.
add_filter( 'ionic_bundle_styles', function ( $files ) {
	$files['page-sections'] = __DIR__ . '/page-sections.css';
	return $files;
} );

/** The link of a Buttons or Link Boxes item (Link to: a page on this website, or a custom link). Links open in the same tab. */
function ionic_ps_item_link( array $item ): array {
	$to = (string) ( $item['ps_link_to'] ?? '' );
	if ( 'page' === $to ) {
		$url = $item['ps_page'] ?? '';
		if ( is_numeric( $url ) ) {
			$url = (string) get_permalink( (int) $url );
		}
		return [ 'url' => (string) $url, 'target' => '' ];
	}
	if ( 'custom' === $to ) {
		return [ 'url' => trim( (string) ( $item['ps_url'] ?? '' ) ), 'target' => '' ];
	}
	return [ 'url' => '', 'target' => '' ];
}
