<?php
/**
 * Services landing page (page 12) as Divi modules (markup = the old [owc_services_page]).
 *
 * The tile grid stays automatic: every published child page of Services, the six
 * featured first, alphabetical after. Tile descriptions are editable items.
 */

defined( 'ABSPATH' ) || exit;

function owc_spec_svc_links( $items ) {
	$out = array();
	foreach ( $items as $it ) {
		if ( 'link' !== $it->raw( 'kind', 'link' ) ) {
			continue;
		}
		$out[] = '<a href="' . esc_url( $it->raw( 'url' ) ) . '"' . ( $it->on( 'new_tab', 'off' ) ? ' target="_blank" rel="noopener"' : '' ) . '>' . $it->t( 'label' ) . ' <span aria-hidden="true">&rarr;</span></a>';
	}
	return $out;
}

function owc_spec_svc_link_fields() {
	return array(
		'label'   => owc_f( 'text', 'Link text' ),
		'url'     => owc_f( 'url', 'Link URL' ),
		'new_tab' => owc_f( 'yesno', 'Open in a new tab', array( 'default' => 'off' ) ),
	);
}

add_filter(
	'owc_divi_specs',
	static function ( $s ) {
		$s['owc_sv_hero'] = array(
			'name'        => 'OWC Services: Header',
			'child'       => 'owc_sv_link',
			'child_label' => 'Link',
			'fields'      => array(
				'eyebrow' => owc_f( 'text', 'Eyebrow' ),
				'title'   => owc_f( 'text', 'Title (H1)' ),
				'sub'     => owc_f( 'text', 'Subtitle' ),
				'copy'    => owc_f( 'textarea', 'Intro text' ),
			),
			'render'      => static function ( $v, $items ) {
				$hero_img = '';
				foreach ( array( 'webp', 'jpg', 'jpeg' ) as $ext ) {
					$rel = "/images/services/services-hero.{$ext}";
					if ( file_exists( get_stylesheet_directory() . $rel ) ) {
						$hero_img = '<figure class="owc-svc-hero-image"><img src="' . esc_url( get_stylesheet_directory_uri() . $rel . '?ver=' . filemtime( get_stylesheet_directory() . $rel ) ) . '" alt="" decoding="async" fetchpriority="high"></figure>';
						break;
					}
				}
				return "\n\t<section class=\"owc-svc-hero\">\n\t\t<div class=\"owc-svc-container\">\n"
					. "\t\t\t<p class=\"owc-svc-eyebrow\">" . $v->t( 'eyebrow' ) . "</p>\n"
					. "\t\t\t<div class=\"owc-svc-intro\">\n"
					. "\t\t\t\t<h1 class=\"owc-svc-title\">" . $v->t( 'title' ) . "</h1>\n"
					. "\t\t\t\t<div class=\"owc-svc-intro-copy\">\n"
					. "\t\t\t\t\t<p class=\"owc-svc-sub\">" . $v->t( 'sub' ) . "</p>\n"
					. "\t\t\t\t\t<p>" . $v->t( 'copy' ) . "</p>\n"
					. "\t\t\t\t\t<p class=\"owc-svc-hero-links\">\n\t\t\t\t\t\t" . implode( "\n\t\t\t\t\t\t", owc_spec_svc_links( $items ) ) . "\n\t\t\t\t\t</p>\n"
					. "\t\t\t\t</div>\n\t\t\t</div>\n\t\t\t{$hero_img}\t\t</div>\n\t</section>\n";
			},
		);
		$s['owc_sv_link'] = array(
			'is_child'  => true,
			'name'      => 'Link',
			'title_var' => 'label',
			'fields'    => owc_spec_svc_link_fields(),
		);

		$s['owc_sv_main'] = array(
			'name'        => 'OWC Services: Service tiles + closing links',
			'child'       => 'owc_sv_item',
			'child_label' => 'Tile description or closing link',
			'fields'      => array(
				'more_heading' => owc_f( 'text', '"More services" heading' ),
				'cta_title'    => owc_f( 'text', 'Closing heading (H2)' ),
				'featured'     => owc_f( 'config', 'Featured page IDs', array( 'description' => 'Comma-separated page IDs shown first as large tiles.' ) ),
				'hidden'       => owc_f( 'config', 'Hidden page IDs', array( 'description' => 'Comma-separated service page IDs left out of the grid.' ) ),
			),
			'render'      => static function ( $v, $items ) {
				$descs = array();
				foreach ( $items as $it ) {
					if ( 'desc' === $it->raw( 'kind', 'link' ) && (int) $it->raw( 'page_id' ) ) {
						$descs[ (int) $it->raw( 'page_id' ) ] = wp_specialchars_decode( $it->raw( 'text' ), ENT_QUOTES );
					}
				}
				$featured_ids = array_filter( array_map( 'intval', explode( ',', $v->raw( 'featured' ) ) ) ) ?: owc_services_featured_ids();
				$hidden       = array_filter( array_map( 'intval', explode( ',', $v->raw( 'hidden' ) ) ) ) ?: owc_services_hidden_ids();

				$pages = get_posts(
					array(
						'post_type'      => 'page',
						'post_status'    => 'publish',
						'post_parent'    => OWC_SERVICES_PAGE_ID,
						'posts_per_page' => -1,
						'orderby'        => 'title',
						'order'          => 'ASC',
					)
				);
				$by_id = array();
				foreach ( $pages as $p ) {
					if ( ! in_array( $p->ID, $hidden, true ) ) {
						$by_id[ $p->ID ] = $p;
					}
				}
				$featured = '';
				foreach ( $featured_ids as $id ) {
					if ( isset( $by_id[ $id ] ) ) {
						$featured .= owc_services_tile_html( $by_id[ $id ], 'is-featured', $descs );
						unset( $by_id[ $id ] );
					}
				}
				$rest = '';
				foreach ( $by_id as $p ) {
					$rest .= owc_services_tile_html( $p, '', $descs );
				}
				$out = "\n\t<div class=\"owc-svc-container owc-svc-main\">\n\n\t\t<ul class=\"owc-svc-grid owc-svc-grid--featured\">{$featured}</ul>\n\n";
				if ( $rest ) {
					$out .= "\t\t\t<h2 class=\"owc-svc-more\">" . $v->t( 'more_heading' ) . "</h2>\n\t\t\t<ul class=\"owc-svc-grid\">{$rest}</ul>\n\t\t\n";
				}
				$out .= "\t\t<section class=\"owc-svc-cta\">\n\t\t\t<h2 class=\"owc-svc-cta-title\">" . $v->t( 'cta_title' ) . "</h2>\n"
					. "\t\t\t<p class=\"owc-svc-cta-links\">\n\t\t\t\t" . implode( "\n\t\t\t\t", owc_spec_svc_links( $items ) ) . "\n\t\t\t</p>\n\t\t</section>\n\n\t</div>\n";
				return $out;
			},
		);
		$s['owc_sv_item'] = array(
			'is_child'       => true,
			'name'           => 'Tile description or closing link',
			'title_var'      => 'label',
			'title_fallback' => 'page_id',
			'fields'         => array_merge(
				array(
					'kind'    => owc_f(
						'text',
						'Type',
						array(
							'type'    => 'select',
							'options' => array(
								'desc' => 'Service tile description',
								'link' => 'Closing link',
							),
							'default' => 'link',
						)
					),
					'page_id' => owc_f( 'config', 'Service page ID', array( 'description' => 'Tile descriptions: which service page this text belongs to.' ) ),
					'text'    => owc_f( 'textarea', 'Tile description' ),
				),
				owc_spec_svc_link_fields()
			),
		);
		return $s;
	}
);
