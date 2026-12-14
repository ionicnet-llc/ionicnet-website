<?php
/**
 * Image Optimizer
 *
 * - Caps every uploaded image at IONIC_IMG_MAX px (longest side) and converts it to WebP.
 * - Disables every intermediate image size, the "-scaled" copy and PDF previews.
 * - Tools → Optimize Images: re-processes the existing library one image at a time,
 *   deletes every generated size and updates image URLs in content (replaces Regenerate Thumbnails).
 *
 * Constants can be overridden in wp-config.php.
 */

defined( 'ABSPATH' ) || exit;

defined( 'IONIC_IMG_MAX' ) || define( 'IONIC_IMG_MAX', 1290 );
defined( 'IONIC_IMG_WEBP' ) || define( 'IONIC_IMG_WEBP', true );
defined( 'IONIC_IMG_QUALITY' ) || define( 'IONIC_IMG_QUALITY', 82 );

/* ---------- No image sizes ---------- */

add_filter( 'intermediate_image_sizes_advanced', '__return_empty_array', 99 );
add_filter( 'intermediate_image_sizes', '__return_empty_array', 99 );
add_filter( 'fallback_intermediate_image_sizes', '__return_empty_array', 99 );
add_filter( 'big_image_size_threshold', '__return_false', 99 );

/* ---------- Helpers ---------- */

function ionic_img_editable_types(): array {
	return [ 'image/jpeg', 'image/png', 'image/webp' ];
}

function ionic_img_webp(): bool {
	static $ok = null;
	return $ok ??= IONIC_IMG_WEBP && wp_image_editor_supports( [ 'mime_type' => 'image/webp' ] );
}

/**
 * Rotate (EXIF), cap at IONIC_IMG_MAX and convert to WebP. Saves next to the source.
 *
 * @param string $source      Image to read.
 * @param string $stem        File name for the result, without extension.
 * @param array  $replaceable Existing files the result may overwrite.
 * @return array|WP_Error     [ 'path' => ..., 'mime' => ... ]; path === $source when nothing changed.
 */
function ionic_img_optimize( string $source, string $stem, array $replaceable = [] ): array|WP_Error {
	$mime = wp_get_image_mime( $source );
	if ( ! $mime ) {
		return new WP_Error( 'mime', 'Unknown image type.' );
	}

	$editor = wp_get_image_editor( $source );
	if ( is_wp_error( $editor ) ) {
		return $editor;
	}

	$rotated = true === $editor->maybe_exif_rotate();
	$size    = $editor->get_size();
	/* Filter 'ionic_img_fit_width': true caps only the width (tall images such as full-page screenshots keep their height). */
	$fit_w   = (bool) apply_filters( 'ionic_img_fit_width', false, $source );
	$resize  = $fit_w ? $size['width'] > IONIC_IMG_MAX : max( $size['width'], $size['height'] ) > IONIC_IMG_MAX;
	$to_webp = ionic_img_webp() && 'image/webp' !== $mime;

	if ( ! $resize && ! $to_webp && ! $rotated ) {
		return [ 'path' => $source, 'mime' => $mime ];
	}

	if ( $resize ) {
		$result = $fit_w ? $editor->resize( IONIC_IMG_MAX, null, false ) : $editor->resize( IONIC_IMG_MAX, IONIC_IMG_MAX, false );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
	}

	$mime = $to_webp ? 'image/webp' : $mime;
	$dir  = dirname( $source );
	$name = $stem . '.' . wp_get_default_extension_for_mime_type( $mime );

	if ( file_exists( "$dir/$name" ) && ! in_array( "$dir/$name", $replaceable, true ) ) {
		$name = wp_unique_filename( $dir, $name );
	}

	$editor->set_quality( IONIC_IMG_QUALITY );
	$saved = $editor->save( "$dir/$name", $mime );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}

	return [ 'path' => $saved['path'], 'mime' => $saved['mime-type'] ];
}

/* ---------- New uploads ---------- */

add_filter( 'wp_handle_upload', 'ionic_img_on_upload', 10, 2 );

