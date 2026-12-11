<?php
/**
 * Blogs (page 40) and Patient Education (page 47) as Divi modules.
 * The article lists, topic filters, search and paging stay automatic; the
 * fixed wording around them is editable.
 */

defined( 'ABSPATH' ) || exit;

/** Shortcode output minus its outer page wrapper (the Divi section carries that class). */
function owc_spec_unwrap( $html, $wrapper_class ) {
	$open = '<div class="' . $wrapper_class . '">';
	$html = trim( $html );
	if ( 0 === strpos( $html, $open ) && '</div>' === substr( $html, -6 ) ) {
		return "\n" . substr( $html, strlen( $open ), -6 );
	}
	return $html;
}

add_filter(
	'owc_divi_specs',
	static function ( $s ) {
		$s['owc_blogs_list'] = array(
			'name'   => 'OWC Blogs: Header + article list',
			'fields' => array(
				'eyebrow'      => owc_f( 'text', 'Eyebrow' ),
				'title'        => owc_f( 'text', 'Title (H1)' ),
				'title_em'     => owc_f( 'text', 'Title — emphasised ending' ),
				'all_label'    => owc_f( 'text', '"All" filter label', array( 'description' => 'Topic filters come from blog categories.' ) ),
				'more'         => owc_f( 'text', 'Featured article link text' ),
				'empty'        => owc_f( 'text', 'Text when a topic has no articles' ),
				'search_label' => owc_f( 'text', 'Search label' ),
				'placeholder'  => owc_f( 'text', 'Search placeholder' ),
				'button'       => owc_f( 'text', 'Search button' ),
				'empty_search' => owc_f( 'text', 'Text when a search has no results' ),
			),
			'render' => static function ( $v ) {
				$atts = array();
				foreach ( array_keys( owc_blogs_page_defaults() ) as $k ) {
					$atts[ $k ] = $v->raw( $k );
				}
				return owc_spec_unwrap( owc_blogs_page_shortcode( array_filter( $atts, 'strlen' ) ), 'owc-blogs-page' );
			},
		);
		$s['owc_edu_list'] = array(
			'name'   => 'OWC Patient Education: Header + resource list',
			'fields' => array(
				'tab_blogs'    => owc_f( 'text', 'Blogs tab label' ),
				'tab_edu'      => owc_f( 'text', 'Patient Education tab label' ),
				'title'        => owc_f( 'text', 'Title (H1)' ),
				'intro'        => owc_f( 'textarea', 'Intro text' ),
				'search_label' => owc_f( 'text', 'Search label' ),
				'placeholder'  => owc_f( 'text', 'Search placeholder' ),
				'button'       => owc_f( 'text', 'Search button' ),
			),
			'render' => static function ( $v ) {
				$atts = array();
				foreach ( array_keys( owc_patient_education_page_defaults() ) as $k ) {
					$atts[ $k ] = $v->raw( $k );
				}
				return owc_spec_unwrap( owc_patient_education_page_shortcode( array_filter( $atts, 'strlen' ) ), 'owc-blogs-page owc-education-page' );
			},
		);
		return $s;
	}
);
