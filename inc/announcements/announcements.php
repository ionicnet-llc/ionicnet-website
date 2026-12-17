<?php
/**
 * Announcements
 * File: /inc/announcements/announcements.php
 * Version: 1.0 (12/17/26)
 *
 * Short messages shown in a bar at the top of the website, with an optional expiration date. The same module as the
 * library websites' Library Alerts 2.4.2, under its own name: post type ion_announcement, options ion_announcement_*.
 *
 * - Announcements > Add New: write the message; Expiration (date, time, move to Draft or Trash) is in the side box.
 * - Announcements > Settings: every page or home page only, dismissible or not, how long a dismiss lasts.
 * - Drag the rows in the list to change the order (or Alt + Up/Down arrow on a row's link).
 * - Text only: no images or files.
 * - Loaded with AJAX after the page, so page caching can't show an old announcement.
 * - REST API: /wp-json/announcements/v1/announcements
 * - Expiration uses the website's timezone (Settings > General): choose a city (New York), not UTC-5.
 *
 * Different from Library Alerts 2.4.2: "Home Page Only" works (the AJAX request was taken for a page other than the
 * home page, so nothing showed).
 *
 * announcements.js and announcements.css are joined into production.js and production.css by inc/js-bundle.
 * functions.php: require_once get_theme_file_path( 'inc/announcements/announcements.php' );
 */

// Ensure the file is being run within the WordPress context
if ( !defined( 'ABSPATH' ) ) {
 exit;
}

// Register Announcement Custom Post Type
function register_ion_announcement_post_type() {
 $labels = array(
  'name' => 'Announcements',
  'singular_name' => 'Announcement',
  'menu_name' => 'Announcements',
  'add_new' => 'Add New Announcement',
  'add_new_item' => 'Add New Announcement',
  'edit_item' => 'Edit Announcement',
  'new_item' => 'New Announcement',
  'view_item' => 'View Announcement',
  'search_items' => 'Search Announcements',
  'not_found' => 'No announcements found',
  'not_found_in_trash' => 'No announcements found in Trash'
 );

 $args = array(
  'labels' => $labels,
  'public' => false,
  'publicly_queryable' => false,
  'show_ui' => true,
  'show_in_menu' => true,
  'show_in_admin_bar' => true,
  'menu_position' => 2,
  'menu_icon' => 'dashicons-megaphone',
  'capability_type' => 'ion_announcement',
  'map_meta_cap' => true,
  'hierarchical' => false,
  'supports' => array( 'title', 'editor', 'author', 'revisions' ),
  'has_archive' => false,
  'rewrite' => false,
  'query_var' => false,
  'exclude_from_search' => true,
  'show_in_rest' => false
 );

 register_post_type( 'ion_announcement', $args );
}
add_action( 'init', 'register_ion_announcement_post_type' );

// No media in announcements. Announcements are short text banners:
// the announcement editor has no Add Media button, no drag-and-drop upload and no pasted images, and the server refuses
// any file uploaded for an announcement. Images already inside an announcement are not removed.
function ion_announcement_is_announcement_screen() {
 $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
 return $screen && 'ion_announcement' === $screen->post_type;
}

function ion_announcement_editor_settings( $settings, $editor_id ) {
 if ( ion_announcement_is_announcement_screen() ) {
  $settings[ 'media_buttons' ] = false;
  $settings[ 'drag_drop_upload' ] = false;
 }
 return $settings;
}
add_filter( 'wp_editor_settings', 'ion_announcement_editor_settings', 10, 2 );

function ion_announcement_tinymce_no_pasted_images( $init ) {
 if ( ion_announcement_is_announcement_screen() ) {
  $init[ 'paste_data_images' ] = false;
 }
 return $init;
}
add_filter( 'tiny_mce_before_init', 'ion_announcement_tinymce_no_pasted_images' );

function ion_announcement_block_uploads( $file ) {
 // phpcs:ignore WordPress.Security.NonceVerification -- read only; core checks the upload nonce.
 $post_id = isset( $_REQUEST[ 'post_id' ] ) ? absint( wp_unslash( $_REQUEST[ 'post_id' ] ) ) : 0;
 if ( $post_id && 'ion_announcement' === get_post_type( $post_id ) ) {
  $file[ 'error' ] = 'Announcements can\'t have images or files. Link to a page or a document in the Media Library instead.';
 }
 return $file;
}
add_filter( 'wp_handle_upload_prefilter', 'ion_announcement_block_uploads' );
add_filter( 'wp_handle_sideload_prefilter', 'ion_announcement_block_uploads' );

// Who posted and who edited: announcements support Author and Revisions (see register_ion_announcement_post_type()).
// The list shows the Author column (core) and a Last Edited By column; the edit screen shows the Author box and,
// after the first change, the Revisions box with who made each change and when.
function ion_announcement_last_edited_column( $columns ) {
 $new_columns = array();
 foreach ( $columns as $key => $label ) {
  if ( 'date' === $key ) {
   $new_columns[ 'last_edited_by' ] = 'Last Edited By';
  }
  $new_columns[ $key ] = $label;
 }
 if ( ! isset( $new_columns[ 'last_edited_by' ] ) ) {
  $new_columns[ 'last_edited_by' ] = 'Last Edited By';
 }
 return $new_columns;
}
add_filter( 'manage_ion_announcement_posts_columns', 'ion_announcement_last_edited_column', 20 );

function ion_announcement_last_edited_column_content( $column, $post_id ) {
 if ( 'last_edited_by' !== $column ) {
  return;
 }
 $user_id = (int) get_post_meta( $post_id, '_edit_last', true );
 $user = $user_id ? get_userdata( $user_id ) : false;
 if ( ! $user ) {
  echo '&mdash;';
  return;
 }
 echo esc_html( $user->display_name ) . '<br>' . esc_html( get_the_modified_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $post_id ) );
}
add_action( 'manage_ion_announcement_posts_custom_column', 'ion_announcement_last_edited_column_content', 10, 2 );

// Map meta capabilities
function ion_announcement_map_meta_cap( $caps, $cap, $user_id, $args ) {
 // If not dealing with our post type, return original caps
 if ( !in_array( $cap, array(
   'edit_ion_announcement',
   'delete_ion_announcement',
   'read_ion_announcement',
   'edit_ion_announcements',
   'edit_others_ion_announcements',
   'publish_ion_announcements',
   'read_private_ion_announcements',
   'delete_ion_announcements',
   'delete_others_ion_announcements',
   'delete_private_ion_announcements',
   'delete_published_ion_announcements',
   'edit_private_ion_announcements',
   'edit_published_ion_announcements'
  ), true ) ) {
  return $caps;
 }

 // Map capabilities based on the specific capability being checked
 switch ( $cap ) {
  case 'edit_ion_announcement':
  case 'delete_ion_announcement':
  case 'read_ion_announcement':
   $post = get_post( $args[ 0 ] );
   if ( !$post ) {
    $caps[] = 'do_not_allow';
    break;
   }

   $post_type = get_post_type_object( $post->post_type );
   if ( !$post_type ) {
    $caps[] = 'do_not_allow';
    break;
   }

   // Map to standard capabilities
   if ( 'edit_ion_announcement' == $cap ) {
    if ( $user_id == $post->post_author ) {
     $caps[] = 'edit_posts';
    } else {
     $caps[] = 'edit_others_posts';
    }
   } elseif ( 'delete_ion_announcement' == $cap ) {
    if ( $user_id == $post->post_author ) {
     $caps[] = 'delete_posts';
    } else {
     $caps[] = 'delete_others_posts';
    }
   } elseif ( 'read_ion_announcement' == $cap ) {
    if ( 'private' != $post->post_status || $user_id == $post->post_author ) {
     $caps[] = 'read';
    } else {
     $caps[] = 'read_private_posts';
    }
   }
   break;

  case 'edit_ion_announcements':
  case 'edit_others_ion_announcements':
  case 'publish_ion_announcements':
  case 'read_private_ion_announcements':
   // Map to standard capabilities
   $caps[] = 'edit_posts';
   break;

  case 'delete_ion_announcements':
  case 'delete_others_ion_announcements':
  case 'delete_private_ion_announcements':
  case 'delete_published_ion_announcements':
   $caps[] = 'delete_posts';
   break;

  case 'edit_private_ion_announcements':
  case 'edit_published_ion_announcements':
   $caps[] = 'edit_posts';
   break;
 }

 return $caps;
}
add_filter( 'map_meta_cap', 'ion_announcement_map_meta_cap', 10, 4 );

