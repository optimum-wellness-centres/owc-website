<?php
defined( 'ABSPATH' ) || exit;

/**
 * Clinic hours sync: pulls each clinic's regular opening hours from its
 * Google Business Profile (Places API, New) into the owc_hours_* meta that
 * the Locations page and the clinic page header already render.
 *
 * - Runs once a day on WP-Cron, plus on demand from Tools → Clinic Hours Sync.
 * - Until "auto-apply" is switched on there, it only records what Google
 *   says and shows the differences; nothing on the site changes unless
 *   someone clicks Apply. Once it's on, a clinic whose hours source is
 *   "Google" is updated automatically whenever its listing changes.
 * - A clinic set to "Manual" (Clinic Location Details meta box) is never
 *   touched — for when Google is behind or wrong.
 * - The API key is read from the OWC_GOOGLE_PLACES_KEY constant in
 *   wp-config.php, sent in a request header (never a URL), and never
 *   stored, printed, or logged.
 */

define( 'OWC_HOURS_SYNC_CRON_HOOK', 'owc_hours_sync_daily' );
define( 'OWC_HOURS_SYNC_DAYS', array( 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' ) );

function owc_hours_sync_api_key() {
	return defined( 'OWC_GOOGLE_PLACES_KEY' ) ? (string) OWC_GOOGLE_PLACES_KEY : '';
}

function owc_hours_sync_auto_apply_enabled() {
	return (bool) get_option( 'owc_hours_sync_auto_apply', false );
}

function owc_hours_sync_locations() {
	return get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'post_parent'    => OWC_LOCATION_PARENT_PAGE_ID,
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
}

/**
 * The site's current hours for a clinic, as day => [open, close] ("HH:MM",
 * both '' when closed).
 */
function owc_hours_sync_site_hours( $page_id ) {
	$hours = array();
	foreach ( OWC_HOURS_SYNC_DAYS as $day ) {
		$hours[ $day ] = array(
			(string) get_post_meta( $page_id, "owc_hours_{$day}_open", true ),
			(string) get_post_meta( $page_id, "owc_hours_{$day}_close", true ),
		);
	}
	return $hours;
}

function owc_hours_sync_request( $url, $args ) {
	$args['timeout']                  = 20;
	$args['headers']['X-Goog-Api-Key'] = owc_hours_sync_api_key();

	$response = wp_remote_request( $url, $args );
	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'owc_hours_http', 'Could not reach Google: ' . $response->get_error_message() );
	}

	$body = json_decode( wp_remote_retrieve_body( $response ), true );
	$code = wp_remote_retrieve_response_code( $response );
	if ( 200 !== $code ) {
		$message = isset( $body['error']['message'] ) ? $body['error']['message'] : 'HTTP ' . $code;
		return new WP_Error( 'owc_hours_api', 'Google returned an error: ' . $message );
	}

	return is_array( $body ) ? $body : array();
}

/**
 * Finds a clinic's Google listing by name + street address. Only accepts a
 * result whose name is an Optimum Wellness Centres listing, so a near-miss
 * (a neighbouring business at the same address) is never saved.
 */
function owc_hours_sync_find_place_id( $page_id ) {
	$address = trim( get_post_meta( $page_id, 'owc_location_address_line1', true ) . ', ' . get_post_meta( $page_id, 'owc_location_city', true ), ', ' );
	if ( '' === $address ) {
		return new WP_Error( 'owc_hours_no_address', 'No address on this clinic page to search Google with.' );
	}

	$body = owc_hours_sync_request(
		'https://places.googleapis.com/v1/places:searchText',
		array(
			'method'  => 'POST',
			'headers' => array(
				'Content-Type'     => 'application/json',
				'X-Goog-FieldMask' => 'places.id,places.displayName',
			),
			'body'    => wp_json_encode( array( 'textQuery' => 'Optimum Wellness Centres ' . get_the_title( $page_id ) . ' ' . $address ) ),
		)
	);
	if ( is_wp_error( $body ) ) {
		return $body;
	}

	// The listing name must also contain the clinic's own name (spacing
	// ignored: "Trans Canada" vs "Transcanada") — otherwise a clinic with no
	// listing of its own, like CPS Onsite, gets the nearest other clinic's.
	$squash = function( $s ) {
		return strtolower( preg_replace( '/[^a-z]/i', '', $s ) );
	};
	$clinic = $squash( get_the_title( $page_id ) );

	foreach ( isset( $body['places'] ) ? $body['places'] : array() as $place ) {
		$name = isset( $place['displayName']['text'] ) ? $place['displayName']['text'] : '';
		if ( false !== stripos( $name, 'Optimum Wellness' ) && false !== strpos( $squash( $name ), $clinic ) && ! empty( $place['id'] ) ) {
			return $place['id'];
		}
	}

	return new WP_Error( 'owc_hours_no_match', 'No Optimum Wellness Centres listing found on Google at this address.' );
}

