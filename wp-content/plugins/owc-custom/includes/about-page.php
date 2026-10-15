<?php
defined( 'ABSPATH' ) || exit;

/**
 * "About Us" page (page ID 38) — [owc_about_page].
 *
 * Replaces the old Divi build (translucent title banner from the Theme
 * Builder body layout, three hover-reveal image blurbs, a video, two
 * Slide Anything carousels) with one editorial page: oversized type,
 * numbered Mission/Vision/Values sections, unrounded photography.
 *
 * Copy is the page's existing copy, verbatim. Two pieces stay data-driven
 * so the content team keeps their existing editing workflow:
 *   - testimonials are read from the Slide Anything slider "Testimonials"
 *     (sa_slider ID 470) — duplicates collapse to one;
 *   - partner logos are read from the slider "Partners" (ID 700).
 *
 * Photos: drop a file named images/about/{slot}.webp (or .jpg) in the
 * child theme to replace a slot — slots are about-hero, about-1, about-2,
 * about-3. Until then each slot falls back to a photo already on the site.
 *
 * Visual design lives in owc-child/about-us.css, scoped under
 * .owc-about-page.
 */

const OWC_ABOUT_TESTIMONIALS_SLIDER = 470;
const OWC_ABOUT_PARTNERS_SLIDER     = 700;

/**
 * Photo for a slot: a hand-supplied theme file first, then a fallback
 * (theme-relative path, or an uploads-relative path prefixed "uploads:").
 */
function owc_about_photo_url( $slot, $fallback ) {
	foreach ( array( 'webp', 'jpg', 'jpeg' ) as $ext ) {
		$rel = "/images/about/{$slot}.{$ext}";
		if ( file_exists( get_stylesheet_directory() . $rel ) ) {
			return get_stylesheet_directory_uri() . $rel . '?ver=' . filemtime( get_stylesheet_directory() . $rel );
		}
	}

	if ( 0 === strpos( $fallback, 'uploads:' ) ) {
		$upload = wp_get_upload_dir();
		$rel    = substr( $fallback, 8 );
		return file_exists( $upload['basedir'] . $rel ) ? $upload['baseurl'] . $rel : '';
	}

	return file_exists( get_stylesheet_directory() . $fallback )
		? get_stylesheet_directory_uri() . $fallback . '?ver=' . filemtime( get_stylesheet_directory() . $fallback )
		: '';
}

function owc_about_img( $slot, $fallback, $alt, $class = '', $eager = false ) {
	$url = owc_about_photo_url( $slot, $fallback );
	if ( ! $url ) {
		return '';
	}

	return '<img class="' . esc_attr( $class ) . '" src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" '
		. ( $eager ? 'fetchpriority="high"' : 'loading="lazy"' ) . ' decoding="async">';
}

/**
 * [ 'quote' => html, 'name' => string ] for each distinct Slide Anything
 * testimonial slide.
 */
function owc_about_testimonials() {
	$out  = array();
	$seen = array();

	for ( $i = 1; $i <= 40; $i++ ) {
		$html = get_post_meta( OWC_ABOUT_TESTIMONIALS_SLIDER, "sa_slide{$i}_content", true );
		if ( '' === trim( (string) $html ) ) {
			if ( $i > 12 ) {
				break;
			}
			continue;
		}

		$name = '';
		if ( preg_match( '#<strong>(.*?)</strong>#s', $html, $m ) ) {
			$name = trim( wp_strip_all_tags( $m[1] ) );
			$html = str_replace( $m[0], '', $html );
		}

		$quote = trim( wp_strip_all_tags( $html ) );
		if ( '' === $quote || isset( $seen[ $quote ] ) ) {
			continue;
		}

		$seen[ $quote ] = true;
		$out[]          = array(
			'quote' => $quote,
			'name'  => $name,
		);
	}

	return $out;
}