// Assign proper capabilities to editor and administrator
function assign_ion_announcement_caps_to_roles() {
 $roles = [ 'editor', 'administrator' ];

 $caps = [
  'edit_ion_announcement',
  'read_ion_announcement',
  'delete_ion_announcement',
  'edit_ion_announcements',
  'edit_others_ion_announcements',
  'publish_ion_announcements',
  'read_private_ion_announcements',
  'delete_ion_announcements',
  'delete_others_ion_announcements',
  'delete_private_ion_announcements',
  'delete_published_ion_announcements',
  'edit_private_ion_announcements',
  'edit_published_ion_announcements'
 ];

 foreach ( $roles as $role_name ) {
  $role = get_role( $role_name );
  if ( !$role ) continue;

  foreach ( $caps as $cap ) {
   $role->add_cap( $cap );
  }
 }
}
add_action( 'admin_init', 'assign_ion_announcement_caps_to_roles' );

// Add Settings Page under Announcements
function ion_announcements_settings_page() {
 add_submenu_page(
  'edit.php?post_type=ion_announcement', // Parent slug
  'Announcement Settings', // Page title
  'Settings', // Menu title
  'edit_posts', // Standard capability for editors and above
  'ion-announcement-settings', // Menu slug
  'ion_announcement_settings_callback' // Callback function
 );
}
add_action( 'admin_menu', 'ion_announcements_settings_page' );

// Settings Page Callback
function ion_announcement_settings_callback() {
 // Manual trigger for testing
 if ( isset( $_POST[ 'manually_check_expirations' ], $_POST[ 'manual_check_nonce' ] ) &&
      wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ 'manual_check_nonce' ] ) ), 'manual_expiration_check' ) ) {
  // Temporarily enable logging for manual check
  update_option( 'ion_announcements_debug_logging', 1 );
  check_expired_ion_announcements();
  update_option( 'ion_announcements_debug_logging', 0 );
  echo '<div class="notice notice-success is-dismissible"><p>Manually checked for expired announcements! With debug logging on, details are in the PHP error log (wp-content/debug.log when WP_DEBUG_LOG is on).</p></div>';
 }
 
 // Save settings if form is submitted
 if ( isset( $_POST[ 'ion_announcement_settings_nonce' ] ) &&
  wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ 'ion_announcement_settings_nonce' ] ) ), 'save_ion_announcement_settings' ) ) {

  $display_option = isset( $_POST[ 'announcement_display_option' ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'announcement_display_option' ] ) ) : 'sitewide';
  $dismissible = isset( $_POST[ 'announcement_dismissible' ] ) ? 1 : 0;
  $dismiss_duration = isset( $_POST[ 'announcement_dismiss_duration' ] ) ? intval( wp_unslash( $_POST[ 'announcement_dismiss_duration' ] ) ) : 10;
  $debug_logging = isset( $_POST[ 'announcement_debug_logging' ] ) ? 1 : 0;
  $cron_interval = isset( $_POST[ 'announcement_cron_interval' ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'announcement_cron_interval' ] ) ) : 'every_fifteen_minutes';

  update_option( 'ion_announcement_display_option', $display_option );
  update_option( 'ion_announcement_dismissible', $dismissible );
  update_option( 'ion_announcement_dismiss_duration', $dismiss_duration );
  update_option( 'ion_announcements_debug_logging', $debug_logging );
  update_option( 'ion_announcements_cron_interval', $cron_interval );
  
  // Reschedule cron - always clear and reschedule to ensure it's set correctly
  wp_clear_scheduled_hook( 'check_ion_announcements_hook' );
  wp_schedule_event( time(), $cron_interval, 'check_ion_announcements_hook' );

  // Update the announcements version to bust caches
  ion_announcements_update_version();

  // Display success message
  echo '<div class="notice notice-success is-dismissible"><p>Settings saved successfully! Cache cleared and cron rescheduled.</p></div>';
 }

 // Get current settings
 $display_option = get_option( 'ion_announcement_display_option', 'sitewide' );
 $dismissible = get_option( 'ion_announcement_dismissible', 1 );
 $dismiss_duration = get_option( 'ion_announcement_dismiss_duration', 10 );
 $debug_logging = get_option( 'ion_announcements_debug_logging', 0 );
 $cron_interval = get_option( 'ion_announcements_cron_interval', 'every_fifteen_minutes' );
 
 // Get cron info AFTER settings are potentially saved
 $next_cron = wp_next_scheduled( 'check_ion_announcements_hook' );
 $current_schedule = wp_get_schedule( 'check_ion_announcements_hook' );
 $cron_status = $next_cron ? 'Scheduled' : 'NOT SCHEDULED';
 $next_run = $next_cron ? date( 'Y-m-d H:i:s', $next_cron ) : 'Never';
 $time_until = $next_cron ? human_time_diff( time(), $next_cron ) : 'N/A';
 $interval_display = [ 'every_minute' => 'every 1 minute', 'every_five_minutes' => 'every 5 minutes', 'every_fifteen_minutes' => 'every 15 minutes' ][ $current_schedule ] ?? 'every 15 minutes';
 ?>
