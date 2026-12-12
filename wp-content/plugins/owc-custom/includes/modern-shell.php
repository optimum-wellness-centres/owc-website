<?php
defined( 'ABSPATH' ) || exit;

/**
 * Site-wide "modern shell" pieces that sit outside any single page:
 *
 *  1. Booking sheet: one <dialog> listing every clinic that takes online
 *     bookings, with today's hours and a live "Open now" badge (computed in
 *     the browser from the same owc_hours_* meta the clinic pages use, so it
 *     follows the Google hours sync). Opened by the floating "Book a visit"
 *     button, the mobile Book/Call bar, and the header "Book Online" link.
 *  2. Service pages: the hand-typed "Calgary Locations Offering …" link list
 *     (Google Maps links with pasted inline styles) is re-rendered at output
 *     time as clinic chips that link to each clinic page, with a small
 *     directions link. Availability comes from each clinic's Services field,
 *     shared with clinic headers and the Locations page. The old pasted
 *     lists remain stored for rollback but are not used for availability.
 *
 * Styling: owc-child/modern.css. Behaviour: owc-child/modern.js.
 */

/**
 * Clinics with a booking URL, alphabetical, with the data the booking sheet needs.
 */
function owc_modern_booking_clinics() {
	static $clinics = null;
	if ( null !== $clinics ) {
		return $clinics;
	}
	$clinics = array();
	$pages   = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'post_parent'    => OWC_LOCATION_PARENT_PAGE_ID,
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
	foreach ( $pages as $page ) {
		$booking = trim( (string) get_post_meta( $page->ID, 'owc_location_booking_url', true ) );
		if ( '' === $booking ) {
			continue;
		}
		$hours = array();
		foreach ( array( 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' ) as $i => $day ) {
			$open  = (string) get_post_meta( $page->ID, "owc_hours_{$day}_open", true );
			$close = (string) get_post_meta( $page->ID, "owc_hours_{$day}_close", true );
			// JS getDay(): 0 = Sunday … 6 = Saturday.
			$hours[ ( $i + 1 ) % 7 ] = ( $open && $close ) ? array( $open, $close ) : null;
		}
		// Compact chooser label only; retain the complete address in location metadata.
		$address = trim( (string) get_post_meta( $page->ID, 'owc_location_address_line1', true ) );
		if ( false !== stripos( get_the_title( $page ), 'Brentwood' ) ) {
			$address = preg_replace( '/^Mall Professional Building[\s,]+/i', '', $address );
		}
		$clinics[] = array(
			'id'      => $page->ID,
			'name'    => get_the_title( $page ),
			'url'     => get_permalink( $page ),
			'booking' => $booking,
			'phone'   => trim( (string) get_post_meta( $page->ID, 'owc_location_phone', true ) ),
			'area'    => $address,
			'city'    => trim( (string) get_post_meta( $page->ID, 'owc_location_city', true ) ),
			'hours'   => $hours,
		);
	}
	return $clinics;
}

/**
 * Site phone number used by the mobile "Call" button.
 */
function owc_modern_main_phone() {
	return '403-555-0100';
}

function owc_modern_render_booking_sheet() {
	if ( is_admin() ) {
		return;
	}
	$clinics = owc_modern_booking_clinics();
	if ( ! $clinics ) {
		return;
	}
	$phone = owc_modern_main_phone();
	?>
	<button type="button" class="owc-book-fab" data-owc-book-open aria-haspopup="dialog">
		<span class="owc-book-fab__dot" aria-hidden="true"></span>
		<span>Book a visit</span>
	</button>

	<nav class="owc-mobile-bar" aria-label="Quick actions">
		<a class="owc-mobile-bar__call" href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ); ?>">
			<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 10.8a15.2 15.2 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1z" fill="currentColor"/></svg>
			Call
		</a>
		<button type="button" class="owc-mobile-bar__book" data-owc-book-open aria-haspopup="dialog">Book a visit</button>
		<button type="button" class="owc-mobile-bar__tuck" data-owc-bar-tuck aria-expanded="true" aria-label="Hide quick actions">
			<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
		</button>
	</nav>

	<dialog class="owc-book-sheet" id="owc-book-sheet" aria-labelledby="owc-book-sheet-title">
		<div class="owc-book-sheet__panel">
			<header class="owc-book-sheet__head">
				<div>
					<p class="owc-eyebrow">Book online</p>
					<h2 id="owc-book-sheet-title" class="owc-book-sheet__title">Choose your clinic</h2>
				</div>
				<button type="button" class="owc-book-sheet__close" data-owc-book-close aria-label="Close">
					<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
				</button>
			</header>
			<label class="owc-book-sheet__search">
				<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5" stroke="currentColor" stroke-width="1.8" fill="none"/><path d="M16 16l4.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
				<input type="search" placeholder="Search clinics" data-owc-book-filter aria-label="Search clinics">
			</label>
			<ul class="owc-book-sheet__list" role="list">
				<?php foreach ( $clinics as $c ) : ?>
					<li class="owc-book-clinic" data-name="<?php echo esc_attr( strtolower( $c['name'] . ' ' . $c['city'] ) ); ?>" data-hours="<?php echo esc_attr( wp_json_encode( $c['hours'] ) ); ?>">
						<div class="owc-book-clinic__info">
							<a class="owc-book-clinic__name" href="<?php echo esc_url( $c['url'] ); ?>"><?php echo esc_html( $c['name'] ); ?> <svg class="owc-book-clinic__link-arrow" viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" focusable="false"><path d="M6 18 18 6M7 6h11v11" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
							<p class="owc-book-clinic__meta">
								<span class="owc-open-badge" data-owc-open-badge></span>
								<?php if ( $c['area'] ) : ?>
									<span class="owc-book-clinic__addr"><?php echo esc_html( $c['area'] ); ?></span>
								<?php endif; ?>
							</p>
						</div>
						<div class="owc-book-clinic__actions">
							<?php if ( $c['phone'] ) : ?>
								<a class="owc-btn owc-btn--ghost owc-btn--sm" href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $c['phone'] ) ); ?>" aria-label="Call <?php echo esc_attr( $c['name'] ); ?>">Call</a>
							<?php endif; ?>
							<a class="owc-btn owc-btn--sm" href="<?php echo esc_url( $c['booking'] ); ?>" target="_blank" rel="noopener">Book</a>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
			<p class="owc-book-sheet__empty" data-owc-book-empty role="status" hidden>No clinics match your search. Try a clinic name or city.</p>
			<div class="owc-book-sheet__foot"><a class="owc-book-sheet__locations owc-btn owc-btn--ghost owc-btn--sm" href="<?php echo esc_url( home_url( '/locations/' ) ); ?>">All Locations <span aria-hidden="true">&gt;</span></a><p>Not sure which clinic? Call <a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ); ?>"><?php echo esc_html( $phone ); ?></a> and we'll help you choose.</p></div>
		</div>
	</dialog>
	<?php
}
add_action( 'wp_footer', 'owc_modern_render_booking_sheet', 5 );

