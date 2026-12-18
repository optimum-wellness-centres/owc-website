<?php
/**
 * Service pages (children of Services) as Divi modules.
 *
 * Until 2026-12 every service page was rebuilt at render time from its old
 * pasted layout (service-page-redesign.php, services-grid.php,
 * service-intro-layout.php), so what Divi showed was not what visitors saw.
 * `wp owc-divi convert-services` stores that finished layout instead: the page's
 * own text stays in ordinary Divi text modules, and the generated pieces become
 * these modules. Markup is produced by the same functions as before, so the
 * page CSS (owc-child/service-pages.css, services-grid.css) applies unchanged.
 *
 *   owc_svc_nav      "On this page" bar: built from the page's own headings
 *   owc_svc_bookbar  "Ready to book?" bar   } wording + heading levels: Divi Library
 *   owc_svc_help     help band + gift card  } "Service pages: shared sections"
 *   owc_svc_coverage Coverage & Direct Billing, under Locations (shared wording too)
 *   owc_svc_cards    "Find what you need next" cards
 *   owc_svc_faq      FAQ list (questions + answers editable here)
 *   owc_svc_grid     shared services photo grid (heading editable)
 */

defined( 'ABSPATH' ) || exit;

/** Undo Divi's attribute encoding (%22 = ", %91/%93 = [ ], %5c = \\). */
function owc_svc_dec( $v ) {
	return wp_specialchars_decode( str_replace( array( '%22', '%91', '%93', '%5c', '&#91;', '&#93;' ), array( '"', '[', ']', '\\', '[', ']' ), (string) $v ), ENT_QUOTES );
}

/** Divi shortcode for an FAQ list built from parsed question/answer pairs. */
function owc_svc_faq_shortcode( $title, $items ) {
	$kids = '';
	foreach ( $items as $it ) {
		$q     = html_entity_decode( wp_strip_all_tags( $it['q'] ), ENT_QUOTES, 'UTF-8' );
		$a     = trim( preg_replace( '/[ \t\r\n]+/', ' ', $it['a'] ), " \t\r\n" ); // not \s: keep non-breaking spaces
		$kids .= OWC_Divi_Shortcodes::sc( 'owc_svc_faq_item', array( 'question' => $q ), $a );
	}
	return OWC_Divi_Shortcodes::sc( 'owc_svc_faq', array( 'title' => $title ), $kids );
}

/**
 * "On this page" items, in page order, read from the stored (converted) content:
 * headings with an svc- anchor, the Locations section, the FAQ list, then the help band.
 */
function owc_svc_nav_items( $content ) {
	$found = array();
	if ( preg_match_all( '#<h2\b[^>]*\bid="(svc-[^"]+)"[^>]*>(.*?)</h2>#s', $content, $m, PREG_OFFSET_CAPTURE | PREG_SET_ORDER ) ) {
		foreach ( $m as $h ) {
			$label = owc_svc_label( $h[2][0] );
			if ( '' !== $label ) {
				$found[] = array( $h[0][1], $h[1][0], $label );
			}
		}
	}
	if ( preg_match( '#\[et_pb_section\b[^\]]*module_id="svc-locations"[^\]]*\](.*?)\[/et_pb_section\]#s', $content, $loc, PREG_OFFSET_CAPTURE )
		&& preg_match( '#Locations (?:Offering|That Offer)[^<]*#i', $loc[1][0], $lm ) ) {
		$found[] = array( $loc[0][1], 'svc-locations', owc_svc_label( $lm[0] ) );
	}
	if ( preg_match( '#\[owc_svc_faq\b([^\]]*)\]#', $content, $fq, PREG_OFFSET_CAPTURE ) ) {
		$atts  = shortcode_parse_atts( $fq[1][0] );
		$title = isset( $atts['title'] ) ? owc_svc_dec( $atts['title'] ) : '';
		if ( '' !== trim( $title ) ) {
			$found[] = array( $fq[0][1], 'svc-faqs', owc_svc_label( $title ) );
		}
	}
	usort( $found, static function ( $a, $b ) { return $a[0] <=> $b[0]; } );
	$nav = array();
	foreach ( $found as $f ) {
		$nav[ $f[1] ] = $f[2];
	}
	$nav['svc-help'] = owc_svc_t( 'nav_help' );
	return $nav;
}

