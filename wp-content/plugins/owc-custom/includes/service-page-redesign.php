<?php
defined( 'ABSPATH' ) || exit;

/**
 * Service pages (children of Services, page 12): one consistent layout, built at render
 * time from what each page already says. Nothing in the database is changed.
 *
 *   - "On this page" bar under the hero, from the page's own H2s + its Locations / FAQ /
 *     Help sections (labels are the existing heading text).
 *   - A "Ready to book?" bar after the intro (opens the clinic picker).
 *   - FAQs: the two uneven half-width columns of pasted, justified text become one column
 *     of questions with their answers underneath, always open. ALL-CAPS questions are set
 *     in sentence case.
 *   - One bottom band everywhere: "Need help choosing the right service?" with the
 *     reception photo, plus the gift card offer underneath (replaces the four different
 *     gift card / newsletter / call-centre bands).
 *   - Four link cards at the end: locations, all services, blog, contact.
 *   - Intro clean-up: pasted inline font sizes/families/justification removed; long short-item
 *     lists condensed into columns, with service names linked to their pages.
 *
 * Runs on `the_content` at priority 6, after services-grid.php and service-intro-layout.php
 * (priority 5), while the content is still Divi shortcodes. Styling: owc-child/service-pages.css.
 */

const OWC_SVC_PARENT_ID   = 12;
const OWC_SVC_RECEPTION   = 448; // uploads/2025/01/cta1.jpg (reception photo, replaced 2026-11-19)
const OWC_SVC_GIFT_CARD   = 453; // uploads/2025/01/cta6.jpg
const OWC_SVC_PHONE       = '403-555-0100';
const OWC_SVC_EMAIL       = 'support@example.org';
const OWC_SVC_BOOKING_URL = 'https://booking.example.org/';

function owc_svc_is_service_page() {
	if ( is_admin() || ! is_page() || isset( $_GET['et_fb'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return false;
	}
	return OWC_SVC_PARENT_ID === (int) wp_get_post_parent_id( get_queried_object_id() );
}

/* Rendered pieces are parked here and dropped in with [owc_svc_part] so wpautop never touches them. */
function owc_svc_part( $html = null, $key = null ) {
	static $parts = array();
	if ( null !== $html ) {
		$key           = 'p' . count( $parts );
		$parts[ $key ] = $html;
		return '[owc_svc_part key="' . $key . '"]';
	}
	return $parts[ $key ] ?? '';
}
add_shortcode(
	'owc_svc_part',
	function ( $atts ) {
		return owc_svc_part( null, $atts['key'] ?? '' );
	}
);

function owc_svc_slug( $text ) {
	return 'svc-' . substr( sanitize_title( $text ), 0, 48 );
}

/** Heading text → short nav label, using only the heading's own words. */
function owc_svc_label( $text ) {
	$t = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES ) ), " \xC2\xA0" );
	if ( preg_match( '/^(.{12,}?\?)/u', $t, $m ) ) {
		$t = $m[1];
	} else {
		$t = preg_split( '/\s+[–—|-]\s+|:\s/u', $t )[0];
	}
	$t = preg_replace( '/^(Calgary Area|Calgary)\s+/i', '', $t );
	$t = preg_replace( '/\s+(Near Calgary|in Calgary|Calgary)$/i', '', $t );
	return trim( $t );
}

/** ALL-CAPS question → sentence case, keeping acronyms and proper nouns. */
function owc_svc_sentence_case( $text ) {
	$plain = html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES );
	if ( ! preg_match( '/[A-Z]/', $plain ) || mb_strtoupper( $plain ) !== $plain ) {
		return $text;
	}
	$s       = mb_strtolower( trim( preg_replace( '/\s+/u', ' ', $plain ) ) );
	$s       = mb_strtoupper( mb_substr( $s, 0, 1 ) ) . mb_substr( $s, 1 );
	$keep    = array( 'TCM', 'MVA', 'WCB', 'WSIB', 'IV', 'MSK', 'ART', 'RMT', 'TMJ', 'CBT', 'IMS', 'ACL', 'PTSD', 'ADHD', 'AHS', 'DC', 'ND', 'RAPID' );
	$proper  = array( 'calgary' => 'Calgary', 'alberta' => 'Alberta', 'canada' => 'Canada', 'graston' => 'Graston', 'optimum' => 'Optimum', 'onsite' => 'Onsite', 'botox' => 'Botox' );
	$s       = preg_replace_callback(
		"/\b([a-z]+)\b/u",
		function ( $m ) use ( $keep, $proper ) {
			$w = $m[1];
			if ( in_array( strtoupper( $w ), $keep, true ) ) {
				return strtoupper( $w );
			}
			return $proper[ $w ] ?? $w;
		},
		$s
	);
	$s = preg_replace( "/\bi(\b|')/u", 'I$1', $s );
	$s = str_ireplace( 'optimum wellness centres', 'Optimum Wellness Centres', $s );
	return esc_html( $s );
}

