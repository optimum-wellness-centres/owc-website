<?php
defined( 'ABSPATH' ) || exit;

function owc_child_enqueue_styles() {
	wp_enqueue_style( 'divi-style', get_template_directory_uri() . '/style.css' );
	wp_enqueue_style( 'owc-child-style', get_stylesheet_uri(), array( 'divi-style' ), wp_get_theme()->get( 'Version' ) );
}
add_action( 'wp_enqueue_scripts', 'owc_child_enqueue_styles' );

/**
 * Page-specific CSS: only loads on pages using the "OWC Neuropathy" template,
 * so nothing here can affect any other OWC page. All rules are additionally
 * scoped under .owc-neuropathy-page in the stylesheet itself.
 */
function owc_child_enqueue_neuropathy_styles() {
	if ( ! is_page() || ! is_page_template( 'owc-neuropathy.php' ) ) {
		return;
	}

	$path = get_stylesheet_directory() . '/neuropathy.css';

	wp_enqueue_style(
		'owc-neuropathy',
		get_stylesheet_directory_uri() . '/neuropathy.css',
		array( 'owc-child-style' ),
		file_exists( $path ) ? filemtime( $path ) : wp_get_theme()->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'owc_child_enqueue_neuropathy_styles' );