function ionic_img_on_upload( array $upload, string $context = 'upload' ): array {
	if ( ! empty( $upload['error'] ) || ! in_array( $upload['type'] ?? '', ionic_img_editable_types(), true ) ) {
		return $upload;
	}

	$source = $upload['file'];
	$result = ionic_img_optimize( $source, pathinfo( $source, PATHINFO_FILENAME ), [ $source ] );

	if ( is_wp_error( $result ) || $result['path'] === $source ) {
		return $upload;
	}

	wp_delete_file( $source );
	$upload['file'] = $result['path'];
	$upload['url']  = trailingslashit( dirname( $upload['url'] ) ) . wp_basename( $result['path'] );
	$upload['type'] = $result['mime'];

	return $upload;
}

/* ---------- Existing library ---------- */

/**
 * Optimize one attachment: keep a single file, delete every size/scaled/original/backup copy.
 */
function ionic_img_process( int $id, bool $update_content ): array|WP_Error {
	global $wpdb;

	$file = get_attached_file( $id );
	if ( ! $file || ! file_exists( $file ) ) {
		return new WP_Error( 'missing', 'File not found.' );
	}

	$dir      = dirname( $file );
	$mime     = get_post_mime_type( $id );
	$meta     = wp_get_attachment_metadata( $id ) ?: [];
	$backups  = get_post_meta( $id, '_wp_attachment_backup_sizes', true );
	$backups  = is_array( $backups ) ? $backups : [];
	$original = wp_get_original_image_path( $id );

	$old = [ $file ];
	if ( $original ) {
		$old[] = $original;
	}
	foreach ( array_merge( $meta['sizes'] ?? [], $backups ) as $size ) {
		if ( ! empty( $size['file'] ) ) {
			$old[] = path_join( $dir, $size['file'] );
		}
	}
	$old    = array_values( array_unique( array_filter( $old, 'file_exists' ) ) );
	$before = array_sum( array_map( 'filesize', $old ) );
	$new    = [ 'path' => $file, 'mime' => $mime ];

	if ( in_array( $mime, ionic_img_editable_types(), true ) ) {
		// Use the full original unless the image was edited (cropped/rotated) in WordPress.
		$source = ( ! $backups && $original && file_exists( $original ) ) ? $original : $file;
		$stem   = preg_replace( '/-(scaled|rotated)$/', '', pathinfo( $source, PATHINFO_FILENAME ) );
		$new    = ionic_img_optimize( $source, $stem, $old );
		if ( is_wp_error( $new ) ) {
			return $new;
		}
	}

	$removed = 0;
	foreach ( $old as $path ) {
		if ( $path !== $new['path'] ) {
			wp_delete_file_from_directory( $path, $dir );
			$removed++;
		}
	}

	if ( $new['path'] !== $file ) {
		update_attached_file( $id, $new['path'] );
	}
	if ( $new['mime'] !== $mime ) {
		$wpdb->update( $wpdb->posts, [ 'post_mime_type' => $new['mime'] ], [ 'ID' => $id ] );
		clean_post_cache( $id );
	}
	delete_post_meta( $id, '_wp_attachment_backup_sizes' );

	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $new['path'] ) );

	if ( $update_content && $removed ) {
		$prefix = ionic_img_url_prefix( $dir );
		$map    = [];
		foreach ( $old as $path ) {
			if ( $path !== $new['path'] ) {
				$map[ $prefix . wp_basename( $path ) ] = $prefix . wp_basename( $new['path'] );
			}
		}
		ionic_img_replace_urls( $map, strlen( $prefix ) );
	}

	clearstatcache();
	$after = filesize( $new['path'] );

	if ( ! $removed && $new['path'] === $file ) {
		$message = sprintf( 'ID %d: %s already optimized', $id, wp_basename( $file ) );
	} else {
		$message = sprintf( 'ID %1$d: %2$s → %3$s (%4$s → %5$s, %6$d file(s) removed)', $id, wp_basename( $file ), wp_basename( $new['path'] ), size_format( $before, 1 ), size_format( $after, 1 ), $removed );
	}

	return [ 'message' => $message, 'saved' => max( 0, $before - $after ) ];
}