/** Keep only simple, attribute-free markup (links keep href/target/rel). */
function owc_svc_clean_fragment( DOMNode $node ) {
	$allowed = array( 'p', 'ul', 'ol', 'li', 'strong', 'b', 'em', 'i', 'br', 'a' );
	$html    = '';
	foreach ( $node->childNodes as $child ) {
		if ( XML_TEXT_NODE === $child->nodeType ) {
			$html .= esc_html( $child->nodeValue );
		} elseif ( XML_ELEMENT_NODE === $child->nodeType ) {
			$tag   = strtolower( $child->nodeName );
			$inner = owc_svc_clean_fragment( $child );
			if ( 'i' === $tag && false !== strpos( (string) $child->getAttribute( 'class' ), 'fa-' ) ) {
				continue; // icon fonts
			}
			if ( ! in_array( $tag, $allowed, true ) ) {
				$html .= $inner;
				continue;
			}
			if ( 'br' === $tag ) {
				$html .= '<br>';
				continue;
			}
			$attrs = '';
			if ( 'a' === $tag ) {
				$attrs = ' href="' . esc_url( $child->getAttribute( 'href' ) ) . '"';
				if ( '_blank' === $child->getAttribute( 'target' ) ) {
					$attrs .= ' target="_blank" rel="noopener"';
				}
			}
			$html .= '<' . $tag . $attrs . '>' . $inner . '</' . $tag . '>';
		}
	}
	return $html;
}

/** Pull question/answer pairs out of the FAQ columns' text modules. */
function owc_svc_parse_faq( $section ) {
	if ( ! class_exists( 'DOMDocument' ) || ! preg_match( '#\[et_pb_row column_structure="1_2,1_2"[^\]]*\](.*?)\[/et_pb_row\]#s', $section, $row ) ) {
		return null;
	}
	preg_match_all( '#\[et_pb_text\b[^\]]*\](.*?)\[/et_pb_text\]#s', $row[1], $mods );
	$items = array();
	foreach ( $mods[1] as $chunk ) {
		$prev = libxml_use_internal_errors( true );
		$dom  = new DOMDocument();
		$dom->loadHTML( '<?xml encoding="UTF-8"><div id="r">' . $chunk . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );
		$xp = new DOMXPath( $dom );
		foreach ( $xp->query( '//h1|//h2|//h3|//h4|//h5|//h6|//p|//ul|//ol' ) as $n ) {
			// Only outermost blocks (a <p> inside an <li> belongs to that list).
			for ( $a = $n->parentNode; $a; $a = $a->parentNode ) {
				if ( $a instanceof DOMElement && 'r' === $a->getAttribute( 'id' ) ) {
					break;
				}
				if ( in_array( $a->nodeName, array( 'p', 'ul', 'ol', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ), true ) ) {
					continue 2;
				}
			}
			$text = trim( preg_replace( '/\s+/u', ' ', $n->textContent ), " \xC2\xA0" );
			if ( '' === $text ) {
				continue;
			}
			$is_q = preg_match( '/^h[1-6]$/', $n->nodeName )
				|| ( 'p' === $n->nodeName && $n->getElementsByTagName( 'strong' )->length && trim( $n->getElementsByTagName( 'strong' )->item( 0 )->textContent ) === $text && '?' === substr( $text, -1 ) );
			if ( $is_q ) {
				$items[] = array( 'q' => owc_svc_sentence_case( esc_html( $text ) ), 'a' => '' );
			} elseif ( $items ) {
				$frag  = owc_svc_clean_fragment( $n );
				$tag   = $n->nodeName;
				$items[ count( $items ) - 1 ]['a'] .= '<' . $tag . '>' . $frag . '</' . $tag . '>';
			}
		}
	}
	foreach ( $items as $it ) {
		if ( '' === trim( wp_strip_all_tags( $it['a'] ) ) ) {
			return null; // something unexpected: keep the original section
		}
	}
	return count( $items ) >= 2 ? $items : null;
}

