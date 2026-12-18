<?php
/**
 * "Service pages: shared sections" — the wording of the sections every service
 * page gets (Ready to book bar, Need help choosing + gift card, Find what you need
 * next cards, On this page label). Lives in one Divi Library item (slug
 * owc-service-page-sections); service-page-redesign.php reads it via owc_svc_t().
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'owc_divi_specs',
	static function ( $s ) {
		if ( ! function_exists( 'owc_svc_text_defaults' ) ) {
			return $s;
		}
		$labels = array(
			'book_title'   => '"Ready to book?" bar: heading',
			'book_text'    => '"Ready to book?" bar: text',
			'book_btn'     => '"Ready to book?" bar: button',
			'help_title'   => 'Help band: heading',
			'help_text'    => 'Help band: text',
			'help_btn1'    => 'Help band: first button',
			'help_btn2'    => 'Help band: second button',
			'gift_title'   => 'Gift card: heading',
			'gift_text'    => 'Gift card: text',
			'gift_btn1'    => 'Gift card: first button',
			'gift_btn2'    => 'Gift card: second button',
			'next_title'   => '"Find what you need next" heading',
			'card1_title'  => 'Card 1 (Locations): title',
			'card1_text'   => 'Card 1: text',
			'card1_link'   => 'Card 1: link text',
			'card2_title'  => 'Card 2 (Services): title',
			'card2_text'   => 'Card 2: text',
			'card2_link'   => 'Card 2: link text',
			'card3_title'  => 'Card 3 (Blog): title',
			'card3_prefix' => 'Card 3: text before the latest article title',
			'card3_text'   => 'Card 3: text when there are no articles',
			'card3_link'   => 'Card 3: link text',
			'card4_title'  => 'Card 4 (Contact): title',
			'card4_text'   => 'Card 4: text',
			'card4_link'   => 'Card 4: link text',
			'nav_label'    => '"On this page" label',
			'nav_help'     => '"On this page" link to the help band',
			'book_tag'     => '"Ready to book?" bar: heading level',
			'help_tag'     => 'Help band: heading level',
			'gift_tag'     => 'Gift card: heading level',
			'next_tag'     => '"Find what you need next": heading level',
			'cov_title'    => 'Coverage & Direct Billing: heading',
			'cov_text'     => 'Coverage & Direct Billing: text',
			'cov_note'     => 'Coverage & Direct Billing: note (may not apply to every service)',
			'cov_link'     => 'Coverage & Direct Billing: link text',
			'cov_tag'      => 'Coverage & Direct Billing: heading level',
		);
		$fields = array();
		foreach ( owc_svc_text_defaults() as $k => $default ) {
			$fields[ $k ] = '_tag' === substr( $k, -4 )
				? owc_f( 'text', $labels[ $k ] ?? $k, array( 'type' => 'select', 'options' => array( 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4' ), 'default' => $default ) )
				: owc_f( 'text', $labels[ $k ] ?? $k );
		}
		$s['owc_svc_settings'] = array(
			'name'   => 'OWC Service pages: shared sections (all service pages)',
			'fields' => $fields,
			'render' => static function ( $v ) {
				$GLOBALS['owc_svc_preview'] = array();
				foreach ( array_keys( owc_svc_text_defaults() ) as $k ) {
					$GLOBALS['owc_svc_preview'][ $k ] = wp_specialchars_decode( $v->raw( $k ), ENT_QUOTES );
				}
				$html = '<div class="owc-svc-settings-preview">' . owc_svc_html_booking_bar() . owc_svc_html_band() . owc_svc_html_cards() . '</div>';
				unset( $GLOBALS['owc_svc_preview'] );
				return $html;
			},
		);
		return $s;
	}
);