<div class="wrap">
 <h1>Announcement Settings</h1>
 
 <?php
 // Check if timezone is properly configured
 $timezone_string = get_option('timezone_string');
 $gmt_offset = get_option('gmt_offset');
 
 if (empty($timezone_string) || $timezone_string === 'UTC') {
  ?>
  <div class="notice notice-warning">
   <p><strong>⚠️ Timezone Warning:</strong> Your WordPress timezone is set to a UTC offset instead of a city/region. 
   This may cause issues with announcement expiration times and won't automatically adjust for Daylight Saving Time.</p>
   <p><strong>Recommended:</strong> Go to <a href="<?php echo esc_url( admin_url( 'options-general.php' ) ); ?>">Settings → General</a> 
   and select your local city (e.g., "America/New_York" for New Jersey) instead of a UTC±offset.</p>
  </div>
  <?php
 }
 ?>
 
 <form method="post" action="">
  <?php wp_nonce_field('save_ion_announcement_settings', 'ion_announcement_settings_nonce'); ?>
  <table class="form-table">
   <tr>
    <th scope="row">Display Announcements On</th>
    <td>
     <fieldset>
      <legend class="screen-reader-text">Display Announcements On</legend>
      <label>
       <input type="radio" name="announcement_display_option" value="homepage" <?php checked('homepage', $display_option); ?>>
       Home Page Only </label>
      <br>
      <label>
       <input type="radio" name="announcement_display_option" value="sitewide" <?php checked('sitewide', $display_option); ?>>
       All Pages (Sitewide) </label>
      <p class="description"> Choose where announcements should be displayed on your website. </p>
     </fieldset>
    </td>
   </tr>
   <tr>
    <th scope="row">Dismissible Announcements</th>
    <td>
     <label>
      <input type="checkbox" name="announcement_dismissible" value="1" <?php checked(1, $dismissible); ?>>
      Allow users to close announcements temporarily </label>
     <p class="description">When enabled, users can click an X button to hide announcements temporarily.</p>
    </td>
   </tr>
   <tr>
    <th scope="row">Dismiss Duration</th>
    <td>
     <input type="number" name="announcement_dismiss_duration" value="<?php echo esc_attr($dismiss_duration); ?>" min="1" max="1440" style="width: 80px;">
     <span>minutes</span>
     <p class="description">How long announcements stay hidden after being dismissed (1-1440 minutes).</p>
    </td>
   </tr>
   <tr>
    <th scope="row">Debug Logging</th>
    <td>
     <label>
      <input type="checkbox" name="announcement_debug_logging" value="1" <?php checked(1, $debug_logging); ?>>
      Enable debug logging for expiration checks
     </label>
     <p class="description">When enabled, writes each expiration check to the PHP error log (wp-content/debug.log when WP_DEBUG_LOG is on). Only enable when troubleshooting.</p>
    </td>
   </tr>
   <tr>
    <th scope="row">Expiration Check Frequency</th>
    <td>
     <fieldset>
      <legend class="screen-reader-text">Expiration Check Frequency</legend>
      <label>
       <input type="radio" name="announcement_cron_interval" value="every_minute" <?php checked('every_minute', $cron_interval); ?>>
       Every 1 minute (fastest - may increase server load)
      </label>
      <br>
      <label>
       <input type="radio" name="announcement_cron_interval" value="every_five_minutes" <?php checked('every_five_minutes', $cron_interval); ?>>
       Every 5 minutes
      </label>
      <br>
      <label>
       <input type="radio" name="announcement_cron_interval" value="every_fifteen_minutes" <?php checked('every_fifteen_minutes', $cron_interval); ?>>
       Every 15 minutes (recommended)
      </label>
      <p class="description">
       How often to check for and process expired announcements. Note: Announcements stop displaying immediately when they expire. 
       This setting only controls how quickly they're moved to Draft/Trash in the admin. 
       <strong>Every 1 minute may increase server load on high-traffic sites.</strong>
      </p>
     </fieldset>
    </td>
   </tr>
  </table>
  <?php submit_button('Save Settings'); ?>
 </form>
 
 <hr>
 
 <h2>Automatic Expiration Status</h2>
 <p class="description">
  The plugin automatically checks for expired announcements (every 15 minutes by default) and moves them to Draft or Trash based on your settings.
 </p>
 
 <table class="form-table">
  <tr>
   <th scope="row">Cron Job Status</th>
   <td>
    <strong style="color: <?php echo $next_cron ? '#46b450' : '#dc3232'; ?>;">
     <?php echo esc_html( $cron_status ); ?>
    </strong>
    <?php if ( !$next_cron ): ?>
     <p class="description" style="color: #dc3232;">
      ⚠️ The automatic expiration check is not scheduled! This may happen if WP-Cron is disabled. 
      Try deactivating and reactivating the plugin to reschedule it.
     </p>
    <?php endif; ?>
   </td>
  </tr>
  <?php if ( $next_cron ): ?>
  <tr>
   <th scope="row">Check Frequency</th>
   <td>
    <?php echo esc_html( ucfirst( $interval_display ) ); ?>
    <p class="description">Change this in the "Expiration Check Frequency" setting below.</p>
   </td>
  </tr>
  <tr>
   <th scope="row">Next Automatic Check</th>
   <td>
    <?php echo esc_html( $next_run ); ?> (in <?php echo esc_html( $time_until ); ?>)
    <p class="description">WordPress cron runs when someone visits your site. If your site has low traffic, the check may be delayed.</p>
   </td>
  </tr>
  <?php endif; ?>
  <tr>
   <th scope="row">Manual Check</th>
   <td>
    <form method="post" action="" style="display: inline;">
     <?php wp_nonce_field( 'manual_expiration_check', 'manual_check_nonce' ); ?>
     <button type="submit" name="manually_check_expirations" class="button">Check for Expired Announcements Now</button>
    </form>
    <p class="description">Click this button to immediately check and process any expired announcements.</p>
   </td>
  </tr>
 </table>
 
 <hr>
 
 <h2>Cache Information</h2>
 <p><strong>Current Announcement Version:</strong> <?php echo esc_html( get_option( 'ion_announcements_version', '1' ) ); ?></p>
 <p class="description">
  This plugin works with most caching plugins. The announcements are loaded dynamically via AJAX to avoid cache issues.<br>
  If you're using a caching plugin and announcements aren't updating, try clearing your cache or excluding the announcements AJAX endpoint from caching.
 </p>
 
 <h3>Popular Cache Plugin Configuration</h3>
 <ul style="list-style: disc; margin-left: 20px;">
  <li><strong>AccelerateWP:</strong> The announcements use AJAX and work automatically with AccelerateWP's server-level caching.</li>
  <li><strong>WP Rocket:</strong> The announcements use AJAX and should work automatically. If needed, exclude <code>/wp-admin/admin-ajax.php?action=load_ion_announcements</code> from cache.</li>
  <li><strong>W3 Total Cache:</strong> Go to Performance > Page Cache > Advanced. Add <code>ion_announcements_dismissed</code> to "Rejected cookies" list.</li>
  <li><strong>WP Super Cache:</strong> Announcements load via AJAX and should work automatically.</li>
  <li><strong>LiteSpeed Cache:</strong> The announcements use AJAX and should work automatically.</li>
  <li><strong>Cloudflare:</strong> Create a page rule to bypass cache for <code>*/wp-admin/admin-ajax.php*action=load_ion_announcements*</code></li>
 </ul>
 
 <hr>
 
 <h2>REST API for Third-Party Apps</h2>
 <p class="description">
  The Announcements plugin provides a REST API that allows third-party applications (mobile apps, digital signage, external websites) to access your active announcements.
 </p>
 
 <h3>API Endpoints</h3>
 
 <h4>1. Get All Active Announcements</h4>
 <p><code>GET <?php echo esc_html( rest_url( 'announcements/v1/announcements' ) ); ?></code></p>
 <p class="description">Returns all currently active (published and not expired) announcements.</p>
 
 <p><strong>Parameters:</strong></p>
 <ul style="list-style: disc; margin-left: 20px;">
  <li><code>format</code> (optional) - Response format: <code>json</code> (default) or <code>html</code></li>
 </ul>
 
 <p><strong>Example Requests:</strong></p>
 <ul style="list-style: none; margin-left: 20px; font-family: monospace; font-size: 12px;">
  <li style="margin-bottom: 5px;">JSON: <code><?php echo esc_html( rest_url( 'announcements/v1/announcements' ) ); ?></code></li>
  <li>HTML: <code><?php echo esc_html( rest_url( 'announcements/v1/announcements?format=html' ) ); ?></code></li>
 </ul>
 
 <h4>2. Get Single Announcement</h4>
 <p><code>GET <?php echo esc_html( rest_url( 'announcements/v1/announcements/{id}' ) ); ?></code></p>
 <p class="description">Returns a specific announcement by ID (if active).</p>
 
 <p><strong>Example:</strong> <code style="font-size: 12px;"><?php echo esc_html( rest_url( 'announcements/v1/announcements/123' ) ); ?></code></p>
 
 <h3>Response Format (JSON)</h3>
 <p>The JSON response includes:</p>
 <ul style="list-style: disc; margin-left: 20px;">
  <li><strong>announcements</strong> - Array of announcement objects with ID, title, content (raw and rendered), expiration info, publish/modified dates, and display order</li>
  <li><strong>count</strong> - Number of active announcements</li>
  <li><strong>settings</strong> - Current plugin settings (dismissible, duration, display option)</li>
  <li><strong>timestamp</strong> - Server time when the request was processed</li>
 </ul>
 
 <h3>Use Cases</h3>
 <ul style="list-style: disc; margin-left: 20px;">
  <li><strong>Mobile Apps:</strong> Display announcements in iOS/Android apps</li>
  <li><strong>Digital Signage:</strong> Show announcements on displays</li>
  <li><strong>External Websites:</strong> Display announcements on partner/affiliate websites</li>
  <li><strong>Custom Integrations:</strong> Feed announcements into other systems or dashboards</li>
 </ul>
 
 <h3>Testing the API</h3>
 <p>
  <a href="<?php echo esc_url( rest_url( 'announcements/v1/announcements' ) ); ?>" target="_blank" class="button">View JSON Response</a>
  <a href="<?php echo esc_url( rest_url( 'announcements/v1/announcements?format=html' ) ); ?>" target="_blank" class="button">View HTML Response</a>
 </p>
 
 <p class="description" style="margin-top: 10px;">
  <strong>Note:</strong> The REST API is publicly accessible and does not require authentication. Only published, non-expired announcements are returned.
 </p>
</div>
<?php
}

// Add Meta Box for Expiration Date and Action
function add_ion_announcement_meta_boxes() {
 add_meta_box(
  'ion_announcement_expiration',
  'Announcement Expiration',
  'ion_announcement_expiration_callback',
  'ion_announcement',
  'side',
  'high'
 );
}
add_action( 'add_meta_boxes', 'add_ion_announcement_meta_boxes' );

