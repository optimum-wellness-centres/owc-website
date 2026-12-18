<?php
defined( 'ABSPATH' ) || exit;

/** Homepage care introduction and first-visit feature. */
function owc_home_intro_defaults() {
	return array(
		'heading'       => 'Find your way<br>to feeling better.',
		'explore_label' => 'Explore all services',
		'welcome'       => 'Welcome to Optimum Wellness Centres, your trusted partner for chiropractic, physiotherapy and wellness care. Personalized treatment to help you overcome pain, restore function and feel your best.',
		'care'          => array(
			array( get_permalink( 485 ), 'Chiropractic', 'Spine & joint care' ),
			array( get_permalink( 595 ), 'Physiotherapy', 'Strength & mobility' ),
			array( get_permalink( 560 ), 'Massage therapy', 'Muscle tension & recovery' ),
		),
		'browse_label'  => 'All services',
		'trust_title'   => 'Why patients choose Optimum',
		'highlights'    => array( 'Same-day appointments', 'No referral needed', 'Direct billing', 'MVA &amp; WCB approved' ),
		'stats'         => array( array( 'Years of care', '25+' ), array( 'Clinics', '14' ), array( 'Patients helped', '100,000+' ) ),
		'fv_eyebrow'    => 'Your first visit',
		'fv_title'      => 'Let’s start with<br>what brings you in.',
		'fv_lede'       => 'You don’t need to have it all figured out before you arrive. We’ll listen to what’s been bothering you, take time to assess it and talk through what happens next.',
		'fv_steps'      => array(
			array( 'Tell us your story', 'Your symptoms, your health history and what you want to get back to doing.' ),
			array( 'Get a clearer picture', 'Your practitioner will assess your concerns and explain the findings in terms that make sense.' ),
			array( 'Build your roadmap', 'Talk through the best options, discuss your questions, and make a plan for the future.' ),
		),
		'fv_prepare'    => 'What to bring &amp; how to prepare',
		'follow_text'   => 'Coming in for physiotherapy, massage or another service? Your visit will be tailored to the care you’re booking.',
		'follow_link'   => 'We can help you choose',
		// Heading levels (SEO), editable in the Divi module. 'p' = plain text, no heading.
		'heading_tag'   => 'h2',
		'care_tag'      => 'strong',
		'trust_tag'     => 'h3',
		'fv_tag'        => 'h2',
		'step_tag'      => 'h3',
	);
}

/** A heading level from the module, limited to $allowed; falls back to the default. */
function owc_home_tag( $tag, $allowed, $default ) {
	$tag = strtolower( trim( (string) $tag ) );
	return in_array( $tag, $allowed, true ) ? $tag : $default;
}

function owc_home_intro_shortcode( $o = array() ) {
	$o       = array_merge( owc_home_intro_defaults(), array_filter( (array) $o, static fn( $x ) => '' !== $x && array() !== $x ) );
	$k       = static fn( $x ) => wp_kses_post( $x );
	$booking = 'https://booking.example.org/';
	$images  = get_stylesheet_directory_uri() . '/images/first-visit/';
	$care    = $o['care'];
	$levels  = array( 'h2', 'h3', 'h4', 'p' );
	$t_head  = owc_home_tag( $o['heading_tag'], $levels, 'h2' );
	$t_care  = owc_home_tag( $o['care_tag'], array( 'strong', 'h3', 'h4' ), 'strong' );
	$t_trust = owc_home_tag( $o['trust_tag'], $levels, 'h3' );
	$t_fv    = owc_home_tag( $o['fv_tag'], $levels, 'h2' );
	$t_step  = owc_home_tag( $o['step_tag'], array( 'h3', 'h4', 'strong' ), 'h3' );

	ob_start();
	?>
	<div class="owc-care-story">
		<section class="owc-care-intro" aria-labelledby="owc-intro-title">
			<div class="owc-care-intro__lead">
				<<?php echo $t_head; ?> id="owc-intro-title" class="owc-hp-h2"><?php echo $k( $o['heading'] ); ?></<?php echo $t_head; ?>>
				<a class="owc-care-link" href="<?php echo esc_url( get_permalink( 12 ) ); ?>"><?php echo $k( $o['explore_label'] ); ?> <span aria-hidden="true">&rarr;</span></a>
			</div>
				<p class="owc-care-intro__welcome"><?php echo $k( $o['welcome'] ); ?></p>
			<div class="owc-care-intro__options">
				<nav class="owc-care-services" aria-label="Explore our services">
					<?php foreach ( $care as $index => $service ) : ?>
						<a href="<?php echo esc_url( $service[0] ); ?>"<?php echo 0 === $index ? ' class="owc-care-services__primary"' : ''; ?>>
							<span><<?php echo $t_care; ?> class="owc-hp-strong"><?php echo esc_html( $service[1] ); ?></<?php echo $t_care; ?>><small><?php echo esc_html( $service[2] ); ?></small></span>
							<span aria-hidden="true">&rarr;</span>
						</a>
					<?php endforeach; ?>
					<a class="owc-care-services__browse" href="<?php echo esc_url( get_permalink( 12 ) ); ?>"><span><strong><?php echo $k( $o['browse_label'] ); ?></strong></span><span aria-hidden="true">&gt;</span></a>
				</nav>
			</div>
			<section class="owc-care-trust" aria-labelledby="owc-care-trust-title">
				<<?php echo $t_trust; ?> id="owc-care-trust-title" class="owc-hp-h3"><?php echo $k( $o['trust_title'] ); ?></<?php echo $t_trust; ?>>
			<ul class="owc-care-intro__highlights" aria-label="Access to care"><?php foreach ( $o['highlights'] as $h ) : ?>
				<li><?php echo $k( $h ); ?></li>
			<?php endforeach; ?>
			</ul>
			<div class="owc-care-trust__rating"><?php echo str_replace( ' Google reviews', ' patient reviews', owc_google_rating_shortcode() ); // Existing maintained rating summary. ?></div>
			<dl class="owc-care-intro__stats" aria-label="Optimum Wellness Centres at a glance"><?php foreach ( $o['stats'] as $st ) : ?>
				<div><dt><?php echo $k( $st[0] ); ?></dt><dd><?php echo $k( $st[1] ); ?></dd></div>
			<?php endforeach; ?>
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
				<p class="owc-first-visit__eyebrow"><?php echo $k( $o['fv_eyebrow'] ); ?></p>
				<<?php echo $t_fv; ?> id="owc-first-visit-title" class="owc-hp-h2"><?php echo $k( $o['fv_title'] ); ?></<?php echo $t_fv; ?>>
				<p class="owc-first-visit__lede"><?php echo $k( $o['fv_lede'] ); ?></p>
				<ol class="owc-first-visit__steps">
					<?php foreach ( $o['fv_steps'] as $step ) : ?><li><<?php echo $t_step; ?> class="owc-hp-h3"><?php echo $k( $step[0] ); ?></<?php echo $t_step; ?>><p><?php echo $k( $step[1] ); ?></p></li>
					<?php endforeach; ?>
				</ol>
				<a class="owc-first-visit__prepare" href="<?php echo esc_url( get_permalink( 39 ) ); ?>"><?php echo $k( $o['fv_prepare'] ); ?> <span aria-hidden="true">&rarr;</span></a>
			</div>
		</section>
		<div class="owc-care-followthrough">
			<p><?php echo $k( $o['follow_text'] ); ?></p>
			<a class="owc-care-link" href="<?php echo esc_url( get_permalink( 41 ) ); ?>"><?php echo $k( $o['follow_link'] ); ?></a>
		</div>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'owc_home_intro', 'owc_home_intro_shortcode' );
