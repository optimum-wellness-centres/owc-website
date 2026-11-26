<?php
/**
 * About Us sections as Divi modules (markup = the old [owc_about_page]).
 * The hero and closing CTA use the shared editorial modules (owc_ed_hero, owc_ed_cta).
 */

defined( 'ABSPATH' ) || exit;

/** An About photo: an uploaded image wins; otherwise the theme slot / fallback as before. */
function owc_spec_about_img( $v, $eager ) {
	$alt = $v->raw( 'alt' );
	$url = $v->raw( 'image' );
	if ( '' === $url ) {
		return owc_about_img( $v->raw( 'slot' ), $v->raw( 'fallback' ), $alt, '', $eager );
	}
	return '<img class="" src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" '
		. ( $eager ? 'fetchpriority="high"' : 'loading="lazy"' ) . ' decoding="async">';
}

function owc_spec_about_photo_fields() {
	return array(
		'image'    => owc_f( 'image', 'Photo', array( 'description' => 'Leave empty to keep the current photo.' ) ),
		'alt'      => owc_f( 'text', 'Photo description (alt text)' ),
		'slot'     => owc_f( 'config', 'Theme photo slot', array( 'description' => 'Advanced: theme image slot used when no photo is uploaded.' ) ),
		'fallback' => owc_f( 'config', 'Fallback photo', array( 'description' => 'Advanced: used when the slot has no file.' ) ),
	);
}

