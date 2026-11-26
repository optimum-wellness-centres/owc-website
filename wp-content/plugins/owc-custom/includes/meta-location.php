<?php
defined( 'ABSPATH' ) || exit;

/**
 * Location fields live on the existing "Our Team" child Pages as post meta —
 * the Page stays the sole identity for a clinic location, per the
 * architecture decision to avoid a duplicate location record.
 */

define( 'OWC_LOCATION_PARENT_PAGE_ID', 37 );

function owc_location_field_keys() {
	$keys = array(
		'owc_location_phone',
		'owc_location_fax',
		'owc_location_email',
		'owc_location_address_line1',
		'owc_location_address_line2',
		'owc_location_city',
		'owc_location_province',
		'owc_location_postal_code',
		'owc_location_map_embed_url',
		'owc_location_lat',
		'owc_location_lng',
		'owc_location_booking_url',
		'owc_location_intro_heading',
		'owc_location_intro_body',
		'owc_location_services',
		'owc_google_place_id',
		'owc_hours_source',
	);

	foreach ( array( 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' ) as $day ) {
		$keys[] = "owc_hours_{$day}_open";
		$keys[] = "owc_hours_{$day}_close";
	}

	return $keys;
}

function owc_is_location_page( $post_id ) {
	return (int) get_post_field( 'post_parent', $post_id ) === OWC_LOCATION_PARENT_PAGE_ID;
}

function owc_register_location_meta() {
	$rich_text_fields  = array( 'owc_location_intro_body' );
	$multiline_fields  = array( 'owc_location_services' );
	$email_fields      = array( 'owc_location_email' );

	foreach ( owc_location_field_keys() as $key ) {
		if ( in_array( $key, $rich_text_fields, true ) ) {
			$sanitize_callback = 'wp_kses_post';
		} elseif ( in_array( $key, $multiline_fields, true ) ) {
			$sanitize_callback = 'sanitize_textarea_field';
		} elseif ( in_array( $key, $email_fields, true ) ) {
			$sanitize_callback = 'sanitize_email';
		} else {
			$sanitize_callback = 'sanitize_text_field';
		}

		register_post_meta(
			'page',
			$key,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => false,
				'sanitize_callback' => $sanitize_callback,
				'auth_callback'     => function() {
					return current_user_can( 'edit_pages' );
				},
			)
		);
	}
}
add_action( 'init', 'owc_register_location_meta' );

