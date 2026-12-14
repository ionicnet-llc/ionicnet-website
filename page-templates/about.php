<?php
/**
 * Template Name: About
 */
?>
<?php get_header(); ?>
<?php //if (function_exists('custom_breadcrumbs')) {custom_breadcrumbs();}?>
<article id="content">
 <div class="postarea">
  <div class="hero-section">
   <div class="container">
    <div class="row mb-5">
     <div class="col-md-5"><img fetchpriority="high" decoding="async" src="https://media.istockphoto.com/id/1352833698/photo/cheerful-businesspeople-using-a-laptop-in-an-office.jpg?s=2048x2048&w=is&k=20&c=TqLLLXDetzTF4hxdZ9yxTTA3zKx05msWcNzA8AqIQsU=" class="attachment-full size-full wp-image-67" alt="" ></div>
     <div class="col-md-7 ps-5">
      <h1 class="page-title">
       <?php the_title(); ?>
      </h1>
      <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
      <?php the_content();?>
      <?php endwhile; endif; ?>
     </div>
    </div>
    <div class="stats">
     <div class="row text-center">
      <h2 class="h3 mb-5"><?php echo wp_kses_post(get_field('title')); ?></h2>
      <?php if( have_rows('stats') ): ?>
      <?php while( have_rows('stats') ): the_row(); ?>
      <div class="col-md-3 col-lg-2">
       <p><?php echo wp_kses_post(get_sub_field('stat')); ?></p>
      </div>
      <?php endwhile; ?>
      <?php endif; ?>
     </div>
    </div>
   </div>
  </div>
  <div class="mission">
   <div class="container">
    <div class="row">
     <div class="col-12 text-center">
      <h2><?php echo wp_kses_post(get_field('mission_title')); ?></h2>
     
     <p><?php echo wp_kses_post(get_field('mission_sibtitle')); ?></p>
      </div>
     <div class="mission-block radius"><?php echo wp_kses_post(get_field('mission_text')); ?></div>
    </div>
   </div>
  </div>
  
  
    <div class="whyus">
   <div class="container">
    <div class="row">
     <div class="col-12 text-center">
      <h2><?php echo wp_kses_post(get_field('why_title')); ?></h2>
     
     <?php echo wp_kses_post(get_field('why_text')); ?>
      </div>
     <div class="col-md-7">
    <?php if( have_rows('why') ): ?>
      <?php while( have_rows('why') ): the_row(); ?>
      <div class="why-list">
       <span><?php echo wp_kses_post(get_sub_field('icon')); ?></span>
       <span><?php echo wp_kses_post(get_sub_field('info')); ?></span>
      </div>
      <?php endwhile; ?>
      <?php endif; ?>
     
     </div>
     <div class="col-md-5"><img fetchpriority="high" decoding="async" src="https://userway.org/blog/wp-content/uploads/2022/01/E-commerce-Websites-Digital-Accessibility.jpg" class="attachment-full size-full wp-image-67" alt="" ></div>
    </div>
   </div>
  </div>
  
 </div>
</article>
<?php get_footer(); ?>