// Meta Box Callback
function ion_announcement_expiration_callback( $post ) {
 wp_nonce_field( 'ion_announcement_expiration_nonce', 'ion_announcement_expiration_nonce' );

 $expiration_date = get_post_meta( $post->ID, '_announcement_expiration_date', true );
 $expiration_time = get_post_meta( $post->ID, '_announcement_expiration_time', true );
 $expiration_action = get_post_meta( $post->ID, '_announcement_expiration_action', true );

 ?>
<p>
 <label for="announcement_expiration_date">Expiration Date:</label>
 <br>
 <input type="date" id="announcement_expiration_date" name="announcement_expiration_date" value="<?php echo esc_attr($expiration_date); ?>">
</p>
<p>
 <label for="announcement_expiration_time">Expiration Time:</label>
 <br>
 <input type="time" id="announcement_expiration_time" name="announcement_expiration_time" value="<?php echo esc_attr($expiration_time); ?>">
</p>
<p>
 <label for="announcement_expiration_action">After Expiration:</label>
 <br>
 <select id="announcement_expiration_action" name="announcement_expiration_action">
  <option value="" <?php selected($expiration_action, ''); ?>>-- Select Action --</option>
  <option value="draft" <?php selected($expiration_action, 'draft'); ?>>Move to Draft</option>
  <option value="trash" <?php selected($expiration_action, 'trash'); ?>>Move to Trash</option>
 </select>
</p>
<?php
}

// Save Meta Box Data
function save_ion_announcement_meta( $post_id ) {
 if ( !isset( $_POST[ 'ion_announcement_expiration_nonce' ] ) ||
  !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ 'ion_announcement_expiration_nonce' ] ) ), 'ion_announcement_expiration_nonce' ) ) {
  return;
 }

 if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
  return;
 }

 if ( !current_user_can( 'edit_ion_announcement', $post_id ) ) {
  return;
 }

 if ( isset( $_POST[ 'announcement_expiration_date' ] ) ) {
  update_post_meta( $post_id, '_announcement_expiration_date', sanitize_text_field( wp_unslash( $_POST[ 'announcement_expiration_date' ] ) ) );
 }

 if ( isset( $_POST[ 'announcement_expiration_time' ] ) ) {
  update_post_meta( $post_id, '_announcement_expiration_time', sanitize_text_field( wp_unslash( $_POST[ 'announcement_expiration_time' ] ) ) );
 }

 if ( isset( $_POST[ 'announcement_expiration_action' ] ) ) {
  update_post_meta( $post_id, '_announcement_expiration_action', sanitize_text_field( wp_unslash( $_POST[ 'announcement_expiration_action' ] ) ) );
 }

 // Update announcements version to bust caches when announcements are modified
 ion_announcements_update_version();
}
add_action( 'save_post_ion_announcement', 'save_ion_announcement_meta' );

// Update announcements version for cache busting
function ion_announcements_update_version() {
 update_option( 'ion_announcements_version', time() );
}

// Order: new announcements go last and the order is renumbered 1, 2, 3...
// with no gaps or duplicates, also after a permanent delete.
// Resequence all announcement menu_order values to a clean 1-based sequence.
// Ordered by current menu_order ASC then ID ASC so existing relative
// order is preserved; gaps and duplicates are eliminated.
function resequence_ion_announcement_menu_order() {
 global $wpdb;

 $ids = $wpdb->get_col(
  "SELECT ID FROM {$wpdb->posts}
   WHERE post_type = 'ion_announcement'
   AND post_status NOT IN ('trash', 'auto-draft')
   ORDER BY menu_order ASC, ID ASC"
 );

 foreach ( $ids as $position => $id ) {
  $wpdb->update(
   $wpdb->posts,
   array( 'menu_order' => $position + 1 ),
   array( 'ID' => absint( $id ) )
  );
 }
}

// Assign menu_order to new announcements and keep sequence clean
function set_ion_announcement_menu_order( $post_id, $post, $update ) {
 if ( $post->post_type !== 'ion_announcement' ) {
  return;
 }

 if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
  return;
 }

 // Only act when this is a new post (menu_order still 0)
 if ( $update && $post->menu_order != 0 ) {
  return;
 }

 remove_action( 'save_post', 'set_ion_announcement_menu_order', 10 );
 resequence_ion_announcement_menu_order();
 add_action( 'save_post', 'set_ion_announcement_menu_order', 10, 3 );

 ion_announcements_update_version();
}
add_action( 'save_post', 'set_ion_announcement_menu_order', 10, 3 );

function ion_announcement_after_delete( $post_id ) {
 $post = get_post( $post_id );
 if ( ! $post || $post->post_type !== 'ion_announcement' ) {
  return;
 }
 resequence_ion_announcement_menu_order();
 ion_announcements_update_version();
}
add_action( 'after_delete_post', 'ion_announcement_after_delete' );

// Add Custom Cron Intervals
function ion_announcement_cron_schedules( $schedules ) {
 $schedules[ 'every_minute' ] = array(
  'interval' => 60, // 60 seconds = 1 minute
  'display' => __( 'Every Minute' )
 );
 $schedules[ 'every_five_minutes' ] = array(
  'interval' => 300, // 300 seconds = 5 minutes
  'display' => __( 'Every 5 Minutes' )
 );
 $schedules[ 'every_fifteen_minutes' ] = array(
  'interval' => 900, // 900 seconds = 15 minutes
  'display' => __( 'Every 15 Minutes' )
 );
 return $schedules;
}
add_filter( 'cron_schedules', 'ion_announcement_cron_schedules' );

// Schedule announcement expiration check
function schedule_announcement_check() {
 // Get the configured interval (default every 15 minutes)
 $check_interval = get_option( 'ion_announcements_cron_interval', 'every_fifteen_minutes' );
 
 if ( !wp_next_scheduled( 'check_ion_announcements_hook' ) ) {
  wp_schedule_event( time(), $check_interval, 'check_ion_announcements_hook' );
 } else {
  // If interval changed, reschedule
  $current_schedule = wp_get_schedule( 'check_ion_announcements_hook' );
  if ( $current_schedule !== $check_interval ) {
   wp_clear_scheduled_hook( 'check_ion_announcements_hook' );
   wp_schedule_event( time(), $check_interval, 'check_ion_announcements_hook' );
  }
 }
}
add_action( 'init', 'schedule_announcement_check' );

