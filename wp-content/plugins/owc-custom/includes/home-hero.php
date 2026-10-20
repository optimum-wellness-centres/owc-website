<?php
defined( 'ABSPATH' ) || exit;

/**
 * Homepage hero — [owc_home_hero].
 *
 * Replaces the old [et_pb_fullwidth_slider]: a 10-slide mix of real service
 * copy, two product promos, an awards/reviews badge slide, and one
 * leftover test slide (an unrelated safari/giraffes stock clip). Divi's
 * Slide module only supports one background per slide, which can't do
 * what was asked for here — two videos alternating in place within a
 * single slide — so this is a small standalone component instead of a
 * Divi shortcode: markup here, behaviour in home-hero.js, look in
 * home-hero.css (all scoped under .owc-hero, enqueued only on the front
 * page — see owc_child_enqueue_home_hero_assets() in functions.php).
 *
 * Five slots (video / photo alternating), auto-advancing, each holding two media items (video or
 * photo) that alternate in place while that slot is showing:
 *   0. video + video — chiropractic adjustment / spine explanation
 *   1. photo — MVA / WCB
 *   2. video — stitched "get back to the things you love" clip (3 clips, ~11.6s)
 *   3. photo + photo — couples (placeholder stock, see below)
 *   4. video + video — shoulder mobilization / kinesio taping
 *
 * The photo slots are the *existing* homepage stock photos (moved from
 * wp-content/uploads into owc-child/images/hero/ so they're version
 * controlled) — explicitly a placeholder per the request that made this:
 * all the site's stock photography is due for a real replacement pass,
 * just not in the same breath as the video work.
 */
