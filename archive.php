<?php get_header(); ?>

<div class="ion-p-5">
  <div class="ion-container">
    <div class="ion-row">
      <div class="ion-col-12">
        <h1>
          <?php 
            if (is_category()) {
              single_cat_title();
            } elseif (is_tag()) {
              single_tag_title();
            } elseif (is_author()) {
              the_post(); // queue the first post
              echo 'Author: ' . get_the_author();
              rewind_posts();
            } elseif (is_day()) {
              echo 'Daily Archives: ' . get_the_date();
            } elseif (is_month()) {
              echo 'Monthly Archives: ' . get_the_date('F Y');
            } elseif (is_year()) {
              echo 'Yearly Archives: ' . get_the_date('Y');
            } else {
              post_type_archive_title();
            }
          ?>
        </h1>
      </div>
    </div>
  </div>

  <div class="postarea blog">
    <div class="ion-container">
      <div class="ion-row">
        <div class="ion-col-md-9">
          <div class="blogpost ion-pe-md-5">

            <?php if (have_posts()) : ?>
              <?php while (have_posts()) : the_post(); ?>
                <article id="post-<?php the_ID(); ?>" <?php post_class('ion-mb-5'); ?>>
                  <h2>
                    <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                  </h2>
                  <div class="entry-meta ion-mb-1 text-muted">
                    Posted on <?php echo get_the_date(); ?> by <?php the_author(); ?>
                  </div>
                  <div class="entry-summary">
                    <?php the_excerpt(); ?>
                  </div>
                  <a class="ion-btn ion-btn-primary ion-mt-1" href="<?php the_permalink(); ?>">
                    Read more
                  </a>
                </article>
              <?php endwhile; ?>

              <div class="pagination ion-mt-3">
                <?php the_posts_pagination( [ 'mid_size' => 2, 'prev_text' => __( '« Prev', 'ionicnet' ), 'next_text' => __( 'Next »', 'ionicnet' ) ] ); ?>
              </div>
            <?php else : ?>
              <p><?php esc_html_e('No posts found.', 'ionicnet'); ?></p>
            <?php endif; ?>

          </div>
        </div>

        <div class="ion-col-md-3">
          <?php if (is_active_sidebar('sidebar-widgets')) : ?>
            <?php dynamic_sidebar('sidebar-widgets'); ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<?php get_footer(); ?>
