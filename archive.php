<?php get_header(); ?>

<div class="p-5">
  <div class="container">
    <div class="row">
      <div class="col-12">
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
    <div class="container">
      <div class="row">
        <div class="col-md-9">
          <div class="blogpost pe-md-5">

            <?php if (have_posts()) : ?>
              <?php while (have_posts()) : the_post(); ?>
                <article id="post-<?php the_ID(); ?>" <?php post_class('mb-5'); ?>>
                  <h2>
                    <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                  </h2>
                  <div class="entry-meta mb-2 text-muted">
                    Posted on <?php echo get_the_date(); ?> by <?php the_author(); ?>
                  </div>
                  <div class="entry-summary">
                    <?php the_excerpt(); ?>
                  </div>
                  <a class="btn btn-outline-primary mt-2" href="<?php the_permalink(); ?>">
                    Read more
                  </a>
                </article>
              <?php endwhile; ?>

              <nav class="pagination mt-4">
                <?php the_posts_pagination(); ?>
              </nav>
            <?php else : ?>
              <p><?php _e('No posts found.', 'ionicnet'); ?></p>
            <?php endif; ?>

          </div>
        </div>

        <div class="col-md-3">
          <?php if (is_active_sidebar('sidebar-widgets')) : ?>
            <?php dynamic_sidebar('sidebar-widgets'); ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<?php if (have_posts()) : ?>
  <?php while (have_posts()) : the_post(); ?>
    <!-- Your article loop content here -->
  <?php endwhile; ?>

  <!-- Pagination -->
  <nav class="pagination mt-4" aria-label="Post navigation">
    <?php
      the_posts_pagination([
        'mid_size'  => 2,
        'prev_text' => __('« Prev', 'ionicnet'),
        'next_text' => __('Next »', 'ionicnet'),
      ]);
    ?>
  </nav>
<?php else : ?>
  <p><?php _e('No posts found.', 'ionicnet'); ?></p>
<?php endif; ?>

<?php get_footer(); ?>
