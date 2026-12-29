<?php
defined( 'ABSPATH' ) || exit;

/**
 * "Contact Us" page (page ID 41) — [owc_contact_page].
 *
 * Replaces the old Divi build (photo-banner Theme Builder body layout,
 * three centred buttons, a form column and a details column on a
 * background image) with the same editorial treatment as About Us / FAQ.
 *
 * Kept as-is, just restyled: the Gravity Form (ID 2, "Request an
 * Appointment" — still created and edited in Forms), and every link, phone
 * number, address and social URL from the old page. Support email is
 * written as support@example.org (the local DB copy had the
 * dev domain swapped in).
 *
 * Visual design lives in owc-child/contact.css, scoped under
 * .owc-contact-page.
 */

const OWC_CONTACT_FORM_ID = 2;

/**
 * Social links (icons) shared by the Contact page and the homepage section.
 */
/** Default social links: name => [ url, Font Awesome brand icon (FA 6 is loaded site-wide) ]. */
function owc_contact_default_social() {
	return array(
		'Facebook' => array( 'https://www.facebook.com/optimumwellnessofficial/', 'fa-facebook-f' ),
		'X'        => array( 'https://twitter.com/OptWell2day', 'fa-x-twitter' ),
		'LinkedIn' => array( 'https://www.linkedin.com/company/optimum-wellness-centres-official/', 'fa-linkedin-in' ),
		'YouTube'  => array( 'https://www.youtube.com/channel/UCj4KcpEZ2cS6Tf-wdxKDZ5Q', 'fa-youtube' ),
	);
}

