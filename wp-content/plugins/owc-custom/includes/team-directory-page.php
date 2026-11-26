<?php
defined( 'ABSPATH' ) || exit;

/**
 * "Our Team" landing page (page ID 37 — OWC_LOCATION_PARENT_PAGE_ID) support.
 *
 * The page used to be a hand-maintained Divi grid of every clinic's name,
 * address and phone number, four to a row — copy/pasted per location, so it
 * silently went stale (a real published location was
 * missing from it entirely). [owc_clinic_directory] replaces that with a
 * single query over the actual location Pages, so adding, renaming or
 * retiring a clinic there is reflected here automatically.
 *
 * Visual design lives in owc-child/our-team.css, scoped under
 * .owc-team-directory-page. This file only supplies the markup.
 */

/**
 * Every clinic Page's current featured image is a leftover from a 2025
 * bulk import — a cropped site-logo mark (filenames like
 * "cropped-logo-airdrie.jpg", one even mis-matched onto the wrong clinic),
 * not an actual photo of that location. Rendering those would just repeat
 * the same tiny logo mark, stretched, in every tile. Until a real photo is
 * set as a clinic's featured image, show the same flat placeholder tile
 * used elsewhere on the site for a practitioner with no headshot yet
 * (.owc-practitioner-photo-placeholder) rather than a broken-looking logo.
 */
function owc_clinic_directory_has_real_photo( $page_id ) {
	if ( ! has_post_thumbnail( $page_id ) ) {
		return false;
	}

	$file = get_attached_file( get_post_thumbnail_id( $page_id ) );

	return $file && false === stripos( basename( $file ), 'cropped-logo' );
}

/**
 * Looks for a hand-supplied clinic photo in the child theme, by the clinic
 * Page's slug: images/clinics/{slug}-exterior.webp and
 * images/clinics/{slug}-interior.webp (.jpg/.jpeg also accepted). Dropping a
 * file in is all it takes — no media-library step.
 *
 * Returns array( src, srcset, width, height ) or null. If smaller copies named
 * {slug}-exterior-480.webp / -800.webp sit beside the master they become the
 * srcset (the tiles display at ~250px wide, so serving the 1200px master to
 * everyone was ~5x too many bytes). Tools: see SITE_NOTES.md "Our Team image
 * performance".
 */
function owc_clinic_directory_theme_photo( $slug, $kind ) {
	static $cache = array();

	$key = $slug . '|' . $kind;
	if ( array_key_exists( $key, $cache ) ) {
		return $cache[ $key ];
	}

	$dir = get_stylesheet_directory();
	$uri = get_stylesheet_directory_uri();

	foreach ( array( 'webp', 'jpg', 'jpeg' ) as $ext ) {
		$base = "/images/clinics/{$slug}-{$kind}";
		if ( ! file_exists( $dir . "{$base}.{$ext}" ) ) {
			continue;
		}

		// ?ver= so a replaced photo isn't masked by the browser's cache.
		$url  = static function ( $rel ) use ( $dir, $uri ) {
			return esc_url( $uri . $rel . '?ver=' . filemtime( $dir . $rel ) );
		};
		$size = getimagesize( $dir . "{$base}.{$ext}" );
		$w    = $size ? (int) $size[0] : 1200;
		$h    = $size ? (int) $size[1] : 900;

		$srcset = array();
		$src    = $url( "{$base}.{$ext}" );
		foreach ( array( 480, 800 ) as $vw ) {
			if ( $vw < $w && file_exists( $dir . "{$base}-{$vw}.{$ext}" ) ) {
				$srcset[] = $url( "{$base}-{$vw}.{$ext}" ) . " {$vw}w";
				if ( 800 === $vw ) {
					$src = $url( "{$base}-800.{$ext}" ); // sensible fallback for browsers ignoring srcset
				}
			}
		}
		$srcset[] = $url( "{$base}.{$ext}" ) . " {$w}w";

		return $cache[ $key ] = array(
			'src'    => $src,
			'srcset' => count( $srcset ) > 1 ? implode( ', ', $srcset ) : '',
			'width'  => $w,
			'height' => $h,
		);
	}

	return $cache[ $key ] = null;
}