function owc_svc_icon( $name ) {
	$p = array(
		'pin'      => '<path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.3"/>',
		'grid'     => '<rect x="4" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.5"/>',
		'book'     => '<path d="M5 4.5h9.5a3 3 0 0 1 3 3V20H8a3 3 0 0 1-3-3z"/><path d="M5 17a3 3 0 0 1 3-3h9.5"/>',
		'chat'     => '<path d="M4.5 6.5a2 2 0 0 1 2-2h11a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H10l-4 3.5v-3.5h0a2 2 0 0 1-1.5-2z"/>',
		'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'phone'    => '<path d="M6.6 10.8a15.2 15.2 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1z"/>',
		'mail'     => '<rect x="3.5" y="5.5" width="17" height="13" rx="2"/><path d="M4 7l8 6 8-6"/>',
	);
	return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ( $p[ $name ] ?? '' ) . '</svg>';
}

/** Default wording of the shared service-page sections. */
function owc_svc_text_defaults() {
	return array(
		'book_title'    => 'Ready to book?',
		'book_text'     => 'Choose your clinic to see today\'s hours and book online.',
		'book_btn'      => 'Book a visit',
		'help_title'    => 'Need Help Choosing the Right Service?',
		'help_text'     => 'A no-obligation conversation with one of our friendly support team members will help you determine the right service, before you book an appointment.',
		'help_btn1'     => 'Book Appointment',
		'help_btn2'     => 'Our Team',
		'gift_title'    => 'Buy A Gift Card Today!',
		'gift_text'     => 'Refer your friend or family to begin their Wellness Journey!',
		'gift_btn1'     => 'Call to buy',
		'gift_btn2'     => 'Email us',
		'next_title'    => 'Find what you need next',
		'card1_title'   => 'Find a clinic near you',
		'card1_text'    => 'Every location on one map, with hours and directions.',
		'card1_link'    => 'View the map',
		'card2_title'   => 'Explore all services',
		'card2_text'    => 'Chiropractic, physiotherapy, massage therapy and more.',
		'card2_link'    => 'See all services',
		'card3_title'   => 'Read our health blog',
		'card3_prefix'  => 'Latest: ',
		'card3_text'    => 'Articles on recovery, treatment and staying well.',
		'card3_link'    => 'Read the blog',
		'card4_title'   => 'Contact us',
		'card4_text'    => 'Questions about care, coverage or booking? Get in touch.',
		'card4_link'    => 'Get in touch',
		'cov_title'     => 'Coverage & Direct Billing',
		'cov_text'      => 'Most extended health plans cover part or all of the cost of physiotherapy, chiropractic, massage therapy, psychological support and our other services, and we can direct bill most insurers.',
		'cov_note'      => 'Coverage and direct billing depend on your plan and may not apply to every service. Please check your benefits with your provider; our clinic team is happy to help.',
		'cov_link'      => 'Yes, we direct bill. Learn more',
		'nav_label'     => 'On this page',
		'nav_help'      => 'Need help choosing?',
		// Heading levels (SEO), editable in the same Divi Library item.
		'book_tag'      => 'h3',
		'help_tag'      => 'h2',
		'gift_tag'      => 'h3',
		'next_tag'      => 'h2',
		'cov_tag'       => 'h2',
	);
}

/** Heading level for a shared section: h2, h3 or h4 only. */
function owc_svc_tag( $key ) {
	$tag = strtolower( owc_svc_t( $key ) );
	return in_array( $tag, array( 'h2', 'h3', 'h4' ), true ) ? $tag : ( owc_svc_text_defaults()[ $key ] ?? 'h2' );
}

/**
 * Wording for the shared sections: defaults above, overridden by the Divi Library
 * item "Service pages: shared sections" (an [owc_svc_settings] module), so it is
 * edited once in Divi for all service pages.
 */
