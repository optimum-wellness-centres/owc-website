<?php
defined( 'ABSPATH' ) || exit;

/**
 * "Locations" page (page ID 42) support.
 *
 * Deliberately kept separate from [owc_clinic_directory] on the "Our Team"
 * page (ID 37) rather than merged into it: that page is a compact directory
 * optimized for finding a clinic and meeting its team; this one is a richer
 * overview built to answer "what's offered near me and how do I reach them"
 * at a glance — full address, phone, and a services preview per clinic,
 * with a clickthrough to that clinic's own page (owc_location_header) for
 * hours, the full service list, and the practitioner grid.
 *
 * Same data source as the team directory: the owc_location_* / owc_hours_*
 * post meta on each "Our Team" child Page (see meta-location.php) — nothing
 * here is a separate record to keep in sync.
 */

/**
 * Parses the "Name|/url/" per-line services field into an array, same
 * format/parsing as OWC_Location_Header_Module::render().
 */
function owc_locations_page_parse_services( $raw ) {
	$services = array();

	if ( ! $raw ) {
		return $services;
	}

	foreach ( preg_split( '/\r\n|\r|\n/', trim( $raw ) ) as $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}
		list( $name, $url ) = array_pad( array_map( 'trim', explode( '|', $line, 2 ) ), 2, '' );
		if ( $name ) {
			$services[] = array( 'name' => $name, 'url' => $url );
		}
	}

	return $services;
}

/**
 * Marker data for the all-locations map: name, coordinates, and the URL to
 * that clinic's own page, for every location that has owc_location_lat /
 * owc_location_lng set. Coordinates are plain postal-code-level geocodes
 * (see PROJECT_ACCOMPLISHMENTS notes / commit history for the one-time
 * geocoding pass) — accurate enough to judge which clinic is closest, and
 * editable per-location in the "Clinic Location Details" meta box if one
 * ever needs correcting.
 */
function owc_locations_page_get_markers() {
	$locations = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'post_parent'    => OWC_LOCATION_PARENT_PAGE_ID,
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);

	$markers = array();
	foreach ( $locations as $location ) {
		$lat = get_post_meta( $location->ID, 'owc_location_lat', true );
		$lng = get_post_meta( $location->ID, 'owc_location_lng', true );
		if ( '' === $lat || '' === $lng ) {
			continue;
		}
		$markers[] = array(
			'name' => get_the_title( $location->ID ),
			'lat'  => (float) $lat,
			'lng'  => (float) $lng,
			'url'  => get_permalink( $location->ID ),
		);
	}

	return $markers;
}

/**
 * "9:00 AM" from a "09:00" <input type=time> value. Own copy rather than
 * reusing OWC_Location_Header_Module's private method of the same job.
 */
function owc_locations_page_format_time( $time_24h ) {
	if ( ! $time_24h ) {
		return '';
	}
	$parsed = DateTime::createFromFormat( 'H:i', $time_24h );
	return $parsed ? $parsed->format( 'g:i A' ) : '';
}

/**
 * Day-by-day hours for one location: array of {label, text}, "Closed" for
 * a day with no open/close time set. Returns [] if nothing is set at all
 * (e.g. Corporate Office, CPS Onsite — not regular walk-in clinics), so
 * the Hours card can be skipped entirely rather than showing "Closed" for
 * every day.
 */
function owc_locations_page_get_hours( $page_id ) {
	$days = array(
		'mon' => 'Monday',
		'tue' => 'Tuesday',
		'wed' => 'Wednesday',
		'thu' => 'Thursday',
		'fri' => 'Friday',
		'sat' => 'Saturday',
		'sun' => 'Sunday',
	);

	$hours    = array();
	$has_open = false;

	foreach ( $days as $key => $label ) {
		$open  = owc_locations_page_format_time( get_post_meta( $page_id, "owc_hours_{$key}_open", true ) );
		$close = owc_locations_page_format_time( get_post_meta( $page_id, "owc_hours_{$key}_close", true ) );
		if ( $open && $close ) {
			$has_open = true;
		}
		$hours[] = array(
			'label' => $label,
			'text'  => ( $open && $close ) ? "{$open} \xe2\x80\x93 {$close}" : 'Closed',
		);
	}

	return $has_open ? $hours : array();
}