/**
 * Map a clinic name as typed in service-page content to its clinic page.
 */
function owc_modern_clinic_url_by_name( $name ) {
	static $map = null;
	if ( null === $map ) {
		$map   = array();
		$pages = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_parent' => OWC_LOCATION_PARENT_PAGE_ID, 'posts_per_page' => -1 ) );
		foreach ( $pages as $p ) {
			$map[ strtolower( get_the_title( $p ) ) ] = get_permalink( $p );
		}
		$map['transcanada'] = $map['trans canada'] ?? '';
	}
	$key = strtolower( trim( preg_replace( '/\s+/', ' ', $name ) ) );
	return $map[ $key ] ?? '';
}

/**
 * One availability source: the same clinic Services field used by Locations.
 * Null means this is not a clinic-based service (preserve its contact details).
 * An empty array means the service has no assigned clinics; never revive a stale list.
 */
function owc_modern_service_locations( $service_id ) {
	$service = get_post( $service_id );
	if ( ! $service || 12 !== (int) $service->post_parent || in_array( $service->post_name, array( 'optimum-onsite', 'telehealth' ), true ) ) {
		return null;
	}
	static $index = null;
	if ( null === $index ) {
		$index = array();
		$clinics = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_parent' => OWC_LOCATION_PARENT_PAGE_ID, 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
		foreach ( $clinics as $clinic ) {
			foreach ( owc_locations_page_parse_services( get_post_meta( $clinic->ID, 'owc_location_services', true ) ) as $item ) {
				$path = trim( (string) wp_parse_url( $item['url'], PHP_URL_PATH ), '/' );
				// Normalize older URLs such as /services/Laser Therapy/ and missing trailing slashes.
				if ( 0 !== strpos( strtolower( $path ), 'services/' ) ) { continue; }
				$slug = sanitize_title( rawurldecode( basename( $path ) ) );
				$index[ $slug ][ $clinic->ID ] = $clinic;
			}
		}
	}
	return array_values( $index[ $service->post_name ] ?? array() );
}

