<?php
/**
 * Contact Us sections (markup = the old [owc_contact_page]) and the shared
 * "Request an Appointment" form + contact details block (also on the homepage).
 */

defined( 'ABSPATH' ) || exit;

/** Fields of the form + details block. */
function owc_spec_cform_fields() {
	return array(
		'form_heading'    => owc_f( 'text', 'Form heading' ),
		'form_id'         => owc_f( 'config', 'Gravity Form ID', array( 'description' => 'The form itself is edited under Forms.' ) ),
		'details_heading' => owc_f( 'text', 'Details heading' ),
		'details_intro'   => owc_f( 'text', 'Details intro' ),
		'award_src'       => owc_f( 'image', 'Award badge' ),
		'award_alt'       => owc_f( 'text', 'Award badge description (alt text)' ),
	);
}

/** Overrides array for owc_contact_form_details_html() from module values + rows. */
function owc_spec_cform_overrides( $v, $items, $extra = array() ) {
	$rows   = array();
	$social = array();
	foreach ( $items as $it ) {
		if ( 'social' === $it->raw( 'kind', 'detail' ) ) {
			$social[ $it->raw( 'label' ) ] = array( $it->raw( 'url' ), $it->raw( 'icon' ) );
		} else {
			$rows[] = array( $it->raw( 'icon' ), $it->raw( 'label' ), wp_kses_post( $it->content() ) );
		}
	}
	return array_merge(
		array(
			'form_heading'    => $v->t( 'form_heading' ),
			'form_id'         => $v->raw( 'form_id' ),
			'details_heading' => $v->t( 'details_heading' ),
			'details_intro'   => $v->t( 'details_intro' ),
			'items'           => $rows,
			'social'          => $social,
			'award_src'       => $v->raw( 'award_src' ),
			'award_alt'       => esc_attr( $v->raw( 'award_alt' ) ),
		),
		$extra
	);
}

add_filter(
	'owc_divi_specs',
	static function ( $s ) {
		$s['owc_ct_hero'] = array(
			'name'        => 'OWC Contact: Hero + booking options',
			'child'       => 'owc_ct_action',
			'child_label' => 'Booking option',
			'fields'      => array(
				'eyebrow'  => owc_f( 'text', 'Eyebrow' ),
				'title'    => owc_f( 'text', 'Title (H1)' ),
				'title_em' => owc_f( 'text', 'Title — emphasised ending' ),
				'lede'     => owc_f( 'textarea', 'Intro text' ),
			),
			'render'      => static function ( $v, $items ) {
				$li = '';
				foreach ( $items as $a ) {
					$li .= '<li><a href="' . esc_url( $a->raw( 'url' ) ) . '" target="_blank" rel="noopener">'
						. '<span class="owc-contact-action-kind">' . $a->t( 'kind' ) . '</span>'
						. '<span class="owc-contact-action-label">' . $a->t( 'label' ) . '</span>'
						. '<span class="owc-contact-action-go" aria-hidden="true">&rarr;</span></a></li>';
				}
				return "\n\t<section class=\"owc-contact-hero\">\n\t\t<div class=\"owc-contact-container owc-contact-hero-grid\">\n\t\t\t<div>\n"
					. "\t\t\t\t<p class=\"owc-contact-eyebrow\">" . $v->t( 'eyebrow' ) . "</p>\n"
					. "\t\t\t\t<h1 class=\"owc-contact-title\">" . $v->t( 'title' ) . ( '' !== $v->t( 'title_em' ) ? ' <span>' . $v->t( 'title_em' ) . '</span>' : '' ) . "</h1>\n"
					. "\t\t\t\t<p class=\"owc-contact-lede\">" . $v->t( 'lede' ) . "</p>\n"
					. "\t\t\t</div>\n\t\t\t<ul class=\"owc-contact-actions\">{$li}</ul>\n\t\t</div>\n\t</section>\n";
			},
		);
		$s['owc_ct_action'] = array(
			'is_child'  => true,
			'name'      => 'Booking option',
			'title_var' => 'label',
			'fields'    => array(
				'kind'  => owc_f( 'text', 'Small label', array( 'description' => 'e.g. New patient' ) ),
				'label' => owc_f( 'text', 'Link text' ),
				'url'   => owc_f( 'url', 'Link URL' ),
			),
		);

		$s['owc_ct_body'] = array(
			'name'        => 'OWC Contact: Form + contact details',
			'child'       => 'owc_cf_row',
			'child_label' => 'Contact detail or social link',
			'fields'      => array_merge(
				owc_spec_cform_fields(),
				array( 'clinic_text' => owc_f( 'text', '"Find a clinic" link text' ) )
			),
			'render'      => static function ( $v, $items ) {
				$html = owc_contact_form_details_html( true, owc_spec_cform_overrides( $v, $items, array( 'clinic_text' => $v->t( 'clinic_text' ) ) ) );
				return "\n\t<section class=\"owc-contact-body\">\n\t\t<div class=\"owc-contact-container\">\n\n\t\t\t{$html}\n\t\t</div>\n\t</section>\n";
			},
		);

		$s['owc_home_contact'] = array(
			'name'        => 'OWC Home: Begin your journey (form + details)',
			'child'       => 'owc_cf_row',
			'child_label' => 'Contact detail or social link',
			'fields'      => array_merge( array( 'title' => owc_f( 'text', 'Section title (H2)' ) ), owc_spec_cform_fields() ),
			'render'      => static function ( $v, $items ) {
				return '<section class="owc-home-contact">'
					. '<h2 class="owc-home-contact-title">' . $v->t( 'title' ) . '</h2>'
					. owc_contact_form_details_html( false, owc_spec_cform_overrides( $v, $items ) )
					. '</section>';
			},
		);

		$s['owc_cf_row'] = array(
			'is_child'  => true,
			'name'      => 'Contact detail or social link',
			'title_var' => 'label',
			'fields'    => array(
				'kind'    => owc_f(
					'text',
					'Type',
					array(
						'type'    => 'select',
						'options' => array(
							'detail' => 'Contact detail row',
							'social' => 'Social link (icon)',
						),
						'default' => 'detail',
					)
				),
				'label'   => owc_f( 'text', 'Label', array( 'description' => 'Row label (e.g. Phone), or the network name for social links.' ) ),
				'content' => owc_f( 'rich', 'Text', array( 'description' => 'Contact detail rows only.' ) ),
				'url'     => owc_f( 'url', 'Link URL', array( 'description' => 'Social links only.' ) ),
				'icon'    => owc_f( 'config', 'Icon', array( 'description' => 'Font Awesome icon class, e.g. fa-phone-flip or fa-facebook-f.' ) ),
			),
		);
		return $s;
	}
);
