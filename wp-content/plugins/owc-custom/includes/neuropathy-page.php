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
 *    primary — location page ID to tag "Primary" in the clinic list
 *              (default "955" = Marlborough, it has more space/equipment)
 */
/** Preserve the two established phone-booking clinics until the shared index is populated. */
function owc_neuropathy_booking_clinic_ids() {
	$page = get_page_by_path( 'services/neuropathy-treatment' );
	$clinics = $page && function_exists( 'owc_modern_service_locations' ) ? owc_modern_service_locations( $page->ID ) : array();
	return $clinics ? array_map( 'intval', wp_list_pluck( $clinics, 'ID' ) ) : array( 955, 875 );
}

function owc_book_by_phone_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'clinics' => implode( ',', owc_neuropathy_booking_clinic_ids() ),
			'label'   => __( 'Book an Appointment', 'owc-custom' ),
			'intro'   => __( 'Neuropathy appointments are booked by phone. Choose a clinic to call:', 'owc-custom' ),
			'primary' => '955',
		),
		$atts,
		'owc_book_by_phone'
	);

	$ids       = array_filter( array_map( 'absint', explode( ',', $atts['clinics'] ) ) );
	$primary_id = absint( $atts['primary'] );
	$rows      = array();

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

		$primary_badge = ( $primary_id && $id === $primary_id )
			? '<span class="owc-neuro-book-clinic-primary">' . esc_html__( 'Primary', 'owc-custom' ) . '</span>'
			: '';

		$rows[] = '<li class="owc-neuro-book-clinic"><details name="owc-neuro-book-clinic"><summary class="owc-neuro-book-clinic-name">'
			. '<span class="owc-neuro-book-clinic-title"><span>' . esc_html( $name ) . '</span>' . $primary_badge . '</span>'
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
 * Photos are wired to the real files in owc-child/images/: hero, causes,
 * the chiropractic card (reusing the manual-therapy photo), and all 6
 * treatment-protocol cards.
 */
