<?php
/**
 * Template Name: Home
 */
?>
<?php get_header(); ?>
<div class="ion-p-5 hero">
 <div class="ion-container">
  <div class="ion-row ion-align-items-center">
   <div class="ion-col-md-8" style="z-index: 2; position: relative">
    <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
    <div class="ion-pb-5">
     <?php the_content(__('Read more', 'ionicnet'));?>
    </div>
    <?php endwhile;  endif; ?>
   </div>
   <div class="ion-col-md-4" style="z-index: 2; position: relative"> <?php echo (get_field('hero_image'));?> </div>
  </div>
 </div>
</div>
<div class="ion-container ion-d-none">
 <div class="ion-row">
  <div class="ion-col-12 ion-text-center">
   <h2>Accessibility Compliance Involves More Than Just Your Website</h2>
  </div>
 </div>
</div>
<?php $images = get_field('logos2Disabled'); if( $images ): ?>
<div class="ion-container">
 <div class="hero-logos">
  <div class="ion-row">
   <div class="ion-col-12 ion-text-center ion-pe-5 ion-ps-5 ion-mb-5">
    <h2><?php echo acf_esc_html(get_field('customer_section_title'));?></h2>
    <?php echo acf_esc_html(get_field('customer_section_text'));?> </div>
  </div>
  <div class="ion-row ion-justify-content-center ion-align-items-center">
   <?php foreach( $images as $image ): ?>
   <div class="ion-col-6 ion-pe-5 ion-ps-5 ion-pe-sm-0 ion-pe-sm-0 ion-col-sm-4 ion-col-lg-2 ion-text-center single-logo"> <img class="" src="<?php echo esc_url($image['url']); ?>" alt="<?php echo esc_attr($image['title']); ?>"> </div>
   <?php endforeach; ?>
  </div>
 </div>
</div>
<?php endif; ?>
<?php if( have_rows('cases') ): ?>
<div class="ion-container">
 <div class="hero-logos">
    <div class="ion-row">
   <div class="ion-col-12 ion-text-center ion-pe-5 ion-ps-5 ion-mb-5">
    <h2><?php echo acf_esc_html(get_field('customer_section_title'));?></h2>
    <?php echo acf_esc_html(get_field('customer_section_text'));?> </div>
  </div>
  <div class="ion-row ion-justify-content-center ion-align-items-center">

   <?php while( have_rows('cases') ): the_row(); 
    $logo = get_sub_field('logo');
    $alt = get_sub_field('alt_text');
    $url = get_sub_field('url');

    // Handle different image return formats
    if (is_array($logo)) {
        $logo_url = $logo['url'];
        $logo_alt = $logo['alt'];
    } elseif (is_int($logo)) {
        $logo_url = wp_get_attachment_image_url($logo, 'full');
        $logo_alt = get_post_meta($logo, '_wp_attachment_image_alt', true);
    } else {
        $logo_url = $logo;
        $logo_alt = '';
    }

    $final_alt = $alt ? $alt : $logo_alt;
   ?>

   <div class="ion-col-6 ion-pe-5 ion-ps-5 ion-pe-sm-0 ion-pe-sm-0 ion-col-sm-4 ion-col-lg-2 ion-text-center single-logo">

    <?php if( $logo_url ): ?>

      <?php if( $url ): ?>
        <a href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener">
      <?php endif; ?>

        <img 
          class=""
          src="<?php echo esc_url($logo_url); ?>"
          alt="<?php echo esc_attr($final_alt); ?>"
          loading="lazy"
        >

      <?php if( $url ): ?>
        </a>
      <?php endif; ?>

    <?php endif; ?>

   </div>

   <?php endwhile; ?>

  </div>
 </div>
</div>
<?php endif; ?>
<?php if(have_rows('services')): ?>
<div class="home-services">
 <div class="ion-container">
  <div class="ion-row">
   <div class="ion-col-12 ion-mb-5">
    <h2 class="h1"><?php echo acf_esc_html(get_field('services_section_title'));?></h2>
    <?php echo acf_esc_html(get_field('services_intro'));?> </div>
  </div>
  <div class="ion-row">
   <?php while(have_rows('services')): the_row(); ?>
   <div class="ion-col-md-6 ion-mb-5">
    <?php $link = trim( (string) get_sub_field( 'custom_link' ) ) ?: (string) get_sub_field( 'page_link' ); // Link to a Tab, else Page Link ?>
    <?php if ( $link ) : ?>
    <a class="hvr-float" href="<?php echo esc_url( $link ); ?>">
    <?php endif; ?>
    <div class="home-single-service ion-p-5 ion-h-100" style="background: white">
     <div class="ion-row ion-align-items-center ion-mb-2">
      <div class="ion-col-10 ion-col-md-9">
       <h2 class="h3 ion-mb-0"><?php echo acf_esc_html(get_sub_field('title'));?></h2>
      </div>
      <div class="ion-col-2 ion-col-md-3 ion-text-end">
       <?php if( get_sub_field('service_icon')): ?>
       <span class="service-icon"> <img src="<?php echo get_sub_field('service_icon'); ?>" alt=""> </span>
       <?php endif; ?>
      </div>
     </div>
     <?php echo acf_esc_html(get_sub_field('text'));?>
     <div class="icon-circle2"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> </div>
    </div>
    <?php if ( $link ) : ?>
    </a>
    <?php endif; ?>
   </div>
   <?php endwhile; ?>
  </div>
 </div>
</div>
<?php endif; ?>
<?php get_footer(); ?>
