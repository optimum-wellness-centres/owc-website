<?php
/**
 * SEO clean-up of rendered page content.
 *
 * Empty headings: several older service pages (and Terms) contain `<h2></h2>`
 * left in Divi text modules, apparently as spacers. Search engines and screen
 * readers see them as blank sections in the page outline. They are removed from
 * the rendered output only; the saved content is untouched.
 */

defined( 'ABSPATH' ) || exit;

function owc_strip_empty_headings( $html ) {
	if ( is_admin() || false === stripos( $html, '</h' ) ) {
		return $html;
	}
	return preg_replace( '#<h([1-6])\b[^>]*>(?:\s|&nbsp;|&\#160;|\xC2\xA0|<br\s*/?>)*</h\1>#i', '', $html );
}
add_filter( 'the_content', 'owc_strip_empty_headings', 9999 );
