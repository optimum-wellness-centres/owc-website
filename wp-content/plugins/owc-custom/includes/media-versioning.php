<?php
defined( 'ABSPATH' ) || exit;

/**
 * Cache-busting for the homepage / services-list tile photos and the service pages'
 * bottom-band "cta" photos (cta{N}.jpg, e.g. the reception photo replaced 2026-11-19).
 *
 * Those photos (uploads/2025/01/services{N}.jpg and their resized copies) are
 * hard-coded by URL in post content on ~30 pages, so replacing a photo means
 * overwriting the same file — and CDN/browser caches (Cloudflare holds images for
 * 4 hours) keep serving the old one. This appends `?ver={file mtime}` to those
 * URLs at render time, so a replaced file is a new URL everywhere (content and
 * srcset) with no database edit and no cache purge. Files that don't exist are
 * left alone.
 */

function owc_version_service_photo_urls( $html ) {
	if ( false === strpos( $html, 'uploads/' ) ) {
		return $html;
	}

	static $mtimes = array();
	$upload = wp_get_upload_dir();

	return preg_replace_callback(
		'#(https?://[^"\'\s,()]+?/wp-content/uploads/)(\d{4}/\d{2}/(?:services|cta)\d+(?:-\d+x\d+)?\.jpg)(?![\w?])#i',
		function ( $m ) use ( &$mtimes, $upload ) {
			$rel = $m[2];
			if ( ! isset( $mtimes[ $rel ] ) ) {
				$path            = $upload['basedir'] . '/' . $rel;
				$mtimes[ $rel ] = file_exists( $path ) ? filemtime( $path ) : 0;
			}
			return $mtimes[ $rel ] ? $m[1] . $rel . '?ver=' . $mtimes[ $rel ] : $m[0];
		},
		$html
	);
}
add_filter( 'the_content', 'owc_version_service_photo_urls', 99999 );
add_filter( 'et_builder_render_layout', 'owc_version_service_photo_urls', 99999 );
add_filter( 'widget_text', 'owc_version_service_photo_urls', 99999 );