function owc_add_location_meta_box( $post ) {
	if ( ! owc_is_location_page( $post->ID ) ) {
		return;
	}

	add_meta_box(
		'owc_location_details',
		'Clinic Location Details',
		'owc_render_location_meta_box',
		'page',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes_page', 'owc_add_location_meta_box' );

function owc_render_location_meta_box( $post ) {
	wp_nonce_field( 'owc_save_location_meta', 'owc_location_meta_nonce' );

	$v = function( $key ) use ( $post ) {
		return esc_attr( get_post_meta( $post->ID, $key, true ) );
	};

	$days = array(
		'mon' => 'Monday',
		'tue' => 'Tuesday',
		'wed' => 'Wednesday',
		'thu' => 'Thursday',
		'fri' => 'Friday',
		'sat' => 'Saturday',
		'sun' => 'Sunday',
	);
	?>
	<style>
		.owc-field-row { display: flex; gap: 16px; margin-bottom: 12px; align-items: flex-start; }
		.owc-field-row label { display: block; font-weight: 600; margin-bottom: 4px; }
		.owc-field-row .owc-field { flex: 1; }
		.owc-field-row input[type=text], .owc-field-row input[type=url], .owc-field-row input[type=time] { width: 100%; }
		.owc-hours-table { border-collapse: collapse; margin-top: 8px; }
		.owc-hours-table th, .owc-hours-table td { padding: 4px 10px 4px 0; text-align: left; }
	</style>

	<h4>Contact</h4>
	<div class="owc-field-row">
		<div class="owc-field">
			<label for="owc_location_phone">Phone</label>
			<input type="text" id="owc_location_phone" name="owc_location_phone" value="<?php echo $v( 'owc_location_phone' ); ?>">
		</div>
		<div class="owc-field">
			<label for="owc_location_fax">Fax</label>
			<input type="text" id="owc_location_fax" name="owc_location_fax" value="<?php echo $v( 'owc_location_fax' ); ?>">
		</div>
		<div class="owc-field">
			<label for="owc_location_email">Email</label>
			<input type="email" id="owc_location_email" name="owc_location_email" value="<?php echo $v( 'owc_location_email' ); ?>">
		</div>
	</div>
	<div class="owc-field-row">
		<div class="owc-field">
			<label for="owc_location_booking_url">Booking URL (Juvonno, overrides sitewide default)</label>
			<input type="url" id="owc_location_booking_url" name="owc_location_booking_url" value="<?php echo $v( 'owc_location_booking_url' ); ?>">
		</div>
	</div>

	<h4>Address</h4>
	<div class="owc-field-row">
		<div class="owc-field">
			<label for="owc_location_address_line1">Address Line 1</label>
			<input type="text" id="owc_location_address_line1" name="owc_location_address_line1" value="<?php echo $v( 'owc_location_address_line1' ); ?>">
		</div>
		<div class="owc-field">
			<label for="owc_location_address_line2">Address Line 2</label>
			<input type="text" id="owc_location_address_line2" name="owc_location_address_line2" value="<?php echo $v( 'owc_location_address_line2' ); ?>">
		</div>
	</div>
	<div class="owc-field-row">
		<div class="owc-field">
			<label for="owc_location_city">City</label>
			<input type="text" id="owc_location_city" name="owc_location_city" value="<?php echo $v( 'owc_location_city' ); ?>">
		</div>
		<div class="owc-field">
			<label for="owc_location_province">Province</label>
			<input type="text" id="owc_location_province" name="owc_location_province" value="<?php echo $v( 'owc_location_province' ); ?>">
		</div>
		<div class="owc-field">
			<label for="owc_location_postal_code">Postal Code</label>
			<input type="text" id="owc_location_postal_code" name="owc_location_postal_code" value="<?php echo $v( 'owc_location_postal_code' ); ?>">
		</div>
	</div>
	<div class="owc-field-row">
		<div class="owc-field">
			<label for="owc_location_map_embed_url">Google Maps Embed URL</label>
			<input type="url" id="owc_location_map_embed_url" name="owc_location_map_embed_url" value="<?php echo $v( 'owc_location_map_embed_url' ); ?>">
		</div>
	</div>
	<div class="owc-field-row">
		<div class="owc-field">
			<label for="owc_location_lat">Latitude</label>
			<input type="text" id="owc_location_lat" name="owc_location_lat" value="<?php echo $v( 'owc_location_lat' ); ?>">
		</div>
		<div class="owc-field">
			<label for="owc_location_lng">Longitude</label>
			<input type="text" id="owc_location_lng" name="owc_location_lng" value="<?php echo $v( 'owc_location_lng' ); ?>">
			<p class="description">Used to plot this clinic on the all-locations map on the Locations page. Right-click the spot on Google Maps and copy the coordinates shown at the top of the menu.</p>
		</div>
	</div>

	<h4>Intro Content</h4>
	<div class="owc-field-row">
		<div class="owc-field">
			<label for="owc_location_intro_heading">Intro Heading</label>
			<input type="text" id="owc_location_intro_heading" name="owc_location_intro_heading" value="<?php echo $v( 'owc_location_intro_heading' ); ?>">
		</div>
	</div>
	<div class="owc-field-row">
		<div class="owc-field">
			<label for="owc_location_intro_body">Intro Body</label>
			<?php
			wp_editor(
				get_post_meta( $post->ID, 'owc_location_intro_body', true ),
				'owc_location_intro_body',
				array(
					'textarea_name' => 'owc_location_intro_body',
					'textarea_rows' => 6,
					'media_buttons' => false,
				)
			);
			?>
		</div>
	</div>

	<h4>Services Offered</h4>
	<div class="owc-field-row">
		<div class="owc-field">
			<label for="owc_location_services">One per line, as <code>Service Name|/services/service-slug/</code></label>
			<textarea id="owc_location_services" name="owc_location_services" rows="8" style="width: 100%; font-family: monospace;"><?php echo esc_textarea( get_post_meta( $post->ID, 'owc_location_services', true ) ); ?></textarea>
		</div>
	</div>

	<h4>Hours</h4>
	<table class="owc-hours-table">
		<tr>
			<th>Day</th>
			<th>Open</th>
			<th>Close</th>
		</tr>
		<?php foreach ( $days as $day_key => $day_label ) : ?>
			<tr>
				<td><?php echo esc_html( $day_label ); ?></td>
				<td><input type="time" name="owc_hours_<?php echo esc_attr( $day_key ); ?>_open" value="<?php echo $v( "owc_hours_{$day_key}_open" ); ?>"></td>
				<td><input type="time" name="owc_hours_<?php echo esc_attr( $day_key ); ?>_close" value="<?php echo $v( "owc_hours_{$day_key}_close" ); ?>"></td>
			</tr>
		<?php endforeach; ?>
	</table>
	<p class="description">Leave both times blank for a day the clinic is closed.</p>
	<div class="owc-field-row">
		<div class="owc-field">
			<label for="owc_hours_source">Hours source</label>
			<select id="owc_hours_source" name="owc_hours_source">
				<option value="" <?php selected( get_post_meta( $post->ID, 'owc_hours_source', true ), '' ); ?>>Google Business Profile (synced daily)</option>
				<option value="manual" <?php selected( get_post_meta( $post->ID, 'owc_hours_source', true ), 'manual' ); ?>>Manual (use the times above, never sync)</option>
			</select>
			<p class="description">See Tools → Clinic Hours Sync. Edits to the times above are overwritten by the next sync unless this is set to Manual.</p>
		</div>
		<div class="owc-field">
			<label for="owc_google_place_id">Google Place ID</label>
			<input type="text" id="owc_google_place_id" name="owc_google_place_id" value="<?php echo $v( 'owc_google_place_id' ); ?>">
			<p class="description">Found automatically on the first sync. <code>none</code> = no Google listing. Clear it to search again.</p>
		</div>
	</div>
	<?php
}

function owc_save_location_meta( $post_id ) {
	if ( ! isset( $_POST['owc_location_meta_nonce'] ) || ! wp_verify_nonce( $_POST['owc_location_meta_nonce'], 'owc_save_location_meta' ) ) {
		return;
	}

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( ! current_user_can( 'edit_page', $post_id ) ) {
		return;
	}

	if ( ! owc_is_location_page( $post_id ) ) {
		return;
	}

	foreach ( owc_location_field_keys() as $key ) {
		if ( 'owc_location_intro_body' === $key ) {
			$value = isset( $_POST[ $key ] ) ? wp_kses_post( wp_unslash( $_POST[ $key ] ) ) : '';
		} elseif ( 'owc_location_services' === $key ) {
			$value = isset( $_POST[ $key ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) ) : '';
		} else {
			$value = isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
		}

		// Always write the key, even when empty, so it exists as postmeta on
		// this post from the first save onward and Divi's Dynamic Content
		// picker can discover it immediately.
		update_post_meta( $post_id, $key, $value );
	}
}
add_action( 'save_post_page', 'owc_save_location_meta' );