function owc_modern_service_location_chips_html( $clinics ) {
	if ( ! $clinics ) {
		return '<p class="owc-service-availability-note">Please <a href="' . esc_url( home_url( '/contact-us/' ) ) . '">contact us</a> to confirm which clinic offers this service.</p>';
	}
	$html = '<ul class="owc-chips" role="list">';
	foreach ( $clinics as $clinic ) {
		$name = get_the_title( $clinic );
		$lat = get_post_meta( $clinic->ID, 'owc_location_lat', true );
		$lng = get_post_meta( $clinic->ID, 'owc_location_lng', true );
		$query = $lat && $lng ? $lat . ',' . $lng : 'Optimum Wellness Centres ' . $name . ' ' . get_post_meta( $clinic->ID, 'owc_location_address_line1', true );
		$maps = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $query );
		$html .= '<li class="owc-chip"><a class="owc-chip__link" href="' . esc_url( get_permalink( $clinic ) ) . '">' . esc_html( $name ) . '<span class="owc-chip__arrow" aria-hidden="true"></span></a>'
			. '<a class="owc-chip__map" href="' . esc_url( $maps ) . '" target="_blank" rel="noopener" aria-label="Directions to ' . esc_attr( $name ) . '"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11z" fill="none" stroke="currentColor" stroke-width="1.7"/><circle cx="12" cy="10" r="2.3" fill="currentColor"/></svg></a></li>';
	}
	return $html . '</ul>';
}

/** Explain the shared source where editors would otherwise update the old pasted list. */
add_action( 'add_meta_boxes_page', function ( $post ) {
	if ( null === owc_modern_service_locations( $post->ID ) ) { return; }
	add_meta_box( 'owc-service-availability-source', 'Clinic availability', function ( $page ) {
		echo '<p>This page’s clinic list is automatic. Add or remove this service in a clinic’s <strong>Location Details → Services</strong> field. That updates its clinic page, the Locations page and this service page together.</p>';
		echo '<p>The old list in the page content is retained for reference but no longer controls availability.</p>';
		$clinics = owc_modern_service_locations( $page->ID );
		if ( ! $clinics ) {
			echo '<p><strong>No clinics assigned.</strong> The page shows a contact prompt until a clinic lists this service.</p>';
			return;
		}
		echo '<ul>';
		foreach ( $clinics as $clinic ) {
			echo '<li><a href="' . esc_url( get_edit_post_link( $clinic->ID ) ) . '">' . esc_html( get_the_title( $clinic ) ) . '</a></li>';
		}
		echo '</ul>';
	}, 'page', 'side', 'high' );
} );

/**
 * Service pages: re-render the "Locations Offering" link list as chips.
 */
function owc_modern_service_clinic_chips( $content ) {
	if ( is_admin() || ! is_page() || ! preg_match( '/Locations (?:Offering|That Offer)/i', $content ) ) {
		return $content;
	}
	$out = preg_replace_callback(
		'#(Locations (?:Offering|That Offer)[^<]*</span>\s*(?:</strong>\s*)?</h[23]>.*?)<div class="editor-text tcul-ul"[^>]*>(.*?)</div>#s',
		function ( $m ) {
			// On many pages the list box is nested (box > section-head > box > links), so
			// the box's own boxes are still open after the first </div>. A marker records
			// how many; owc_modern_chips_close() then removes those leftover closing tags,
			// which otherwise closed the page container early (pushing the FAQs, help band
			// and cards outside it, so the sticky "On this page" bar stopped sticking).
			$open = max( 0, preg_match_all( '#<div\b#i', $m[2] ) - preg_match_all( '#</div>#i', $m[2] ) );
			$mark = $open ? '<!--owc-chips-close:' . $open . '-->' : '';
			$clinics = owc_modern_service_locations( get_queried_object_id() );
			if ( null !== $clinics ) {
				return $m[1] . '<div class="editor-text tcul-ul owc-chips-wrap">' . owc_modern_service_location_chips_html( $clinics ) . '</div>' . $mark;
			}
			preg_match_all( '#<a\s[^>]*href="([^"]*)"[^>]*>(.*?)</a>#s', $m[2], $links, PREG_SET_ORDER );
			$chips = array();
			$seen  = array();
			foreach ( $links as $l ) {
				$name = trim( html_entity_decode( wp_strip_all_tags( $l[2] ) ), " \t\n\r\0\x0B/\xC2\xA0" );
				if ( '' === $name || isset( $seen[ $name ] ) ) {
					continue;
				}
				$seen[ $name ] = true;
				$page          = owc_modern_clinic_url_by_name( $name );
				$maps          = ( false !== strpos( $l[1], 'google.' ) ) ? $l[1] : '';
				$chips[]       = '<li class="owc-chip">'
					. '<a class="owc-chip__link" href="' . esc_url( $page ? $page : $l[1] ) . '">' . esc_html( $name ) . '<span class="owc-chip__arrow" aria-hidden="true"></span></a>'
					. ( $maps ? '<a class="owc-chip__map" href="' . esc_url( html_entity_decode( $maps ) ) . '" target="_blank" rel="noopener" aria-label="Directions to ' . esc_attr( $name ) . '"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11z" fill="none" stroke="currentColor" stroke-width="1.7"/><circle cx="12" cy="10" r="2.3" fill="currentColor"/></svg></a>' : '' )
					. '</li>';
			}
			if ( ! $chips ) {
				/* No clinic links (e.g. Optimum Onsite: "Your Office" + a contact email):
				   plain items become static chips, an email becomes a mailto chip, and
				   lead-in text ending in ":" is dropped. */
				$text = preg_replace( '#<br\s*/?>|</(?:span|p|div)>#i', "\n", $m[2] );
				foreach ( preg_split( '/\n+/', wp_strip_all_tags( $text ) ) as $part ) {
					$part = trim( html_entity_decode( $part ), " \t\r\0\x0B\xC2\xA0" );
					if ( '' === $part || ':' === substr( $part, -1 ) ) {
						continue;
					}
					if ( is_email( $part ) ) {
						$chips[] = '<li class="owc-chip"><a class="owc-chip__link" href="mailto:' . esc_attr( $part ) . '">' . esc_html( $part ) . '<span class="owc-chip__arrow" aria-hidden="true"></span></a></li>';
					} else {
						$chips[] = '<li class="owc-chip owc-chip--static"><span class="owc-chip__link">' . esc_html( ucfirst( strtolower( $part ) ) ) . '</span></li>';
					}
				}
			}
			if ( ! $chips ) {
				return $m[0];
			}
			return $m[1] . '<div class="editor-text tcul-ul owc-chips-wrap"><ul class="owc-chips" role="list">' . implode( '', $chips ) . '</ul></div>' . $mark;
		},
		$content
	);
	return owc_modern_chips_close( (string) $out );
}

