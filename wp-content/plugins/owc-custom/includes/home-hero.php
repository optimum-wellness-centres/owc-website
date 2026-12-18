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
function owc_home_hero_shortcode( $o = array() ) {
	return owc_home_hero_html( $o );
}

/** Hero data: defaults below; the Divi module passes edited values in $o. */
function owc_home_hero_html( $o = array() ) {
	$videos = get_stylesheet_directory_uri() . '/videos/';
	$photos = get_stylesheet_directory_uri() . '/images/hero/';

	$o = array_merge(
		array(
			'eyebrow'    => 'Optimum Wellness Centres',
			'btn1_label' => 'Book an appointment',
			'btn1_url'   => 'https://booking.example.org/',
			'btn2_label' => 'Find a clinic',
			'btn2_url'   => '/locations/',
			// Layout: '' / 'split' = text panel left, media right (default);
			// 'wide' = media full-bleed behind the text (suits the 16:9 footage).
			'layout'        => 'split',
			// Wide layout only: slide 1's headline ends in a rotating word
			// ("Personalized treatment for [back pain]"); hero_text replaces
			// slide 1's text. Other slides keep their own copy.
			'rotate_prefix' => '',
			'rotate_words'  => array(),
			'hero_text'     => '',
			// Top-left line: '' = the eyebrow text; 'rating' = the combined
			// Google rating (same figures as the homepage panels); 'none' = nothing.
			'top_line'      => '',
			// Heading level of slides 2+ (slide 1 is always the page H1).
			'slide_tag'     => 'h2',
		),
		array_filter( (array) $o, static fn( $x ) => '' !== $x && array() !== $x )
	);
	$wide      = 'wide' === $o['layout'];
	$slide_tag = in_array( $o['slide_tag'], array( 'h2', 'h3', 'h4' ), true ) ? $o['slide_tag'] : 'h2';
	$rotate = $wide && ! empty( $o['rotate_words'] );

	// Wide layout with rotating words: slide 1's headline becomes
	// "<prefix> <rotating word>"; the other slides keep their own copy.
	$rotate_heading = '';
	if ( $rotate ) {
		$words = array_values( array_filter( array_map( 'trim', (array) $o['rotate_words'] ) ) );
		$sizer = '';
		foreach ( $words as $w ) {
			$sizer = mb_strlen( $w ) > mb_strlen( $sizer ) ? $w : $sizer;
		}
		$list = '';
		foreach ( $words as $i => $w ) {
			$list .= '<span class="owc-hero-rot-word' . ( 0 === $i ? ' is-active' : '' ) . '">' . esc_html( $w ) . '</span>';
		}
		$rotate_heading = '<span class="owc-hero-rot-prefix">' . wp_kses_post( $o['rotate_prefix'] ) . '</span> '
			. '<span class="owc-hero-rot" data-owc-hero-words aria-hidden="true">'
			. '<span class="owc-hero-rot-sizer">' . esc_html( $sizer ) . '</span>' . $list . '</span>'
			// Screen readers and search engines get the whole list once, not a moving word.
			. '<span class="screen-reader-text">' . esc_html( implode( ', ', $words ) ) . '</span>';
	}
	$button_row = '<div class="owc-hero-buttons">'
		. '<a href="' . esc_url( $o['btn1_url'] ) . '" class="owc-hero-button owc-hero-button--primary" data-owc-book-open aria-haspopup="dialog">' . wp_kses_post( $o['btn1_label'] ) . '</a>'
		. '<a href="' . esc_url( $o['btn2_url'] ) . '" class="owc-hero-button owc-hero-button--secondary">' . wp_kses_post( $o['btn2_label'] ) . '<svg class="owc-hero-link-arrow" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M6 18 18 6M7 6h11v11" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></a>'
		. '</div>';


	$slots = owc_home_hero_default_slots( $videos, $photos );
	if ( ! empty( $o['slots'] ) ) {
		$slots = $o['slots'];
	}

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
			// LCP: the very first frame is a real <img> under the video (the video has no
			// poster), so Chrome measures it at the full hero size. With a poster, Chrome
			// measured it a fraction of a pixel smaller than a video frame, so a later,
			// hidden video's first frame "won" LCP seconds later.
			if ( $is_first_video ) {
				$media_html .= owc_home_hero_lcp_img( $media['poster'] );
			}
			$media_html    .= '<video class="owc-hero-media-item' . ( $is_active ? ' is-active' : '' ) . '" muted loop playsinline preload="' . ( $is_first_video ? 'auto' : 'none' ) . '" ' . ( $is_first_video ? 'data-lcp-poster="1"' : 'data-poster="' . esc_url( $media['poster'] ) . '"' ) . ' aria-label="' . esc_attr( $media['alt'] ) . '">'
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
			. '<div class="owc-hero-content"><div class="owc-hero-inner">'
			. ( ( $rotate && 0 === $index )
				? '<h1 class="owc-hero-heading owc-hero-heading--rotate">' . $rotate_heading . '</h1>'
					. '<p class="owc-hero-description">' . nl2br( esc_html( '' !== $o['hero_text'] ? $o['hero_text'] : $slot['description'] ) ) . '</p>'
				: '<' . ( 0 === $index ? 'h1' : $slide_tag ) . ' class="owc-hero-heading' . ( 0 === $index ? '' : ' owc-hp-h2' ) . '">' . ( isset( $slot['heading_html'] ) ? wp_kses_post( $slot['heading_html'] ) : esc_html( $slot['heading'] ) ) . '</' . ( 0 === $index ? 'h1' : $slide_tag ) . '>'
					. '<p class="owc-hero-description">' . nl2br( esc_html( $slot['description'] ) ) . '</p>' )
			. ( isset( $slot['buttons'] ) ? $slot['buttons'] : $button_row )
			. '</div></div>'
			. '</div>';

		$dots_html .= '<button type="button" class="owc-hero-dot' . ( 0 === $index ? ' is-active' : '' ) . '" data-slot-target="' . esc_attr( $index ) . '" aria-label="Show slide ' . esc_attr( $index + 1 ) . '"></button>';
	}

	return '<div class="owc-hero' . ( $wide ? ' owc-hero--wide' : '' ) . '" data-slot-interval="16000" data-media-interval="8000">'
		// Homepage brand label.
		. owc_home_hero_top_line( $o )
		. $slots_html
		. '<div class="owc-hero-dots">' . $dots_html . '</div>'
		// Prev/next arrows (inline SVG chevrons - a text arrow can render as an emoji on phones).
		. '<button type="button" class="owc-hero-arrow owc-hero-arrow--prev" data-hero-step="-1" aria-label="Previous slide"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M15 4 7 12l8 8" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg></button>'
		. '<button type="button" class="owc-hero-arrow owc-hero-arrow--next" data-hero-step="1" aria-label="Next slide"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m9 4 8 8-8 8" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg></button>'
		. '</div>';
}
add_shortcode( 'owc_home_hero', 'owc_home_hero_shortcode' );

