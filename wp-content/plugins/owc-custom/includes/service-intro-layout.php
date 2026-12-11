<?php
defined( 'ABSPATH' ) || exit;

/**
 * Service pages: the first row is a narrow text column (2/3) beside a photo column (1/3), and the
 * text module in that narrow column runs on for ~2000px, so once the photo ends the right third
 * of the page is empty and the copy sits in about half the page width.
 *
 * At render time, that first row is rewritten into one full-width column with the photo as a
 * floated module at the top right: the copy wraps beside the photo, then runs the full width.
 * Nothing is stored in the database — pages keep their original two-column row — and the
 * markup is in place before first paint (no script, no layout shift). Styling is in
 * owc-child/services-grid.css (.owc-intro-row / .owc-intro-image).
 *
 * Only touches a row whose second column holds nothing but image modules and is at most a third of
 * the row (2_3,1_3 / 3_5,2_5 / 3_4,1_4); later side-by-side text + photo rows are left alone.
 * Same pages as services-grid.css (the ones with the "AND MUCH MORE" block).
 */
function owc_service_intro_layout( $content ) {
	if ( ! is_singular( 'page' ) || ! in_the_loop() && get_queried_object_id() !== get_the_ID() ) {
		return $content;
	}
	// Same gate as services-grid.css. Tested on the stored content: services-grid.php has already swapped
	// that block for a shortcode by the time this filter runs.
	if ( false === strpos( (string) get_post_field( 'post_content', get_queried_object_id() ), '<strong>AND MUCH MORE</strong>' ) || false === strpos( $content, 'column_structure="' ) ) {
		return $content;
	}
	if ( function_exists( 'owc_svc_is_baked' ) && owc_svc_is_baked() ) {
		return $content; // converted page: the rewritten row is already stored
	}
	return owc_service_intro_layout_apply( $content );
}

/** The row rewrite itself (also used when converting a page, see owc_svc_bake()). */
function owc_service_intro_layout_apply( $content ) {

	$pattern = '#\[et_pb_row column_structure="(2_3,1_3|3_5,2_5|3_4,1_4)"([^\]]*)\]\s*'
		. '\[et_pb_column type="[0-9_]+"([^\]]*)\](.*?)\[/et_pb_column\]\s*'
		. '\[et_pb_column type="[0-9_]+"([^\]]*)\](.*?)\[/et_pb_column\]\s*'
		. '\[/et_pb_row\]#s';

	return preg_replace_callback(
		$pattern,
		function ( $m ) {
			$images = trim( $m[6] );
			// The photo column must hold only image modules.
			if ( '' === $images || ! preg_match( '#^(\[et_pb_image\b[^\]]*\].*?\[/et_pb_image\]\s*)+$#s', $images ) ) {
				return $m[0];
			}
			$images = preg_replace( '#\[et_pb_image\b#', '[et_pb_image module_class="owc-intro-image"', $images );

			return '[et_pb_row column_structure="4_4" module_class="owc-intro-row"' . $m[2] . ']'
				. '[et_pb_column type="4_4"' . $m[3] . ']'
				. $images . $m[4]
				. '[/et_pb_column][/et_pb_row]';
		},
		$content,
		1
	);
}
add_filter( 'the_content', 'owc_service_intro_layout', 5 );
