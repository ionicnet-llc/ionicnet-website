<?php
/**
 * Page Sections layout: Card Boxes (image + title + content, not a link).
 * Uses the existing Branch Cards styles (.ion-box-card).
 * Variables: $row, $post_id, $index.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$items = array_filter( (array) ( $row['ps_items'] ?? [] ), function ( $item ) {
	return '' !== trim( (string) ( $item['ps_item_title'] ?? '' ) ) || '' !== trim( (string) ( $item['ps_content'] ?? '' ) ) || ! empty( $item['ps_image'] );
} );
if ( ! $items ) {
	return;
}

$level = ionic_ps_levels( (string) ( $row['ps_title'] ?? '' ) )['item'];
$col   = ionic_ps_per_row_class( $row['ps_per_row'] ?? 4 );
$close = ionic_ps_open( $row, $post_id, $index, 'ion-ps-cards ion-box-cards' );
?>
<div class="ion-row ion-gx-3 ion-gx-xl-4">
	<?php foreach ( array_values( $items ) as $i => $item ) : ?>
 <div class="<?php echo esc_attr( $col ); ?> ion-mb-4 card-<?php echo (int) $i + 1; ?>">
  <div class="ion-box-card">
		<?php if ( ! empty( $item['ps_image'] ) ) : ?>
   <div class="ion-box-card__image ion-mb-4"><?php echo wp_get_attachment_image( (int) $item['ps_image'], 'full', false, [ 'class' => 'ion-box-card__img', 'loading' => 'lazy' ] ); ?></div>
		<?php endif; ?>
		<?php if ( '' !== trim( (string) ( $item['ps_item_title'] ?? '' ) ) ) : ?>
   <h<?php echo (int) $level; ?> class="ion-box-card__title"><?php echo wp_kses_post( $item['ps_item_title'] ); ?></h<?php echo (int) $level; ?>>
		<?php endif; ?>
		<?php if ( '' !== trim( (string) ( $item['ps_content'] ?? '' ) ) ) : ?>
   <div class="ion-box-card__content"><?php echo $item['ps_content']; // Editor HTML (formatted by ACF), output as entered like the old templates. ?></div>
		<?php endif; ?>
  </div>
 </div>
	<?php endforeach; ?>
</div>
<?php
echo $close;
