<?php
/**
 * [slide-anything id="…"] without the Slide Anything plugin.
 *
 * Slide Anything was pulled from wordpress.org (unpatched security issue), but
 * its shortcode is used in ~27 pages/layouts (testimonials slider 470 on the
 * service pages, partner logos 700 on Partnerships). This takes over the
 * shortcode and renders the same slides from the plugin's own post meta
 * (sa_slider posts: sa_num_slides, sa_slideN_content, sa_slideN_image_data,
 * sa_items_width1..6, …), so no page content has to change and the plugin can
 * be deactivated and deleted.
 *
 * Markup keeps the Owl class names that modern.css already styles
 * (.sa_owl_theme .owl-item .sa_hover_container, .owl-dots .owl-dot span), so the
 * testimonial cards look the same. Motion: native horizontal scroll with snap,
 * plus a small script for autoplay / arrows / dots (theme sa-slider.js).
 *
 * Editing: slide content still lives on the sa_slider posts. If the plugin is
 * not active, those posts are no longer editable in wp-admin — see
 * owc_sa_register_post_type() below, which keeps them visible read-only.
 */

defined( 'ABSPATH' ) || exit;

/** Owl breakpoints Slide Anything uses for sa_items_width1..6. */
function owc_sa_breakpoints() {
	return array( 0, 480, 768, 980, 1200, 1500 );
}

add_action(
	'init',
	static function () {
		remove_shortcode( 'slide-anything' );
		add_shortcode( 'slide-anything', 'owc_sa_render' );
	},
	99
);

/**
 * Keep the sa_slider posts (and their meta) reachable if the plugin is removed.
 */
add_action(
	'init',
	static function () {
		if ( post_type_exists( 'sa_slider' ) ) {
			return;
		}
		register_post_type(
			'sa_slider',
			array(
				'label'        => 'Sliders',
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => 'tools.php',
				'supports'     => array( 'title', 'custom-fields' ),
				'capabilities' => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap' => true,
			)
		);
	},
	100
);

/** Never load the plugin's front-end CSS/JS (Owl, lightGallery, Vimeo player…). */
add_action(
	'wp_enqueue_scripts',
	static function () {
		foreach ( array( 'owl_carousel_js', 'mousewheel_js', 'owl_thumbs_js', 'lightgallery_js', 'lightgallery_video_js', 'lightgallery_zoom_js', 'lightgallery_autoplay_js', 'lightgallery_hash_js', 'vimeo_player_js', 'sa-slider-frontend' ) as $h ) {
			wp_dequeue_script( $h );
		}
		foreach ( array( 'owl_carousel_css', 'owl_theme_css', 'owl_animate_css', 'lightgallery_css', 'lightgallery_bundle_css' ) as $h ) {
			wp_dequeue_style( $h );
		}
	},
	100
);