function owc_contact_social_html( $social = null ) {
	$social = null === $social ? owc_contact_default_social() : $social;

	$html = '';
	foreach ( $social as $name => $s ) {
		$html .= '<li><a href="' . esc_url( $s[0] ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( $name ) . '">'
			. '<i class="fa-brands ' . esc_attr( $s[1] ) . '" aria-hidden="true"></i></a></li>';
	}

	return $html;
}

/** Default text/values of the form + details block (overridable from the Divi module). */
function owc_contact_form_defaults() {
	return array(
		'form_heading'    => 'Request an Appointment',
		'form_id'         => OWC_CONTACT_FORM_ID,
		'details_heading' => 'Contact Details',
		'details_intro'   => 'If you have any questions please use the following contact details.',
		'items'           => array(
			array( 'fa-location-dot', 'Address', '#171, 4999-43 Street SE,<br>Calgary, AB A1A 1A1' ),
			array( 'fa-envelope', 'Email', '<a href="mailto:support@example.org">support@example.org</a>' ),
			array( 'fa-phone-flip', 'Phone', '<a href="tel:4035550100">403-555-0100</a>' ),
		),
		'social'          => owc_contact_default_social(),
		'award_src'       => content_url( '/uploads/2026/02/Winner-2026-480x482.png' ),
		'award_alt'       => 'Canadian Choice Winner - For Health &amp; Wellness Services Calgary - Chiropractic, Physiotherapy, Massage - Optimum Wellness Centres',
		'clinic_text'     => 'Looking for a specific clinic? Find a clinic &rarr;',
	);
}

/**
 * Form + details block: "Request an Appointment" (Gravity Form ID 2) on the
 * left, "Contact Details" (icon rows, social, award badge) on the right.
 * Shared by the Contact page and the homepage section; styles in
 * owc-child/contact-form.css. $full adds the Privacy/Terms line and the
 * "Find a clinic" link (Contact page only). $o overrides any default above.
 */
function owc_contact_form_details_html( $full = false, $o = array() ) {
	$o = array_merge( owc_contact_form_defaults(), array_filter( (array) $o, static fn( $x ) => '' !== $x && array() !== $x ) );

	// Divi can retain an HTTP image URL saved before HTTPS was enabled.
	$award_src = $o['award_src'];
	if ( is_ssl() || 'https' === wp_parse_url( home_url(), PHP_URL_SCHEME ) ) {
		$award_src = set_url_scheme( $award_src, 'https' );
	}
	$badge = '<img class="owc-cform-award" src="' . esc_url( $award_src ) . '" '
		. 'alt="' . $o['award_alt'] . '" loading="lazy">';

	$details = '';
	foreach ( $o['items'] as $i ) {
		$details .= '<li><span class="owc-cform-icon"><i class="fa-solid ' . esc_attr( $i[0] ) . '" aria-hidden="true"></i></span>'
			. '<span><strong>' . esc_html( $i[1] ) . '</strong>' . $i[2] . '</span></li>';
	}

	$legal  = '';
	$clinic = '';
	if ( $full ) {
		$legal  = '<p class="owc-cform-legal"><a href="' . esc_url( home_url( '/privacy-policy' ) ) . '">Privacy Policy</a> / <a href="' . esc_url( home_url( '/terms-conditions' ) ) . '">Terms of Service</a></p>';
		$clinic = '<p class="owc-cform-clinic"><a href="' . esc_url( get_permalink( 42 ) ) . '">' . $o['clinic_text'] . '</a></p>';
	}

	return '<div class="owc-cform"><div class="owc-cform-grid">'
		. '<div class="owc-cform-form"><h3>' . $o['form_heading'] . '</h3>'
		. do_shortcode( '[gravityform id="' . (int) $o['form_id'] . '" title="false"]' ) . $legal . '</div>'
		. '<div class="owc-cform-details"><h3>' . $o['details_heading'] . '</h3>'
		. '<p>' . $o['details_intro'] . '</p>'
		. '<ul class="owc-cform-list">' . $details . '</ul>'
		. $clinic
		. '<ul class="owc-cform-social">' . owc_contact_social_html( $o['social'] ) . '</ul>'
		. $badge
		. '</div></div></div>';
}

/**
 * Homepage "Begin your journey" section — [owc_home_contact]: left-aligned
 * title over the shared form + details block. Styles: home.css (title) and
 * contact-form.css.
 */
function owc_home_contact_shortcode() {
	return '<section class="owc-home-contact">'
		. '<h2 class="owc-home-contact-title">Begin Your Journey to Health &amp; Wellness</h2>'
		. owc_contact_form_details_html()
		. '</section>';
}
add_shortcode( 'owc_home_contact', 'owc_home_contact_shortcode' );

function owc_contact_page_shortcode() {
	$actions = array(
		array( 'Existing patient', 'Book Appointment (Existing User)', 'https://booking.example.org/' ),
		array( 'New patient', 'Book Appointment (New User)', 'https://booking.example.org/' ),
		array( 'From anywhere', 'Telehealth Options', home_url( '/services/telehealth' ) ),
	);

	$actions_html = '';
	foreach ( $actions as $a ) {
		$actions_html .= '<li><a href="' . esc_url( $a[2] ) . '" target="_blank" rel="noopener">'
			. '<span class="owc-contact-action-kind">' . esc_html( $a[0] ) . '</span>'
			. '<span class="owc-contact-action-label">' . esc_html( $a[1] ) . '</span>'
			. '<span class="owc-contact-action-go" aria-hidden="true">&rarr;</span></a></li>';
	}

	ob_start();
	?>
<div class="owc-contact-page">

	<section class="owc-contact-hero">
		<div class="owc-contact-container owc-contact-hero-grid">
			<div>
				<p class="owc-contact-eyebrow">Get in touch</p>
				<h1 class="owc-contact-title">Contact <span>us.</span></h1>
				<p class="owc-contact-lede">To book an appointment at any of our locations, please use one of the following options.</p>
			</div>
			<ul class="owc-contact-actions"><?php echo $actions_html; // phpcs:ignore WordPress.Security.EscapeOutput ?></ul>
		</div>
	</section>

	<section class="owc-contact-body">
		<div class="owc-contact-container">

			<?php echo owc_contact_form_details_html( true ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

		</div>
	</section>

</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'owc_contact_page', 'owc_contact_page_shortcode' );
