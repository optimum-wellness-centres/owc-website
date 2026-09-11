#!/usr/bin/env php
<?php
/**
 * OWC provider-locator -> location-services sync.
 *
 * Plain PHP CLI entry point (not a WP-CLI command) so it runs anywhere PHP
 * can — no dependency on WP-CLI being installed, locally or on production.
 *
 * Usage:
 *   php modality-sync.php [--file=/path/to/local.xlsx] [--apply] [--skip-llm] [--practitioner-preview]
 *
 *   (no flags)               Dry run against the configured Dropbox workbook.
 *   --file=PATH               Use a local .xlsx instead of fetching Dropbox (testing).
 *   --apply                   Write the additions to each location's owc_location_services.
 *                              Removal-flags are always report-only, never applied.
 *   --skip-llm                Skip the free-text classification step (tab-derived services only).
 *   --practitioner-preview    Also print the read-only Phase 3 practitioner-match preview.
 *
 * Exit code is non-zero if the run hit any errors (bad fetch, bad parse,
 * Anthropic API failures) — safe to use in a cron job's own error handling.
 */

defined( 'WP_USE_THEMES' ) || define( 'WP_USE_THEMES', false );

// Walk up from this file to find wp-load.php — this script lives at
// wp-content/plugins/owc-custom/bin/, four levels below the WP root.
$dir = __DIR__;
$wp_load = null;
for ( $i = 0; $i < 6; $i++ ) {
	$candidate = $dir . '/wp-load.php';
	if ( file_exists( $candidate ) ) {
		$wp_load = $candidate;
		break;
	}
	$dir = dirname( $dir );
}
if ( ! $wp_load ) {
	fwrite( STDERR, "Could not locate wp-load.php above " . __DIR__ . "\n" );
	exit( 2 );
}
require $wp_load;

if ( ! class_exists( 'OWC_Modality_Sync' ) ) {
	fwrite( STDERR, "OWC_Modality_Sync class not loaded — is the owc-custom plugin active?\n" );
	exit( 2 );
}

$opts = getopt( '', array( 'file:', 'apply', 'skip-llm', 'practitioner-preview' ) );

$sync = new OWC_Modality_Sync();
$report = $sync->run(
	array(
		'file'     => $opts['file'] ?? null,
		'apply'    => isset( $opts['apply'] ),
		'skip_llm' => isset( $opts['skip-llm'] ),
	)
);

echo $sync->render_text( $report );
echo "\n";

if ( isset( $opts['practitioner-preview'] ) ) {
	$matcher = new OWC_Practitioner_Match();
	$rows    = $matcher->report( $report['providers'] );
	echo "\n" . $matcher->render_text( $rows );
}

exit( empty( $report['errors'] ) ? 0 : 1 );
