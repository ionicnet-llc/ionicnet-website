<?php
/**
 * Template Name: Contact
 */
?>
<?php get_header(); ?>

<div class="postarea">
 <div class="ion-container">
  <div class="ion-row">
      <div class="ion-col-12">
    <h1>
     <?php the_title(); ?>
    </h1>
   </div>
   <div class="ion-col-md-9 ion-pe-md-5">
    <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
    <?php if ( function_exists( 'ionic_page_sections' ) ) { ionic_page_sections( 'above' ); } // Page Sections set to Show Above Page Content ?>
    <?php the_content(__('Read more', 'ionicnet'));?>
    <?php if ( function_exists( 'ionic_page_sections' ) ) { ionic_page_sections( 'below' ); } // Page Sections ?>
    <?php edit_post_link(__('(Edit)', 'ionicnet'), '', ''); ?>
    <?php endwhile; endif; ?>
   </div>
   <div class="ion-col-md-3 ion-pe-md-5"> <?php echo acf_esc_html(get_field('sidebar'));?> </div>
  </div>
 </div>
</div>
<?php get_footer(); ?>
