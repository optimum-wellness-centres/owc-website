<?php
defined( 'ABSPATH' ) || exit;

/**
 * "FAQ" page (page ID 39) — [owc_faq_page].
 *
 * Replaces two Divi accordions (plus a Theme Builder photo-banner body
 * layout) with one numbered, native <details> list — no JS, one item open
 * at a time, any item can be closed again. Same editorial language as the
 * About Us page (about-page.php / about-us.css).
 *
 * Questions and answers are the page's existing copy, verbatim, except:
 *   - the two leftover Divi "Your Title Goes Here" placeholder items are
 *     dropped;
 *   - the dead links into the pre-WordPress site
 *     (/OptimumWellnessCentres/*.php) are repointed or removed (noted
 *     inline below);
 *   - the support email is written as support@example.org
 *     (the local DB's copy had the dev domain swapped in).
 *
 * Visual design lives in owc-child/faq.css, scoped under .owc-faq-page.
 */

function owc_faq_items() {
	$locations = esc_url( get_permalink( 42 ) );

	return array(
		array(
			'Why Optimum Wellness Centres?',
			'<p>At Optimum Wellness Centres, we are dedicated to providing multidisciplinary healthcare services to help create the healthiest people and communities.</p>
			<p><strong>Our mission:</strong></p>
			<p>To help those we are privileged to serve, strive for and achieve optimum health and wellness by providing outstanding patient care, education, compassion and uncompromising integrity. We are committed to building long-term relationships with our patients and their communities in an environment of honesty, trust, and dignity.</p>
			<p><strong>Our Values:</strong></p>
			<ul>
				<li>Respect and Compassion For All</li>
				<li>Integrity In Every Action We Perform</li>
				<li>Commitment To Quality, Timely, And Outcome-Based Treatments</li>
				<li>Collaboration Among Health Care Professionals And Institutions</li>
			</ul>',
		),
		array(
			'What should I expect during my first clinic visit?',
			// The original ended "To know more about what to expect please Click
			// Here", linking to a dead legacy URL — that sentence is dropped.
			'<p>On Your first visit to Optimum Wellness Centres, you will meet our friendly clinic assistants who will check and ensure all your required information is on file. We will then have a no-obligation conversation about why you are seeking treatment and what you want to get out of it. Your health history and lifestyle will then be discussed to pinpoint the underlying cause of your pain or discomfort.</p>',
		),
		array(
			'Do you offer Direct Billing?',
			'<p>Yes, we offer direct billing to most major insurance companies for eligible services. Direct billing is not available for custom orthotics. You should contact your insurance company to confirm the services covered by your policy, including types of treatment and if there are any applicable restrictions. The difference between the cost of the services provided and the payment from the insurance company would be your responsibility. We do provide you with an itemized invoice if you wish to submit your claim on your own to your insurance company for reimbursement.</p>',
		),
		array(
			'What are the methods of payment you accept?',
			'<p>We accept Debit and Credit cards.</p>',
		),
		array(
			'Do I need a doctor’s referral to receive treatment at Optimum Wellness Centres?',
			'<p>We work with a lot of medical doctors and do welcome referrals. However, it’s not necessary to have a doctor’s referral to access our services. Your extended health care coverage may require a doctor’s referral while submitting receipts for reimbursement and we recommend you check with them.</p>',
		),
		array(
			'What is the Cancellation &amp; No-Show Policy?',
			'<p>Out of respect for our other patients who also need appointment times, cancellations or rescheduling require at least 24 Hours’ notice. If you are unable to provide the required notice or you no-show for your scheduled appointment, the following fees will be charged:</p>
			<ul>
				<li>Chiropractor - 50% of the Appointment Fees</li>
				<li>Physiotherapy - $40</li>
				<li>All Other Services - Full Price</li>
			</ul>',
		),
		array(
			'How can I book an appointment?',
			'<p>An appointment with one of our clinics could be booked by calling an <a href="' . $locations . '">individual clinic</a> or calling the support team at the number shown below. You could even book an <a href="https://booking.example.org/">appointment online</a>. At the same time, you could email either our individual clinics (Location Link) or our support team at the email address mentioned below.</p>
			<p><strong>Support Team</strong><br>Ph: <a href="tel:403-555-0100">403-555-0100</a><br>Email: <a href="mailto:support@example.org">support@example.org</a></p>',
		),
		array(
			'Are all the practitioners at Optimum Wellness Centres, certified?',
			'<p>All our practitioners have a good professional standing with their regulatory bodies</p>
			<ul>
				<li>Chiropractors with the Alberta College of Chiropractors<br><a href="https://theccoa.ca/">https://theccoa.ca/</a></li>
				<li>Chiropractors with the Ontario Chiropractic Association<br><a href="https://cco.on.ca/">https://cco.on.ca/</a></li>
				<li>Physiotherapy with the College of Physiotherapists of Alberta<br><a href="https://www.cpta.ab.ca/">https://www.cpta.ab.ca/</a> &amp; <a href="https://www.collegept.org/">https://www.collegept.org/</a></li>
				<li>Massage Therapists are registered with one of the following:
					<ul>
						<li>Massage Therapist Association of Alberta<br><a href="https://www.mtaalberta.com/">https://www.mtaalberta.com/</a></li>
						<li>Natural Health Practitioners of Canada (NHPC)<br><a href="https://www.nhpcanada.org/massage-therapy-regulation/alberta">https://www.nhpcanada.org/massage-therapy-regulation/alberta</a></li>
						<li>Certified Massage Therapists of Alberta (CRMTA)<br><a href="https://crmta.com/">https://crmta.com/</a></li>
						<li>Canadian Massage and Manual Osteopathic Therapists Association (CMMOTA)<br><a href="https://cmmota.com/">https://cmmota.com/</a></li>
						<li>College of Massage Therapists of Ontario<br><a href="https://www.cmto.com/">https://www.cmto.com/</a></li>
					</ul>
				</li>
				<li>Naturopath with the College of Naturopathic Doctors of Alberta<br><a href="https://www.cnda.net/">https://www.cnda.net/</a></li>
				<li>Naturopaths with the College of Naturopaths of Ontario<br><a href="https://www.collegeofnaturopaths.on.ca/">https://www.collegeofnaturopaths.on.ca</a></li>
				<li>Acupuncturist and Doctor of Traditional Chinese Medicine with one of the followings:
					<ul>
						<li>College of Acupuncturists of Alberta<br><a href="https://acupuncturealberta.ca/">https://acupuncturealberta.ca/</a></li>
						<li>Natural Health Practitioners of Canada (NHPC)<br><a href="https://www.nhpcanada.org/massage-therapy-regulation/alberta">https://www.nhpcanada.org/massage-therapy-regulation/alberta</a></li>
					</ul>
				</li>
				<li>Psychologist with the College of Alberta Psychologists<br><a href="https://www.cap.ab.ca/">https://www.cap.ab.ca/</a></li>
			</ul>',
		),
		array(
			'What should I do to prepare for my first visit?',
			'<ul>
				<li>Please check your Insurance coverage to see if you require a medical referral at the time of claim submission.</li>
				<li>Arrive 15 mins prior to your appointment to fill out some paperwork</li>
				<li>In case of a Motor Vehicle Accident, bring along your insurance adjuster&#8217;s contact information, and claim number.</li>
				<li>Wear comfortable clothing that allows easy access to your problem areas.</li>
			</ul>',
		),
		array(
			'Do you accept patients under Motor Vehicle Accident claims or WCB?',
			'<p>Yes! We do treat patients who have claims through WCB and through motor vehicle insurance. Bring your claim number, insurance adjuster contact information, and all other relevant information to your initial appointment. We can direct bill your workplace or motor vehicle insurance for your treatment.</p>',
		),
		array(
			'I was referred to another physician by my doctor. Would I be able to come to your clinic instead?',
			'<p>Yes, you can receive treatment at any clinic of your choosing.</p>',
		),
		array(
			'Do you provide appointments virtually?',
			'<p>Yes, we do provide Telehealth services, mainly for Physiotherapists and Psychologists.</p>',
		),
		array(
			'How quickly can I be seen for my first appointment?',
			'<p>We have over a dozen locations with over 150 practitioners and can accommodate most patient bookings either on the same day or a maximum of 48 hours.</p>',
		),
		array(
			'Are all your clinic’s wheelchairs and scooters accessible?',
			'<p>Yes, all our clinics are wheelchair and scooter accessible. You should inform our Clinic Assistants while booking an appointment regarding wheelchair access.</p>',
		),
	);
}

