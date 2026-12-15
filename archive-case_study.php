<?php
/**
 * Case studies archive (/case-studies/): one card per case study, linked to the full before / after page.
 * The whole card is the link (image, title, client), so the image needs no alt text of its own.
 */
get_header();
?>
<div class="postarea case-studies">
 <div class="ion-container">
  <h1 class="page-title"><?php esc_html_e( 'Case Studies', 'ionicnet' ); ?></h1>
  <p class="cs-archive-intro"><?php esc_html_e( 'Before and after: what changed when we rebuilt each website, measured with the same tools on the old site and the new one.', 'ionicnet' ); ?></p>

  <?php if ( have_posts() ) : ?>
  <ul class="cs-cards" role="list">
   <?php while ( have_posts() ) : the_post();
	$client   = (string) get_field( 'cs_client' );
	$location = (string) get_field( 'cs_location' );
	$meta     = implode( ', ', array_filter( array( $client, $location ) ) );
	?>
   <li>
    <a class="cs-card" href="<?php the_permalink(); ?>">
     <?php if ( has_post_thumbnail() ) : ?>
     <?php the_post_thumbnail( 'full', array( 'class' => 'cs-card-img', 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async' ) ); ?>
     <?php endif; ?>
     <span class="cs-card-body">
      <h2 class="cs-card-title"><?php the_title(); ?></h2>
      <?php if ( $meta ) : ?><span class="cs-card-meta"><?php echo esc_html( $meta ); ?></span><?php endif; ?>
      <?php if ( has_excerpt() ) : ?><span class="cs-card-text"><?php echo esc_html( get_the_excerpt() ); ?></span><?php endif; ?>
     </span>
    </a>
   </li>
   <?php endwhile; ?>
  </ul>
  <?php the_posts_pagination(); ?>
  <?php else : ?>
  <p><?php esc_html_e( 'Case studies are coming soon.', 'ionicnet' ); ?></p>
  <?php endif; ?>
 </div>
</div>
<?php
get_footer();
