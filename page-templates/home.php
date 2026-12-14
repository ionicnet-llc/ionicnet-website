<?php
/**
 * Template Name: Home
 */
?>
<?php get_header(); ?>
<div class="p-5 hero">
 <div class="container">
  <div class="row align-items-center">
   <div class="col-md-8" style="z-index: 2; position: relative">
    <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
    <div class="pb-5">
     <?php the_content(__('Read more', 'ionicnet'));?>
    </div>
    <?php endwhile;  endif; ?>
   </div>
   <div class="col-md-4" style="z-index: 2; position: relative"> <?php echo (get_field('hero_image'));?> </div>
  </div>
 </div>
</div>
<div class="container d-none">
 <div class="row">
  <div class="col-12 text-center">
   <h2>Accessibility Compliance Involves More Than Just Your Website</h2>
  </div>
 </div>
</div>
<?php $images = get_field('logos2Disabled'); if( $images ): ?>
<div class="container">
 <div class="hero-logos">
  <div class="row">
   <div class="col-12 text-center pe-5 ps-5 mb-5">
    <h2><?php echo acf_esc_html(get_field('customer_section_title'));?></h2>
    <?php echo acf_esc_html(get_field('customer_section_text'));?> </div>
  </div>
  <div class="row justify-content-center align-items-center">
   <?php foreach( $images as $image ): ?>
   <div class="col-6 pe-5 ps-5 pe-sm-0 pe-sm-0 col-sm-4 col-lg-2 text-center single-logo"> <img class="img-responsive" src="<?php echo esc_url($image['url']); ?>" alt="<?php echo esc_attr($image['title']); ?>"> </div>
   <?php endforeach; ?>
  </div>
 </div>
</div>
<?php endif; ?>
<?php if( have_rows('cases') ): ?>
<div class="container">
 <div class="hero-logos">
    <div class="row">
   <div class="col-12 text-center pe-5 ps-5 mb-5">
    <h2><?php echo acf_esc_html(get_field('customer_section_title'));?></h2>
    <?php echo acf_esc_html(get_field('customer_section_text'));?> </div>
  </div>
  <div class="row justify-content-center align-items-center">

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

   <div class="col-6 pe-5 ps-5 pe-sm-0 pe-sm-0 col-sm-4 col-lg-2 text-center single-logo">

    <?php if( $logo_url ): ?>

      <?php if( $url ): ?>
        <a href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener">
      <?php endif; ?>

        <img 
          class="img-responsive"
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
<?php if(have_rows('services',986)): ?>
<div class="home-services">
 <div class="container">
  <div class="row">
   <div class="col-12 mb-5">
    <h2 class="h1"><?php echo acf_esc_html(get_field('services_section_title'));?></h2>
    <?php echo acf_esc_html(get_field('services_intro'));?> </div>
  </div>
  <div class="row">
   <?php while(have_rows('services',986)): the_row(); ?>
   <div class="col-md-6 mb-5">
    <?php if( get_sub_field('page_link')): ?>
    <a class="hvr-float" href="<?php echo (get_sub_field('page_link',986));?>">
    <?php endif; ?>
    <div class="home-single-service p-5 h-100" style="background: white">
     <div class="row align-items-center mb-3">
      <div class="col-10 col-md-9">
       <h2 class="h3 mb-0"><?php echo acf_esc_html(get_sub_field('title'));?></h2>
      </div>
      <div class="col-2 col-md-3 text-end">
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
</div>
<?php endif; ?>
<?php get_footer(); ?>