/**
 * Tile photo markup. Exterior is the default; the interior fades in on
 * hover/keyboard focus. With only one of the two supplied, that one shows
 * with no hover swap. With neither, falls back to the clinic Page's
 * featured image (or the flat placeholder).
 *
 * Performance: explicit width/height (no layout shift), a srcset sized for the
 * ~250px tiles, the first row loads normally ($index < 4; the very first is
 * fetchpriority=high), everything below uses native loading="lazy". The class
 * "no-lazyload" opts these out of Smush's JS lazy loader, which swaps src for
 * a data-URI placeholder — native lazy loading keeps the real URLs in the HTML
 * for crawlers. The hover (interior) image is NOT fetched up front: it stays
 * as a placeholder until the first hover/focus/touch (team-directory.js).
 */
function owc_clinic_directory_photo_html( $page_id, $index = 0 ) {
	$slug     = get_post_field( 'post_name', $page_id );
	$title    = get_the_title( $page_id );
	$exterior = owc_clinic_directory_theme_photo( $slug, 'exterior' );
	$interior = owc_clinic_directory_theme_photo( $slug, 'interior' );
	$sizes    = '(min-width: 981px) 17vw, (min-width: 640px) 28vw, 44vw';

	if ( $exterior || $interior ) {
		$primary = $exterior ? $exterior : $interior;
		$above   = $index < 4;

		$html = '<img class="owc-team-directory-photo-img owc-team-directory-photo-primary no-lazyload"'
			. ' src="' . $primary['src'] . '"'
			. ( $primary['srcset'] ? ' srcset="' . $primary['srcset'] . '" sizes="' . esc_attr( $sizes ) . '"' : '' )
			. ' width="' . (int) $primary['width'] . '" height="' . (int) $primary['height'] . '"'
			. ' alt="' . esc_attr( $title . ( $exterior ? ' clinic exterior' : ' clinic interior' ) ) . '"'
			. ( $above ? ' loading="eager"' . ( 0 === $index ? ' fetchpriority="high"' : '' ) : ' loading="lazy"' )
			. ' decoding="async">';

		if ( $exterior && $interior ) {
			$html .= '<img class="owc-team-directory-photo-img owc-team-directory-photo-hover no-lazyload"'
				. ' src="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw=="'
				. ' data-src="' . $interior['src'] . '"'
				. ( $interior['srcset'] ? ' data-srcset="' . $interior['srcset'] . '" data-sizes="' . esc_attr( $sizes ) . '"' : '' )
				. ' width="' . (int) $interior['width'] . '" height="' . (int) $interior['height'] . '"'
				. ' alt="' . esc_attr( $title . ' clinic interior' ) . '" decoding="async">';
		}

		return $html;
	}

	return owc_clinic_directory_has_real_photo( $page_id )
		? get_the_post_thumbnail(
			$page_id,
			'large',
			array(
				'class'         => 'owc-team-directory-photo-img no-lazyload',
				'alt'           => $title . ' clinic',
				'loading'       => $index < 4 ? 'eager' : 'lazy',
				'fetchpriority' => 'auto',
			)
		)
		: '<span class="owc-team-directory-photo-placeholder"></span>';
}

/**
 * Renders the clinic directory grid: one entry per published child Page of
 * "Our Team", alphabetical by title. "Our Team" always links through to
 * that page, shown even for Corporate Office / CPS Onsite (no clinical
 * staff assigned there) — it's a link to the clinic's page, not a promise
 * of a staff roster once there.
 */
