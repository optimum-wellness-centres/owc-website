<?php
defined( 'ABSPATH' ) || exit;

/**
 * Full-width section hack in the page content.
 *
 * 31 pages (the services pages, Careers, Partnerships) each have two
 * sections that were hand-set in the Divi builder with custom CSS
 *   width: 1920px; position: relative; left: -30%;
 * to break out of the narrow content row they sit in. It only lines up when
 * the window is exactly 1920px wide: at any other desktop width the section
 * is shifted left by 30% of the viewport and wider than the screen, so its
 * centred text drifts off-centre / clips on the right and the page scrolls
 * sideways.
 *
 * Rather than editing 31 pages (and the same again on production), swap the
 * hack for a proper full-bleed breakout class at render time: when a
 * section's custom main-element CSS contains that hack, drop it and add
 * `owc-breakout` (styled in owc-child/style.css: 100vw wide, centred on the
 * viewport). Code-only — no database edit needed on any environment.
 */
function owc_fix_1920_section_hack( $props, $atts, $slug ) {
	if ( 'et_pb_section' !== $slug || empty( $props['custom_css_main_element'] ) ) {
		return $props;
	}

	if ( false === strpos( $props['custom_css_main_element'], '1920px' ) || false === strpos( $props['custom_css_main_element'], '-30%' ) ) {
		return $props;
	}

	$props['custom_css_main_element'] = '';
	$props['module_class']            = trim( ( isset( $props['module_class'] ) ? $props['module_class'] : '' ) . ' owc-breakout' );

	return $props;
}
add_filter( 'et_pb_module_shortcode_attributes', 'owc_fix_1920_section_hack', 10, 3 );
