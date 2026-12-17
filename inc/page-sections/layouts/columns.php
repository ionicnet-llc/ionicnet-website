<?php
/**
 * Page Sections layout: Columns (2-4 editors side by side).
 * Uses the same row classes and breakpoint as the IonicNet Columns editor button
 * (inc/ion-columns) when it is loaded, so both look the same.
 * Variables: $row, $post_id, $index.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$layouts = [
	'6-6'     => [ 6, 6 ],
	'4-4-4'   => [ 4, 4, 4 ],
	'3-3-3-3' => [ 'ion-col-lg-6 ion-col-xl-3', 'ion-col-lg-6 ion-col-xl-3', 'ion-col-lg-6 ion-col-xl-3', 'ion-col-lg-6 ion-col-xl-3' ],
	'4-8'     => [ 4, 8 ],
	'8-4'     => [ 8, 4 ],
	'3-9'     => [ 3, 9 ],
	'9-3'     => [ 9, 3 ],
];
$spans = $layouts[ (string) ( $row['ps_layout'] ?? '6-6' ) ] ?? $layouts['6-6'];

$settings   = function_exists( 'ion_columns_settings' ) ? ion_columns_settings() : [];
$breakpoint = (string) ( $settings['breakpoint'] ?? 'lg' );
$row_class  = (string) ( $settings['rowClass'] ?? 'ion-row ion-gy-3' );

$columns = [];
foreach ( $spans as $n => $span ) {
	$columns[] = [
		'class'   => is_int( $span ) ? ( '' !== $breakpoint ? "ion-col-{$breakpoint}-{$span}" : "ion-col-{$span}" ) : $span,
		'content' => (string) ( $row[ 'ps_col_' . ( $n + 1 ) ] ?? '' ),
	];
}

$has_content = array_filter( $columns, function ( $c ) {
	return '' !== trim( $c['content'] );
} );
if ( ! $has_content ) {
	return;
}

$close = ionic_ps_open( $row, $post_id, $index, 'ion-ps-columns' );
?>
<div class="<?php echo esc_attr( $row_class ); ?>">
	<?php foreach ( $columns as $column ) : ?>
 <div class="<?php echo esc_attr( $column['class'] ); ?>"><?php echo $column['content']; // Editor HTML (formatted by ACF). ?></div>
	<?php endforeach; ?>
</div>
<?php
echo $close;