function owc_svc_t( $key ) {
	if ( isset( $GLOBALS['owc_svc_preview'][ $key ] ) && '' !== $GLOBALS['owc_svc_preview'][ $key ] ) {
		return $GLOBALS['owc_svc_preview'][ $key ]; // Divi builder preview of unsaved edits.
	}
	static $t = null;
	if ( null === $t ) {
		$t      = owc_svc_text_defaults();
		$layout = get_page_by_path( 'owc-service-page-sections', OBJECT, 'et_pb_layout' );
		if ( $layout && 'publish' === $layout->post_status && preg_match( '/\[owc_svc_settings\b([^\]]*)\]/', $layout->post_content, $m ) ) {
			foreach ( (array) shortcode_parse_atts( $m[1] ) as $k => $v ) {
				if ( isset( $t[ $k ] ) && is_string( $v ) && '' !== $v ) {
					$t[ $k ] = str_replace( array( '%22', '%91', '%93', '&#91;', '&#93;' ), array( '"', '[', ']', '[', ']' ), $v );
				}
			}
		}
	}
	return $t[ $key ] ?? '';
}

function owc_svc_html_booking_bar() {
	return '<aside class="owc-svc-bookbar" aria-label="Book an appointment"><div class="owc-svc-wrap owc-svc-bookbar__inner">'
		. '<div><' . owc_svc_tag( 'book_tag' ) . ' class="owc-svc-bookbar__title">' . esc_html( owc_svc_t( 'book_title' ) ) . '</' . owc_svc_tag( 'book_tag' ) . '><p class="owc-svc-bookbar__text">' . esc_html( owc_svc_t( 'book_text' ) ) . '</p></div>'
		. '<div class="owc-svc-bookbar__actions">'
		. '<a class="owc-btn" href="' . esc_url( OWC_SVC_BOOKING_URL ) . '" data-owc-book-open>' . esc_html( owc_svc_t( 'book_btn' ) ) . '</a>'
		. '<a class="owc-btn owc-btn--ghost" href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', OWC_SVC_PHONE ) ) . '">' . owc_svc_icon( 'phone' ) . esc_html( OWC_SVC_PHONE ) . '</a>'
		. '</div></div></aside>';
}

function owc_svc_html_faq( $title, $items ) {
	$out = '<section class="owc-svc-faq" id="svc-faqs"><div class="owc-svc-wrap owc-svc-narrow"><h2 class="owc-svc-faq__title">' . esc_html( $title ) . '</h2><div class="owc-svc-faq__list">';
	foreach ( $items as $it ) {
		$out .= '<div class="owc-svc-faq__item"><h3 class="owc-svc-faq__q">' . $it['q'] . '</h3><div class="owc-svc-faq__a">' . $it['a'] . '</div></div>';
	}
	return $out . '</div></div></section>';
}

/** "Coverage & Direct Billing", shown under the Locations list on every service page. */
function owc_svc_html_coverage( $o = array() ) {
	// Per-page wording ($o: title, text, note, link) overrides the shared wording, e.g. Custom
	// Orthotics, which can't be direct billed.
	$w = static fn( $k ) => isset( $o[ $k ] ) && '' !== trim( $o[ $k ] ) ? $o[ $k ] : owc_svc_t( 'cov_' . $k );
	$tag = owc_svc_tag( 'cov_tag' );
	return '<div class="owc-svc-coverage">'
		. '<' . $tag . ' class="owc-svc-coverage__title">' . esc_html( $w( 'title' ) ) . '</' . $tag . '>'
		. '<p class="owc-svc-coverage__text">' . esc_html( $w( 'text' ) ) . '</p>'
		. '<p class="owc-svc-coverage__note">' . esc_html( $w( 'note' ) ) . '</p>'
		. '<p class="owc-svc-coverage__more"><a class="owc-svc-coverage__link" href="' . esc_url( get_permalink( 389 ) ) . '">' . esc_html( $w( 'link' ) ) . ' <span aria-hidden="true">&rarr;</span></a></p>'
		. '</div>';
}

