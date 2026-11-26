<?php
defined( 'ABSPATH' ) || exit;

function owc_register_divi_modules() {
	if ( ! class_exists( 'ET_Builder_Module' ) ) {
		return;
	}

	require_once __DIR__ . '/divi-modules/class-owc-practitioner-grid-module.php';
	new OWC_Practitioner_Grid_Module();

	require_once __DIR__ . '/divi-modules/class-owc-location-header-module.php';
	new OWC_Location_Header_Module();

	// Modules that replaced the code-rendered pages (all words editable in Divi).
	require_once __DIR__ . '/divi-modules/class-owc-raw-module.php';
	require_once __DIR__ . '/divi-modules/editorial-modules.php';
	require_once __DIR__ . '/divi-modules/class-owc-spec-module.php';
	foreach ( owc_divi_module_classes() as $class ) {
		owc_divi_module_instances( new $class() );
	}
	owc_register_spec_modules();
}

/** Every OWC page-module class, parents and children. Extended as pages are converted. */
function owc_divi_module_classes() {
	return array(
		'OWC_Ed_Hero_Module',
		'OWC_Ed_Hero_Item_Module',
		'OWC_Ed_Faq_Module',
		'OWC_Ed_Faq_Item_Module',
		'OWC_Ed_Cta_Module',
		'OWC_Ed_Link_Module',
	);
}
add_action( 'et_builder_ready', 'owc_register_divi_modules' );

/**
 * The old page shortcodes were never run through wptexturize (WordPress skips
 * shortcode output), so " - " stayed a hyphen and quotes stayed as typed. Keep
 * the OWC modules' text exactly as stored too.
 */
add_filter(
	'no_texturize_shortcodes',
	static function ( $tags ) {
		foreach ( array( 'owc_ed_hero', 'owc_ed_hero_item', 'owc_ed_faq', 'owc_ed_faq_item', 'owc_ed_cta', 'owc_ed_link' ) as $t ) {
			$tags[] = $t;
		}
		if ( function_exists( 'owc_divi_module_slugs' ) ) {
			$tags = array_merge( $tags, owc_divi_module_slugs() );
		}
		return array_unique( $tags );
	}
);

/** Slugs of all OWC page modules (explicit classes + spec definitions). */
function owc_divi_module_slugs() {
	$slugs = array( 'owc_ed_hero', 'owc_ed_hero_item', 'owc_ed_faq', 'owc_ed_faq_item', 'owc_ed_cta', 'owc_ed_link' );
	return array_merge( $slugs, array_keys( owc_divi_specs() ) );
}

/* ------------------------------------------------------------------ */
/* Visual Builder previews for the OWC page modules                    */
/* ------------------------------------------------------------------ */

/** Module instances by slug, filled when Divi registers them. */
function owc_divi_module_instances( $add = null ) {
	static $all = array();
	if ( $add ) {
		$all[ $add->slug ] = $add;
	}
	return $all;
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! function_exists( 'et_core_is_fb_enabled' ) || ! et_core_is_fb_enabled() ) {
			return;
		}
		$fields   = array();
		$children = array();
		$is_child = array();
		foreach ( owc_divi_module_instances() as $slug => $m ) {
			$fields[ $slug ]   = array_keys( $m->get_fields() );
			$is_child[ $slug ] = 'child' === $m->type;
			if ( ! empty( $m->child_slug ) ) {
				$children[ $slug ] = $m->child_slug;
			}
		}
		$path = get_stylesheet_directory() . '/divi-modules-vb.js';
		wp_enqueue_script( 'owc-divi-modules-vb', get_stylesheet_directory_uri() . '/divi-modules-vb.js', array( 'jquery', 'react-dom' ), filemtime( $path ), true );
		wp_localize_script(
			'owc-divi-modules-vb',
			'OWC_VB',
			array(
				'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'owc_vb_render' ),
				'fields'   => $fields,
				'children' => $children,
				'isChild'  => $is_child,
			)
		);
	}
);

/** Renders one OWC module (with its child items) exactly as the front end would. */
function owc_vb_render_ajax() {
	check_ajax_referer( 'owc_vb_render', 'nonce' );
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_send_json_error( 'forbidden', 403 );
	}
	$data = json_decode( wp_unslash( $_POST['data'] ?? '' ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$ok   = owc_divi_module_slugs();
	if ( ! is_array( $data ) || ! in_array( $data['type'] ?? '', $ok, true ) ) {
		wp_send_json_error( 'bad module' );
	}
	$inner = (string) ( $data['content'] ?? '' );
	foreach ( (array) ( $data['children'] ?? array() ) as $c ) {
		if ( ! in_array( $c['type'] ?? '', $ok, true ) ) {
			continue;
		}
		$inner .= OWC_Divi_Shortcodes::sc( $c['type'], (array) ( $c['attrs'] ?? array() ), (string) ( $c['content'] ?? '' ) );
	}
	$sc = OWC_Divi_Shortcodes::sc( $data['type'], (array) ( $data['attrs'] ?? array() ), $inner );
	wp_send_json_success( do_shortcode( $sc ) );
}
add_action( 'wp_ajax_owc_vb_render', 'owc_vb_render_ajax' );

/** Shortcode string builder shared by the converter and the builder preview. */
class OWC_Divi_Shortcodes {
	public static function enc( $v ) {
		return str_replace( array( '\\', '"', '[', ']' ), array( '%5c', '%22', '%91', '%93' ), (string) $v );
	}

	public static function sc( $tag, $attrs = array(), $content = null ) {
		$a = '';
		foreach ( $attrs as $k => $v ) {
			if ( null === $v || '' === $v || ! preg_match( '/^[a-z0-9_]+$/', (string) $k ) ) {
				continue;
			}
			$a .= ' ' . $k . '="' . self::enc( $v ) . '"';
		}
		$a .= ' _builder_version="4.27.7" _module_preset="default"';
		return null === $content ? "[{$tag}{$a}][/{$tag}]" : "[{$tag}{$a}]{$content}[/{$tag}]";
	}
}

/** Load the Divi builder (and so the OWC modules) for the preview AJAX action too. */
add_filter(
	'et_builder_load_actions',
	static function ( $actions ) {
		$actions[] = 'owc_vb_render';
		return $actions;
	}
);
