<?php
/**
 * Template Name: Home 2
 */
?>
<?php get_header(); ?>
<div class="p-5 hero">
 <div class="container">
  <div class="row align-items-center">
   <div class="col-md-8 text-center text-md-start" style="z-index: 2; position: relative">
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
<?php $images = get_field('logos2'); if( $images ): ?>
<div class="container">
 <div class="hero-logos">
  <div class="row">
   <div class="col-12 text-center pe-5 ps-5 mb-5">
    <h2><?php echo acf_esc_html(get_field('customer_section_title'));?></h2>
    <?php echo acf_esc_html(get_field('customer_section_text'));?> </div>
  </div>
  <div class="row justify-content-center align-items-center">
   <?php foreach( $images as $image ): ?>
   <div class="col-6 col-sm-4 col-lg-2 text-center single-logo"> <img src="<?php echo esc_url($image['url']); ?>" alt="<?php echo esc_attr($image['title']); ?>"> </div>
   <?php endforeach; ?>
  </div>
 </div>
</div>
<?php endif; ?>
<div class="must-read">
<div class="container">
<div class="row mb-5 align-items-center">
 <div class="col-md-4">
  <h2>
  <?php echo acf_esc_html(get_field('er_title'));?>
  </h2>
 </div>
 <div class="col-md-7 offset-md-1"> <?php echo acf_esc_html(get_field('er_text'));?> </div>
</div>
<div class="row mt-5">
 <?php
 $recent = new WP_Query( [
  'cat' => 24,
  'posts_per_page' => 4
 ] );
 while ( $recent->have_posts() ): $recent->the_post();
 $medium = wp_get_attachment_image_src( get_post_thumbnail_id(), 'large' );
 ?>
 <div class="col-sm-6 col-lg-3"> 
  <a class="hvr-float single-box" href="<?php echo get_permalink(); ?>">
  <div class="single-box-post h-100">
   <h3>
    <?php the_title();?>
   </h3>
   <?php the_excerpt();?>
   
   <div class="icon-circle">
  <i class="fa-solid fa-angle-right" aria-hidden="true"></i>
</div>
   
  </div>
  </a> 
 </div>
 <?php endwhile; ?>
</div>
<?php if(have_rows('services')): ?>
<div class="home-services">
 <div class="container">
  <div class="row">
   <div class="col-12 mb-5">
    <h2 class="h1"><?php echo acf_esc_html(get_field('services_section_title'));?></h2>
    <?php echo acf_esc_html(get_field('services_section_title'));?> </div>
  </div>
  <div class="row">
   <?php while(have_rows('services')): the_row(); ?>
   <div class="col-md-4 mb-5">
    <div class="home-single-service p-5">
     <div class="row align-items-center mb-3">
      <div class="col-md-9">
       <h2 class="h3 mb-0"><?php echo acf_esc_html(get_sub_field('title'));?></h2>
      </div>
      <div class="col-md-3 text-end">
       <?php if( get_sub_field('service_icon')): ?>
       <span class="service-icon"> <img src="<?php echo get_sub_field('service_icon'); ?>" alt=""> </span>
       <?php endif; ?>
      </div>
     </div>
     <?php echo acf_esc_html(get_sub_field('text'));?> </div>
   </div>
   <?php endwhile; ?>
  </div>
 </div>
</div>
<?php endif; ?>
<?php get_footer(); ?>