function owc_svc_html_band() {
	$tel  = 'tel:' . preg_replace( '/[^0-9+]/', '', OWC_SVC_PHONE );
	$img  = wp_get_attachment_image( OWC_SVC_RECEPTION, 'large', false, array( 'class' => 'owc-svc-band__img', 'loading' => 'lazy', 'sizes' => '(min-width: 981px) 540px, 100vw', 'alt' => 'Optimum Wellness Centres front desk' ) );
	$gift = wp_get_attachment_image( OWC_SVC_GIFT_CARD, 'medium_large', false, array( 'class' => 'owc-svc-gift__img', 'loading' => 'lazy', 'sizes' => '220px', 'alt' => 'Optimum Wellness Centres gift card' ) );
	return '<section class="owc-svc-help" id="svc-help"><div class="owc-svc-wrap">'
		. '<div class="owc-svc-band">'
		. '<div class="owc-svc-band__card owc-dark">'
		. '<' . owc_svc_tag( 'help_tag' ) . ' class="owc-svc-band__title">' . esc_html( owc_svc_t( 'help_title' ) ) . '</' . owc_svc_tag( 'help_tag' ) . '>'
		. '<p>' . esc_html( owc_svc_t( 'help_text' ) ) . '</p>'
		. '<ul class="owc-svc-band__contact" role="list">'
		. '<li>' . owc_svc_icon( 'phone' ) . '<a href="' . esc_attr( $tel ) . '">' . esc_html( OWC_SVC_PHONE ) . '</a></li>'
		. '<li>' . owc_svc_icon( 'mail' ) . '<a href="mailto:' . esc_attr( OWC_SVC_EMAIL ) . '">' . esc_html( OWC_SVC_EMAIL ) . '</a></li>'
		. '</ul>'
		. '<div class="owc-svc-band__actions"><a class="owc-btn owc-btn--light" href="' . esc_url( OWC_SVC_BOOKING_URL ) . '" data-owc-book-open>' . esc_html( owc_svc_t( 'help_btn1' ) ) . '</a><a class="owc-btn owc-btn--outline-light" href="' . esc_url( home_url( '/our-team/' ) ) . '">' . esc_html( owc_svc_t( 'help_btn2' ) ) . '</a></div>'
		. '</div>'
		. '<div class="owc-svc-band__photo">' . $img . '</div>'
		. '</div>'
		. '<div class="owc-svc-gift">'
		. '<div class="owc-svc-gift__media">' . $gift . '</div>'
		. '<div class="owc-svc-gift__body"><' . owc_svc_tag( 'gift_tag' ) . ' class="owc-svc-gift__title">' . esc_html( owc_svc_t( 'gift_title' ) ) . '</' . owc_svc_tag( 'gift_tag' ) . '><p>' . esc_html( owc_svc_t( 'gift_text' ) ) . '</p></div>'
		. '<div class="owc-svc-gift__actions"><a class="owc-btn owc-btn--sm" href="' . esc_attr( $tel ) . '">' . owc_svc_icon( 'phone' ) . esc_html( owc_svc_t( 'gift_btn1' ) ) . '</a><a class="owc-btn owc-btn--ghost owc-btn--sm" href="mailto:' . esc_attr( OWC_SVC_EMAIL ) . '?subject=' . rawurlencode( 'Gift card' ) . '">' . esc_html( owc_svc_t( 'gift_btn2' ) ) . '</a></div>'
		. '</div>'
		. '</div></section>';
}

function owc_svc_html_cards() {
	$theme  = get_stylesheet_directory_uri() . '/images/';
	$latest = get_posts( array( 'numberposts' => 1, 'post_status' => 'publish', 'post_type' => 'post' ) );
	$blog_img  = $latest ? get_the_post_thumbnail_url( $latest[0], 'medium_large' ) : '';
	$blog_text = $latest ? owc_svc_t( 'card3_prefix' ) . wp_strip_all_tags( get_the_title( $latest[0] ) ) : owc_svc_t( 'card3_text' );
	$cards = array(
		array( owc_svc_t( 'card1_title' ), owc_svc_t( 'card1_text' ), home_url( '/locations/' ), owc_svc_t( 'card1_link' ), $theme . 'service-cards/map-preview.webp', 'Map of Optimum Wellness Centres clinics around Calgary', '50% 45%' ),
		array( owc_svc_t( 'card2_title' ), owc_svc_t( 'card2_text' ), home_url( '/services/' ), owc_svc_t( 'card2_link' ), wp_get_upload_dir()['baseurl'] . '/2025/01/services25.jpg', 'Chiropractic adjustment on a treatment table', '50% 50%' ), // same photo as the Chiropractic card on /services
		array( owc_svc_t( 'card3_title' ), $blog_text, home_url( '/blogs/' ), owc_svc_t( 'card3_link' ), $blog_img, 'Latest article from the Optimum Wellness Centres blog', '50% 50%' ),
		array( owc_svc_t( 'card4_title' ), owc_svc_t( 'card4_text' ), home_url( '/contact-us/' ), owc_svc_t( 'card4_link' ), $theme . 'service-cards/contact.webp', 'Patient calling Optimum Wellness Centres', '55% 30%' ),
	);
	$out = '<section class="owc-svc-next"><div class="owc-svc-wrap"><' . owc_svc_tag( 'next_tag' ) . ' class="owc-svc-next__title">' . esc_html( owc_svc_t( 'next_title' ) ) . '</' . owc_svc_tag( 'next_tag' ) . '><div class="owc-svc-next__grid">';
	foreach ( $cards as $c ) {
		$media = $c[4]
			? '<img data-owc-alt-brand src="' . esc_url( $c[4] ) . '" alt="' . esc_attr( $c[5] ) . '" loading="lazy" decoding="async" style="object-position:' . esc_attr( $c[6] ) . '">'
			: '';
		$out .= '<a class="owc-svc-next__card" href="' . esc_url( $c[2] ) . '">'
			. '<span class="owc-svc-next__media">' . $media . '</span>'
			. '<span class="owc-svc-next__body">'
			. '<h3 class="owc-svc-next__name">' . esc_html( $c[0] ) . '</h3>'
			. '<span class="owc-svc-next__text">' . esc_html( $c[1] ) . '</span>'
			. '<span class="owc-svc-next__go">' . esc_html( $c[3] ) . owc_svc_icon( 'arrow' ) . '</span>'
			. '</span></a>';
	}
	return $out . '</div></div></section>';
}

