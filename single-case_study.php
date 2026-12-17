<?php
/**
 * Single case study: summary, headline results, before/after comparisons by topic, results table.
 * Fields: inc/case-studies/group_ionicnet_case_study.json
 */
get_header();

while ( have_posts() ) :
	the_post();
	$client   = (string) get_field( 'cs_client' );
	$location = (string) get_field( 'cs_location' );
	$launch   = (string) get_field( 'cs_launch' );
	$services = (string) get_field( 'cs_services' );
	$metrics  = (array) ( get_field( 'cs_metrics' ) ?: array() );
	$sections = (array) ( get_field( 'cs_sections' ) ?: array() );
	$measured = (string) get_field( 'cs_measured' );
	$testing  = (string) get_field( 'cs_testing' );
	$summary  = (string) get_field( 'cs_summary' );
	$top      = array_values( array_filter( $metrics, fn( $m ) => ! empty( $m['highlight'] ) ) );
	?>
<article class="postarea case-study">
 <div class="ion-container">

  <header class="cs-summary">
   <h1 class="page-title"><?php the_title(); ?></h1>
   <?php if ( $client || $location || $launch || $services ) : ?>
   <dl class="cs-facts">
    <?php if ( $client ) : ?><div><dt>Client</dt><dd><?php echo esc_html( $client ); ?></dd></div><?php endif; ?>
    <?php if ( $location ) : ?><div><dt>Location</dt><dd><?php echo esc_html( $location ); ?></dd></div><?php endif; ?>
    <?php if ( $launch ) : ?><div><dt>Launched</dt><dd><?php echo esc_html( $launch ); ?></dd></div><?php endif; ?>
    <?php if ( $services ) : ?><div><dt>Services</dt><dd><?php echo esc_html( $services ); ?></dd></div><?php endif; ?>
   </dl>
   <?php endif; ?>
   <div class="cs-intro"><?php the_content(); ?></div>

   <?php if ( $top ) : ?>
   <h2 class="ion-sr-only">Key results</h2>
   <div class="ion-row cs-highlights">
    <?php foreach ( $top as $m ) : ?>
    <div class="ion-col-sm-6 ion-col-lg-4 ion-mb-4">
     <div class="cs-highlight">
     <span class="cs-hl-label"><?php echo esc_html( $m['metric'] ); ?></span>
     <span class="cs-hl-values">
      <span class="cs-hl-before"><span class="cs-hl-tag">Before</span> <?php echo esc_html( $m['before'] ); ?></span>
      <span class="cs-hl-after"><span class="cs-hl-tag">After</span> <?php echo esc_html( $m['after'] ); ?></span>
     </span>
     </div>
    </div>
    <?php endforeach; ?>
   </div>
   <?php endif; ?>
  </header>

  <?php if ( $summary ) : ?>
  <section class="cs-summary" aria-labelledby="cs-summary-title">
   <h2 id="cs-summary-title">Summary</h2>
   <div class="cs-why"><?php echo wp_kses_post( $summary ); ?></div>
  </section>
  <?php endif; ?>

  <?php foreach ( $sections as $i => $s ) :
	$title = (string) ( $s['title'] ?? '' );
	$id    = 'cs-topic-' . ( $i + 1 );
	$group = 'case-study-' . ( $i + 1 );
	?>
  <section class="cs-compare" aria-labelledby="<?php echo esc_attr( $id ); ?>">
   <h2 id="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $title ); ?></h2>
   <div class="ion-row ion-gx-5">
    <div class="ion-col-md-6 cs-side cs-before">
     <h3><span class="cs-tag">Before</span><span class="ion-sr-only">: <?php echo esc_html( $title ); ?></span></h3>
     <?php echo ionicnet_case_study_zoom( $s['before_image'] ?? 0, $group, 'cs-shot', $s['after_image'] ?? 0 ); ?>
     <?php echo wp_kses_post( (string) ( $s['before_text'] ?? '' ) ); ?>
    </div>
    <div class="ion-col-md-6 cs-side cs-after">
     <h3><span class="cs-tag">After</span><span class="ion-sr-only">: <?php echo esc_html( $title ); ?></span></h3>
     <?php echo ionicnet_case_study_zoom( $s['after_image'] ?? 0, $group, 'cs-shot', $s['before_image'] ?? 0 ); ?>
     <?php echo wp_kses_post( (string) ( $s['after_text'] ?? '' ) ); ?>
    </div>
   </div>
   <?php if ( ! empty( $s['why_text'] ) ) : ?>
   <div class="cs-why">
    <?php if ( ! empty( $s['why_title'] ) ) : ?><h3><?php echo esc_html( $s['why_title'] ); ?></h3><?php endif; ?>
    <?php echo wp_kses_post( (string) $s['why_text'] ); ?>
   </div>
   <?php endif; ?>
  </section>
  <?php endforeach; ?>

  <?php if ( $testing ) : ?>
  <section class="cs-testing" aria-labelledby="cs-testing-title">
   <h2 id="cs-testing-title">How we test every page</h2>
   <div class="cs-why"><?php echo wp_kses_post( $testing ); ?></div>
  </section>
  <?php endif; ?>

  <?php if ( $metrics ) : ?>
  <section class="cs-results" aria-labelledby="cs-results-title">
   <h2 id="cs-results-title">Results compared</h2>
   <div class="cs-table-wrap" role="region" aria-labelledby="cs-results-title" tabindex="0">
    <table class="cs-table">
     <thead><tr><th scope="col">Measurement</th><th scope="col">Before</th><th scope="col">After</th></tr></thead>
     <tbody>
      <?php foreach ( $metrics as $m ) : ?>
      <tr><th scope="row"><?php echo esc_html( $m['metric'] ); ?></th><td><?php echo esc_html( $m['before'] ); ?></td><td><?php echo esc_html( $m['after'] ); ?></td></tr>
      <?php endforeach; ?>
     </tbody>
    </table>
   </div>
   <?php if ( $measured ) : ?>
   <p class="cs-measured"><strong>How these were measured:</strong> <?php echo wp_kses( $measured, array( 'br' => array() ) ); ?></p>
   <?php endif; ?>
  </section>
  <?php endif; ?>

  <?php edit_post_link( __( '(Edit)', 'ionicnet' ), '<p>', '</p>' ); ?>
 </div>
</article>
	<?php
endwhile;

get_footer();
