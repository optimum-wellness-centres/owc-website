<?php
defined( 'ABSPATH' ) || exit;

/**
 * Services dropdown (Divi desktop header): the 24 flat, alphabetical links are regrouped
 * into four labelled columns. Done at render time from the existing menu, so the menu in
 * the database is untouched (nothing to replay on production) and only links that exist
 * today appear (plus Neuropathy Treatment, a live page that was never in the menu); a link may be
 * listed under two groups, in which case it is cloned. Anything not listed below (e.g. a service
 * page added to the menu later) is appended to the last column, so it can never vanish.
 *
 * Only Divi's own menu is touched (Max Mega Menu, used on phones, is identified by its
 * walker and left alone). Styling lives in owc-child/style.css, keyed off the
 * `owc-menu-heading` / `owc-col-N` classes added here.
 */
function owc_services_menu_groups() {
	return array(
		'Core Care'              => array( 'chiropractic', 'physiotherapy', 'massage-therapy', 'traditional-chinese-medicine', 'psychological-support', 'naturopathic-medicine' ),
		'Programs'  => array( 'motor-vehicle-accident-whiplash-treatment', 'wcb-wsib', 'optimum-onsite', 'telehealth', 'medical-cannabis', 'scoliosis-treatment' ),
		'Treatments'             => array( 'active-release-technique', 'stretch-therapy-calgary', 'graston-therapy', 'laser-therapy', 'shockwave-therapy', 'neuropathy-treatment' ),
		'Additional Care' => array( 'kinesiology-calgary', 'custom-orthotics', 'acupuncture', 'pelvic-floor-therapy' ),
	);
}

function owc_services_menu_regroup( $items, $args ) {
	if ( ! empty( $args->walker ) && is_object( $args->walker ) && false !== stripos( get_class( $args->walker ), 'Mega_Menu' ) ) {
		return $items;
	}

	// The top-level "Services" item (the mega-menu entry linking to /services/).
	$parent_id = 0;
	foreach ( $items as $item ) {
		if ( 0 === (int) $item->menu_item_parent && in_array( 'mega-menu', (array) $item->classes, true ) && 'services' === basename( untrailingslashit( (string) wp_parse_url( $item->url, PHP_URL_PATH ) ) ) ) {
			$parent_id = (int) $item->ID;
			break;
		}
	}
	if ( ! $parent_id ) {
		return $items;
	}

	$children = array();
	foreach ( $items as $item ) {
		if ( (int) $item->menu_item_parent === $parent_id ) {
			$children[ basename( untrailingslashit( (string) wp_parse_url( $item->url, PHP_URL_PATH ) ) ) ] = $item;
		}
	}
	if ( count( $children ) < 2 ) {
		return $items;
	}

	// Neuropathy Treatment is a live service page that was never added to the header menu; add it
	// here (in code, so the database menu stays untouched) if the page is published.
	if ( ! isset( $children['neuropathy-treatment'] ) ) {
		$neuro = get_page_by_path( 'services/neuropathy-treatment' );
		if ( $neuro && 'publish' === $neuro->post_status ) {
			$item                        = new stdClass();
			$item->ID                    = -200;
			$item->db_id                 = -200;
			$item->menu_item_parent      = $parent_id;
			$item->object_id             = $neuro->ID;
			$item->object                = 'page';
			$item->type                  = 'post_type';
			$item->type_label            = 'Page';
			$item->title                 = 'Neuropathy Treatment';
			$item->url                   = get_permalink( $neuro );
			$item->target                = '';
			$item->attr_title            = '';
			$item->description           = '';
			$item->classes               = array( 'menu-item', 'menu-item-type-post_type', 'menu-item-object-page' );
			$item->xfn                   = '';
			$item->menu_order            = 0;
			$item->post_type             = 'nav_menu_item';
			$item->post_status           = 'publish';
			$item->current               = is_page( $neuro->ID );
			$item->current_item_ancestor = false;
			$item->current_item_parent   = false;
			if ( $item->current ) {
				$item->classes[] = 'current-menu-item';
			}
			$children['neuropathy-treatment'] = $item;
		}
	}

	// Keep specialist acupuncture in the full Services listing rather
	// than the primary navigation. Exclude them before the future-services catch-all.
	unset( $children['cosmetic-acupuncture'], $children['fertility-acupuncture'], $children['iv-therapy'] );

	$groups       = owc_services_menu_groups();
	$ordered      = array();
	$placed_items = array();
	$col     = 0;
	$last    = count( $groups );
	foreach ( $groups as $label => $slugs ) {
		++$col;
		$heading                      = new stdClass();
		$heading->ID                  = -100 - $col;
		$heading->db_id               = -100 - $col;
		$heading->menu_item_parent    = $parent_id;
		$heading->object_id           = 0;
		$heading->object              = 'custom';
		$heading->type                = 'custom';
		$heading->type_label          = 'Custom Link';
		$heading->title               = $label;
		$heading->url                 = '';
		$heading->target              = '';
		$heading->attr_title          = '';
		$heading->description         = '';
		$heading->classes             = array( 'menu-item', 'owc-menu-heading', 'owc-col-' . $col );
		$heading->xfn                 = '';
		$heading->menu_order          = 0;
		$heading->post_type           = 'nav_menu_item';
		$heading->post_status         = 'publish';
		$heading->current             = false;
		$heading->current_item_ancestor = false;
		$heading->current_item_parent   = false;
		$ordered[]                    = $heading;

		foreach ( $slugs as $slug ) {
			$source = isset( $children[ $slug ] ) ? $children[ $slug ] : ( isset( $placed_items[ $slug ] ) ? $placed_items[ $slug ] : null );
			if ( ! $source ) {
				continue;
			}
			// A link listed in more than one group (e.g. Traditional Chinese Medicine) is cloned.
			$link             = isset( $placed_items[ $slug ] ) ? clone $source : $source;
			if ( isset( $placed_items[ $slug ] ) ) {
				$link->ID    = -300 - $col; // the walker keys on the item id, so a clone needs its own.
				$link->db_id = $link->ID;
			}
			$link->classes    = array_values( array_filter( (array) $link->classes, function ( $c ) {
				return 0 !== strpos( $c, 'owc-col-' );
			} ) );
			$link->classes[]  = 'owc-col-' . $col;
			$ordered[]        = $link;
			$placed_items[ $slug ] = $source;
			unset( $children[ $slug ] );
		}
	}
	// Anything left over goes at the end of the last column.
	foreach ( $children as $left ) {
		$left->classes[] = 'owc-col-' . $last;
		$ordered[]       = $left;
	}


	// A deliberate final destination for care not featured in the short menu.
	$all_services          = clone $heading;
	$all_services->ID      = -400;
	$all_services->db_id   = -400;
	$all_services->title   = 'All services >';
	$all_services->url     = get_permalink( 12 );
	$all_services->classes = array( 'menu-item', 'owc-menu-all-services', 'owc-col-' . $last );
	$ordered[]             = $all_services;

	// Rebuild the list: everything else in its original place, the regrouped children where the
	// first child used to be.
	$result = array();
	$placed = false;
	foreach ( $items as $item ) {
		if ( (int) $item->menu_item_parent === $parent_id ) {
			if ( ! $placed ) {
				$result = array_merge( $result, $ordered );
				$placed = true;
			}
			continue;
		}
		$result[] = $item;
	}
	return $result;
}
add_filter( 'wp_nav_menu_objects', 'owc_services_menu_regroup', 20, 2 );