function owc_svc_html_nav( $items ) {
	$out = '<nav class="owc-svc-nav" aria-label="On this page"><div class="owc-svc-wrap owc-svc-nav__inner"><span class="owc-svc-nav__label">' . esc_html( owc_svc_t( 'nav_label' ) ) . '</span><ol class="owc-svc-nav__list" role="list">';
	foreach ( $items as $id => $label ) {
		$out .= '<li><a href="#' . esc_attr( $id ) . '">' . esc_html( $label ) . '</a></li>';
	}
	return $out . '</ol></div></nav>';
}

/** Intro text: strip pasted inline typography, add heading anchors, condense short lists. */
function owc_svc_tidy_intro( $section, &$nav, $current_url ) {
	// Inline typography pasted from other sites/editors.
	$section = preg_replace_callback(
		'#\sstyle="([^"]*)"#i',
		function ( $m ) {
			$keep = array();
			foreach ( explode( ';', $m[1] ) as $decl ) {
				$prop = strtolower( trim( strtok( $decl, ':' ) ) );
				if ( '' === $prop || preg_match( '/^(font-size|font-family|line-height|letter-spacing|font-variant|white-space|orphans|widows|word-spacing|text-indent|-webkit-text-stroke)/', $prop ) ) {
					continue;
				}
				if ( 'text-align' === $prop && false !== stripos( $decl, 'justify' ) ) {
					continue;
				}
				$keep[] = trim( $decl );
			}
			return $keep ? ' style="' . implode( '; ', $keep ) . '"' : '';
		},
		$section
	);

	// H2 anchors for the "On this page" bar. A heading before the first paragraph is the
	// page's title line, not a section, so it's left out.
	$first_p = strpos( $section, '<p' );
	$section = preg_replace_callback(
		'#<h2\b([^>]*)>(.*?)</h2>#s',
		function ( $m ) use ( &$nav, $first_p ) {
			$label = owc_svc_label( $m[2][0] );
			if ( false !== $first_p && $m[0][1] < $first_p ) {
				return $m[0][0];
			}
			$m = array( $m[0][0], $m[1][0], $m[2][0] );
			$len = mb_strlen( $label );
			if ( '' === $label || $len < 8 || $len > 90 || preg_match( '/\bid=/', $m[1] ) ) {
				return $m[0];
			}
			$id          = owc_svc_slug( $label );
			$nav[ $id ] = $label;
			return '<h2 id="' . esc_attr( $id ) . '"' . $m[1] . '>' . $m[2] . '</h2>';
		},
		$section,
		-1,
		$count,
		PREG_OFFSET_CAPTURE
	);

	// Lists of 5+ short items: condensed into columns; service names become links.
	$links = array(
		'motor-vehicle-accident-whiplash-treatment' => '/\b(whiplash|motor vehicle (?:accident|collision)s?|car accidents?)\b/i',
		'wcb-wsib'                                   => '/\b(work(?:place|-related| related)? injur(?:y|ies))\b/i',
		'scoliosis-treatment'                        => '/\b(scoliosis)\b/i',
		'pelvic-floor-therapy'                       => '/\b(pelvic floor)\b/i',
		'custom-orthotics'                           => '/\b(custom orthotics?)\b/i',
		'shockwave-therapy'                          => '/\b(shockwave therapy)\b/i',
		'laser-therapy'                              => '/\b(laser therapy)\b/i',
		'graston-therapy'                            => '/\b(Graston(?: technique| therapy)?)\b/i',
		'massage-therapy'                            => '/\b(massage therapy)\b/i',
		'acupuncture'                                => '/\b(acupuncture)\b/i',
		'kinesiology-calgary'                        => '/\b(kinesiology)\b/i',
		'stretch-therapy-calgary'                    => '/\b(assisted stretch(?:ing| therapy)?)\b/i',
	);
	$section = preg_replace_callback(
		'#<ul\b([^>]*)>(.*?)</ul>#s',
		function ( $m ) use ( $links, $current_url ) {
			preg_match_all( '#<li\b[^>]*>(.*?)</li>#s', $m[2], $lis );
			$n = count( $lis[1] );
			if ( $n < 5 ) {
				return $m[0];
			}
			$long = 0;
			foreach ( $lis[1] as $li ) {
				if ( mb_strlen( wp_strip_all_tags( $li ) ) > 70 ) {
					++$long;
				}
			}
			if ( $long > $n / 3 ) {
				return $m[0];
			}
			$body = preg_replace_callback(
				'#(<li\b[^>]*>)(.*?)(</li>)#s',
				function ( $li ) use ( $links, $current_url ) {
					if ( false !== stripos( $li[2], '<a ' ) ) {
						return $li[0];
					}
					foreach ( $links as $slug => $re ) {
						$url = home_url( '/services/' . $slug . '/' );
						if ( untrailingslashit( $url ) === untrailingslashit( $current_url ) ) {
							continue;
						}
						if ( preg_match( $re, wp_strip_all_tags( $li[2] ) ) && preg_match( $re, $li[2] ) ) {
							return $li[1] . preg_replace( $re, '<a href="' . esc_url( $url ) . '">$1</a>', $li[2], 1 ) . $li[3];
						}
					}
					return $li[0];
				},
				$m[2]
			);
			return '<ul class="owc-svc-condensed"' . $m[1] . '>' . $body . '</ul>';
		},
		$section
	);
	return $section;
}

