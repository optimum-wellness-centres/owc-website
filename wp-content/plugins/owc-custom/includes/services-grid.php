<?php
defined( 'ABSPATH' ) || exit;

/**
 * Shared "services" photo grid for the service pages — [owc_services_grid].
 *
 * 29 pages (the service pages, Partnerships, ...) each carry their own copy of an old
 * 8-tile Divi block ("Our Services" / "Our Rehabilitation Services", small photos with
 * rounded corners, Traditional Chinese Medicine, a mountain photo for "And much more").
 * The homepage has a newer version of the same section (large square photos, a title and
 * rule under each, an arrow). Rather than edit 29 pages in the database, the old block is
 * swapped at render time for this one shared component, so the service pages and the
 * homepage match and there is one place to change the tiles.
 *
 * The page's own heading wording is kept. Not applied in the Divi visual builder or admin.
 * Styling: owc-child/services-grid.css (enqueued only on pages that carry the old block).
 */

const OWC_SERVICES_GRID_MARKER = '<strong>AND MUCH MORE</strong>';

function owc_services_grid_tiles() {
	$up = function ( $file ) {
		$upload = wp_get_upload_dir();
		$path   = $upload['basedir'] . '/2025/01/' . $file;
		return $upload['baseurl'] . '/2025/01/' . $file . ( file_exists( $path ) ? '?ver=' . filemtime( $path ) : '' );
	};

	return array(
		array( 'Chiropractic', '/services/chiropractic/', $up( 'services25.jpg' ), 'Chiropractic adjustment on a treatment table' ),
		array( 'Physiotherapy', '/services/physiotherapy/', $up( 'services19.jpg' ), 'Physiotherapist guiding a resistance-band exercise' ),
		array( 'Massage Therapy', '/services/massage-therapy/', $up( 'services26.jpg' ), 'Massage therapist working on a patient\'s shoulder' ),
		array( 'Acupuncture', '/services/acupuncture/', $up( 'services28.jpg' ), 'Acupuncture needle being placed' ),
		array( 'Psychological Support', '/services/psychological-support/', $up( 'services12.jpg' ), 'A counselling session' ),
		array( 'Naturopathic Medicine', '/services/naturopathic-medicine/', $up( 'services17.jpg' ), 'Herbs and a mortar and pestle' ),
		array( 'Custom Orthotics', '/services/custom-orthotics/', owc_child_versioned_image( 'home-service-orthotics.webp' ), 'Placing a custom orthotic insole into a shoe' ),
		array( 'More Services', '/services/', owc_child_versioned_image( 'home-service-laser.webp' ), 'Laser therapy applied to a knee' ),
	);
}

function owc_services_grid_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'heading' => 'Our Services' ), $atts, 'owc_services_grid' );

	$tiles = '';
	foreach ( owc_services_grid_tiles() as $t ) {
		$tiles .= '<a class="owc-svc-tile" href="' . esc_url( home_url( $t[1] ) ) . '">'
			. '<span class="owc-svc-photo"><img data-owc-alt-brand src="' . esc_url( $t[2] ) . '" alt="' . esc_attr( $t[3] ) . '" loading="lazy" decoding="async"></span>'
			. '<span class="owc-svc-title">' . esc_html( strtoupper( $t[0] ) ) . '<span class="owc-svc-arrow" aria-hidden="true"></span></span>'
			. '</a>';
	}

	return '<div class="owc-svc-grid"><h2 class="owc-svc-heading">' . esc_html( $atts['heading'] ) . '</h2>'
		. '<span class="owc-svc-accent" aria-hidden="true"></span>'
		. '<div class="owc-svc-tiles">' . $tiles . '</div></div>';
}
add_shortcode( 'owc_services_grid', 'owc_services_grid_shortcode' );

/**
 * Before shortcodes run (the_content priority < 11), swap the old tile section for the
 * shared component, keeping that section's own heading text.
 */
function owc_services_grid_replace_block( $content ) {
	if ( ( is_admin() && empty( $GLOBALS['owc_svc_baking'] ) ) || isset( $_GET['et_fb'] ) || false === strpos( $content, OWC_SERVICES_GRID_MARKER ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return $content;
	}

	$pos   = strpos( $content, OWC_SERVICES_GRID_MARKER );
	$start = strrpos( substr( $content, 0, $pos ), '[et_pb_section' );
	$end   = strpos( $content, '[/et_pb_section]', $pos );
	if ( false === $start || false === $end ) {
		return $content;
	}
	$end += strlen( '[/et_pb_section]' );

	$block   = substr( $content, $start, $end - $start );
	$heading = 'Our Services';
	if ( preg_match( '#<h[1-4][^>]*>(.*?)</h[1-4]>#is', $block, $m ) ) {
		$heading = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $m[1] ) ) );
	}

	$replacement = '[et_pb_section fb_built="1" module_class="owc-svc-section"][et_pb_row module_class="owc-svc-row"][et_pb_column type="4_4"]'
		. ( empty( $GLOBALS['owc_svc_baking'] )
			? '[owc_services_grid heading="' . esc_attr( $heading ) . '"]'
			: '[owc_svc_grid heading="' . esc_attr( $heading ) . '" _builder_version="4.27.7" _module_preset="default" global_colors_info="{}"][/owc_svc_grid]' )
		. '[/et_pb_column][/et_pb_row][/et_pb_section]';

	return substr( $content, 0, $start ) . $replacement . substr( $content, $end );
}
add_filter( 'the_content', 'owc_services_grid_replace_block', 5 );
