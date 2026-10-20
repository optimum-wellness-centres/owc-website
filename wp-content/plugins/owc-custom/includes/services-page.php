<?php
defined( 'ABSPATH' ) || exit;

/**
 * "Services" landing page (page ID 12) — [owc_services_page].
 *
 * Replaces 19 hand-built Divi image blurbs (different image sizes/crops,
 * hover-reveal text, a few links pointing at the wrong page, and ~10 of the
 * 29 services missing entirely) with a grid generated from the actual child
 * pages of Services: every published child appears, every tile is the same
 * shape (featured image cropped to 4:3, title + arrow, whole tile is the
 * link, with a short description underneath), and a new service page shows
 * up automatically.
 *
 * The six core services named in the page's own intro line are featured
 * first as larger tiles; everything else follows alphabetically.
 *
 * The page uses its own template (owc-services.php) and the Theme Builder
 * photo-banner body layout is switched off for it (about-page.php filter), so
 * it opens on a type-led header instead of a stock-photo banner.
 *
 * Styles: owc-child/services-page.css (loads on page 12 only).
 */

const OWC_SERVICES_PAGE_ID = 12;

/**
 * Service pages left out of the grid: their pages are redirected to the
 * homepage on the live site (the machines — DRX 9000, MedX, MCU, PrimusRS),
 * i.e. there is no real page to link to. Remove an ID here to list it again
 * (and remove its redirect).
 */
function owc_services_hidden_ids() {
	return array( 539, 564, 573, 600 );
}

/** Core services, in display order (page IDs). */
function owc_services_featured_ids() {
	// Chiropractic, Physiotherapy, Massage Therapy, Acupuncture,
	// Psychological Support, Naturopathic Medicine
	return array( 485, 595, 560, 14, 605, 583 );
}

/**
 * Short description shown under each tile title: the opening one or two
 * sentences of that service's own page, verbatim (the old Services page
 * showed the same copy but cut off mid-sentence). Keyed by page ID. Only
 * stray spaces from the source were cleaned ("T raditional", "Calgary ?") and
 * one typo ("Nathuropaths") fixed. A service with no entry just shows its
 * title. Edit here to change one.
 */
