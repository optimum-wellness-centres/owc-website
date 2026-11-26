<?php
defined( 'ABSPATH' ) || exit;

/** Recompose the homepage while retaining its rendered form and review integration. */
function owc_homepage_refresh( $content ) {
	if ( is_admin() || ! is_front_page() || false === strpos( $content, 'owc-care-story' ) || false !== strpos( $content, 'owc-homepage' ) || ! class_exists( 'DOMDocument' ) ) {
		return $content;
	}
	// Divi's visual builder continues to edit the original sections.
	if ( function_exists( 'et_core_is_fb_enabled' ) && et_core_is_fb_enabled() ) {
		return $content;
	}
	$previous = libxml_use_internal_errors( true );
	$doc      = new DOMDocument();
	$loaded   = $doc->loadHTML( '<?xml encoding="utf-8" ?><div id="owc-home-source">' . $content . '</div>', LIBXML_NONET );
	libxml_clear_errors();
	libxml_use_internal_errors( $previous );
	if ( ! $loaded ) {
		return $content;
	}
	$xpath = new DOMXPath( $doc );
	$find  = static function ( $class ) use ( $xpath ) {
		return $xpath->query( '//*[contains(concat(" ", normalize-space(@class), " "), " ' . $class . ' ")]' )->item( 0 );
	};
	$html = static function ( $node ) use ( $doc ) {
		return $node ? $doc->saveHTML( $node ) : '';
	};
	$hero    = $find( 'owc-hero' );
	$intro   = $find( 'owc-care-story' );
	$reviews = $find( 'owc-home-reviews-panel' );
	$rating  = $find( 'owc-grating' );
	$form    = $find( 'owc-cform' );
	$blog    = $find( 'owc-home-blog' );
	$faq     = $find( 'et_pb_accordion' );
	// A missing integration leaves the original page intact rather than dropping content.
	if ( ! $hero || ! $intro || ! $reviews || ! $form || ! $blog || ! $faq ) {
		return $content;
	}
	$questions = $xpath->query( './/*[contains(concat(" ", normalize-space(@class), " "), " et_pb_toggle ")]', $faq );
	$review_code = $xpath->query( './/*[contains(concat(" ", normalize-space(@class), " "), " et_pb_code_inner ")]', $reviews )->item( 0 );
	if ( ! $review_code || ! $questions->length ) {
		return $content;
	}
	$directory = array(
		'CLINICAL SERVICES' => array( 'Chiropractic', 'Physiotherapy', 'Deep Tissue Massage', 'Kinesiology', 'Acupuncture', 'Traditional Chinese Medicine', 'Pelvic Floor', 'Scoliosis Treatment', 'Motor Vehicle Accidents (MVA)', 'Workers Compensation Board (WCB/WSIB)', 'Whiplash Treatment', 'Medical Cannabis' ),
		'TREATMENTS & TECHNIQUES' => array( 'Custom Orthotics', 'Active Release Technique (ART)', 'Graston Technique', 'IV Therapy', 'Laser Therapy', 'RAPID NeuroFascial Reset', 'Shockwave Therapy', 'Spinal Decompression', 'Cupping', 'Physical Rehabilitation System', 'Custom Bracing', 'Compression Therapy' ),
	);
	$original_links = array();
	foreach ( $xpath->query( '//a[@href]' ) as $link ) {
		$name = strtolower( trim( preg_replace( '/\s+/', ' ', $link->textContent ) ) );
		if ( ! isset( $original_links[ $name ] ) ) {
			$original_links[ $name ] = $link->getAttribute( 'href' );
		}
	}
	// Kinesiology is an existing published service, absent from the legacy directory.
	$original_links['kinesiology'] = get_permalink( 3191 );
	$directory_photo = $xpath->query( '//img[contains(@src, "services19") or contains(@data-src, "services19")]' )->item( 0 );
	if ( $directory_photo ) {
		$directory_photo->setAttribute( 'alt', '' );
		$directory_photo->removeAttribute( 'title' );
	}
	$book = 'https://booking.example.org/';
	ob_start();
	?>
	<div class="owc-homepage">
		<?php echo $html( $hero ); // phpcs:ignore WordPress.Security.EscapeOutput -- original rendered component ?>
		<div class="owc-hp-container"><?php echo $html( $intro ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>

		<section class="owc-hp-reviews owc-hp-band" aria-labelledby="owc-hp-reviews-title">
			<div class="owc-hp-container">
				<header class="owc-hp-section-head">
					<div class="owc-hp-review-title"><h2 id="owc-hp-reviews-title">What our patients say.</h2><p>Selected Google reviews</p></div>
					<div class="owc-hp-review-summary">
						<?php echo $html( $rating ); // phpcs:ignore WordPress.Security.EscapeOutput -- existing maintained rating summary ?>
						<a class="owc-hp-link" href="https://www.google.com/maps/search/Optimum+Wellness+Centres+reviews" target="_blank" rel="noopener">View on Google <span aria-hidden="true">&rarr;</span></a>
					</div>
				</header>
				<div class="owc-hp-review-widget"><?php echo $html( $review_code ); // phpcs:ignore WordPress.Security.EscapeOutput -- existing provider widget ?></div>
			</div>
		</section>

		<section class="et_pb_section owc-home-directory-modern owc-directory-ready owc-staging-reference" aria-labelledby="owc-hp-directory-title">
			<div class="owc-directory-shell">
				<header class="owc-directory-intro">
					<h2 id="owc-hp-directory-title" class="owc-directory-title"><strong>Chiropractic, Physiotherapy, and Wellness Services Near Calgary</strong></h2>
					<div class="et_pb_module et_pb_divider owc-directory-accent"><div class="et_pb_divider_internal"></div></div>
					<?php if ( $directory_photo ) : ?><div class="owc-directory-photo"><?php echo $html( $directory_photo ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div><?php endif; ?>
				</header>
				<div class="owc-directory-groups">
					<?php $group_index = 0; foreach ( $directory as $label => $items ) : ?>
						<section class="owc-directory-group" aria-labelledby="owc-directory-label-<?php echo (int) $group_index; ?>">
							<h3 id="owc-directory-label-<?php echo (int) $group_index++; ?>"><?php echo esc_html( $label ); ?></h3>
							<ul class="owc-directory-links"><?php foreach ( $items as $item ) : ?><li><a href="<?php echo esc_url( $original_links[ strtolower( $item ) ] ?? get_permalink( 12 ) ); ?>"><?php echo esc_html( $item ); ?></a></li><?php endforeach; ?></ul>
						</section>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<section class="owc-hp-injuries owc-hp-band" aria-labelledby="owc-hp-injuries-title">
			<div class="owc-hp-container owc-hp-injuries-grid">
				<div>
					<h2 id="owc-hp-injuries-title">Hurt on the road or at work?<br>We’ll help with what’s next.</h2>
					<p>From a sore neck to recovery after an accident, start with a conversation about what’s bothering you and the care available.</p>
					<a class="owc-btn" data-owc-book-open aria-haspopup="dialog" href="<?php echo esc_url( $book ); ?>">Find a time to come in</a>
				</div>
				<div class="owc-hp-injury-options">
					<a href="<?php echo esc_url( get_permalink( 578 ) ); ?>"><strong>After a car accident</strong><span>Explore care for motor vehicle injuries and whiplash.</span><span class="owc-hp-option-arrow" aria-hidden="true">&rarr;</span></a>
					<a href="<?php echo esc_url( get_permalink( 627 ) ); ?>"><strong>After a workplace injury</strong><span>Learn about WCB care and what to bring to your appointment.</span><span class="owc-hp-option-arrow" aria-hidden="true">&rarr;</span></a>
					<a href="<?php echo esc_url( get_permalink( 389 ) ); ?>"><strong>Coverage &amp; direct billing</strong><span>Check the details before you visit.</span><span class="owc-hp-option-arrow" aria-hidden="true">&rarr;</span></a>
				</div>
			</div>
		</section>

		<div class="owc-hp-journal owc-hp-container owc-hp-space"><?php echo $html( $blog ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>

		<section class="owc-hp-faq owc-hp-container owc-hp-space" aria-labelledby="owc-hp-faq-title">
			<div class="owc-hp-faq-intro"><h2 id="owc-hp-faq-title">Before you<br>come in.</h2><p>A few answers to make the first step easier.</p><a class="owc-hp-link" href="<?php echo esc_url( get_permalink( 39 ) ); ?>">All frequently asked questions <span aria-hidden="true">&rarr;</span></a><div class="owc-hp-map-panel"><div id="owc-locations-map" class="owc-hp-clinic-map" data-compact="true" role="region" aria-label="Map of Optimum clinic locations"></div><a class="owc-hp-link" href="<?php echo esc_url( get_permalink( 42 ) ); ?>">Find your clinic <span aria-hidden="true">&rarr;</span></a></div></div>
			<div class="owc-hp-questions">
				<?php foreach ( $questions as $question ) :
					$title = $xpath->query( './/*[contains(concat(" ", normalize-space(@class), " "), " et_pb_toggle_title ")]', $question )->item( 0 );
					$answer = $xpath->query( './/*[contains(concat(" ", normalize-space(@class), " "), " et_pb_toggle_content ")]', $question )->item( 0 );
					if ( ! $title || ! $answer ) { continue; }
					?>
					<details><summary><?php echo esc_html( trim( $title->textContent ) ); ?><span aria-hidden="true">+</span></summary><div class="owc-hp-answer"><?php foreach ( $answer->childNodes as $child ) { echo $html( $child ); } // phpcs:ignore WordPress.Security.EscapeOutput -- existing editorial answers ?></div></details>
				<?php endforeach; ?>
			</div>
		</section>

		<section class="owc-hp-contact owc-hp-band" aria-labelledby="owc-hp-contact-title">
			<div class="owc-hp-container">
				<div class="owc-hp-section-head"><div><h2 id="owc-hp-contact-title">Let’s find your<br>starting point.</h2><p>Ready to book? Choose your clinic online. Have a question first? Send us a message.</p></div><ul class="owc-contact-actions owc-hp-booking-options" aria-label="Book an appointment online">
<li><a href="https://booking.example.org/" target="_blank" rel="noopener"><span class="owc-contact-action-kind">Existing patient</span><span class="owc-contact-action-label">Book Appointment (Existing User)</span><span class="owc-contact-action-go" aria-hidden="true">&rarr;</span></a></li>
<li><a href="<?php echo esc_url( $book ); ?>" target="_blank" rel="noopener"><span class="owc-contact-action-kind">New patient</span><span class="owc-contact-action-label">Book Appointment (New User)</span><span class="owc-contact-action-go" aria-hidden="true">&rarr;</span></a></li>
</ul></div>
				<?php echo $html( $form ); // phpcs:ignore WordPress.Security.EscapeOutput -- existing Gravity Form and consent fields ?>
			</div>
		</section>
	</div>
	<?php
	return ob_get_clean();
}
add_filter( 'the_content', 'owc_homepage_refresh', 120 );
