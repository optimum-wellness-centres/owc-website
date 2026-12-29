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
require_once __DIR__ . '/includes/divi-specs.php';
require_once __DIR__ . '/includes/divi-integration.php';
require_once __DIR__ . '/includes/neuropathy-page.php';
require_once __DIR__ . '/includes/collage-hero.php';
require_once __DIR__ . '/includes/team-directory-page.php';
require_once __DIR__ . '/includes/locations-page.php';
require_once __DIR__ . '/includes/hours-sync.php';
require_once __DIR__ . '/includes/home-hero.php';
require_once __DIR__ . '/includes/home-intro.php';
require_once __DIR__ . '/includes/google-rating.php';
require_once __DIR__ . '/includes/page-speed.php';
require_once __DIR__ . '/includes/home-blog.php';
require_once __DIR__ . '/includes/homepage.php';
require_once __DIR__ . '/includes/blogs-page.php';
require_once __DIR__ . '/includes/services-page.php';
require_once __DIR__ . '/includes/seo-cleanup.php';
require_once __DIR__ . '/includes/alt-brand.php';
require_once __DIR__ . '/includes/yoast-rendered-analysis.php';
require_once __DIR__ . '/includes/faq-schema.php';
require_once __DIR__ . '/includes/about-page.php';
require_once __DIR__ . '/includes/layout-fixes.php';
require_once __DIR__ . '/includes/retired-redirects.php';
require_once __DIR__ . '/includes/media-versioning.php';
require_once __DIR__ . '/includes/services-grid.php';
require_once __DIR__ . '/includes/mobile-header.php';
require_once __DIR__ . '/includes/services-menu.php';
require_once __DIR__ . '/includes/service-intro-layout.php';
require_once __DIR__ . '/includes/service-page-redesign.php';
require_once __DIR__ . '/includes/faq-page.php';
require_once __DIR__ . '/includes/careers-page.php';
require_once __DIR__ . '/includes/contact-page.php';
require_once __DIR__ . '/includes/modern-shell.php';
require_once __DIR__ . '/includes/clinic-hero-eyebrow.php';
require_once __DIR__ . '/includes/modality-sync/bootstrap.php';

require_once __DIR__ . '/includes/patient-education-page.php';

require_once __DIR__ . '/includes/service-hero-preview.php';

require_once __DIR__ . '/includes/stretchmail-signup.php';
require_once __DIR__ . '/includes/sa-slider.php';
require_once __DIR__ . '/includes/divi-convert.php';