add_filter(
	'owc_divi_specs',
	static function ( $s ) {
		$s['owc_ab_feature'] = array(
			'name'   => 'OWC About: Feature photo',
			'fields' => owc_spec_about_photo_fields(),
			'render' => static function ( $v ) {
				return "\n\t<figure class=\"owc-about-feature\">\n\t\t" . owc_spec_about_img( $v, true ) . "\t</figure>\n";
			},
		);

		$s['owc_ab_pillars'] = array(
			'name'        => 'OWC About: Mission / vision / values',
			'child'       => 'owc_ab_pillar',
			'child_label' => 'Pillar',
			'fields'      => array( 'kicker' => owc_f( 'text', 'Section heading (H2)' ) ),
			'render'      => static function ( $v, $items ) {
				$out = "\n\t<section class=\"owc-about-pillars\">\n\t\t<div class=\"owc-about-container\">\n\t\t\t<h2 class=\"owc-about-kicker\">" . $v->t( 'kicker' ) . "</h2>\n";
				foreach ( $items as $i => $it ) {
					$out .= "\n\t\t\t<article class=\"owc-about-pillar\">\n\t\t\t\t<p class=\"owc-about-num\">" . sprintf( '%02d', $i + 1 ) . "</p>\n\t\t\t\t<h3>" . $it->t( 'heading' ) . "</h3>\n\t\t\t\t" . $it->content() . "\n\t\t\t</article>\n";
				}
				return $out . "\t\t</div>\n\t</section>\n";
			},
		);
		$s['owc_ab_pillar'] = array(
			'is_child'  => true,
			'name'      => 'Pillar',
			'title_var' => 'heading',
			'fields'    => array(
				'heading' => owc_f( 'text', 'Heading (H3)' ),
				'content' => owc_f( 'rich', 'Text' ),
			),
		);

		$s['owc_ab_strip'] = array(
			'name'        => 'OWC About: Photo strip',
			'child'       => 'owc_ab_strip_photo',
			'child_label' => 'Photo',
			'fields'      => array(),
			'render'      => static function ( $v, $items ) {
				$li = '';
				foreach ( $items as $it ) {
					$li .= '<li>' . owc_spec_about_img( $it, false ) . '</li>';
				}
				return "\n\t<ul class=\"owc-about-strip\">{$li}</ul>\n";
			},
		);
		$s['owc_ab_strip_photo'] = array(
			'is_child'  => true,
			'name'      => 'Photo',
			'title_var' => 'alt',
			'fields'    => owc_spec_about_photo_fields(),
		);

		$s['owc_ab_partner'] = array(
			'name'        => 'OWC About: Preferred Partner Program',
			'child'       => 'owc_ab_partner_link',
			'child_label' => 'Link',
			'fields'      => array(
				'eyebrow'     => owc_f( 'text', 'Eyebrow' ),
				'heading'     => owc_f( 'text', 'Heading (H2)' ),
				'copy'        => owc_f( 'textarea', 'Text' ),
				'logos_title' => owc_f( 'text', 'Partner logos heading', array( 'description' => 'Logos come from Slide Anything > "Partners".' ) ),
			),
			'render'      => static function ( $v, $items ) {
				$links = array();
				foreach ( $items as $it ) {
					$links[] = '<a href="' . esc_url( $it->raw( 'url' ) ) . '">' . $it->t( 'label' ) . ( $it->on( 'arrow' ) ? ' <span class="owc-about-arrow" aria-hidden="true">&rarr;</span>' : '' ) . '</a>';
				}
				$logos = owc_about_partner_logos();
				$out   = "\n\t<section class=\"owc-about-partner\">\n\t\t<div class=\"owc-about-container\">\n"
					. "\t\t\t<p class=\"owc-about-eyebrow\">" . $v->t( 'eyebrow' ) . "</p>\n"
					. "\t\t\t<h2 class=\"owc-about-heading\">" . $v->t( 'heading' ) . "</h2>\n"
					. "\t\t\t<p class=\"owc-about-partner-copy\">" . $v->t( 'copy' ) . "</p>\n"
					. "\t\t\t<p class=\"owc-about-partner-links\">\n\t\t\t\t" . implode( "\n\t\t\t\t", $links ) . "\n\t\t\t</p>\n";
				if ( $logos ) {
					$out .= "\t\t\t\t<h3 class=\"owc-about-logos-title\">" . $v->t( 'logos_title' ) . "</h3>\n\t\t\t\t<ul class=\"owc-about-logos\">{$logos}</ul>\n";
				}
				return $out . "\t\t</div>\n\t</section>\n";
			},
		);
		$s['owc_ab_partner_link'] = array(
			'is_child'  => true,
			'name'      => 'Link',
			'title_var' => 'label',
			'fields'    => array(
				'label' => owc_f( 'text', 'Link text' ),
				'url'   => owc_f( 'url', 'Link URL' ),
				'arrow' => owc_f( 'yesno', 'Show arrow', array( 'default' => 'on' ) ),
			),
		);

		$s['owc_ab_testimonials'] = array(
			'name'   => 'OWC About: Testimonials',
			'fields' => array(
				'eyebrow' => owc_f( 'text', 'Eyebrow' ),
				'heading' => owc_f( 'text', 'Heading (H2)', array( 'description' => 'The quotes come from Slide Anything > "Testimonials".' ) ),
			),
			'render' => static function ( $v ) {
				$q = '';
				foreach ( owc_about_testimonials() as $t ) {
					$q .= '<figure class="owc-about-quote"><blockquote><p>' . esc_html( $t['quote'] ) . '</p></blockquote>'
						. ( $t['name'] ? '<figcaption>' . esc_html( $t['name'] ) . '</figcaption>' : '' ) . '</figure>';
				}
				if ( '' === $q ) {
					return '';
				}
				return "\n\t\t<section class=\"owc-about-testimonials\">\n\t\t\t<div class=\"owc-about-container\">\n"
					. "\t\t\t\t<p class=\"owc-about-eyebrow\">" . $v->t( 'eyebrow' ) . "</p>\n"
					. "\t\t\t\t<h2 class=\"owc-about-heading\">" . $v->t( 'heading' ) . "</h2>\n"
					. "\t\t\t\t<div class=\"owc-about-quotes\">{$q}</div>\n\t\t\t</div>\n\t\t</section>\n";
			},
		);
		return $s;
	}
);
