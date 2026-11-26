<?php
defined( 'ABSPATH' ) || exit;

/**
 * Renders the per-location intro block (headline, body copy, address,
 * hours, services, booking CTAs) that used to live as one hand-built,
 * independently-authored raw HTML/CSS/JS blob in each location Page's own
 * post_content — every page repeating its own copy of the button styling,
 * its own duplicate "Your Comprehensive X Clinic in Y" lead-in sentence
 * restating the H1, and a raw unstyled <table> for the services list.
 *
 * Pulls entirely from the owc_location_* / owc_hours_* post meta already
 * registered in meta-location.php (populated via a one-time migration —
 * see owc_clinic_architecture memory for the extraction/cleanup pass).
 * Same shared-module pattern as the practitioner grid: one row in the
 * Theme Builder body, context derived from get_queried_object_id(), so it
 * renders correctly on whichever location page it's placed on.
 */
class OWC_Location_Header_Module extends ET_Builder_Module {

	public $slug       = 'owc_location_header';
	public $vb_support = 'on';

	protected function init() {
		$this->name             = esc_html__( 'Location Header', 'owc-custom' );
		$this->plural           = esc_html__( 'Location Headers', 'owc-custom' );
		$this->main_css_element = '%%order_class%%.owc-location-header';
	}

	public function get_fields() {
		return array();
	}

	/**
	 * "9:00 AM" from a "09:00" <input type=time> value. Returns '' for an
	 * empty/unset time rather than guessing.
	 */
	private function format_time( $time_24h ) {
		if ( ! $time_24h ) {
			return '';
		}
		$parsed = DateTime::createFromFormat( 'H:i', $time_24h );
		return $parsed ? $parsed->format( 'g:i A' ) : '';
	}

