<?php
defined( 'ABSPATH' ) || exit;

/**
 * Modality sync: turns the OWC provider-locator workbook (Dropbox) into
 * each clinic's `owc_location_services` list.
 *
 * This file only loads the classes below — the actual run is triggered by
 * wp-content/plugins/owc-custom/bin/modality-sync.php (a plain PHP CLI
 * script, not tied to WP-CLI being installed). See that file and
 * includes/modality-sync/README.md for how to run it.
 */
require __DIR__ . '/config.php';
require __DIR__ . '/class-owc-xlsx-reader.php';
require __DIR__ . '/class-owc-modality-parser.php';
require __DIR__ . '/class-owc-llm-classifier.php';
require __DIR__ . '/class-owc-modality-sync.php';
require __DIR__ . '/class-owc-practitioner-match.php';

/**
 * Directory for this feature's runtime state (LLM cache, last-run hash,
 * audit log). Never in git — uploads/ is excluded by the repo's .gitignore.
 */
function owc_modality_sync_state_dir() {
	$dir = trailingslashit( wp_upload_dir()['basedir'] ) . 'owc-modality-sync/';
	wp_mkdir_p( $dir );
	return $dir;
}
