<?php get_header(); ?>
<div class="postarea">
 <div class="ion-container">
  <div class="ion-row">
   <div class="ion-col-12">
    <h1 class="page-title"><?php esc_html_e( 'Page not found', 'ionicnet' ); ?></h1>
    <p><?php esc_html_e( 'The page you were looking for may have moved or no longer exists.', 'ionicnet' ); ?></p>
    <p><a class="ion-btn ion-btn-primary" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Go to the home page', 'ionicnet' ); ?></a></p>
   </div>
  </div>
 </div>
</div>
<?php get_footer(); ?>
