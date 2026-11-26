<?php
/** Service hero rollout: local and staging; production remains unchanged. */
defined('ABSPATH') || exit;
if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'local.example.test', 'staging.example.test' ), true ) ) { return; }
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
