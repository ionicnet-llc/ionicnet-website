<?php get_header(); ?>
<div class="postarea">
 <div class="ion-container">
  <div class="ion-row">
   <div class="ion-col-12">
    <?php if ( have_posts() ) : ?>
    <h1 class="page-title"><?php echo is_search() ? esc_html( sprintf( __( 'Search results for “%s”', 'ionicnet' ), get_search_query() ) ) : esc_html( wp_get_document_title() ); ?></h1>
    <?php while ( have_posts() ) : the_post(); ?>
    <article <?php post_class( 'ion-mb-5' ); ?>>
     <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
     <?php the_excerpt(); ?>
    </article>
    <?php endwhile; ?>
    <?php the_posts_pagination( [ 'mid_size' => 2 ] ); ?>
    <?php else : ?>
    <h1 class="page-title"><?php esc_html_e( 'Nothing found', 'ionicnet' ); ?></h1>
    <p><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Go to the home page', 'ionicnet' ); ?></a></p>
    <?php endif; ?>
   </div>
  </div>
 </div>
</div>
<?php get_footer(); ?>
