<?php
defined( 'ABSPATH' ) || exit;

/**
 * Practitioner scalar fields, plus the practitioner-to-location relationship.
 *
 * The relationship is direct post meta pointing at the real location Page
 * IDs (owc_location_page_id, repeatable) rather than a taxonomy — there is
 * no parallel structure to keep in sync with the 18 Pages, so nothing here
 * ever needs a background sync job. Per-location display order is stored
 * alongside it as a dynamically-named meta key, owc_order_at_location_{page_id},
 * since a single practitioner can rank differently at each clinic they work at.
 */

function owc_practitioner_scalar_field_keys() {
	return array(
		'owc_practitioner_credentials',
		'owc_practitioner_languages',
		'owc_practitioner_modalities',
		'owc_practitioner_joined_date',
	);
}

function owc_register_practitioner_meta() {
	foreach ( owc_practitioner_scalar_field_keys() as $key ) {
		register_post_meta(
			'owc_practitioner',
			$key,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => false,
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => function() {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	}
}
add_action( 'init', 'owc_register_practitioner_meta' );

function owc_get_location_pages() {
	return get_pages(
		array(
			'child_of'    => OWC_LOCATION_PARENT_PAGE_ID,
			'sort_column' => 'post_title',
			'post_status' => 'publish',
		)
	);
}

function owc_add_practitioner_meta_boxes() {
	add_meta_box(
		'owc_practitioner_details',
		'Practitioner Details',
		'owc_render_practitioner_details_box',
		'owc_practitioner',
		'normal',
		'high'
	);

	add_meta_box(
		'owc_practitioner_locations',
		'Locations',
		'owc_render_practitioner_locations_box',
		'owc_practitioner',
		'side',
		'default'
	);
}
add_action( 'add_meta_boxes_owc_practitioner', 'owc_add_practitioner_meta_boxes' );

function owc_render_practitioner_details_box( $post ) {
	wp_nonce_field( 'owc_save_practitioner_meta', 'owc_practitioner_meta_nonce' );

	$v = function( $key ) use ( $post ) {
		return esc_attr( get_post_meta( $post->ID, $key, true ) );
	};
	?>
	<style>
		.owc-field-row { margin-bottom: 12px; }
		.owc-field-row label { display: block; font-weight: 600; margin-bottom: 4px; }
		.owc-field-row input[type=text], .owc-field-row input[type=date], .owc-field-row textarea { width: 100%; }
	</style>
	<div class="owc-field-row">
		<label for="owc_practitioner_credentials">Credentials (e.g. "B.Sc., DC")</label>
		<input type="text" id="owc_practitioner_credentials" name="owc_practitioner_credentials" value="<?php echo $v( 'owc_practitioner_credentials' ); ?>">
	</div>
	<div class="owc-field-row">
		<label for="owc_practitioner_languages">Languages (e.g. "English, Punjabi, Hindi")</label>
		<input type="text" id="owc_practitioner_languages" name="owc_practitioner_languages" value="<?php echo $v( 'owc_practitioner_languages' ); ?>">
	</div>
	<div class="owc-field-row">
		<label for="owc_practitioner_modalities">Modalities / Techniques / Certifications</label>
		<textarea id="owc_practitioner_modalities" name="owc_practitioner_modalities" rows="4"><?php echo esc_textarea( get_post_meta( $post->ID, 'owc_practitioner_modalities', true ) ); ?></textarea>
	</div>
	<div class="owc-field-row">
		<label for="owc_practitioner_joined_date">Joined Team</label>
		<input type="date" id="owc_practitioner_joined_date" name="owc_practitioner_joined_date" value="<?php echo $v( 'owc_practitioner_joined_date' ); ?>">
	</div>
	<p class="description">Use the main editor below for the practitioner's bio, and the featured image for their headshot.</p>
	<?php
}

function owc_render_practitioner_locations_box( $post ) {
	$assigned_ids  = array_map( 'intval', get_post_meta( $post->ID, 'owc_location_page_id' ) );
	$all_locations = (bool) get_post_meta( $post->ID, 'owc_practitioner_all_locations', true );
	$locations     = owc_get_location_pages();
	?>
	<p>
		<label>
			<input type="checkbox" name="owc_practitioner_all_locations" value="1" <?php checked( $all_locations ); ?>>
			<strong>All Locations</strong> (floating staff)
		</label>
	</p>
	<hr>
	<?php if ( empty( $locations ) ) : ?>
		<p><em>No location pages found under "Our Team".</em></p>
	<?php else : ?>
		<table style="width:100%;">
			<?php foreach ( $locations as $location ) : ?>
				<?php
				$checked      = in_array( $location->ID, $assigned_ids, true );
				$order_key    = "owc_order_at_location_{$location->ID}";
				$order_value  = get_post_meta( $post->ID, $order_key, true );
				?>
				<tr>
					<td>
						<label>
							<input type="checkbox" name="owc_location_page_id[]" value="<?php echo esc_attr( $location->ID ); ?>" <?php checked( $checked ); ?>>
							<?php echo esc_html( $location->post_title ); ?>
						</label>
					</td>
					<td style="width:60px; text-align:right;">
						<input type="number" style="width:50px;" placeholder="order" name="owc_order_at_location[<?php echo esc_attr( $location->ID ); ?>]" value="<?php echo esc_attr( $order_value ); ?>">
					</td>
				</tr>
			<?php endforeach; ?>
		</table>
	<?php endif; ?>
	<?php
}

function owc_save_practitioner_meta( $post_id ) {
	if ( ! isset( $_POST['owc_practitioner_meta_nonce'] ) || ! wp_verify_nonce( $_POST['owc_practitioner_meta_nonce'], 'owc_save_practitioner_meta' ) ) {
		return;
	}

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	foreach ( owc_practitioner_scalar_field_keys() as $key ) {
		$value = isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
		update_post_meta( $post_id, $key, $value );
	}

	if ( ! empty( $_POST['owc_practitioner_all_locations'] ) ) {
		update_post_meta( $post_id, 'owc_practitioner_all_locations', '1' );
	} else {
		delete_post_meta( $post_id, 'owc_practitioner_all_locations' );
	}

	// Rebuild the relationship + per-location order from scratch on every save.
	delete_post_meta( $post_id, 'owc_location_page_id' );
	foreach ( owc_get_location_pages() as $location ) {
		delete_post_meta( $post_id, "owc_order_at_location_{$location->ID}" );
	}

	$submitted_ids = isset( $_POST['owc_location_page_id'] ) ? array_map( 'intval', (array) $_POST['owc_location_page_id'] ) : array();
	$submitted_order = isset( $_POST['owc_order_at_location'] ) ? (array) $_POST['owc_order_at_location'] : array();

	foreach ( $submitted_ids as $location_id ) {
		if ( ! owc_is_location_page( $location_id ) ) {
			continue;
		}

		add_post_meta( $post_id, 'owc_location_page_id', $location_id, false );

		if ( isset( $submitted_order[ $location_id ] ) && '' !== $submitted_order[ $location_id ] ) {
			update_post_meta( $post_id, "owc_order_at_location_{$location_id}", (int) $submitted_order[ $location_id ] );
		}
	}
}
add_action( 'save_post_owc_practitioner', 'owc_save_practitioner_meta' );