function owc_faq_page_shortcode() {
	$arrow = '<span class="owc-faq-arrow" aria-hidden="true">&rarr;</span>';
	$list  = '';

	foreach ( owc_faq_items() as $i => $item ) {
		$list .= '<details class="owc-faq-item" name="owc-faq">'
			. '<summary><span class="owc-faq-num">' . sprintf( '%02d', $i + 1 ) . '</span>'
			. '<span class="owc-faq-q">' . $item[0] . '</span>'
			. '<span class="owc-faq-toggle" aria-hidden="true"></span></summary>'
			. '<div class="owc-faq-a">' . wp_kses_post( $item[1] ) . '</div>'
			. '</details>';
	}

	ob_start();
	?>
<div class="owc-faq-page">

	<section class="owc-faq-hero">
		<div class="owc-faq-container">
			<p class="owc-faq-eyebrow">FAQ</p>
			<h1 class="owc-faq-title">Frequently asked <span>questions.</span></h1>
		</div>
	</section>

	<section class="owc-faq-list">
		<div class="owc-faq-container"><?php echo $list; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
	</section>

	<section class="owc-faq-cta">
		<div class="owc-faq-container">
			<p class="owc-faq-eyebrow">Still have a question?</p>
			<h2 class="owc-faq-heading">We&#8217;re happy to help.</h2>
			<p class="owc-faq-cta-links">
				<a href="tel:403-555-0100">Call 403-555-0100 <?php echo $arrow; // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
				<a href="mailto:support@example.org">Email our support team <?php echo $arrow; // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
				<a href="<?php echo esc_url( get_permalink( 42 ) ); ?>">Find a clinic <?php echo $arrow; // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			</p>
		</div>
	</section>

</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'owc_faq_page', 'owc_faq_page_shortcode' );
