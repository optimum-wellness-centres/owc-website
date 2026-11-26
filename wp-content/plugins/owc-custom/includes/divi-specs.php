<?php
/**
 * Spec helpers for the OWC Divi modules (loaded on every request; the module
 * classes themselves load with Divi). Page specs live in divi-specs/*.php.
 */

defined( 'ABSPATH' ) || exit;

/** Field-definition shorthands for specs. */
function owc_f( $type, $label, $extra = array() ) {
	$base = array(
		'label'           => $label,
		'option_category' => 'basic_option',
		'toggle_slug'     => 'main_content',
	);
	switch ( $type ) {
		case 'text':
			$base['type'] = 'text';
			break;
		case 'textarea':
			$base['type'] = 'textarea';
			break;
		case 'rich':
			$base['type'] = 'tiny_mce';
			break;
		case 'url':
			$base['type']        = 'text';
			$base['toggle_slug'] = 'items';
			$base['description'] = 'Full URL, tel: or mailto: link.';
			break;
		case 'image':
			$base['type']               = 'upload';
			$base['toggle_slug']        = 'items';
			$base['upload_button_text'] = 'Upload an image';
			$base['choose_text']        = 'Choose an Image';
			$base['update_text']        = 'Set As Image';
			break;
		case 'gallery':
			$base['type']                  = 'upload-gallery';
			$base['toggle_slug']           = 'items';
			$base['computed_affects']      = array();
			break;
		case 'yesno':
			$base['type']        = 'yes_no_button';
			$base['options']     = array( 'on' => 'Yes', 'off' => 'No' );
			$base['toggle_slug'] = 'items';
			break;
		case 'config':
			$base['type']            = 'text';
			$base['option_category'] = 'configuration';
			$base['toggle_slug']     = 'style';
			break;
	}
	return array_merge( $base, $extra );
}

/** Accessor handed to render callbacks. */
class OWC_Spec_Values {
	private $v;

	public function __construct( $values ) {
		$this->v = (array) $values;
	}

	/** Field as safe HTML text (entities + inline markup kept). */
	public function t( $k, $default = '' ) {
		$x = isset( $this->v[ $k ] ) && '' !== $this->v[ $k ] ? (string) $this->v[ $k ] : (string) $default;
		return wp_kses_post( str_replace( array( '&#91;', '&#93;' ), array( '[', ']' ), $x ) );
	}

	/** Field raw (for URLs, ids, switches). */
	public function raw( $k, $default = '' ) {
		$x = isset( $this->v[ $k ] ) && '' !== $this->v[ $k ] ? (string) $this->v[ $k ] : (string) $default;
		// Divi stores [ and ] inside settings as &#91; / &#93;.
		return str_replace( array( '&#91;', '&#93;' ), array( '[', ']' ), $x );
	}

	public function on( $k, $default = 'on' ) {
		return 'on' === $this->raw( $k, $default );
	}

	/** Rich-text content as stored. */
	public function content() {
		return trim( (string) ( $this->v['content'] ?? '' ) );
	}

	/** Paragraphs of a plain textarea (blank-line separated), unwrapped. */
	public function paras( $k ) {
		$out = array();
		foreach ( preg_split( '/\n\s*\n/', str_replace( "\r", '', $this->raw( $k ) ) ) as $p ) {
			$p = trim( $p );
			if ( '' !== $p ) {
				$out[] = wp_kses_post( $p );
			}
		}
		return $out;
	}
}

/** All spec definitions, collected from the per-page spec files. */
function owc_divi_specs() {
	static $specs = null;
	if ( null === $specs ) {
		$specs = apply_filters( 'owc_divi_specs', array() );
	}
	return $specs;
}

foreach ( glob( __DIR__ . '/divi-specs/*.php' ) as $owc_spec_file ) {
	require_once $owc_spec_file;
}
