<?php
defined( 'ABSPATH' ) || exit;

/**
 * The practitioner's discipline (Chiropractor, Physiotherapist, RMT, ...).
 * A controlled vocabulary, not free text, since the site's existing content
 * has the same discipline spelled inconsistently across pages.
 */
function owc_register_practitioner_role_taxonomy() {
	register_taxonomy(
		'owc_practitioner_role',
		'owc_practitioner',
		array(
			'label'             => 'Roles',
			'labels'            => array(
				'name'          => 'Roles',
				'singular_name' => 'Role',
			),
			'public'            => false,
			'show_ui'           => true,
			'show_admin_column' => true,
			'hierarchical'      => false,
			'show_in_rest'      => false,
		)
	);
}
add_action( 'init', 'owc_register_practitioner_role_taxonomy' );
