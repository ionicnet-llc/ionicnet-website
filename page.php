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

  <?php // Solutions page: the old services boxes, only until the page has Page Sections (tabs). Then this block can be removed.
  if ( ! ( function_exists( 'ionic_ps_rows' ) && ionic_ps_rows( (int) get_the_ID() ) ) && have_rows( 'services' ) ) : ?>
  <div class="home-services ion-m-0 ion-p-0" style="background:none">

    <div class="ion-row">
     <?php while(have_rows('services')): the_row(); ?>
     <div class="ion-col-md-6 ion-mb-5">
      <?php if( get_sub_field('page_link')): ?>
      <a class="hvr-float" href="<?php echo (get_sub_field('page_link'));?>">
      <?php endif; ?>
      <div class="home-single-service ion-p-5 ion-h-100" >
       <div class="ion-row ion-align-items-center ion-mb-2">
        <div class="ion-col-md-9">
         <h2 class="h3 ion-mb-0"><?php echo acf_esc_html(get_sub_field('title'));?></h2>
        </div>
        <div class="ion-col-md-3 ion-text-end">
         <?php if( get_sub_field('service_icon')): ?>
         <span class="service-icon"> <img src="<?php echo get_sub_field('service_icon'); ?>" alt=""> </span>
         <?php endif; ?>
        </div>
       </div>
       <?php echo acf_esc_html(get_sub_field('text'));?>
       <div class="icon-circle2"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> </div>
      </div>
      <?php if( get_sub_field('page_link')): ?>
      </a>
      <?php endif; ?>
     </div>
     <?php endwhile; ?>
    </div>
   </div>

  <?php endif; ?>
    <div class="ion-row ion-gx-lg-5">
   <div class="ion-col-md-6"> <?php echo acf_esc_html(get_field('thalita'));?> </div>
   <div class="ion-col-md-6"> <?php echo acf_esc_html(get_field('harrison'));?> </div>
  </div>
 </div>
</div>
<?php get_footer(); ?>
