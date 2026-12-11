<?php
/**
 * FAQPage structured data (JSON-LD), generated from the FAQ modules on the page:
 * the FAQ page (OWC FAQ List / Question modules) and converted service pages
 * (OWC Service page: FAQs). Editing a question in Divi updates the schema, so
 * there is no hand-pasted copy to keep in sync.
 *
 * Skipped when an active Header Footer Code Manager snippet already outputs
 * FAQPage schema on this page (e.g. JCS's "FAQ Schema" snippet), so a page never
 * carries two FAQPage blocks.
 */

defined( 'ABSPATH' ) || exit;

function owc_faq_schema_items( $content ) {
	$items = array();
	if ( ! preg_match_all( '#\[(owc_ed_faq_item|owc_svc_faq_item)\b([^\]]*)\](.*?)\[/\1\]#s', $content, $m, PREG_SET_ORDER ) ) {
		return $items;
	}
	foreach ( $m as $hit ) {
		$atts = shortcode_parse_atts( $hit[2] );
		$q    = isset( $atts['question'] ) ? $atts['question'] : '';
		$q    = wp_specialchars_decode( str_replace( array( '%22', '%91', '%93', '%5c', '&#91;', '&#93;' ), array( '"', '[', ']', '\\', '[', ']' ), $q ), ENT_QUOTES );
		$q    = trim( wp_strip_all_tags( $q ) );
		$a    = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( html_entity_decode( strip_shortcodes( $hit[3] ), ENT_QUOTES, 'UTF-8' ) ) ) );
		if ( '' !== $q && '' !== $a ) {
			$items[] = array(
				'@type'          => 'Question',
				'name'           => $q,
				'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $a ),
			);
		}
	}
	return $items;
}

/** True when an active HFCM snippet already prints FAQPage schema on this page. */
function owc_faq_schema_hfcm_has( $page_id ) {
	global $wpdb;
	$table = $wpdb->prefix . 'hfcm_scripts';
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
		return false;
	}
	$rows = $wpdb->get_results( "SELECT display_on, s_pages FROM {$table} WHERE status = 'active' AND snippet LIKE '%FAQPage%'" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	foreach ( (array) $rows as $r ) {
		if ( 'All' === $r->display_on ) {
			return true;
		}
		$ids = json_decode( (string) $r->s_pages, true );
		if ( 's_pages' === $r->display_on && is_array( $ids ) && in_array( (int) $page_id, array_map( 'intval', $ids ), true ) ) {
			return true;
		}
	}
	return false;
}

function owc_faq_schema_output() {
	if ( ! is_page() ) {
		return;
	}
	$id      = get_queried_object_id();
	$content = (string) get_post_field( 'post_content', $id );
	if ( false === strpos( $content, '_faq_item' ) ) {
		return;
	}
	$items = owc_faq_schema_items( $content );
	if ( count( $items ) < 2 || owc_faq_schema_hfcm_has( $id ) ) {
		return;
	}
	$data = array(
		'@context'   => 'https://schema.org',
		'@type'      => 'FAQPage',
		'@id'        => get_permalink( $id ) . '#faq',
		'url'        => get_permalink( $id ),
		'mainEntity' => $items,
	);
	echo "\n<script type=\"application/ld+json\" class=\"owc-faq-schema\">" . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n";
}
add_action( 'wp_head', 'owc_faq_schema_output', 99 );