function owc_clinic_directory_shortcode() {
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

	$items = '';

	$index = 0;

	foreach ( $locations as $location ) {
		$page_id  = $location->ID;
		$phone    = trim( (string) get_post_meta( $page_id, 'owc_location_phone', true ) );
		$address1 = trim( (string) get_post_meta( $page_id, 'owc_location_address_line1', true ) );
		$address2 = trim( (string) get_post_meta( $page_id, 'owc_location_address_line2', true ) );
		$city     = trim( (string) get_post_meta( $page_id, 'owc_location_city', true ) );
		$province = trim( (string) get_post_meta( $page_id, 'owc_location_province', true ) );
		$postal   = trim( (string) get_post_meta( $page_id, 'owc_location_postal_code', true ) );

		$city_line = trim( $city . ( $province ? ', ' . $province : '' ) . ( $postal ? ' ' . $postal : '' ) );
		$address   = implode( ', ', array_filter( array( $address1, $address2, $city_line ) ) );

		$tel = '';
		if ( $phone ) {
			$digits = preg_replace( '/\D+/', '', $phone );
			if ( 10 === strlen( $digits ) ) {
				$digits = '1' . $digits;
			}
			$tel = '+' . $digits;
		}

		$photo = owc_clinic_directory_photo_html( $page_id, $index++ );

		// Corporate Office (Head Office) has no clinical staff/team page worth
		// linking to — its title stays plain text, no arrow, same call as CPS
		// Onsite's dropped address/map on the Locations page. Every other
		// clinic's title is the link (stretched over the whole tile in CSS),
		// with an up-right arrow after it.
		$title = esc_html( get_the_title( $page_id ) );
		$name  = 904 !== $page_id
			? '<a href="' . esc_url( get_permalink( $page_id ) ) . '">' . $title . '<svg class="owc-team-directory-arrow" viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false"><path d="M4 12L12 4M5.5 4H12v6.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="square"/></svg></a>'
			: $title;

		$items .= '<li class="owc-team-directory-item' . ( 904 !== $page_id ? ' has-link' : '' ) . '">'
			. '<div class="owc-team-directory-photo">' . $photo . '</div>'
			. '<h3 class="owc-team-directory-name">' . $name . '</h3>'
			. ( $address ? '<p class="owc-team-directory-address">' . esc_html( $address ) . '</p>' : '' )
			. ( $tel ? '<p class="owc-team-directory-phone"><a href="' . esc_attr( 'tel:' . $tel ) . '">' . esc_html( $phone ) . '</a></p>' : '' )
			. '</li>';
	}

	return '<div class="owc-team-directory-page">'
		. '<ul class="owc-team-directory-grid">' . $items . '</ul>'
		. '</div>';
}
add_shortcode( 'owc_clinic_directory', 'owc_clinic_directory_shortcode' );

/**
 * Hero banner for the Our Team page: the shared collage hero (see
 * collage-hero.php) of every practitioner photo, with the page's headline and
 * intro on top. Replaces the old Theme Builder logo + grey "Our Team" band,
 * and the heading/intro that used to sit at the top of the directory grid.
 */
function owc_team_hero_defaults() {
	return array(
		'eyebrow'  => 'Optimum Wellness Centres',
		'title'    => 'Our',
		'title_em' => 'team.',
		'lede'     => 'Chiropractic, physiotherapy, massage therapy and wellness care across the Calgary area. Choose a clinic to meet the team who&#8217;ll be looking after you.',
	);
}

function owc_team_hero_shortcode( $atts = array() ) {
	$t = shortcode_atts( owc_team_hero_defaults(), (array) $atts );
	return owc_collage_hero_html(
		array(
			'photos' => owc_collage_practitioner_photos(),
			'row'    => 120,
			'class'  => 'owc-team-hero',
			'inner'  => '<p class="owc-collage-eyebrow">' . wp_kses_post( $t['eyebrow'] ) . '</p>'
				. '<h1 class="owc-collage-title">' . wp_kses_post( $t['title'] ) . ' <span>' . wp_kses_post( $t['title_em'] ) . '</span></h1>'
				. '<p class="owc-collage-lede">' . wp_kses_post( $t['lede'] ) . '</p>',
		)
	);
}
add_shortcode( 'owc_team_hero', 'owc_team_hero_shortcode' );
