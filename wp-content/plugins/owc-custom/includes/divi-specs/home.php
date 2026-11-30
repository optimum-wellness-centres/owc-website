<?php
/**
 * Homepage (page 9) as Divi modules. Reproduces the page owc_homepage_refresh()
 * used to assemble at render time (homepage.php), with every word in fields.
 * Automatic pieces stay automatic: Google rating, review widget (Trustindex
 * shortcode), latest blog posts, clinic map, contact form.
 */

defined( 'ABSPATH' ) || exit;

/** One "item" child type shared by the homepage sections; "Type" says what it is. */
function owc_spec_hp_item_kinds() {
	return array(
		'care'      => 'Intro: service link',
		'highlight' => 'Intro: highlight',
		'stat'      => 'Intro: stat',
		'step'      => 'Intro: first-visit step',
		'dirlink'   => 'Services directory link',
		'option'    => 'Injuries: option card',
		'question'  => 'FAQ question',
	);
}

function owc_spec_hp_items( $items, $kind ) {
	return array_values( array_filter( $items, static fn( $it ) => $kind === $it->raw( 'kind' ) ) );
}

/**
 * Theme-relative media paths (videos/…, images/…) become full URLs, stamped with
 * the file's modified time (?v=) so a replaced photo/video isn't served stale
 * from Cloudflare's cache (it keeps static files for hours).
 */
function owc_spec_hp_media_url( $src ) {
	if ( preg_match( '#^(https?:)?//#', $src ) ) {
		return $src;
	}
	$rel  = ltrim( $src, '/' );
	$file = get_stylesheet_directory() . '/' . $rel;
	return get_stylesheet_directory_uri() . '/' . $rel . ( is_file( $file ) ? '?v=' . filemtime( $file ) : '' );
}

