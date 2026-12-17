<?php
/**
 * Template Name: Case Studies
 *
 * The page's title and text first, then one card per published case study (newest first),
 * each linked to its before / after page. The whole card is the link (image, title, client),
 * so the image needs no alt text of its own. The page keeps its own SEO settings.
 */
get_header();
?>
<div class="postarea case-studies">
 <div class="ion-container">
  <?php while ( have_posts() ) : the_post(); ?>
  <h1 class="page-title"><?php the_title(); ?></h1>
  <?php if ( function_exists( 'ionic_page_sections' ) ) { ionic_page_sections( 'above' ); } // Page Sections set to Show Above Page Content ?>
  <div class="cs-archive-intro"><?php the_content(); ?></div>
  <?php if ( function_exists( 'ionic_page_sections' ) ) { ionic_page_sections( 'below' ); } // Page Sections ?>
  <?php endwhile; ?>

  <?php
  $studies = new WP_Query( array(
	'post_type'      => 'case_study',
	'post_status'    => 'publish',
	'posts_per_page' => -1,
	'no_found_rows'  => true,
  ) );
  if ( $studies->have_posts() ) : ?>
  <div class="ion-row">
   <?php while ( $studies->have_posts() ) : $studies->the_post();
	$meta = implode( ', ', array_filter( array( (string) get_field( 'cs_client' ), (string) get_field( 'cs_location' ) ) ) );
	?>
   <div class="ion-col-md-6 ion-col-lg-4 ion-mb-5">
    <a class="cs-card" href="<?php the_permalink(); ?>">
     <?php if ( has_post_thumbnail() ) : ?>
     <?php the_post_thumbnail( 'full', array( 'class' => 'cs-card-img', 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async' ) ); ?>
     <?php endif; ?>
     <div class="cs-card-body">
      <h2 class="cs-card-title"><?php the_title(); ?></h2>
      <?php if ( $meta ) : ?><p class="cs-card-meta"><?php echo esc_html( $meta ); ?></p><?php endif; ?>
      <?php if ( has_excerpt() ) : ?><p class="cs-card-text"><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
     </div>
    </a>
   </div>
   <?php endwhile; wp_reset_postdata(); ?>
  </div>
  <?php else : ?>
  <p><?php esc_html_e( 'Case studies are coming soon.', 'ionicnet' ); ?></p>
  <?php endif; ?>
 </div>
</div>
<?php
get_footer();
