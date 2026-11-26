<?php
/**
 * Base class for the "OWC" Divi modules that replace the code-rendered pages.
 *
 * Goal: every word on those pages is editable in Divi (module settings), while
 * the front end renders EXACTLY the markup the old shortcodes produced, so the
 * existing page CSS keeps working unchanged.
 *
 * - Divi's usual .et_pb_module wrapper is skipped on the front end, and the
 *   Visual Builder preview is rendered by the server (divi-modules-vb.js).
 * - Design-tab options are switched off: the look comes from the theme CSS.
 * - Parents expand two placeholders in their children's output:
 *     %%owc_p%%  -> the page style prefix (e.g. "owc-faq")
 *     %%owc_n%%  -> 01, 02, 03 ... in child order
 */

defined( 'ABSPATH' ) || exit;

abstract class OWC_Raw_Module extends ET_Builder_Module {

	// Full Visual Builder support: the preview comes from owc-child/divi-modules-vb.js,
	// which asks the server to render the module (see owc_vb_render_ajax()).
	public $vb_support = 'on';

	/**
	 * Divi wraps 'on' third-party modules in its own <div class="et_pb_module">.
	 * Skip that: the page CSS expects exactly the markup this module renders.
	 */
	protected function _render_module_wrapper( $output = '', $render_slug = '' ) {
		return $output;
	}

	/** Page style prefixes the editorial pages use. */
	public static function styles() {
		return array(
			'owc-about'   => 'About Us',
			'owc-faq'     => 'FAQ',
			'owc-contact' => 'Contact',
			'owc-careers' => 'Careers',
		);
	}

	protected function base_init( $name, $plural = '' ) {
		$this->name             = $name;
		$this->plural           = $plural ? $plural : $name;
		$this->advanced_fields  = false;
		$this->custom_css_fields = array();
		$this->settings_modal_toggles = array(
			'general' => array(
				'toggles' => array(
					'main_content' => esc_html__( 'Text', 'owc-custom' ),
					'items'        => esc_html__( 'Links & media', 'owc-custom' ),
					'style'        => esc_html__( 'Page style', 'owc-custom' ),
				),
			),
		);
	}

	/** Field helpers. */
	protected function text( $label, $desc = '', $toggle = 'main_content' ) {
		return array(
			'label'           => $label,
			'type'            => 'text',
			'option_category' => 'basic_option',
			'description'     => $desc,
			'toggle_slug'     => $toggle,
		);
	}

	protected function rich( $label, $desc = '' ) {
		return array(
			'label'           => $label,
			'type'            => 'tiny_mce',
			'option_category' => 'basic_option',
			'description'     => $desc,
			'toggle_slug'     => 'main_content',
		);
	}

	protected function url( $label ) {
		return array(
			'label'           => $label,
			'type'            => 'text',
			'option_category' => 'basic_option',
			'description'     => esc_html__( 'Full URL, tel: or mailto: link.', 'owc-custom' ),
			'toggle_slug'     => 'items',
		);
	}

	protected function image( $label ) {
		return array(
			'label'              => $label,
			'type'               => 'upload',
			'option_category'    => 'basic_option',
			'upload_button_text' => esc_attr__( 'Upload an image', 'owc-custom' ),
			'choose_text'        => esc_attr__( 'Choose an Image', 'owc-custom' ),
			'update_text'        => esc_attr__( 'Set As Image', 'owc-custom' ),
			'toggle_slug'        => 'items',
		);
	}

	protected function yesno( $label, $default = 'on', $toggle = 'items' ) {
		return array(
			'label'           => $label,
			'type'            => 'yes_no_button',
			'option_category' => 'basic_option',
			'options'         => array(
				'on'  => esc_html__( 'Yes', 'owc-custom' ),
				'off' => esc_html__( 'No', 'owc-custom' ),
			),
			'default'         => $default,
			'toggle_slug'     => $toggle,
		);
	}

	protected function style_field() {
		return array(
			'label'           => esc_html__( 'Page style', 'owc-custom' ),
			'type'            => 'select',
			'option_category' => 'configuration',
			'options'         => self::styles(),
			'default'         => 'owc-about',
			'description'     => esc_html__( 'Which page design this block uses. Leave as set.', 'owc-custom' ),
			'toggle_slug'     => 'style',
		);
	}

	/** A prop as safe HTML (inline markup and entities allowed). */
	protected function p( $key ) {
		$v = isset( $this->props[ $key ] ) ? (string) $this->props[ $key ] : '';
		$v = str_replace( array( '&#91;', '&#93;' ), array( '[', ']' ), $v );
		return wp_kses_post( $v );
	}

	/** The rich-text content field, as stored. */
	protected function body() {
		$c = (string) $this->content;
		// Divi may wrap the stored HTML in a stray paragraph; the stored markup is authoritative.
		$c = preg_replace( '#^\s*<p>\s*</p>\s*#', '', $c );
		return trim( $c );
	}

	protected function prefix() {
		$s = isset( $this->props['style'] ) ? $this->props['style'] : '';
		return array_key_exists( $s, self::styles() ) ? $s : 'owc-about';
	}

	/** Expand child placeholders (prefix + running number). */
	protected function expand_children( $html, $prefix ) {
		$n    = 0;
		$html = preg_replace_callback(
			'/%%owc_n%%/',
			static function () use ( &$n ) {
				return sprintf( '%02d', ++$n );
			},
			$html
		);
		return str_replace( '%%owc_p%%', $prefix, $html );
	}

	protected function arrow( $prefix ) {
		return '<span class="' . esc_attr( $prefix ) . '-arrow" aria-hidden="true">&rarr;</span>';
	}
}

/**
 * Same as OWC_Raw_Module, for child items (no own fullwidth flag).
 */
abstract class OWC_Raw_Child_Module extends OWC_Raw_Module {
	public $type = 'child';
}
