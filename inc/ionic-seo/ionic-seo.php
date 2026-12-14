<?php
/**
 * Plugin Name:       IonicNet SEO
 * Plugin URI:        https://ionicnet.com
 * Description:       Lightweight SEO: title, meta description, noindex, Open Graph, organization schema, WordPress core XML sitemap control, optional llms.txt and import from Yoast, All in One SEO, Slim SEO and Rank Math. One file, no scripts or styles.
 * Version:           1.2.0
 * Requires at least: 6.0
 * Requires PHP:      8.1
 * Author:            IonicNet LLC
 * Author URI:        https://ionicnet.com
 * License:           GPL-2.0-or-later
 * Text Domain:       ionic-seo
 *
 * Two ways to use this same file:
 *   Plugin: /wp-content/plugins/ionic-seo/ionic-seo.php, then activate it under Plugins.
 *   Theme:  /wp-content/themes/your-theme/inc/ionic-seo.php, then in functions.php:
 *           require_once get_template_directory() . '/inc/ionic-seo.php';
 * If both are present, the plugin copy loads first and the theme copy is skipped.
 * Settings → SEO has a switch to turn IonicNet SEO off when another SEO plugin is used.
 *
 * Developer filters:
 *   ionseo_description ( string $desc, int $post_id ) Final meta description. $post_id is 0 outside single posts/pages.
 *   ionseo_noindex     ( bool $noindex )              Final noindex decision for the current front-end request.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( defined( 'IONSEO_VERSION' ) ) { return; }

define( 'IONSEO_VERSION', '1.2.0' );

final class Ionic_SEO {

	private const OPTION   = 'ionseo_settings';
	private const ACF_MIN  = 50;
	private const DESC_MAX = 155;
	private const LLMS_MAX = 500;

	private const META_TITLE   = '_ionseo_title';
	private const META_DESC    = '_ionseo_desc';
	private const META_NOINDEX = '_ionseo_noindex';

	private const DEFAULTS = array(
		'enabled'     => 1,
		'post_types'  => array( 'page' ),
		'llms'        => 0,
		'og'          => 1,
		'og_image'    => '',
		'home_title'  => '',
		'home_desc'   => '',
		'schema_type' => 'Library',
		'org_name'    => '',
		'org_street'  => '',
		'org_city'    => '',
		'org_region'  => '',
		'org_postal'  => '',
		'org_phone'   => '',
		'gsc'         => '',
	);

	private const SCHEMA_TYPES = array( '', 'Library', 'Organization', 'LocalBusiness' );

	/* Importable SEO plugins. Their data stays readable after they are deactivated. */
	private const SOURCES = array(
		'yoast'    => 'Yoast SEO',
		'aioseo'   => 'All in One SEO',
		'slim'     => 'Slim SEO',
		'rankmath' => 'Rank Math',
	);

	/* Template variables still present after conversion mean the value cannot be imported as text. */
	private const LEFTOVER_VARS = '/%%|%[a-z_]+%|\{\{|#(post_|site_|separator|tagline|current_|author_|taxonomy_|permalink|categories|page_)/i';

	private static ?array $settings = null;

	/* ------------------------------------------------------------------ *
	 * Boot
	 * ------------------------------------------------------------------ */

	public static function init(): void {
		/* Always loaded, so the settings page and its on/off switch stay reachable. */
		add_action( 'init', array( self::class, 'register_setting' ) );
		foreach ( array( 'save_post', 'deleted_post', 'update_option_' . self::OPTION, 'update_option_blogname', 'update_option_blogdescription' ) as $hook ) {
			add_action( $hook, array( self::class, 'flush' ) );
		}
		if ( is_admin() ) {
			add_action( 'admin_menu', array( self::class, 'menu' ) );
			add_action( 'admin_notices', array( self::class, 'notices' ) );
			add_action( 'admin_post_ionseo_disable', array( self::class, 'handle_disable' ) );
			if ( self::is_plugin() ) {
				add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( self::class, 'action_links' ) );
			}
		}

		/* Turned off in Settings → SEO: no front-end output, sitemap changes, llms.txt or meta box. Saved data is kept. */
		if ( ! self::enabled() ) {
			return;
		}

		add_filter( 'pre_get_document_title', array( self::class, 'document_title' ), 20 );
		add_filter( 'wp_robots', array( self::class, 'robots' ), 20 );
		add_action( 'wp_head', array( self::class, 'head' ), 1 );

		add_filter( 'wp_sitemaps_add_provider', array( self::class, 'sitemap_providers' ), 10, 2 );
		add_filter( 'wp_sitemaps_post_types', array( self::class, 'sitemap_post_types' ) );
		add_filter( 'wp_sitemaps_posts_query_args', array( self::class, 'sitemap_query_args' ), 10, 2 );

		add_action( 'parse_request', array( self::class, 'llms' ), 0 );

		if ( is_admin() ) {
			add_action( 'add_meta_boxes', array( self::class, 'meta_box_order' ) );
			add_action( 'do_meta_boxes', array( self::class, 'add_meta_box' ), PHP_INT_MAX, 2 );
			add_action( 'save_post', array( self::class, 'save_meta' ), 10, 2 );
			add_action( 'admin_post_ionseo_import', array( self::class, 'handle_import' ) );
		}
	}

	public static function enabled(): bool {
		return ! empty( self::settings()['enabled'] );
	}

	/** True when this file runs from the plugins folder, false when included by a theme. */
	public static function is_plugin(): bool {
		return str_starts_with( wp_normalize_path( __FILE__ ), trailingslashit( wp_normalize_path( WP_PLUGIN_DIR ) ) );
	}

	private static function other_seo_plugin(): string {
		$plugins = array(
			'WPSEO_VERSION'             => 'Yoast SEO',
			'RANK_MATH_VERSION'         => 'Rank Math',
			'AIOSEO_VERSION'            => 'All in One SEO',
			'SLIM_SEO_VER'              => 'Slim SEO',
			'SEOPRESS_VERSION'          => 'SEOPress',
			'THE_SEO_FRAMEWORK_VERSION' => 'The SEO Framework',
		);
		foreach ( $plugins as $constant => $label ) {
			if ( defined( $constant ) ) {
				return $label;
			}
		}
		return '';
	}

	public static function settings(): array {
		if ( self::$settings === null ) {
			$saved          = get_option( self::OPTION, array() );
			self::$settings = array_merge( self::DEFAULTS, is_array( $saved ) ? $saved : array() );
		}
		return self::$settings;
	}

	private static function public_types(): array {
		$types = get_post_types( array( 'public' => true ), 'objects' );
		unset( $types['attachment'] );
		return $types;
	}

	public static function flush(): void {
		delete_transient( 'ionseo_llms' );
		delete_transient( 'ionseo_noindex_ids' );
		self::$settings = null;
	}

	/* ------------------------------------------------------------------ *
	 * Front end: title, robots, head tags
	 * ------------------------------------------------------------------ */

	/** Post ID whose SEO fields apply to this request (single post/page, or the static posts page). */
	private static function current_object_id(): int {
		if ( is_singular() ) {
			return (int) get_queried_object_id();
		}
		if ( is_home() && ! is_front_page() ) {
			return (int) get_option( 'page_for_posts' );
		}
		return 0;
	}

	private static function is_posts_front(): bool {
		return is_front_page() && is_home();
	}

	public static function document_title( $title ) {
		$custom = '';
		if ( $id = self::current_object_id() ) {
			$custom = (string) get_post_meta( $id, self::META_TITLE, true );
		} elseif ( self::is_posts_front() ) {
			$custom = self::settings()['home_title'];
		}
		/* Core returns this value unescaped, so escape it here. */
		return $custom !== '' ? esc_html( $custom ) : $title;
	}

	public static function robots( array $robots ): array {
		$noindex = is_search() || is_date() || is_author() || is_category() || is_tag() || is_tax() || is_attachment();
		if ( ! $noindex && ( $id = self::current_object_id() ) ) {
			$noindex = self::is_noindex( $id ) || post_password_required( $id );
		}
		if ( apply_filters( 'ionseo_noindex', $noindex ) ) {
			$robots['noindex'] = true;
			if ( empty( $robots['nofollow'] ) ) {
				$robots['follow'] = true;
			}
		}
		return $robots;
	}

	public static function head(): void {
		if ( is_404() ) {
			return;
		}
		$s    = self::settings();
		$desc = self::current_description();

		echo "<!-- IonicNet SEO -->\n";
		if ( $desc !== '' ) {
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( $desc ) );
		}
		if ( $s['gsc'] !== '' && is_front_page() ) {
			printf( '<meta name="google-site-verification" content="%s">' . "\n", esc_attr( $s['gsc'] ) );
		}
		if ( $s['og'] ) {
			self::open_graph( $desc );
		}
		if ( $s['schema_type'] !== '' && is_front_page() ) {
			self::schema();
		}
		echo "<!-- /IonicNet SEO -->\n";
	}

	private static function current_description(): string {
		$id = self::current_object_id();
		if ( $id ) {
			return self::description_for_post( $id );
		}
		$desc = '';
		if ( self::is_posts_front() ) {
			$home = self::settings()['home_desc'];
			$desc = $home !== '' ? $home : self::plain( get_bloginfo( 'description' ) );
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$desc = self::trim_text( self::clean( (string) term_description() ) );
		}
		return (string) apply_filters( 'ionseo_description', $desc, 0 );
	}

	private static function open_graph( string $desc ): void {
		$s   = self::settings();
		$img = self::og_image();

		$tags = array(
			'og:locale'      => get_locale(),
			'og:type'        => ( is_singular() && ! is_page() && ! is_front_page() ) ? 'article' : 'website',
			'og:site_name'   => self::plain( get_bloginfo( 'name' ) ),
			'og:title'       => self::og_title(),
			'og:description' => $desc,
			'og:url'         => self::current_url(),
			'og:image'       => $img[0],
		);
		if ( $img[0] !== '' && $img[1] > 0 ) {
			$tags['og:image:width']  = $img[1];
			$tags['og:image:height'] = $img[2];
		}
		foreach ( $tags as $property => $content ) {
			if ( (string) $content === '' ) {
				continue;
			}
			$value = in_array( $property, array( 'og:url', 'og:image' ), true ) ? esc_url( (string) $content ) : esc_attr( (string) $content );
			printf( '<meta property="%s" content="%s">' . "\n", esc_attr( $property ), $value );
		}
		printf( '<meta name="twitter:card" content="%s">' . "\n", $img[0] !== '' ? 'summary_large_image' : 'summary' );
	}

	private static function og_title(): string {
		$id = self::current_object_id();
		if ( $id ) {
			$custom = (string) get_post_meta( $id, self::META_TITLE, true );
			if ( $custom !== '' ) {
				return $custom;
			}
			return is_front_page() ? self::plain( get_bloginfo( 'name' ) ) : self::plain( get_post_field( 'post_title', $id ) );
		}
		if ( self::is_posts_front() ) {
			$home = self::settings()['home_title'];
			return $home !== '' ? $home : self::plain( get_bloginfo( 'name' ) );
		}
		return self::plain( wp_get_document_title() );
	}

	private static function current_url(): string {
		if ( is_singular() ) {
			return (string) ( wp_get_canonical_url() ?: get_permalink() );
		}
		if ( is_front_page() ) {
			return home_url( '/' );
		}
		if ( is_home() ) {
			return (string) get_permalink( (int) get_option( 'page_for_posts' ) );
		}
		if ( is_category() || is_tag() || is_tax() ) {
			$link = get_term_link( get_queried_object() );
			return is_wp_error( $link ) ? '' : $link;
		}
		return '';
	}

	/** @return array{0:string,1:int,2:int} URL, width, height. */
	private static function og_image(): array {
		$id = self::current_object_id();
		if ( $id && ( $thumb = get_post_thumbnail_id( $id ) ) ) {
			$src = wp_get_attachment_image_src( $thumb, 'large' );
			if ( $src ) {
				return array( (string) $src[0], (int) $src[1], (int) $src[2] );
			}
		}
		$default = self::settings()['og_image'];
		return array( $default !== '' ? $default : self::logo_url(), 0, 0 );
	}

	private static function logo_url(): string {
		$logo = (int) get_theme_mod( 'custom_logo' );
		$url  = $logo ? wp_get_attachment_image_url( $logo, 'full' ) : '';
		return (string) ( $url ?: get_site_icon_url( 512 ) );
	}

	private static function schema(): void {
		$s    = self::settings();
		$data = array(
			'@context' => 'https://schema.org',
			'@type'    => $s['schema_type'],
			'name'     => $s['org_name'] !== '' ? $s['org_name'] : self::plain( get_bloginfo( 'name' ) ),
			'url'      => home_url( '/' ),
		);
		$tagline = self::plain( get_bloginfo( 'description' ) );
		if ( $tagline !== '' ) {
			$data['description'] = $tagline;
		}
		$logo = self::logo_url();
		if ( $logo !== '' ) {
			$data['logo']  = $logo;
			$data['image'] = $logo;
		}
		if ( $s['org_phone'] !== '' ) {
			$data['telephone'] = $s['org_phone'];
		}
		$address = array_filter( array(
			'streetAddress'   => $s['org_street'],
			'addressLocality' => $s['org_city'],
			'addressRegion'   => $s['org_region'],
			'postalCode'      => $s['org_postal'],
		) );
		if ( $address ) {
			$data['address'] = array( '@type' => 'PostalAddress' ) + $address;
		}
		/* JSON_HEX_TAG prevents any value from closing the script element. */
		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . "</script>\n";
	}

	/* ------------------------------------------------------------------ *
	 * Descriptions and noindex
	 * ------------------------------------------------------------------ */

	/**
	 * Order: SEO field, excerpt, content, ACF text fields, nothing.
	 */
	public static function description_for_post( int $id, bool $use_field = true ): string {
		$post = get_post( $id );
		if ( ! $post ) {
			return '';
		}
		$desc = $use_field ? (string) get_post_meta( $id, self::META_DESC, true ) : '';
		if ( $desc === '' ) {
			$desc = self::auto_description( $post );
		}
		return (string) apply_filters( 'ionseo_description', $desc, $id );
	}

	private static function auto_description( WP_Post $post ): string {
		/* Never expose text from password-protected content. */
		if ( $post->post_password !== '' ) {
			return '';
		}
		foreach ( array( $post->post_excerpt, $post->post_content ) as $source ) {
			$text = self::clean( (string) $source );
			if ( $text !== '' ) {
				return self::trim_text( $text );
			}
		}
		return self::trim_text( self::acf_text( $post->ID ) );
	}

	public static function is_noindex( int $id ): bool {
		return get_post_meta( $id, self::META_NOINDEX, true ) === '1';
	}

	/** Published IDs marked noindex. */
	private static function noindex_ids(): array {
		$ids = get_transient( 'ionseo_noindex_ids' );
		if ( is_array( $ids ) ) {
			return $ids;
		}
		$ids = get_posts( array(
			'post_type'      => array_keys( self::public_types() ),
			'post_status'    => 'publish',
			'fields'         => 'ids',
			'posts_per_page' => -1,
			'no_found_rows'  => true,
			'meta_key'       => self::META_NOINDEX,
			'meta_value'     => '1',
		) );
		$ids = array_map( 'intval', $ids );
		set_transient( 'ionseo_noindex_ids', $ids, DAY_IN_SECONDS );
		return $ids;
	}

	/* ------------------------------------------------------------------ *
	 * ACF fallback: first meaningful Text, Textarea or WYSIWYG value, in field-group order.
	 * ------------------------------------------------------------------ */

	private static function acf_text( int $id ): string {
		if ( ! function_exists( 'acf_get_field_groups' ) || ! function_exists( 'acf_get_fields' ) || ! function_exists( 'get_field' ) ) {
			return '';
		}
		$groups = acf_get_field_groups( array( 'post_id' => $id, 'post_type' => get_post_type( $id ) ) );
		foreach ( (array) $groups as $group ) {
			foreach ( (array) acf_get_fields( $group ) as $field ) {
				if ( empty( $field['name'] ) || str_starts_with( (string) $field['name'], '_' ) ) {
					continue;
				}
				$text = self::acf_walk( $field, get_field( $field['key'], $id, false ) );
				if ( $text !== '' ) {
					return $text;
				}
			}
		}
		return '';
	}

	private static function acf_walk( array $field, mixed $value ): string {
		if ( $value === null || $value === '' || $value === false || $value === array() ) {
			return '';
		}
		switch ( $field['type'] ?? '' ) {
			case 'text':
			case 'textarea':
			case 'wysiwyg':
				if ( ! is_string( $value ) ) {
					return '';
				}
				$text = self::clean( $value );
				return mb_strlen( $text ) >= self::ACF_MIN ? $text : '';

			case 'group':
				return is_array( $value ) ? self::acf_row( (array) ( $field['sub_fields'] ?? array() ), $value ) : '';

			case 'repeater':
				foreach ( (array) $value as $row ) {
					$text = is_array( $row ) ? self::acf_row( (array) ( $field['sub_fields'] ?? array() ), $row ) : '';
					if ( $text !== '' ) {
						return $text;
					}
				}
				return '';

			case 'flexible_content':
				$layouts = array();
				foreach ( (array) ( $field['layouts'] ?? array() ) as $layout ) {
					if ( isset( $layout['name'] ) ) {
						$layouts[ $layout['name'] ] = (array) ( $layout['sub_fields'] ?? array() );
					}
				}
				foreach ( (array) $value as $row ) {
					$name = is_array( $row ) ? ( $row['acf_fc_layout'] ?? '' ) : '';
					if ( $name === '' || ! isset( $layouts[ $name ] ) ) {
						continue;
					}
					$text = self::acf_row( $layouts[ $name ], $row );
					if ( $text !== '' ) {
						return $text;
					}
				}
				return '';
		}
		return '';
	}

	private static function acf_row( array $sub_fields, array $row ): string {
		foreach ( $sub_fields as $sub ) {
			if ( ! is_array( $sub ) || empty( $sub['name'] ) || str_starts_with( (string) $sub['name'], '_' ) ) {
				continue;
			}
			$value = $row[ $sub['key'] ?? '' ] ?? $row[ $sub['name'] ] ?? null;
			$text  = self::acf_walk( $sub, $value );
			if ( $text !== '' ) {
				return $text;
			}
		}
		return '';
	}

	/* ------------------------------------------------------------------ *
	 * Text helpers
	 * ------------------------------------------------------------------ */

	/** HTML/blocks/shortcodes to a single line of plain text. */
	public static function clean( string $html ): string {
		if ( trim( $html ) === '' ) {
			return '';
		}
		$text = has_blocks( $html ) ? excerpt_remove_blocks( $html ) : $html;
		$text = strip_shortcodes( $text );
		$text = preg_replace( '/\[\/?[a-zA-Z][\w-]*[^\]]*\]/', ' ', $text ) ?? $text;
		/* Keep words apart at block boundaries ("</p><p>"), but not around inline tags like <em>. */
		$text = preg_replace( '#<(/?(?:p|div|br|hr|li|ul|ol|dl|dt|dd|h[1-6]|table|tr|td|th|blockquote|pre|figure|figcaption|section|article|header|footer|aside|nav)\b)#i', ' <$1', $text ) ?? $text;
		$text = wp_strip_all_tags( $text );
		$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$text = preg_replace( '/[\s\x{00A0}]+/u', ' ', $text ) ?? $text;
		return trim( $text );
	}

	private static function trim_text( string $text, int $max = self::DESC_MAX ): string {
		if ( $text === '' || mb_strlen( $text ) <= $max ) {
			return $text;
		}
		$cut = mb_substr( $text, 0, $max );
		$cut = preg_replace( '/\s+\S*$/u', '', $cut ) ?? $cut;
		$cut = preg_replace( '/[\s,;:\-–—]+$/u', '', $cut ) ?? $cut;
		return $cut . '…';
	}

	private static function plain( string $text ): string {
		return trim( html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	}

	/* ------------------------------------------------------------------ *
	 * XML sitemap (WordPress core)
	 * ------------------------------------------------------------------ */

	public static function sitemap_providers( $provider, string $name ) {
		/* Taxonomies (categories, tags, custom) and author pages are never included. */
		return in_array( $name, array( 'taxonomies', 'users' ), true ) ? false : $provider;
	}

	public static function sitemap_post_types( array $types ): array {
		return array_intersect_key( $types, array_flip( (array) self::settings()['post_types'] ) );
	}

	public static function sitemap_query_args( array $args, string $post_type ): array {
		$args['has_password'] = false;
		$exclude              = self::noindex_ids();
		if ( $exclude ) {
			$args['post__not_in'] = array_merge( (array) ( $args['post__not_in'] ?? array() ), $exclude );
		}
		return $args;
	}

	/* ------------------------------------------------------------------ *
	 * llms.txt (virtual, cached, never written to disk)
	 * ------------------------------------------------------------------ */

	public static function llms( WP $wp ): void {
		if ( $wp->request !== 'llms.txt' ) {
			return;
		}
		if ( empty( self::settings()['llms'] ) || ! get_option( 'blog_public' ) ) {
			return; /* WordPress continues and returns its normal 404. */
		}
		$body = get_transient( 'ionseo_llms' );
		if ( ! is_string( $body ) ) {
			$body = self::build_llms();
			set_transient( 'ionseo_llms', $body, DAY_IN_SECONDS );
		}
		status_header( 200 );
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Robots-Tag: noindex' );
		echo $body; // phpcs:ignore WordPress.Security.EscapeOutput -- plain text response, sent with nosniff.
		exit;
	}

	private static function build_llms(): string {
		$out     = '# ' . self::md( self::plain( get_bloginfo( 'name' ) ) ) . "\n\n";
		$tagline = self::plain( get_bloginfo( 'description' ) );
		if ( $tagline !== '' ) {
			$out .= '> ' . self::md( $tagline ) . "\n\n";
		}
		$types   = self::public_types();
		$exclude = self::noindex_ids();

		foreach ( (array) self::settings()['post_types'] as $type ) {
			if ( ! isset( $types[ $type ] ) ) {
				continue;
			}
			$hierarchical = is_post_type_hierarchical( $type );
			$posts        = get_posts( array(
				'post_type'              => $type,
				'post_status'            => 'publish',
				'has_password'           => false,
				'posts_per_page'         => self::LLMS_MAX,
				'post__not_in'           => $exclude,
				'orderby'                => $hierarchical ? array( 'menu_order' => 'ASC', 'title' => 'ASC' ) : 'date',
				'order'                  => $hierarchical ? 'ASC' : 'DESC',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
			) );
			if ( ! $posts ) {
				continue;
			}
			$out .= '## ' . self::md( self::plain( $types[ $type ]->labels->name ) ) . "\n\n";
			foreach ( $posts as $post ) {
				$title = self::plain( $post->post_title );
				$line  = '- [' . self::md( $title !== '' ? $title : '#' . $post->ID ) . '](' . esc_url_raw( (string) get_permalink( $post ) ) . ')';
				$desc  = self::description_for_post( $post->ID );
				$out  .= $line . ( $desc !== '' ? ': ' . self::md( $desc ) : '' ) . "\n";
			}
			$out .= "\n";
		}
		return rtrim( $out ) . "\n";
	}

	private static function md( string $text ): string {
		return str_replace( array( "\r", "\n", '[', ']' ), array( ' ', ' ', '\[', '\]' ), $text );
	}

	/* ------------------------------------------------------------------ *
	 * Admin: meta box (always last on the edit screen)
	 * ------------------------------------------------------------------ */

	public static function meta_box_order( $post_type ): void {
		if ( is_string( $post_type ) ) {
			add_filter( 'get_user_option_meta-box-order_' . $post_type, array( self::class, 'force_last' ) );
		}
	}

	/** Drop our box from any user drag order, so it keeps its registered low position. */
	public static function force_last( $order ) {
		if ( ! is_array( $order ) ) {
			return $order;
		}
		foreach ( $order as $context => $ids ) {
			$order[ $context ] = implode( ',', array_diff( explode( ',', (string) $ids ), array( 'ionseo' ) ) );
		}
		return $order;
	}

	/* Registered last, in the last context ("advanced"), at low priority: below ACF and other boxes. */
	public static function add_meta_box( $post_type, $context ): void {
		if ( $context !== 'advanced' || ! is_string( $post_type ) || ! isset( self::public_types()[ $post_type ] ) ) {
			return;
		}
		add_meta_box( 'ionseo', __( 'SEO', 'ionic-seo' ), array( self::class, 'render_meta_box' ), $post_type, 'advanced', 'low' );
	}

	public static function render_meta_box( WP_Post $post ): void {
		wp_nonce_field( 'ionseo_save_' . $post->ID, 'ionseo_nonce' );

		$title    = (string) get_post_meta( $post->ID, self::META_TITLE, true );
		$desc     = (string) get_post_meta( $post->ID, self::META_DESC, true );
		$noindex  = self::is_noindex( $post->ID );
		$site     = self::plain( get_bloginfo( 'name' ) );

		if ( (int) get_option( 'page_on_front' ) === $post->ID ) {
			$tagline  = self::plain( get_bloginfo( 'description' ) );
			$ph_title = $tagline !== '' ? $site . ' – ' . $tagline : $site;
		} else {
			$ph_title = ( $post->post_title !== '' ? self::plain( $post->post_title ) : __( '(no title)', 'ionic-seo' ) ) . ' – ' . $site;
		}
		$ph_desc = self::description_for_post( $post->ID, false );
		?>
		<p>
			<label for="ionseo-title"><strong><?php esc_html_e( 'SEO title', 'ionic-seo' ); ?></strong></label><br>
			<input type="text" id="ionseo-title" name="ionseo_title" class="widefat" value="<?php echo esc_attr( $title ); ?>" placeholder="<?php echo esc_attr( $ph_title ); ?>" aria-describedby="ionseo-title-help">
			<span id="ionseo-title-help" class="description"><?php esc_html_e( 'Full title shown in search results and the browser tab. Leave blank to use the default shown in grey.', 'ionic-seo' ); ?></span>
		</p>
		<p>
			<label for="ionseo-desc"><strong><?php esc_html_e( 'Meta description', 'ionic-seo' ); ?></strong></label><br>
			<textarea id="ionseo-desc" name="ionseo_desc" class="widefat" rows="3" placeholder="<?php echo esc_attr( $ph_desc ); ?>" aria-describedby="ionseo-desc-help"><?php echo esc_textarea( $desc ); ?></textarea>
			<span id="ionseo-desc-help" class="description"><?php
				echo $ph_desc !== ''
					? esc_html__( 'Aim for about 155 characters. Leave blank to use the automatic description shown in grey.', 'ionic-seo' )
					: esc_html__( 'Aim for about 155 characters. No text was found on this page to generate one automatically, so adding a description is recommended.', 'ionic-seo' );
			?></span>
		</p>
		<p>
			<input type="checkbox" id="ionseo-noindex" name="ionseo_noindex" value="1" <?php checked( $noindex ); ?> aria-describedby="ionseo-noindex-help">
			<label for="ionseo-noindex"><?php esc_html_e( 'Hide from search engines (noindex) and the XML sitemap', 'ionic-seo' ); ?></label><br>
			<span id="ionseo-noindex-help" class="description"><?php esc_html_e( 'Use for thank-you pages, internal pages or anything that should not appear in search results.', 'ionic-seo' ); ?></span>
		</p>
		<?php
	}

	public static function save_meta( int $post_id, WP_Post $post ): void {
		if ( ! isset( $_POST['ionseo_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ionseo_nonce'] ) ), 'ionseo_save_' . $post_id ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		foreach ( array( 'ionseo_title' => self::META_TITLE, 'ionseo_desc' => self::META_DESC ) as $field => $key ) {
			$value = sanitize_text_field( wp_unslash( $_POST[ $field ] ?? '' ) );
			$value !== '' ? update_post_meta( $post_id, $key, $value ) : delete_post_meta( $post_id, $key );
		}

		isset( $_POST['ionseo_noindex'] ) ? update_post_meta( $post_id, self::META_NOINDEX, '1' ) : delete_post_meta( $post_id, self::META_NOINDEX );
		self::flush();
	}

	/* ------------------------------------------------------------------ *
	 * Admin: settings page
	 * ------------------------------------------------------------------ */

	public static function register_setting(): void {
		register_setting( 'ionseo', self::OPTION, array(
			'type'              => 'array',
			'sanitize_callback' => array( self::class, 'sanitize' ),
			'default'           => self::DEFAULTS,
			'show_in_rest'      => false,
		) );
	}

	public static function sanitize( $input ): array {
		$input   = is_array( $input ) ? $input : array();
		$current = self::settings();
		$types   = array_keys( self::public_types() );
		$out     = array();

		$out['enabled'] = empty( $input['enabled'] ) ? 0 : 1;

		/* While turned off, the page shows only the on/off switch: keep every other saved value. */
		if ( empty( $input['full_form'] ) ) {
			return array_merge( $current, $out );
		}

		$out['post_types'] = array_values( array_intersect( $types, array_map( 'sanitize_key', (array) ( $input['post_types'] ?? array() ) ) ) );
		$out['llms']       = empty( $input['llms'] ) ? 0 : 1;
		$out['og']         = empty( $input['og'] ) ? 0 : 1;
		$out['og_image']   = esc_url_raw( trim( (string) ( $input['og_image'] ?? '' ) ) );

		/* Home fields are only shown when the front page lists posts; keep saved values otherwise. */
		$out['home_title'] = isset( $input['home_title'] ) ? sanitize_text_field( (string) $input['home_title'] ) : $current['home_title'];
		$out['home_desc']  = isset( $input['home_desc'] ) ? sanitize_text_field( (string) $input['home_desc'] ) : $current['home_desc'];

		$type               = (string) ( $input['schema_type'] ?? '' );
		$out['schema_type'] = in_array( $type, self::SCHEMA_TYPES, true ) ? $type : '';
		foreach ( array( 'org_name', 'org_street', 'org_city', 'org_region', 'org_postal', 'org_phone' ) as $key ) {
			$out[ $key ] = sanitize_text_field( (string) ( $input[ $key ] ?? '' ) );
		}

		/* Accept either the code or the whole <meta> tag pasted from Search Console. */
		$gsc = trim( (string) ( $input['gsc'] ?? '' ) );
		if ( preg_match( '/content=["\']([^"\']+)["\']/i', $gsc, $m ) ) {
			$gsc = $m[1];
		}
		$out['gsc'] = preg_replace( '/[^A-Za-z0-9_\-]/', '', $gsc ) ?? '';

		return $out;
	}

	public static function menu(): void {
		add_options_page( __( 'IonicNet SEO', 'ionic-seo' ), __( 'SEO', 'ionic-seo' ), 'manage_options', 'ionic-seo', array( self::class, 'render_settings' ) );
	}

	public static function action_links( array $links ): array {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=ionic-seo' ) ) . '">' . esc_html__( 'Settings', 'ionic-seo' ) . '</a>' );
		return $links;
	}

	public static function render_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s      = self::settings();
		$name   = self::OPTION;
		$public = (bool) get_option( 'blog_public' );
		$static = get_option( 'show_on_front' ) === 'page' && (int) get_option( 'page_on_front' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'IonicNet SEO', 'ionic-seo' ); ?></h1>
			<?php self::import_notice(); ?>
			<form method="post" action="options.php">
				<?php settings_fields( 'ionseo' ); ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Status', 'ionic-seo' ); ?></th>
						<td>
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[enabled]" value="1" <?php checked( $s['enabled'], 1 ); ?> aria-describedby="ionseo-enabled-help"> <?php esc_html_e( 'Use IonicNet SEO on this site', 'ionic-seo' ); ?></label>
							<p class="description" id="ionseo-enabled-help"><?php esc_html_e( 'Turn this off if the site uses another SEO plugin. Titles, descriptions, sitemap changes, llms.txt and the SEO box on edit screens all stop, but everything already entered is kept and comes back if this is turned on again.', 'ionic-seo' ); ?></p>
						</td>
					</tr>
				</table>

				<?php if ( ! $s['enabled'] ) : ?>
					<div class="notice notice-info inline"><p><?php esc_html_e( 'IonicNet SEO is turned off. Turn it on and save to see the rest of the settings.', 'ionic-seo' ); ?></p></div>
				<?php else : ?>
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>[full_form]" value="1">

				<h2><?php esc_html_e( 'XML sitemap', 'ionic-seo' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Include in sitemap', 'ionic-seo' ); ?></th>
						<td>
							<fieldset aria-describedby="ionseo-types-help">
								<legend class="screen-reader-text"><?php esc_html_e( 'Include in sitemap', 'ionic-seo' ); ?></legend>
								<?php foreach ( self::public_types() as $slug => $type ) : ?>
									<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[post_types][]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( in_array( $slug, (array) $s['post_types'], true ) ); ?>> <?php echo esc_html( $type->labels->name ); ?> <code><?php echo esc_html( $slug ); ?></code></label><br>
								<?php endforeach; ?>
							</fieldset>
							<p class="description" id="ionseo-types-help"><?php esc_html_e( 'Categories, tags, other taxonomies, date archives and author pages are never included. Items marked noindex are left out automatically.', 'ionic-seo' ); ?></p>
							<?php if ( $public ) : ?>
								<p><a href="<?php echo esc_url( get_sitemap_url( 'index' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View sitemap (opens in a new tab)', 'ionic-seo' ); ?></a></p>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'llms.txt', 'ionic-seo' ); ?></th>
						<td>
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[llms]" value="1" <?php checked( $s['llms'], 1 ); ?> aria-describedby="ionseo-llms-help"> <?php esc_html_e( 'Serve /llms.txt for AI tools', 'ionic-seo' ); ?></label>
							<p class="description" id="ionseo-llms-help"><?php esc_html_e( 'Lists the same content as the sitemap, with titles and descriptions, in Markdown. Requires pretty permalinks.', 'ionic-seo' ); ?></p>
							<?php if ( $public && $s['llms'] ) : ?>
								<p><a href="<?php echo esc_url( home_url( '/llms.txt' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View llms.txt (opens in a new tab)', 'ionic-seo' ); ?></a></p>
							<?php endif; ?>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Home page', 'ionic-seo' ); ?></h2>
				<?php if ( $static ) : ?>
					<p><?php
						printf(
							/* translators: %s: link to edit the front page */
							esc_html__( 'Your front page is a static page. Set its title and description in the SEO box when %s.', 'ionic-seo' ),
							'<a href="' . esc_url( (string) get_edit_post_link( (int) get_option( 'page_on_front' ) ) ) . '">' . esc_html__( 'editing that page', 'ionic-seo' ) . '</a>'
						);
					?></p>
				<?php else : ?>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="ionseo-home-title"><?php esc_html_e( 'Home title', 'ionic-seo' ); ?></label></th>
							<td><input type="text" id="ionseo-home-title" name="<?php echo esc_attr( $name ); ?>[home_title]" class="regular-text" value="<?php echo esc_attr( $s['home_title'] ); ?>" placeholder="<?php echo esc_attr( self::plain( get_bloginfo( 'name' ) ) ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><label for="ionseo-home-desc"><?php esc_html_e( 'Home description', 'ionic-seo' ); ?></label></th>
							<td><textarea id="ionseo-home-desc" name="<?php echo esc_attr( $name ); ?>[home_desc]" class="large-text" rows="3" placeholder="<?php echo esc_attr( self::plain( get_bloginfo( 'description' ) ) ); ?>"><?php echo esc_textarea( $s['home_desc'] ); ?></textarea></td>
						</tr>
					</table>
				<?php endif; ?>

				<h2><?php esc_html_e( 'Social sharing', 'ionic-seo' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Open Graph', 'ionic-seo' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[og]" value="1" <?php checked( $s['og'], 1 ); ?>> <?php esc_html_e( 'Output Open Graph and Twitter card tags', 'ionic-seo' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><label for="ionseo-og-image"><?php esc_html_e( 'Default share image URL', 'ionic-seo' ); ?></label></th>
						<td>
							<input type="url" id="ionseo-og-image" name="<?php echo esc_attr( $name ); ?>[og_image]" class="large-text" value="<?php echo esc_attr( $s['og_image'] ); ?>" aria-describedby="ionseo-og-image-help">
							<p class="description" id="ionseo-og-image-help"><?php esc_html_e( 'Used when a page has no featured image. Copy the file URL from the Media Library (1200 × 630 recommended). If empty, the site logo or site icon is used.', 'ionic-seo' ); ?></p>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Organization schema', 'ionic-seo' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="ionseo-schema-type"><?php esc_html_e( 'Type', 'ionic-seo' ); ?></label></th>
						<td>
							<select id="ionseo-schema-type" name="<?php echo esc_attr( $name ); ?>[schema_type]" aria-describedby="ionseo-schema-help">
								<?php foreach ( self::SCHEMA_TYPES as $type ) : ?>
									<option value="<?php echo esc_attr( $type ); ?>" <?php selected( $s['schema_type'], $type ); ?>><?php echo esc_html( $type !== '' ? $type : __( 'None', 'ionic-seo' ) ); ?></option>
								<?php endforeach; ?>
							</select>
							<p class="description" id="ionseo-schema-help"><?php esc_html_e( 'Structured data added to the home page only. The logo comes from the theme logo or site icon.', 'ionic-seo' ); ?></p>
						</td>
					</tr>
					<?php
					$fields = array(
						'org_name'   => array( __( 'Name', 'ionic-seo' ), self::plain( get_bloginfo( 'name' ) ) ),
						'org_street' => array( __( 'Street address', 'ionic-seo' ), '' ),
						'org_city'   => array( __( 'City', 'ionic-seo' ), '' ),
						'org_region' => array( __( 'State', 'ionic-seo' ), '' ),
						'org_postal' => array( __( 'ZIP code', 'ionic-seo' ), '' ),
						'org_phone'  => array( __( 'Phone', 'ionic-seo' ), '' ),
					);
					foreach ( $fields as $key => $field ) :
						$id = 'ionseo-' . str_replace( '_', '-', $key );
						?>
						<tr>
							<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $field[0] ); ?></label></th>
							<td><input type="<?php echo $key === 'org_phone' ? 'tel' : 'text'; ?>" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name . '[' . $key . ']' ); ?>" class="regular-text" value="<?php echo esc_attr( $s[ $key ] ); ?>" placeholder="<?php echo esc_attr( $field[1] ); ?>"></td>
						</tr>
					<?php endforeach; ?>
				</table>

				<h2><?php esc_html_e( 'Search Console', 'ionic-seo' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="ionseo-gsc"><?php esc_html_e( 'Google verification code', 'ionic-seo' ); ?></label></th>
						<td>
							<input type="text" id="ionseo-gsc" name="<?php echo esc_attr( $name ); ?>[gsc]" class="regular-text" value="<?php echo esc_attr( $s['gsc'] ); ?>" aria-describedby="ionseo-gsc-help">
							<p class="description" id="ionseo-gsc-help"><?php esc_html_e( 'Paste the code or the whole meta tag from Search Console. Not needed if the site is verified by DNS.', 'ionic-seo' ); ?></p>
						</td>
					</tr>
				</table>

				<?php endif; ?>

				<?php submit_button(); ?>
			</form>
			<?php if ( $s['enabled'] ) { self::render_import(); } ?>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ *
	 * Admin: import from another SEO plugin
	 * ------------------------------------------------------------------ */

	/** Fetch meta rows for the given keys on public post types: [ post_id => [ meta_key => value ] ]. */
	private static function meta_rows( array $keys ): array {
		global $wpdb;
		$types = array_keys( self::public_types() );
		if ( ! $types ) {
			return array();
		}
		$key_in  = implode( ',', array_fill( 0, count( $keys ), '%s' ) );
		$type_in = implode( ',', array_fill( 0, count( $types ), '%s' ) );
		$rows    = $wpdb->get_results( $wpdb->prepare(
			"SELECT pm.post_id, pm.meta_key, pm.meta_value FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key IN ($key_in) AND p.post_type IN ($type_in) AND p.post_status NOT IN ('auto-draft','trash') AND pm.meta_value <> ''",
			array_merge( $keys, $types )
		) );
		$out = array();
		foreach ( (array) $rows as $row ) {
			$out[ (int) $row->post_id ][ $row->meta_key ] = maybe_unserialize( $row->meta_value );
		}
		return $out;
	}

	private static function aioseo_table(): string {
		global $wpdb;
		$table = $wpdb->prefix . 'aioseo_posts';
		return $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) === $table ? $table : '';
	}

	/**
	 * Normalize a source plugin's data.
	 *
	 * @return array<int, array{title:string, desc:string, noindex:bool}>
	 */
	private static function source_data( string $source ): array {
		global $wpdb;
		$out = array();

		switch ( $source ) {
			case 'yoast':
				foreach ( self::meta_rows( array( '_yoast_wpseo_title', '_yoast_wpseo_metadesc', '_yoast_wpseo_meta-robots-noindex' ) ) as $id => $m ) {
					$out[ $id ] = array(
						'title'   => (string) ( $m['_yoast_wpseo_title'] ?? '' ),
						'desc'    => (string) ( $m['_yoast_wpseo_metadesc'] ?? '' ),
						'noindex' => ( $m['_yoast_wpseo_meta-robots-noindex'] ?? '' ) === '1',
					);
				}
				break;

			case 'rankmath':
				foreach ( self::meta_rows( array( 'rank_math_title', 'rank_math_description', 'rank_math_robots' ) ) as $id => $m ) {
					$out[ $id ] = array(
						'title'   => (string) ( $m['rank_math_title'] ?? '' ),
						'desc'    => (string) ( $m['rank_math_description'] ?? '' ),
						'noindex' => is_array( $m['rank_math_robots'] ?? null ) && in_array( 'noindex', $m['rank_math_robots'], true ),
					);
				}
				break;

			case 'slim':
				foreach ( self::meta_rows( array( 'slim_seo' ) ) as $id => $m ) {
					$data       = is_array( $m['slim_seo'] ?? null ) ? $m['slim_seo'] : array();
					$out[ $id ] = array(
						'title'   => (string) ( $data['title'] ?? '' ),
						'desc'    => (string) ( $data['description'] ?? '' ),
						'noindex' => ! empty( $data['noindex'] ),
					);
				}
				break;

			case 'aioseo':
				/* Version 4+ keeps its data in its own table; version 3 used post meta. */
				$table = self::aioseo_table();
				$types = array_keys( self::public_types() );
				if ( $table && $types ) {
					$type_in = implode( ',', array_fill( 0, count( $types ), '%s' ) );
					$rows    = $wpdb->get_results( $wpdb->prepare(
						"SELECT a.post_id, a.title, a.description, a.robots_default, a.robots_noindex FROM {$table} a INNER JOIN {$wpdb->posts} p ON p.ID = a.post_id WHERE p.post_type IN ($type_in) AND p.post_status NOT IN ('auto-draft','trash')",
						$types
					) );
					foreach ( (array) $rows as $row ) {
						$out[ (int) $row->post_id ] = array(
							'title'   => (string) $row->title,
							'desc'    => (string) $row->description,
							'noindex' => empty( $row->robots_default ) && ! empty( $row->robots_noindex ),
						);
					}
				}
				foreach ( self::meta_rows( array( '_aioseop_title', '_aioseop_description', '_aioseop_noindex' ) ) as $id => $m ) {
					if ( isset( $out[ $id ] ) ) {
						continue;
					}
					$out[ $id ] = array(
						'title'   => (string) ( $m['_aioseop_title'] ?? '' ),
						'desc'    => (string) ( $m['_aioseop_description'] ?? '' ),
						'noindex' => ( $m['_aioseop_noindex'] ?? '' ) === 'on',
					);
				}
				break;
		}

		return array_filter( $out, static fn( array $d ): bool => $d['title'] !== '' || $d['desc'] !== '' || $d['noindex'] );
	}

	/** Replace the common template variables; null when unsupported variables remain. */
	private static function convert_vars( string $text, int $post_id, string $source ): ?string {
		$sep   = '–';
		$title = self::plain( get_post_field( 'post_title', $post_id ) );
		$site  = self::plain( get_bloginfo( 'name' ) );
		$tag   = self::plain( get_bloginfo( 'description' ) );

		$map = match ( $source ) {
			'yoast'    => array( '%%title%%' => $title, '%%sitename%%' => $site, '%%sitedesc%%' => $tag, '%%sep%%' => $sep, '%%page%%' => '', '%%pagenumber%%' => '', '%%pagetotal%%' => '' ),
			'rankmath' => array( '%title%' => $title, '%sitename%' => $site, '%sitedesc%' => $tag, '%sep%' => $sep, '%page%' => '' ),
			'aioseo'   => array( '#post_title' => $title, '#site_title' => $site, '#tagline' => $tag, '#separator_sa' => $sep ),
			'slim'     => array( '{{post.title}}' => $title, '{{site.title}}' => $site, '{{site.description}}' => $tag, '{{sep}}' => $sep, '{{page}}' => '' ),
			default    => array(),
		};
		if ( $source === 'slim' ) {
			$text = preg_replace( '/\{\{\s*([a-z._]+)\s*\}\}/i', '{{$1}}', $text ) ?? $text;
		}
		$text = strtr( $text, $map );
		if ( preg_match( self::LEFTOVER_VARS, $text ) ) {
			return null;
		}
		$text = self::plain( preg_replace( '/\s+/u', ' ', $text ) ?? $text );
		return trim( preg_replace( '/^(?:\s*–)+\s*|\s*(?:–\s*)+$/u', '', $text ) ?? $text );
	}

	/** @return array{titles:int, descs:int, noindex:int, kept:int, skipped:int} */
	private static function import( string $source, bool $overwrite ): array {
		$count = array( 'titles' => 0, 'descs' => 0, 'noindex' => 0, 'kept' => 0, 'skipped' => 0 );
		$site  = self::plain( get_bloginfo( 'name' ) );

		foreach ( self::source_data( $source ) as $id => $data ) {
			foreach ( array( 'title' => self::META_TITLE, 'desc' => self::META_DESC ) as $field => $key ) {
				if ( $data[ $field ] === '' ) {
					continue;
				}
				if ( ! $overwrite && get_post_meta( $id, $key, true ) !== '' ) {
					++$count['kept'];
					continue;
				}
				$value = self::convert_vars( $data[ $field ], $id, $source );
				if ( $value === null || $value === '' ) {
					++$count['skipped'];
					continue;
				}
				$value = sanitize_text_field( $value );
				/* A title identical to the default adds nothing. */
				if ( $field === 'title' && $value === self::plain( get_post_field( 'post_title', $id ) ) . ' – ' . $site ) {
					continue;
				}
				update_post_meta( $id, $key, $value );
				++$count[ $field === 'title' ? 'titles' : 'descs' ];
			}
			if ( $data['noindex'] && get_post_meta( $id, self::META_NOINDEX, true ) !== '1' ) {
				update_post_meta( $id, self::META_NOINDEX, '1' );
				++$count['noindex'];
			}
		}
		self::flush();
		return $count;
	}

	public static function handle_import(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'ionic-seo' ), 403 );
		}
		check_admin_referer( 'ionseo_import' );

		$source = sanitize_key( wp_unslash( $_POST['ionseo_source'] ?? '' ) );
		if ( ! isset( self::SOURCES[ $source ] ) ) {
			wp_die( esc_html__( 'Unknown import source.', 'ionic-seo' ), 400 );
		}
		wp_raise_memory_limit( 'admin' );
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 300 );
		}
		$count = self::import( $source, ! empty( $_POST['ionseo_overwrite'] ) );

		wp_safe_redirect( add_query_arg( array( 'page' => 'ionic-seo', 'ionseo_imported' => $source ) + $count, admin_url( 'options-general.php' ) ) );
		exit;
	}

	private static function render_import(): void {
		$found = array();
		foreach ( self::SOURCES as $key => $label ) {
			$items = count( self::source_data( $key ) );
			if ( $items ) {
				$found[ $key ] = sprintf( '%s (%s)', $label, sprintf( _n( '%s item', '%s items', $items, 'ionic-seo' ), number_format_i18n( $items ) ) );
			}
		}
		?>
		<hr>
		<h2><?php esc_html_e( 'Import from another SEO plugin', 'ionic-seo' ); ?></h2>
		<p><?php esc_html_e( 'Copies titles, descriptions and noindex settings into IonicNet SEO. The other plugin can be deactivated first, because its data stays in the database. Run the import once, check a few pages, then delete the old plugin.', 'ionic-seo' ); ?></p>
		<?php if ( ! $found ) : ?>
			<p><em><?php esc_html_e( 'No data from Yoast SEO, All in One SEO, Slim SEO or Rank Math was found.', 'ionic-seo' ); ?></em></p>
			<?php return; ?>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ionseo_import">
			<?php wp_nonce_field( 'ionseo_import' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Import from', 'ionic-seo' ); ?></th>
					<td>
						<fieldset>
							<legend class="screen-reader-text"><?php esc_html_e( 'Import from', 'ionic-seo' ); ?></legend>
							<?php $first = true; foreach ( $found as $key => $label ) : ?>
								<label><input type="radio" name="ionseo_source" value="<?php echo esc_attr( $key ); ?>" <?php checked( $first ); ?>> <?php echo esc_html( $label ); ?></label><br>
							<?php $first = false; endforeach; ?>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Existing values', 'ionic-seo' ); ?></th>
					<td>
						<label><input type="checkbox" name="ionseo_overwrite" value="1" aria-describedby="ionseo-overwrite-help"> <?php esc_html_e( 'Overwrite titles and descriptions already set in IonicNet SEO', 'ionic-seo' ); ?></label>
						<p class="description" id="ionseo-overwrite-help"><?php esc_html_e( 'Values that use template variables other than the title, site name, tagline and separator are skipped, so those pages fall back to the automatic description.', 'ionic-seo' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Import', 'ionic-seo' ), 'secondary' ); ?>
		</form>
		<?php
	}

	private static function import_notice(): void {
		$source = isset( $_GET['ionseo_imported'] ) ? sanitize_key( wp_unslash( $_GET['ionseo_imported'] ) ) : '';
		if ( ! isset( self::SOURCES[ $source ] ) ) {
			return;
		}
		$n = static fn( string $k ): string => number_format_i18n( absint( $_GET[ $k ] ?? 0 ) );
		printf(
			'<div class="notice notice-success"><p>%s</p></div>',
			esc_html( sprintf(
				/* translators: 1: plugin name, 2-6: numbers */
				__( 'Imported from %1$s: %2$s titles, %3$s descriptions, %4$s noindex settings. Kept existing: %5$s. Skipped (unsupported template variables): %6$s.', 'ionic-seo' ),
				self::SOURCES[ $source ], $n( 'titles' ), $n( 'descs' ), $n( 'noindex' ), $n( 'kept' ), $n( 'skipped' )
			) )
		);
	}

	/* ------------------------------------------------------------------ *
	 * Admin: notices
	 * ------------------------------------------------------------------ */

	public static function notices(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! get_option( 'blog_public' ) ) {
			printf(
				'<div class="notice notice-error"><p><strong>%s</strong> %s <a href="%s">%s</a></p></div>',
				esc_html__( 'Search engines are blocked.', 'ionic-seo' ),
				esc_html__( '"Discourage search engines from indexing this site" is turned on, so this site will not appear in search results. The sitemap and llms.txt are also off.', 'ionic-seo' ),
				esc_url( admin_url( 'options-reading.php' ) ),
				esc_html__( 'Change in Settings → Reading', 'ionic-seo' )
			);
		}
		/* Two SEO tools at once means duplicate titles, descriptions and sitemaps. */
		$other = self::other_seo_plugin();
		if ( $other !== '' && self::enabled() ) {
			printf(
				'<div class="notice notice-warning"><p><strong>%s</strong> %s</p><p><a class="button button-primary" href="%s">%s</a> <a class="button" href="%s">%s</a></p></div>',
				esc_html__( 'Another SEO plugin was detected.', 'ionic-seo' ),
				esc_html( sprintf(
					/* translators: %s: plugin name */
					__( '%s and IonicNet SEO are both active, which creates duplicate titles, descriptions and sitemaps. Only one should be used: turn IonicNet SEO off, or deactivate %s.', 'ionic-seo' ),
					$other,
					$other
				) ),
				esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ionseo_disable' ), 'ionseo_disable' ) ),
				esc_html__( 'Turn off IonicNet SEO', 'ionic-seo' ),
				esc_url( admin_url( 'plugins.php' ) ),
				/* translators: %s: plugin name */
				esc_html( sprintf( __( 'Go to Plugins to deactivate %s', 'ionic-seo' ), $other ) )
			);
		}
		if ( ! self::enabled() && $other === '' && get_current_screen()?->id === 'settings_page_ionic-seo' ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'No other SEO plugin is active, and IonicNet SEO is turned off, so this site has no SEO titles, descriptions or sitemap control.', 'ionic-seo' ) . '</p></div>';
		}
	}

	public static function handle_disable(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'ionic-seo' ), 403 );
		}
		check_admin_referer( 'ionseo_disable' );
		$settings            = get_option( self::OPTION, array() );
		$settings            = is_array( $settings ) ? $settings : array();
		$settings['enabled'] = 0;
		update_option( self::OPTION, $settings ); /* No full_form flag, so the sanitizer keeps every other value. */
		wp_safe_redirect( admin_url( 'options-general.php?page=ionic-seo' ) );
		exit;
	}

	/* ------------------------------------------------------------------ *
	 * Uninstall (delete in Plugins screen): remove settings and SEO fields
	 * ------------------------------------------------------------------ */

	public static function uninstall(): void {
		delete_option( self::OPTION );
		foreach ( array( self::META_TITLE, self::META_DESC, self::META_NOINDEX ) as $key ) {
			delete_post_meta_by_key( $key );
		}
		delete_transient( 'ionseo_llms' );
		delete_transient( 'ionseo_noindex_ids' );
	}
}

/* Plugin mode only: deleting the plugin from the Plugins screen removes its settings and SEO fields. */
if ( Ionic_SEO::is_plugin() ) {
	register_activation_hook( __FILE__, static function (): void {
		register_uninstall_hook( __FILE__, array( 'Ionic_SEO', 'uninstall' ) );
	} );
}

Ionic_SEO::init();