function owc_services_descriptions() {
	return array(
		13   => 'Active release technique (ART) uncovers and addresses issues due to soft tissue injuries. This non-invasive procedure helps the healing process through the use of targeted pressure and movement.',
		14   => 'Acupuncture is a 3,000-year-old technique based on Traditional Chinese Medicine that works to stimulate the balance and flow of Qi (pronounced chee) energy in the body.',
		485  => 'Doctors of chiropractic (chiropractors) are spine and musculoskeletal (MSK) system experts. Our Calgary area chiropractors are specifically trained to diagnose the underlying cause, treat and recommend options to relieve pain, restore mobility and prevent reoccurrence to help you lead a healthy active life.',
		529  => 'If foot pain, heel pain, knee discomfort, or difficulty walking is affecting your daily life, custom orthotics may provide the support and relief you need.',
		560  => 'Massage therapy is the manipulation of the soft tissues in the body to alleviate pain, stiffness, and discomfort. Our Registered massage therapy services near Calgary helps relieve pain associated with overuse of muscles, injury, and chronic pain conditions.',
		568  => 'Medical cannabis can provide relief for people suffering from nausea, pain, and low appetite.',
		578  => 'If you have been in a motor vehicle accident, you may feel the effects for a long time. Pain associated with a collision is common but does not have to be a permanent addition to your life.',
		583  => 'Naturopathic medicine offers a unique blend of modern scientific understanding and time-honored natural therapies to help you achieve optimal health. Naturopathic doctors are primary healthcare providers who believe in your body\'s innate ability to heal.',
		3720 => 'At Optimum Wellness Centres, we take an individualized, multidisciplinary approach to care, helping you reduce discomfort, improve mobility and function, and get back to the activities you enjoy.',
		587  => 'Whether your job involves manual labour or office work, every job places some strain on your body. To maintain a healthy and optimal lifestyle, it’s crucial that you get the appropriate help from trained professionals.',
		591  => 'Not all pelvic floor clinics in Calgary are the same! Optimum Wellness Centres provides unmatched treatment to support pelvic floor rehabilitation due to age, trauma, or post-pregnancy.',
		595  => 'Looking for Physiotherapy in Calgary you can count on to recover from pain and injury, and return to enjoying daily life? Our Calgary area Physiotherapists at Optimum Wellness Centres focus on both prevention and rehabilitation.',
		605  => 'Psychologists are regulated health professionals who provide services including psychotherapy, assessment, diagnosis, consultation, and research of psychological health and problems.',
		609  => 'Scoliosis is a common spinal condition characterized by a sideways curvature of the spine. While often first noticed during childhood or the teenage years, it can affect people of all ages.',
		614  => 'Are you looking for effective pain relief and accelerated healing near Calgary? Shockwave therapy is a cutting-edge treatment that accelerates your body\'s natural healing process.',
		618  => 'We understand that life can be complicated. You may not always have the time or ability to visit any of our locations. That is why we offer telehealth options.',
		622  => 'Optimum Wellness Centres is pleased to provide Traditional Chinese Medicine (TCM) at most of our locations. We use ancient methods developed over thousands of years.',
		627  => 'A workplace injury can make even everyday tasks difficult, but getting the right treatment early can make a significant difference in your recovery.',
		2759 => 'Assisted Stretch Therapy is a customized, hands-on stretching technique performed by our trained professionals in Calgary and surrounding areas, to help improve your flexibility, mobility, posture, and overall physical performance.',
		1673 => 'Cosmetic acupuncture, also known as facial acupuncture, is a non-invasive treatment that helps improve skin health, reduce visible signs of aging, and promote a more youthful, radiant complexion.',
		539  => 'The DRX9000® True Non-Surgical Spinal Decompression® treatment is specifically engineered to provide relief of pain, sciatica, and other symptoms associated with herniated discs, bulging discs, degenerative disc disease, and protruding discs.',
		1672 => 'Unlock your fertility potential with fertility acupuncture in Calgary. This natural, complementary therapy utilizes precise acupuncture points to address various reproductive challenges in both men and women.',
		547  => 'Graston therapy is a treatment that requires the use of an instrument to massage and stimulate your soft tissue. Physiotherapists, chiropractors, and other professionals use this treatment to identify areas of the body with limited mobility and to break down some scar tissue.',
		551  => 'IV vitamin therapy has been around since the 1970s when Dr. John Myers developed the still-popular Myers cocktail. IV vitamin therapy comes with an incredible list of health benefits.',
		3191 => 'At Optimum Wellness Centres, we believe that movement is medicine. Kinesiology is the scientific study of human body movement, focusing on how physical activity and exercise affect our health, performance, and quality of life.',
		556  => 'If you\'re dealing with chronic pain, a sports injury, or a condition that isn\'t healing as quickly as you\'d like, laser therapy may be an effective treatment option.',
		564  => 'The MCU is computerized testing and strengthening rehabilitation device for the neck. It uses the latest technology to gently and effectively help patients to rebuild strength, balance, and range of motion, providing significant and lasting pain relief.',
		573  => 'The MedX is a computerized testing and strengthening rehabilitation device for the low back. Research has shown that for people who suffer from chronic low back pain, the cause is often due to weakness of the small stabilizer muscles of the spine.',
		600  => 'The PrimusRS is a truly amazing therapy device designed to strengthen and rehabilitate almost any joint of the arms and legs.',
	);
}

/**
 * Tile photos that replace the service page's featured image ON THIS LANDING PAGE ONLY (the
 * featured image also drives that page's own banner, which keeps its original). Same photos
 * as the homepage services grid: page ID => either a file in uploads/2025/01/ ('upload:')
 * or one in the theme's images/ folder ('theme:'). Both are versioned by file mtime.
 * Chiropractic 485, Physiotherapy 595, Massage 560, Psychological Support 605,
 * Naturopathic Medicine 583, Custom Orthotics 529, Laser Therapy 556, Cosmetic (facial) Acupuncture 1673, Kinesiology 3191, Medical Cannabis 568.
 */
