<?php
/**
 * Template Name: Guides
 */
?>
<?php get_header(); ?>
<div class="postarea">
 <div class="container">
  <div class="row">
   <div class="col-12">
    <h1 class="page-title">
     <?php the_title(); ?>
    </h1>
    <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
    <?php the_content(__('Read more', 'ionicnet'));?>
    <?php edit_post_link(__('(Edit)', 'ionicnet'), '', ''); ?>
    <?php endwhile; endif; ?>
   </div>
  </div>
  
  <div class="guides">
   
   <div class="row gx-md-5">
  <?php
  $guide_query = new WP_Query(array(
    'post_type' => 'guide',
    'posts_per_page' => -1, // or use pagination if preferred
    'post_status' => 'publish',
  ));

  if ($guide_query->have_posts()) :
    while ($guide_query->have_posts()) : $guide_query->the_post();
  ?>
    <div class="col-md-4 mb-4">
      <a class="guide-wrap d-block h-100 text-decoration-none" href="<?php the_permalink(); ?>">
        <?php if (has_post_thumbnail()) : ?>
          <div class="mb-3">
            <?php the_post_thumbnail('medium_large', array('class' => 'img-fluid rounded')); ?>
          </div>
        <?php endif; ?>
        <h2 class="h3 mb-2"><?php the_title(); ?></h2>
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
