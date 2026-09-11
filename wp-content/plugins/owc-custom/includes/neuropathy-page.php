<?php
defined( 'ABSPATH' ) || exit;

/**
 * Neuropathy Treatment landing page support.
 *
 * - [owc_breadcrumb]  — thin wrapper around the site's existing Yoast
 *   breadcrumb trail (Yoast breadcrumbs are enabled site-wide), with a
 *   plain fallback. Used as a single block at the top of the page so the
 *   trail stays automatic rather than hand-typed.
 *
 * - Block pattern "owc/neuropathy-page" — the full page layout as ordinary
 *   core blocks (Group / Columns / Heading / Paragraph / Image / Buttons /
 *   List). Inserting it drops in editable blocks, not a locked component.
 *
 * The visual design lives entirely in owc-child/neuropathy.css, scoped
 * under .owc-neuropathy-page. This file only provides the breadcrumb and
 * the starting content.
 */

/* -------------------------------------------------------------------------
 *  Breadcrumb shortcode
 * ---------------------------------------------------------------------- */
function owc_breadcrumb_shortcode() {
	$post_id = get_queried_object_id();
	if ( ! $post_id ) {
		return '';
	}

	// Build the trail from the page's own ancestor chain (Home > Services >
	// current). This mirrors the site's page hierarchy rather than adding a
	// separate breadcrumb system, and — unlike Yoast's default output on this
	// site — reliably includes the parent "Services" crumb.
	$crumbs    = array( '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'owc-custom' ) . '</a>' );
	$ancestors = array_reverse( get_post_ancestors( $post_id ) );
	foreach ( $ancestors as $ancestor_id ) {
		if ( 'publish' !== get_post_status( $ancestor_id ) ) {
			continue;
		}
		$crumbs[] = '<a href="' . esc_url( get_permalink( $ancestor_id ) ) . '">' . esc_html( get_the_title( $ancestor_id ) ) . '</a>';
	}
	$crumbs[] = '<span class="owc-breadcrumb-current" aria-current="page">' . esc_html( get_the_title( $post_id ) ) . '</span>';

	return '<nav class="owc-breadcrumb" aria-label="Breadcrumb">'
		. implode( ' <span class="owc-breadcrumb-sep" aria-hidden="true">&rsaquo;</span> ', $crumbs )
		. '</nav>';
}
add_shortcode( 'owc_breadcrumb', 'owc_breadcrumb_shortcode' );

/* -------------------------------------------------------------------------
 *  "Book by phone" disclosure  [owc_book_by_phone]
 * ----------------------------------------------------------------------
 *  Neuropathy appointments can't be booked through Juvonno — patients
 *  phone the clinic. This renders a button that expands (native <details>,
 *  no JS) to a short clinic list; each clinic expands to a tap-to-call
 *  number. Clinic names and numbers are read live from the existing
 *  location pages (owc_location_phone meta) so there is a single source
 *  of truth.
 *
 *  Attributes:
 *    clinics — comma-separated location page IDs   (default "955,875" =
 *              Marlborough, Bow Bottom — Marlborough first, it has more
 *              space / equipment for neuropathy care)
 *    label   — button text                         (default "Book an Appointment")
 *    intro   — line shown above the clinic list
 */
function owc_book_by_phone_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'clinics' => '955,875',
			'label'   => __( 'Book an Appointment', 'owc-custom' ),
			'intro'   => __( 'Neuropathy appointments are booked by phone. Choose a clinic to call:', 'owc-custom' ),
		),
		$atts,
		'owc_book_by_phone'
	);

	$ids  = array_filter( array_map( 'absint', explode( ',', $atts['clinics'] ) ) );
	$rows = array();

	foreach ( $ids as $id ) {
		if ( 'publish' !== get_post_status( $id ) ) {
			continue;
		}

		$name  = get_the_title( $id );
		$phone = trim( (string) get_post_meta( $id, 'owc_location_phone', true ) );
		if ( '' === $name || '' === $phone ) {
			continue;
		}

		// tel: needs digits only; assume North American numbering if 10 digits.
		$digits = preg_replace( '/\D+/', '', $phone );
		if ( 10 === strlen( $digits ) ) {
			$digits = '1' . $digits;
		}
		$tel = '+' . $digits;

		$addr_bits = array_filter(
			array(
				get_post_meta( $id, 'owc_location_address_line1', true ),
				get_post_meta( $id, 'owc_location_city', true ),
			)
		);
		$addr = implode( ', ', array_map( 'trim', $addr_bits ) );

		$rows[] = '<li class="owc-neuro-book-clinic"><details name="owc-neuro-book-clinic"><summary class="owc-neuro-book-clinic-name">'
			. '<span>' . esc_html( $name ) . '</span>'
			. '<span class="owc-neuro-book-chevron owc-neuro-book-chevron--sm" aria-hidden="true"></span>'
			. '</summary><div class="owc-neuro-book-clinic-body">'
			. '<a class="owc-neuro-book-phone" href="' . esc_attr( 'tel:' . $tel ) . '">'
			. '<span class="owc-neuro-book-phone-icon" aria-hidden="true"><i class="fa-solid fa-phone"></i></span>'
			. '<span>' . esc_html( $phone ) . '</span></a>'
			. ( $addr ? '<span class="owc-neuro-book-clinic-addr">' . esc_html( $addr ) . '</span>' : '' )
			. '</div></details></li>';
	}

	if ( empty( $rows ) ) {
		return '';
	}

	return '<div class="owc-neuro-book">'
		. '<details class="owc-neuro-book-toggle">'
		. '<summary class="owc-neuro-book-trigger">'
		. '<span class="owc-neuro-book-trigger-label">' . esc_html( $atts['label'] ) . '</span>'
		. '<span class="owc-neuro-book-chevron" aria-hidden="true"></span>'
		. '</summary>'
		. '<div class="owc-neuro-book-panel">'
		. ( $atts['intro'] ? '<p class="owc-neuro-book-intro">' . esc_html( $atts['intro'] ) . '</p>' : '' )
		. '<ul class="owc-neuro-book-list">' . implode( '', $rows ) . '</ul>'
		. '</div>'
		. '</details>'
		. '</div>';
}
add_shortcode( 'owc_book_by_phone', 'owc_book_by_phone_shortcode' );