function owc_sa_enqueue() {
	$dir = get_stylesheet_directory();
	$uri = get_stylesheet_directory_uri();
	wp_enqueue_style( 'owc-sa-slider', $uri . '/sa-slider.css', array(), (string) @filemtime( $dir . '/sa-slider.css' ) );
	wp_enqueue_script( 'owc-sa-slider', $uri . '/sa-slider.js', array(), (string) @filemtime( $dir . '/sa-slider.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
}

/**
 * Shortcode renderer.
 */
function owc_sa_render( $atts ) {
	$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'slide-anything' );
	$id   = absint( $atts['id'] );
	$post = $id ? get_post( $id ) : null;
	if ( ! $post || 'sa_slider' !== $post->post_type || 'publish' !== $post->post_status ) {
		return '';
	}
	$m = static function ( $key, $default = '' ) use ( $id ) {
		$v = get_post_meta( $id, $key, true );
		return '' === $v ? $default : $v;
	};

	$n = absint( $m( 'sa_num_slides', 0 ) );
	if ( ! $n ) {
		return '';
	}

	// Visible slides per breakpoint.
	$items = array();
	foreach ( owc_sa_breakpoints() as $i => $bp ) {
		$items[] = max( 1, absint( $m( 'sa_items_width' . ( $i + 1 ), 1 ) ) );
	}

	$pad_tb = (float) $m( 'sa_slide_padding_tb', 5 );
	$pad_lr = (float) $m( 'sa_slide_padding_lr', 5 );
	$mar_lr = (float) $m( 'sa_slide_margin_lr', 0 );
	$min_h  = (float) $m( 'sa_slide_min_height_perc', 0 );

	$slides = '';
	$count  = 0;
	for ( $s = 1; $s <= $n; $s++ ) {
		$content = (string) $m( 'sa_slide' . $s . '_content' );
		$img     = explode( '~', (string) $m( 'sa_slide' . $s . '_image_data' ) );
		$img_id  = absint( $img[0] ?? 0 );
		$fit     = in_array( $img[2] ?? '', array( 'contain', 'cover' ), true ) ? $img[2] : 'contain';
		$pos     = preg_match( '/^[a-z ]+$/', $img[1] ?? '' ) ? $img[1] : 'center center';
		$link    = esc_url( (string) $m( 'sa_slide' . $s . '_link_url' ) );

		if ( '' === trim( wp_strip_all_tags( $content ) ) && ! $img_id ) {
			continue;
		}
		++$count;

		if ( $img_id && '' === trim( wp_strip_all_tags( $content ) ) ) {
			// Image-only slide (partner logo): a real <img> with alt text.
			$alt   = trim( (string) get_post_meta( $img_id, '_wp_attachment_image_alt', true ) );
			$alt   = '' !== $alt ? $alt : trim( get_the_title( $img_id ) );
			$inner = wp_get_attachment_image(
				$img_id,
				'medium',
				false,
				array(
					'alt'     => $alt,
					'loading' => 'lazy',
					'style'   => 'object-fit:' . $fit . ';object-position:' . $pos,
				)
			);
			if ( $link ) {
				$inner = '<a href="' . $link . '">' . $inner . '</a>';
			}
			$style = sprintf( 'padding:%1$s%% %2$s%%;margin:0 %3$s%%;', $pad_tb, $pad_lr, $mar_lr );
			if ( $min_h > 0 ) {
				$style .= 'aspect-ratio:100/' . $min_h . ';';
			}
			$slides .= '<div class="owl-item"><div class="owc-sa-logo" style="' . esc_attr( $style ) . '">' . $inner . '</div></div>';
		} else {
			$style   = sprintf( 'padding:%1$s%% %2$s%%;margin:0 %3$s%%;', $pad_tb, $pad_lr, $mar_lr );
			$slides .= '<div class="owl-item"><div id="slider_' . $id . '_slide' . sprintf( '%02d', $s ) . '" class="sa_hover_container" style="' . esc_attr( $style ) . '">' . wp_kses_post( $content ) . '</div></div>';
		}
	}
	if ( ! $count ) {
		return '';
	}

	owc_sa_enqueue();

	$config = array(
		'bp'       => owc_sa_breakpoints(),
		'items'    => $items,
		'autoplay' => (int) round( 1000 * (float) $m( 'sa_slide_duration', 0 ) ),
		'hover'    => (bool) $m( 'sa_stop_hover', 1 ),
		'loop'     => (bool) $m( 'sa_loop_slider', 1 ),
		'nav'      => (bool) $m( 'sa_nav_arrows', 1 ),
		'dots'     => (bool) $m( 'sa_pagination', 1 ),
	);

	// Per-breakpoint widths as CSS custom properties (no JS needed for layout).
	$vars = '';
	foreach ( $items as $i => $k ) {
		$vars .= '--owc-sa-n' . $i . ':' . $k . ';';
	}

	$title = get_the_title( $post );

	return '<div class="owc-sa' . ( $config['dots'] ? ' owc-sa--dots' : '' ) . '" style="' . esc_attr( $vars ) . '">'
		. '<div id="slider_' . $id . '" class="sa_owl_theme owc-sa__root" data-owc-sa="' . esc_attr( wp_json_encode( $config ) ) . '" role="region" aria-roledescription="carousel" aria-label="' . esc_attr( $title ) . '">'
		. '<div class="owl-stage-outer owc-sa__track" tabindex="0">' . $slides . '</div>'
		. ( $config['nav'] ? '<div class="owc-sa__nav"><button type="button" class="owc-sa__prev" aria-label="Previous slide"></button><button type="button" class="owc-sa__next" aria-label="Next slide"></button></div>' : '' )
		. ( $config['dots'] ? '<div class="owl-dots" role="group" aria-label="Choose slide"></div>' : '' )
		. '</div></div>';
}
