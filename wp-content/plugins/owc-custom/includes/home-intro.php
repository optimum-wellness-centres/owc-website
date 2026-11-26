<?php
defined( 'ABSPATH' ) || exit;

/** Homepage care introduction and first-visit feature. */
function owc_home_intro_shortcode() {
	$booking = 'https://booking.example.org/';
	$images  = get_stylesheet_directory_uri() . '/images/first-visit/';
	$care    = array(
		array( 485, 'Chiropractic', 'Spine & joint care' ),
		array( 595, 'Physiotherapy', 'Strength & mobility' ),
		array( 560, 'Massage therapy', 'Muscle tension & recovery' ),
	);

	ob_start();
	?>
	<div class="owc-care-story">
		<section class="owc-care-intro" aria-labelledby="owc-intro-title">
			<div class="owc-care-intro__lead">
				<h2 id="owc-intro-title">Find your way<br>to feeling better.</h2>
				<a class="owc-care-link" href="<?php echo esc_url( get_permalink( 12 ) ); ?>">Explore all services <span aria-hidden="true">&rarr;</span></a>
			</div>
				<p class="owc-care-intro__welcome">Welcome to Optimum Wellness Centres, your trusted partner for chiropractic, physiotherapy and wellness care. Personalized treatment to help you overcome pain, restore function and feel your best.</p>
			<div class="owc-care-intro__options">
				<nav class="owc-care-services" aria-label="Explore our services">
					<?php foreach ( $care as $index => $service ) : ?>
						<a href="<?php echo esc_url( get_permalink( $service[0] ) ); ?>"<?php echo 0 === $index ? ' class="owc-care-services__primary"' : ''; ?>>
							<span><strong><?php echo esc_html( $service[1] ); ?></strong><small><?php echo esc_html( $service[2] ); ?></small></span>
							<span aria-hidden="true">&rarr;</span>
						</a>
					<?php endforeach; ?>
					<a class="owc-care-services__browse" href="<?php echo esc_url( get_permalink( 12 ) ); ?>"><span><strong>All services</strong></span><span aria-hidden="true">&gt;</span></a>
				</nav>
			</div>
			<section class="owc-care-trust" aria-labelledby="owc-care-trust-title">
				<h3 id="owc-care-trust-title">Why patients choose Optimum</h3>
			<ul class="owc-care-intro__highlights" aria-label="Access to care">
				<li>Same-day appointments</li>
				<li>No referral needed</li>
				<li>Direct billing</li>
				<li>MVA &amp; WCB approved</li>
			</ul>
			<div class="owc-care-trust__rating"><?php echo str_replace( ' Google reviews', ' patient reviews', owc_google_rating_shortcode() ); // Existing maintained rating summary. ?></div>
			<dl class="owc-care-intro__stats" aria-label="Optimum Wellness Centres at a glance">
				<div><dt>Years of care</dt><dd>25+</dd></div>
				<div><dt>Clinics</dt><dd>14</dd></div>
				<div><dt>Patients helped</dt><dd>100,000+</dd></div>
			</dl>
			</section>
		</section>

		<section class="owc-first-visit" aria-labelledby="owc-first-visit-title">
			<figure class="owc-first-visit__image">
				<img src="<?php echo esc_url( $images . 'hands-on-user-selected-1200.webp' ); ?>"
					srcset="<?php echo esc_url( $images . 'hands-on-user-selected-640.webp' ); ?> 640w, <?php echo esc_url( $images . 'hands-on-user-selected-1200.webp' ); ?> 1200w, <?php echo esc_url( $images . 'hands-on-user-selected.webp' ); ?> 1800w"
					sizes="(max-width: 800px) 90vw, (max-width: 1440px) 43vw, 600px" width="1200" height="1496" loading="lazy" decoding="async"
					alt="A clinician providing shoulder care to a patient seated on a padded chiropractic table.">
			</figure>
			<div class="owc-first-visit__content">
				<p class="owc-first-visit__eyebrow">Your first visit</p>
				<h2 id="owc-first-visit-title">Let’s start with<br>what brings you in.</h2>
				<p class="owc-first-visit__lede">You don’t need to have it all figured out before you arrive. We’ll listen to what’s been bothering you, take time to assess it and talk through what happens next.</p>
				<ol class="owc-first-visit__steps">
					<li><h3>Tell us your story</h3><p>Your symptoms, your health history and what you want to get back to doing.</p></li>
					<li><h3>Get a clearer picture</h3><p>Your practitioner will assess your concerns and explain the findings in terms that make sense.</p></li>
					<li><h3>Build your roadmap</h3><p>Talk through the best options, discuss your questions, and make a plan for the future.</p></li>
				</ol>
				<a class="owc-first-visit__prepare" href="<?php echo esc_url( get_permalink( 39 ) ); ?>">What to bring &amp; how to prepare <span aria-hidden="true">&rarr;</span></a>
			</div>
		</section>
		<div class="owc-care-followthrough">
			<p>Coming in for physiotherapy, massage or another service? Your visit will be tailored to the care you’re booking.</p>
			<a class="owc-care-link" href="<?php echo esc_url( get_permalink( 41 ) ); ?>">We can help you choose</a>
		</div>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'owc_home_intro', 'owc_home_intro_shortcode' );
