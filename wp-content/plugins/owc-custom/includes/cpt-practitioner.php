<?php
defined( 'ABSPATH' ) || exit;

/**
 * Practitioners are internal structured records (no front-end URL of their
 * own for v1) rendered into location pages via the Practitioner Grid module.
 * Name = post_title, bio = post_content, headshot = featured image.
 */
function owc_register_practitioner_cpt() {
	register_post_type(
		'owc_practitioner',
		array(
			'label'              => 'Practitioners',
			'labels'             => array(
				'name'               => 'Practitioners',
				'singular_name'      => 'Practitioner',
				'add_new_item'       => 'Add New Practitioner',
				'edit_item'          => 'Edit Practitioner',
				'all_items'          => 'Practitioners',
				'search_items'       => 'Search Practitioners',
				'not_found'          => 'No practitioners found',
			),
			'public'             => false,
			'show_ui'            => true,
			'show_in_menu'       => true,
			'show_in_rest'       => false,
			'publicly_queryable' => false,
			'has_archive'        => false,
			'rewrite'            => false,
			'menu_icon'          => 'dashicons-groups',
			'supports'           => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
			'menu_position'      => 21,
		)
	);
}
add_action( 'init', 'owc_register_practitioner_cpt' );