function owc_services_tile_photo_overrides() {
	return array(
		485 => array( 'upload:services25.jpg', 'Chiropractic adjustment on a treatment table' ),
		595 => array( 'upload:services19.jpg', 'Physiotherapist guiding a resistance-band exercise' ),
		560 => array( 'upload:services26.jpg', 'Massage therapist working on a patient\'s shoulder' ),
		605 => array( 'upload:services12.jpg', 'A counselling session' ),
		583 => array( 'upload:services17.jpg', 'Herbs and a mortar and pestle' ),
		529 => array( 'theme:home-service-orthotics.webp', 'Placing a custom orthotic insole into a shoe' ),
		1673 => array( 'theme:service-cosmetic-acupuncture.webp', 'Facial acupuncture needle placed on the forehead' ),
		3191 => array( 'theme:service-kinesiology.webp', 'Physiotherapist guiding a patient through a dumbbell exercise' ),
		568 => array( 'theme:service-medical-cannabis.webp', 'Close-up of a cannabis plant\'s leaves' ),
		556 => array( 'theme:home-service-laser.webp', 'Laser therapy applied to a knee' ),
	);
}

function owc_services_override_photo_url( $spec ) {
	list( $kind, $file ) = explode( ':', $spec, 2 );
	if ( 'theme' === $kind ) {
		return owc_child_versioned_image( $file );
	}
	$upload = wp_get_upload_dir();
	$path   = $upload['basedir'] . '/2025/01/' . $file;
	return $upload['baseurl'] . '/2025/01/' . $file . ( file_exists( $path ) ? '?ver=' . filemtime( $path ) : '' );
}

function owc_services_tile_image( $page_id ) {
	$overrides = owc_services_tile_photo_overrides();
	if ( isset( $overrides[ $page_id ] ) ) {
		return '<img src="' . esc_url( owc_services_override_photo_url( $overrides[ $page_id ][0] ) ) . '" alt="' . esc_attr( $overrides[ $page_id ][1] ) . '" loading="lazy" decoding="async">';
	}

	if ( has_post_thumbnail( $page_id ) ) {
		return get_the_post_thumbnail( $page_id, 'large', array( 'loading' => 'lazy', 'alt' => '' ) );
	}

	// Neuropathy Treatment has its own hero (not a featured image) — reuse it.
	$neuro = '/images/neuro-hero.webp';
	if ( 'neuropathy-treatment' === get_post_field( 'post_name', $page_id ) && file_exists( get_stylesheet_directory() . $neuro ) ) {
		return '<img src="' . esc_url( get_stylesheet_directory_uri() . $neuro ) . '" alt="" loading="lazy">';
	}

	return '';
}

function owc_services_tile_html( $page, $class = '' ) {
	$title = esc_html( wp_specialchars_decode( get_the_title( $page ) ) );
	$descs = owc_services_descriptions();
	$desc  = isset( $descs[ $page->ID ] ) ? '<span class="owc-svc-desc">' . esc_html( $descs[ $page->ID ] ) . '</span>' : '';

	return '<li class="owc-svc-tile' . ( $class ? ' ' . esc_attr( $class ) : '' ) . '">'
		. '<a href="' . esc_url( get_permalink( $page ) ) . '">'
		. '<span class="owc-svc-photo">' . owc_services_tile_image( $page->ID ) . '</span>'
		. '<span class="owc-svc-name">' . $title
		. '<svg class="owc-svc-arrow" viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false"><path d="M4 12L12 4M5.5 4H12v6.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="square"/></svg>'
		. '</span>' . $desc . '</a></li>';
}

function owc_services_page_shortcode() {
	$pages = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'post_parent'    => OWC_SERVICES_PAGE_ID,
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);

	if ( empty( $pages ) ) {
		return '';
	}

	$hidden = owc_services_hidden_ids();
	$by_id  = array();
	foreach ( $pages as $p ) {
		if ( ! in_array( $p->ID, $hidden, true ) ) {
			$by_id[ $p->ID ] = $p;
		}
	}

	$featured = '';
	foreach ( owc_services_featured_ids() as $id ) {
		if ( isset( $by_id[ $id ] ) ) {
			$featured .= owc_services_tile_html( $by_id[ $id ], 'is-featured' );
			unset( $by_id[ $id ] );
		}
	}

	$rest = '';
	foreach ( $by_id as $p ) {
		$rest .= owc_services_tile_html( $p );
	}

	$book_url = 'https://booking.example.org/';

	// Optional sharp hero photo: drop images/services/services-hero.webp (or
	// .jpg) in the child theme. Nothing is shown until one exists — the old
	// banner (a 1920x500, 40KB strip) was too low-res to look good stretched.
	$hero_img = '';
	foreach ( array( 'webp', 'jpg', 'jpeg' ) as $ext ) {
		$rel = "/images/services/services-hero.{$ext}";
		if ( file_exists( get_stylesheet_directory() . $rel ) ) {
			$hero_img = '<figure class="owc-svc-hero-image"><img src="' . esc_url( get_stylesheet_directory_uri() . $rel . '?ver=' . filemtime( get_stylesheet_directory() . $rel ) ) . '" alt="" decoding="async" fetchpriority="high"></figure>';
			break;
		}
	}

	ob_start();
	?>
