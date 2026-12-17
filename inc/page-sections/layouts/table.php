<?php
/**
 * Page Sections layout: Table.
 *
 * Accessible by construction:
 * - <caption> always output (hidden on screen by the framework, read by screen readers).
 * - Header row uses <th scope="col">; optional row headers use <th scope="row">.
 * - No merged cells, so every cell has exactly one column header.
 * The IonicNet Responsive Tables script stacks 3+ column tables on small screens.
 *
 * Variables: $row, $post_id, $index.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$count       = max( 2, min( 6, (int) ( $row['ps_columns'] ?? 3 ) ) );
$caption     = trim( (string) ( $row['ps_caption'] ?? '' ) );
$row_headers = ! empty( $row['ps_row_headers'] );
$head        = (array) ( $row['ps_head'] ?? [] );
$allowed     = [ 'a' => [ 'href' => [], 'target' => [], 'rel' => [] ], 'br' => [], 'strong' => [], 'em' => [] ];

$headings = [];
for ( $c = 1; $c <= $count; $c++ ) {
	$headings[] = trim( (string) ( $head[ 'h_' . $c ] ?? '' ) );
}

$rows = [];
foreach ( (array) ( $row['ps_rows'] ?? [] ) as $r ) {
	$cells = [];
	for ( $c = 1; $c <= $count; $c++ ) {
		$cells[] = trim( (string) ( $r[ 'c_' . $c ] ?? '' ) );
	}
	if ( implode( '', $cells ) !== '' ) {
		$rows[] = $cells;
	}
}
if ( ! $rows ) {
	return;
}

$close = ionic_ps_open( $row, $post_id, $index, 'ion-ps-table' );
?>
<table>
	<?php if ( '' !== $caption ) : ?>
 <caption><?php echo esc_html( $caption ); ?></caption>
	<?php endif; ?>
 <thead>
  <tr>
	<?php foreach ( $headings as $c => $heading ) : ?>
		<?php if ( 0 === $c && $row_headers && '' === $heading ) : ?>
   <td></td>
		<?php else : ?>
   <th scope="col"><?php echo esc_html( $heading ); ?></th>
		<?php endif; ?>
	<?php endforeach; ?>
  </tr>
 </thead>
 <tbody>
	<?php foreach ( $rows as $cells ) : ?>
  <tr>
		<?php foreach ( $cells as $c => $cell ) : ?>
			<?php if ( 0 === $c && $row_headers ) : ?>
   <th scope="row"><?php echo wp_kses( $cell, $allowed ); ?></th>
			<?php else : ?>
   <td><?php echo wp_kses( $cell, $allowed ); ?></td>
			<?php endif; ?>
		<?php endforeach; ?>
  </tr>
	<?php endforeach; ?>
 </tbody>
</table>
<?php
echo $close;
