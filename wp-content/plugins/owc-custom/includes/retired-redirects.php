<?php
/**
 * 301 redirects for pages/posts retired from the site.
 *
 * The DRX 9000, PrimusRS, MCU and MedX machines (and the Macleod Trail clinic
 * that had them) are no longer part of OWC, and Canyon Meadows has closed. Those pages are unpublished, but their old
 * URLs may still be bookmarked, indexed, or linked from elsewhere, so send
 * visitors somewhere useful instead of a 404. Living in code (not the
 * database) means this ships with the plugin deploy — no production DB edit.
 */

defined( 'ABSPATH' ) || exit;

function owc_retired_redirect_map() {
	return array(
		'services/drx-9000-non-surgical-spinal-decompression-machine' => '/services/',
		'services/primusrs'                                           => '/services/',
		'services/mcu-multi-cervical-unit'                            => '/services/',
		'services/medx-medical-lumbar-rehab-machine'                  => '/services/',
		'spinal-decompression-calgary'                                => '/blogs/',
		// Canyon Meadows closed; its patients moved to Bow Bottom.
		'our-team/canyon-meadows'                                     => '/our-team/bow-bottom/',
	);
}

add_action(
	'init',
	function () {
		$path = trim( (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ), '/' );
		$map  = owc_retired_redirect_map();
		if ( isset( $map[ $path ] ) ) {
			wp_safe_redirect( home_url( $map[ $path ] ), 301 );
			exit;
		}
	},
	0
);
