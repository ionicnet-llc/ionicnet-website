<?php
/**
 * Template Name: About Us
 */
?>
<?php get_header(); ?>
<div class="postarea">
 <div class="container">
  <div class="row">
   <div class="col-md-10">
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
    <div class="row gx-lg-5">
     <div class="col-md-6"> <?php echo acf_esc_html(get_field('thalita'));?> </div>
     <div class="col-md-6"> <?php echo acf_esc_html(get_field('harrison'));?> </div>
    </div>
   </div>
   <div class="col-md-2 text-center mt-md-5">
    <div class="col-12 text-center mb-5"> <a href="https://www.dhs.gov/trusted-tester" target="_blank" rel="noopener"><img class="badges " src="<?php echo esc_url( get_theme_file_uri() ); ?>/assets/images/TT-Badge.png?ver=1a" alt="Section 508 Trusted tester"><span class="visually-hidden"> (opens in a new tab)</span></a> </div>
    <div class="col-12 text-center mb-5"> <a target="_blank" rel="noopener" href="https://www.credly.com/earner/earned/badge/bbc65f68-d5b7-44a1-b48c-65d76dc48e63"><img class="badges" src="<?php echo esc_url( get_theme_file_uri() ); ?>/assets/images/im2.svg?ver=1a" alt="IAAP Certified in Accessibility Core Competencies"><span class="visually-hidden"> (opens in a new tab)</span></a></div>
    <div class="col-12 text-center mb-5"><a target="_blank" rel="noopener" href="https://support.freedomscientific.com/Services/TrainingAndCertification/JAWSCertifiedIndividuals?#:~:text=Ortega%2C%20Thalita"> <img class="badges " src="<?php echo esc_url( get_theme_file_uri() ); ?>/assets/images/jcl.svg?ver=1a" alt="JAWS Certified, 2026"><span class="visually-hidden"> (opens in a new tab)</span></a> </div>
     <div class="col-12 text-center mb-5"><a target="_blank" rel="noopener" href="https://certification.nvaccess.org/?query=ionicnet&country=&submit=Search"> <img class="badges " src="<?php echo esc_url( get_theme_file_uri() ); ?>/assets/images/nvda-certified-expert-2025.png" alt="NVDA Certified, 2025"><span class="visually-hidden"> (opens in a new tab)</span></a> </div>
    <div class="col-12 text-center mb-5"> <img class="badges" src="<?php echo esc_url( get_theme_file_uri() ); ?>/assets/images/SBE-NJ.svg?ver=1a" alt="SBE NJ"> </div>
    <div class="col-12 text-center"> <img class="badges" src="<?php echo esc_url( get_theme_file_uri() ); ?>/assets/images/im3.svg?ver=1a" alt="ALA Associate Member"> </div>
    <div class="row d-none">
     <div class="col-md-4"></div>
     <div class="col-md-4"></div>
    </div>
   </div>
  </div>
 </div>
</div>
<?php get_footer(); ?>
