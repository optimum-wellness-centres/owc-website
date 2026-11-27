<?php
defined( 'ABSPATH' ) || exit;

/**
 * Front-end HTML tweaks for Core Web Vitals (layout shift + LCP).
 *
 * 1. Divi prints the Theme Builder header/footer module styles
 *    (<style id="et-builder-module-design-tb-…-cached-inline-styles">) at the
 *    very end of <body>, so the header first paints unstyled (~130px tall)
 *    and then collapses to ~68px once the parser reaches that block, moving
 *    the whole page up: a 0.24 CLS hit on every page. Moving the block to the
 *    end of <head> applies the same rules (still after every other stylesheet,
 *    so the cascade order is unchanged) from the first paint.
 * 2. Homepage: preload the hero's first image (the LCP element) from <head>
 *    at high priority instead of discovering it ~80KB into the HTML.
 *
 * Skipped in admin, AJAX/REST, feeds and the Divi Visual Builder.
 */
function owc_speed_filter_html( $html ) {
	if ( ! is_string( $html ) || '' === $html ) {
		return $html;
	}
	$head_end = stripos( $html, '</head>' );
	if ( false === $head_end ) {
		return $html;
	}
	$add = '';

	// 1. Theme Builder module styles printed after </head> -> into <head>.
	if ( preg_match_all( '#<style[^>]*id=["\']et-builder-module-design-tb-[^"\']*-cached-inline-styles["\'][^>]*>.*?</style>#s', $html, $m, PREG_OFFSET_CAPTURE, $head_end ) ) {
		foreach ( array_reverse( $m[0] ) as $hit ) {
			$add  = $hit[0] . "\n" . $add;
			$html = substr_replace( $html, '', $hit[1], strlen( $hit[0] ) );
		}
	}

	// 2. Hero LCP image preload (first slide's poster or photo).
	if ( false !== strpos( $html, 'class="owc-hero' ) ) {
		$body = substr( $html, $head_end );
		if ( preg_match( '#<img class="owc-hero-lcp" src="([^"]+)"#', $body, $p )
			|| preg_match( '#<img[^>]*class="owc-hero-media-item[^"]*is-active[^"]*"[^>]*\ssrc="([^"]+)"[^>]*fetchpriority="high"#', $body, $p ) ) {
			$add = '<link rel="preload" as="image" href="' . esc_url( html_entity_decode( $p[1] ) ) . '" fetchpriority="high">' . "\n" . $add;
		}
	}

	return '' === $add ? $html : substr_replace( $html, $add, stripos( $html, '</head>' ), 0 );
}

add_action(
	'template_redirect',
	static function () {
		if ( is_admin() || wp_doing_ajax() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || isset( $_GET['et_fb'] ) || ( function_exists( 'et_core_is_fb_enabled' ) && et_core_is_fb_enabled() ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		ob_start( 'owc_speed_filter_html' );
	},
	1
);
