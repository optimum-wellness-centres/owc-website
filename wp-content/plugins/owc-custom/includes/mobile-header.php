<?php
defined( 'ABSPATH' ) || exit;

/**
 * Mobile header additions (phones, <= 767px):
 *   1. "Home" as the first item of the hamburger (Max Mega Menu) menu. Added in code, not as
 *      a menu item in the database, so it never appears in the desktop Divi nav or needs
 *      repeating on production.
 *   2. A logo, linking to the home page, in the sticky mobile bar — see owc-child
 *      owc-mobile-header.js (inserts it) and style.css (sticky bar styling).
 */

/**
 * Prepend Home to the Max Mega Menu list only (identified by its walker, so Divi's own
 * desktop menu, which uses the same menu, is untouched).
 */
function owc_mobile_menu_add_home( $items, $args ) {
	if ( empty( $args->walker ) || ! is_object( $args->walker ) || false === stripos( get_class( $args->walker ), 'Mega_Menu' ) ) {
		return $items;
	}

	foreach ( $items as $existing ) {
		if ( untrailingslashit( (string) $existing->url ) === untrailingslashit( home_url() ) ) {
			return $items; // the menu already links home.
		}
	}

	$home                   = new stdClass();
	$home->ID               = -99;
	$home->db_id            = -99;
	$home->menu_item_parent = 0;
	$home->object_id        = 0;
	$home->object           = 'custom';
	$home->type             = 'custom';
	$home->type_label       = 'Custom Link';
	$home->title            = 'Home';
	$home->url              = home_url( '/' );
	$home->target           = '';
	$home->attr_title       = '';
	$home->description      = '';
	$home->classes          = array( 'menu-item', 'menu-item-home', 'owc-menu-home' );
	$home->xfn              = '';
	$home->menu_order       = 0;
	$home->post_type        = 'nav_menu_item';
	$home->post_status      = 'publish';
	$home->current          = is_front_page();
	$home->current_item_ancestor = false;
	$home->current_item_parent   = false;
	if ( is_front_page() ) {
		$home->classes[] = 'current-menu-item';
	}

	array_unshift( $items, $home );
	return $items;
}
add_filter( 'wp_nav_menu_objects', 'owc_mobile_menu_add_home', 10, 2 );
