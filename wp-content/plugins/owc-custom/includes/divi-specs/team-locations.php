<?php
/**
 * Our Team (page 37) and Locations (page 42) as Divi modules. The clinic
 * directory, breadcrumb, map and clinic cards stay automatic (they read the
 * clinic and practitioner records); the wording around them is editable.
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'owc_divi_specs',
	static function ( $s ) {
		$s['owc_team_hero_mod'] = array(
			'name'   => 'OWC Our Team: Hero (practitioner photo collage)',
			'fields' => array(
				'eyebrow'  => owc_f( 'text', 'Eyebrow' ),
				'title'    => owc_f( 'text', 'Title (H1)' ),
				'title_em' => owc_f( 'text', 'Title — emphasised ending' ),
				'lede'     => owc_f( 'textarea', 'Intro text', array( 'description' => 'The photos come from the practitioner records.' ) ),
			),
			'render' => static function ( $v ) {
				$atts = array();
				foreach ( array_keys( owc_team_hero_defaults() ) as $k ) {
					$atts[ $k ] = $v->raw( $k );
				}
				return owc_team_hero_shortcode( array_filter( $atts, 'strlen' ) );
			},
		);
		$s['owc_breadcrumb_mod'] = array(
			'name'   => 'OWC Breadcrumb (automatic)',
			'fields' => array(),
			'render' => static function () {
				return owc_breadcrumb_shortcode();
			},
		);
		$s['owc_clinic_directory_mod'] = array(
			'name'   => 'OWC Clinic directory (automatic)',
			'fields' => array(),
			'render' => static function () {
				return owc_clinic_directory_shortcode();
			},
		);
		$s['owc_locations_mod'] = array(
			'name'   => 'OWC Locations: Map + clinic cards',
			'fields' => array(
				'heading'        => owc_f( 'text', 'Title (H1)' ),
				'intro'          => owc_f( 'textarea', 'Intro text', array( 'description' => 'Clinic details, hours and services come from each clinic page\'s Clinic Location Details.' ) ),
				'contact_label'  => owc_f( 'text', '"Contact Details" card heading' ),
				'hours_label'    => owc_f( 'text', '"Hours" card heading' ),
				'map_label'      => owc_f( 'text', '"Map" card heading' ),
				'services_label' => owc_f( 'text', '"Services Offered" card heading' ),
				'team_label'     => owc_f( 'text', '"Our Team" button text' ),
				'book_label'     => owc_f( 'text', '"Book Now" button text' ),
			),
			'render' => static function ( $v ) {
				$atts = array();
				foreach ( array_keys( owc_locations_directory_defaults() ) as $k ) {
					$atts[ $k ] = $v->raw( $k );
				}
				return owc_locations_directory_shortcode( array_filter( $atts, 'strlen' ) );
			},
		);
		return $s;
	}
);
