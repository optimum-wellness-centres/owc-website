<?php
/**
 * Careers sections as Divi modules (markup = the old [owc_careers_page]).
 */

defined( 'ABSPATH' ) || exit;

function owc_spec_ids( $v, $key, $default ) {
	$ids = array_filter( array_map( 'intval', explode( ',', $v->raw( $key ) ) ) );
	return $ids ? array_values( $ids ) : $default;
}

function owc_spec_careers_arrow() {
	return '<span class="owc-careers-arrow" aria-hidden="true">&rarr;</span>';
}

add_filter(
	'owc_divi_specs',
	static function ( $s ) {
		$s['owc_cr_hero'] = array(
			'name'   => 'OWC Careers: Hero (photo collage)',
			'fields' => array(
				'eyebrow'     => owc_f( 'text', 'Eyebrow' ),
				'title'       => owc_f( 'text', 'Title (H1)' ),
				'title_em'    => owc_f( 'text', 'Title — emphasised ending' ),
				'lede'        => owc_f( 'textarea', 'Intro text' ),
				'btn1_label'  => owc_f( 'text', 'Main button text' ),
				'btn1_url'    => owc_f( 'url', 'Main button URL' ),
				'btn2_label'  => owc_f( 'text', 'Second button text' ),
				'btn2_url'    => owc_f( 'url', 'Second button URL' ),
				'gallery_ids' => owc_f( 'gallery', 'Collage photos' ),
			),
			'render' => static function ( $v ) {
				$em    = $v->t( 'title_em' );
				$inner = '<p class="owc-collage-eyebrow">' . $v->t( 'eyebrow' ) . '</p>'
					. '<h1 class="owc-collage-title">' . $v->t( 'title' ) . ( '' !== $em ? ' <span>' . $em . '</span>' : '' ) . '</h1>'
					. '<p class="owc-collage-lede">' . $v->t( 'lede' ) . '</p>'
					. '<p class="owc-collage-actions">'
					. '<a class="owc-careers-btn owc-careers-btn--solid" href="' . esc_url( $v->raw( 'btn1_url' ) ) . '">' . $v->t( 'btn1_label' ) . ' ' . owc_spec_careers_arrow() . '</a>'
					. '<a class="owc-careers-btn owc-careers-btn--ghost" href="' . esc_attr( $v->raw( 'btn2_url' ) ) . '">' . $v->t( 'btn2_label' ) . '</a>'
					. '</p>';
				return "\n\t" . owc_collage_hero_html(
					array(
						'photos' => owc_collage_attachment_photos( owc_spec_ids( $v, 'gallery_ids', OWC_CAREERS_GALLERY_IDS ) ),
						'row'    => 230,
						'pos'    => 'center 38%',
						'class'  => 'owc-careers-hero',
						'inner'  => $inner,
					)
				) . "\n";
			},
		);

		$s['owc_cr_stats'] = array(
			'name'        => 'OWC Careers: Stats row',
			'child'       => 'owc_cr_stat',
			'child_label' => 'Stat',
			'fields'      => array(),
			'render'      => static function ( $v, $items ) {
				$count = (int) ( wp_count_posts( 'owc_practitioner' )->publish ?? 0 );
				if ( ! $count ) {
					return '';
				}
				$out = "\n\t<section class=\"owc-careers-stats\">\n\t\t<div class=\"owc-careers-container\">\n";
				foreach ( $items as $it ) {
					$value = $it->on( 'auto', 'off' ) ? esc_html( floor( $count / 10 ) * 10 ) . '+' : $it->t( 'value' );
					$out  .= "\t\t\t<p><strong>{$value}</strong> " . $it->t( 'label' ) . "</p>\n";
				}
				return $out . "\t\t</div>\n\t</section>\n";
			},
		);
		$s['owc_cr_stat'] = array(
			'is_child'  => true,
			'name'      => 'Stat',
			'title_var' => 'label',
			'fields'    => array(
				'value' => owc_f( 'text', 'Figure', array( 'description' => 'Ignored when "Live practitioner count" is on.' ) ),
				'label' => owc_f( 'text', 'Label' ),
				'auto'  => owc_f( 'yesno', 'Live practitioner count', array( 'default' => 'off', 'description' => 'Shows the number of published practitioners, rounded down to 10s, e.g. 110+.' ) ),
			),
		);

		$s['owc_cr_who'] = array(
			'name'        => 'OWC Careers: Who we are',
			'child'       => 'owc_cr_para',
			'child_label' => 'Paragraph',
			'fields'      => array( 'eyebrow' => owc_f( 'text', 'Eyebrow' ) ),
			'render'      => static function ( $v, $items ) {
				$p = '';
				foreach ( $items as $it ) {
					$p .= "\t\t\t\t" . $it->content() . "\n";
				}
				return "\n\t<section class=\"owc-careers-who\">\n\t\t<div class=\"owc-careers-container\">\n"
					. "\t\t\t<p class=\"owc-careers-eyebrow\">" . $v->t( 'eyebrow' ) . "</p>\n"
					. "\t\t\t<div class=\"owc-careers-cols\">\n{$p}\t\t\t</div>\n\t\t</div>\n\t</section>\n";
			},
		);
		$s['owc_cr_para'] = array(
			'is_child' => true,
			'name'     => 'Paragraph',
			'fields'   => array( 'content' => owc_f( 'rich', 'Text' ) ),
		);

		$s['owc_cr_gallery'] = array(
			'name'   => 'OWC Careers: Event photo slideshow',
			'fields' => array( 'gallery_ids' => owc_f( 'gallery', 'Photos' ) ),
			'render' => static function ( $v ) {
				$slides = '';
				foreach ( owc_spec_ids( $v, 'gallery_ids', OWC_CAREERS_GALLERY_IDS ) as $gid ) {
					$rel = "/images/careers/event-{$gid}-1100.webp";
					$img = file_exists( get_stylesheet_directory() . $rel )
						? '<img src="' . esc_url( get_stylesheet_directory_uri() . $rel . '?ver=' . filemtime( get_stylesheet_directory() . $rel ) ) . '" alt="' . esc_attr( get_the_title( $gid ) ) . '" loading="lazy" decoding="async">'
						: wp_get_attachment_image( $gid, 'large', false, array( 'loading' => 'lazy', 'decoding' => 'async' ) );
					if ( $img ) {
						$slides .= '<li class="owc-careers-slide">' . $img . '</li>';
					}
				}
				if ( '' === $slides ) {
					return '';
				}
				return "\n\t<section class=\"owc-careers-gallery\" aria-label=\"Photos of our team at events\" data-owc-gallery>\n"
					. "\t\t<ul class=\"owc-careers-track\">{$slides}</ul>\n"
					. "\t\t<div class=\"owc-careers-gallery-nav\">\n"
					. "\t\t\t<button type=\"button\" class=\"owc-careers-gallery-btn\" data-dir=\"-1\" aria-label=\"Previous photo\">&larr;</button>\n"
					. "\t\t\t<button type=\"button\" class=\"owc-careers-gallery-btn\" data-dir=\"1\" aria-label=\"Next photo\">&rarr;</button>\n"
					. "\t\t</div>\n\t</section>\n";
			},
		);

		$s['owc_cr_why'] = array(
			'name'        => 'OWC Careers: Why join us',
			'child'       => 'owc_cr_reason',
			'child_label' => 'Reason',
			'fields'      => array( 'eyebrow' => owc_f( 'text', 'Eyebrow' ) ),
			'render'      => static function ( $v, $items ) {
				$li = '';
				foreach ( $items as $i => $it ) {
					$li .= "\t\t\t\t<li>\n\t\t\t\t\t<span class=\"owc-careers-num\">" . sprintf( '%02d', $i + 1 ) . "</span>\n\t\t\t\t\t<div>\n"
						. "\t\t\t\t\t\t<h2>" . $it->t( 'heading' ) . "</h2>\n"
						. "\t\t\t\t\t\t<p>" . $it->t( 'text' ) . "</p>\n"
						. "\t\t\t\t\t\t<a class=\"owc-careers-link\" href=\"" . esc_url( $it->raw( 'url' ) ) . '">' . $it->t( 'link_label' ) . ' ' . owc_spec_careers_arrow() . "</a>\n"
						. "\t\t\t\t\t</div>\n\t\t\t\t</li>\n";
				}
				return "\n\t<section class=\"owc-careers-why\">\n\t\t<div class=\"owc-careers-container\">\n"
					. "\t\t\t<p class=\"owc-careers-eyebrow\">" . $v->t( 'eyebrow' ) . "</p>\n"
					. "\t\t\t<ol class=\"owc-careers-reasons\">\n{$li}\t\t\t</ol>\n\t\t</div>\n\t</section>\n";
			},
		);
		$s['owc_cr_reason'] = array(
			'is_child'  => true,
			'name'      => 'Reason',
			'title_var' => 'heading',
			'fields'    => array(
				'heading'    => owc_f( 'text', 'Heading (H2)' ),
				'text'       => owc_f( 'textarea', 'Text' ),
				'link_label' => owc_f( 'text', 'Link text' ),
				'url'        => owc_f( 'url', 'Link URL' ),
			),
		);

		$s['owc_cr_grow'] = array(
			'name'   => 'OWC Careers: Students & new grads (+ contact form)',
			'fields' => array(
				'eyebrow'      => owc_f( 'text', 'Eyebrow' ),
				'heading'      => owc_f( 'text', 'Heading (H2)' ),
				'copy'         => owc_f( 'textarea', 'Text' ),
				'photo'        => owc_f( 'config', 'Photo file', array( 'description' => 'File in the child theme images/careers/ folder.' ) ),
				'photo_alt'    => owc_f( 'text', 'Photo description (alt text)' ),
				'card_heading' => owc_f( 'text', 'Form heading (H3)', array( 'description' => 'The form fields are fixed; messages go to the careers inbox.' ) ),
			),
			'render' => static function ( $v ) {
				return "\n\t<section class=\"owc-careers-grow\" id=\"contact\">\n\t\t<div class=\"owc-careers-container owc-careers-grow-grid\">\n\t\t\t<div>\n"
					. "\t\t\t\t<p class=\"owc-careers-eyebrow owc-careers-eyebrow--light\">" . $v->t( 'eyebrow' ) . "</p>\n"
					. "\t\t\t\t<h2 class=\"owc-careers-heading owc-careers-heading--light\">" . $v->t( 'heading' ) . "</h2>\n"
					. "\t\t\t\t<p>" . $v->t( 'copy' ) . "</p>\n\t\t\t</div>\n"
					. "\t\t\t<div class=\"owc-careers-grow-side\">\n\t\t\t\t" . owc_careers_theme_img( $v->raw( 'photo', 'preceptor.webp' ), $v->raw( 'photo_alt' ), 'owc-careers-photo' )
					. "\t\t\t\t<div class=\"owc-careers-card\">\n\t\t\t\t\t<h3>" . $v->t( 'card_heading' ) . "</h3>\n\t\t\t\t\t" . owc_careers_form_html()
					. "\t\t\t\t</div>\n\t\t\t</div>\n\t\t</div>\n\t</section>\n";
			},
		);

		$s['owc_cr_people'] = array(
			'name'        => 'OWC Careers: Our people',
			'child'       => 'owc_cr_person',
			'child_label' => 'Person',
			'fields'      => array( 'eyebrow' => owc_f( 'text', 'Eyebrow' ) ),
			'render'      => static function ( $v, $items ) {
				$f = '';
				foreach ( $items as $it ) {
					$f .= "\t\t\t\t<figure class=\"owc-careers-person\">\n\t\t\t\t\t" . owc_careers_theme_img( $it->raw( 'photo' ), $it->raw( 'name' ), 'owc-careers-avatar' )
						. "\t\t\t\t\t<blockquote><p>&ldquo;" . $it->t( 'quote' ) . "&rdquo;</p></blockquote>\n"
						. "\t\t\t\t\t<figcaption><strong>" . esc_html( $it->raw( 'name' ) ) . '</strong><span>' . $it->t( 'role' ) . "</span></figcaption>\n"
						. "\t\t\t\t</figure>\n";
				}
				return "\n\t<section class=\"owc-careers-people\">\n\t\t<div class=\"owc-careers-container\">\n"
					. "\t\t\t<p class=\"owc-careers-eyebrow\">" . $v->t( 'eyebrow' ) . "</p>\n"
					. "\t\t\t<div class=\"owc-careers-people-grid\">\n{$f}\t\t\t</div>\n\t\t</div>\n\t</section>\n";
			},
		);
		$s['owc_cr_person'] = array(
			'is_child'  => true,
			'name'      => 'Person',
			'title_var' => 'name',
			'fields'    => array(
				'name'  => owc_f( 'text', 'Name' ),
				'role'  => owc_f( 'text', 'Role & location' ),
				'quote' => owc_f( 'textarea', 'Quote' ),
				'photo' => owc_f( 'config', 'Photo file', array( 'description' => 'File in the child theme images/careers/ folder.' ) ),
			),
		);

		$s['owc_cr_join'] = array(
			'name'   => 'OWC Careers: Apply today',
			'fields' => array(
				'heading'   => owc_f( 'text', 'Heading (H2)' ),
				'copy'      => owc_f( 'textarea', 'Text', array( 'description' => 'Separate paragraphs with a blank line.' ) ),
				'email'     => owc_f( 'text', 'Careers email' ),
				'fax'       => owc_f( 'text', 'Fax' ),
				'btn_label' => owc_f( 'text', 'Button text' ),
				'btn_url'   => owc_f( 'url', 'Button URL' ),
			),
			'render' => static function ( $v ) {
				$p = '';
				foreach ( $v->paras( 'copy' ) as $para ) {
					$p .= "\t\t\t\t<p>{$para}</p>\n";
				}
				$email = $v->raw( 'email' );
				return "\n\t<section class=\"owc-careers-join\" id=\"apply\">\n\t\t<div class=\"owc-careers-container owc-careers-join-grid\">\n\t\t\t<div>\n"
					. "\t\t\t\t<h2 class=\"owc-careers-heading\">" . $v->t( 'heading' ) . "</h2>\n{$p}"
					. "\t\t\t\t<p class=\"owc-careers-contact\">\n"
					. "\t\t\t\t\t<a href=\"" . esc_url( 'mailto:' . $email ) . '">' . esc_html( $email ) . ' ' . owc_spec_careers_arrow() . "</a>\n"
					. "\t\t\t\t\t<span>Fax: " . esc_html( $v->raw( 'fax' ) ) . "</span>\n\t\t\t\t</p>\n"
					. "\t\t\t\t<a class=\"owc-careers-btn owc-careers-btn--outline\" href=\"" . esc_url( $v->raw( 'btn_url' ) ) . '">' . $v->t( 'btn_label' ) . ' ' . owc_spec_careers_arrow() . "</a>\n"
					. "\t\t\t</div>\n\t\t</div>\n\t</section>\n";
			},
		);
		return $s;
	}
);