<div class="owc-services-page">

	<section class="owc-svc-hero">
		<div class="owc-svc-container">
			<p class="owc-svc-eyebrow">Services</p>
			<div class="owc-svc-intro">
				<h1 class="owc-svc-title">Our Rehabilitation Services in the Calgary Area</h1>
				<div class="owc-svc-intro-copy">
					<p class="owc-svc-sub">Health and Wellness Services &mdash; Calgary, High River, Strathmore, Airdrie</p>
					<p>Optimum Wellness Centres proudly offers wellness and rehabilitation services across the Calgary area to help you feel your best. We offer convenient locations, as well as evening and weekend appointments to ensure barrier free access to rehabilitation services. Whether you are looking to recover from injury, enhance your wellness, or require mental health support, we are here for you!</p>
					<p class="owc-svc-hero-links">
						<a href="<?php echo esc_url( $book_url ); ?>" target="_blank" rel="noopener">Book online <span aria-hidden="true">&rarr;</span></a>
						<a href="<?php echo esc_url( get_permalink( 42 ) ); ?>">Find a clinic <span aria-hidden="true">&rarr;</span></a>
					</p>
				</div>
			</div>
			<?php echo $hero_img; // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</div>
	</section>

	<div class="owc-svc-container owc-svc-main">

		<ul class="owc-svc-grid owc-svc-grid--featured"><?php echo $featured; // phpcs:ignore WordPress.Security.EscapeOutput ?></ul>

		<?php if ( $rest ) : ?>
			<h2 class="owc-svc-more">More services</h2>
			<ul class="owc-svc-grid"><?php echo $rest; // phpcs:ignore WordPress.Security.EscapeOutput ?></ul>
		<?php endif; ?>

		<section class="owc-svc-cta">
			<h2 class="owc-svc-cta-title">Choose Optimum Wellness Centres for an integrative approach to healthcare and rehabilitation!</h2>
			<p class="owc-svc-cta-links">
				<a href="<?php echo esc_url( $book_url ); ?>" target="_blank" rel="noopener">Book online <span aria-hidden="true">&rarr;</span></a>
				<a href="<?php echo esc_url( get_permalink( 42 ) ); ?>">Find a clinic <span aria-hidden="true">&rarr;</span></a>
				<a href="<?php echo esc_url( get_permalink( 37 ) ); ?>">Meet the team <span aria-hidden="true">&rarr;</span></a>
			</p>
		</section>

	</div>

</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'owc_services_page', 'owc_services_page_shortcode' );

/**
 * Service pages whose banner uses a dedicated photo: page ID => [ theme image, CSS background-position ].
 * The banner is Divi's dynamic "featured image" background; swapping it here keeps the shared
 * featured image (other pages use it too) and the database untouched. The position frames the
 * subject in the wide crop.
 */
function owc_service_banner_photos() {
	return array(
		1673 => array( 'service-cosmetic-acupuncture.webp', 'center 50%' ), // Cosmetic (facial) Acupuncture.
		3191 => array( 'service-kinesiology.webp', 'center 45%' ),         // Kinesiology.
		568  => array( 'service-medical-cannabis.webp', 'center 58%' ),     // Medical Cannabis.
	);
}

function owc_service_banner_url( $url, $post ) {
	$photos  = owc_service_banner_photos();
	$post_id = $post ? (int) get_post( $post )->ID : 0;
	if ( isset( $photos[ $post_id ] ) && is_singular( 'page' ) ) {
		return owc_child_versioned_image( $photos[ $post_id ][0] );
	}
	return $url;
}
add_filter( 'post_thumbnail_url', 'owc_service_banner_url', 10, 2 );

add_action(
	'wp_head',
	function () {
		$photos = owc_service_banner_photos();
		$id     = is_page() ? get_queried_object_id() : 0;
		if ( isset( $photos[ $id ] ) ) {
			echo '<style>body.page-id-' . (int) $id . ' .owc-service-hero.et_pb_section{background-position:' . esc_html( $photos[ $id ][1] ) . '!important}</style>' . "\n";
		}
	},
	99
);