/* -------------------------------------------------------------------------
 *  Starting content / block pattern
 * ---------------------------------------------------------------------- */

/**
 * The initial page content as core-block markup. Kept in one place so the
 * block pattern and the one-time page seed use exactly the same source.
 *
 * Photos are wired to the real files in owc-child/images/ (hero, causes,
 * and the four "complementary therapies" cards). The new "core in-clinic
 * treatments" cards (laser / vibration plate / foot baths / additional)
 * are still a scaffold — using the neutral "replace me" placeholder graphic
 * until real photos come in from the Marlborough clinic.
 */
function owc_neuropathy_block_markup() {
	$phone_display = '403-555-0100';
	$phone_href    = 'tel:4035550100';

	// Real photos, live on the page. Referenced via the child theme URL so
	// this resolves correctly in any environment.
	$theme_images     = get_stylesheet_directory_uri() . '/images/';
	$img_hero         = esc_url( $theme_images . 'neuro-hero.jpg' );
	$img_causes       = esc_url( $theme_images . 'neuro-causes.jpeg' );
	$img_physio       = esc_url( $theme_images . 'neuro-card-physio.jpeg' );
	$img_acupuncture  = esc_url( $theme_images . 'neuro-card-accupuncture.jpeg' );
	$img_manual       = esc_url( $theme_images . 'neuro-card-manual.jpeg' );
	$img_massage      = esc_url( $theme_images . 'neuro-card-massage.jpeg' );

	// Neutral "replace me" graphic for the core in-clinic treatment cards,
	// which don't have real photos yet.
	$ph = esc_url( $theme_images . 'neuro-placeholder.svg' );

	$b = <<<HTML
<!-- wp:group {"tagName":"div","className":"owc-neuropathy-page","layout":{"type":"default"}} -->
<div class="wp-block-group owc-neuropathy-page">

<!-- wp:group {"tagName":"div","className":"owc-neuro-container owc-neuro-breadcrumb","layout":{"type":"default"}} -->
<div class="wp-block-group owc-neuro-container owc-neuro-breadcrumb">
<!-- wp:shortcode -->
[owc_breadcrumb]
<!-- /wp:shortcode -->
</div>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","className":"owc-neuro-container owc-neuro-hero","layout":{"type":"default"}} -->
<section class="wp-block-group owc-neuro-container owc-neuro-hero">
<!-- wp:columns {"className":"owc-neuro-hero-cols"} -->
<div class="wp-block-columns owc-neuro-hero-cols">
<!-- wp:column {"className":"owc-neuro-hero-text"} -->
<div class="wp-block-column owc-neuro-hero-text">
<!-- wp:heading {"level":1,"className":"owc-neuro-h1"} -->
<h1 class="wp-block-heading owc-neuro-h1">Neuropathy Treatment in Calgary</h1>
<!-- /wp:heading -->
<!-- wp:paragraph {"className":"owc-neuro-subhead"} -->
<p class="owc-neuro-subhead"><strong>Less Nerve Pain. A More Active You.</strong></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>At Optimum Wellness Centres, we take an individualized, multidisciplinary approach to care, helping you reduce discomfort, improve mobility and function, and get back to the activities you enjoy.</p>
<!-- /wp:paragraph -->
<!-- wp:shortcode -->
[owc_book_by_phone]
<!-- /wp:shortcode -->
</div>
<!-- /wp:column -->
<!-- wp:column {"className":"owc-neuro-hero-media"} -->
<div class="wp-block-column owc-neuro-hero-media">
<!-- wp:group {"tagName":"div","className":"owc-neuro-media-frame","layout":{"type":"default"}} -->
<div class="wp-block-group owc-neuro-media-frame">
<!-- wp:image {"className":"owc-neuro-img owc-neuro-img-hero","sizeSlug":"large"} -->
<figure class="wp-block-image size-large owc-neuro-img owc-neuro-img-hero"><img src="{$img_hero}" alt="A person seated on a couch holding one foot, experiencing discomfort in the foot and lower leg" /></figure>
<!-- /wp:image -->
<!-- wp:paragraph {"className":"owc-neuro-script"} -->
<p class="owc-neuro-script">Move Better<br>Feel Better<br>Live Better</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:column -->
</div>
<!-- /wp:columns -->
</section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","className":"owc-neuro-container owc-neuro-section owc-neuro-about","layout":{"type":"default"}} -->
<section class="wp-block-group owc-neuro-container owc-neuro-section owc-neuro-about">
<!-- wp:columns {"className":"owc-neuro-about-cols"} -->
<div class="wp-block-columns owc-neuro-about-cols">
<!-- wp:column {"width":"48%","className":"owc-neuro-about-text"} -->
<div class="wp-block-column owc-neuro-about-text" style="flex-basis:48%">
<!-- wp:heading {"className":"owc-neuro-h2"} -->
<h2 class="wp-block-heading owc-neuro-h2">What Is Peripheral Neuropathy?</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Peripheral nerves carry information between your brain and spinal cord and the rest of your body. When these nerves become damaged or irritated, the signals they send can be disrupted.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>Neuropathy can affect people differently depending on the nerves involved and the underlying cause.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:column -->
<!-- wp:column {"width":"52%","className":"owc-neuro-symptoms"} -->
<div class="wp-block-column owc-neuro-symptoms" style="flex-basis:52%">
<!-- wp:group {"tagName":"div","className":"owc-neuro-card owc-neuro-symptoms-card","layout":{"type":"default"}} -->
<div class="wp-block-group owc-neuro-card owc-neuro-symptoms-card">
<!-- wp:heading {"level":3,"className":"owc-neuro-h3"} -->
<h3 class="wp-block-heading owc-neuro-h3">Common Symptoms May Include:</h3>
<!-- /wp:heading -->
<!-- wp:list {"className":"owc-neuro-list owc-neuro-list-symptoms"} -->
<ul class="wp-block-list owc-neuro-list owc-neuro-list-symptoms"><!-- wp:list-item -->
<li>Numbness in the feet, legs, hands or arms</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li>Tingling or a &#8220;pins and needles&#8221; sensation</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li>Burning or shooting pain</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li>Increased sensitivity to touch</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li>Muscle weakness</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li>Cramping</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li>Balance or coordination difficulties</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li>Changes in sensation</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li>Difficulty walking or completing everyday activities</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->
<!-- wp:paragraph {"className":"owc-neuro-fineprint"} -->
<p class="owc-neuro-fineprint">Symptoms can develop gradually or appear more suddenly. Because similar symptoms can have many different causes, proper assessment is an important first step.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:column -->
</div>
<!-- /wp:columns -->
</section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","className":"owc-neuro-container owc-neuro-section owc-neuro-causes","layout":{"type":"default"}} -->
<section class="wp-block-group owc-neuro-container owc-neuro-section owc-neuro-causes">
<!-- wp:columns {"verticalAlignment":"center","className":"owc-neuro-causes-cols"} -->
<div class="wp-block-columns are-vertically-aligned-center owc-neuro-causes-cols">
<!-- wp:column {"verticalAlignment":"center","width":"46%","className":"owc-neuro-causes-media"} -->
<div class="wp-block-column is-vertically-aligned-center owc-neuro-causes-media" style="flex-basis:46%">
<!-- wp:group {"tagName":"div","className":"owc-neuro-media-frame","layout":{"type":"default"}} -->
<div class="wp-block-group owc-neuro-media-frame">
<!-- wp:image {"className":"owc-neuro-img owc-neuro-img-causes","sizeSlug":"large"} -->
<figure class="wp-block-image size-large owc-neuro-img owc-neuro-img-causes"><img src="{$img_causes}" alt="A person walking outdoors on a tree-lined path, seen from behind at ground level" /></figure>
<!-- /wp:image -->
<!-- wp:paragraph {"className":"owc-neuro-script owc-neuro-script-causes"} -->
<p class="owc-neuro-script owc-neuro-script-causes">Support for a More Active You</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:column -->
<!-- wp:column {"verticalAlignment":"center","width":"54%","className":"owc-neuro-causes-text"} -->
<div class="wp-block-column is-vertically-aligned-center owc-neuro-causes-text" style="flex-basis:54%">
<!-- wp:heading {"className":"owc-neuro-h2"} -->
<h2 class="wp-block-heading owc-neuro-h2">What Causes Neuropathy?</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Peripheral neuropathy isn&#8217;t one single condition and can have many potential causes. These may include:</p>
<!-- /wp:paragraph -->
<!-- wp:list {"className":"owc-neuro-list owc-neuro-list-check"} -->
<ul class="wp-block-list owc-neuro-list owc-neuro-list-check"><!-- wp:list-item -->
<li>Diabetes</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li>Certain medications or medical treatments</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li>Injury or trauma</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li>Nerve compression</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li>Vitamin deficiencies</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li>Autoimmune conditions</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li>Certain infections</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li>Excessive alcohol use</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li>Kidney, liver or thyroid conditions</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li>Other underlying medical conditions</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->
<!-- wp:paragraph -->
<p>In some cases, the cause of neuropathy may not be immediately known. If you are experiencing new or unexplained numbness, weakness, burning or tingling, it is important to speak with an appropriate healthcare professional to determine what may be causing your symptoms.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:column -->
</div>
<!-- /wp:columns -->
</section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","className":"owc-neuro-fullbleed owc-neuro-approach","layout":{"type":"default"}} -->
<section class="wp-block-group owc-neuro-fullbleed owc-neuro-approach">
<!-- wp:group {"tagName":"div","className":"owc-neuro-container","layout":{"type":"default"}} -->
<div class="wp-block-group owc-neuro-container">
<!-- wp:heading {"className":"owc-neuro-h2"} -->
<h2 class="wp-block-heading owc-neuro-h2">A Personalized Approach to Neuropathy Care</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>There isn&#8217;t a one-size-fits-all approach to managing neuropathy. Your care plan will be built around dedicated treatments, and depending on your individual needs, can incorporate a variety of other services.</p>
<!-- /wp:paragraph -->

<!-- wp:group {"tagName":"div","className":"owc-neuro-approach-core","layout":{"type":"default"}} -->
<div class="wp-block-group owc-neuro-approach-core">
<!-- wp:paragraph {"className":"owc-neuro-draft-badge"} -->
<p class="owc-neuro-draft-badge">Draft: details pending Marlborough visit</p>
<!-- /wp:paragraph -->
<!-- wp:heading {"level":3,"className":"owc-neuro-h3"} -->
<h3 class="wp-block-heading owc-neuro-h3">Core In-Clinic Treatments</h3>
<!-- /wp:heading -->
<!-- wp:columns {"className":"owc-neuro-approach-cards"} -->
<div class="wp-block-columns owc-neuro-approach-cards">
<!-- wp:column {"className":"owc-neuro-card owc-neuro-card--draft"} -->
<div class="wp-block-column owc-neuro-card owc-neuro-card--draft">
<!-- wp:image {"className":"owc-neuro-img owc-neuro-card-img","sizeSlug":"large"} -->
<figure class="wp-block-image size-large owc-neuro-img owc-neuro-card-img"><img src="{$ph}" alt="Placeholder: photo of laser therapy treatment to be added" /></figure>
<!-- /wp:image -->
<!-- wp:group {"tagName":"div","className":"owc-neuro-card-body","layout":{"type":"default"}} -->
<div class="wp-block-group owc-neuro-card-body">
<!-- wp:heading {"level":3,"className":"owc-neuro-h4"} -->
<h3 class="wp-block-heading owc-neuro-h4">Laser Therapy</h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Low-level laser therapy used to help reduce nerve pain and support tissue healing.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:column -->
<!-- wp:column {"className":"owc-neuro-card owc-neuro-card--draft"} -->
<div class="wp-block-column owc-neuro-card owc-neuro-card--draft">
<!-- wp:image {"className":"owc-neuro-img owc-neuro-card-img","sizeSlug":"large"} -->
<figure class="wp-block-image size-large owc-neuro-img owc-neuro-card-img"><img src="{$ph}" alt="Placeholder: photo of vibration plate therapy to be added" /></figure>
<!-- /wp:image -->
<!-- wp:group {"tagName":"div","className":"owc-neuro-card-body","layout":{"type":"default"}} -->
<div class="wp-block-group owc-neuro-card-body">
<!-- wp:heading {"level":3,"className":"owc-neuro-h4"} -->
<h3 class="wp-block-heading owc-neuro-h4">Vibration Plate Therapy</h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Whole-body vibration platform used to help improve circulation, balance and nerve sensation.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:column -->
<!-- wp:column {"className":"owc-neuro-card owc-neuro-card--draft"} -->
<div class="wp-block-column owc-neuro-card owc-neuro-card--draft">
<!-- wp:image {"className":"owc-neuro-img owc-neuro-card-img","sizeSlug":"large"} -->
<figure class="wp-block-image size-large owc-neuro-img owc-neuro-card-img"><img src="{$ph}" alt="Placeholder: photo of contrast foot bath treatment to be added" /></figure>
<!-- /wp:image -->
<!-- wp:group {"tagName":"div","className":"owc-neuro-card-body","layout":{"type":"default"}} -->
<div class="wp-block-group owc-neuro-card-body">
<!-- wp:heading {"level":3,"className":"owc-neuro-h4"} -->
<h3 class="wp-block-heading owc-neuro-h4">Contrast Foot Baths</h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Electrolyte-solution foot baths used to help stimulate nerve function.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:column -->
<!-- wp:column {"className":"owc-neuro-card owc-neuro-card--draft"} -->
<div class="wp-block-column owc-neuro-card owc-neuro-card--draft">
<!-- wp:image {"className":"owc-neuro-img owc-neuro-card-img","sizeSlug":"large"} -->
<figure class="wp-block-image size-large owc-neuro-img owc-neuro-card-img"><img src="{$ph}" alt="Placeholder: photo of additional in-clinic equipment to be added" /></figure>
<!-- /wp:image -->
<!-- wp:group {"tagName":"div","className":"owc-neuro-card-body","layout":{"type":"default"}} -->
<div class="wp-block-group owc-neuro-card-body">
<!-- wp:heading {"level":3,"className":"owc-neuro-h4"} -->
<h3 class="wp-block-heading owc-neuro-h4">Additional Modalities</h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Further in-clinic equipment and protocols from the clinic, to be confirmed.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:column -->
</div>
<!-- /wp:columns -->
</div>
<!-- /wp:group -->

<!-- wp:group {"tagName":"div","className":"owc-neuro-approach-existing","layout":{"type":"default"}} -->
<div class="wp-block-group owc-neuro-approach-existing">
<!-- wp:heading {"level":3,"className":"owc-neuro-h3"} -->
<h3 class="wp-block-heading owc-neuro-h3">Complementary Therapies</h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Depending on your individual needs, your care plan may also incorporate:</p>
<!-- /wp:paragraph -->
<!-- wp:columns {"className":"owc-neuro-approach-cards"} -->
<div class="wp-block-columns owc-neuro-approach-cards">
<!-- wp:column {"className":"owc-neuro-card"} -->
<div class="wp-block-column owc-neuro-card">
<!-- wp:image {"className":"owc-neuro-img owc-neuro-card-img","sizeSlug":"large"} -->
<figure class="wp-block-image size-large owc-neuro-img owc-neuro-card-img"><img src="{$img_physio}" alt="A physiotherapist guiding a patient through a lower-body exercise" /></figure>
<!-- /wp:image -->
<!-- wp:group {"tagName":"div","className":"owc-neuro-card-body","layout":{"type":"default"}} -->
<div class="wp-block-group owc-neuro-card-body">
<!-- wp:heading {"level":3,"className":"owc-neuro-h4"} -->
<h3 class="wp-block-heading owc-neuro-h4">Physiotherapy</h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>May help address weakness, balance, mobility and functional limitations through targeted exercises and rehabilitation techniques.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:column -->
<!-- wp:column {"className":"owc-neuro-card"} -->
<div class="wp-block-column owc-neuro-card">
<!-- wp:image {"className":"owc-neuro-img owc-neuro-card-img","sizeSlug":"large"} -->
<figure class="wp-block-image size-large owc-neuro-img owc-neuro-card-img"><img src="{$img_acupuncture}" alt="Close-up of acupuncture needles placed along a person&apos;s back" /></figure>
<!-- /wp:image -->
<!-- wp:group {"tagName":"div","className":"owc-neuro-card-body","layout":{"type":"default"}} -->
<div class="wp-block-group owc-neuro-card-body">
<!-- wp:heading {"level":3,"className":"owc-neuro-h4"} -->
<h3 class="wp-block-heading owc-neuro-h4">Acupuncture</h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>May be incorporated into a broader treatment plan to help manage pain and discomfort.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:column -->
<!-- wp:column {"className":"owc-neuro-card"} -->
<div class="wp-block-column owc-neuro-card">
<!-- wp:image {"className":"owc-neuro-img owc-neuro-card-img","sizeSlug":"large"} -->
<figure class="wp-block-image size-large owc-neuro-img owc-neuro-card-img"><img src="{$img_manual}" alt="A therapist performing manual therapy on a patient&apos;s back" /></figure>
<!-- /wp:image -->
<!-- wp:group {"tagName":"div","className":"owc-neuro-card-body","layout":{"type":"default"}} -->
<div class="wp-block-group owc-neuro-card-body">
<!-- wp:heading {"level":3,"className":"owc-neuro-h4"} -->
<h3 class="wp-block-heading owc-neuro-h4">Chiropractic &amp; Manual Therapy</h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>When appropriate, may be used to address musculoskeletal issues contributing to pain, mobility limitations or overall function.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:column -->
<!-- wp:column {"className":"owc-neuro-card"} -->
<div class="wp-block-column owc-neuro-card">
<!-- wp:image {"className":"owc-neuro-img owc-neuro-card-img","sizeSlug":"large"} -->
<figure class="wp-block-image size-large owc-neuro-img owc-neuro-card-img"><img src="{$img_massage}" alt="A massage therapist working on a patient&apos;s lower back" /></figure>
<!-- /wp:image -->
<!-- wp:group {"tagName":"div","className":"owc-neuro-card-body","layout":{"type":"default"}} -->
<div class="wp-block-group owc-neuro-card-body">
<!-- wp:heading {"level":3,"className":"owc-neuro-h4"} -->
<h3 class="wp-block-heading owc-neuro-h4">Massage Therapy</h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>May help address associated muscle tension, stiffness and discomfort and may complement other aspects of your rehabilitation program.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:column -->
</div>
<!-- /wp:columns -->
<!-- wp:paragraph {"className":"owc-neuro-fineprint"} -->
<p class="owc-neuro-fineprint">Your recommended treatment will depend on your individual assessment. When necessary, we may also recommend that you speak with your family doctor or another healthcare provider for further medical investigation.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
</section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","className":"owc-neuro-container owc-neuro-section owc-neuro-goals","layout":{"type":"default"}} -->
<section class="wp-block-group owc-neuro-container owc-neuro-section owc-neuro-goals">
<!-- wp:columns {"className":"owc-neuro-goals-cols"} -->
<div class="wp-block-columns owc-neuro-goals-cols">
<!-- wp:column {"width":"55%","className":"owc-neuro-goals-text"} -->
<div class="wp-block-column owc-neuro-goals-text" style="flex-basis:55%">
<!-- wp:heading {"className":"owc-neuro-h2"} -->
<h2 class="wp-block-heading owc-neuro-h2">Our Goal Is to Help You Keep Moving</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Living with neuropathy can make everyday activities more difficult. Our approach focuses on helping you:</p>
<!-- /wp:paragraph -->
<!-- wp:list {"className":"owc-neuro-list owc-neuro-list-check"} -->
<ul class="wp-block-list owc-neuro-list owc-neuro-list-check"><!-- wp:list-item -->
<li>Manage pain and discomfort</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li>Improve strength and mobility</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li>Improve balance and stability</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li>Maintain independence</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li>Improve your ability to perform everyday activities</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li>Better understand and manage your symptoms</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->
<!-- wp:paragraph -->
<p>Every patient&#8217;s experience with neuropathy is different. That&#8217;s why we focus on creating an individualized treatment plan based on your symptoms, your abilities and your goals.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:column -->
<!-- wp:column {"width":"45%","className":"owc-neuro-goals-cta"} -->
<div class="wp-block-column owc-neuro-goals-cta" style="flex-basis:45%">
<!-- wp:group {"tagName":"div","className":"owc-neuro-card owc-neuro-cta-card","layout":{"type":"default"}} -->
<div class="wp-block-group owc-neuro-card owc-neuro-cta-card">
<!-- wp:heading {"level":3,"className":"owc-neuro-h3"} -->
<h3 class="wp-block-heading owc-neuro-h3">Don&#8217;t Ignore Numbness, Tingling or Burning Pain</h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>If these symptoms are interfering with your everyday life, it may be time to have them assessed. Early assessment can help identify what may be contributing to your symptoms and determine the most appropriate next steps for your care.</p>
<!-- /wp:paragraph -->
<!-- wp:shortcode -->
[owc_book_by_phone]
<!-- /wp:shortcode -->
<!-- wp:list {"className":"owc-neuro-info-list"} -->
<ul class="wp-block-list owc-neuro-info-list"><!-- wp:list-item -->
<li><span class="owc-neuro-info-icon" aria-hidden="true"><i class="fa-solid fa-phone"></i></span> Call <a href="{$phone_href}">{$phone_display}</a></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><span class="owc-neuro-info-icon" aria-hidden="true"><i class="fa-solid fa-location-dot"></i></span> Convenient locations throughout Calgary and surrounding communities.</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><span class="owc-neuro-info-icon" aria-hidden="true"><i class="fa-solid fa-file-invoice-dollar"></i></span> Direct billing available for many extended health benefit plans.</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><span class="owc-neuro-info-icon" aria-hidden="true"><i class="fa-solid fa-clipboard-check"></i></span> No referral required to see a practitioner.</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:column -->
</div>
<!-- /wp:columns -->
</section>
<!-- /wp:group -->

</div>
<!-- /wp:group -->
HTML;

	return $b;
}

function owc_register_neuropathy_pattern() {
	if ( ! function_exists( 'register_block_pattern' ) ) {
		return;
	}

	register_block_pattern(
		'owc/neuropathy-page',
		array(
			'title'       => __( 'OWC - Neuropathy Treatment page', 'owc-custom' ),
			'description' => __( 'Full layout for the Neuropathy Treatment landing page as editable core blocks. Add your photos to the empty image blocks.', 'owc-custom' ),
			'categories'  => array( 'owc' ),
			'keywords'    => array( 'neuropathy', 'landing', 'service', 'owc' ),
			'content'     => owc_neuropathy_block_markup(),
		)
	);
}
add_action( 'init', 'owc_register_neuropathy_pattern' );

function owc_register_pattern_category() {
	if ( function_exists( 'register_block_pattern_category' ) ) {
		register_block_pattern_category( 'owc', array( 'label' => __( 'Optimum Wellness Centres', 'owc-custom' ) ) );
	}
}
add_action( 'init', 'owc_register_pattern_category' );