add_filter(
	'owc_divi_specs',
	static function ( $s ) {
		/* ---- Hero carousel ---- */
		$s['owc_hp_hero'] = array(
			'name'        => 'OWC Home: Hero carousel',
			'child'       => 'owc_hp_slide',
			'child_label' => 'Slide',
			'fields'      => array(
				'eyebrow'    => owc_f( 'text', 'Eyebrow' ),
				'btn1_label' => owc_f( 'text', 'Main button text' ),
				'btn1_url'   => owc_f( 'url', 'Main button URL', array( 'description' => 'Opens the clinic picker; this URL is the fallback.' ) ),
				'btn2_label' => owc_f( 'text', 'Second button text' ),
				'btn2_url'   => owc_f( 'url', 'Second button URL' ),
				'layout'        => owc_f( 'config', 'Layout', array( 'description' => '"wide" = video/photo across the full width behind the text. Blank = text panel left, media right.' ) ),
				'rotate_prefix' => owc_f( 'text', 'Wide: headline start', array( 'description' => 'E.g. "Personalized treatment for". Used with the rotating words below.' ) ),
				'rotate_words'  => owc_f( 'textarea', 'Wide: rotating words', array( 'description' => 'Comma-separated. When filled (and Layout is "wide"), slide 1\'s headline becomes the headline start + a rotating word. Other slides keep their own headings.' ) ),
				'hero_text'     => owc_f( 'textarea', 'Wide: slide 1 text under the headline' ),
				'top_line'      => owc_f( 'config', 'Top line', array( 'description' => '"rating" = show the Google rating (4.9 ★★★★★ 4,000+ patient reviews) instead of the eyebrow text; "none" = show nothing.' ) ),
			),
			'render'      => static function ( $v, $items ) {
				$slots = array();
				foreach ( $items as $it ) {
					$media = json_decode( $it->raw( 'media' ), true );
					foreach ( (array) $media as $i => $m ) {
						foreach ( array( 'src', 'poster' ) as $key ) {
							if ( ! empty( $m[ $key ] ) ) {
								$media[ $i ][ $key ] = owc_spec_hp_media_url( $m[ $key ] );
							}
						}
					}
					$heading = $it->raw( 'heading' );
					$slot    = array(
						'media'       => (array) $media,
						'heading'     => wp_specialchars_decode( $heading, ENT_QUOTES ),
						'description' => wp_specialchars_decode( $it->raw( 'description' ), ENT_QUOTES ),
					);
					if ( false !== strpos( $heading, '<' ) ) {
						$slot['heading_html'] = $heading;
					}
					if ( '' !== $it->raw( 'mobile' ) ) {
						$slot['mobile'] = $it->raw( 'mobile' );
					}
					if ( '' !== $it->raw( 'mobile_order' ) ) {
						$slot['mobile_order'] = (int) $it->raw( 'mobile_order' );
					}
					$slots[] = $slot;
				}
				return owc_home_hero_html(
					array(
						'eyebrow'    => $v->raw( 'eyebrow' ),
						'btn1_label' => $v->raw( 'btn1_label' ),
						'btn1_url'   => $v->raw( 'btn1_url' ),
						'btn2_label' => $v->raw( 'btn2_label' ),
						'btn2_url'   => $v->raw( 'btn2_url' ),
						'layout'        => trim( $v->raw( 'layout' ) ),
						'rotate_prefix' => $v->raw( 'rotate_prefix' ),
						'rotate_words'  => array_filter( array_map( static fn( $w ) => trim( wp_specialchars_decode( $w, ENT_QUOTES ) ), explode( ',', $v->raw( 'rotate_words' ) ) ) ),
						'hero_text'     => wp_specialchars_decode( $v->raw( 'hero_text' ), ENT_QUOTES ),
						'top_line'      => trim( $v->raw( 'top_line' ) ),
						'slots'      => $slots,
					)
				);
			},
		);
		$s['owc_hp_slide'] = array(
			'is_child'  => true,
			'name'      => 'Slide',
			'title_var' => 'heading',
			'fields'    => array(
				'heading'      => owc_f( 'text', 'Heading', array( 'description' => '<br> allowed. The first slide is the page H1.' ) ),
				'description'  => owc_f( 'textarea', 'Text' ),
				'media'        => owc_f( 'config', 'Media (advanced)', array( 'type' => 'textarea', 'description' => 'JSON list of videos/photos (type, src, poster, alt, pos). Paths are relative to the child theme.' ) ),
				'mobile'       => owc_f( 'config', 'Phones', array( 'description' => '"skip" hides this slide on phones.' ) ),
				'mobile_order' => owc_f( 'config', 'Order on phones' ),
			),
		);

		/* ---- Intro + first visit ---- */
		$s['owc_hp_intro'] = array(
			'name'        => 'OWC Home: Intro + first visit',
			'child'       => 'owc_hp_item',
			'child_label' => 'Item',
			'fields'      => array(
				'heading'       => owc_f( 'text', 'Heading', array( 'description' => '<br> allowed.' ) ),
				'explore_label' => owc_f( 'text', '"Explore all services" link' ),
				'welcome'       => owc_f( 'textarea', 'Welcome text' ),
				'browse_label'  => owc_f( 'text', '"All services" link' ),
				'trust_title'   => owc_f( 'text', 'Highlights heading' ),
				'fv_eyebrow'    => owc_f( 'text', 'First visit: eyebrow' ),
				'fv_title'      => owc_f( 'text', 'First visit: heading', array( 'description' => '<br> allowed.' ) ),
				'fv_lede'       => owc_f( 'textarea', 'First visit: text' ),
				'fv_prepare'    => owc_f( 'text', 'First visit: link text' ),
				'follow_text'   => owc_f( 'textarea', 'Closing text' ),
				'follow_link'   => owc_f( 'text', 'Closing link text' ),
			),
			'render'      => static function ( $v, $items ) {
				$o = array();
				foreach ( array( 'heading', 'explore_label', 'welcome', 'browse_label', 'trust_title', 'fv_eyebrow', 'fv_title', 'fv_lede', 'fv_prepare', 'follow_text', 'follow_link' ) as $k ) {
					$o[ $k ] = $v->raw( $k );
				}
				foreach ( owc_spec_hp_items( $items, 'care' ) as $it ) {
					$o['care'][] = array( $it->raw( 'url' ), wp_specialchars_decode( $it->raw( 'title' ), ENT_QUOTES ), wp_specialchars_decode( $it->raw( 'text' ), ENT_QUOTES ) );
				}
				foreach ( owc_spec_hp_items( $items, 'highlight' ) as $it ) {
					$o['highlights'][] = $it->raw( 'title' );
				}
				foreach ( owc_spec_hp_items( $items, 'stat' ) as $it ) {
					$o['stats'][] = array( $it->raw( 'title' ), $it->raw( 'text' ) );
				}
				foreach ( owc_spec_hp_items( $items, 'step' ) as $it ) {
					$o['fv_steps'][] = array( $it->raw( 'title' ), $it->raw( 'text' ) );
				}
				return '<div class="owc-hp-container">' . owc_home_intro_shortcode( $o ) . '</div>';
			},
		);
		$s['owc_hp_item'] = array(
			'is_child'       => true,
			'name'           => 'Item',
			'title_var'      => 'title',
			'title_fallback' => 'kind',
			'fields'         => array(
				'kind'    => owc_f(
					'text',
					'Type',
					array(
						'type'    => 'select',
						'options' => owc_spec_hp_item_kinds(),
						'default' => 'care',
					)
				),
				'group'   => owc_f( 'text', 'Directory group', array( 'description' => 'Services directory links only (e.g. CLINICAL SERVICES).' ) ),
				'title'   => owc_f( 'text', 'Title / label / question', array( 'description' => 'Stats: the label (e.g. Clinics).' ) ),
				'text'    => owc_f( 'textarea', 'Text', array( 'description' => 'Service link subtitle, stat figure, step or option text.' ) ),
				'content' => owc_f( 'rich', 'FAQ answer' ),
				'url'     => owc_f( 'url', 'Link URL' ),
			),
		);

		/* ---- Reviews ---- */
		$s['owc_hp_reviews'] = array(
			'name'   => 'OWC Home: Reviews',
			'fields' => array(
				'title'      => owc_f( 'text', 'Heading (H2)' ),
				'subtitle'   => owc_f( 'text', 'Subheading' ),
				'link_label' => owc_f( 'text', 'Link text' ),
				'link_url'   => owc_f( 'url', 'Link URL' ),
				'widget'     => owc_f( 'config', 'Review widget shortcode', array( 'description' => 'The Trustindex Google reviews widget.' ) ),
			),
			'render' => static function ( $v ) {
				$rating = str_replace( ' Google reviews', ' patient reviews', owc_google_rating_shortcode() );
				return "\n\t\t<section class=\"owc-hp-reviews owc-hp-band\" aria-labelledby=\"owc-hp-reviews-title\">\n\t\t\t<div class=\"owc-hp-container\">\n\t\t\t\t<header class=\"owc-hp-section-head\">\n"
					. "\t\t\t\t\t<div class=\"owc-hp-review-title\"><h2 id=\"owc-hp-reviews-title\">" . $v->t( 'title' ) . '</h2><p>' . $v->t( 'subtitle' ) . "</p></div>\n"
					. "\t\t\t\t\t<div class=\"owc-hp-review-summary\">\n\t\t\t\t\t\t{$rating}\t\t\t\t\t\t<a class=\"owc-hp-link\" href=\"" . esc_url( $v->raw( 'link_url' ) ) . '" target="_blank" rel="noopener">' . $v->t( 'link_label' ) . " <span aria-hidden=\"true\">&rarr;</span></a>\n"
					. "\t\t\t\t\t</div>\n\t\t\t\t</header>\n"
					. "\t\t\t\t<div class=\"owc-hp-review-widget\"><div class=\"et_pb_code_inner\">" . do_shortcode( $v->raw( 'widget' ) ) . "</div></div>\n"
					. "\t\t\t</div>\n\t\t</section>\n";
			},
		);

		/* ---- Services directory ---- */
		$s['owc_hp_directory'] = array(
			'name'        => 'OWC Home: Services directory',
			'child'       => 'owc_hp_item',
			'child_label' => 'Directory link',
			'fields'      => array(
				'title'    => owc_f( 'text', 'Heading (H2)' ),
				'photo_id' => owc_f( 'config', 'Photo (media library ID)' ),
			),
			'render'      => static function ( $v, $items ) {
				$groups = array();
				foreach ( owc_spec_hp_items( $items, 'dirlink' ) as $it ) {
					$groups[ $it->raw( 'group' ) ][] = $it;
				}
				$photo = '';
				$id    = (int) $v->raw( 'photo_id' );
				if ( $id && ( $src = wp_get_attachment_image_src( $id, 'full' ) ) ) {
					$small = wp_get_attachment_image_src( $id, 'et-pb-image--responsive--phone' );
					$srcset = esc_url( $src[0] ) . ' ' . (int) $src[1] . 'w' . ( $small && $small[0] !== $src[0] ? ', ' . esc_url( $small[0] ) . ' ' . (int) $small[1] . 'w' : '' );
					$photo  = '<div class="owc-directory-photo"><img loading="lazy" decoding="async" width="' . (int) $src[1] . '" height="' . (int) $src[2] . '" src="' . esc_url( $src[0] ) . '" alt="" srcset="' . $srcset . '" sizes="(min-width: 0px) and (max-width: 480px) 480px, (min-width: 481px) ' . (int) $src[1] . 'px, 100vw" class="wp-image-' . $id . '"></div>';
				}
				$g_html = '';
				$i      = 0;
				foreach ( $groups as $label => $links ) {
					$li = '';
					foreach ( $links as $l ) {
						$li .= '<li><a href="' . esc_url( $l->raw( 'url' ) ) . '">' . $l->t( 'title' ) . '</a></li>';
					}
					$g_html .= "\n\t\t\t\t\t\t\t<section class=\"owc-directory-group\" aria-labelledby=\"owc-directory-label-{$i}\">\n"
						. "\t\t\t\t\t\t\t<h3 id=\"owc-directory-label-{$i}\">" . esc_html( $label ) . "</h3>\n"
						. "\t\t\t\t\t\t\t<ul class=\"owc-directory-links\">{$li}</ul>\n\t\t\t\t\t\t</section>\n\t\t\t\t\t";
					++$i;
				}
				return "\n\t\t<section class=\"et_pb_section owc-home-directory-modern owc-directory-ready owc-staging-reference\" aria-labelledby=\"owc-hp-directory-title\">\n"
					. "\t\t\t<div class=\"owc-directory-shell\">\n\t\t\t\t<header class=\"owc-directory-intro\">\n"
					. "\t\t\t\t\t<h2 id=\"owc-hp-directory-title\" class=\"owc-directory-title\">" . $v->t( 'title' ) . "</h2>\n"
					. "\t\t\t\t\t<div class=\"et_pb_module et_pb_divider owc-directory-accent\"><div class=\"et_pb_divider_internal\"></div></div>\n"
					. "\t\t\t\t\t{$photo}\t\t\t\t</header>\n\t\t\t\t<div class=\"owc-directory-groups\">\n\t\t\t\t\t{$g_html}\t\t\t\t</div>\n\t\t\t</div>\n\t\t</section>\n";
			},
		);

		/* ---- Injuries band ---- */
		$s['owc_hp_injuries'] = array(
			'name'        => 'OWC Home: Accident & workplace injuries',
			'child'       => 'owc_hp_item',
			'child_label' => 'Option card',
			'fields'      => array(
				'heading'   => owc_f( 'text', 'Heading (H2)', array( 'description' => '<br> allowed.' ) ),
				'text'      => owc_f( 'textarea', 'Text' ),
				'btn_label' => owc_f( 'text', 'Button text' ),
				'btn_url'   => owc_f( 'url', 'Button URL', array( 'description' => 'Opens the clinic picker; this URL is the fallback.' ) ),
			),
			'render'      => static function ( $v, $items ) {
				$opts = '';
				foreach ( owc_spec_hp_items( $items, 'option' ) as $it ) {
					$opts .= "\n\t\t\t\t\t<a href=\"" . esc_url( $it->raw( 'url' ) ) . '"><strong>' . $it->t( 'title' ) . '</strong><span>' . $it->t( 'text' ) . '</span><span class="owc-hp-option-arrow" aria-hidden="true">&rarr;</span></a>';
				}
				return "\n\t\t<section class=\"owc-hp-injuries owc-hp-band\" aria-labelledby=\"owc-hp-injuries-title\">\n\t\t\t<div class=\"owc-hp-container owc-hp-injuries-grid\">\n\t\t\t\t<div>\n"
					. "\t\t\t\t\t<h2 id=\"owc-hp-injuries-title\">" . $v->t( 'heading' ) . "</h2>\n"
					. "\t\t\t\t\t<p>" . $v->t( 'text' ) . "</p>\n"
					. "\t\t\t\t\t<a class=\"owc-btn\" data-owc-book-open aria-haspopup=\"dialog\" href=\"" . esc_url( $v->raw( 'btn_url' ) ) . '">' . $v->t( 'btn_label' ) . "</a>\n"
					. "\t\t\t\t</div>\n\t\t\t\t<div class=\"owc-hp-injury-options\">{$opts}\n\t\t\t\t</div>\n\t\t\t</div>\n\t\t</section>\n";
			},
		);

		/* ---- Latest blog posts ---- */
		$s['owc_hp_journal'] = array(
			'name'   => 'OWC Home: Latest articles',
			'fields' => array(
				'heading'   => owc_f( 'text', 'Heading (H2)', array( 'description' => 'The three newest blog posts are shown automatically.' ) ),
				'all_label' => owc_f( 'text', '"All articles" link' ),
			),
			'render' => static function ( $v ) {
				return "\n\t\t<div class=\"owc-hp-journal owc-hp-container owc-hp-space\">" . owc_home_blog_shortcode( array_filter( array( 'heading' => $v->raw( 'heading' ), 'all_label' => $v->raw( 'all_label' ) ), 'strlen' ) ) . "</div>\n";
			},
		);

		/* ---- FAQ + clinic map ---- */
		$s['owc_hp_faq'] = array(
			'name'        => 'OWC Home: Before you come in (FAQ + map)',
			'child'       => 'owc_hp_item',
			'child_label' => 'Question',
			'fields'      => array(
				'heading'        => owc_f( 'text', 'Heading (H2)', array( 'description' => '<br> allowed.' ) ),
				'text'           => owc_f( 'textarea', 'Text' ),
				'link_label'     => owc_f( 'text', 'FAQ link text' ),
				'link_url'       => owc_f( 'url', 'FAQ link URL' ),
				'map_link_label' => owc_f( 'text', 'Map link text' ),
				'map_link_url'   => owc_f( 'url', 'Map link URL' ),
			),
			'render'      => static function ( $v, $items ) {
				$q = '';
				foreach ( owc_spec_hp_items( $items, 'question' ) as $it ) {
					$q .= "\n\t\t\t\t\t\t\t\t\t<details><summary>" . $it->t( 'title' ) . '<span aria-hidden="true">+</span></summary><div class="owc-hp-answer">' . $it->content() . "</div></details>\n\t\t\t\t\t\t\t";
				}
				return "\n\t\t<section class=\"owc-hp-faq owc-hp-container owc-hp-space\" aria-labelledby=\"owc-hp-faq-title\">\n"
					. "\t\t\t<div class=\"owc-hp-faq-intro\"><h2 id=\"owc-hp-faq-title\">" . $v->t( 'heading' ) . '</h2><p>' . $v->t( 'text' ) . '</p><a class="owc-hp-link" href="' . esc_url( $v->raw( 'link_url' ) ) . '">' . $v->t( 'link_label' ) . ' <span aria-hidden="true">&rarr;</span></a>'
					. '<div class="owc-hp-map-panel"><div id="owc-locations-map" class="owc-hp-clinic-map" data-compact="true" role="region" aria-label="Map of Optimum clinic locations"></div><a class="owc-hp-link" href="' . esc_url( $v->raw( 'map_link_url' ) ) . '">' . $v->t( 'map_link_label' ) . " <span aria-hidden=\"true\">&rarr;</span></a></div></div>\n"
					. "\t\t\t<div class=\"owc-hp-questions\">{$q}\t\t\t</div>\n\t\t</section>\n";
			},
		);

		/* ---- Booking + contact form ---- */
		$s['owc_hp_contact'] = array(
			'name'        => 'OWC Home: Starting point (booking + form)',
			'child'       => 'owc_cf_row',
			'child_label' => 'Booking option, contact detail or social link',
			'fields'      => array_merge(
				array(
					'heading' => owc_f( 'text', 'Heading (H2)', array( 'description' => '<br> allowed.' ) ),
					'text'    => owc_f( 'textarea', 'Text' ),
				),
				owc_spec_cform_fields()
			),
			'render'      => static function ( $v, $items ) {
				$book = '';
				$rest = array();
				foreach ( $items as $it ) {
					if ( 'booking' === $it->raw( 'kind' ) ) {
						$book .= "\n<li><a href=\"" . esc_url( $it->raw( 'url' ) ) . '" target="_blank" rel="noopener"><span class="owc-contact-action-kind">' . $it->t( 'icon' ) . '</span><span class="owc-contact-action-label">' . $it->t( 'label' ) . '</span><span class="owc-contact-action-go" aria-hidden="true">&rarr;</span></a></li>';
					} else {
						$rest[] = $it;
					}
				}
				return "\n\t\t<section class=\"owc-hp-contact owc-hp-band\" aria-labelledby=\"owc-hp-contact-title\">\n\t\t\t<div class=\"owc-hp-container\">\n"
					. "\t\t\t\t<div class=\"owc-hp-section-head\"><div><h2 id=\"owc-hp-contact-title\">" . $v->t( 'heading' ) . '</h2><p>' . $v->t( 'text' ) . '</p></div><ul class="owc-contact-actions owc-hp-booking-options" aria-label="Book an appointment online">' . $book . "\n</ul></div>\n"
					. "\t\t\t\t" . owc_contact_form_details_html( false, owc_spec_cform_overrides( $v, $rest ) ) . "\t\t\t</div>\n\t\t</section>\n";
			},
		);
		return $s;
	}
);

/** Booking options reuse the contact row item: add the type. */
add_filter(
	'owc_divi_specs',
	static function ( $s ) {
		if ( isset( $s['owc_cf_row']['fields']['kind']['options'] ) ) {
			$s['owc_cf_row']['fields']['kind']['options']['booking'] = 'Booking option (label = link text, icon = small label)';
		}
		return $s;
	},
	20
);