/**
 * Google's regularOpeningHours → day => [open, close]. A day with more than
 * one period (e.g. a lunch break) collapses to earliest open / latest
 * close, since the site shows one range per day; those days are returned
 * in $notes so the admin screen can say so.
 */
function owc_hours_sync_normalize( $opening_hours, &$notes = array() ) {
	$google_days = array( 'sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat' );
	$ranges      = array_fill_keys( OWC_HOURS_SYNC_DAYS, array() );
	$fmt         = function( $point ) {
		return sprintf( '%02d:%02d', isset( $point['hour'] ) ? $point['hour'] : 0, isset( $point['minute'] ) ? $point['minute'] : 0 );
	};

	foreach ( isset( $opening_hours['periods'] ) ? $opening_hours['periods'] : array() as $period ) {
		if ( ! isset( $period['open']['day'] ) ) {
			continue;
		}
		$day = $google_days[ (int) $period['open']['day'] ];
		// No close time = open 24 hours.
		$close            = isset( $period['close'] ) ? $fmt( $period['close'] ) : '23:59';
		$ranges[ $day ][] = array( $fmt( $period['open'] ), $close );
	}

	$hours = array();
	$notes = array();
	foreach ( $ranges as $day => $list ) {
		if ( ! $list ) {
			$hours[ $day ] = array( '', '' );
			continue;
		}
		if ( count( $list ) > 1 ) {
			$notes[] = $day;
		}
		$hours[ $day ] = array( min( wp_list_pluck( $list, 0 ) ), max( wp_list_pluck( $list, 1 ) ) );
	}

	return $hours;
}

/**
 * Fetches Google's current hours for one clinic and stores them (meta
 * owc_hours_google), resolving and saving its Place ID first if needed.
 * Returns the normalized hours or a WP_Error.
 */
function owc_hours_sync_fetch( $page_id ) {
	$place_id = get_post_meta( $page_id, 'owc_google_place_id', true );
	if ( ! $place_id ) {
		$place_id = owc_hours_sync_find_place_id( $page_id );
		if ( is_wp_error( $place_id ) ) {
			// A definite "no listing" is remembered; a network/API error is
			// retried next run.
			if ( in_array( $place_id->get_error_code(), array( 'owc_hours_no_match', 'owc_hours_no_address' ), true ) ) {
				update_post_meta( $page_id, 'owc_google_place_id', 'none' );
				delete_post_meta( $page_id, 'owc_hours_google' );
			}
			return $place_id;
		}
		update_post_meta( $page_id, 'owc_google_place_id', $place_id );
	}

	$body = owc_hours_sync_request(
		'https://places.googleapis.com/v1/places/' . rawurlencode( $place_id ),
		array(
			'method'  => 'GET',
			'headers' => array( 'X-Goog-FieldMask' => 'regularOpeningHours,businessStatus' ),
		)
	);
	if ( is_wp_error( $body ) ) {
		return $body;
	}

	if ( isset( $body['businessStatus'] ) && 'OPERATIONAL' !== $body['businessStatus'] ) {
		return new WP_Error( 'owc_hours_status', 'Google lists this clinic as ' . strtolower( str_replace( '_', ' ', $body['businessStatus'] ) ) . '.' );
	}
	if ( empty( $body['regularOpeningHours']['periods'] ) ) {
		return new WP_Error( 'owc_hours_none', 'The Google listing has no regular hours set.' );
	}

	$notes = array();
	$hours = owc_hours_sync_normalize( $body['regularOpeningHours'], $notes );

	update_post_meta(
		$page_id,
		'owc_hours_google',
		array(
			'hours'   => $hours,
			'split'   => $notes,
			'fetched' => time(),
		)
	);

	return $hours;
}

