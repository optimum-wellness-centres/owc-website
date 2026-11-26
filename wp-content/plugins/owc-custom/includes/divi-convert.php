<?php
/**
 * `wp owc-divi convert <page>` — turns a code-rendered page ([owc_*_page]
 * shortcode) into ordinary Divi Builder content made of OWC modules, with the
 * SAME words: each converter reads the data the old shortcode used.
 *
 * Before writing, the page's current post_content is saved as a revision and
 * in post meta `_owc_pre_divi_content`; `wp owc-divi revert <page>` restores it.
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

class OWC_Divi_Convert_Command {

	const PAGES = array(
		'faq'   => 39,
		'about' => 38,
		'contact' => 41,
	);

	/* ---------------- shortcode builders ---------------- */

	public static function enc( $v ) {
		return OWC_Divi_Shortcodes::enc( $v );
	}

	public static function sc( $tag, $attrs = array(), $content = null ) {
		return OWC_Divi_Shortcodes::sc( $tag, $attrs, $content );
	}

	/** A full-width Divi section whose CSS class is the page wrapper class. */
	public static function page_section( $class, $modules ) {
		return '[et_pb_section fb_built="1" fullwidth="on" module_class="' . $class . '" _builder_version="4.27.7" _module_preset="default" global_colors_info="{}"]'
			. implode( '', $modules ) . '[/et_pb_section]';
	}

	/* ---------------- page converters ---------------- */

	private function build_faq() {
		$items = '';
		foreach ( owc_faq_items() as $item ) {
			$items .= self::sc( 'owc_ed_faq_item', array( 'question' => $item[0] ), wp_kses_post( $item[1] ) );
		}
		return self::page_section(
			'owc-faq-page',
			array(
				self::sc( 'owc_ed_hero', array( 'eyebrow' => 'FAQ', 'title' => 'Frequently asked', 'title_em' => 'questions.', 'style' => 'owc-faq' ), '' ),
				self::sc( 'owc_ed_faq', array( 'style' => 'owc-faq' ), $items ),
				self::sc(
					'owc_ed_cta',
					array( 'eyebrow' => 'Still have a question?', 'heading' => 'We&#8217;re happy to help.', 'style' => 'owc-faq' ),
					self::sc( 'owc_ed_link', array( 'label' => 'Call 403-555-0100', 'url' => 'tel:403-555-0100' ) )
					. self::sc( 'owc_ed_link', array( 'label' => 'Email our support team', 'url' => 'mailto:support@example.org' ) )
					. self::sc( 'owc_ed_link', array( 'label' => 'Find a clinic', 'url' => get_permalink( 42 ) ) )
				),
			)
		);
	}


	private function build_about() {
		$hero_items = ''
			. self::sc( 'owc_ed_hero_item', array( 'kind' => 'para' ), '<p>For over 25 years, Optimum Wellness Centres has provided over 100,000 patients with the help they need to enjoy a fulfilling and healthy lifestyle. Each of our clinics is dedicated to our standard of excellence, offering wellness through chiropractic care, physiotherapy, psychological services, massage, naturopathy, acupuncture, and much more.</p>' )
			. self::sc( 'owc_ed_hero_item', array( 'kind' => 'para' ), '<p>We would also love to help you too! visit us any time; no referral required. And with direct billing, we can offer you a more convenient, stress-free experience. Optimum Wellness Centres can be your partners in healthy living.</p>' );
		foreach ( array( array( '25+', 'Years of care' ), array( '100,000+', 'Patients helped' ), array( 'No referral', 'Needed to visit' ), array( 'Direct billing', 'Simple, stress-free' ) ) as $st ) {
			$hero_items .= self::sc( 'owc_ed_hero_item', array( 'kind' => 'stat', 'value' => $st[0], 'label' => $st[1] ), '' );
		}
		$strip = '';
		foreach ( array( array( 'about-1', '/images/clinics/airdrie-exterior.webp', 'Optimum Wellness Centres Airdrie' ), array( 'about-2', '/images/clinics/sunridge-exterior.webp', 'Optimum Wellness Centres Sunridge' ), array( 'about-3', '/images/clinics/bowness-exterior.webp', 'Optimum Wellness Centres Bowness' ) ) as $ph ) {
			$strip .= self::sc( 'owc_ab_strip_photo', array( 'slot' => $ph[0], 'fallback' => $ph[1], 'alt' => $ph[2] ), '' );
		}
		return self::page_section(
			'owc-about-page',
			array(
				self::sc( 'owc_ed_hero', array( 'eyebrow' => 'About us', 'title' => 'Optimizing your', 'title_em' => 'comfort &amp; well&#8209;being.', 'style' => 'owc-about' ), $hero_items ),
				self::sc( 'owc_ab_feature', array( 'slot' => 'about-hero', 'fallback' => 'uploads:/2025/01/about-section-1-1536x1152.jpg', 'alt' => 'The Optimum Wellness Centres team' ), '' ),
				self::sc(
					'owc_ab_pillars',
					array( 'kicker' => 'What makes us, us' ),
					self::sc( 'owc_ab_pillar', array( 'heading' => 'Our mission' ), '<p class="owc-about-statement">Our mission is to help those we are privileged to serve, strive for, and achieve optimum health and wellness. We will accomplish this by providing outstanding patient care, education, compassion, and uncompromising integrity. We are committed to building long-term relationships with our patients and the community in an environment of honesty, trust, and dignity.</p>' )
					. self::sc( 'owc_ab_pillar', array( 'heading' => 'Our vision' ), '<p class="owc-about-statement">At Optimum Wellness Centres, we are dedicated to providing multidisciplinary healthcare services to help create the healthiest people and communities.</p>' )
					. self::sc( 'owc_ab_pillar', array( 'heading' => 'Our values' ), '<div>
					<p class="owc-about-values-intro">We aim to ensure our daily interactions and decisions always encompass:</p>
					<ul class="owc-about-values">
						<li>Respect and compassion for all</li>
						<li>Integrity in every action we perform</li>
						<li>Commitment to quality, timely, and outcome-based treatments</li>
						<li>Collaboration among health care professionals and institutions</li>
					</ul>
				</div>' )
				),
				self::sc( 'owc_ab_strip', array(), $strip ),
				self::sc(
					'owc_ab_partner',
					array( 'eyebrow' => 'For employers', 'heading' => 'Our Preferred Partner Program', 'copy' => 'Optimum Wellness Centres wants to encourage businesses to invest in their employees&#8217; health and well-being. That is why we created the Preferred Partner Program. Our preferred partners receive 10% off all of our services for their staff and is valid for all services except physiotherapy. In addition, we can create a custom WCB Program for your business with an intention of getting the employee back to work (or modified work) within the earliest possible time. Finally, our post-injury support program helps your injured employee continue their healing process with strengthening, stretching, education, and other tools for them to rejoin your team as a healthy and happy contributor.', 'logos_title' => 'Our preferred partners' ),
					self::sc( 'owc_ab_partner_link', array( 'label' => 'Contact us', 'url' => get_permalink( 41 ), 'arrow' => 'on' ), '' )
					. self::sc( 'owc_ab_partner_link', array( 'label' => '403-555-0100', 'url' => 'tel:403-555-0100', 'arrow' => 'off' ), '' )
				),
				self::sc( 'owc_ab_testimonials', array( 'eyebrow' => 'Testimonials', 'heading' => 'Successful stories' ), '' ),
				self::sc(
					'owc_ed_cta',
					array( 'heading' => 'Ready to feel better?', 'style' => 'owc-about' ),
					self::sc( 'owc_ed_link', array( 'label' => 'Find a clinic', 'url' => get_permalink( 42 ) ) )
					. self::sc( 'owc_ed_link', array( 'label' => 'Meet the team', 'url' => get_permalink( 37 ) ) )
				),
			)
		);
	}


	/** Child rows of the form + details block, from the current defaults. */
	public static function cform_rows() {
		$d    = owc_contact_form_defaults();
		$rows = '';
		foreach ( $d['items'] as $i ) {
			$rows .= self::sc( 'owc_cf_row', array( 'kind' => 'detail', 'label' => $i[1], 'icon' => $i[0] ), $i[2] );
		}
		foreach ( $d['social'] as $name => $x ) {
			$rows .= self::sc( 'owc_cf_row', array( 'kind' => 'social', 'label' => $name, 'url' => $x[0], 'icon' => $x[1] ), '' );
		}
		return $rows;
	}

	public static function cform_attrs() {
		$d = owc_contact_form_defaults();
		return array(
			'form_heading'    => $d['form_heading'],
			'form_id'         => (string) $d['form_id'],
			'details_heading' => $d['details_heading'],
			'details_intro'   => $d['details_intro'],
			'award_src'       => $d['award_src'],
			'award_alt'       => $d['award_alt'],
		);
	}

	private function build_contact() {
		$actions = '';
		foreach ( array(
			array( 'Existing patient', 'Book Appointment (Existing User)', 'https://booking.example.org/' ),
			array( 'New patient', 'Book Appointment (New User)', 'https://booking.example.org/' ),
			array( 'From anywhere', 'Telehealth Options', home_url( '/services/telehealth' ) ),
		) as $a ) {
			$actions .= self::sc( 'owc_ct_action', array( 'kind' => $a[0], 'label' => $a[1], 'url' => $a[2] ), '' );
		}
		$d = owc_contact_form_defaults();
		return self::page_section(
			'owc-contact-page',
			array(
				self::sc( 'owc_ct_hero', array( 'eyebrow' => 'Get in touch', 'title' => 'Contact', 'title_em' => 'us.', 'lede' => 'To book an appointment at any of our locations, please use one of the following options.' ), $actions ),
				self::sc( 'owc_ct_body', array_merge( self::cform_attrs(), array( 'clinic_text' => $d['clinic_text'] ) ), self::cform_rows() ),
			)
		);
	}

	/* ---------------- commands ---------------- */

	/**
	 * Convert a page to Divi content.
	 *
	 * ## OPTIONS
	 *
	 * <page>
	 * : Page key (faq, ...).
	 *
	 * [--dry-run]
	 * : Print the Divi content instead of saving it.
	 *
	 * [--force]
	 * : Rebuild even if the page was already converted.
	 */
	public function convert( $args, $assoc ) {
		list( $key ) = $args;
		if ( ! isset( self::PAGES[ $key ] ) || ! method_exists( $this, "build_{$key}" ) ) {
			WP_CLI::error( "Unknown page '$key'. Known: " . implode( ', ', array_keys( self::PAGES ) ) );
		}
		$id      = self::PAGES[ $key ];
		$post    = get_post( $id );
		$content = $this->{"build_{$key}"}();

		if ( isset( $assoc['dry-run'] ) ) {
			WP_CLI::log( $content );
			return;
		}
		$already = get_post_meta( $id, '_owc_pre_divi_content', true );
		if ( $already && ! isset( $assoc['force'] ) ) {
			WP_CLI::error( "Page $id was already converted. Use --force to rebuild from the code data (overwrites Divi edits)." );
		}
		if ( ! $already ) {
			update_post_meta( $id, '_owc_pre_divi_content', wp_slash( $post->post_content ) );
			update_post_meta( $id, '_owc_pre_divi_builder', (string) get_post_meta( $id, '_et_pb_use_builder', true ) );
		}
		wp_save_post_revision( $id );

		global $wpdb;
		$wpdb->update( $wpdb->posts, array( 'post_content' => $content ), array( 'ID' => $id ) );
		update_post_meta( $id, '_et_pb_use_builder', 'on' );
		update_post_meta( $id, '_et_pb_built_for_post_type', 'page' );
		update_post_meta( $id, '_et_builder_version', 'VB|Divi|4.27.7' );
		update_post_meta( $id, '_et_pb_show_page_creation', 'off' );
		clean_post_cache( $id );
		$this->clear_divi_cache( $id );
		WP_CLI::success( "Page $id ($key) converted: " . strlen( $content ) . ' bytes of Divi content.' );
	}

	/**
	 * Restore a page's pre-conversion content.
	 *
	 * ## OPTIONS
	 *
	 * <page>
	 * : Page key.
	 */
	public function revert( $args ) {
		list( $key ) = $args;
		$id  = self::PAGES[ $key ] ?? 0;
		$old = $id ? get_post_meta( $id, '_owc_pre_divi_content', true ) : '';
		if ( ! $old ) {
			WP_CLI::error( 'Nothing to revert.' );
		}
		wp_save_post_revision( $id );
		global $wpdb;
		$wpdb->update( $wpdb->posts, array( 'post_content' => $old ), array( 'ID' => $id ) );
		update_post_meta( $id, '_et_pb_use_builder', get_post_meta( $id, '_owc_pre_divi_builder', true ) );
		delete_post_meta( $id, '_owc_pre_divi_content' );
		delete_post_meta( $id, '_owc_pre_divi_builder' );
		clean_post_cache( $id );
		$this->clear_divi_cache( $id );
		WP_CLI::success( "Page $id ($key) reverted." );
	}

	private function clear_divi_cache( $id ) {
		if ( class_exists( 'ET_Core_PageResource' ) ) {
			ET_Core_PageResource::remove_static_resources( $id, 'all' );
		}
		if ( function_exists( 'et_core_clear_wp_cache' ) ) {
			et_core_clear_wp_cache( $id );
		}
	}
}

WP_CLI::add_command( 'owc-divi', 'OWC_Divi_Convert_Command' );
