<?php
/**
 * Case Studies: import
 * File: /inc/case-studies/case-studies-import.php
 * Version: 1.1
 * Date: 12/15/26
 *
 * Case Studies > Import lists the packages in import/<name>/ (a case-study.json plus its images)
 * and creates each one as a draft case study with one click:
 *   - images go into the media library, in uploads/case-studies/ (the upload_dir filter in case-studies.php);
 *   - every ACF field is filled; the card image becomes the featured image.
 * A package that was imported shows a link to its case study and an "Update from package" button, which
 * writes the package over the existing case study (title, text, every field; its status is kept). Images
 * already uploaded are reused unless the file in the package changed, so updating does not duplicate them.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const IONICNET_CS_IMPORTED = 'ionicnet_cs_imported'; // option: package name => post ID

function ionicnet_cs_packages(): array {
	$out = array();
	foreach ( (array) glob( __DIR__ . '/import/*/case-study.json' ) as $file ) {
		$out[ basename( dirname( $file ) ) ] = $file;
	}
	return $out;
}

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=case_study', __( 'Import Case Studies', 'ionicnet' ), __( 'Import', 'ionicnet' ), 'manage_options', 'ionicnet-cs-import', 'ionicnet_cs_import_page' );
} );

function ionicnet_cs_import_page(): void {
	$packages = ionicnet_cs_packages();
	$done     = (array) get_option( IONICNET_CS_IMPORTED, array() );
	?>
	<div class="wrap">
	 <h1><?php esc_html_e( 'Import Case Studies', 'ionicnet' ); ?></h1>
	 <?php if ( isset( $_GET['ionicnet_cs_updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
	 <div class="notice notice-success"><p><?php esc_html_e( 'The case study was updated from its package.', 'ionicnet' ); ?></p></div>
	 <?php endif; ?>
	 <?php if ( isset( $_GET['ionicnet_cs_error'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
	 <div class="notice notice-error"><p><?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['ionicnet_cs_error'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification ?></p></div>
	 <?php endif; ?>
	 <p><?php esc_html_e( 'Each package is created as a draft, with its images in uploads/case-studies/. Review it, then publish.', 'ionicnet' ); ?></p>
	 <?php if ( ! $packages ) : ?>
	 <p><?php esc_html_e( 'There are no packages to import.', 'ionicnet' ); ?></p>
	 <?php else : ?>
	 <table class="widefat striped" style="max-width:60rem">
	  <thead><tr><th scope="col"><?php esc_html_e( 'Package', 'ionicnet' ); ?></th><th scope="col"><?php esc_html_e( 'Title', 'ionicnet' ); ?></th><th scope="col"><?php esc_html_e( 'Action', 'ionicnet' ); ?></th></tr></thead>
	  <tbody>
	  <?php foreach ( $packages as $name => $file ) :
		$data = json_decode( (string) file_get_contents( $file ), true );
		$post = ! empty( $done[ $name ] ) ? get_post( (int) $done[ $name ] ) : null;
		?>
	   <tr>
	    <td><?php echo esc_html( $name ); ?></td>
	    <td><?php echo esc_html( (string) ( $data['title'] ?? '' ) ); ?></td>
	    <td>
	    <?php if ( $post && 'trash' !== $post->post_status ) : ?>
	     <p><a href="<?php echo esc_url( (string) get_edit_post_link( $post->ID ) ); ?>"><?php esc_html_e( 'Imported: edit it', 'ionicnet' ); ?></a></p>
	     <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	      <input type="hidden" name="action" value="ionicnet_cs_import">
	      <input type="hidden" name="package" value="<?php echo esc_attr( $name ); ?>">
	      <input type="hidden" name="update" value="1">
	      <?php wp_nonce_field( 'ionicnet_cs_import_' . $name ); ?>
	      <p class="description"><?php esc_html_e( 'Replaces the title, text and every field with the package. Changes made in WordPress since the last import or update are lost.', 'ionicnet' ); ?></p>
	      <button type="submit" class="button"><?php esc_html_e( 'Update from package', 'ionicnet' ); ?></button>
	     </form>
	    <?php else : ?>
	     <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	      <input type="hidden" name="action" value="ionicnet_cs_import">
	      <input type="hidden" name="package" value="<?php echo esc_attr( $name ); ?>">
	      <?php wp_nonce_field( 'ionicnet_cs_import_' . $name ); ?>
	      <button type="submit" class="button button-primary"><?php esc_html_e( 'Import as draft', 'ionicnet' ); ?></button>
	     </form>
	    <?php endif; ?>
	    </td>
	   </tr>
	  <?php endforeach; ?>
	  </tbody>
	 </table>
	 <?php endif; ?>
	</div>
	<?php
}

add_action( 'admin_post_ionicnet_cs_import', function () {
	$name = isset( $_POST['package'] ) ? sanitize_file_name( wp_unslash( $_POST['package'] ) ) : '';
	check_admin_referer( 'ionicnet_cs_import_' . $name );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to import case studies.', 'ionicnet' ) );
	}
	$back     = admin_url( 'edit.php?post_type=case_study&page=ionicnet-cs-import' );
	$packages = ionicnet_cs_packages();
	if ( ! isset( $packages[ $name ] ) ) {
		wp_safe_redirect( add_query_arg( 'ionicnet_cs_error', rawurlencode( 'Package not found.' ), $back ) );
		exit;
	}
	$done   = (array) get_option( IONICNET_CS_IMPORTED, array() );
	$target = 0;
	if ( ! empty( $_POST['update'] ) ) {
		$target = (int) ( $done[ $name ] ?? 0 );
		$post   = $target ? get_post( $target ) : null;
		if ( ! $post || 'case_study' !== $post->post_type || 'trash' === $post->post_status ) {
			wp_safe_redirect( add_query_arg( 'ionicnet_cs_error', rawurlencode( 'The case study to update was not found. Import the package again.' ), $back ) );
			exit;
		}
	}
	$result = ionicnet_cs_import( $packages[ $name ], $target );
	if ( is_wp_error( $result ) ) {
		wp_safe_redirect( add_query_arg( 'ionicnet_cs_error', rawurlencode( $result->get_error_message() ), $back ) );
		exit;
	}
	if ( $target ) {
		wp_safe_redirect( add_query_arg( 'ionicnet_cs_updated', 1, $back ) );
		exit;
	}
	$done[ $name ] = $result;
	update_option( IONICNET_CS_IMPORTED, $done, false );
	wp_safe_redirect( (string) get_edit_post_link( $result, 'url' ) );
	exit;
} );

/** Create the draft and fill it, or with $post_id write the package over that case study. Returns the post ID. */
function ionicnet_cs_import( string $file, int $post_id = 0 ): int|WP_Error {
	if ( ! function_exists( 'update_field' ) ) {
		return new WP_Error( 'acf', 'Advanced Custom Fields must be active.' );
	}
	$data = json_decode( (string) file_get_contents( $file ), true );
	if ( ! is_array( $data ) || empty( $data['title'] ) ) {
		return new WP_Error( 'json', 'case-study.json could not be read.' );
	}
	$dir = dirname( $file );

	$postarr = array(
		'post_type'    => 'case_study',
		'post_title'   => (string) $data['title'],
		'post_content' => (string) ( $data['content'] ?? '' ),
		'post_excerpt' => (string) ( $data['excerpt'] ?? '' ),
	);
	if ( $post_id ) {
		$postarr['ID'] = $post_id; // the status stays as it is
		$result        = wp_update_post( $postarr, true );
	} else {
		$postarr['post_status'] = 'draft';
		$result                 = wp_insert_post( $postarr, true );
	}
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	$post_id = (int) $result;

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	/* The upload_dir filter in case-studies.php sends files to uploads/case-studies/ when post_id is a case study. */
	$_REQUEST['post_id'] = $post_id;
	/* Images already uploaded by an earlier import (file name => attachment ID) are reused. */
	$ids = array_filter( (array) get_post_meta( $post_id, '_ionicnet_cs_images', true ), fn( $id ) => 'attachment' === get_post_type( (int) $id ) );
	$image = function ( $name ) use ( $dir, $post_id, &$ids ): int {
		$name = basename( (string) $name );
		if ( '' === $name || ! is_file( "$dir/$name" ) ) {
			return 0;
		}
		$md5 = (string) md5_file( "$dir/$name" );
		if ( isset( $ids[ $name ] ) && get_post_meta( $ids[ $name ], '_ionicnet_cs_md5', true ) === $md5 ) {
			return $ids[ $name ]; // same image as last time
		}
		$tmp = wp_tempnam( $name );
		copy( "$dir/$name", $tmp );
		$id = media_handle_sideload( array( 'name' => $name, 'tmp_name' => $tmp ), $post_id );
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $tmp );
			return 0;
		}
		update_post_meta( (int) $id, '_ionicnet_cs_md5', $md5 );
		return $ids[ $name ] = (int) $id;
	};

	/* Field keys from the local JSON, so the values save even before the post has any. */
	$group = json_decode( (string) file_get_contents( __DIR__ . '/group_ionicnet_case_study.json' ), true );
	$keys  = array();
	foreach ( (array) ( $group['fields'] ?? array() ) as $f ) {
		$keys[ $f['name'] ] = $f['key'];
	}
	$set = function ( string $name, $value ) use ( $keys, $post_id ) {
		if ( isset( $keys[ $name ] ) ) {
			update_field( $keys[ $name ], $value, $post_id );
		}
	};

	$thumb = $image( $data['thumbnail'] ?? '' );
	if ( $thumb ) {
		$set( '_thumbnail_id', $thumb );
		set_post_thumbnail( $post_id, $thumb );
	}
	foreach ( array( 'cs_client', 'cs_location', 'cs_launch', 'cs_services', 'cs_summary', 'cs_measured', 'cs_testing' ) as $name ) {
		$set( $name, (string) ( $data[ $name ] ?? '' ) );
	}
	$set( 'cs_metrics', array_map( fn( $m ) => array(
		'metric'    => (string) ( $m['metric'] ?? '' ),
		'before'    => (string) ( $m['before'] ?? '' ),
		'after'     => (string) ( $m['after'] ?? '' ),
		'highlight' => empty( $m['highlight'] ) ? 0 : 1,
	), (array) ( $data['cs_metrics'] ?? array() ) ) );
	$set( 'cs_sections', array_map( fn( $s ) => array(
		'title'        => (string) ( $s['title'] ?? '' ),
		'before_image' => $image( $s['before_image'] ?? '' ),
		'before_text'  => (string) ( $s['before_text'] ?? '' ),
		'after_image'  => $image( $s['after_image'] ?? '' ),
		'after_text'   => (string) ( $s['after_text'] ?? '' ),
		'why_title'    => (string) ( $s['why_title'] ?? '' ),
		'why_text'     => (string) ( $s['why_text'] ?? '' ),
	), (array) ( $data['cs_sections'] ?? array() ) ) );

	update_post_meta( $post_id, '_ionicnet_cs_images', $ids );
	unset( $_REQUEST['post_id'] );
	return (int) $post_id;
}
