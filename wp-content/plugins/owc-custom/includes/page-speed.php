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
		if ( preg_match( '#<img class="owc-hero-lcp" src="([^"]+)"(?: srcset="([^"]+)" sizes="([^"]+)")?#', $body, $p )
			|| preg_match( '#<img[^>]*class="owc-hero-media-item[^"]*is-active[^"]*"[^>]*\ssrc="([^"]+)"[^>]*fetchpriority="high"#', $body, $p ) ) {
			$responsive = ! empty( $p[2] ) ? ' imagesrcset="' . esc_attr( html_entity_decode( $p[2] ) ) . '" imagesizes="' . esc_attr( $p[3] ) . '"' : '';
			$add = '<link rel="preload" as="image" href="' . esc_url( html_entity_decode( $p[1] ) ) . '"' . $responsive . ' fetchpriority="high">' . "\n" . $add;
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

/**
 * Fewer, smaller stylesheets before first paint (front end only):
 *  - Font Awesome: the plugin loads all.css + v4-shims from use.fontawesome.com
 *    (a third-party connection, 93KB of CSS) plus an unused SVG-mode stylesheet.
 *    The site uses 14 icons, so owc-child/fonts/fa/fa-subset.css keeps only those
 *    rules, with the same 6.7.2 font files served from the theme.
 *  - Divi's Open Sans Google Fonts stylesheet: no visible text uses Open Sans.
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( is_admin() || isset( $_GET['et_fb'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		foreach ( array( 'font-awesome-official', 'font-awesome-official-v4shim', 'font-awesome-svg-styles', 'font-awesome-svg-styles-default' ) as $h ) {
			wp_dequeue_style( $h );
		}
		$fa = get_stylesheet_directory() . '/fonts/fa/fa-subset.css';
		if ( is_file( $fa ) ) {
			wp_enqueue_style( 'owc-fa', get_stylesheet_directory_uri() . '/fonts/fa/fa-subset.css', array(), filemtime( $fa ) );
		}
		wp_dequeue_style( 'et-builder-googlefonts' );
		wp_dequeue_style( 'et-builder-googlefonts-cached' );
	},
	1000
);
// The Font Awesome plugin enqueues its v4 shim later than wp_enqueue_scripts.
add_action(
	'wp_print_styles',
	static function () {
		if ( is_admin() || isset( $_GET['et_fb'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		foreach ( array( 'font-awesome-official', 'font-awesome-official-v4shim', 'font-awesome-svg-styles', 'font-awesome-svg-styles-default' ) as $h ) {
			wp_dequeue_style( $h );
		}
	},
	1
);

/**
 * Stylesheets only needed below the fold load without blocking the first paint
 * (media="print" swapped to "all" once loaded; <noscript> fallback):
 *  - Gravity Forms theme CSS (~650KB raw): forms sit low on every page (footer
 *    newsletter, homepage/careers contact) - except Contact, where it stays blocking.
 *  - Leaflet map CSS on the homepage (map is near the bottom).
 *  - Dashicons (58KB icon font CSS) for visitors: only Max Mega Menu's small menu
 *    arrows use it.
 */
function owc_speed_is_deferred_style( $handle ) {
	if ( is_admin() || isset( $_GET['et_fb'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return false;
	}
	if ( 0 === strpos( $handle, 'gravity_forms_' ) || 0 === strpos( $handle, 'gform_' ) ) {
		return ! is_page( 41 ); // Contact: form near the top.
	}
	if ( 'dashicons' === $handle ) {
		return ! is_user_logged_in(); // Max Mega Menu's arrow/toggle glyphs only; admin bar needs it for logged-in users.
	}
	return 'leaflet' === $handle && is_front_page();
}
add_filter(
	'style_loader_tag',
	static function ( $tag, $handle ) {
		if ( ! owc_speed_is_deferred_style( $handle ) || false !== strpos( $tag, 'onload=' ) ) {
			return $tag;
		}
		$deferred = preg_replace( "#\smedia=(['\"])[^'\"]*\\1#", '', $tag );
		$deferred = str_replace( '<link ', '<link media="print" onload="this.media=\'all\'" ', $deferred );
		return $deferred . '<noscript>' . trim( $tag ) . '</noscript>' . "\n";
	},
	10,
	2
);

/**
 * Divi Dynamic CSS: load only the CSS for the Divi modules a page actually uses
 * (per-page files in et-cache) instead of the full 805KB style-static.min.css.
 *
 * Divi turns Dynamic Assets off whenever Popup Maker is active (plugin-compat/
 * popup-maker.php), in case a popup contains Divi-built content. None of this
 * site's popups do (plain text/links), so restore Divi's own default decision:
 * cache dir writable + a normal front-end request. Critical CSS stays off (it
 * defers part of the CSS, which risks layout shift).
 */
function owc_speed_divi_dynamic_ok() {
	return function_exists( 'et_core_cache_dir' ) && function_exists( 'et_is_dynamic_front_end_request' )
		&& et_core_cache_dir()->can_write && et_is_dynamic_front_end_request()
		&& ! is_admin() && ! isset( $_GET['et_fb'] ) && ! isset( $_GET['et_pb_preview'] ); // phpcs:ignore WordPress.Security.NonceVerification
}
add_filter( 'et_should_generate_dynamic_assets', static fn( $v ) => $v || owc_speed_divi_dynamic_ok(), 20 );
add_filter(
	'et_use_dynamic_css',
	static function ( $v ) {
		return $v || ( function_exists( 'et_get_option' ) && 'on' === et_get_option( 'divi_dynamic_css', 'on' ) && owc_speed_divi_dynamic_ok() );
	},
	20
);
add_filter( 'et_builder_critical_css_enabled', '__return_false', 20 );
