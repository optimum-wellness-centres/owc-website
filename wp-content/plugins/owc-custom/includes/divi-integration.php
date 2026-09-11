<?php
defined( 'ABSPATH' ) || exit;

function owc_register_divi_modules() {
	if ( ! class_exists( 'ET_Builder_Module' ) ) {
		return;
	}

	require_once __DIR__ . '/divi-modules/class-owc-practitioner-grid-module.php';
	new OWC_Practitioner_Grid_Module();

	require_once __DIR__ . '/divi-modules/class-owc-location-header-module.php';
	new OWC_Location_Header_Module();
}
add_action( 'et_builder_ready', 'owc_register_divi_modules' );
