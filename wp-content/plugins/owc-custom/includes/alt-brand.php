<?php
/**
 * Brand suffix on the redesign's own image alt text (SEO review, Dec 2026).
 *
 * Site (SEO): keep the new descriptive alt text, but end it with
 * " - Optimum Wellness Centres". Alt text that already matches the old live site
 * stays as it is.
 *
 * Applied to images the redesign added, whose alt text is written in code
 * rather than the Media Library: everything served from the child theme
 * (practitioner and clinic photos, service tiles, hero, careers, etc.) and the
 * uploaded photos code gives new alt text (tagged data-owc-alt-brand). Alt text that
 * is empty (decorative) or already names Optimum Wellness Centres is left alone.
 * Media Library alt text everywhere else is untouched, so editing it in
 * WordPress shows exactly what was typed.
 */

defined( 'ABSPATH' ) || exit;

const OWC_ALT_BRAND = 'Optimum Wellness Centres';

/**
 * Child-theme images (except the Neuropathy page's, whose alt text matches the
 * old site), and uploaded images whose alt text is written in code: those tags
 * carry data-owc-alt-brand (services grid, Services page photos).
 */
function owc_alt_brand_applies( $tag, $srcs ) {
	if ( false !== strpos( $tag, 'data-owc-alt-brand' ) ) {
		return true;
	}
	foreach ( $srcs as $src ) {
		if ( false !== strpos( $src, '/themes/owc-child/' ) && false === strpos( $src, '/images/neuro-' ) ) {
			return true;
		}
	}
	return false;
}

/** Adds the suffix to qualifying <img> tags in a chunk of HTML. */
function owc_alt_brand_html( $html ) {
	if ( false === stripos( $html, '<img' ) ) {
		return $html;
	}
	return preg_replace_callback(
		'#<img\b[^>]*>#i',
		static function ( $m ) {
			$tag = $m[0];
			// src, or the real URL a lazy-loader moved to data-src / data-lazy-src.
			if ( ! preg_match_all( '#\s(?:data-(?:lazy-)?)?src=(["\'])(.*?)\1#i', $tag, $src ) || ! owc_alt_brand_applies( $tag, $src[2] ) ) {
				return $tag;
			}
			if ( ! preg_match( '#\salt=(["\'])(.*?)\1#is', $tag, $alt, PREG_OFFSET_CAPTURE ) ) {
				return $tag;
			}
			$text = $alt[2][0];
			$dec  = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
			if ( '' === trim( $dec ) || false !== stripos( $dec, OWC_ALT_BRAND ) ) {
				return $tag;
			}
			$new = esc_attr( rtrim( $dec ) . ' - ' . OWC_ALT_BRAND );
			return substr_replace( $tag, $new, $alt[2][1], strlen( $text ) );
		},
		$html
	);
}

/** Front-end pages only: buffer the page and rewrite once at the end. */
add_action(
	'template_redirect',
	static function () {
		if ( is_admin() || is_feed() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || isset( $_GET['et_fb'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		ob_start( 'owc_alt_brand_html' );
	},
	0
);
