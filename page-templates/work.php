<?php
/**
 * Template Name: Work
 */
?>
<?php get_header(); ?>
<div class="postarea">
 <div class="ion-container">
  <div class="ion-row">
   <div class="ion-col-md-12 ion-mb-5">
    <h1>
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
 </div>
 

<div class="portfolio-area">
 <div class="ion-container-fluid">
  <div class="ion-row">

   <div class="ion-col-12 ion-mb-3">
    <h2>Library Projects</h2>
   </div>

   <?php
   $libraries = new WP_Query([
    'post_type' => 'portfolio',
    'posts_per_page' => -1,
    'tax_query' => [
     [
      'taxonomy' => 'portfolio_category',
      'field' => 'slug',
      'terms' => 'libraries',
     ]
    ]
   ]);

   while ($libraries->have_posts()): $libraries->the_post();
   $medium = wp_get_attachment_image_src(get_post_thumbnail_id(), 'full');
   $full = wp_get_attachment_image_src(get_post_thumbnail_id(), 'full');
   ?>

   <div class="ion-col-md-6 ion-col-xl-4 ion-col-xxl-3 ion-mb-3">
     <div class="single-portfolio-screen">
      <div class="ion-row ion-align-items-center project-block">
       <div class="ion-text-center ion-text-lg-start ion-col-lg-6 ion-mb-3 ion-mb-md-0">
        <h2>
         <?php the_title(); ?>
        </h2>
        <?php if(get_field('cms_used')): ?>
        <p><strong>CMS:</strong> Custom <?php echo acf_esc_html(get_field('cms_used'));?> </p>
        <?php else: ?>
        <p><strong>CMS:</strong> Custom WordPress </p>
        <?php endif; ?>
        <p><strong>Location:</strong> <?php echo acf_esc_html(get_field('client_location'));?> </p>
        <?php if(get_field('date')): ?>
        <p><strong>Launch Date:</strong> <?php echo acf_esc_html(get_field('date'));?> </p>
        <?php endif; ?>
        <?php
        $wcag = get_field( 'wcag_pass' );
        $dir = get_template_directory_uri();
        if ( $wcag === 'one' ): ?>
        <p> <img class="wcag" src="<?php echo $dir; ?>/assets/images/wcag2.1AA.svg?ver=1a" alt="This library website meets WCAG 2.1 AA accessibility standards"> </p>
        <?php elseif ($wcag === 'two') : ?>
        <p> <img class="wcag" src="<?php echo $dir; ?>/assets/images/wcag2.2AA.svg?ver=1a" alt="This library website meets WCAG 2.2 AA accessibility standards"> </p>
        <?php endif; ?>
        <?php if ( $full ) : ?><a href="<?php echo esc_url($full[0]); ?>" data-lightbox="screenshots" data-alt="<?php echo esc_attr( sprintf( __( 'Screenshot of %s', 'ionicnet' ), get_the_title() ) ); ?>" class="ion-btn ion-btn-primary ion-mt-1 ion-mt-lg-5">Zoom Screenshot<span class="ion-sr-only">: <?php the_title(); ?></span></a><?php endif; ?> </div>
       <div class="ion-col-lg-6 ion-text-center">
        <div class="tilted-image-wrapper"> <?php if ( $medium ) : ?><img src="<?php echo esc_url($medium[0]); ?>" width="<?php echo (int) $medium[1]; ?>" height="<?php echo (int) $medium[2]; ?>" loading="lazy" decoding="async" alt="<?php echo esc_attr(get_the_title()); ?>" class="tilted-image "><?php endif; ?> </div>
       </div>
       <?php edit_post_link(__('(Edit)', 'ionicnet'), '', ''); ?>
      </div>
     </div>
    </div>

   <?php endwhile; wp_reset_postdata(); ?>
  </div>
 </div>
</div>
 
 
 <div class="portfolio-area">
 <div class="ion-container-fluid ion-mt-5">
  <div class="ion-row">

   <div class="ion-col-12 ion-mb-3">
    <h2>Other Projects</h2>
   </div>

   <?php
   $others = new WP_Query([
    'post_type' => 'portfolio',
    'posts_per_page' => -1,
    'tax_query' => [
     [
      'taxonomy' => 'portfolio_category',
      'field' => 'slug',
      'terms' => 'libraries',
      'operator' => 'NOT IN',
     ]
    ]
   ]);

   while ($others->have_posts()): $others->the_post();
   $medium = wp_get_attachment_image_src(get_post_thumbnail_id(), 'portfolio');
   $full = wp_get_attachment_image_src(get_post_thumbnail_id(), 'full');
   ?>

   <div class="ion-col-md-6 ion-col-xl-4 ion-col-xxl-3 ion-mb-3">
     <div class="single-portfolio-screen">
      <div class="ion-row ion-align-items-center project-block">
       <div class="ion-text-center ion-text-lg-start ion-col-lg-6 ion-mb-3 ion-mb-md-0">
        <h2>
         <?php the_title(); ?>
        </h2>
        <?php if(get_field('cms_used')): ?>
        <p><strong>CMS:</strong> Custom <?php echo acf_esc_html(get_field('cms_used'));?> </p>
        <?php else: ?>
        <p><strong>CMS:</strong> Custom WordPress </p>
        <?php endif; ?>
        <p><strong>Location:</strong> <?php echo acf_esc_html(get_field('client_location'));?> </p>
        <?php if(get_field('date')): ?>
        <p><strong>Launch Date:</strong> <?php echo acf_esc_html(get_field('date'));?> </p>
        <?php endif; ?>
        <?php
        $wcag = get_field( 'wcag_pass' );
        $dir = get_template_directory_uri();
        if ( $wcag === 'one' ): ?>
        <p> <img class="wcag" src="<?php echo $dir; ?>/assets/images/wcag2.1AA.svg?ver=1a" alt="This library website meets WCAG 2.1 AA accessibility standards"> </p>
        <?php elseif ($wcag === 'two') : ?>
        <p> <img class="wcag" src="<?php echo $dir; ?>/assets/images/wcag2.2AA.svg?ver=1a" alt="This library website meets WCAG 2.2 AA accessibility standards"> </p>
        <?php endif; ?>
        <?php if ( $full ) : ?><a href="<?php echo esc_url($full[0]); ?>" data-lightbox="screenshots" data-alt="<?php echo esc_attr( sprintf( __( 'Screenshot of %s', 'ionicnet' ), get_the_title() ) ); ?>" class="ion-btn ion-btn-primary ion-mt-1 ion-mt-lg-5">Zoom Screenshot<span class="ion-sr-only">: <?php the_title(); ?></span></a><?php endif; ?> </div>
       <div class="ion-col-lg-6 ion-text-center">
        <div class="tilted-image-wrapper"> <?php if ( $medium ) : ?><img src="<?php echo esc_url($medium[0]); ?>" width="<?php echo (int) $medium[1]; ?>" height="<?php echo (int) $medium[2]; ?>" loading="lazy" decoding="async" alt="<?php echo esc_attr(get_the_title()); ?>" class="tilted-image "><?php endif; ?> </div>
       </div>
       <?php edit_post_link(__('(Edit)', 'ionicnet'), '', ''); ?>
      </div>
     </div>
    </div>

   <?php endwhile; wp_reset_postdata(); ?>
  </div>
 </div>
</div>
</div>
<?php get_footer(); ?>
