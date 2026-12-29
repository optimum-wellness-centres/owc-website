<?php
// Standalone names keep these examples separate from the original WordPress plugin.

function owc_example_parse_services( $raw ) {
	$services = array();

	if ( ! $raw ) {
		return $services;
	}

	foreach ( preg_split( '/\r\n|\r|\n/', trim( $raw ) ) as $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}
		list( $name, $url ) = array_pad( array_map( 'trim', explode( '|', $line, 2 ) ), 2, '' );
		if ( $name ) {
			$services[] = array( 'name' => $name, 'url' => $url );
		}
	}

	return $services;
}

function owc_example_format_time( $time_24h ) {
	if ( ! $time_24h ) {
		return '';
	}
	$parsed = DateTime::createFromFormat( 'H:i', $time_24h );
	return $parsed ? $parsed->format( 'g:i A' ) : '';
}

function owc_example_get_hours( $page_id ) {
	$days = array(
		'mon' => 'Monday',
		'tue' => 'Tuesday',
		'wed' => 'Wednesday',
		'thu' => 'Thursday',
		'fri' => 'Friday',
		'sat' => 'Saturday',
		'sun' => 'Sunday',
	);

	$hours    = array();
	$has_open = false;

	foreach ( $days as $key => $label ) {
		$open  = owc_example_format_time( get_post_meta( $page_id, "owc_hours_{$key}_open", true ) );
		$close = owc_example_format_time( get_post_meta( $page_id, "owc_hours_{$key}_close", true ) );
		if ( $open && $close ) {
			$has_open = true;
		}
		$hours[] = array(
			'label' => $label,
			'text'  => ( $open && $close ) ? "{$open} \xe2\x80\x93 {$close}" : 'Closed',
		);
	}

	return $has_open ? $hours : array();
}