function owc_hours_sync_apply( $page_id, $hours, $reason ) {
	$before = owc_hours_sync_site_hours( $page_id );

	foreach ( OWC_HOURS_SYNC_DAYS as $day ) {
		update_post_meta( $page_id, "owc_hours_{$day}_open", $hours[ $day ][0] );
		update_post_meta( $page_id, "owc_hours_{$day}_close", $hours[ $day ][1] );
	}

	$log   = (array) get_option( 'owc_hours_sync_log', array() );
	$log[] = array(
		'time'   => time(),
		'page'   => $page_id,
		'reason' => $reason,
		'before' => $before,
		'after'  => $hours,
	);
	update_option( 'owc_hours_sync_log', array_slice( $log, -100 ), false );
}

/**
 * The daily run: fetch every clinic, and (only if auto-apply is on) update
 * the ones set to follow Google whose hours differ. Errors leave that
 * clinic's hours exactly as they were.
 */
function owc_hours_sync_run() {
	if ( '' === owc_hours_sync_api_key() ) {
		return;
	}

	$summary = array( 'time' => time(), 'clinics' => array() );

	foreach ( owc_hours_sync_locations() as $page ) {
		$manual = 'manual' === get_post_meta( $page->ID, 'owc_hours_source', true );

		// Clinics with no listing (CPS Onsite, Corporate Office) are skipped
		// rather than re-searched every day once a search has come up empty.
		if ( 'none' === get_post_meta( $page->ID, 'owc_google_place_id', true ) ) {
			delete_post_meta( $page->ID, 'owc_hours_google' );
			$summary['clinics'][ $page->ID ] = 'not on Google';
			continue;
		}

		$hours = owc_hours_sync_fetch( $page->ID );
		if ( is_wp_error( $hours ) ) {
			$summary['clinics'][ $page->ID ] = $hours->get_error_message();
			continue;
		}

		$differs = $hours !== owc_hours_sync_site_hours( $page->ID );
		if ( $differs && ! $manual && owc_hours_sync_auto_apply_enabled() ) {
			owc_hours_sync_apply( $page->ID, $hours, 'auto' );
			$summary['clinics'][ $page->ID ] = 'updated from Google';
		} else {
			$summary['clinics'][ $page->ID ] = $differs ? 'differs' : 'matches';
		}
	}

	update_option( 'owc_hours_sync_last_run', $summary, false );
}
add_action( OWC_HOURS_SYNC_CRON_HOOK, 'owc_hours_sync_run' );

function owc_hours_sync_schedule() {
	if ( '' !== owc_hours_sync_api_key() && ! wp_next_scheduled( OWC_HOURS_SYNC_CRON_HOOK ) ) {
		// 3am Calgary time, after any end-of-day GBP edits.
		$next = new DateTime( 'tomorrow 03:00', new DateTimeZone( 'America/Edmonton' ) );
		wp_schedule_event( $next->getTimestamp(), 'daily', OWC_HOURS_SYNC_CRON_HOOK );
	}
}
add_action( 'init', 'owc_hours_sync_schedule' );

/* ---------------------------------------------------------------------------
 * Tools → Clinic Hours Sync
 * ------------------------------------------------------------------------- */

function owc_hours_sync_admin_menu() {
	add_management_page( 'Clinic Hours Sync', 'Clinic Hours Sync', 'edit_pages', 'owc-hours-sync', 'owc_hours_sync_render_admin' );
}
add_action( 'admin_menu', 'owc_hours_sync_admin_menu' );

function owc_hours_sync_format( $range ) {
	if ( '' === $range[0] ) {
		return 'Closed';
	}
	$f = function( $t ) {
		return str_replace( ':00 ', ' ', date( 'g:i A', strtotime( $t ) ) );
	};
	return $f( $range[0] ) . ' – ' . $f( $range[1] );
}

