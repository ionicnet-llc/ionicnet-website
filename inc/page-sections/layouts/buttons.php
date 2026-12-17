<?php
/**
 * Page Sections layout: Buttons (icon + title + link).
 * Buttons Per Row (1 to 5, default 4) sets how many fit on wide screens; smaller screens show fewer.
 * 5 per row uses ion-col-lg-fifth (page-sections.css), since the grid has no 20% column.
 * Buttons Alignment: Center (default) or Left, for a row that isn't full.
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

$cols = [
	'1' => 'ion-col-12',
	'2' => 'ion-col-12 ion-col-sm-6',
	'3' => 'ion-col-12 ion-col-sm-6 ion-col-lg-4',
	'4' => 'ion-col-6 ion-col-md-4 ion-col-lg-3',
	'5' => 'ion-col-6 ion-col-md-4 ion-col-lg-fifth',
];
$col  = $cols[ (string) ( $row['ps_per_row'] ?? '4' ) ] ?? $cols['4'];

$close = ionic_ps_open( $row, $post_id, $index, 'ion-ps-buttons ion-button-link-wrapper' );
?>
<?php $subtitle = trim( (string) ( $row['ps_subtitle'] ?? '' ) ); ?>
<?php if ( '' !== $subtitle ) : ?>
<p class="ion-ps-subtitle"><?php echo esc_html( $subtitle ); ?></p>
<?php endif; ?>
<div class="ion-row <?php echo 'left' === ( $row['ps_align'] ?? 'center' ) ? 'ion-justify-content-start' : 'ion-justify-content-center'; ?> ion-gx-lg-5">
	<?php foreach ( array_values( $items ) as $i => $item ) : ?>
		<?php $link = ionic_ps_item_link( $item ); ?>
 <div class="<?php echo esc_attr( $col ); ?> ion-button-col">
  <a class="ion-button ion-text-center hvr-float link-<?php echo (int) $i + 1; ?>"<?php echo ionic_ps_link_attrs( $link ); ?>>
		<?php if ( ! empty( $item['ps_image'] ) ) : ?>
   <span class="ion-button-icon-wrap"><?php echo wp_get_attachment_image( (int) $item['ps_image'], 'full', false, [ 'alt' => '', 'aria-hidden' => 'true', 'loading' => 'lazy' ] ); ?></span>
		<?php endif; ?>
   <span class="ion-button-title"><?php echo esc_html( $item['ps_item_title'] ); ?></span><?php echo ionic_ps_new_tab_note( $link ); ?>
  </a>
 </div>
	<?php endforeach; ?>
</div>
<?php
echo $close;
