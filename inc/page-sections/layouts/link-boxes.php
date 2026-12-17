<?php
/**
 * Page Sections layout: Link Boxes (the whole box is one link).
 *
 * The <a> wraps everything: image, title and short text. No CSS stretching.
 * The image is decorative (alt=""); the link's name comes from the title and text inside it.
 * The short text only allows <br>, so there can never be a link inside the link.
 *
 * Variables: $row, $post_id, $index.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$items = array_filter( (array) ( $row['ps_items'] ?? [] ), function ( $item ) {
	return '' !== trim( (string) ( $item['ps_item_title'] ?? '' ) ) && '' !== ionic_ps_item_link( $item )['url'];
} );
if ( ! $items ) {
	return;
}

$level = ionic_ps_levels( (string) ( $row['ps_title'] ?? '' ) )['item'];
$col   = ionic_ps_per_row_class( $row['ps_per_row'] ?? 4, 'links' );
$close = ionic_ps_open( $row, $post_id, $index, 'ion-ps-linkboxes' );
?>
<div class="ion-row ion-gx-lg-5">
	<?php foreach ( array_values( $items ) as $i => $item ) : ?>
		<?php $link = ionic_ps_item_link( $item ); ?>
 <div class="<?php echo esc_attr( $col ); ?> ion-mb-5 box-<?php echo (int) $i + 1; ?>">
  <a class="cbi-link ion-ps-linkbox hvr-float"<?php echo ionic_ps_link_attrs( $link ); ?>>
		<?php if ( ! empty( $item['ps_image'] ) ) : ?>
   <div class="cbi-img"><?php echo wp_get_attachment_image( (int) $item['ps_image'], 'full', false, [ 'alt' => '', 'loading' => 'lazy' ] ); ?></div>
		<?php endif; ?>
   <div class="b_info">
    <h<?php echo (int) $level; ?> class="b_title"><?php echo esc_html( $item['ps_item_title'] ); ?></h<?php echo (int) $level; ?>>
		<?php if ( '' !== trim( (string) ( $item['ps_text'] ?? '' ) ) ) : ?>
    <p><?php echo wp_kses( (string) $item['ps_text'], [ 'br' => [] ] ); ?></p>
		<?php endif; ?>
		<?php echo ionic_ps_new_tab_note( $link ); ?>
   </div>
  </a>
 </div>
	<?php endforeach; ?>
</div>
<?php
echo $close;
