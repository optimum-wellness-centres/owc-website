<?php
defined( 'ABSPATH' ) || exit;

/**
 * "Careers" page (page ID 44) — [owc_careers_page].
 *
 * Content source: the page's live copy lives in the Theme Builder body layout
 * "Specific Pages: Careers" (post 810), not in the page's own post_content
 * (an older, shorter draft). This rebuilds that layout, verbatim, in the same
 * editorial language as About Us / FAQ:
 *   hero -> Who we are -> event-photo slideshow -> Why join us (4) ->
 *   preceptorship -> Our people (4 testimonials) -> Apply today (+ form).
 *
 * Changes from the source copy:
 *   - the location count reads "12+" ("17 locations" went stale after clinics
 *     left; matches the FAQ's "over a dozen"), and Ontario is no longer mentioned;
 *   - the careers email is written as support@example.org
 *     (the local DB's copy had the dev domain swapped in);
 *   - the four circular Why-join-us icons become numbered rows;
 *   - the Divi contact form is a native form (owc_careers_apply below):
 *     nonce + honeypot + per-IP throttle, mails OWC_CAREERS_EMAIL.
 *
 * Hero: the shared collage hero (includes/collage-hero.php) built from the ten
 * event photos below, repeated to fill the banner. The headshot collage lives
 * on the Our Team page.
 *
 * Slideshow: the gallery's ten attachment IDs below (scroll-snap + a little
 * JS, careers-gallery.js). Visual design: owc-child/careers.css.
 */

const OWC_CAREERS_EMAIL = 'support@example.org';
const OWC_CAREERS_FAX   = '403-555-0100';

// Event/culture/team photos for the hero collage and the slideshow, in display order.
const OWC_CAREERS_GALLERY_IDS = array( 2265, 2736, 2266, 2267, 2272, 2271, 2268, 2274, 2269, 2270, 2273 ); // 2736 = Brentwood Team, 2nd so it shows early in the hero and slideshow

