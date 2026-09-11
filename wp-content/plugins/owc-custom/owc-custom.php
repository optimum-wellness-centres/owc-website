<?php
/**
 * Plugin Name: OWC Custom
 * Description: Site-specific functionality for Optimum Wellness Centres — the home for custom PHP that must not live in Divi or third-party plugin code.
 * Version: 1.0.0
 * Author: Optimum Wellness Centres
 * Text Domain: owc-custom
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/cpt-practitioner.php';
require_once __DIR__ . '/includes/taxonomy-practitioner-role.php';
require_once __DIR__ . '/includes/meta-location.php';
require_once __DIR__ . '/includes/meta-practitioner.php';
require_once __DIR__ . '/includes/divi-integration.php';
require_once __DIR__ . '/includes/neuropathy-page.php';
require_once __DIR__ . '/includes/modality-sync/bootstrap.php';
