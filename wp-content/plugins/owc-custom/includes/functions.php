<?php
defined( 'ABSPATH' ) || exit;

/**
 * Page IDs that are children of the "Our Team" parent (so they pass
 * owc_is_location_page()) but aren't a real physical clinic a practitioner
 * "floats" between — Corporate Office (no clinical services at all) and
 * CPS Onsite (a corporate onsite service, not a walk-in location). An
 * owc_practitioner_all_locations floater shouldn't be offered on either;
 * a practitioner explicitly assigned to one via owc_location_page_id still
 * shows normally, since that's a real, deliberate assignment.
 */
function owc_location_excludes_floaters( $page_id ) {
	return in_array( (int) $page_id, array( 904, 908 ), true );
}

/**
 * Practitioners assigned to a location Page, sorted by that location's
 * specific order (owc_order_at_location_{page_id}), unordered ones last.
 * Sorting is done in PHP rather than via SQL meta ORDER BY so that
 * practitioners without an explicit order for this location aren't dropped
 * or mis-sorted by a JOIN against a key that may not exist on their post.
 *
 * @return WP_Post[]
 */
function owc_get_practitioners_for_location( $page_id ) {
	$location_clause = array(
		'key'   => 'owc_location_page_id',
		'value' => $page_id,
	);

	if ( owc_location_excludes_floaters( $page_id ) ) {
		$meta_query = array( $location_clause );
	} else {
		$meta_query = array(
			'relation' => 'OR',
			$location_clause,
			array(
				'key'   => 'owc_practitioner_all_locations',
				'value' => '1',
			),
		);
	}

	$query = new WP_Query(
		array(
			'post_type'      => 'owc_practitioner',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'meta_query'     => $meta_query,
		)
	);

	$practitioners = $query->posts;
	$order_key     = "owc_order_at_location_{$page_id}";

	usort(
		$practitioners,
		function( $a, $b ) use ( $order_key ) {
			$order_a = get_post_meta( $a->ID, $order_key, true );
			$order_b = get_post_meta( $b->ID, $order_key, true );

			$order_a = ( '' === $order_a ) ? PHP_INT_MAX : (int) $order_a;
			$order_b = ( '' === $order_b ) ? PHP_INT_MAX : (int) $order_b;

			if ( $order_a === $order_b ) {
				return strcasecmp( $a->post_title, $b->post_title );
			}

			return $order_a <=> $order_b;
		}
	);

	return $practitioners;
}

/**
 * Human-readable location list for a practitioner, e.g. "Marlborough & Airdrie"
 * or "All Locations" — derived from the relationship, not a stale free-text
 * field, so it can't drift out of sync the way the original site's data did.
 */
function owc_get_practitioner_location_names( $practitioner_id ) {
	if ( get_post_meta( $practitioner_id, 'owc_practitioner_all_locations', true ) ) {
		return __( 'All Locations', 'owc-custom' );
	}

	$page_ids = array_map( 'intval', get_post_meta( $practitioner_id, 'owc_location_page_id' ) );
	$names    = array();

	foreach ( $page_ids as $page_id ) {
		$title = get_the_title( $page_id );
		if ( $title ) {
			$names[] = $title;
		}
	}

	if ( empty( $names ) ) {
		return '';
	}

	if ( count( $names ) === 1 ) {
		return $names[0];
	}

	$last = array_pop( $names );
	return implode( ', ', $names ) . ' & ' . $last;
}

/**
 * [owc_year] = the current year, for the footer copyright line (Theme Builder
 * footer layout 175) so it never goes stale again.
 */
add_shortcode(
	'owc_year',
	static function () {
		return esc_html( wp_date( 'Y' ) );
	}
);