function owc_careers_theme_img( $file, $alt, $class = '' ) {
	$path = get_stylesheet_directory() . '/images/careers/' . $file;
	if ( ! file_exists( $path ) ) {
		return '';
	}
	return '<img class="' . esc_attr( $class ) . '" src="' . esc_url( get_stylesheet_directory_uri() . '/images/careers/' . $file . '?ver=' . filemtime( $path ) ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" decoding="async">';
}

/* ---- application form ------------------------------------------------- */

function owc_careers_form_html() {
	$status = isset( $_GET['careers'] ) ? sanitize_key( wp_unslash( $_GET['careers'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$note   = '';
	if ( 'sent' === $status ) {
		$note = '<p class="owc-careers-note owc-careers-note--ok" role="status">Thanks &mdash; your message is on its way to our careers team.</p>';
	} elseif ( 'error' === $status ) {
		$note = '<p class="owc-careers-note owc-careers-note--err" role="alert">Sorry, that didn&#8217;t send. Please check the fields and try again, or email us directly.</p>';
	}

	ob_start();
	?>
	<form class="owc-careers-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php echo $note; // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<input type="hidden" name="action" value="owc_careers_apply">
		<?php wp_nonce_field( 'owc_careers_apply', 'owc_careers_nonce' ); ?>
		<p class="owc-careers-hp" aria-hidden="true"><label>Leave blank <input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>
		<label>Name <input type="text" name="owc_name" required maxlength="120" autocomplete="name"></label>
		<label>Email address <input type="email" name="owc_email" required maxlength="160" autocomplete="email"></label>
		<label>Message <textarea name="owc_message" rows="5" required maxlength="4000"></textarea></label>
		<button class="owc-careers-btn owc-careers-btn--burgundy" type="submit">Send message <span class="owc-careers-arrow" aria-hidden="true">&rarr;</span></button>
	</form>
	<?php
	return ob_get_clean();
}

function owc_careers_handle_apply() {
	$back = get_permalink( 44 );
	$fail = add_query_arg( 'careers', 'error', $back ) . '#contact';
	$ok   = add_query_arg( 'careers', 'sent', $back ) . '#contact';

	if ( ! isset( $_POST['owc_careers_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['owc_careers_nonce'] ) ), 'owc_careers_apply' ) ) {
		wp_safe_redirect( $fail );
		exit;
	}
	if ( ! empty( $_POST['website'] ) ) { // honeypot: pretend success.
		wp_safe_redirect( $ok );
		exit;
	}

	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key = 'owc_careers_' . md5( $ip );
	if ( get_transient( $key ) ) {
		wp_safe_redirect( $fail );
		exit;
	}

	$name    = sanitize_text_field( wp_unslash( $_POST['owc_name'] ?? '' ) );
	$email   = sanitize_email( wp_unslash( $_POST['owc_email'] ?? '' ) );
	$message = sanitize_textarea_field( wp_unslash( $_POST['owc_message'] ?? '' ) );
	if ( '' === $name || ! is_email( $email ) || '' === $message ) {
		wp_safe_redirect( $fail );
		exit;
	}

	set_transient( $key, 1, 60 );
	$sent = wp_mail(
		OWC_CAREERS_EMAIL,
		'Careers inquiry from ' . $name,
		"Name: {$name}\nEmail: {$email}\n\n{$message}",
		array( 'Reply-To: ' . $name . ' <' . $email . '>' )
	);
	wp_safe_redirect( $sent ? $ok : $fail );
	exit;
}
add_action( 'admin_post_nopriv_owc_careers_apply', 'owc_careers_handle_apply' );
add_action( 'admin_post_owc_careers_apply', 'owc_careers_handle_apply' );

/* ---- page ------------------------------------------------------------- */

function owc_careers_page_shortcode() {
	$arrow  = '<span class="owc-careers-arrow" aria-hidden="true">&rarr;</span>';
	$jobs   = esc_url( home_url( '/indeed/' ) );
	$mailto = 'mailto:' . OWC_CAREERS_EMAIL;

	$practitioners = (int) ( wp_count_posts( 'owc_practitioner' )->publish ?? 0 );

	$slides = '';
	foreach ( OWC_CAREERS_GALLERY_IDS as $gid ) {
		$rel = "/images/careers/event-{$gid}-1100.webp";
		$img = file_exists( get_stylesheet_directory() . $rel )
			? '<img src="' . esc_url( get_stylesheet_directory_uri() . $rel . '?ver=' . filemtime( get_stylesheet_directory() . $rel ) ) . '" alt="' . esc_attr( get_the_title( $gid ) ) . '" loading="lazy" decoding="async">'
			: wp_get_attachment_image( $gid, 'large', false, array( 'loading' => 'lazy', 'decoding' => 'async' ) );
		if ( $img ) {
			$slides .= '<li class="owc-careers-slide">' . $img . '</li>';
		}
	}

	$why = array(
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

	ob_start();
	?>
<div class="owc-careers-page">

	<?php
	echo owc_collage_hero_html( // phpcs:ignore WordPress.Security.EscapeOutput
		array(
			'photos' => owc_collage_attachment_photos( OWC_CAREERS_GALLERY_IDS ),
			'row'    => 230,
			'pos'    => 'center 38%',
			'class'  => 'owc-careers-hero',
			'inner'  => '<p class="owc-collage-eyebrow">Careers</p>'
				. '<h1 class="owc-collage-title">Work where wellness <span>begins.</span></h1>'
				. '<p class="owc-collage-lede">At Optimum Wellness Centres, every role plays a part in helping others thrive. We support your growth while you support the health of your community.</p>'
				. '<p class="owc-collage-actions">'
				. '<a class="owc-careers-btn owc-careers-btn--solid" href="' . $jobs . '">Search jobs ' . $arrow . '</a>'
				. '<a class="owc-careers-btn owc-careers-btn--ghost" href="#apply">Apply today</a>'
				. '</p>',
		)
	);
	?>

	<?php if ( $practitioners ) : ?>
	<section class="owc-careers-stats">
		<div class="owc-careers-container">
			<p><strong><?php echo esc_html( floor( $practitioners / 10 ) * 10 ); ?>+</strong> practitioners</p>
			<p><strong>12+</strong> clinic locations</p>
			<p><strong>25+ years</strong> caring for Albertans</p>
		</div>
	</section>
	<?php endif; ?>

	<section class="owc-careers-who">
		<div class="owc-careers-container">
			<p class="owc-careers-eyebrow">Who we are</p>
			<div class="owc-careers-cols">
				<p>At Optimum Wellness Centres, we&#8217;re proud to be Alberta&#8217;s trusted &ldquo;One-Stop-Shop&rdquo; for health and wellness services, with 12+ locations and growing. We&#8217;re an equal opportunity employer that values diversity, inclusivity, and work-life balance. We believe in leveraging our collective expertise and resources to support your career ambitions while helping you maintain a healthy and rewarding lifestyle.</p>
				<p>We are passionate about delivering exceptional patient care rooted in our shared mission: advancing health and wellness. Our team is made up of talented, motivated individuals who thrive in a collaborative, energetic, and creative environment. We foster a culture of openness, support, and continuous learning.</p>
				<p>Joining Optimum Wellness Centres means more than just having a job; it means being part of a purpose-driven organization that makes a real difference. We help individuals, families, and communities lead healthier lives through innovative and integrated healthcare services.</p>
			</div>
		</div>
	</section>

	<?php if ( $slides ) : ?>
	<section class="owc-careers-gallery" aria-label="Photos of our team at events" data-owc-gallery>
		<ul class="owc-careers-track"><?php echo $slides; // phpcs:ignore WordPress.Security.EscapeOutput ?></ul>
		<div class="owc-careers-gallery-nav">
			<button type="button" class="owc-careers-gallery-btn" data-dir="-1" aria-label="Previous photo">&larr;</button>
			<button type="button" class="owc-careers-gallery-btn" data-dir="1" aria-label="Next photo">&rarr;</button>
		</div>
	</section>
	<?php endif; ?>

	<section class="owc-careers-why">
		<div class="owc-careers-container">
			<p class="owc-careers-eyebrow">Why join us?</p>
			<ol class="owc-careers-reasons">
				<?php foreach ( $why as $i => $w ) : ?>
				<li>
					<span class="owc-careers-num"><?php echo esc_html( sprintf( '%02d', $i + 1 ) ); ?></span>
					<div>
						<h2><?php echo esc_html( $w[0] ); ?></h2>
						<p><?php echo $w[2]; // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
						<a class="owc-careers-link" href="<?php echo esc_url( get_permalink( $w[1] ) ); ?>">Learn more <?php echo $arrow; // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
					</div>
				</li>
				<?php endforeach; ?>
			</ol>
		</div>
	</section>

	<section class="owc-careers-grow" id="contact">
		<div class="owc-careers-container owc-careers-grow-grid">
			<div>
				<p class="owc-careers-eyebrow owc-careers-eyebrow--light">Students &amp; new grads</p>
				<h2 class="owc-careers-heading owc-careers-heading--light">Now hiring chiropractic students and offering preceptorship placements!</h2>
				<p>We are proud to support the next generation of chiropractors. We offer preceptorship placements and hiring opportunities for chiropractic students and recent graduates from both Canadian and U.S. programs. Whether you&#8217;re completing your clinical requirements or launching your career, you&#8217;ll gain hands-on experience in a collaborative, patient-focused environment. Join a team committed to mentorship, continuous learning, and helping you build a strong foundation for long-term success.</p>
			</div>
			<div class="owc-careers-grow-side">
				<?php echo owc_careers_theme_img( 'preceptor.webp', 'Chiropractic graduates tossing their caps', 'owc-careers-photo' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<div class="owc-careers-card">
					<h3>Get in touch</h3>
					<?php echo owc_careers_form_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</div>
			</div>
		</div>
	</section>

	<section class="owc-careers-people">
		<div class="owc-careers-container">
			<p class="owc-careers-eyebrow">Our people</p>
			<div class="owc-careers-people-grid">
				<?php foreach ( $people as $p ) : ?>
				<figure class="owc-careers-person">
					<?php echo owc_careers_theme_img( $p[0], $p[1], 'owc-careers-avatar' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<blockquote><p>&ldquo;<?php echo $p[3]; // phpcs:ignore WordPress.Security.EscapeOutput ?>&rdquo;</p></blockquote>
					<figcaption><strong><?php echo esc_html( $p[1] ); ?></strong><span><?php echo $p[2]; // phpcs:ignore WordPress.Security.EscapeOutput ?></span></figcaption>
				</figure>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<section class="owc-careers-join" id="apply">
		<div class="owc-careers-container owc-careers-join-grid">
			<div>
				<h2 class="owc-careers-heading">Apply today!</h2>
				<p>At Optimum Wellness Centres, our people are our greatest strength. We take pride in a diverse, caring team of health and wellness professionals who bring unique skills and compassion to everything they do. Our culture is shaped by those who join us, and in turn, reflects the values we stand for.</p>
				<p>As a fast-growing, dynamic organization, we&#8217;re always looking for the right individuals to grow with us. If you&#8217;re passionate about helping others and want to be part of a supportive, purpose-driven team, we&#8217;d love to hear from you. Please send your resume, cover letter and any other relevant documents to:</p>
				<p class="owc-careers-contact">
					<a href="<?php echo esc_url( $mailto ); ?>"><?php echo esc_html( OWC_CAREERS_EMAIL ); ?> <?php echo $arrow; // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
					<span>Fax: <?php echo esc_html( OWC_CAREERS_FAX ); ?></span>
				</p>
				<a class="owc-careers-btn owc-careers-btn--outline" href="<?php echo $jobs; // phpcs:ignore WordPress.Security.EscapeOutput ?>">Search jobs <?php echo $arrow; // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			</div>
		</div>
	</section>

</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'owc_careers_page', 'owc_careers_page_shortcode' );