// Function to Check and Process Expired Announcements
function check_expired_ion_announcements() {
 // Set up error logging for debugging
 // Debug messages (opt-in setting) go to the PHP error log, e.g. wp-content/debug.log with WP_DEBUG_LOG.
 $logging_enabled = get_option( 'ion_announcements_debug_logging', 0 );

 if ( $logging_enabled ) {
  error_log( 'Announcements: ' . "Starting announcement expiration check" ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions -- opt-in debug setting
 }

 $args = array(
  'post_type' => 'ion_announcement',
  'posts_per_page' => -1,
  'post_status' => 'publish'
 );

 $announcements = get_posts( $args );
 
 // Get WordPress timezone for consistent comparison
 $wp_timezone = wp_timezone();
 $current_datetime = new DateTime( current_time( 'mysql' ), $wp_timezone );

 foreach ( $announcements as $announcement ) {
  $expiration_date = get_post_meta( $announcement->ID, '_announcement_expiration_date', true );
  $expiration_time = get_post_meta( $announcement->ID, '_announcement_expiration_time', true );
  $expiration_action = get_post_meta( $announcement->ID, '_announcement_expiration_action', true );

  // Handle old announcements that might have 'delete' as an action
  if ( $expiration_action === 'delete' ) {
   // Convert 'delete' to 'trash' for backward compatibility
   $expiration_action = 'trash';
   update_post_meta( $announcement->ID, '_announcement_expiration_action', 'trash' );

   if ( $logging_enabled ) {
    error_log( 'Announcements: ' . "Announcement #{$announcement->ID}: Converted 'delete' action to 'trash'" ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions -- opt-in debug setting
   }
  }


  // If action is not set but expiration date (with or without time) is set, default to 'draft'
  if ( empty( $expiration_action ) && !empty( $expiration_date ) ) {
   $expiration_action = 'draft';

   // Optionally persist this default in the DB
   update_post_meta( $announcement->ID, '_announcement_expiration_action', 'draft' );

   if ( $logging_enabled ) {
    error_log( 'Announcements: ' . "Announcement #{$announcement->ID}: No action selected, defaulting to 'draft'" ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions -- opt-in debug setting
   }
  }

  // If still no action (no expiration date/time), skip
  if ( empty( $expiration_action ) ) {
   if ( $logging_enabled ) {
    error_log( 'Announcements: ' . "Announcement #{$announcement->ID}: No expiration action or date, skipping" ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions -- opt-in debug setting
   }
   continue;
  }

  if ( !empty( $expiration_date ) ) {
   if ( empty( $expiration_time ) ) {
    // If no time is set, make it expire at 11:59 PM of the expiration date
    $expiration_datetime = new DateTime( "$expiration_date 23:59:59", $wp_timezone );
   } else {
    // If time is set, expire at the exact time on the selected date
    $expiration_datetime = new DateTime( "$expiration_date $expiration_time", $wp_timezone );
   }

   if ( $current_datetime > $expiration_datetime ) {
    if ( $logging_enabled ) {
     error_log( 'Announcements: ' . "Announcement #{$announcement->ID}: EXPIRED! Processing with action: $expiration_action" ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions -- opt-in debug setting
    }

    // Process the expired announcement based on the selected action
    switch ( $expiration_action ) {
     case 'draft':
      // Move to draft
      $update_result = wp_update_post( array(
       'ID' => $announcement->ID,
       'post_status' => 'draft'
      ) );

      if ( $logging_enabled ) {
       if ( $update_result ) {
        error_log( 'Announcements: ' . "Announcement #{$announcement->ID}: Successfully moved to draft" ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions -- opt-in debug setting
       } else {
        error_log( 'Announcements: ' . "Announcement #{$announcement->ID}: FAILED to move to draft" ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions -- opt-in debug setting
       }
      }
      
      // Update announcements version to bust caches
      ion_announcements_update_version();
      break;

     case 'trash':
      // Move to trash - with better error handling
      $trash_result = wp_trash_post( $announcement->ID );
      $alt_update   = false;

      // Alternative method if wp_trash_post fails (runs whether or not debug logging is on).
      if ( ! $trash_result ) {
       $alt_update = wp_update_post( array(
        'ID' => $announcement->ID,
        'post_status' => 'trash'
       ) );
      }

      if ( $logging_enabled ) {
       if ( $trash_result ) {
        error_log( 'Announcements: ' . "Announcement #{$announcement->ID}: Successfully moved to trash" ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions -- opt-in debug setting
       } else {
        error_log( 'Announcements: ' . "Announcement #{$announcement->ID}: wp_trash_post failed; alternative method " . ( $alt_update ? 'succeeded' : 'failed' ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions -- opt-in debug setting
       }
      }
      
      // Update announcements version to bust caches
      ion_announcements_update_version();
      break;
    }
   } else if ( $logging_enabled ) {
    error_log( 'Announcements: ' . "Announcement #{$announcement->ID}: Not expired yet" ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions -- opt-in debug setting
   }
  } else if ( $logging_enabled ) {
   error_log( 'Announcements: ' . "Announcement #{$announcement->ID}: No expiration date set" ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions -- opt-in debug setting
  }
 }

 if ( $logging_enabled ) {
  error_log( 'Announcements: ' . "Finished announcement expiration check" ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions -- opt-in debug setting
 }
}
add_action( 'check_ion_announcements_hook', 'check_expired_ion_announcements' );

// Add scripts and styles for the admin list drag and drop
function ion_announcement_admin_scripts() {
 global $pagenow, $typenow;

 // Only on the edit.php screen for our custom post type
 if ( $pagenow === 'edit.php' && $typenow === 'ion_announcement' ) {
  // Add inline JavaScript and CSS
  add_action( 'admin_footer', 'ion_announcement_admin_footer_scripts' );
  add_action( 'admin_head', 'ion_announcement_admin_head_styles' );
 }
}
add_action( 'admin_enqueue_scripts', 'ion_announcement_admin_scripts' );

// Add inline CSS for the sortable UI
function ion_announcement_admin_head_styles() {
 ?>
<style>
.wp-list-table tbody tr:hover { cursor: move; }
#the-list { touch-action: pan-x; }
#the-list tr.ion-sort-dragging { background-color: #fff !important; box-shadow: 0 2px 5px rgba(0,0,0,0.2); outline: 1px dashed #bbb; position: relative; z-index: 1; }
.announcement-order-updated-notice { margin: 10px 0; padding: 10px; background: #d4edda; border-left: 4px solid #46b450; color: #155724; }
.announcement-order-error-notice { margin: 10px 0; padding: 10px; background: #f8d7da; border-left: 4px solid #dc3545; color: #721c24; }
/* Control the width of the menu_order column */
.column-menu_order { width: 60px !important; text-align: center; }
</style>
<?php
}

// Add JavaScript for the sortable functionality
function ion_announcement_admin_footer_scripts() {
 ?>
<script>
/* Drag-and-drop order, vanilla JS (no jQuery or jQuery UI; Northvale 11/18/26). Drag a row with the mouse or a finger,
   or press Alt + Up/Down arrow while a link in the row has focus. The new order is saved right away (admin-ajax). */
(function () {
    var tbody = document.querySelector('.wp-list-table tbody#the-list');
    var bar = document.querySelector('.tablenav.top');
    if (!tbody) return;
    var rows = function () { return Array.prototype.slice.call(tbody.querySelectorAll('tr[id^="post-"]')); };
    function notice(cls, text) {
        document.querySelectorAll('.announcement-order-updated-notice, .announcement-order-error-notice, .announcement-order-saving').forEach(function (n) { n.remove(); });
        if (!cls || !bar) return null;
        var div = document.createElement('div');
        div.className = cls;
        div.setAttribute('role', 'status');
        div.textContent = text;
        bar.insertBefore(div, bar.firstChild);
        return div;
    }
    function save() {
        notice('notice announcement-order-saving', 'Saving new order...');
        var data = new FormData();
        data.append('action', 'update_ion_announcements_order');
        data.append('security', '<?php echo esc_js( wp_create_nonce( 'update-announcement-order-nonce' ) ); ?>');
        rows().forEach(function (tr) { data.append('order[]', tr.id.replace('post-', '')); });
        fetch(window.ajaxurl, { method: 'POST', body: data, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (response) {
                if (response && response.success) {
                    var done = notice('announcement-order-updated-notice', 'Announcement order updated successfully.');
                    setTimeout(function () { if (done) done.remove(); }, 3000);
                    rows().forEach(function (tr, index) {
                        var cell = tr.querySelector('td.menu_order');
                        if (cell) cell.textContent = index + 1;
                    });
                } else {
                    notice('announcement-order-error-notice', 'Error updating order. Please try again.');
                }
            })
            .catch(function () { notice('announcement-order-error-notice', 'Server error. Please try again.'); });
    }
    /* Pointer drag: the row follows the pointer; it moves past a neighbour once the pointer crosses that row's middle. */
    var dragging = null, startOrder = '';
    tbody.addEventListener('pointerdown', function (e) {
        if (e.button !== 0 || e.target.closest('a, button, input, select, textarea, label, .row-actions')) return;
        var tr = e.target.closest('tr[id^="post-"]');
        if (!tr) return;
        e.preventDefault();
        dragging = tr;
        startOrder = rows().map(function (r) { return r.id; }).join();
        tr.classList.add('ion-sort-dragging');
        tbody.setPointerCapture(e.pointerId);
    });
    tbody.addEventListener('pointermove', function (e) {
        if (!dragging) return;
        rows().forEach(function (tr) {
            if (tr === dragging) return;
            var box = tr.getBoundingClientRect();
            var middle = box.top + box.height / 2;
            var before = dragging.compareDocumentPosition(tr) & Node.DOCUMENT_POSITION_PRECEDING;
            if (before && e.clientY < middle) tbody.insertBefore(dragging, tr);
            else if (!before && e.clientY > middle) tbody.insertBefore(dragging, tr.nextSibling);
        });
    });
    function drop(e) {
        if (!dragging) return;
        if (tbody.hasPointerCapture(e.pointerId)) tbody.releasePointerCapture(e.pointerId);
        dragging.classList.remove('ion-sort-dragging');
        dragging = null;
        if (rows().map(function (r) { return r.id; }).join() !== startOrder) save();
    }
    tbody.addEventListener('pointerup', drop);
    tbody.addEventListener('pointercancel', drop);
    /* Keyboard: Alt + Up/Down moves the row of the focused link one place. */
    tbody.addEventListener('keydown', function (e) {
        if (!e.altKey || (e.key !== 'ArrowUp' && e.key !== 'ArrowDown')) return;
        var tr = e.target.closest('tr[id^="post-"]');
        if (!tr) return;
        var other = e.key === 'ArrowUp' ? tr.previousElementSibling : tr.nextElementSibling;
        if (!other) return;
        e.preventDefault();
        tbody.insertBefore(tr, e.key === 'ArrowUp' ? other : other.nextSibling);
        e.target.focus();
        save();
    });
})();
</script>
<?php
}

// AJAX handler for updating announcement order
function update_ion_announcements_order_callback() {
 // Check nonce for security
 if ( !isset( $_POST[ 'security' ] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ 'security' ] ) ), 'update-announcement-order-nonce' ) ) {
  wp_send_json_error( 'Invalid security token' );
  die();
 }
 if ( ! current_user_can( 'edit_posts' ) ) {
  wp_send_json_error( 'Not allowed' );
  die();
 }

 // Check if we have order data
 if ( !isset( $_POST[ 'order' ] ) || !is_array( $_POST[ 'order' ] ) ) {
  wp_send_json_error( 'No order data received' );
  die();
 }

 global $wpdb;

 // Get the order array
 $order = array_map( 'absint', (array) wp_unslash( $_POST[ 'order' ] ) );

 // Update posts in batch for efficiency
 foreach ( $order as $position => $post_id ) {
  $wpdb->update(
   $wpdb->posts,
   array( 'menu_order' => $position + 1 ), // menu_order starts at 1
   array( 'ID' => absint( $post_id ) )
  );
 }

 // Clear any caches
 clean_post_cache( absint( $order[ 0 ] ) ); // Clearing one post is sufficient to refresh queries

 // Update announcements version to bust caches
 ion_announcements_update_version();

 wp_send_json_success( 'Order updated successfully' );
 die();
}
add_action( 'wp_ajax_update_ion_announcements_order', 'update_ion_announcements_order_callback' );

// Add custom column to the Announcement post list
function add_ion_announcement_columns( $columns ) {
 $new_columns = array();

 // Insert columns before the date column
 foreach ( $columns as $key => $value ) {
  if ( $key == 'cb' ) {
   $new_columns[ $key ] = $value;
   $new_columns[ 'menu_order' ] = 'Order';
  } elseif ( $key == 'date' ) {
   // Add our custom columns before the date
   $new_columns[ 'announcement_status' ] = 'Status';
   $new_columns[ 'expiration_date' ] = 'Expiration Date';
   $new_columns[ 'expiration_action' ] = 'After Expiration';
   $new_columns[ $key ] = $value;
  } else {
   $new_columns[ $key ] = $value;
  }
 }

 return $new_columns;
}
add_filter( 'manage_ion_announcement_posts_columns', 'add_ion_announcement_columns' );

// Populate the custom columns with data
function ion_announcement_custom_column_content( $column, $post_id ) {
 if ( $column == 'menu_order' ) {
  $post = get_post( $post_id );
  echo (int) $post->menu_order;
 }
 
 if ( $column == 'announcement_status' ) {
  $expiration_date = get_post_meta( $post_id, '_announcement_expiration_date', true );
  $expiration_time = get_post_meta( $post_id, '_announcement_expiration_time', true );
  
  // Check if announcement is expired
  if ( !empty( $expiration_date ) ) {
   $wp_timezone = wp_timezone();
   $current_datetime = new DateTime( current_time( 'mysql' ), $wp_timezone );
   
   if ( empty( $expiration_time ) ) {
    $expiration_datetime = new DateTime( "$expiration_date 23:59:59", $wp_timezone );
   } else {
    $expiration_datetime = new DateTime( "$expiration_date $expiration_time", $wp_timezone );
   }
   
   if ( $current_datetime > $expiration_datetime ) {
    echo '<span style="color: #dc3232; font-weight: bold;">⏱ EXPIRED</span>';
   } else {
    echo '<span style="color: #46b450; font-weight: bold;">✓ Active</span>';
   }
  } else {
   echo '<span style="color: #46b450; font-weight: bold;">✓ Active</span>';
  }
 }

 if ( $column == 'expiration_date' ) {
  $expiration_date = get_post_meta( $post_id, '_announcement_expiration_date', true );
  $expiration_time = get_post_meta( $post_id, '_announcement_expiration_time', true );

  if ( !empty( $expiration_date ) ) {
   // Convert to timestamp for formatting
   if ( !empty( $expiration_time ) ) {
    $date_string = $expiration_date . ' ' . $expiration_time;
    $timestamp = strtotime( $date_string );
    echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp ) );
   } else {
    $timestamp = strtotime( $expiration_date );
    echo esc_html( date_i18n( get_option( 'date_format' ), $timestamp ) ) . ' (end of day)';
   }
  } else {
   echo 'No expiration set';
  }
 }

 if ( $column == 'expiration_action' ) {
  $expiration_action = get_post_meta( $post_id, '_announcement_expiration_action', true );

  // Convert any legacy 'delete' actions to 'trash'
  if ( $expiration_action === 'delete' ) {
   $expiration_action = 'trash';
   update_post_meta( $post_id, '_announcement_expiration_action', 'trash' );
  }

  if ( empty( $expiration_action ) ) {
   echo 'None selected';
  } else {
   switch ( $expiration_action ) {
    case 'draft':
     echo 'Move to Draft';
     break;
    case 'trash':
     echo 'Move to Trash';
     break;
    default:
     echo esc_html( $expiration_action );
     break;
   }
  }
 }
}
add_action( 'manage_ion_announcement_posts_custom_column', 'ion_announcement_custom_column_content', 10, 2 );

// Make the expiration date and order columns sortable
function ion_announcement_sortable_columns( $columns ) {
 $columns[ 'menu_order' ] = 'menu_order';
 $columns[ 'announcement_status' ] = 'announcement_status';
 $columns[ 'expiration_date' ] = 'expiration_date';
 $columns[ 'expiration_action' ] = 'expiration_action';
 return $columns;
}
add_filter( 'manage_edit-ion_announcement_sortable_columns', 'ion_announcement_sortable_columns' );

// Handle the sorting of columns and default order
function ion_announcement_orderby( $query ) {
 if ( !is_admin() || !$query->is_main_query() ) {
  return;
 }

 if ( $query->get( 'post_type' ) == 'ion_announcement' ) {
  // Default sort by menu_order if no other orderby is set
  if ( !$query->get( 'orderby' ) ) {
   $query->set( 'orderby', 'menu_order' );
   $query->set( 'order', 'ASC' );
  } elseif ( $query->get( 'orderby' ) == 'expiration_date' ) {
   $query->set( 'meta_key', '_announcement_expiration_date' );
   $query->set( 'orderby', 'meta_value' );
  } elseif ( $query->get( 'orderby' ) == 'expiration_action' ) {
   $query->set( 'meta_key', '_announcement_expiration_action' );
   $query->set( 'orderby', 'meta_value' );
  }
 }
}
add_action( 'pre_get_posts', 'ion_announcement_orderby' );

// Check if announcements are dismissed via cookie
function are_announcements_dismissed() {
 $dismissible = get_option( 'ion_announcement_dismissible', 1 );

 if ( !$dismissible ) {
  return false;
 }

 return isset( $_COOKIE[ 'ion_announcements_dismissed' ] ) && $_COOKIE[ 'ion_announcements_dismissed' ] === 'true';
}

// Get active announcements (used by AJAX and fallback display)
function get_active_ion_announcements() {
 // Check if announcements are dismissed
 if ( are_announcements_dismissed() ) {
  return array();
 }

 // "Home Page Only" is checked when the placeholder is printed (is_front_page() is never true in an AJAX or REST request).

 $args = array(
  'post_type' => 'ion_announcement',
  'posts_per_page' => -1,
  'post_status' => 'publish',
  'orderby' => 'menu_order',
  'order' => 'ASC',
 );

 $announcements = get_posts( $args );
 
 // Get WordPress timezone
 $wp_timezone = wp_timezone();
 $current_datetime = new DateTime( current_time( 'mysql' ), $wp_timezone );

 $active_announcements = [];

 foreach ( $announcements as $announcement ) {
  $expiration_date = get_post_meta( $announcement->ID, '_announcement_expiration_date', true );
  $expiration_time = get_post_meta( $announcement->ID, '_announcement_expiration_time', true );

  // If no expiration is set, always show the announcement
  if ( empty( $expiration_date ) ) {
   $active_announcements[] = array(
    'id' => $announcement->ID,
    'content' => wpautop( $announcement->post_content )
   );
  } else {
   // Otherwise, check if it's still active
   // Important: Use WordPress timezone for consistent comparison
   if ( empty( $expiration_time ) ) {
    $expiration_datetime = new DateTime( "$expiration_date 23:59:59", $wp_timezone );
   } else {
    $expiration_datetime = new DateTime( "$expiration_date $expiration_time", $wp_timezone );
   }

   if ( $current_datetime <= $expiration_datetime ) {
    $active_announcements[] = array(
     'id' => $announcement->ID,
     'content' => wpautop( $announcement->post_content )
    );
   }
  }
 }

 return $active_announcements;
}

// AJAX endpoint to load announcements dynamically (cache-friendly) - FOR WEBSITE USE
function ion_announcements_ajax_load() {
 // Verify nonce for security
 check_ajax_referer( 'ion_announcements_nonce', 'nonce' );

 $active_announcements = get_active_ion_announcements();

 if ( empty( $active_announcements ) ) {
  wp_send_json_success( array( 'html' => '' ) );
  return;
 }

 $dismissible = get_option( 'ion_announcement_dismissible', 1 );
 $close_button = '';

 if ( $dismissible ) {
  $close_button = '<div class="ion-col-auto announcement-close">
                       <button type="button" class="btn-close-announcement" aria-label="Close announcements" title="Close announcements">
                           <span aria-hidden="true">&times;</span>
                       </button>
                   </div>';
 }

 $announcement_html = '';
 foreach ( $active_announcements as $announcement ) {
  $announcement_html .= '<div class="single-announcement" data-announcement-id="' . esc_attr( $announcement['id'] ) . '">' . $announcement['content'] . '</div>';
 }

 $html = '<div class="ion-announcements-container" id="ion-announcements-container" role="region" aria-label="' . esc_attr__( 'Announcements', 'ion-announcements' ) . '">
             <div class="ion-container">
                 <div class="ion-row">
                     <div class="relative">
                         <span class="announcementicon fa-solid fa-bullhorn" aria-hidden="true"></span>
                         <div class="announcement-content">' . $announcement_html . '</div>
                         ' . $close_button . '
                     </div>
                 </div>
             </div>
         </div>';

 wp_send_json_success( array( 'html' => $html ) );
}
add_action( 'wp_ajax_load_ion_announcements', 'ion_announcements_ajax_load' );
add_action( 'wp_ajax_nopriv_load_ion_announcements', 'ion_announcements_ajax_load' );

// ========================================
// REST API ENDPOINT - FOR THIRD-PARTY APPS
// ========================================

// Register REST API routes
function register_ion_announcements_rest_routes() {
 // Route: GET /wp-json/announcements/v1/announcements
 // Returns structured JSON data for third-party apps
 register_rest_route( 'announcements/v1', '/announcements', array(
  'methods' => 'GET',
  'callback' => 'ion_announcements_rest_get_announcements',
  'permission_callback' => '__return_true', // Public access
  'args' => array(
   'format' => array(
    'description' => 'Response format: json (default) or html',
    'type' => 'string',
    'enum' => array( 'json', 'html' ),
    'default' => 'json',
    'sanitize_callback' => 'sanitize_text_field',
   ),
  ),
 ) );

 // Route: GET /wp-json/announcements/v1/announcements/{id}
 // Returns a single announcement by ID
 register_rest_route( 'announcements/v1', '/announcements/(?P<id>\d+)', array(
  'methods' => 'GET',
  'callback' => 'ion_announcements_rest_get_single_announcement',
  'permission_callback' => '__return_true',
  'args' => array(
   'id' => array(
    'description' => 'Announcement post ID',
    'type' => 'integer',
    'required' => true,
    'validate_callback' => function( $param ) {
     return is_numeric( $param );
    }
   ),
  ),
 ) );
}
add_action( 'rest_api_init', 'register_ion_announcements_rest_routes' );

// REST API callback - Get all active announcements
function ion_announcements_rest_get_announcements( $request ) {
 $format = $request->get_param( 'format' );
 
 $active_announcements = get_active_ion_announcements();

 // If no announcements, return empty response
 if ( empty( $active_announcements ) ) {
  return new WP_REST_Response( array(
   'success' => true,
   'count' => 0,
   'announcements' => array(),
   'message' => 'No active announcements at this time'
  ), 200 );
 }

 // If HTML format requested, return same as AJAX endpoint
 if ( $format === 'html' ) {
  $dismissible = get_option( 'ion_announcement_dismissible', 1 );
  $close_button = '';

  if ( $dismissible ) {
   $close_button = '<div class="ion-col-auto announcement-close">
                        <button type="button" class="btn-close-announcement" aria-label="Close announcements" title="Close announcements">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>';
  }

  $announcement_html = '';
  foreach ( $active_announcements as $announcement ) {
   $announcement_html .= '<div class="single-announcement" data-announcement-id="' . esc_attr( $announcement['id'] ) . '">' . $announcement['content'] . '</div>';
  }

  $html = '<div class="ion-announcements-container" id="ion-announcements-container" role="region" aria-label="' . esc_attr__( 'Announcements', 'ion-announcements' ) . '">
              <div class="ion-container">
                  <div class="ion-row">
                      <div class="relative">
                          <span class="announcementicon fa-solid fa-bullhorn" aria-hidden="true"></span>
                          <div class="announcement-content">' . $announcement_html . '</div>
                          ' . $close_button . '
                      </div>
                  </div>
              </div>
          </div>';

  return new WP_REST_Response( array(
   'success' => true,
   'count' => count( $active_announcements ),
   'html' => $html
  ), 200 );
 }

 // Default: JSON format with structured data
 $formatted_announcements = array();
 
 foreach ( $active_announcements as $announcement ) {
  $post = get_post( $announcement['id'] );
  
  $formatted_announcements[] = array(
   'id' => $announcement['id'],
   'title' => $post->post_title,
   'content' => array(
    'raw' => $post->post_content,
    'rendered' => $announcement['content'], // With wpautop applied
   ),
   'expiration' => array(
    'date' => get_post_meta( $announcement['id'], '_announcement_expiration_date', true ),
    'time' => get_post_meta( $announcement['id'], '_announcement_expiration_time', true ),
    'action' => get_post_meta( $announcement['id'], '_announcement_expiration_action', true ),
   ),
   'published' => $post->post_date_gmt,
   'modified' => $post->post_modified_gmt,
   'order' => $post->menu_order,
  );
 }

 // Return structured JSON response
 return new WP_REST_Response( array(
  'success' => true,
  'count' => count( $formatted_announcements ),
  'announcements' => $formatted_announcements,
  'settings' => array(
   'dismissible' => (bool) get_option( 'ion_announcement_dismissible', 1 ),
   'dismiss_duration' => (int) get_option( 'ion_announcement_dismiss_duration', 10 ),
   'display_option' => get_option( 'ion_announcement_display_option', 'sitewide' ),
  ),
  'timestamp' => current_time( 'mysql' ),
 ), 200 );
}

// REST API callback - Get single announcement by ID
function ion_announcements_rest_get_single_announcement( $request ) {
 $announcement_id = $request->get_param( 'id' );
 
 // Check if post exists and is a ion_announcement
 $post = get_post( $announcement_id );
 
 if ( !$post || $post->post_type !== 'ion_announcement' ) {
  return new WP_Error(
   'announcement_not_found',
   'Announcement not found',
   array( 'status' => 404 )
  );
 }

 // Check if post is published
 if ( $post->post_status !== 'publish' ) {
  return new WP_Error(
   'announcement_not_published',
   'Announcement is not published',
   array( 'status' => 404 )
  );
 }

 // Check if announcement is expired
 $expiration_date = get_post_meta( $announcement_id, '_announcement_expiration_date', true );
 $expiration_time = get_post_meta( $announcement_id, '_announcement_expiration_time', true );
 
 if ( !empty( $expiration_date ) ) {
  // Get WordPress timezone for consistent comparison
  $wp_timezone = wp_timezone();
  $current_datetime = new DateTime( current_time( 'mysql' ), $wp_timezone );
  
  if ( empty( $expiration_time ) ) {
   $expiration_datetime = new DateTime( "$expiration_date 23:59:59", $wp_timezone );
  } else {
   $expiration_datetime = new DateTime( "$expiration_date $expiration_time", $wp_timezone );
  }

  if ( $current_datetime > $expiration_datetime ) {
   return new WP_Error(
    'announcement_expired',
    'This announcement has expired',
    array( 'status' => 410 ) // 410 Gone
   );
  }
 }

 // Return announcement data
 return new WP_REST_Response( array(
  'success' => true,
  'announcement' => array(
   'id' => $post->ID,
   'title' => $post->post_title,
   'content' => array(
    'raw' => $post->post_content,
    'rendered' => wpautop( $post->post_content ),
   ),
   'expiration' => array(
    'date' => $expiration_date,
    'time' => $expiration_time,
    'action' => get_post_meta( $announcement_id, '_announcement_expiration_action', true ),
   ),
   'published' => $post->post_date_gmt,
   'modified' => $post->post_modified_gmt,
   'order' => $post->menu_order,
  ),
 ), 200 );
}

// Display placeholder for announcements (loads via AJAX)
function display_ion_announcements_placeholder() {
 // Check if announcements are dismissed
 if ( are_announcements_dismissed() ) {
  return;
 }

 // Check the display option setting
 $display_option = get_option( 'ion_announcement_display_option', 'sitewide' );

 // If set to homepage only and we're not on the homepage, don't display
 if ( $display_option == 'homepage' && !is_front_page() ) {
  return;
 }

 // Output placeholder that will be populated via AJAX
 echo '<div id="ion-announcements-placeholder" style="min-height: 1px;"' . ion_announcements_placeholder_data() . '></div>';
}
add_action( 'wp_body_open', 'display_ion_announcements_placeholder', 1 );

/**
 * Template function to render announcements anywhere in theme
 * 
 * Usage in theme files:
 * <?php if ( function_exists( 'render_ion_announcements' ) ) { render_ion_announcements(); } ?>
 * 
 * @param bool $force_display Optional. Force display regardless of settings. Default false.
 * @return void
 */
function render_ion_announcements( $force_display = false ) {
 // Check if announcements are dismissed
 if ( !$force_display && are_announcements_dismissed() ) {
  return;
 }

 // Check the display option setting (can be overridden with $force_display)
 if ( !$force_display ) {
  $display_option = get_option( 'ion_announcement_display_option', 'sitewide' );
  
  // If set to homepage only and we're not on the homepage, don't display
  if ( $display_option == 'homepage' && !is_front_page() ) {
   return;
  }
 }

 // Output placeholder that will be populated via AJAX
 // Use a unique ID if rendering multiple times on same page
 static $instance = 0;
 $instance++;
 $placeholder_id = ( $instance === 1 ) ? 'ion-announcements-placeholder' : 'ion-announcements-placeholder-' . $instance;
 
 echo '<div id="' . esc_attr( $placeholder_id ) . '" class="ion-announcements-placeholder-manual" style="min-height: 1px;"' . ion_announcements_placeholder_data() . '></div>';
}

/**
 * Settings for announcements.js, printed as data attributes on the placeholder (no inline script).
 */
function ion_announcements_placeholder_data() {
 return sprintf(
  ' data-ajax="%s" data-nonce="%s" data-version="%s" data-duration="%d"',
  esc_url( admin_url( 'admin-ajax.php' ) ),
  esc_attr( wp_create_nonce( 'ion_announcements_nonce' ) ),
  esc_attr( get_option( 'ion_announcements_version', '1' ) ),
  (int) get_option( 'ion_announcement_dismiss_duration', 10 )
 );
}

/**
 * Script: announcements.js stays in this folder and is joined into assets/js/production.js by inc/js-bundle.
 * It only runs when a placeholder is on the page, so the "homepage only" and "dismissed" checks stay in PHP
 * (the placeholder isn't printed). Without the bundle, it loads on its own in the footer.
 */
add_filter( 'ionic_bundle_scripts', function ( $files ) {
 $files['ion-announcements'] = __DIR__ . '/announcements.js';
 return $files;
} );
add_action( 'wp_enqueue_scripts', function () {
 if ( function_exists( 'ionic_bundle_handle' ) ) {
  return;
 }
 wp_enqueue_script( 'ion-announcements', get_theme_file_uri( 'inc/announcements/announcements.js' ), array(), (string) filemtime( __DIR__ . '/announcements.js' ), true );
} );


function ion_announcements_ajax_headers() {
 // phpcs:ignore WordPress.Security.NonceVerification -- only decides which cache headers to send.
 if ( isset( $_REQUEST['action'] ) && 'load_ion_announcements' === sanitize_key( wp_unslash( $_REQUEST['action'] ) ) ) {
  header( 'Cache-Control: no-cache, must-revalidate, max-age=0' );
  header( 'Pragma: no-cache' );
  header( 'Expires: Wed, 11 Jan 1984 05:00:00 GMT' );
 }
}
add_action( 'init', 'ion_announcements_ajax_headers', 1 );

// Stylesheet: announcements.css stays in this folder and is joined into assets/css/production.css by inc/js-bundle.
add_filter( 'ionic_bundle_styles', function ( $files ) {
	$files['ion-announcements'] = __DIR__ . '/announcements.css';
	return $files;
} );

/* ------------------------------------------------------------------ *
 * Taken down before it expires: nothing is kept (11/9/26)
 *
 * When a published announcement is moved to Draft, Pending or Private, or to the Trash, before its expiration time,
 * its expiration date, time and "After Expiration" action are deleted, so nothing about it is pending any more.
 * Publishing it again later starts with no expiration. Announcements moved by the expiration check itself (after they
 * expire) keep their settings, and Scheduled announcements keep theirs.
 * Deleting an announcement permanently removes all of its data (WordPress deletes the post meta).
 * Nothing here is per-announcement: no cron event or transient is created for an announcement. The one site-wide check
 * (check_ion_announcements_hook) only reads published announcements.
 * ------------------------------------------------------------------ */

/** Expiration moment of an announcement in the site's timezone, or null when no date is set. */
function ion_announcement_expires_at( int $post_id ): ?DateTime {
 $date = (string) get_post_meta( $post_id, '_announcement_expiration_date', true );
 if ( $date === '' ) {
  return null;
 }
 $time = (string) get_post_meta( $post_id, '_announcement_expiration_time', true );
 try {
  return new DateTime( $date . ' ' . ( $time !== '' ? $time : '23:59:59' ), wp_timezone() );
 } catch ( Exception $e ) {
  return null;
 }
}

add_action( 'wp_after_insert_post', function ( $post_id, $post, $update, $post_before ) {
 if ( ! $post instanceof WP_Post || $post->post_type !== 'ion_announcement' || ! $post_before instanceof WP_Post ) {
  return;
 }
 if ( $post_before->post_status !== 'publish' || in_array( $post->post_status, array( 'publish', 'future' ), true ) ) {
  return;
 }
 $expires = ion_announcement_expires_at( (int) $post_id );
 if ( $expires === null || new DateTime( 'now', wp_timezone() ) > $expires ) {
  return; // No expiration, or already expired (moved by the expiration check): keep as is.
 }
 foreach ( array( '_announcement_expiration_date', '_announcement_expiration_time', '_announcement_expiration_action' ) as $key ) {
  delete_post_meta( (int) $post_id, $key );
 }
 ion_announcements_update_version();
}, 20, 4 );