/**
 * Small flat-line icon badges for the card headings — modern equivalent
 * of the old page's filled circular icons (phone / calendar / pin /
 * plus), same idea, lighter execution.
 */
function owc_locations_page_icon_paths( $name ) {
	$icons = array(
		'phone'    => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/>',
		'fax'      => '<path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
		'email'    => '<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>',
		'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
		'pin'      => '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
		'services' => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/>',
	);

	return isset( $icons[ $name ] ) ? $icons[ $name ] : '';
}

function owc_locations_page_svg( $name ) {
	$path = owc_locations_page_icon_paths( $name );
	return $path ? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $path . '</svg>' : '';
}

/**
 * Large circular badge icon used above a card's title.
 */
function owc_locations_page_icon( $name ) {
	$svg = owc_locations_page_svg( $name );
	return $svg ? '<span class="owc-locations-card-icon">' . $svg . '</span>' : '';
}

/**
 * Small inline icon placed before one line of text within a card (e.g.
 * each Contact Details line) — matches the old page's per-line icons.
 */
function owc_locations_page_line_icon( $name ) {
	$svg = owc_locations_page_svg( $name );
	return $svg ? '<span class="owc-locations-line-icon">' . $svg . '</span>' : '';
}

/**
 * Small single-pin static map image for one clinic (Mapbox Static Images
 * API) — replaces the old page's per-clinic Google Maps iframes, which
 * rendered cramped/cut off at the size they were embedded at. A static
 * image is also far lighter than spinning up 17 more interactive Leaflet
 * maps alongside the all-locations one already on this page.
 */
function owc_locations_page_static_map_url( $lat, $lng ) {
	if ( ! defined( 'OWC_MAPBOX_TOKEN' ) || ! OWC_MAPBOX_TOKEN || '' === $lat || '' === $lng ) {
		return '';
	}

	$pin = sprintf( 'pin-s+7d3c98(%s,%s)', $lng, $lat );

	return sprintf(
		'https://api.mapbox.com/styles/v1/mapbox/streets-v12/static/%s/%s,%s,14,0/480x320@2x?access_token=%s',
		$pin,
		$lng,
		$lat,
		OWC_MAPBOX_TOKEN
	);
}

/**
 * Renders the locations overview: the all-locations map (see
 * owc_locations_page_get_markers()), then one section per published child
 * Page of "Our Team" — contact details, hours, a small map, and the
 * services offered there, matching the four-card-per-clinic layout the
 * site used before this page's redesign (kept on request; just the map
 * images were broken/cramped, fixed here with static Mapbox images
 * instead of undersized Google iframes). No clinic photos — not needed
 * for this layout.
 */
function owc_locations_directory_defaults() {
	return array(
		'heading'       => 'Our Locations',
		'intro'         => 'Chiropractic, physiotherapy, massage therapy and wellness care across the Calgary area &mdash; find the location most convenient for you.',
		'contact_label' => 'Contact Details',
		'hours_label'   => 'Hours',
		'map_label'     => 'Map',
		'services_label' => 'Services Offered',
		'team_label'    => 'Our Team',
		'book_label'    => 'Book Now',
	);
}