function owc_hours_sync_handle_action() {
	check_admin_referer( 'owc_hours_sync' );
	$do      = isset( $_POST['owc_do'] ) ? sanitize_key( $_POST['owc_do'] ) : '';
	$page_id = isset( $_POST['page_id'] ) ? absint( $_POST['page_id'] ) : 0;
	$message = '';

	if ( 'toggle_auto' === $do && current_user_can( 'manage_options' ) ) {
		update_option( 'owc_hours_sync_auto_apply', ! owc_hours_sync_auto_apply_enabled() );
		$message = owc_hours_sync_auto_apply_enabled() ? 'auto_on' : 'auto_off';
	} elseif ( 'check' === $do && current_user_can( 'edit_pages' ) ) {
		owc_hours_sync_run();
		$message = 'checked';
	} elseif ( in_array( $do, array( 'apply', 'apply_all' ), true ) && current_user_can( 'edit_pages' ) ) {
		$ids = 'apply' === $do ? array( $page_id ) : wp_list_pluck( owc_hours_sync_locations(), 'ID' );
		foreach ( $ids as $id ) {
			$google = get_post_meta( $id, 'owc_hours_google', true );
			if ( ! owc_is_location_page( $id ) || empty( $google['hours'] ) ) {
				continue;
			}
			if ( 'apply_all' === $do && 'manual' === get_post_meta( $id, 'owc_hours_source', true ) ) {
				continue;
			}
			if ( $google['hours'] !== owc_hours_sync_site_hours( $id ) ) {
				owc_hours_sync_apply( $id, $google['hours'], 'manual apply by ' . wp_get_current_user()->user_login );
			}
		}
		$message = 'applied';
	}

	wp_safe_redirect( add_query_arg( array( 'page' => 'owc-hours-sync', 'owc_msg' => $message ), admin_url( 'tools.php' ) ) );
	exit;
}
add_action( 'admin_post_owc_hours_sync', 'owc_hours_sync_handle_action' );

function owc_hours_sync_button( $do, $label, $page_id = 0, $class = 'button' ) {
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
		<?php wp_nonce_field( 'owc_hours_sync' ); ?>
		<input type="hidden" name="action" value="owc_hours_sync">
		<input type="hidden" name="owc_do" value="<?php echo esc_attr( $do ); ?>">
		<input type="hidden" name="page_id" value="<?php echo esc_attr( $page_id ); ?>">
		<button type="submit" class="<?php echo esc_attr( $class ); ?>"><?php echo esc_html( $label ); ?></button>
	</form>
	<?php
}

