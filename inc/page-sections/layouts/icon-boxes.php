<?php
/**
 * Page Sections layout: Icon Boxes (11/14/26).
 * Full-width boxes, one per row, in the Card Boxes style (.ion-box-card): the icon on the left (a round icon like the
 * tab icons, larger: up to 10rem), the title and content on the right, 1.5rem apart. Not a link.
 * The icon is decorative (empty alt, aria-hidden); the title names the box.
 * Styles: page-sections.css (.ion-icon-box). Variables: $row, $post_id, $index.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$items = array_filter( (array) ( $row['ps_items'] ?? [] ), function ( $item ) {
	return '' !== trim( (string) ( $item['ps_item_title'] ?? '' ) ) || '' !== trim( (string) ( $item['ps_content'] ?? '' ) );
} );
if ( ! $items ) {
	return;
}

$level = ionic_ps_levels( (string) ( $row['ps_title'] ?? '' ) )['item'];
$close = ionic_ps_open( $row, $post_id, $index, 'ion-ps-icon-boxes' );
?>
<div class="ion-icon-boxes">
	<?php foreach ( array_values( $items ) as $i => $item ) : ?>
 <div class="ion-box-card ion-icon-box icon-box-<?php echo (int) $i + 1; ?>">
		<?php if ( ! empty( $item['ps_image'] ) ) : ?>
  <span class="ion-icon-box__icon"><?php echo wp_get_attachment_image( (int) $item['ps_image'], 'full', false, [ 'alt' => '', 'aria-hidden' => 'true', 'loading' => 'lazy' ] ); ?></span>
		<?php endif; ?>
  <div class="ion-icon-box__body">
		<?php if ( '' !== trim( (string) ( $item['ps_item_title'] ?? '' ) ) ) : ?>
   <h<?php echo (int) $level; ?> class="ion-box-card__title"><?php echo wp_kses_post( $item['ps_item_title'] ); ?></h<?php echo (int) $level; ?>>
		<?php endif; ?>
		<?php if ( '' !== trim( (string) ( $item['ps_content'] ?? '' ) ) ) : ?>
   <div class="ion-box-card__content"><?php echo $item['ps_content']; // Editor HTML (formatted by ACF), as in Card Boxes. ?></div>
		<?php endif; ?>
  </div>
 </div>
	<?php endforeach; ?>
</div>
<?php
echo $close;