function owc_neuropathy_block_markup() {
	// Real photos, live on the page. Referenced via the child theme URL so
	// this resolves correctly in any environment.
	$theme_images    = get_stylesheet_directory_uri() . '/images/';
	// .webp, resized to their actual rendered width (2x for retina) — the
	// originals were straight-from-camera masters (up to 9920px wide,
	// several MB apiece) served at full size with no compression pass.
	$img_hero        = esc_url( $theme_images . 'neuro-hero.webp' );
	$img_causes      = esc_url( $theme_images . 'neuro-causes.webp' );
	$img_manual      = esc_url( $theme_images . 'neuro-card-manual.webp' );
	$img_shaker      = esc_url( $theme_images . 'neuro-shaker.webp' );
	$img_vibracussor = esc_url( $theme_images . 'neuro-vibracussor.webp' );
	$img_electrical  = esc_url( $theme_images . 'neuro-electrical.webp' );
	$img_light       = esc_url( $theme_images . 'neuro-light.webp' );
	$img_laser       = esc_url( $theme_images . 'neuro-laser.webp' );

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
<figure class="wp-block-image size-large owc-neuro-img owc-neuro-img-hero"><img src="{$img_hero}" alt="A person seated on a couch holding one foot, experiencing discomfort in the foot and lower leg" width="2200" height="880" loading="eager" fetchpriority="high" /></figure>
<!-- /wp:image -->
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
<figure class="wp-block-image size-large owc-neuro-img owc-neuro-img-causes"><img src="{$img_causes}" alt="A person walking outdoors on a tree-lined path, seen from behind at ground level" width="1100" height="880" loading="lazy" /></figure>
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
<p>Our multi-modal approach uses therapies to reduce symptoms, improve nerve function and support your body&#8217;s natural healing process. Depending on your individual needs, your treatment plan may include:</p>
<!-- /wp:paragraph -->
<!-- wp:columns {"className":"owc-neuro-protocol-cards"} -->
<div class="wp-block-columns owc-neuro-protocol-cards">
<!-- wp:column {"className":"owc-neuro-card"} -->
<div class="wp-block-column owc-neuro-card">
<!-- wp:image {"className":"owc-neuro-img owc-neuro-card-img owc-neuro-img-top","sizeSlug":"large"} -->
<figure class="wp-block-image size-large owc-neuro-img owc-neuro-card-img owc-neuro-img-top"><img src="{$img_shaker}" alt="A patient standing on a vibration plate, supported by a clinician" width="900" height="676" loading="lazy" /></figure>
<!-- /wp:image -->
<!-- wp:group {"tagName":"div","className":"owc-neuro-card-body","layout":{"type":"default"}} -->
<div class="wp-block-group owc-neuro-card-body">
<!-- wp:heading {"level":3,"className":"owc-neuro-h4"} -->
<h3 class="wp-block-heading owc-neuro-h4">Vibration Plate</h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Whole-body vibration platform that produces rapid muscle contractions, used with the goal of supporting circulation, balance and neuromuscular activity.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:column -->
<!-- wp:column {"className":"owc-neuro-card"} -->
<div class="wp-block-column owc-neuro-card">
<!-- wp:image {"className":"owc-neuro-img owc-neuro-card-img","sizeSlug":"large"} -->
<figure class="wp-block-image size-large owc-neuro-img owc-neuro-card-img"><img src="{$img_laser}" alt="A clinician administering laser therapy to a patient&apos;s foot" width="900" height="676" loading="lazy" /></figure>
<!-- /wp:image -->
<!-- wp:group {"tagName":"div","className":"owc-neuro-card-body","layout":{"type":"default"}} -->
<div class="wp-block-group owc-neuro-card-body">
<!-- wp:heading {"level":3,"className":"owc-neuro-h4"} -->
<h3 class="wp-block-heading owc-neuro-h4">Laser Therapy</h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Therapeutic laser applied to the treatment area to reduce pain and inflammation, improve circulation and accelerate tissue healing.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:column -->
<!-- wp:column {"className":"owc-neuro-card"} -->
<div class="wp-block-column owc-neuro-card">
<!-- wp:image {"className":"owc-neuro-img owc-neuro-card-img","sizeSlug":"large"} -->
<figure class="wp-block-image size-large owc-neuro-img owc-neuro-card-img"><img src="{$img_electrical}" alt="A bio-mimetic electrical stimulation device with electrode pads" width="900" height="600" loading="lazy" /></figure>
<!-- /wp:image -->
<!-- wp:group {"tagName":"div","className":"owc-neuro-card-body","layout":{"type":"default"}} -->
<div class="wp-block-group owc-neuro-card-body">
<!-- wp:heading {"level":3,"className":"owc-neuro-h4"} -->
<h3 class="wp-block-heading owc-neuro-h4">Bio-Mimetic Electrical Stimulation</h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Delivers electrical signals designed to mimic natural nerve activity and support nerve function and muscle re-education.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:column -->
<!-- wp:column {"className":"owc-neuro-card"} -->
<div class="wp-block-column owc-neuro-card">
<!-- wp:image {"className":"owc-neuro-img owc-neuro-card-img","sizeSlug":"large"} -->
<figure class="wp-block-image size-large owc-neuro-img owc-neuro-card-img"><img src="{$img_light}" alt="A photobiomodulation light therapy panel emitting red near-infrared light" width="900" height="600" loading="lazy" /></figure>
<!-- /wp:image -->
<!-- wp:group {"tagName":"div","className":"owc-neuro-card-body","layout":{"type":"default"}} -->
<div class="wp-block-group owc-neuro-card-body">
<!-- wp:heading {"level":3,"className":"owc-neuro-h4"} -->
<h3 class="wp-block-heading owc-neuro-h4">Photobiomodulation (Light Therapy)</h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Applies specific wavelengths of near-infrared light to the treatment area, which supports circulation and the body&#8217;s natural healing processes.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:column -->
<!-- wp:column {"className":"owc-neuro-card"} -->
<div class="wp-block-column owc-neuro-card">
<!-- wp:image {"className":"owc-neuro-img owc-neuro-card-img owc-neuro-img-top","sizeSlug":"large"} -->
<figure class="wp-block-image size-large owc-neuro-img owc-neuro-card-img owc-neuro-img-top"><img src="{$img_vibracussor}" alt="A clinician using a Vibracussor percussive therapy device on a patient&apos;s leg" width="900" height="676" loading="lazy" /></figure>
<!-- /wp:image -->
<!-- wp:group {"tagName":"div","className":"owc-neuro-card-body","layout":{"type":"default"}} -->
<div class="wp-block-group owc-neuro-card-body">
<!-- wp:heading {"level":3,"className":"owc-neuro-h4"} -->
<h3 class="wp-block-heading owc-neuro-h4">Vibracussor</h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Handheld percussive therapy device applied to the treatment area, which can support circulation and provide sensory input to the nerves.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:column -->
<!-- wp:column {"className":"owc-neuro-card"} -->
<div class="wp-block-column owc-neuro-card">
<!-- wp:image {"className":"owc-neuro-img owc-neuro-card-img","sizeSlug":"large"} -->
<figure class="wp-block-image size-large owc-neuro-img owc-neuro-card-img"><img src="{$img_manual}" alt="A chiropractor performing a spinal adjustment on a patient" width="900" height="600" loading="lazy" /></figure>
<!-- /wp:image -->
<!-- wp:group {"tagName":"div","className":"owc-neuro-card-body","layout":{"type":"default"}} -->
<div class="wp-block-group owc-neuro-card-body">
<!-- wp:heading {"level":3,"className":"owc-neuro-h4"} -->
<h3 class="wp-block-heading owc-neuro-h4">Chiropractic</h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Spinal and extremity adjustments support nerve function and overall body mechanics, as part of a broader treatment plan.</p>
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
<li><span class="owc-neuro-info-icon" aria-hidden="true"><i class="fa-solid fa-phone"></i></span> Neuropathy appointments are booked by phone. Use Book an Appointment above to call your clinic directly.</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><span class="owc-neuro-info-icon" aria-hidden="true"><i class="fa-solid fa-location-dot"></i></span> Currently offered at our Marlborough clinic, with additional availability at Bow Bottom.</li>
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

/** Share navigation and next-step cards with the service pages, without rewriting editor blocks. */
function owc_neuropathy_service_presentation( $content ) {
	if ( is_admin() || ! is_page_template( 'owc-neuropathy.php' ) || false === strpos( $content, 'owc-neuro-hero' ) || ! class_exists( 'DOMDocument' ) ) { return $content; }
	$previous = libxml_use_internal_errors( true );
	$dom = new DOMDocument();
	$dom->loadHTML( '<?xml encoding="UTF-8"><div id="owc-neuro-render">' . $content . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING );
	libxml_clear_errors();
	libxml_use_internal_errors( $previous );
	// Stored blocks still reference full camera masters; use the matching optimized copies.
	foreach ( $dom->getElementsByTagName( 'img' ) as $image ) {
		foreach ( array( 'src', 'data-src' ) as $attribute ) {
			$url = $image->getAttribute( $attribute );
			$name = basename( (string) wp_parse_url( $url, PHP_URL_PATH ) );
			if ( ! preg_match( '/^(neuro-(?:hero|causes|shaker|laser|electrical|light|vibracussor|card-manual))\.(?:jpe?g|webp)$/', $name, $match ) ) { continue; }
			$file = '/images/' . $match[1] . '.webp';
			if ( ! is_readable( get_stylesheet_directory() . $file ) ) { continue; }
			$image->setAttribute( $attribute, get_stylesheet_directory_uri() . $file . '?ver=' . filemtime( get_stylesheet_directory() . $file ) );
			$size = getimagesize( get_stylesheet_directory() . $file );
			if ( $size ) { $image->setAttribute( 'width', $size[0] ); $image->setAttribute( 'height', $size[1] ); }
			if ( 'neuro-hero' === $match[1] ) { $image->setAttribute( 'loading', 'eager' ); $image->setAttribute( 'fetchpriority', 'high' ); }
		}
	}
	$xpath = new DOMXPath( $dom );
	$root = $xpath->query( '//*[@id="owc-neuro-render"]/div[contains(concat(" ",normalize-space(@class)," ")," owc-neuropathy-page ")]' )->item( 0 );
	$hero = $xpath->query( '//*[contains(concat(" ",normalize-space(@class)," ")," owc-neuro-hero ")]' )->item( 0 );
	if ( ! $root || ! $hero ) { return $content; }
	$nav = array();
	foreach ( array( 'about' => 'About neuropathy', 'causes' => 'Causes', 'approach' => 'Treatment options', 'goals' => 'Goals & booking' ) as $part => $label ) {
		$section = $xpath->query( '//*[contains(concat(" ",normalize-space(@class)," ")," owc-neuro-' . $part . ' ")]' )->item( 0 );
		if ( $section ) { $section->setAttribute( 'id', 'svc-neuro-' . $part ); $nav[ 'svc-neuro-' . $part ] = $label; }
	}
	$nav['svc-neuro-locations'] = 'Locations';
	$fragment = new DOMDocument();
	$fragment->loadHTML( '<?xml encoding="UTF-8">' . owc_svc_html_nav( $nav ), LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING );
	$nav_node = $fragment->getElementsByTagName( 'nav' )->item( 0 );
	if ( $nav_node ) { $root->insertBefore( $dom->importNode( $nav_node, true ), $hero->nextSibling ); }
	$locations = '<section id="svc-neuro-locations" class="owc-neuro-locations owc-neuro-section"><div class="owc-neuro-container"><h2 class="owc-neuro-h2">Locations offering Neuropathy Treatment</h2><p>Neuropathy appointments are booked by phone. Choose a clinic for its contact details and directions.</p>' . owc_modern_service_location_chips_html( array_filter( array_map( 'get_post', owc_neuropathy_booking_clinic_ids() ) ) ) . ( function_exists( 'owc_svc_html_coverage' ) ? owc_svc_html_coverage() : '' ) . '</div></section>';
	$end = new DOMDocument();
	$end->loadHTML( '<?xml encoding="UTF-8"><div id="neuro-extra">' . $locations . owc_svc_html_cards() . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING );
	$extra = $end->getElementById( 'neuro-extra' );
	if ( $extra ) { foreach ( iterator_to_array( $extra->childNodes ) as $node ) { $root->appendChild( $dom->importNode( $node, true ) ); } }
	$html = '';
	foreach ( $dom->getElementById( 'owc-neuro-render' )->childNodes as $node ) { $html .= $dom->saveHTML( $node ); }
	return $html;
}
add_filter( 'the_content', 'owc_neuropathy_service_presentation', 30 );
