<?php
/**
 * Template Name: Contact
 */
?>
<?php get_header(); ?>

<div class="postarea">
 <div class="container">
  <div class="row">
      <div class="col-12">
    <h1>
     <?php the_title(); ?>
    </h1>
   </div>
   <div class="col-md-9 pe-md-5">
    <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
    <?php the_content(__('Read more', 'ionicnet'));?>
    <?php edit_post_link(__('(Edit)', 'ionicnet'), '', ''); ?>
    <?php endwhile; endif; ?>
   </div>
   <div class="col-md-3 pe-ms-5"> <?php echo acf_esc_html(get_field('sidebar'));?> </div>
  </div>
 </div>
</div>
<?php get_footer(); ?>