	public function render( $attrs, $content, $render_slug ) {
		$page_id = get_queried_object_id();

		if ( ! $page_id || ! function_exists( 'owc_is_location_page' ) || ! owc_is_location_page( $page_id ) ) {
			return '';
		}

		$get = function( $key ) use ( $page_id ) {
			return get_post_meta( $page_id, $key, true );
		};

		$heading     = $get( 'owc_location_intro_heading' );
		$body        = $get( 'owc_location_intro_body' );
		$phone       = $get( 'owc_location_phone' );
		$address1    = $get( 'owc_location_address_line1' );
		$address2    = $get( 'owc_location_address_line2' );
		$city        = $get( 'owc_location_city' );
		$province    = $get( 'owc_location_province' );
		$postal      = $get( 'owc_location_postal_code' );
		$map_url     = $get( 'owc_location_map_embed_url' );
		$booking_url = $get( 'owc_location_booking_url' );
		$services_raw = $get( 'owc_location_services' );

		$has_address = $address1 || $city;
		$has_anything = $heading || $body || $phone || $has_address || $services_raw;

		if ( ! $has_anything ) {
			return '';
		}

		// Services: one "Name|URL" pair per line.
		$services = array();
		if ( $services_raw ) {
			foreach ( preg_split( '/\r\n|\r|\n/', trim( $services_raw ) ) as $line ) {
				$line = trim( $line );
				if ( '' === $line ) {
					continue;
				}
				list( $name, $url ) = array_pad( array_map( 'trim', explode( '|', $line, 2 ) ), 2, '' );
				if ( $name ) {
					$services[] = array( 'name' => $name, 'url' => $url );
				}
			}
		}

		// Hours: one row per day, in order, "Closed" when both times are empty.
		$days = array(
			'mon' => esc_html__( 'Monday', 'owc-custom' ),
			'tue' => esc_html__( 'Tuesday', 'owc-custom' ),
			'wed' => esc_html__( 'Wednesday', 'owc-custom' ),
			'thu' => esc_html__( 'Thursday', 'owc-custom' ),
			'fri' => esc_html__( 'Friday', 'owc-custom' ),
			'sat' => esc_html__( 'Saturday', 'owc-custom' ),
			'sun' => esc_html__( 'Sunday', 'owc-custom' ),
		);
		$hours = array();
		foreach ( $days as $day_key => $day_label ) {
			$open  = $this->format_time( $get( "owc_hours_{$day_key}_open" ) );
			$close = $this->format_time( $get( "owc_hours_{$day_key}_close" ) );
			$hours[] = array(
				'label' => $day_label,
				'text'  => ( $open && $close ) ? "{$open} – {$close}" : esc_html__( 'Closed', 'owc-custom' ),
			);
		}
		$has_hours = (bool) array_filter( $hours, function( $h ) { return $h['text'] !== esc_html__( 'Closed', 'owc-custom' ); } );

		$full_address = trim( implode( ', ', array_filter( array(
			$address1,
			$address2,
			trim( $city . ( $province ? ', ' . $province : '' ) . ( $postal ? ' ' . $postal : '' ) ),
		) ) ) );

		ob_start();
		?>
		<div class="owc-location-header">
			<div class="owc-location-header-main">
				<?php if ( $heading ) : ?>
					<h1 class="owc-location-heading"><?php echo esc_html( $heading ); ?></h1>
				<?php endif; ?>

				<?php if ( $body ) : ?>
					<div class="owc-location-body"><?php echo wp_kses_post( apply_filters( 'the_content', $body ) ); ?></div>
				<?php endif; ?>

				<?php if ( $phone || $booking_url ) : ?>
					<div class="owc-location-cta">
						<?php if ( $phone ) : ?>
							<a class="owc-location-cta-call" href="<?php echo esc_attr( 'tel:' . preg_replace( '/[^0-9+]/', '', $phone ) ); ?>"><?php esc_html_e( 'Call To Schedule', 'owc-custom' ); ?></a>
						<?php endif; ?>
						<?php if ( $booking_url ) : ?>
							<a class="owc-location-cta-book" href="<?php echo esc_url( $booking_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Book Online', 'owc-custom' ); ?></a>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>

			<?php if ( $has_address || $has_hours ) : ?>
				<div class="owc-location-header-aside">
					<?php if ( $has_address ) : ?>
						<div class="owc-location-aside-block">
							<p class="owc-location-aside-label"><?php esc_html_e( 'Visit Us', 'owc-custom' ); ?></p>
							<?php if ( $full_address ) : ?>
								<p class="owc-location-address-text"><?php echo esc_html( $full_address ); ?></p>
							<?php endif; ?>
							<?php if ( $phone ) : ?>
								<p class="owc-location-address-text"><?php echo esc_html( $phone ); ?></p>
							<?php endif; ?>
							<?php if ( $map_url ) : ?>
								<a class="owc-location-map-link" href="<?php echo esc_url( $map_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Get Directions', 'owc-custom' ); ?></a>
							<?php endif; ?>
						</div>
					<?php endif; ?>

					<?php if ( $has_hours ) : ?>
						<div class="owc-location-aside-block">
							<p class="owc-location-aside-label"><?php esc_html_e( 'Hours', 'owc-custom' ); ?></p>
							<ul class="owc-location-hours-list">
								<?php foreach ( $hours as $h ) : ?>
									<li><span class="owc-location-hours-day"><?php echo esc_html( $h['label'] ); ?></span><span class="owc-location-hours-time"><?php echo esc_html( $h['text'] ); ?></span></li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>

		<?php if ( $services ) : ?>
			<div class="owc-location-services">
				<p class="owc-location-aside-label"><?php esc_html_e( 'Services We Offer', 'owc-custom' ); ?></p>
				<ul class="owc-location-services-list">
					<?php foreach ( $services as $service ) : ?>
						<li><?php if ( $service['url'] ) : ?><a href="<?php echo esc_url( $service['url'] ); ?>"><?php echo esc_html( $service['name'] ); ?></a><?php else : ?><span><?php echo esc_html( $service['name'] ); ?></span><?php endif; ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>
		<?php
		return ob_get_clean();
	}
}
