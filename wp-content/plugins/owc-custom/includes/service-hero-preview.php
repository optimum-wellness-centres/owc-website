<?php
/**
 * Split service hero (text left, photo right). Was limited to local + staging
 * while previewed; on everywhere since Dec 2026 so it carries over at launch.
 */
defined('ABSPATH') || exit;
add_filter('post_thumbnail_url', function($url,$post){
 if(is_page(485) && $post && 485 === (int)get_post($post)->ID){return owc_child_versioned_image('service-heroes/chiropractic-pexels-5793972.webp');}
 return $url;
}, 20, 2);
add_action('wp_enqueue_scripts',function(){
 if(!owc_svc_is_service_page()){return;}
 $path=get_stylesheet_directory().'/service-hero-preview.css';
 wp_enqueue_style('owc-service-hero-preview',get_stylesheet_directory_uri().'/service-hero-preview.css',array('owc-service-hero','owc-modern'),filemtime($path));
},1100);
add_action('wp_head',function(){if(is_page(485)){echo '<style>body.page-id-485 .owc-service-hero.et_pb_section{background-position:65% 65%!important}</style>'; }},110);


/**
 * The hero photo as a real <img> with alt text (SEO: a CSS background has none).
 * Same picture, framing and place as the background it covers (service-hero-preview.css).
 * Alt: "<service> in Calgary - Optimum Wellness Centres".
 */
function owc_service_hero_img_position( $id ) {
	if ( 485 === $id ) {
		return '65% 65%';
	}
	$photos = function_exists( 'owc_service_banner_photos' ) ? owc_service_banner_photos() : array();
	return isset( $photos[ $id ] ) ? $photos[ $id ][1] : 'center';
}

add_filter(
	'et_module_shortcode_output',
	static function ( $output, $slug ) {
		if ( ! is_string( $output ) || 'et_pb_section' !== $slug || false === strpos( $output, 'owc-service-hero' ) || ! is_page() ) {
			return $output;
		}
		$id  = (int) get_queried_object_id();
		$url = get_the_post_thumbnail_url( $id, 'full' );
		if ( ! $url ) {
			return $output;
		}
		$title = trim( wp_strip_all_tags( get_the_title( $id ) ) );
		$alt   = ( false !== stripos( $title, 'calgary' ) ? $title : $title . ' in Calgary' ) . ' - Optimum Wellness Centres';
		$img   = '<img class="owc-service-hero-img no-lazyload" data-no-lazy="1" src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" decoding="async" fetchpriority="high" style="object-position:' . esc_attr( owc_service_hero_img_position( $id ) ) . '">';
		// Into the hero section, right after its opening tag; the section gets a flag class.
		return preg_replace( '/(<div\b[^>]*\bclass="[^"]*\bowc-service-hero\b)([^"]*"[^>]*>)/', '$1 has-owc-hero-img$2' . str_replace( array( '\\', '$' ), array( '\\\\', '\\$' ), $img ), $output, 1 );
	},
	10,
	2
);
