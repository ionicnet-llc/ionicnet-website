<?php
/**
 * Page Sections layout: Tabs & Accordions. Show As (ps_tab_position): Accordion, Tabs on Top (default) or Tabs on Side.
 * Accordion uses layouts/accordions.php (the same markup as the old Accordions layout); the rest of this file is the tabs.
 * The items are the same in all three, so switching Show As keeps them (11/25/26: Accordions and Tabs merged).
 *
 * ARIA tabs with manual activation (WAI-ARIA APG):
 *   - Arrow keys, Home and End move between tabs; Enter, Space or a click opens one.
 *   - Opening a tab moves focus to its panel, so a screen reader starts reading the content.
 *   - Every panel except the last ends with a "Next tab: ..." button that screen readers find
 *     (and that becomes visible when it gets keyboard focus). It moves focus to the next tab
 *     without opening it, so the user hears its name and can open it with Enter.
 *   - Each tab has an ID, like accordions: page.html#tab-title opens that tab.
 *   - A tab is left out when its switch is off or its content is empty.
 * Side: the same markup with .ion-ps-tabset--side and aria-orientation="vertical" on the tab list;
 * page-sections.css puts the tab list on the left and the open panel on the right (stacked on phones).
 * Phones (under 768px, 12/10/26): no tab buttons; the items work like accordions. Each panel starts with a heading
 * holding a button with the item title (hidden on larger screens, where the tab shows it). The selected tab's item
 * (the first, unless another was opened) starts open, the rest closed; each title opens and closes its item.
 * tabs.js removes the tabpanel role there, and #tab links open and focus that item.
 * Script: inc/page-sections/tabs.js (part of production.js). CSS: page-sections.css (part of production.css).
 *
 * Variables: $row, $post_id, $index.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( 'accordion' === ( $row['ps_tab_position'] ?? '' ) ) {
	include __DIR__ . '/accordions.php'; // same $row, $post_id and $index
	return;
}

$items = [];
foreach ( (array) ( $row['ps_items'] ?? [] ) as $i => $item ) {
	$id = ionic_ps_id( $post_id, "s{$index}-i{$i}" );
	if ( empty( $item['ps_show'] ) || '' === $id || ! ionic_ps_has_content( $item['ps_content'] ?? '' ) ) {
		continue; // hidden with the switch, or nothing in the content yet
	}
	$items[] = [ 'id' => $id, 'item' => $item ];
}
if ( ! $items ) {
	return;
}

$side       = 'side' === ( $row['ps_tab_position'] ?? 'top' );
$has_title  = '' !== trim( (string) ( $row['ps_title'] ?? '' ) );
$heading_id = 'ion-ps-h-' . $post_id . '-' . $index; // set by ionic_ps_open()
$last       = count( $items ) - 1;
$item_level = ionic_ps_levels( (string) ( $row['ps_title'] ?? '' ) )['item']; // heading level of each item on phones
$close      = ionic_ps_open( $row, $post_id, $index, $side ? 'ion-ps-tabs ion-ps-side-tabs' : 'ion-ps-tabs' );
?>
<div class="ion-ps-tabset<?php echo $side ? ' ion-ps-tabset--side' : ''; ?>">
 <div class="ion-ps-tablist" role="tablist"<?php echo $side ? ' aria-orientation="vertical"' : ''; ?><?php echo $has_title ? ' aria-labelledby="' . esc_attr( $heading_id ) . '"' : ''; ?>>
	<?php foreach ( $items as $n => $entry ) : ?>
  <button type="button" class="ion-ps-tab" role="tab" id="<?php echo esc_attr( $entry['id'] ); ?>" aria-controls="panel-<?php echo esc_attr( $entry['id'] ); ?>" aria-selected="<?php echo 0 === $n ? 'true' : 'false'; ?>" tabindex="<?php echo 0 === $n ? '0' : '-1'; ?>">
		<?php if ( ! empty( $entry['item']['ps_image'] ) ) : ?>
   <span class="ion-tab-icon"><?php echo wp_get_attachment_image( (int) $entry['item']['ps_image'], 'full', false, [ 'alt' => '', 'aria-hidden' => 'true', 'loading' => 'lazy' ] ); ?></span>
		<?php endif; ?>
   <span class="ion-tab-text"><?php echo esc_html( $entry['item']['ps_item_title'] ); ?></span>
  </button>
	<?php endforeach; ?>
 </div>
	<?php foreach ( $items as $n => $entry ) : ?>
 <div class="ion-ps-tabpanel" role="tabpanel" id="panel-<?php echo esc_attr( $entry['id'] ); ?>" aria-labelledby="<?php echo esc_attr( $entry['id'] ); ?>" tabindex="-1"<?php echo 0 === $n ? '' : ' hidden'; ?>>
  <h<?php echo (int) $item_level; ?> class="ion-ps-tab-heading"><button type="button" class="ion-ps-tab-toggle" aria-expanded="<?php echo 0 === $n ? 'true' : 'false'; ?>" aria-controls="inside-<?php echo esc_attr( $entry['id'] ); ?>"><?php if ( ! empty( $entry['item']['ps_image'] ) ) : ?><span class="ion-tab-icon"><?php echo wp_get_attachment_image( (int) $entry['item']['ps_image'], 'full', false, [ 'alt' => '', 'aria-hidden' => 'true', 'loading' => 'lazy' ] ); ?></span><?php endif; ?><?php echo esc_html( $entry['item']['ps_item_title'] ); ?></button></h<?php echo (int) $item_level; ?>>
  <div class="ion-ps-tabpanel-inside" id="inside-<?php echo esc_attr( $entry['id'] ); ?>"><?php echo (string) ( $entry['item']['ps_content'] ?? '' ); // Editor HTML (formatted by ACF). ?></div>
		<?php if ( $n < $last ) : ?>
  <button type="button" class="ion-ps-tab-next sr-only-focusable" data-ion-tab-next="<?php echo esc_attr( $items[ $n + 1 ]['id'] ); ?>">Next tab: <?php echo esc_html( $items[ $n + 1 ]['item']['ps_item_title'] ); ?></button>
		<?php endif; ?>
 </div>
	<?php endforeach; ?>
</div>
<?php
echo $close;