/** The small line in the hero's top-left corner: eyebrow text, or the Google rating. */
function owc_home_hero_top_line( $o ) {
	if ( 'none' === trim( (string) $o['top_line'] ) ) {
		return '';
	}
	if ( 'rating' === trim( (string) $o['top_line'] ) && function_exists( 'owc_google_rating_text' ) ) {
		$t = owc_google_rating_text();
		return '<p class="owc-hero-location owc-hero-location--rating">'
			. '<span class="owc-hero-rating" role="img" aria-label="' . esc_attr( sprintf( 'Rated %s out of 5 from %s patient reviews', $t['rating'], $t['count'] ) ) . '">'
			. '<span class="owc-hero-rating-score" aria-hidden="true">' . esc_html( $t['rating'] ) . '</span>'
			. '<span class="owc-hero-rating-stars" aria-hidden="true">&#9733;&#9733;&#9733;&#9733;&#9733;</span>'
			. '<span class="owc-hero-rating-count" aria-hidden="true">' . esc_html( $t['count'] ) . ' patient reviews</span>'
			. '</span></p>';
	}
	return '<p class="owc-hero-location"><strong class="owc-hero-eyebrow">' . wp_kses_post( $o['eyebrow'] ) . '</strong></p>';
}

/** The default hero slides (media, heading, description, phone order). */
function owc_home_hero_default_slots( $videos = null, $photos = null ) {
	$videos = $videos ? $videos : get_stylesheet_directory_uri() . '/videos/';
	$photos = $photos ? $photos : get_stylesheet_directory_uri() . '/images/hero/';
	return array(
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
			'heading' => 'Personalized care. For life in motion.',
			'description' => "Chiropractic, physiotherapy and massage. Care for your spine, joints and everyday movement.",
			'heading_html' => 'Personalized care.<br>For life in motion.',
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
			'heading' => 'Support after an accident or workplace injury.',
			'description' => "MVA/WCB approved. Same-day appointments available.",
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
			'heading' => 'Get back to the things you love.',
			'description' => "Chiropractors, physiotherapists and massage therapists supporting injury recovery.",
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
			'heading' => 'Care for every stage of life.',
			'description' => "Personalized chiropractic and wellness care for changing mobility and joint concerns.",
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
			'heading' => 'Physiotherapy to help you move forward.',
			'description' => "Physiotherapists supporting injury rehabilitation, strength and mobility.",
			'mobile_order' => 3, // phones: before the couples photos.
		),
	);
}

/**
 * The first slide's still frame (LCP image). If WebP copies exist next to the
 * poster (<name>-1280.webp / <name>-1920.webp), serve them responsively: phones
 * get the 1280px one (~24KB instead of the ~80KB JPEG).
 */
function owc_home_hero_lcp_img( $poster_url ) {
	$attrs = ' alt="" aria-hidden="true" fetchpriority="high" decoding="async">';
	$base  = get_stylesheet_directory_uri() . '/';
	$path  = strtok( $poster_url, '?' );
	if ( 0 === strpos( $path, $base ) ) {
		$rel     = substr( $path, strlen( $base ) );
		$dir     = get_stylesheet_directory() . '/';
		$stem    = preg_replace( '/\.(jpe?g|png|webp)$/i', '', $rel );
		$sources = array();
		foreach ( array( 1280, 1920 ) as $w ) {
			$file = $stem . '-' . $w . '.webp';
			if ( is_file( $dir . $file ) ) {
				$sources[ $w ] = $base . $file . '?v=' . filemtime( $dir . $file );
			}
		}
		if ( isset( $sources[1920] ) ) {
			$srcset = array();
			foreach ( $sources as $w => $u ) {
				$srcset[] = esc_url( $u ) . ' ' . $w . 'w';
			}
			return '<img class="owc-hero-lcp" src="' . esc_url( $sources[1920] ) . '" srcset="' . implode( ', ', $srcset ) . '" sizes="(max-width: 767px) 640px, 100vw"' . $attrs;
		}
	}
	return '<img class="owc-hero-lcp" src="' . esc_url( $poster_url ) . '"' . $attrs;
}
