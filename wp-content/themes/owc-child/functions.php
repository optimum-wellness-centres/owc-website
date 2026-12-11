<?php
defined( 'ABSPATH' ) || exit;

if ( ! defined( 'OWC_MAPBOX_TOKEN' ) ) {
    define( 'OWC_MAPBOX_TOKEN', getenv( 'OWC_MAPBOX_TOKEN' ) ?: '' );
}

function owc_child_enqueue_styles() {
	wp_enqueue_style( 'divi-style', get_template_directory_uri() . '/style.css' );
	// Versioned by file mtime (a fixed '1.0.0' made Cloudflare/browsers keep serving a stale
	// style.css for hours after a change — staging showed the old header menu).
	$style_path = get_stylesheet_directory() . '/style.css';
	wp_enqueue_style(
		'owc-child-style',
		get_stylesheet_uri(),
		array( 'divi-style' ),
		file_exists( $style_path ) ? filemtime( $style_path ) : wp_get_theme()->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'owc_child_enqueue_styles' );

/**
 * Page-specific CSS: only loads on pages using the "OWC Neuropathy" template,
 * so nothing here can affect any other OWC page. All rules are additionally
 * scoped under .owc-neuropathy-page in the stylesheet itself.
 */
function owc_child_enqueue_neuropathy_styles() {
	if ( ! is_page() || ! is_page_template( 'owc-neuropathy.php' ) ) {
		return;
	}

	$path = get_stylesheet_directory() . '/neuropathy.css';

	wp_enqueue_style(
		'owc-neuropathy',
		get_stylesheet_directory_uri() . '/neuropathy.css',
		array( 'owc-child-style' ),
		file_exists( $path ) ? filemtime( $path ) : wp_get_theme()->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'owc_child_enqueue_neuropathy_styles' );

/**
 * Page-specific CSS: only loads on the "Our Team" page (ID 37 —
 * OWC_LOCATION_PARENT_PAGE_ID), so nothing here can affect any other OWC
 * page. All rules are additionally scoped under .owc-team-directory-page
 * in the stylesheet itself.
 */
function owc_child_enqueue_team_directory_styles() {
	if ( ! is_page( 37 ) ) {
		return;
	}

	$path = get_stylesheet_directory() . '/our-team.css';

	wp_enqueue_style(
		'owc-our-team',
		get_stylesheet_directory_uri() . '/our-team.css',
		array( 'owc-child-style' ),
		file_exists( $path ) ? filemtime( $path ) : wp_get_theme()->get( 'Version' )
	);

	// Loads a tile's hover (interior) photo on first hover/focus/touch.
	$js_path = get_stylesheet_directory() . '/team-directory.js';
	wp_enqueue_script(
		'owc-team-directory',
		get_stylesheet_directory_uri() . '/team-directory.js',
		array(),
		file_exists( $js_path ) ? filemtime( $js_path ) : wp_get_theme()->get( 'Version' ),
		array( 'in_footer' => true, 'strategy' => 'defer' )
	);
}
add_action( 'wp_enqueue_scripts', 'owc_child_enqueue_team_directory_styles' );

/**
 * Page-specific CSS: only loads on the "About Us" page (ID 38). Rules are
 * scoped under .owc-about-page in the stylesheet itself.
 */
function owc_child_enqueue_about_styles() {
	if ( ! is_page( 38 ) ) {
		return;
	}

	$path = get_stylesheet_directory() . '/about-us.css';

	wp_enqueue_style(
		'owc-about-us',
		get_stylesheet_directory_uri() . '/about-us.css',
		array( 'owc-child-style' ),
		file_exists( $path ) ? filemtime( $path ) : wp_get_theme()->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'owc_child_enqueue_about_styles' );

/**
 * Page-specific CSS: only loads on the "FAQ" page (ID 39). Rules are
 * scoped under .owc-faq-page in the stylesheet itself.
 */
function owc_child_enqueue_faq_styles() {
	if ( ! is_page( 39 ) ) {
		return;
	}

	$path = get_stylesheet_directory() . '/faq.css';

	wp_enqueue_style(
		'owc-faq',
		get_stylesheet_directory_uri() . '/faq.css',
		array( 'owc-child-style' ),
		file_exists( $path ) ? filemtime( $path ) : wp_get_theme()->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'owc_child_enqueue_faq_styles' );

/**
 * Shared collage hero (Careers + Our Team banners).
 */
function owc_child_enqueue_collage_hero_styles() {
	if ( ! is_page( array( 37, 44 ) ) ) {
		return;
	}

	$path = get_stylesheet_directory() . '/collage-hero.css';

	wp_enqueue_style(
		'owc-collage-hero',
		get_stylesheet_directory_uri() . '/collage-hero.css',
		array( 'owc-child-style' ),
		file_exists( $path ) ? filemtime( $path ) : wp_get_theme()->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'owc_child_enqueue_collage_hero_styles' );

/**
 * Shared services photo grid on the service pages (see owc-custom services-grid.php):
 * load its stylesheet only on pages that carry the old tile block it replaces, or the
 * [owc_svc_grid] module that converted service pages store instead.
 */
function owc_child_enqueue_services_grid_styles() {
	$stored = is_singular( 'page' ) ? (string) get_post_field( 'post_content', get_queried_object_id() ) : '';
	// Old tile block (replaced at render time) or a converted page's [owc_svc_grid] module.
	if ( false === strpos( $stored, '<strong>AND MUCH MORE</strong>' ) && false === strpos( $stored, '[owc_svc_grid' ) ) {
		return;
	}

	$path = get_stylesheet_directory() . '/services-grid.css';

	wp_enqueue_style(
		'owc-services-grid',
		get_stylesheet_directory_uri() . '/services-grid.css',
		array( 'owc-child-style' ),
		file_exists( $path ) ? filemtime( $path ) : wp_get_theme()->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'owc_child_enqueue_services_grid_styles' );

/**
 * Mobile header: inserts the logo (linking home) into the sticky Max Mega Menu bar.
 * The script is tiny and a no-op above 767px (the bar is hidden there).
 */
function owc_child_enqueue_mobile_header() {
	$path = get_stylesheet_directory() . '/owc-mobile-header.js';

	wp_enqueue_script(
		'owc-mobile-header',
		get_stylesheet_directory_uri() . '/owc-mobile-header.js',
		array(),
		file_exists( $path ) ? filemtime( $path ) : wp_get_theme()->get( 'Version' ),
		true
	);
	wp_localize_script( 'owc-mobile-header', 'owcMobileHeader', array( 'home' => home_url( '/' ) ) );
}
add_action( 'wp_enqueue_scripts', 'owc_child_enqueue_mobile_header' );

/**
 * Page-specific CSS: only loads on the "Careers" page (ID 44). Rules are
 * scoped under .owc-careers-page in the stylesheet itself.
 */
function owc_child_enqueue_careers_styles() {
	if ( ! is_page( 44 ) ) {
		return;
	}

	$path = get_stylesheet_directory() . '/careers.css';

	wp_enqueue_style(
		'owc-careers',
		get_stylesheet_directory_uri() . '/careers.css',
		array( 'owc-child-style' ),
		file_exists( $path ) ? filemtime( $path ) : wp_get_theme()->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'owc_child_enqueue_careers_styles' );

function owc_child_enqueue_careers_script() {
	if ( ! is_page( 44 ) ) {
		return;
	}

	$path = get_stylesheet_directory() . '/careers-gallery.js';

	wp_enqueue_script(
		'owc-careers-gallery',
		get_stylesheet_directory_uri() . '/careers-gallery.js',
		array(),
		file_exists( $path ) ? filemtime( $path ) : wp_get_theme()->get( 'Version' ),
		true
	);
}
add_action( 'wp_enqueue_scripts', 'owc_child_enqueue_careers_script' );

/**
 * Page-specific CSS: only loads on the "Contact Us" page (ID 41). Rules are
 * scoped under .owc-contact-page in the stylesheet itself.
 */
function owc_child_enqueue_contact_styles() {
	// The form + details block (contact-form.css) is also on the front page.
	if ( is_page( 41 ) || is_front_page() ) {
		$form_path = get_stylesheet_directory() . '/contact-form.css';

		wp_enqueue_style(
			'owc-contact-form',
			get_stylesheet_directory_uri() . '/contact-form.css',
			array( 'owc-child-style' ),
			file_exists( $form_path ) ? filemtime( $form_path ) : wp_get_theme()->get( 'Version' )
		);
	}

	if ( ! is_page( 41 ) ) {
		return;
	}

	$path = get_stylesheet_directory() . '/contact.css';

	wp_enqueue_style(
		'owc-contact',
		get_stylesheet_directory_uri() . '/contact.css',
		array( 'owc-contact-form' ),
		file_exists( $path ) ? filemtime( $path ) : wp_get_theme()->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'owc_child_enqueue_contact_styles' );

/**
 * Shared blog-card styles — the homepage "Wellness blogs" section and the
 * Blogs page (ID 40) both render owc_blog_card_html() cards. The Blogs page
 * also gets its own page stylesheet.
 */
function owc_child_enqueue_blog_styles() {
	if ( ! is_front_page() && ! is_page( 40 ) ) {
		return;
	}

	$cards_path = get_stylesheet_directory() . '/blog-cards.css';

	wp_enqueue_style(
		'owc-blog-cards',
		get_stylesheet_directory_uri() . '/blog-cards.css',
		array( 'owc-child-style' ),
		file_exists( $cards_path ) ? filemtime( $cards_path ) : wp_get_theme()->get( 'Version' )
	);

	if ( is_page( 40 ) ) {
		$path = get_stylesheet_directory() . '/blogs.css';

		wp_enqueue_style(
			'owc-blogs',
			get_stylesheet_directory_uri() . '/blogs.css',
			array( 'owc-blog-cards' ),
			file_exists( $path ) ? filemtime( $path ) : wp_get_theme()->get( 'Version' )
		);
	}
}
add_action( 'wp_enqueue_scripts', 'owc_child_enqueue_blog_styles' );

/**
 * Services pages hero (service-hero.css): every child page of Services — the
 * Theme Builder "Specific Pages: Services" template (body layout 353). The
 * Services landing page itself (ID 12) uses its own type-led header.
 */
function owc_child_enqueue_service_hero_styles() {
	if ( ! is_page() ) {
		return;
	}

	// Child pages only — the Services landing page (12) has its own header.
	if ( 12 !== (int) wp_get_post_parent_id( get_queried_object_id() ) ) {
		return;
	}

	$path = get_stylesheet_directory() . '/service-hero.css';

	wp_enqueue_style(
		'owc-service-hero',
		get_stylesheet_directory_uri() . '/service-hero.css',
		array( 'owc-child-style' ),
		file_exists( $path ) ? filemtime( $path ) : wp_get_theme()->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'owc_child_enqueue_service_hero_styles' );

/**
 * Clinic pages hero (clinic-hero.css): every child page of Our Team (page 37).
 */
function owc_child_enqueue_clinic_hero_styles() {
	if ( ! is_page() || 37 !== (int) wp_get_post_parent_id( get_queried_object_id() ) ) {
		return;
	}

	$path = get_stylesheet_directory() . '/clinic-hero.css';

	wp_enqueue_style(
		'owc-clinic-hero',
		get_stylesheet_directory_uri() . '/clinic-hero.css',
		array( 'owc-child-style' ),
		file_exists( $path ) ? filemtime( $path ) : wp_get_theme()->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'owc_child_enqueue_clinic_hero_styles' );

/**
 * Services landing page (ID 12) CSS — [owc_services_page]. Scoped under
 * .owc-services-page in the stylesheet itself.
 */
function owc_child_enqueue_services_page_styles() {
	if ( ! is_page( 12 ) ) {
		return;
	}

	$path = get_stylesheet_directory() . '/services-page.css';

	wp_enqueue_style(
		'owc-services-page',
		get_stylesheet_directory_uri() . '/services-page.css',
		array( 'owc-child-style' ),
		file_exists( $path ) ? filemtime( $path ) : wp_get_theme()->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'owc_child_enqueue_services_page_styles' );

/**
 * Page-specific CSS: only loads on the "Locations" page (ID 42), so
 * nothing here can affect any other OWC page. All rules are additionally
 * scoped under .owc-locations-page in the stylesheet itself.
 */
function owc_child_enqueue_locations_styles() {
	if ( ! is_page( 42 ) ) {
		return;
	}

	$path = get_stylesheet_directory() . '/locations.css';

	wp_enqueue_style(
		'owc-locations',
		get_stylesheet_directory_uri() . '/locations.css',
		array( 'owc-child-style' ),
		file_exists( $path ) ? filemtime( $path ) : wp_get_theme()->get( 'Version' )
	);

	// All-locations map: Leaflet + OpenStreetMap tiles, no API key needed.
	wp_enqueue_style(
		'leaflet',
		'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css',
		array(),
		'1.9.4'
	);

	wp_enqueue_script(
		'leaflet',
		'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js',
		array(),
		'1.9.4',
		true
	);

	$map_js_path = get_stylesheet_directory() . '/locations-map.js';

	wp_enqueue_script(
		'owc-locations-map',
		get_stylesheet_directory_uri() . '/locations-map.js',
		array( 'leaflet' ),
		file_exists( $map_js_path ) ? filemtime( $map_js_path ) : wp_get_theme()->get( 'Version' ),
		true
	);

	wp_localize_script(
		'owc-locations-map',
		'owcLocationsMapData',
		array(
			'markers'     => function_exists( 'owc_locations_page_get_markers' ) ? owc_locations_page_get_markers() : array(),
			// Use the public token supplied by the site environment.
			'mapboxToken' => defined( 'OWC_MAPBOX_TOKEN' ) ? OWC_MAPBOX_TOKEN : '',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'owc_child_enqueue_locations_styles' );

/**
 * URL of a file in the child theme's images/ folder with ?ver={mtime}, so a replaced
 * photo is a new URL for CDN/browser caches.
 */
function owc_child_versioned_image( $file ) {
	$path = get_stylesheet_directory() . '/images/' . $file;
	return get_stylesheet_directory_uri() . '/images/' . $file . ( file_exists( $path ) ? '?ver=' . filemtime( $path ) : '' );
}

/**
 * Front-page-only assets for the [owc_home_hero] carousel, so nothing
 * here can affect any other OWC page. Styles scoped under .owc-hero in
 * the stylesheet itself; the script only ever queries for that class.
 */
function owc_child_enqueue_home_hero_assets() {
	if ( ! is_front_page() ) {
		return;
	}

	$css_path = get_stylesheet_directory() . '/home-hero.css';
	$js_path  = get_stylesheet_directory() . '/home-hero.js';

	wp_enqueue_style(
		'owc-home-hero',
		get_stylesheet_directory_uri() . '/home-hero.css',
		array( 'owc-child-style' ),
		file_exists( $css_path ) ? filemtime( $css_path ) : wp_get_theme()->get( 'Version' )
	);

	wp_enqueue_script(
		'owc-home-hero',
		get_stylesheet_directory_uri() . '/home-hero.js',
		array(),
		file_exists( $js_path ) ? filemtime( $js_path ) : wp_get_theme()->get( 'Version' ),
		true
	);

	// Sections below the hero — see home.css for the "why one shared file"
	// note. Same is_front_page() gate as the hero assets above.
	$home_css_path = get_stylesheet_directory() . '/home.css';

	wp_enqueue_style(
		'owc-home',
		get_stylesheet_directory_uri() . '/home.css',
		array( 'owc-child-style' ),
		file_exists( $home_css_path ) ? filemtime( $home_css_path ) : wp_get_theme()->get( 'Version' )
	);

	// Static care introduction and first-visit feature.
	$intro_css_path = get_stylesheet_directory() . '/home-intro.css';
	wp_enqueue_style(
		'owc-home-intro',
		get_stylesheet_directory_uri() . '/home-intro.css',
		array( 'owc-home' ),
		file_exists( $intro_css_path ) ? filemtime( $intro_css_path ) : wp_get_theme()->get( 'Version' )
	);

	// Lets the FAQ accordion's open item close — see that file for why
	// Divi's own accordion can't do this natively.
	$faq_js_path = get_stylesheet_directory() . '/faq-accordion.js';

	wp_enqueue_script(
		'owc-faq-accordion',
		get_stylesheet_directory_uri() . '/faq-accordion.js',
		array( 'jquery' ),
		file_exists( $faq_js_path ) ? filemtime( $faq_js_path ) : wp_get_theme()->get( 'Version' ),
		true
	);
}
add_action( 'wp_enqueue_scripts', 'owc_child_enqueue_home_hero_assets' );

/**
 * Modern design layer (tokens, type, header, buttons, booking sheet, motion).
 * Loaded after every other stylesheet so it can restyle the older pages without
 * touching them. Fonts: Source Serif 4 (headlines) + Hanken Grotesk (text); see fonts/google/.
 */
function owc_child_enqueue_modern() {
	// Self-hosted copies of the Google Fonts files (fonts/google/, same files and
	// unicode-ranges as fonts.googleapis.com): no extra connections before first paint.
	$fonts = get_stylesheet_directory() . '/fonts/google/fonts.css';
	wp_enqueue_style( 'owc-fonts', get_stylesheet_directory_uri() . '/fonts/google/fonts.css', array(), filemtime( $fonts ) );
	$css = get_stylesheet_directory() . '/modern.css';
	$js  = get_stylesheet_directory() . '/modern.js';
	wp_enqueue_style( 'owc-modern', get_stylesheet_directory_uri() . '/modern.css', array( 'owc-child-style' ), filemtime( $css ) );
	wp_enqueue_script( 'owc-modern', get_stylesheet_directory_uri() . '/modern.js', array(), filemtime( $js ), true );
}
add_action( 'wp_enqueue_scripts', 'owc_child_enqueue_modern', 999 );

/*
 * No font preloads: on a slow phone connection a preloaded ~120KB headline font file
 * competed with the render-blocking CSS and delayed the first paint. The fonts
 * use font-display: swap, so text paints at once in the fallback font.
 */


function owc_child_enqueue_homepage_refresh() {
	if ( ! is_front_page() ) { return; }
	$path = get_stylesheet_directory() . '/homepage.css';
	wp_enqueue_style( 'owc-homepage-refresh', get_stylesheet_directory_uri() . '/homepage.css', array( 'owc-modern', 'owc-home-intro' ), filemtime( $path ) );
	// Reuse the Locations map in compact mode beneath the homepage FAQ intro.
	wp_enqueue_style( 'leaflet', 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css', array(), '1.9.4' );
	wp_enqueue_script( 'leaflet', 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js', array(), '1.9.4', true );
	wp_enqueue_script( 'owc-locations-map', get_stylesheet_directory_uri() . '/locations-map.js', array( 'leaflet' ), filemtime( get_stylesheet_directory() . '/locations-map.js' ), true );
	$markers = function_exists( 'owc_locations_page_get_markers' ) ? owc_locations_page_get_markers() : array();
	$markers = array_values( array_filter( $markers, static function ( $marker ) {
		return ! in_array( $marker['name'], array( 'Corporate Office', 'CPS Onsite' ), true );
	} ) );
	wp_localize_script( 'owc-locations-map', 'owcLocationsMapData', array( 'markers' => $markers, 'mapboxToken' => defined( 'OWC_MAPBOX_TOKEN' ) ? OWC_MAPBOX_TOKEN : '' ) );
	$reference = get_stylesheet_directory() . '/home-staging-sections.css';
	wp_enqueue_style( 'owc-home-staging-sections', get_stylesheet_directory_uri() . '/home-staging-sections.css', array( 'owc-homepage-refresh' ), filemtime( $reference ) );
}
add_action( 'wp_enqueue_scripts', 'owc_child_enqueue_homepage_refresh', 1000 );

/**
 * Service pages (children of Services): layout pieces from
 * owc-custom/includes/service-page-redesign.php. After modern.css.
 */
function owc_child_enqueue_service_pages() {
	if ( ! is_page() || 12 !== (int) wp_get_post_parent_id( get_queried_object_id() ) ) {
		return;
	}
	$css = get_stylesheet_directory() . '/service-pages.css';
	$js  = get_stylesheet_directory() . '/service-pages.js';
	wp_enqueue_style( 'owc-service-pages', get_stylesheet_directory_uri() . '/service-pages.css', array( 'owc-modern' ), filemtime( $css ) );
	wp_enqueue_script( 'owc-service-pages', get_stylesheet_directory_uri() . '/service-pages.js', array(), filemtime( $js ), true );
}
add_action( 'wp_enqueue_scripts', 'owc_child_enqueue_service_pages', 1000 );

/**
 * /indeed (job listings): restyle of the SociableKit jobs widget, heading and contact form.
 */
function owc_child_enqueue_indeed() {
	if ( ! is_page( 'indeed' ) ) {
		return;
	}
	$css = get_stylesheet_directory() . '/indeed.css';
	wp_enqueue_style( 'owc-indeed', get_stylesheet_directory_uri() . '/indeed.css', array( 'owc-modern' ), filemtime( $css ) );
}
add_action( 'wp_enqueue_scripts', 'owc_child_enqueue_indeed', 1000 );
add_filter(
	'body_class',
	function ( $classes ) {
		if ( is_page( 'indeed' ) ) {
			$classes[] = 'owc-indeed';
		}
		return $classes;
	}
);