/**
 * After each <!--owc-chips-close:N--> marker, remove the next N closing </div> tags
 * that are not paired with a <div> opened after the marker (the replaced list box's
 * leftover closers). Everything else is kept as is.
 */
function owc_modern_chips_close( $html ) {
	while ( preg_match( '#<!--owc-chips-close:(\d+)-->#', $html, $mk, PREG_OFFSET_CAPTURE ) ) {
		$need  = (int) $mk[1][0];
		$from  = $mk[0][1];
		$pos   = $from + strlen( $mk[0][0] );
		$depth = 0;
		$cut   = array();
		while ( $need > 0 && preg_match( '#<(/?)div\b[^>]*>#i', $html, $t, PREG_OFFSET_CAPTURE, $pos ) ) {
			$pos = $t[0][1] + strlen( $t[0][0] );
			if ( '' === $t[1][0] ) {
				++$depth;
			} elseif ( $depth > 0 ) {
				--$depth;
			} else {
				$cut[] = array( $t[0][1], strlen( $t[0][0] ) );
				--$need;
			}
		}
		foreach ( array_reverse( $cut ) as $c ) {
			$html = substr_replace( $html, '', $c[0], $c[1] );
		}
		$html = substr_replace( $html, '', $from, strlen( $mk[0][0] ) );
	}
	return $html;
}
add_filter( 'the_content', 'owc_modern_service_clinic_chips', 99 );

/**
 * Promo bar (Simple Banner): when it is rendered server-side (Simple Banner's
 * "wp_body_open" option), turn its stacked lines into one line here, so the bar
 * paints at its final height and doesn't shift the page. Same rule as the
 * modern.js fallback: a <br> followed by more visible text becomes a "·"
 * separator; a trailing <br> is dropped.
 */
function owc_banner_one_line( $html ) {
	if ( ! is_string( $html ) || false === stripos( $html, '<br' ) ) {
		return $html;
	}
	$parts = preg_split( '#<br\s*/?>#i', $html );
	$out   = array_shift( $parts );
	foreach ( $parts as $i => $part ) {
		$rest = implode( '', array_slice( $parts, $i ) );
		$text = trim( str_replace( array( "\xc2\xa0", '&nbsp;' ), ' ', wp_strip_all_tags( $rest ) ) );
		$out .= ( '' !== $text ? '<span class="owc-banner-sep">·</span>' : '' ) . $part;
	}
	return $out;
}
add_filter(
	'option_simple_banner_text',
	static function ( $value ) {
		return ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) ? $value : owc_banner_one_line( $value );
	}
);
