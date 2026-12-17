<?php get_header(); ?>
<div class="ion-p-5">
<div class="ion-container">
 <div class="ion-row">
  <div class="ion-col-12">
   <h1>
    <?php the_title(); ?>
   </h1>
  </div>
 </div>
</div>
<div class="postarea blog">
 <div class="ion-container">
  <div class="ion-row">
   <div class="ion-col-md-9 ">
    <div class="blogpost ion-pe-md-5">
     <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
     <?php if ( function_exists( 'ionic_page_sections' ) ) { ionic_page_sections( 'above' ); } // Page Sections set to Show Above Page Content ?>
     <?php the_content(__('Read more', 'ionicnet'));?>
     <?php if ( function_exists( 'ionic_page_sections' ) ) { ionic_page_sections( 'below' ); } // Page Sections ?>
     <?php edit_post_link(__('(Edit)', 'ionicnet'), '', ''); ?>
     <?php endwhile; endif; ?>
    </div>
   </div>
   <div class="ion-col-md-3">
    <div class="blog-sidebar">
     <div class="recent-posts">
      <?php
      $current_post_id = get_the_ID();

      $args = array(
       'posts_per_page' => 5,
       'post__not_in' => array( $current_post_id ),
       'post_status' => 'publish'
      );

      $recent_posts_query = new WP_Query( $args );

      if ( $recent_posts_query->have_posts() ) {
       echo '<div class="recent-posts-sidebar">';
       echo '<h2>Recent Posts</h2>';
       echo '<div>';

       while ( $recent_posts_query->have_posts() ) {
        $recent_posts_query->the_post();

        // Get the first category of the post
        $categories = get_the_category();
        $icon_class = 'fa-regular fa-file-lines'; // default icon

        if ( !empty( $categories ) ) {
         $category_slug = sanitize_title( $categories[ 0 ]->name ); // use name to handle special chars like "&"
         $category_slug = str_replace( '&', 'and', strtolower( $category_slug ) );
         $category_slug = str_replace( ' ', '-', $category_slug ); // convert to slug format

         // Define icon mapping
         $icon_map = array(
          'wordpress' => 'fa-brands fa-wordpress',
          'usability' => 'fa-thin fa-user-check',
          'accessibility' => 'fa-thin fa-universal-access',
          'graphic-design' => 'fa-thin fa-pen-ruler',
          'resources' => 'fa-thin fa-book-open',
          'news-and-updates' => 'fa-thin fa-bullhorn',
         );

         if ( array_key_exists( $category_slug, $icon_map ) ) {
          $icon_class = $icon_map[ $category_slug ];
         }
        }
        ?>
      <h3> <span class="li-center"> <i class="<?php echo esc_attr($icon_class); ?>" aria-hidden="true"></i> <a href="<?php the_permalink(); ?>">
       <?php the_title(); ?>
       </a> </span> </h3>
      <?php
      }

      echo '</div>';
      echo '</div>';
      wp_reset_postdata();
      }
      else {
       echo '<p>No recent posts found.</p>';
      }
      ?>
     </div>
     <div class="categories">
      <h2>Categories</h2>
      <?php
      $categories = get_categories();
      if ( !empty( $categories ) ) {
       foreach ( $categories as $category ) {
        echo '<div class="cat-btn"><a href="' . esc_url( get_category_link( $category->term_id ) ) . '">' . esc_html( $category->name ) . '</a></div>';
       }
      }
      ?>
     </div>
    </div>
   </div>
  </div>
 </div>
</div>
<?php get_footer(); ?>