/** Converted pages store the finished layout as Divi modules: no render-time rewrite. */
function owc_svc_is_baked( $page_id = 0 ) {
	return (bool) get_post_meta( $page_id ? $page_id : get_queried_object_id(), '_owc_svc_baked', true );
}

/**
 * A generated piece: at render time a parked HTML part; when converting a page
 * (owc_svc_bake()) a full-width Divi section holding the matching OWC module.
 */
function owc_svc_block( $kind, $html_cb, $module = '' ) {
	if ( ! empty( $GLOBALS['owc_svc_baking'] ) ) {
		$module = $module ? $module : '[owc_svc_' . $kind . ' _builder_version="4.27.7" _module_preset="default" global_colors_info="{}"][/owc_svc_' . $kind . ']';
		return "\n" . '[et_pb_section fb_built="1" fullwidth="on" module_class="owc-svc-holder owc-svc-holder--' . $kind . '" _builder_version="4.27.7" _module_preset="default" global_colors_info="{}"]' . $module . '[/et_pb_section]' . "\n";
	}
	return owc_svc_part( call_user_func( $html_cb ) );
}

function owc_svc_redesign( $content, $page_id = 0 ) {
	$baking = ! empty( $GLOBALS['owc_svc_baking'] );
	if ( ! $baking && ( ! owc_svc_is_service_page() || owc_svc_is_baked() ) ) {
		return $content;
	}
	if ( false === strpos( $content, '[et_pb_section' ) ) {
		return $content;
	}
	$page_id = $page_id ? $page_id : get_queried_object_id();
	$url     = get_permalink( $page_id );
	if ( ! preg_match_all( '#\[et_pb_section\b.*?\[/et_pb_section\]#s', $content, $all, PREG_OFFSET_CAPTURE ) ) {
		return $content;
	}
	$nav     = array();
	$replace = array(); // offset => array( length, new text )
	$band    = false;
	$faq_title = '';

	foreach ( $all[0] as $i => $hit ) {
		list( $sec, $off ) = $hit;
		$new = $sec;

		if ( 0 === $i ) {
			$new  = owc_svc_tidy_intro( $sec, $nav, $url );
			if ( 587 !== $page_id ) { // Optimum Onsite comes to the client's office: no clinic picker.
				$new .= owc_svc_block( 'bookbar', 'owc_svc_html_booking_bar' );
			}
		} elseif ( preg_match( '/Locations (?:Offering|That Offer)/i', $sec ) ) {
			// Apply the final colour scheme before Divi renders, rather than waiting
			// for modern.js to detect the old maroon background after window.load.
			$new = preg_replace_callback( '/^\[et_pb_section\b[^\]]*\]/', function ( $match ) {
				$opening = $match[0];
				if ( ! preg_match( '/\bmodule_id\s*=/', $opening ) ) {
					$opening = substr_replace( $opening, ' module_id="svc-locations"', -1, 0 );
				}
				if ( preg_match( '/\bmodule_class="([^"]*)"/', $opening ) ) {
					$opening = preg_replace_callback( '/\bmodule_class="([^"]*)"/', function ( $classes ) {
						$list = preg_split( '/\s+/', trim( $classes[1] ) );
						$list[] = 'owc-dark';
						return 'module_class="' . implode( ' ', array_unique( $list ) ) . '"';
					}, $opening, 1 );
				} else {
					$opening = substr_replace( $opening, ' module_class="owc-dark"', -1, 0 );
				}
				return $opening;
			}, $sec, 1 );
			if ( preg_match( '#Locations (?:Offering|That Offer)[^<]*#i', $sec, $lm ) ) {
				$nav['svc-locations'] = owc_svc_label( $lm[0] );
			}
		} elseif ( preg_match( '#<h[12][^>]*>(?:<[^>]+>)*([^<]*FAQs?[^<]*)#i', $sec, $fm ) && false !== strpos( $sec, 'column_structure="1_2,1_2"' ) && false === strpos( $sec, '[et_pb_image' ) && 587 !== $page_id ) {
			$items = owc_svc_parse_faq( $sec );
			if ( $items ) {
				$faq_title = trim( html_entity_decode( $fm[1] ) );
				$new       = $baking
					? owc_svc_block( 'faq', null, owc_svc_faq_shortcode( $faq_title, $items ) )
					: owc_svc_part( owc_svc_html_faq( $faq_title, $items ) );
				$nav['svc-faqs'] = owc_svc_label( $faq_title );
			}
		} elseif ( false !== strpos( $sec, '[et_pb_image' ) && preg_match( '/Gift Card|Stay in Touch|Need Help Choosing|Need more Information/i', $sec ) && false !== strpos( $sec, 'column_structure="1_2,1_2"' ) ) {
			$new  = $band ? '' : owc_svc_block( 'help', 'owc_svc_html_band' );
			$band = true;
		}
		if ( $new !== $sec ) {
			$replace[ $off ] = array( strlen( $sec ), $new );
		}
	}
	krsort( $replace );
	foreach ( $replace as $off => $r ) {
		$content = substr_replace( $content, $r[1], $off, $r[0] );
	}
	$nav['svc-help'] = owc_svc_t( 'nav_help' );
	if ( ! $band ) {
		// Every service page gets the band. When appended like this it used to follow a stray <br>.
		$content .= owc_svc_block( 'help', 'owc_svc_html_band', $baking ? '[owc_svc_help gap_before="on" _builder_version="4.27.7" _module_preset="default" global_colors_info="{}"][/owc_svc_help]' : '' );
	}
	$gaps     = $baking ? (array) ( $GLOBALS['owc_svc_nav_gaps'] ?? array() ) : array();
	$nav_sc   = '[owc_svc_nav' . ( isset( $gaps[0] ) ? ' gap_before="' . $gaps[0] . '"' : '' ) . ( isset( $gaps[1] ) ? ' gap_after="' . $gaps[1] . '"' : '' ) . ' _builder_version="4.27.7" _module_preset="default" global_colors_info="{}"][/owc_svc_nav]';
	$content  = ( $baking ? owc_svc_block( 'nav', null, $nav_sc ) : owc_svc_part( owc_svc_html_nav( $nav ) ) ) . $content;
	$content .= owc_svc_block( 'cards', 'owc_svc_html_cards' );
	return $content;
}
add_filter( 'the_content', 'owc_svc_redesign', 6 );

function owc_svc_body_class( $classes ) {
	if ( owc_svc_is_service_page() ) {
		$classes[] = 'owc-svc-page';
	}
	return $classes;
}
add_filter( 'body_class', 'owc_svc_body_class' );
