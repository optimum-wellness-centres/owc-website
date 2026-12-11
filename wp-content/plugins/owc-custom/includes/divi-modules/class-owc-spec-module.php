<?php
/**
 * Spec-driven OWC modules: one generic Divi module class, many definitions.
 *
 * A definition (see owc_divi_specs()) gives a module its name, fields, an
 * optional child item type, and a render callback that returns the exact
 * markup the old shortcode produced. All words come from fields, so they are
 * editable in Divi; the layout stays in code.
 *
 * Child items pass their field values up to the parent (base64 JSON inside an
 * HTML comment marker), so the parent's render callback receives structured
 * items and decides grouping, numbering and wrappers.
 */

defined( 'ABSPATH' ) || exit;

class OWC_Spec_Module extends OWC_Raw_Module {
	protected $spec;

	public function __construct( $slug, $spec ) {
		$this->slug = $slug;
		$this->spec = $spec;
		parent::__construct();
	}

	protected function init() {
		$this->base_init( $this->spec['name'], $this->spec['plural'] ?? '' );
		if ( ! empty( $this->spec['child'] ) ) {
			$this->child_slug      = $this->spec['child'];
			$this->child_item_text = $this->spec['child_label'] ?? 'Item';
		}
		$this->fullwidth = $this->spec['fullwidth'] ?? true;
	}

	public function get_fields() {
		return $this->spec['fields'] ?? array();
	}

	public function render( $attrs, $content, $render_slug ) {
		$items = array();
		if ( ! empty( $this->spec['child'] ) && preg_match_all( '#<!--owc:item:([A-Za-z0-9+/=]+)-->#', (string) $this->content, $m ) ) {
			foreach ( $m[1] as $b64 ) {
				$items[] = new OWC_Spec_Values( json_decode( base64_decode( $b64 ), true ) );
			}
		}
		$vals = $this->props;
		if ( empty( $this->spec['child'] ) ) {
			$vals['content'] = $this->content;
		}
		return call_user_func( $this->spec['render'], new OWC_Spec_Values( $vals ), $items );
	}
}

class OWC_Spec_Child_Module extends OWC_Raw_Module {
	public $type = 'child';
	protected $spec;

	public function __construct( $slug, $spec ) {
		$this->slug = $slug;
		$this->spec = $spec;
		parent::__construct();
	}

	protected function init() {
		$this->base_init( $this->spec['name'], $this->spec['plural'] ?? '' );
		$this->child_title_var = $this->spec['title_var'] ?? '';
		if ( ! empty( $this->spec['title_fallback'] ) ) {
			$this->child_title_fallback_var = $this->spec['title_fallback'];
		}
	}

	public function get_fields() {
		return $this->spec['fields'] ?? array();
	}

	public function render( $attrs, $content, $render_slug ) {
		$vals = array();
		foreach ( array_keys( $this->get_fields() ) as $k ) {
			if ( 'content' !== $k ) {
				$vals[ $k ] = isset( $this->props[ $k ] ) ? $this->props[ $k ] : '';
			}
		}
		$vals['content'] = (string) $this->content;
		return '<!--owc:item:' . base64_encode( wp_json_encode( $vals ) ) . '-->';
	}
}

/** Instantiate every spec as a Divi module. */
function owc_register_spec_modules() {
	foreach ( owc_divi_specs() as $slug => $spec ) {
		$m = ! empty( $spec['is_child'] ) ? new OWC_Spec_Child_Module( $slug, $spec ) : new OWC_Spec_Module( $slug, $spec );
		owc_divi_module_instances( $m );
	}
}