add_filter(
	'owc_divi_specs',
	static function ( $s ) {
		if ( ! function_exists( 'owc_svc_html_booking_bar' ) ) {
			return $s;
		}
		$shared = 'Wording and heading level are shared by every service page: edit them once in Divi > Divi Library > "Service pages: shared sections".';

		$s['owc_svc_nav'] = array(
			'name'   => 'OWC Service page: "On this page" bar',
			'fields' => array(
				'note'       => owc_f( 'config', 'How it works', array( 'description' => 'Built automatically from this page\'s section headings, its Locations section and its FAQs.' ) ),
				'gap_before' => owc_f( 'yesno', 'Extra space above the bar', array( 'default' => 'on', 'toggle_slug' => 'style' ) ),
				'gap_after'  => owc_f( 'yesno', 'Extra space below the bar', array( 'default' => 'on', 'toggle_slug' => 'style' ) ),
			),
			'render' => static function ( $v ) {
				$id = get_the_ID() ? get_the_ID() : get_queried_object_id();
				// The empty paragraphs reproduce the spacing each page's bar has always had: it
				// used to be wrapped by wpautop, which left an empty <p> above it and, on some
				// pages, below it. Set per page when the page was converted.
				return ( $v->on( 'gap_before' ) ? '<p></p>' : '' )
					. owc_svc_html_nav( owc_svc_nav_items( (string) get_post_field( 'post_content', $id ) ) )
					. ( $v->on( 'gap_after' ) ? '<p></p>' : '' );
			},
		);
		$s['owc_svc_bookbar'] = array(
			'name'   => 'OWC Service page: "Ready to book?" bar',
			'fields' => array( 'note' => owc_f( 'config', 'Shared wording', array( 'description' => $shared ) ) ),
			'render' => static function () {
				return owc_svc_html_booking_bar();
			},
		);
		$s['owc_svc_help'] = array(
			'name'   => 'OWC Service page: Help band + gift card',
			'fields' => array(
				'note'       => owc_f( 'config', 'Shared wording', array( 'description' => $shared ) ),
				'gap_before' => owc_f( 'yesno', 'Extra line of space above', array( 'default' => 'off', 'toggle_slug' => 'style' ) ),
			),
			'render' => static function ( $v ) {
				// gap_before: a page whose band used to be appended after its last section got a
				// stray <br> from wpautop there; kept so the page looks exactly as before.
				return ( $v->on( 'gap_before', 'off' ) ? '<br>' : '' ) . owc_svc_html_band();
			},
		);
		$s['owc_svc_coverage'] = array(
			'name'      => 'OWC Service page: Coverage & Direct Billing',
			'fullwidth' => false,
			'fields'    => array(
				'note'      => owc_f( 'config', 'Shared wording', array( 'description' => $shared . ' Fill in the fields below only to use different wording on this page.' ) ),
				'title'     => owc_f( 'text', 'This page only: heading' ),
				'text'      => owc_f( 'textarea', 'This page only: text' ),
				'cov_note'  => owc_f( 'textarea', 'This page only: note' ),
				'link_text' => owc_f( 'text', 'This page only: link text' ),
			),
			'render'    => static function ( $v ) {
				$d = static fn( $k ) => wp_specialchars_decode( owc_svc_dec( $v->raw( $k ) ), ENT_QUOTES );
				return owc_svc_html_coverage( array( 'title' => $d( 'title' ), 'text' => $d( 'text' ), 'note' => $d( 'cov_note' ), 'link' => $d( 'link_text' ) ) );
			},
		);
		$s['owc_svc_cards'] = array(
			'name'   => 'OWC Service page: "Find what you need next" cards',
			'fields' => array( 'note' => owc_f( 'config', 'Shared wording', array( 'description' => $shared ) ) ),
			'render' => static function () {
				return owc_svc_html_cards();
			},
		);
		$s['owc_svc_faq'] = array(
			'name'        => 'OWC Service page: FAQs',
			'child'       => 'owc_svc_faq_item',
			'child_label' => 'Question',
			'fields'      => array(
				'title' => owc_f( 'text', 'Heading (H2)' ),
			),
			'render'      => static function ( $v, $items ) {
				$list = array();
				foreach ( $items as $it ) {
					$list[] = array(
						'q' => esc_html( owc_svc_dec( $it->raw( 'question' ) ) ),
						'a' => wp_kses_post( $it->content() ),
					);
				}
				return owc_svc_html_faq( owc_svc_dec( $v->raw( 'title' ) ), $list );
			},
		);
		$s['owc_svc_faq_item'] = array(
			'is_child'  => true,
			'name'      => 'Question',
			'plural'    => 'Questions',
			'title_var' => 'question',
			'fields'    => array(
				'question' => owc_f( 'text', 'Question (H3)' ),
				'content'  => owc_f( 'rich', 'Answer' ),
			),
		);
		$s['owc_svc_grid'] = array(
			'name'      => 'OWC Services photo grid',
			'fullwidth' => false,
			'fields'    => array(
				'heading' => owc_f( 'text', 'Heading', array( 'description' => 'The tiles themselves are shared by every page that shows this grid.' ) ),
			),
			'render'    => static function ( $v ) {
				return owc_services_grid_shortcode( array( 'heading' => owc_svc_dec( $v->raw( 'heading' ) ) ) );
			},
		);
		return $s;
	}
);
