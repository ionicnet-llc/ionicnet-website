<?php
/**
 * Page Sections: accordion markup, used by Tabs & Accordions with Show As: Accordion.
 * Each group works on its own: IDs are unique across the page (ionic_ps_ids), so a page can have several groups.
 * From 4 items up, Open all / Close all buttons show above the group. Script: accordions.js.
 *
 * Variables: $row, $post_id, $index.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$items = [];
foreach ( (array) ( $row['ps_items'] ?? [] ) as $i => $item ) {
	$id = ionic_ps_id( $post_id, "s{$index}-i{$i}" );
	if ( empty( $item['ps_show'] ) || '' === $id ) {
		continue;
	}
	$items[] = [ 'id' => $id, 'item' => $item ];
}
if ( ! $items ) {
	return;
}

$close = ionic_ps_open( $row, $post_id, $index, 'ion-ps-accordions' );
?>
<div class="ion-Accordion">
	<?php if ( count( $items ) >= 4 ) : ?>
 <div class="exptabs">
  <button type="button" class="ion-acc-expand">Open all</button>
  <button type="button" class="ion-acc-collapse" disabled>Close all</button>
 </div>
	<?php endif; ?>
	<?php foreach ( $items as $entry ) : ?>
		<?php
		$id   = $entry['id'];
		$item = $entry['item'];
		?>
 <div class="ion-single-accordion">
  <a href="#<?php echo esc_attr( $id ); ?>" class="ion-accordion-btn" aria-expanded="false" aria-controls="panel-<?php echo esc_attr( $id ); ?>" id="<?php echo esc_attr( $id ); ?>" role="button">
		<?php if ( ! empty( $item['ps_image'] ) ) : ?>
   <span class="ion-tab-icon"><?php echo wp_get_attachment_image( (int) $item['ps_image'], 'full', false, [ 'alt' => '', 'aria-hidden' => 'true', 'loading' => 'lazy' ] ); ?></span>
		<?php endif; ?>
   <span class="ion-tab-text"><?php echo esc_html( $item['ps_item_title'] ); ?></span>
  </a>
  <div class="ion-accordion-panel" id="panel-<?php echo esc_attr( $id ); ?>">
   <div class="ion-accordion-panel-inside"><?php echo (string) ( $item['ps_content'] ?? '' ); // Editor HTML (formatted by ACF). ?></div>
  </div>
 </div>
	<?php endforeach; ?>
</div>
<?php
echo $close;
