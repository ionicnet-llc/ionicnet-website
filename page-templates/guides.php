<?php
/**
 * Template Name: Guides
 */
?>
<?php get_header(); ?>
<div class="postarea">
 <div class="ion-container">
  <div class="ion-row">
   <div class="ion-col-12">
    <h1 class="page-title">
     <?php the_title(); ?>
    </h1>
    <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
    <?php if ( function_exists( 'ionic_page_sections' ) ) { ionic_page_sections( 'above' ); } // Page Sections set to Show Above Page Content ?>
    <?php the_content(__('Read more', 'ionicnet'));?>
    <?php if ( function_exists( 'ionic_page_sections' ) ) { ionic_page_sections( 'below' ); } // Page Sections ?>
    <?php edit_post_link(__('(Edit)', 'ionicnet'), '', ''); ?>
    <?php endwhile; endif; ?>
   </div>
  </div>
  
  <div class="guides">
   
   <div class="ion-row ion-gx-md-5">
  <?php
  $guide_query = new WP_Query(array(
    'post_type' => 'guide',
    'posts_per_page' => -1, // or use pagination if preferred
    'post_status' => 'publish',
  ));

  if ($guide_query->have_posts()) :
    while ($guide_query->have_posts()) : $guide_query->the_post();
  ?>
    <div class="ion-col-md-4 ion-mb-3">
      <a class="guide-wrap ion-d-block ion-h-100 text-decoration-none" href="<?php the_permalink(); ?>">
        <?php if (has_post_thumbnail()) : ?>
          <div class="ion-mb-2">
            <?php the_post_thumbnail('medium_large', array('class' => 'rounded')); ?>
          </div>
        <?php endif; ?>
        <h2 class="h3 ion-mb-1"><?php the_title(); ?></h2>
        <p class="text-muted"><?php echo wp_trim_words(get_the_excerpt(), 25, '...'); ?></p>
      </a>
    </div>
  <?php
    endwhile;
    wp_reset_postdata();
  else :
    echo '<p>No guides found.</p>';
  endif;
  ?>
</div>

  </div>
  
 </div>
</div>
<?php get_footer(); ?>