function owc_locations_directory_shortcode( $atts = array() ) {
	$t = shortcode_atts( owc_locations_directory_defaults(), (array) $atts );
	$locations = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'post_parent'    => OWC_LOCATION_PARENT_PAGE_ID,
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);

	if ( empty( $locations ) ) {
		return '';
	}

	$sections = '';

	foreach ( $locations as $location ) {
		$page_id  = $location->ID;
		$permalink = get_permalink( $page_id );

		$phone    = trim( (string) get_post_meta( $page_id, 'owc_location_phone', true ) );
		$fax      = trim( (string) get_post_meta( $page_id, 'owc_location_fax', true ) );
		$email    = trim( (string) get_post_meta( $page_id, 'owc_location_email', true ) );
		$address1 = trim( (string) get_post_meta( $page_id, 'owc_location_address_line1', true ) );
		$address2 = trim( (string) get_post_meta( $page_id, 'owc_location_address_line2', true ) );
		$city     = trim( (string) get_post_meta( $page_id, 'owc_location_city', true ) );
		$province = trim( (string) get_post_meta( $page_id, 'owc_location_province', true ) );
		$postal   = trim( (string) get_post_meta( $page_id, 'owc_location_postal_code', true ) );
		$lat      = trim( (string) get_post_meta( $page_id, 'owc_location_lat', true ) );
		$lng      = trim( (string) get_post_meta( $page_id, 'owc_location_lng', true ) );

		$city_line = trim( $city . ( $province ? ', ' . $province : '' ) . ( $postal ? ' ' . $postal : '' ) );
		$address   = implode( ', ', array_filter( array( $address1, $address2, $city_line ) ) );

		// CPS Onsite operates inside a Calgary Police Services building, not
		// a walk-in clinic address the public would visit — same reasoning
		// as leaving it off the all-locations map. Address stays intact in
		// the postmeta (still used elsewhere); just not shown here.
		if ( 908 === $page_id ) {
			$address = '';
		}

		$tel = '';
		if ( $phone ) {
			$digits = preg_replace( '/\D+/', '', $phone );
			if ( 10 === strlen( $digits ) ) {
				$digits = '1' . $digits;
			}
			$tel = '+' . $digits;
		}

		// --- Contact card ---
		$contact_card = '';
		if ( $address || $phone || $fax || $email ) {
			$contact_card = '<div class="owc-locations-card">'
				. '<div class="owc-locations-card-head">' . owc_locations_page_icon( 'phone' ) . '<h3 class="owc-locations-card-heading">' . $t['contact_label'] . '</h3></div>'
				. ( $phone ? '<p>' . owc_locations_page_line_icon( 'phone' ) . '<a href="' . esc_attr( 'tel:' . $tel ) . '">' . esc_html( $phone ) . '</a></p>' : '' )
				. ( $fax ? '<p>' . owc_locations_page_line_icon( 'fax' ) . 'Fax: ' . esc_html( $fax ) . '</p>' : '' )
				. ( $address ? '<p>' . owc_locations_page_line_icon( 'pin' ) . esc_html( $address ) . '</p>' : '' )
				. ( $email ? '<p>' . owc_locations_page_line_icon( 'email' ) . '<a href="' . esc_attr( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a></p>' : '' )
				. '</div>';
		}

		// --- Hours card ---
		$hours_card = '';
		$hours      = owc_locations_page_get_hours( $page_id );
		if ( $hours ) {
			$rows = '';
			foreach ( $hours as $h ) {
				$rows .= '<li><span>' . esc_html( $h['label'] ) . '</span><span>' . esc_html( $h['text'] ) . '</span></li>';
			}
			$hours_card = '<div class="owc-locations-card">'
				. '<div class="owc-locations-card-head">' . owc_locations_page_icon( 'calendar' ) . '<h3 class="owc-locations-card-heading">' . $t['hours_label'] . '</h3></div>'
				. '<ul class="owc-locations-hours">' . $rows . '</ul>'
				. '</div>';
		}

		// --- Map card ---
		$map_card   = '';
		$static_map = owc_locations_page_static_map_url( $lat, $lng );
		if ( $static_map ) {
			// Address (not raw lat/lng) so the Google Maps tab that opens
			// shows/labels the actual street address rather than a bare,
			// unlabelled coordinate pin. Falls back to lat/lng only if a
			// location has coordinates but no address text (shouldn't
			// happen in practice — the one case without an address, CPS
			// Onsite, also has no map card at all).
			$maps_query = $address ? get_the_title( $page_id ) . ', ' . $address : $lat . ',' . $lng;
			$maps_link  = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $maps_query );
			$map_card  = '<div class="owc-locations-card owc-locations-card-map">'
				. '<div class="owc-locations-card-head">' . owc_locations_page_icon( 'pin' ) . '<h3 class="owc-locations-card-heading">' . $t['map_label'] . '</h3></div>'
				. '<a class="owc-locations-map-thumb" href="' . esc_url( $maps_link ) . '" target="_blank" rel="noopener noreferrer" aria-label="Open ' . esc_attr( get_the_title( $page_id ) ) . ' in Google Maps">'
				. '<img src="' . esc_url( $static_map ) . '" alt="Map showing ' . esc_attr( get_the_title( $page_id ) ) . ' clinic" loading="lazy" width="480" height="320">'
				. '</a>'
				. '</div>';
		}

		// --- Services card ---
		$services_card = '';
		$services      = owc_locations_page_parse_services( get_post_meta( $page_id, 'owc_location_services', true ) );
		if ( $services ) {
			$rows = '';
			foreach ( $services as $service ) {
				$label = esc_html( $service['name'] );
				$rows .= '<li>' . ( $service['url'] ? '<a href="' . esc_url( $service['url'] ) . '">' . $label . '</a>' : '<span>' . $label . '</span>' ) . '</li>';
			}
			$services_card = '<div class="owc-locations-card">'
				. '<div class="owc-locations-card-head">' . owc_locations_page_icon( 'services' ) . '<h3 class="owc-locations-card-heading">' . $t['services_label'] . '</h3></div>'
				. '<ul class="owc-locations-services-list">' . $rows . '</ul>'
				. '</div>';
		}

		$booking_url = trim( (string) get_post_meta( $page_id, 'owc_location_booking_url', true ) );

		// Sparse rows (Corporate Office / CPS Onsite: just Contact, maybe
		// Map) get a capped card width so 1-2 cards don't stretch across
		// the full row (see .owc-locations-cards--compact); a full row of
		// 3+ cards fills the width normally, matching the header row above
		// it (title/buttons span the same full width via space-between).
		$card_count      = count( array_filter( array( $contact_card, $hours_card, $map_card, $services_card ) ) );
		$cards_class     = $card_count < 3 ? ' owc-locations-cards--compact' : '';

		$sections .= '<section class="owc-locations-section">'
			. '<div class="owc-locations-section-head">'
			. '<h2 class="owc-locations-name"><a href="' . esc_url( $permalink ) . '">' . esc_html( get_the_title( $page_id ) ) . '</a></h2>'
			. '<div class="owc-locations-section-actions">'
			// Corporate Office (Head Office) has no clinical staff/team page
			// worth linking to — same reasoning as omitting it on Our Team.
			. ( 904 !== $page_id ? '<a class="owc-locations-action owc-locations-action-team" href="' . esc_url( $permalink ) . '">' . $t['team_label'] . '</a>' : '' )
			. ( $booking_url ? '<a class="owc-locations-action owc-locations-action-book" href="' . esc_url( $booking_url ) . '" target="_blank" rel="noopener noreferrer">' . $t['book_label'] . '</a>' : '' )
			. '</div>'
			. '</div>'
			. '<div class="owc-locations-cards' . $cards_class . '">' . $contact_card . $hours_card . $map_card . $services_card . '</div>'
			. '</section>';
	}

	$markers    = owc_locations_page_get_markers();
	$map_html   = $markers ? '<div id="owc-locations-map" class="owc-locations-map"></div>' : '';

	return '<div class="owc-locations-page">'
		. '<h1 class="owc-locations-heading">' . $t['heading'] . '</h1>'
		. '<div class="owc-locations-intro">'
		. '<p>' . $t['intro'] . '</p>'
		. '</div>'
		. $map_html
		. $sections
		. '</div>';
}
add_shortcode( 'owc_locations_directory', 'owc_locations_directory_shortcode' );