/** "/2024/05/" style prefix of an uploads folder, as it appears inside image URLs. */
function ionic_img_url_prefix( string $dir ): string {
	$base = wp_normalize_path( wp_get_upload_dir()['basedir'] );
	$rel  = trim( substr( wp_normalize_path( $dir ), strlen( $base ) ), '/' );
	return '/' . ( '' === $rel ? '' : $rel . '/' );
}

/**
 * Replace old image paths with the new one in post content, post meta (ACF) and options.
 * Serialized values are skipped so their string lengths never break.
 */
function ionic_img_replace_urls( array $map, int $prefix_length ): void {
	global $wpdb;

	$keys   = array_keys( $map );
	$needle = array_shift( $keys );
	foreach ( $keys as $key ) {
		while ( '' !== $needle && ! str_starts_with( $key, $needle ) ) {
			$needle = substr( $needle, 0, -1 );
		}
	}
	// Shared prefix too short to be a useful search: search for each path on its own.
	$needles = strlen( $needle ) > $prefix_length + 2 ? [ $needle ] : array_keys( $map );

	foreach ( $needles as $search ) {
		$like = '%' . $wpdb->esc_like( $search ) . '%';

		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_content FROM {$wpdb->posts} WHERE post_type <> 'revision' AND post_content LIKE %s", $like ) );
		foreach ( $rows as $row ) {
			$value = strtr( $row->post_content, $map );
			if ( $value !== $row->post_content ) {
				$wpdb->update( $wpdb->posts, [ 'post_content' => $value ], [ 'ID' => $row->ID ] );
				clean_post_cache( (int) $row->ID );
			}
		}

		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT meta_id, post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key NOT IN ('_wp_attached_file','_wp_attachment_metadata','_wp_attachment_backup_sizes') AND meta_value LIKE %s", $like ) );
		foreach ( $rows as $row ) {
			if ( is_serialized( $row->meta_value ) ) {
				continue;
			}
			$value = strtr( $row->meta_value, $map );
			if ( $value !== $row->meta_value ) {
				$wpdb->update( $wpdb->postmeta, [ 'meta_value' => $value ], [ 'meta_id' => $row->meta_id ] );
				wp_cache_delete( (int) $row->post_id, 'post_meta' );
			}
		}

		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name NOT LIKE '\_%%transient%%' AND option_value LIKE %s", $like ) );
		foreach ( $rows as $row ) {
			if ( is_serialized( $row->option_value ) ) {
				continue;
			}
			$value = strtr( $row->option_value, $map );
			if ( $value !== $row->option_value ) {
				update_option( $row->option_name, $value );
			}
		}
	}
}

/* ---------- AJAX ---------- */

add_action( 'wp_ajax_ionic_img_ids', 'ionic_img_ajax_ids' );
add_action( 'wp_ajax_ionic_img_process', 'ionic_img_ajax_process' );

function ionic_img_ajax_ids(): void {
	check_ajax_referer( 'ionic_img', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( 'Not allowed.', 403 );
	}

	$ids = get_posts( [
		'post_type'      => 'attachment',
		'post_status'    => 'any',
		'post_mime_type' => array_merge( ionic_img_editable_types(), [ 'image/gif' ] ),
		'fields'         => 'ids',
		'posts_per_page' => -1,
		'orderby'        => 'ID',
		'order'          => 'ASC',
	] );

	wp_send_json_success( array_map( 'intval', $ids ) );
}

function ionic_img_ajax_process(): void {
	check_ajax_referer( 'ionic_img', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( 'Not allowed.', 403 );
	}

	$id     = absint( $_POST['id'] ?? 0 );
	$result = ionic_img_process( $id, ! empty( $_POST['content'] ) );

	if ( is_wp_error( $result ) ) {
		wp_send_json_error( sprintf( 'ID %d: %s', $id, $result->get_error_message() ) );
	}
	wp_send_json_success( $result );
}

/* ---------- Tools → Optimize Images ---------- */

add_action( 'admin_menu', 'ionic_img_admin_menu' );

