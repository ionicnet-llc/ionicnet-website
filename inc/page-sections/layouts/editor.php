<?php
/**
 * Page Sections layout: Content Editor (title + anchor + editor).
 * Uses the existing text block styles (.text-block, .text-block-title).
 * Variables: $row, $post_id, $index.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$title   = trim( (string) ( $row['ps_title'] ?? '' ) );
$content = (string) ( $row['ps_content'] ?? '' );
if ( '' === $title && '' === trim( $content ) ) {
	return;
}

$anchor     = ionic_ps_id( $post_id, "s{$index}" );
$heading_id = 'ion-ps-h-' . $post_id . '-' . $index;
$tag        = '' !== $title ? 'section' : 'div';
?>
<<?php echo $tag; ?> class="ion-ps ion-ps-editor text-block ion-mt-0"<?php echo '' !== $anchor ? ' id="' . esc_attr( $anchor ) . '"' : ''; ?><?php echo '' !== $title ? ' aria-labelledby="' . esc_attr( $heading_id ) . '"' : ''; ?>>
	<?php if ( '' !== $title ) : ?>
 <h2 class="text-block-title" id="<?php echo esc_attr( $heading_id ); ?>"><?php echo wp_kses_post( $title ); ?></h2>
	<?php endif; ?>
 <?php echo $content; // Editor HTML (formatted by ACF): kept as entered so embeds/iframes still work. ?>
</<?php echo $tag; ?>>