function owc_home_hero_shortcode() {
	$videos = get_stylesheet_directory_uri() . '/videos/';
	$photos = get_stylesheet_directory_uri() . '/images/hero/';
	$phone  = '403-555-0100';

	// Primary (solid) + secondary (outline) rather than two identical solid
	// maroon buttons — on a dark video background two matching dark slabs
	// read as one odd double-width block. The pill shape (999px) matches
	// the CTA buttons already used elsewhere on the site (location header,
	// practitioner panel), rather than the old slider button's 6px corners.
	$button_row = '<div class="owc-hero-buttons">'
		. '<a href="/locations" class="owc-hero-button owc-hero-button--primary">Locations</a>'
		. '<a href="/our-team" class="owc-hero-button owc-hero-button--secondary">Our Team</a>'
		. '</div>';

	$phone_row = '<p class="owc-hero-phone"><a href="' . esc_attr( 'tel:' . preg_replace( '/\D+/', '', $phone ) ) . '">' . esc_html( $phone ) . '</a></p>';

	// Trust line — same idea as the old awards-badge slide (25 years,
	// 4.9/4,200+ Google reviews, "Canadian Choice" award) but as one slim
	// line on every slot instead of a whole white-box slide of its own,
	// closer to how antleraddiction.com runs its rating line above the
	// headline rather than as separate content.
	$trust_row = '<p class="owc-hero-trust">'
		. '<span class="owc-hero-stars" aria-hidden="true">&#9733;&#9733;&#9733;&#9733;&#9733;</span>'
		. '<span>4.9 Rating from 4,200+ Google Reviews</span>'
		. '</p>';

	$slots = array(
		array(
			'media' => array(
				array(
					'type'   => 'video',
					'src'    => $videos . 'hero-1-adjustment.mp4',
					'poster' => $videos . 'hero-1-adjustment-poster.jpg',
					'alt'    => 'Chiropractor performing a spinal adjustment',
				),
				array(
					'type'   => 'video',
					'src'    => $videos . 'hero-4-explain.mp4',
					'poster' => $videos . 'hero-4-explain-poster.jpg',
					'alt'    => 'Clinician explaining spine anatomy on a model',
				),
			),
			'heading' => 'Chiropractors In Calgary Providing Unmatched Care',
			'mobile_order' => 1,
		),
		array(
			// MVA / WCB slide. Heading = the old slider's MVA slide, as plain text
			// (its two inline links to the MVA and WCB/WSIB service pages were
			// dropped); standard Locations / Our Team buttons like every slide.
			'media'   => array(
				array(
					'type' => 'photo',
					'src'  => $photos . 'hero-photo-5-mva.webp',
					'alt'  => 'Man sitting on the road holding his injured leg while a woman rests her head in her hand beside a stopped car',
					// The hero is ~2.8:1 on desktop but the photo is 3:2, so only
					// the middle ~54% of its height shows. His face is already cut
					// by the top of the photo, so anchor mid-way: car + woman on
					// the left, hands on his leg on the right, no half-face.
					'pos'  => '70% 45%',
				),
			),
			'heading' => 'Calgary Motor Vehicle Accident & Workplace Injury Rehabilitation | Expert Care',
			'mobile_order' => 2,
		),
		array(
			// "Get back to the things you love": ONE stitched clip (dogs / learning to ride a
			// bike / basketball, crossfaded, ~11.6s loop) — replaces the old joggers/hockey
			// photo pair. Built from three Adobe Stock clips; see tools/make-hero-getback.sh.
			'media'   => array(
				array(
					'type'   => 'video',
					'src'    => $videos . 'hero-5-get-back.mp4',
					'poster' => $videos . 'hero-5-get-back-poster.jpg',
					'alt'    => 'Two women running with their dogs, a father helping his daughter ride a bike, and a game of basketball',
				),
			),
			'heading' => 'Get Back to the Things You Love',
			'mobile'  => 'skip', // phones: not shown (see home-hero.js) - three clips in one is a lot of data.
		),
		array(
			'media' => array(
				array(
					'type' => 'photo',
					'src'  => $photos . 'hero-photo-3-couple-beach.jpg',
					'alt'  => 'Older couple walking together outdoors',
				),
				array(
					'type' => 'photo',
					'src'  => $photos . 'hero-photo-4-couple-piggyback.jpg',
					'alt'  => 'Couple laughing together outdoors',
				),
			),
			'heading' => 'Whole-Family Wellness Care, Close to Home',
			'mobile_order' => 4,
		),
		array(
			'media' => array(
				array(
					'type'   => 'video',
					'src'    => $videos . 'hero-3-mobilization.mp4',
					'poster' => $videos . 'hero-3-mobilization-poster.jpg',
					'alt'    => 'Clinician mobilizing a patient\'s shoulder',
				),
				array(
					'type'   => 'video',
					'src'    => $videos . 'hero-2-taping.mp4',
					'poster' => $videos . 'hero-2-taping-poster.jpg',
					'alt'    => 'Kinesio taping being applied during a treatment',
				),
			),
			'heading' => 'Hands-On Physiotherapy for Lasting Relief',
			'mobile_order' => 3, // phones: before the couples photos.
		),
	);

	$slots_html = '';
	$dots_html  = '';

	foreach ( $slots as $index => $slot ) {
		$media_html = '';

		foreach ( $slot['media'] as $media_index => $media ) {
			$is_active = 0 === $media_index;

			if ( 'video' === $media['type'] ) {
				// No `autoplay` — home-hero.js explicitly plays/pauses/resets
			// each video on swap so a hidden one never keeps advancing in
			// the background (see that file's header comment for the two
			// bugs that caused).
			// preload only the item actually on screen — both items in a video
			// slot used to carry preload="auto", so slot 0 (the first thing
			// visible on the homepage) fired off two video downloads on page
			// load (700KB-1.2MB apiece), fighting the LCP poster and critical
			// CSS/JS for bandwidth before either video was even visible.
			// home-hero.js idle-preloads the inactive item once the page
			// settles, well ahead of the 8s media swap.
			// Lazy by default: only the very first video (slot 0, item 0 - the LCP element) gets its
			// poster and preload straight away. Every other video has preload="none" and its poster in
			// data-poster; home-hero.js loads them shortly before they are needed, so a visitor doesn't
			// download ~5MB of hidden videos while the first slide is still painting.
			$is_first_video = ( 0 === $index && $is_active );
			$media_html    .= '<video class="owc-hero-media-item' . ( $is_active ? ' is-active' : '' ) . '" muted loop playsinline preload="' . ( $is_first_video ? 'auto' : 'none' ) . '" ' . ( $is_first_video ? 'poster="' . esc_url( $media['poster'] ) . '" fetchpriority="high"' : 'data-poster="' . esc_url( $media['poster'] ) . '"' ) . ' aria-label="' . esc_attr( $media['alt'] ) . '">'
				. '<source src="' . esc_url( $media['src'] ) . '" type="video/mp4">'
				. '</video>';
			} else {
				$media_html .= '<img class="owc-hero-media-item' . ( $is_active ? ' is-active' : '' ) . '" src="' . esc_url( $media['src'] ) . '" alt="' . esc_attr( $media['alt'] ) . '" loading="' . ( 0 === $index ? 'eager' : 'lazy' ) . '"' . ( 0 === $index ? ' fetchpriority="high"' : '' ) . ( ! empty( $media['pos'] ) ? ' style="object-position:' . esc_attr( $media['pos'] ) . '"' : '' ) . '>';
			}
		}

		$mobile_attr = ! empty( $slot['mobile'] ) ? ' data-mobile="' . esc_attr( $slot['mobile'] ) . '"' : '';
		if ( ! empty( $slot['mobile_order'] ) ) {
			$mobile_attr .= ' data-mobile-order="' . (int) $slot['mobile_order'] . '"';
		}

		$slots_html .= '<div class="owc-hero-slot' . ( 0 === $index ? ' is-active' : '' ) . '" data-slot="' . esc_attr( $index ) . '"' . $mobile_attr . '>'
			. '<div class="owc-hero-media">' . $media_html . '</div>'
			. '<div class="owc-hero-overlay"></div>'
			. '<div class="owc-hero-content">'
			. $trust_row
			. '<h2 class="owc-hero-heading">' . ( isset( $slot['heading_html'] ) ? $slot['heading_html'] : esc_html( $slot['heading'] ) ) . '</h2>'
			. $phone_row
			. ( isset( $slot['buttons'] ) ? $slot['buttons'] : $button_row )
			. '</div>'
			. '</div>';

		$dots_html .= '<button type="button" class="owc-hero-dot' . ( 0 === $index ? ' is-active' : '' ) . '" data-slot-target="' . esc_attr( $index ) . '" aria-label="Show slide ' . esc_attr( $index + 1 ) . '"></button>';
	}

	return '<div class="owc-hero" data-slot-interval="16000" data-media-interval="8000">'
		. $slots_html
		. '<div class="owc-hero-dots">' . $dots_html . '</div>'
		. '</div>';
}
add_shortcode( 'owc_home_hero', 'owc_home_hero_shortcode' );