function ionic_img_admin_menu(): void {
	add_management_page( 'Optimize Images', 'Optimize Images', 'manage_options', 'ionic-optimize-images', 'ionic_img_admin_page' );
}

function ionic_img_admin_page(): void {
	if ( ionic_img_webp() ) {
		$format = 'Images are converted to WebP.';
	} elseif ( IONIC_IMG_WEBP ) {
		$format = 'This server can’t write WebP, so images keep their format.';
	} else {
		$format = 'WebP conversion is off, so images keep their format.';
	}
	?>
	<div class="wrap">
		<h1>Optimize Images</h1>
		<p>Every image in the Media Library is resized to a maximum of <?php echo (int) IONIC_IMG_MAX; ?>px on its longest side. <?php echo esc_html( $format ); ?> All other sizes, “-scaled” copies and backups are deleted, so only one file remains per image. GIFs keep their animation; only their extra sizes are removed.</p>
		<div class="notice notice-warning inline"><p><strong>Back up the uploads folder and the database first.</strong> Deleted files can’t be restored. It’s safe to run again: optimized images are skipped.</p></div>
		<p><label><input type="checkbox" id="ionic-img-content" checked> Update image URLs in page content, custom fields and options</label></p>
		<p>
			<button type="button" class="button button-primary" id="ionic-img-start">Start</button>
			<button type="button" class="button" id="ionic-img-stop" disabled>Stop</button>
		</p>
		<p>
			<label for="ionic-img-progress">Progress</label>
			<progress id="ionic-img-progress" max="1" value="0"></progress>
			<span id="ionic-img-count"></span>
		</p>
		<p id="ionic-img-status" role="status"></p>
		<h2>Log</h2>
		<ol id="ionic-img-log"></ol>
	</div>
	<script>
	(() => {
		const nonce = <?php echo wp_json_encode( wp_create_nonce( 'ionic_img' ) ); ?>;
		const start = document.getElementById('ionic-img-start');
		const stop = document.getElementById('ionic-img-stop');
		const content = document.getElementById('ionic-img-content');
		const progress = document.getElementById('ionic-img-progress');
		const count = document.getElementById('ionic-img-count');
		const status = document.getElementById('ionic-img-status');
		const log = document.getElementById('ionic-img-log');
		let running = false;

		const post = (data) => fetch(ajaxurl, { method: 'POST', credentials: 'same-origin', body: new URLSearchParams({ nonce, ...data }) }).then((r) => r.json());
		const addLog = (text) => { const li = document.createElement('li'); li.textContent = text; log.append(li); };
		const formatBytes = (b) => b > 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.round(b / 1024) + ' KB';

		stop.addEventListener('click', () => { running = false; stop.disabled = true; status.textContent = 'Stopping after the current image…'; });

		start.addEventListener('click', async () => {
			if (!window.confirm('Optimize every image and delete all other sizes? Make sure you have a backup.')) return;
			running = true; start.disabled = true; stop.disabled = false; log.textContent = '';
			status.textContent = 'Finding images…';

			const list = await post({ action: 'ionic_img_ids' }).catch(() => null);
			if (!list || !list.success) { status.textContent = 'Couldn’t load the image list.'; start.disabled = false; stop.disabled = true; return; }

			const ids = list.data;
			let done = 0, saved = 0, errors = 0;
			progress.max = ids.length || 1;
			status.textContent = `Optimizing ${ids.length} images…`;

			for (const id of ids) {
				if (!running) break;
				try {
					const r = await post({ action: 'ionic_img_process', id, content: content.checked ? 1 : 0 });
					if (r.success) { saved += r.data.saved; addLog(r.data.message); } else { errors++; addLog(r.data || `ID ${id}: error`); }
				} catch (e) { errors++; addLog(`ID ${id}: request failed`); }
				done++;
				progress.value = done;
				count.textContent = `${done} of ${ids.length}`;
			}

			status.textContent = `${running ? 'Done' : 'Stopped'}. ${done} of ${ids.length} images processed, ${formatBytes(saved)} saved, ${errors} error(s).`;
			running = false; start.disabled = false; stop.disabled = true;
		});
	})();
	</script>
	<?php
}