function owc_hours_sync_render_admin() {
	$auto     = owc_hours_sync_auto_apply_enabled();
	$last_run = get_option( 'owc_hours_sync_last_run' );
	$messages = array(
		'checked'  => 'Checked Google for every clinic.',
		'applied'  => 'Google hours applied.',
		'auto_on'  => 'Auto-apply is on. Clinics set to follow Google will now update on their own.',
		'auto_off' => 'Auto-apply is off. Nothing will change without someone clicking Apply.',
	);
	$msg      = isset( $_GET['owc_msg'] ) ? sanitize_key( $_GET['owc_msg'] ) : '';
	$days     = array( 'mon' => 'Mon', 'tue' => 'Tue', 'wed' => 'Wed', 'thu' => 'Thu', 'fri' => 'Fri', 'sat' => 'Sat', 'sun' => 'Sun' );
	?>
	<div class="wrap">
		<h1>Clinic Hours Sync</h1>
		<?php if ( isset( $messages[ $msg ] ) ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $messages[ $msg ] ); ?></p></div>
		<?php endif; ?>

		<?php if ( '' === owc_hours_sync_api_key() ) : ?>
			<div class="notice notice-error"><p>No Google Places API key on this site. Define <code>OWC_GOOGLE_PLACES_KEY</code> in <code>wp-config.php</code> to enable the sync.</p></div>
			<?php return; ?>
		<?php endif; ?>

		<p>Hours are read from each clinic's Google Business Profile once a day. To change a clinic's hours, update its Google listing; the website follows within a day.</p>

		<div class="card" style="max-width:none">
			<h2 style="margin-top:0">Auto-apply: <?php echo $auto ? '<span style="color:#008a20">On</span>' : '<span style="color:#b32d2e">Off</span>'; ?></h2>
			<p>
				<?php if ( $auto ) : ?>
					Clinics set to follow Google are updated automatically when their listing changes.
				<?php else : ?>
					Google's hours are checked and shown below, but the website keeps its current hours until someone clicks Apply or turns this on.
				<?php endif; ?>
			</p>
			<p>
				<?php
				if ( current_user_can( 'manage_options' ) ) {
					owc_hours_sync_button( 'toggle_auto', $auto ? 'Turn auto-apply off' : 'Turn auto-apply on', 0, $auto ? 'button' : 'button button-primary' );
					echo ' ';
				}
				owc_hours_sync_button( 'check', 'Check Google now' );
				echo ' ';
				owc_hours_sync_button( 'apply_all', 'Apply Google hours to all differing clinics' );
				?>
			</p>
			<p class="description">
				Last checked: <?php echo $last_run ? esc_html( wp_date( 'M j, Y g:i A', $last_run['time'] ) ) : 'never'; ?>.
				Next automatic check: <?php $next = wp_next_scheduled( OWC_HOURS_SYNC_CRON_HOOK ); echo $next ? esc_html( wp_date( 'M j, Y g:i A', $next ) ) : 'not scheduled'; ?>.
			</p>
		</div>

		<table class="widefat striped" style="margin-top:20px">
			<thead>
				<tr><th>Clinic</th><th>Follows</th><th>Status</th><th>Differences (website → Google)</th><th></th></tr>
			</thead>
			<tbody>
			<?php foreach ( owc_hours_sync_locations() as $page ) : ?>
				<?php
				$place_id = get_post_meta( $page->ID, 'owc_google_place_id', true );
				$google   = get_post_meta( $page->ID, 'owc_hours_google', true );
				$site     = owc_hours_sync_site_hours( $page->ID );
				$manual   = 'manual' === get_post_meta( $page->ID, 'owc_hours_source', true );
				$status   = isset( $last_run['clinics'][ $page->ID ] ) ? $last_run['clinics'][ $page->ID ] : 'not checked yet';
				$diffs    = array();
				if ( ! empty( $google['hours'] ) ) {
					foreach ( $days as $key => $label ) {
						if ( $google['hours'][ $key ] !== $site[ $key ] ) {
							$diffs[] = '<strong>' . esc_html( $label ) . '</strong> ' . esc_html( owc_hours_sync_format( $site[ $key ] ) ) . ' → ' . esc_html( owc_hours_sync_format( $google['hours'][ $key ] ) );
						}
					}
					foreach ( (array) $google['split'] as $key ) {
						$diffs[] = '<em>' . esc_html( $days[ $key ] ) . ' has a break on Google; the website shows one range for it.</em>';
					}
				}
				?>
				<tr>
					<td>
						<a href="<?php echo esc_url( get_edit_post_link( $page->ID ) ); ?>"><?php echo esc_html( $page->post_title ); ?></a>
						<?php if ( $place_id && 'none' !== $place_id ) : ?>
							<br><a href="<?php echo esc_url( 'https://www.google.com/maps/place/?q=place_id:' . $place_id ); ?>" target="_blank" rel="noopener">Google listing</a>
						<?php endif; ?>
					</td>
					<td><?php echo $manual ? 'Manual (never synced)' : 'Google'; ?></td>
					<td><?php echo esc_html( ucfirst( $status ) ); ?></td>
					<td><?php echo $diffs ? implode( '<br>', $diffs ) : ( ! empty( $google['hours'] ) ? 'None' : '—' ); // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts above. ?></td>
					<td>
						<?php
						if ( $diffs && ! empty( $google['hours'] ) && $google['hours'] !== $site ) {
							owc_hours_sync_button( 'apply', 'Apply Google hours', $page->ID );
						}
						?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>

		<p class="description" style="margin-top:12px">
			To stop a clinic syncing (e.g. while its Google listing is out of date), open its page and set <em>Hours source</em> to Manual in Clinic Location Details.
			Clinics without a Google listing have their Google Place ID set to <code>none</code>. Every change made by the sync is kept in a log (option <code>owc_hours_sync_log</code>) with the hours before and after.
		</p>
	</div>
	<?php
}
