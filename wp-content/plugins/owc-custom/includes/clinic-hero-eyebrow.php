<?php
defined( 'ABSPATH' ) || exit;

/**
 * Clinic page hero eyebrow: "Optimum {Clinic}" (e.g. "Optimum Marlborough") instead of the
 * generic "Optimum Wellness Centres" typed into the shared clinic hero layout (Theme Builder
 * body layout 824, used by every child of Our Team). Swapped at render time so the layout in
 * the database stays one shared template. Colour: owc-child/modern.css.
 */
function owc_clinic_hero_eyebrow_text( $output, $render_slug ) {
	// In the Visual Builder Divi passes builder data (an array), not HTML.
	if ( ! is_string( $output ) || 'et_pb_text' !== $render_slug || false === strpos( $output, 'owc-clinic-hero-eyebrow' ) ) {
		return $output;
	}
	$page_id = get_queried_object_id();
	if ( ! $page_id || ! function_exists( 'owc_is_location_page' ) || ! owc_is_location_page( $page_id ) ) {
		return $output;
	}
	$label = 'Optimum ' . get_the_title( $page_id );
	return preg_replace(
		'#(<p class="owc-clinic-hero-eyebrow">)(.*?)(</p>)#s',
		'${1}' . esc_html( $label ) . '${3}',
		$output,
		1
	);
}
add_filter( 'et_module_shortcode_output', 'owc_clinic_hero_eyebrow_text', 10, 2 );

/** Match the service hero layout on local/staging clinic pages. */
function owc_clinic_split_hero_enabled() {
 return in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'local.example.test', 'staging.example.test' ), true );
}
add_filter( 'et_module_shortcode_output', function( $output, $slug ) {
 if ( ! is_string( $output ) || ! owc_clinic_split_hero_enabled() || 'et_pb_section' !== $slug || ! function_exists( 'owc_is_location_page' ) || ! owc_is_location_page( get_queried_object_id() ) ) { return $output; }
 return preg_replace( '/\bclass="([^"]*\bowc-clinic-hero\b[^"]*)"/', 'class="$1 owc-clinic-hero-split"', $output, 1 );
}, 20, 2 );
add_action( 'wp_enqueue_scripts', function() {
 if ( ! owc_clinic_split_hero_enabled() || ! function_exists( 'owc_is_location_page' ) || ! owc_is_location_page( get_queried_object_id() ) ) { return; }
 $path = get_stylesheet_directory() . '/clinic-hero-split.css';
 wp_enqueue_style( 'owc-clinic-hero-split', get_stylesheet_directory_uri() . '/clinic-hero-split.css', array( 'owc-modern' ), filemtime( $path ) );
}, 1100 );

// Scoped orthotics-promotion polish, local and staging only.
add_action( 'wp_enqueue_scripts', function() {
 if ( ! owc_clinic_split_hero_enabled() || ! is_front_page() ) { return; }
 $path = get_stylesheet_directory() . '/promo-popup.css';
 wp_enqueue_style( 'owc-promo-popup', get_stylesheet_directory_uri() . '/promo-popup.css', array( 'owc-modern' ), filemtime( $path ) );
}, 1101 );
