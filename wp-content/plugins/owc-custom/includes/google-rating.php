<?php
defined( 'ABSPATH' ) || exit;

/**
 * Combined Google rating — [owc_google_rating].
 *
 * Optimum has ~a dozen+ clinics, each with its own Google Business listing
 * and its own rating/review count, so no single Google widget can show "the
 * company's" rating. This is one aggregate figure kept in one place; the
 * homepage reviews banner shows it (count rounded down to e.g. "4,000+").
 * The hero trust line is separate hard-coded copy ("4.9 … 4,200+").
 *
 * It is maintained by hand, not fetched live: add up the review count across
 * every clinic's listing, and use the *weighted* average (sum of rating x
 * count for each clinic, divided by total count) — not a plain average of the
 * clinics' ratings. Update without a deploy via WP-CLI:
 *
 *   wp option update owc_google_rating '{"rating":4.9,"count":4271}' --format=json
 *
 * (Fetching it automatically would need a Google Places API key + billing and
 * each clinic's Place ID — doable later, it would just replace the option.)
 */
function owc_google_rating_summary() {
	$defaults = array(
		'rating' => 4.9,
		'count'  => 4271,
	);

	$saved = get_option( 'owc_google_rating' );
	if ( is_string( $saved ) ) {
		$saved = json_decode( $saved, true );
	}

	$data = is_array( $saved ) ? array_merge( $defaults, array_intersect_key( $saved, $defaults ) ) : $defaults;

	return array(
		'rating' => max( 0, min( 5, (float) $data['rating'] ) ),
		'count'  => max( 0, (int) $data['count'] ),
	);
}

/**
 * "4.9" / "4,000+" strings for inline copy. The count is shown rounded down
 * to the nearest thousand with a "+" — a soft claim that stays true as the
 * real total (kept exact in the option) creeps up, rather than a precise
 * figure that goes stale.
 */
function owc_google_rating_text() {
	$s = owc_google_rating_summary();

	return array(
		'rating' => number_format_i18n( $s['rating'], 1 ),
		'count'  => $s['count'] >= 1000 ? number_format_i18n( floor( $s['count'] / 1000 ) * 1000 ) . '+' : number_format_i18n( $s['count'] ),
	);
}

function owc_google_rating_shortcode() {
	$s     = owc_google_rating_summary();
	$t     = owc_google_rating_text();
	$fill  = round( $s['rating'] / 5 * 100, 1 );
	$label = sprintf( 'Rated %s out of 5 from %s Google reviews across all clinics', $t['rating'], $t['count'] );

	return '<div class="owc-grating" role="img" aria-label="' . esc_attr( $label ) . '">'
		. '<span class="owc-grating-score" aria-hidden="true">' . esc_html( $t['rating'] ) . '</span>'
		. '<span class="owc-grating-meta" aria-hidden="true">'
		. '<span class="owc-grating-stars">&#9733;&#9733;&#9733;&#9733;&#9733;<span style="width:' . esc_attr( $fill ) . '%">&#9733;&#9733;&#9733;&#9733;&#9733;</span></span>'
		. '<span class="owc-grating-count">' . esc_html( $t['count'] ) . ' Google reviews</span>'
		. '</span></div>';
}
add_shortcode( 'owc_google_rating', 'owc_google_rating_shortcode' );
