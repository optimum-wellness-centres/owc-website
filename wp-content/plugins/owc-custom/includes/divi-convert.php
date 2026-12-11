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
		'careers' => 44,
		'services' => 12,
		'blogs' => 40,
		'education' => 47,
		'team' => 37,
		'locations' => 42,
		'home' => 9,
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
		return '[et_pb_section fb_built="1" fullwidth="on"' . ( $class ? ' module_class="' . $class . '"' : '' ) . ' _builder_version="4.27.7" _module_preset="default" global_colors_info="{}"]'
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


	private function build_careers() {
		$why    = array(
		array( 'Mission', 2303, 'Be part of a company that puts people first: patients, communities, and team members alike. At Optimum, our mission drives everything we do, from delivering compassionate care to giving back through local initiatives. Join us in making a meaningful difference every day.' ),
		array( 'Benefits', 2312, 'Enjoy the benefits offered at Optimum which support your well-being and financial security, acknowledging the hard work and dedication you bring to our team. We believe that when our team feels valued and cared for, they can do their best work and enjoy a more fulfilling career.' ),
		array( 'Growth', 2319, 'Benefit from the continuous learning and growth opportunities offered by Optimum. We give you the tools, training, and guidance you need to keep moving forward. With opportunities for continuing education, career advancement, and skill-building, we create an environment where your growth is always a priority.' ),
		array( 'Teams', 2325, 'Be part of a welcoming family culture where you&#8217;re more than just a team member. We emphasize teamwork, embrace innovation, and value each person&#8217;s contribution. Optimum celebrates our people and creates a nurturing environment where everyone can flourish.' ),
	);
		$people = array(
		array( 'person-2.webp', '', '', '' ),
		array( 'person-3.webp', '', '', '' ),
		array( 'person-4.webp', '', '', '' ),
		array( 'person-5.webp', '', '', '' ),
	);
		$who = '';
		foreach ( array( 'At Optimum Wellness Centres, we&#8217;re proud to be Alberta&#8217;s trusted &ldquo;One-Stop-Shop&rdquo; for health and wellness services, with 12+ locations and growing. We&#8217;re an equal opportunity employer that values diversity, inclusivity, and work-life balance. We believe in leveraging our collective expertise and resources to support your career ambitions while helping you maintain a healthy and rewarding lifestyle.', 'We are passionate about delivering exceptional patient care rooted in our shared mission: advancing health and wellness. Our team is made up of talented, motivated individuals who thrive in a collaborative, energetic, and creative environment. We foster a culture of openness, support, and continuous learning.', 'Joining Optimum Wellness Centres means more than just having a job; it means being part of a purpose-driven organization that makes a real difference. We help individuals, families, and communities lead healthier lives through innovative and integrated healthcare services.' ) as $para ) {
			$who .= self::sc( 'owc_cr_para', array(), '<p>' . $para . '</p>' );
		}
		$reasons = '';
		foreach ( $why as $w ) {
			$reasons .= self::sc( 'owc_cr_reason', array( 'heading' => $w[0], 'text' => $w[2], 'link_label' => 'Learn more', 'url' => get_permalink( $w[1] ) ), '' );
		}
		$ppl = '';
		foreach ( $people as $pp ) {
			$ppl .= self::sc( 'owc_cr_person', array( 'photo' => $pp[0], 'name' => $pp[1], 'role' => $pp[2], 'quote' => $pp[3] ), '' );
		}
		$stats = self::sc( 'owc_cr_stat', array( 'label' => 'practitioners', 'auto' => 'on' ), '' )
			. self::sc( 'owc_cr_stat', array( 'value' => '12+', 'label' => 'clinic locations' ), '' )
			. self::sc( 'owc_cr_stat', array( 'value' => '25+ years', 'label' => 'caring for Albertans' ), '' );
		$jobs = home_url( '/indeed/' );
		return self::page_section(
			'owc-careers-page',
			array(
				self::sc( 'owc_cr_hero', array( 'eyebrow' => 'Careers', 'title' => 'Work where wellness', 'title_em' => 'begins.', 'lede' => 'At Optimum Wellness Centres, every role plays a part in helping others thrive. We support your growth while you support the health of your community.', 'btn1_label' => 'Search jobs', 'btn1_url' => $jobs, 'btn2_label' => 'Apply today', 'btn2_url' => '#apply', 'gallery_ids' => implode( ',', OWC_CAREERS_GALLERY_IDS ) ), '' ),
				self::sc( 'owc_cr_stats', array(), $stats ),
				self::sc( 'owc_cr_who', array( 'eyebrow' => 'Who we are' ), $who ),
				self::sc( 'owc_cr_gallery', array( 'gallery_ids' => implode( ',', OWC_CAREERS_GALLERY_IDS ) ), '' ),
				self::sc( 'owc_cr_why', array( 'eyebrow' => 'Why join us?' ), $reasons ),
				self::sc( 'owc_cr_grow', array( 'eyebrow' => 'Students &amp; new grads', 'heading' => 'Now hiring chiropractic students and offering preceptorship placements!', 'copy' => 'We are proud to support the next generation of chiropractors. We offer preceptorship placements and hiring opportunities for chiropractic students and recent graduates from both Canadian and U.S. programs. Whether you&#8217;re completing your clinical requirements or launching your career, you&#8217;ll gain hands-on experience in a collaborative, patient-focused environment. Join a team committed to mentorship, continuous learning, and helping you build a strong foundation for long-term success.', 'photo' => 'preceptor.webp', 'photo_alt' => 'Chiropractic graduates tossing their caps', 'card_heading' => 'Get in touch' ), '' ),
				self::sc( 'owc_cr_people', array( 'eyebrow' => 'Our people' ), $ppl ),
				self::sc( 'owc_cr_join', array( 'heading' => 'Apply today!', 'copy' => 'At Optimum Wellness Centres, our people are our greatest strength. We take pride in a diverse, caring team of health and wellness professionals who bring unique skills and compassion to everything they do. Our culture is shaped by those who join us, and in turn, reflects the values we stand for.' . "\n\n" . 'As a fast-growing, dynamic organization, we&#8217;re always looking for the right individuals to grow with us. If you&#8217;re passionate about helping others and want to be part of a supportive, purpose-driven team, we&#8217;d love to hear from you. Please send your resume, cover letter and any other relevant documents to:', 'email' => OWC_CAREERS_EMAIL, 'fax' => OWC_CAREERS_FAX, 'btn_label' => 'Search jobs', 'btn_url' => $jobs ), '' ),
			)
		);
	}


	private function build_services() {
		$book = 'https://booking.example.org/';
		$hero_links = self::sc( 'owc_sv_link', array( 'label' => 'Book online', 'url' => $book, 'new_tab' => 'on' ), '' )
			. self::sc( 'owc_sv_link', array( 'label' => 'Find a clinic', 'url' => get_permalink( 42 ), 'new_tab' => 'off' ), '' );
		$items = '';
		foreach ( owc_services_descriptions() as $pid => $text ) {
			$items .= self::sc( 'owc_sv_item', array( 'kind' => 'desc', 'page_id' => (string) $pid, 'label' => wp_specialchars_decode( get_the_title( $pid ) ), 'text' => $text ), '' );
		}
		$items .= self::sc( 'owc_sv_item', array( 'kind' => 'link', 'label' => 'Book online', 'url' => $book, 'new_tab' => 'on' ), '' )
			. self::sc( 'owc_sv_item', array( 'kind' => 'link', 'label' => 'Find a clinic', 'url' => get_permalink( 42 ), 'new_tab' => 'off' ), '' )
			. self::sc( 'owc_sv_item', array( 'kind' => 'link', 'label' => 'Meet the team', 'url' => get_permalink( 37 ), 'new_tab' => 'off' ), '' );
		return self::page_section(
			'owc-services-page',
			array(
				self::sc( 'owc_sv_hero', array( 'eyebrow' => 'Services', 'title' => 'Our Rehabilitation Services in the Calgary Area', 'sub' => 'Health and Wellness Services &mdash; Calgary, High River, Strathmore, Airdrie', 'copy' => 'Optimum Wellness Centres proudly offers wellness and rehabilitation services across the Calgary area to help you feel your best. We offer convenient locations, as well as evening and weekend appointments to ensure barrier free access to rehabilitation services. Whether you are looking to recover from injury, enhance your wellness, or require mental health support, we are here for you!' ), $hero_links ),
				self::sc(
					'owc_sv_main',
					array(
						'more_heading' => 'More services',
						'cta_title'    => 'Choose Optimum Wellness Centres for an integrative approach to healthcare and rehabilitation!',
						'featured'     => implode( ',', owc_services_featured_ids() ),
						'hidden'       => implode( ',', owc_services_hidden_ids() ),
					),
					$items
				),
			)
		);
	}


	private function build_blogs() {
		return self::page_section( 'owc-blogs-page', array( self::sc( 'owc_blogs_list', owc_blogs_page_defaults(), '' ) ) );
	}

	private function build_education() {
		return self::page_section( 'owc-blogs-page owc-education-page', array( self::sc( 'owc_edu_list', owc_patient_education_page_defaults(), '' ) ) );
	}


	private function build_team() {
		return self::page_section(
			'',
			array(
				self::sc( 'owc_team_hero_mod', owc_team_hero_defaults(), '' ),
				self::sc( 'owc_breadcrumb_mod', array(), '' ),
				self::sc( 'owc_clinic_directory_mod', array(), '' ),
			)
		);
	}

	private function build_locations() {
		return self::page_section(
			'owc-locations-flow',
			array(
				self::sc( 'owc_breadcrumb_mod', array(), '' ),
				self::sc( 'owc_locations_mod', owc_locations_directory_defaults(), '' ),
			)
		);
	}


	/** Inner HTML of a DOM node. */
	private static function inner( $doc, $node ) {
		$h = '';
		foreach ( $node->childNodes as $c ) {
			$h .= $doc->saveHTML( $c );
		}
		return trim( $h );
	}

	private function build_home() {
		// Source of truth: the homepage exactly as visitors see it today (assembled by owc_homepage_refresh()).
		$res = wp_remote_get( add_query_arg( 'owc_src', time(), home_url( '/' ) ), array( 'timeout' => 60, 'sslverify' => false ) );
		$raw = wp_remote_retrieve_body( $res );
		if ( false === strpos( $raw, '<div class="owc-homepage">' ) ) {
			WP_CLI::error( 'Could not read the assembled homepage (already converted?).' );
		}
		$doc = new DOMDocument();
		libxml_use_internal_errors( true );
		$doc->loadHTML( '<?xml encoding="utf-8" ?>' . $raw, LIBXML_NONET );
		libxml_clear_errors();
		$x   = new DOMXPath( $doc );
		$one = static function ( $q, $ctx = null ) use ( $x ) {
			$n = $x->query( $q, $ctx )->item( 0 );
			if ( ! $n ) {
				WP_CLI::error( "Homepage element not found: $q" );
			}
			return $n;
		};
		$cls = static fn( $c ) => '[contains(concat(" ", normalize-space(@class), " "), " ' . $c . ' ")]';
		$txt = static fn( $n ) => trim( preg_replace( '/\s+/u', ' ', $n->textContent ) );

		// Hero: the code defaults (that is what renders today).
		$slides = '';
		$theme  = get_stylesheet_directory_uri() . '/';
		foreach ( owc_home_hero_default_slots() as $slot ) {
			foreach ( $slot['media'] as $i => $m ) {
				foreach ( array( 'src', 'poster' ) as $k ) {
					if ( ! empty( $m[ $k ] ) ) {
						$slot['media'][ $i ][ $k ] = str_replace( $theme, '', $m[ $k ] );
					}
				}
			}
			$slides .= self::sc(
				'owc_hp_slide',
				array(
					'heading'      => $slot['heading_html'] ?? $slot['heading'],
					'description'  => $slot['description'],
					'media'        => wp_json_encode( $slot['media'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ),
					'mobile'       => $slot['mobile'] ?? '',
					'mobile_order' => isset( $slot['mobile_order'] ) ? (string) $slot['mobile_order'] : '',
				),
				''
			);
		}
		$hero = self::sc( 'owc_hp_hero', array( 'eyebrow' => 'Optimum Wellness Centres', 'btn1_label' => 'Book an appointment', 'btn1_url' => 'https://booking.example.org/', 'btn2_label' => 'Find a clinic', 'btn2_url' => '/locations/' ), $slides );

		// Intro: the code defaults.
		$d     = owc_home_intro_defaults();
		$items = '';
		foreach ( $d['care'] as $c ) {
			$items .= self::sc( 'owc_hp_item', array( 'kind' => 'care', 'url' => $c[0], 'title' => $c[1], 'text' => $c[2] ), '' );
		}
		foreach ( $d['highlights'] as $h ) {
			$items .= self::sc( 'owc_hp_item', array( 'kind' => 'highlight', 'title' => $h ), '' );
		}
		foreach ( $d['stats'] as $st ) {
			$items .= self::sc( 'owc_hp_item', array( 'kind' => 'stat', 'title' => $st[0], 'text' => $st[1] ), '' );
		}
		foreach ( $d['fv_steps'] as $st ) {
			$items .= self::sc( 'owc_hp_item', array( 'kind' => 'step', 'title' => $st[0], 'text' => $st[1] ), '' );
		}
		$intro_attrs = array();
		foreach ( array( 'heading', 'explore_label', 'welcome', 'browse_label', 'trust_title', 'fv_eyebrow', 'fv_title', 'fv_lede', 'fv_prepare', 'follow_text', 'follow_link' ) as $k ) {
			$intro_attrs[ $k ] = $d[ $k ];
		}
		$intro = self::sc( 'owc_hp_intro', $intro_attrs, $items );

		// Reviews.
		$rv      = $one( '//section' . $cls( 'owc-hp-reviews' ) );
		$widget  = preg_match( '/\[trustindex[^\]]*\]/', get_post_field( 'post_content', 9 ), $wm ) ? $wm[0] : '';
		$rv_link = $one( './/a' . $cls( 'owc-hp-link' ), $rv );
		$reviews = self::sc(
			'owc_hp_reviews',
			array(
				'title'      => $txt( $one( './/h2', $rv ) ),
				'subtitle'   => $txt( $one( './/div' . $cls( 'owc-hp-review-title' ) . '/p', $rv ) ),
				'link_label' => trim( str_replace( '→', '', $txt( $rv_link ) ) ),
				'link_url'   => $rv_link->getAttribute( 'href' ),
				'widget'     => $widget,
			),
			''
		);

		// Services directory.
		$dir   = $one( '//section' . $cls( 'owc-home-directory-modern' ) );
		$links = '';
		foreach ( $x->query( './/section' . $cls( 'owc-directory-group' ), $dir ) as $g ) {
			$label = $txt( $one( './/h3', $g ) );
			foreach ( $x->query( './/li/a', $g ) as $a ) {
				$links .= self::sc( 'owc_hp_item', array( 'kind' => 'dirlink', 'group' => $label, 'title' => $txt( $a ), 'url' => $a->getAttribute( 'href' ) ), '' );
			}
		}
		$photo_id = preg_match( '/wp-image-(\d+)/', $doc->saveHTML( $dir ), $pm ) ? $pm[1] : '';
		$directory = self::sc( 'owc_hp_directory', array( 'title' => self::inner( $doc, $one( './/h2', $dir ) ), 'photo_id' => $photo_id ), $links );

		// Injuries.
		$inj  = $one( '//section' . $cls( 'owc-hp-injuries' ) );
		$btn  = $one( './/a' . $cls( 'owc-btn' ), $inj );
		$opts = '';
		foreach ( $x->query( './/div' . $cls( 'owc-hp-injury-options' ) . '/a', $inj ) as $a ) {
			$opts .= self::sc( 'owc_hp_item', array( 'kind' => 'option', 'title' => $txt( $one( './strong', $a ) ), 'text' => $txt( $one( './span[1]', $a ) ), 'url' => $a->getAttribute( 'href' ) ), '' );
		}
		$injuries = self::sc(
			'owc_hp_injuries',
			array(
				'heading'   => self::inner( $doc, $one( './/h2', $inj ) ),
				'text'      => $txt( $one( './/div[1]/p', $inj ) ),
				'btn_label' => $txt( $btn ),
				'btn_url'   => $btn->getAttribute( 'href' ),
			),
			$opts
		);

		$journal = self::sc( 'owc_hp_journal', array( 'heading' => 'From the journal', 'all_label' => 'All articles' ), '' );

		// FAQ.
		$faq   = $one( '//section' . $cls( 'owc-hp-faq' ) );
		$fi    = $one( './/div' . $cls( 'owc-hp-faq-intro' ), $faq );
		$fl    = $x->query( './a' . $cls( 'owc-hp-link' ), $fi )->item( 0 );
		$ml    = $one( './/div' . $cls( 'owc-hp-map-panel' ) . '/a', $fi );
		$qs    = '';
		foreach ( $x->query( './/div' . $cls( 'owc-hp-questions' ) . '/details', $faq ) as $det ) {
			$sum = $one( './summary', $det );
			$q   = '';
			foreach ( $sum->childNodes as $c ) {
				if ( XML_TEXT_NODE === $c->nodeType ) {
					$q .= $c->nodeValue;
				}
			}
			$qs .= self::sc( 'owc_hp_item', array( 'kind' => 'question', 'title' => trim( $q ) ), self::inner( $doc, $one( './/div' . $cls( 'owc-hp-answer' ), $det ) ) );
		}
		$faq_mod = self::sc(
			'owc_hp_faq',
			array(
				'heading'        => self::inner( $doc, $one( './/h2', $fi ) ),
				'text'           => $txt( $one( './p', $fi ) ),
				'link_label'     => trim( str_replace( '→', '', $txt( $fl ) ) ),
				'link_url'       => $fl->getAttribute( 'href' ),
				'map_link_label' => trim( str_replace( '→', '', $txt( $ml ) ) ),
				'map_link_url'   => $ml->getAttribute( 'href' ),
			),
			$qs
		);

		// Booking + form.
		$ct   = $one( '//section' . $cls( 'owc-hp-contact' ) );
		$rows = '';
		foreach ( $x->query( './/ul' . $cls( 'owc-hp-booking-options' ) . '/li/a', $ct ) as $a ) {
			$rows .= self::sc( 'owc_cf_row', array( 'kind' => 'booking', 'icon' => $txt( $one( './span[1]', $a ) ), 'label' => $txt( $one( './span[2]', $a ) ), 'url' => $a->getAttribute( 'href' ) ), '' );
		}
		$rows   .= self::cform_rows();
		$contact = self::sc(
			'owc_hp_contact',
			array_merge(
				array(
					'heading' => self::inner( $doc, $one( './/h2', $ct ) ),
					'text'    => $txt( $one( './/div' . $cls( 'owc-hp-section-head' ) . '/div/p', $ct ) ),
				),
				self::cform_attrs()
			),
			$rows
		);

		return self::page_section( 'owc-homepage', array( $hero, $intro, $reviews, $directory, $injuries, $journal, $faq_mod, $contact ) );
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


	/**
	 * Create (or refresh) the Divi Library item holding the shared service-page wording.
	 *
	 * [--force]
	 * : Overwrite an existing item with the code defaults.
	 */
	public function service_sections( $args, $assoc ) {
		$existing = get_page_by_path( 'owc-service-page-sections', OBJECT, 'et_pb_layout' );
		if ( $existing && ! isset( $assoc['force'] ) ) {
			WP_CLI::error( "Library item exists (ID {$existing->ID}). Use --force to reset it to the defaults." );
		}
		$content = '[et_pb_section fb_built="1" fullwidth="on" _builder_version="4.27.7" _module_preset="default" global_colors_info="{}"]'
			. self::sc( 'owc_svc_settings', owc_svc_text_defaults(), '' ) . '[/et_pb_section]';
		$data = array(
			'post_type'    => 'et_pb_layout',
			'post_status'  => 'publish',
			'post_title'   => 'Service pages: shared sections',
			'post_name'    => 'owc-service-page-sections',
			'post_content' => $content,
		);
		if ( $existing ) {
			$data['ID'] = $existing->ID;
		}
		$id = wp_slash( $data ) ? wp_insert_post( wp_slash( $data ), true ) : 0;
		if ( is_wp_error( $id ) || ! $id ) {
			WP_CLI::error( 'Could not save the library item.' );
		}
		wp_set_object_terms( $id, 'layout', 'layout_type' );
		update_post_meta( $id, '_et_pb_use_builder', 'on' );
		update_post_meta( $id, '_et_pb_built_for_post_type', 'page' );
		WP_CLI::success( "Library item {$id}: Divi > Divi Library > \"Service pages: shared sections\"." );
	}

	/**
	 * Store each service page's finished layout as Divi modules (see divi-specs/service-pages.php).
	 *
	 * The page's text stays in its own Divi text modules (with the same clean-up the
	 * page has been shown with), and the generated parts become OWC modules. The
	 * render-time rewrites then skip the page. Original content is kept in post meta
	 * `_owc_pre_svc_content`; `wp owc-divi unconvert-services` restores it.
	 *
	 * [--ids=<ids>]
	 * : Comma-separated page IDs (default: every service page built with Divi).
	 *
	 * [--dry-run]
	 * : Write the new content to /tmp/owc-svc-<id>.txt instead of saving.
	 *
	 * [--force]
	 * : Rebuild pages already converted (from their ORIGINAL content: overwrites Divi edits).
	 *
	 * [--nav-gap=<gap>]
	 * : Empty-paragraph spacing the page's "On this page" bar had: both (default), before or none.
	 *
	 * @subcommand convert-services
	 */
	public function convert_services( $args, $assoc ) {
		$ids = isset( $assoc['ids'] ) ? array_map( 'intval', explode( ',', $assoc['ids'] ) ) : get_posts( array( 'post_type' => 'page', 'post_status' => 'any', 'post_parent' => OWC_SVC_PARENT_ID, 'fields' => 'ids', 'numberposts' => -1 ) );
		foreach ( $ids as $id ) {
			$post = get_post( $id );
			if ( ! $post || OWC_SVC_PARENT_ID !== (int) $post->post_parent ) {
				WP_CLI::warning( "$id: not a service page, skipped." );
				continue;
			}
			$baked = get_post_meta( $id, '_owc_svc_baked', true );
			if ( $baked && ! isset( $assoc['force'] ) ) {
				WP_CLI::log( "$id {$post->post_name}: already converted, skipped." );
				continue;
			}
			$orig = $baked ? (string) get_post_meta( $id, '_owc_pre_svc_content', true ) : $post->post_content;
			if ( false === strpos( $orig, '[et_pb_section' ) ) {
				WP_CLI::log( "$id {$post->post_name}: not a Divi page, skipped." );
				continue;
			}
			$GLOBALS['owc_svc_baking']   = true;
			$gap                         = $assoc['nav-gap'] ?? 'both';
			$GLOBALS['owc_svc_nav_gaps'] = array( 'none' === $gap ? 'off' : 'on', 'both' === $gap ? 'on' : 'off' );
			$c = owc_services_grid_replace_block( $orig );
			if ( false !== strpos( $orig, '<strong>AND MUCH MORE</strong>' ) && false !== strpos( $c, 'column_structure="' ) ) {
				$c = owc_service_intro_layout_apply( $c );
			}
			$c = owc_svc_redesign( $c, $id );
			unset( $GLOBALS['owc_svc_baking'], $GLOBALS['owc_svc_nav_gaps'] );
			if ( false !== strpos( $c, '[owc_svc_part' ) ) {
				WP_CLI::warning( "$id: leftover render-time part, skipped." );
				continue;
			}
			if ( isset( $assoc['dry-run'] ) ) {
				file_put_contents( "/tmp/owc-svc-{$id}.txt", $c );
				WP_CLI::log( "$id {$post->post_name}: " . strlen( $orig ) . ' -> ' . strlen( $c ) . " bytes (dry run, /tmp/owc-svc-{$id}.txt)" );
				continue;
			}
			if ( ! $baked ) {
				update_post_meta( $id, '_owc_pre_svc_content', wp_slash( $orig ) );
			}
			wp_save_post_revision( $id );
			global $wpdb;
			$wpdb->update( $wpdb->posts, array( 'post_content' => $c ), array( 'ID' => $id ) );
			update_post_meta( $id, '_owc_svc_baked', '1' );
			update_post_meta( $id, '_et_pb_use_builder', 'on' );
			clean_post_cache( $id );
			$this->clear_divi_cache( $id );
			WP_CLI::success( "$id {$post->post_name}: converted (" . strlen( $c ) . ' bytes).' );
		}
	}

	/**
	 * Restore service pages to their content from before convert-services.
	 *
	 * [--ids=<ids>]
	 * : Comma-separated page IDs (default: every converted service page).
	 *
	 * @subcommand unconvert-services
	 */
	public function unconvert_services( $args, $assoc ) {
		$ids = isset( $assoc['ids'] ) ? array_map( 'intval', explode( ',', $assoc['ids'] ) ) : get_posts( array( 'post_type' => 'page', 'post_status' => 'any', 'meta_key' => '_owc_svc_baked', 'fields' => 'ids', 'numberposts' => -1 ) );
		global $wpdb;
		foreach ( $ids as $id ) {
			$old = (string) get_post_meta( $id, '_owc_pre_svc_content', true );
			if ( '' === $old ) {
				WP_CLI::warning( "$id: nothing to restore." );
				continue;
			}
			wp_save_post_revision( $id );
			$wpdb->update( $wpdb->posts, array( 'post_content' => $old ), array( 'ID' => $id ) );
			delete_post_meta( $id, '_owc_svc_baked' );
			delete_post_meta( $id, '_owc_pre_svc_content' );
			clean_post_cache( $id );
			$this->clear_divi_cache( $id );
			WP_CLI::success( "$id restored." );
		}
	}

	/**
	 * Clinic pages (children of Our Team) are drawn by the Theme Builder body layout
	 * 824 (clinic hero, clinic header, team grid), which had no Post Content area:
	 * anything added to a clinic page in Divi never showed. This appends a full-width
	 * Post Content section at the end of that layout, so each clinic page can carry
	 * its own Divi sections (e.g. local copy) below the team. Clinic pages with no
	 * content of their own look exactly as before. Empty leftover sections on clinic
	 * pages are cleared so they can't add blank space.
	 *
	 * [--revert]
	 * : Restore layout 824 and the cleared pages.
	 *
	 * @subcommand clinic-content-area
	 */
	public function clinic_content_area( $args, $assoc ) {
		global $wpdb;
		$layout = 824;
		$kids   = get_posts( array( 'post_type' => 'page', 'post_status' => 'any', 'post_parent' => 37, 'fields' => 'ids', 'numberposts' => -1 ) );
		if ( isset( $assoc['revert'] ) ) {
			$old = (string) get_post_meta( $layout, '_owc_pre_content_area', true );
			if ( '' !== $old ) {
				$wpdb->update( $wpdb->posts, array( 'post_content' => $old ), array( 'ID' => $layout ) );
				delete_post_meta( $layout, '_owc_pre_content_area' );
			}
			foreach ( $kids as $id ) {
				$was = get_post_meta( $id, '_owc_pre_content_area', true );
				if ( '' !== (string) $was ) {
					$wpdb->update( $wpdb->posts, array( 'post_content' => $was ), array( 'ID' => $id ) );
					delete_post_meta( $id, '_owc_pre_content_area' );
					clean_post_cache( $id );
				}
			}
			clean_post_cache( $layout );
			$this->clear_divi_cache( 'all' );
			WP_CLI::success( 'Reverted.' );
			return;
		}
		$content = (string) get_post_field( 'post_content', $layout );
		if ( false !== strpos( $content, 'owc-clinic-page-content' ) ) {
			WP_CLI::log( 'Layout 824 already has the content area.' );
		} else {
			update_post_meta( $layout, '_owc_pre_content_area', wp_slash( $content ) );
			$content .= '[et_pb_section fb_built="1" fullwidth="on" module_class="owc-clinic-page-content" _builder_version="4.27.7" _module_preset="default" global_colors_info="{}" theme_builder_area="et_body_layout"]'
				. '[et_pb_fullwidth_post_content _builder_version="4.27.7" _module_preset="default" global_colors_info="{}" theme_builder_area="et_body_layout"][/et_pb_fullwidth_post_content]'
				. '[/et_pb_section]';
			$wpdb->update( $wpdb->posts, array( 'post_content' => $content ), array( 'ID' => $layout ) );
			clean_post_cache( $layout );
			WP_CLI::success( 'Layout 824: Post Content section added.' );
		}
		foreach ( $kids as $id ) {
			$c = (string) get_post_field( 'post_content', $id );
			// Only sections with nothing inside them (no rows, modules or text).
			$stripped = trim( preg_replace( '#\[et_pb_section\b[^\]]*\]\s*\[/et_pb_section\]#', '', $c ) );
			if ( '' !== trim( $c ) && '' === $stripped ) {
				update_post_meta( $id, '_owc_pre_content_area', wp_slash( $c ) );
				$wpdb->update( $wpdb->posts, array( 'post_content' => '' ), array( 'ID' => $id ) );
				clean_post_cache( $id );
				WP_CLI::log( "Page $id: empty leftover section cleared." );
			} elseif ( '' !== trim( $c ) ) {
				WP_CLI::warning( "Page $id has its own content; it will now show below the team: " . substr( $c, 0, 120 ) );
			}
		}
		$this->clear_divi_cache( 'all' );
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
