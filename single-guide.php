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

    <!-- Recent Guides -->
    <div class="recent-posts">
      <?php
      $current_post_id = get_the_ID();

      $args = array(
        'post_type' => 'guide',
        'posts_per_page' => 5,
        'post__not_in' => array( $current_post_id ),
        'post_status' => 'publish',
      );

      $recent_guides_query = new WP_Query( $args );

      if ( $recent_guides_query->have_posts() ) {
        echo '<div class="recent-posts-sidebar">';
        echo '<h2>Recent Guides</h2>';
        echo '<div>';

        while ( $recent_guides_query->have_posts() ) {
          $recent_guides_query->the_post();

          // Get the first guide topic
          $topics = get_the_terms( get_the_ID(), 'guide_topic' );
          $icon_class = 'fa-regular fa-file-lines'; // default icon

          if ( !empty( $topics ) && !is_wp_error( $topics ) ) {
            $topic_slug = sanitize_title( $topics[0]->name );
            $topic_slug = str_replace( '&', 'and', strtolower( $topic_slug ) );
            $topic_slug = str_replace( ' ', '-', $topic_slug );

            // Define icon map
            $icon_map = array(
              'wcag' => 'fa-thin fa-universal-access',
              'wordpress' => 'fa-brands fa-wordpress',
              'usability' => 'fa-thin fa-user-check',
              'pdf-accessibility' => 'fa-thin fa-file-pdf',
              'ocr-investigations' => 'fa-thin fa-scale-balanced',
              'content-strategy' => 'fa-thin fa-pen-fancy',
            );

            if ( array_key_exists( $topic_slug, $icon_map ) ) {
              $icon_class = $icon_map[ $topic_slug ];
            }
          }
          ?>
          <h3>
            <span class="li-center">
              <i class="<?php echo esc_attr( $icon_class ); ?>" aria-hidden="true"></i>
              <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
            </span>
          </h3>
          <?php
        }

        echo '</div>';
        echo '</div>';
        wp_reset_postdata();
      } else {
        echo '<p>No recent guides found.</p>';
      }
      ?>
    </div>

    <!-- Guide Topics -->
    <div class="categories">
      <h2>Guide Topics</h2>
      <?php
      $topics = get_terms( array(
        'taxonomy' => 'guide_topic',
        'hide_empty' => true,
      ) );

      if ( !empty( $topics ) && !is_wp_error( $topics ) ) {
        foreach ( $topics as $topic ) {
          echo '<div class="cat-btn"><a href="' . esc_url( get_term_link( $topic ) ) . '">' . esc_html( $topic->name ) . '</a></div>';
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
