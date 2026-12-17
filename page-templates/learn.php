<?php
/**
 * Template Name: Learn Accessibility
 *
 * The page's title and text first, then one card per published post (newest first), 12 per page. The whole card is
 * the link (image, title, date, text), so the image needs no alt text of its own.
 * Same cards and columns as the Case Studies template (styles: inc/case-studies/case-studies.css).
 * Card text: the post's Excerpt, or its first 25 words. Featured image: 1200 x 630 pixels (optional).
 */
get_header();
$paged = max( 1, (int) get_query_var( 'paged' ) );
?>
<div class="postarea case-studies">
 <div class="ion-container">
  <?php while ( have_posts() ) : the_post(); ?>
  <h1 class="page-title"><?php the_title(); ?></h1>
  <?php if ( 1 === $paged ) : // The introduction shows on the first page only ?>
  <?php if ( function_exists( 'ionic_page_sections' ) ) { ionic_page_sections( 'above' ); } // Page Sections set to Show Above Page Content ?>
  <div class="cs-archive-intro"><?php the_content(); ?></div>
  <?php if ( function_exists( 'ionic_page_sections' ) ) { ionic_page_sections( 'below' ); } // Page Sections ?>
  <?php endif; ?>
  <?php endwhile; ?>

  <?php
  $articles = new WP_Query( array(
	'post_type'           => 'post',
	'post_status'         => 'publish',
	'posts_per_page'      => 12,
	'paged'               => $paged,
	'ignore_sticky_posts' => true,
  ) );
  if ( $articles->have_posts() ) : ?>
  <div class="ion-row">
   <?php while ( $articles->have_posts() ) : $articles->the_post(); ?>
   <div class="ion-col-md-6 ion-col-lg-4 ion-mb-5">
    <a class="cs-card" href="<?php the_permalink(); ?>">
     <?php if ( has_post_thumbnail() ) : ?>
     <?php the_post_thumbnail( 'full', array( 'class' => 'cs-card-img', 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async' ) ); ?>
     <?php endif; ?>
     <div class="cs-card-body">
      <h2 class="cs-card-title"><?php the_title(); ?></h2>
      <p class="cs-card-meta"><time datetime="<?php echo esc_attr( get_the_date( 'Y-m-d' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time></p>
      <p class="cs-card-text"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 25, '…' ) ); ?></p>
     </div>
    </a>
   </div>
   <?php endwhile; wp_reset_postdata(); ?>
  </div>
  <?php
  $links = paginate_links( array(
	'total'              => $articles->max_num_pages,
	'current'            => $paged,
	'mid_size'           => 2,
	'prev_text'          => __( 'Previous', 'ionicnet' ),
	'next_text'          => __( 'Next', 'ionicnet' ),
	'before_page_number' => '<span class="ion-sr-only">' . __( 'Page', 'ionicnet' ) . ' </span>',
  ) );
  if ( $links ) : ?>
  <nav class="cs-pages" aria-label="<?php esc_attr_e( 'Articles', 'ionicnet' ); ?>"><?php echo $links; // phpcs:ignore WordPress.Security.EscapeOutput -- paginate_links() output ?></nav>
  <?php endif; ?>
  <?php else : ?>
  <p><?php esc_html_e( 'Articles are coming soon.', 'ionicnet' ); ?></p>
  <?php endif; ?>
 </div>
</div>
<?php
get_footer();
