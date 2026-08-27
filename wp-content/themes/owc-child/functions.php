<?php
defined( 'ABSPATH' ) || exit;

function owc_child_enqueue_styles() {
	wp_enqueue_style( 'divi-style', get_template_directory_uri() . '/style.css' );
	wp_enqueue_style( 'owc-child-style', get_stylesheet_uri(), array( 'divi-style' ), wp_get_theme()->get( 'Version' ) );
}
add_action( 'wp_enqueue_scripts', 'owc_child_enqueue_styles' );