function owc_about_partner_logos() {
	$html = '';

	for ( $i = 1; $i <= 40; $i++ ) {
		$data = get_post_meta( OWC_ABOUT_PARTNERS_SLIDER, "sa_slide{$i}_image_data", true );
		if ( ! $data ) {
			if ( $i > 15 ) {
				break;
			}
			continue;
		}

		$id = (int) strtok( $data, '~' );
		if ( $id && wp_get_attachment_image_url( $id ) ) {
			$html .= '<li>' . wp_get_attachment_image( $id, 'medium', false, array( 'alt' => '', 'loading' => 'lazy' ) ) . '</li>';
		}
	}

	return $html;
}

function owc_about_page_shortcode() {
	$arrow = '<span class="owc-about-arrow" aria-hidden="true">&rarr;</span>';

	$stats = array(
		array( '25+', 'Years of care' ),
		array( '100,000+', 'Patients helped' ),
		array( 'No referral', 'Needed to visit' ),
		array( 'Direct billing', 'Simple, stress-free' ),
	);

	$stats_html = '';
	foreach ( $stats as $s ) {
		$stats_html .= '<div class="owc-about-stat"><dt>' . esc_html( $s[0] ) . '</dt><dd>' . esc_html( $s[1] ) . '</dd></div>';
	}

	$strip = '';
	foreach (
		array(
			array( 'about-1', '/images/clinics/airdrie-exterior.webp', 'Optimum Wellness Centres Airdrie' ),
			array( 'about-2', '/images/clinics/sunridge-exterior.webp', 'Optimum Wellness Centres Sunridge' ),
			array( 'about-3', '/images/clinics/bowness-exterior.webp', 'Optimum Wellness Centres Bowness' ),
		) as $p
	) {
		$strip .= '<li>' . owc_about_img( $p[0], $p[1], $p[2] ) . '</li>';
	}

	$testimonials = '';
	foreach ( owc_about_testimonials() as $t ) {
		$testimonials .= '<figure class="owc-about-quote"><blockquote><p>' . esc_html( $t['quote'] ) . '</p></blockquote>'
			. ( $t['name'] ? '<figcaption>' . esc_html( $t['name'] ) . '</figcaption>' : '' ) . '</figure>';
	}

	$logos = owc_about_partner_logos();

	ob_start();
	?>
<div class="owc-about-page">

	<section class="owc-about-hero">
		<div class="owc-about-container">
			<p class="owc-about-eyebrow">About us</p>
			<h1 class="owc-about-title">Optimizing your <span>comfort &amp; well&#8209;being.</span></h1>
			<div class="owc-about-lede">
				<p>For over 25 years, Optimum Wellness Centres has provided over 100,000 patients with the help they need to enjoy a fulfilling and healthy lifestyle. Each of our clinics is dedicated to our standard of excellence, offering wellness through chiropractic care, physiotherapy, psychological services, massage, naturopathy, acupuncture, and much more.</p>
				<p>We would also love to help you too! visit us any time; no referral required. And with direct billing, we can offer you a more convenient, stress-free experience. Optimum Wellness Centres can be your partners in healthy living.</p>
			</div>
			<dl class="owc-about-stats"><?php echo $stats_html; // phpcs:ignore WordPress.Security.EscapeOutput ?></dl>
		</div>
	</section>

	<figure class="owc-about-feature">
		<?php echo owc_about_img( 'about-hero', 'uploads:/2025/01/about-section-1-1536x1152.jpg', 'The Optimum Wellness Centres team', '', true ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	</figure>

	<section class="owc-about-pillars">
		<div class="owc-about-container">
			<h2 class="owc-about-kicker">What makes us, us</h2>

			<article class="owc-about-pillar">
				<p class="owc-about-num">01</p>
				<h3>Our mission</h3>
				<p class="owc-about-statement">Our mission is to help those we are privileged to serve, strive for, and achieve optimum health and wellness. We will accomplish this by providing outstanding patient care, education, compassion, and uncompromising integrity. We are committed to building long-term relationships with our patients and the community in an environment of honesty, trust, and dignity.</p>
			</article>

			<article class="owc-about-pillar">
				<p class="owc-about-num">02</p>
				<h3>Our vision</h3>
				<p class="owc-about-statement">At Optimum Wellness Centres, we are dedicated to providing multidisciplinary healthcare services to help create the healthiest people and communities.</p>
			</article>

			<article class="owc-about-pillar">
				<p class="owc-about-num">03</p>
				<h3>Our values</h3>
				<div>
					<p class="owc-about-values-intro">We aim to ensure our daily interactions and decisions always encompass:</p>
					<ul class="owc-about-values">
						<li>Respect and compassion for all</li>
						<li>Integrity in every action we perform</li>
						<li>Commitment to quality, timely, and outcome-based treatments</li>
						<li>Collaboration among health care professionals and institutions</li>
					</ul>
				</div>
			</article>
		</div>
	</section>

	<ul class="owc-about-strip"><?php echo $strip; // phpcs:ignore WordPress.Security.EscapeOutput ?></ul>

	<section class="owc-about-partner">
		<div class="owc-about-container">
			<p class="owc-about-eyebrow">For employers</p>
			<h2 class="owc-about-heading">Our Preferred Partner Program</h2>
			<p class="owc-about-partner-copy">Optimum Wellness Centres wants to encourage businesses to invest in their employees&#8217; health and well-being. That is why we created the Preferred Partner Program. Our preferred partners receive 10% off all of our services for their staff and is valid for all services except physiotherapy. In addition, we can create a custom WCB Program for your business with an intention of getting the employee back to work (or modified work) within the earliest possible time. Finally, our post-injury support program helps your injured employee continue their healing process with strengthening, stretching, education, and other tools for them to rejoin your team as a healthy and happy contributor.</p>
			<p class="owc-about-partner-links">
				<a href="<?php echo esc_url( get_permalink( 41 ) ); ?>">Contact us <?php echo $arrow; // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
				<a href="tel:403-555-0100">403-555-0100</a>
			</p>
			<?php if ( $logos ) : ?>
				<h3 class="owc-about-logos-title">Our preferred partners</h3>
				<ul class="owc-about-logos"><?php echo $logos; // phpcs:ignore WordPress.Security.EscapeOutput ?></ul>
			<?php endif; ?>
		</div>
	</section>

	<?php if ( $testimonials ) : ?>
		<section class="owc-about-testimonials">
			<div class="owc-about-container">
				<p class="owc-about-eyebrow">Testimonials</p>
				<h2 class="owc-about-heading">Successful stories</h2>
				<div class="owc-about-quotes"><?php echo $testimonials; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			</div>
		</section>
	<?php endif; ?>

	<section class="owc-about-cta">
		<div class="owc-about-container">
			<h2 class="owc-about-heading">Ready to feel better?</h2>
			<p class="owc-about-cta-links">
				<a href="<?php echo esc_url( get_permalink( 42 ) ); ?>">Find a clinic <?php echo $arrow; // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
				<a href="<?php echo esc_url( get_permalink( 37 ) ); ?>">Meet the team <?php echo $arrow; // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			</p>
		</div>
	</section>

</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'owc_about_page', 'owc_about_page_shortcode' );

/**
 * The Theme Builder "Specific Pages: About Us" template wraps page 38 in a
 * body layout that adds the photo hero + translucent title banner above the
 * content. The new page opens with its own type-led hero, so turn that body
 * layout off for this one page (and, same banner treatment, the FAQ page,
 * ID 39, Blogs, ID 40, Contact Us, ID 41, Careers, ID 44, Our Team, ID 37, and the Services landing page, ID 12).
 * Header and footer layouts are untouched.
 * (Revert: delete this filter — or point page 38 back at the old content.)
 */
function owc_about_disable_tb_body_layout( $layouts ) {
	if ( ! is_page( array( 12, 37, 38, 39, 40, 41, 44 ) ) || ! isset( $layouts[ ET_THEME_BUILDER_BODY_LAYOUT_POST_TYPE ] ) ) {
		return $layouts;
	}

	$layouts[ ET_THEME_BUILDER_BODY_LAYOUT_POST_TYPE ] = array(
		'id'       => 0,
		'enabled'  => false,
		'override' => false,
	);

	return $layouts;
}
add_filter( 'et_theme_builder_template_layouts', 'owc_about_disable_tb_body_layout' );
