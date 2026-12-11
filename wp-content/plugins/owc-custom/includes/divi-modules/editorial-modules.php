<?php
/**
 * Editorial page modules (About Us, FAQ, Contact, Careers).
 *
 * Each renders the same markup the old [owc_*_page] shortcodes produced, with
 * the words coming from module settings. "Page style" picks the CSS prefix
 * (owc-about-*, owc-faq-*, ...), so one module serves all four pages.
 *
 * Children render wrapped in <!--owc:KIND--> ... <!--/owc--> markers; the
 * parent groups them back into the original structure.
 */

defined( 'ABSPATH' ) || exit;

/** Split rendered children into [ kind, html ] pairs, in order. */
function owc_ed_children( $html ) {
	$out = array();
	if ( preg_match_all( '#<!--owc:([a-z_]+)-->(.*?)<!--/owc-->#s', (string) $html, $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $x ) {
			$out[] = array( $x[1], $x[2] );
		}
	}
	return $out;
}

/** Collect child html of one kind, joined. */
function owc_ed_kind( $children, $kind, $glue = '' ) {
	$parts = array();
	foreach ( $children as $c ) {
		if ( $kind === $c[0] ) {
			$parts[] = $c[1];
		}
	}
	return implode( $glue, $parts );
}

/* ------------------------------------------------------------------ */
/* Page hero: eyebrow, H1 (+ emphasised tail), intro paragraphs, stats  */
/* ------------------------------------------------------------------ */

class OWC_Ed_Hero_Module extends OWC_Raw_Module {
	public $slug = 'owc_ed_hero';

	protected function init() {
		$this->base_init( esc_html__( 'OWC Page Hero', 'owc-custom' ) );
		$this->fullwidth       = true;
		$this->child_slug      = 'owc_ed_hero_item';
		$this->child_item_text = esc_html__( 'Intro paragraph or stat', 'owc-custom' );
	}

	public function get_fields() {
		return array(
			'eyebrow'  => $this->text( esc_html__( 'Eyebrow', 'owc-custom' ), esc_html__( 'Small label above the title.', 'owc-custom' ) ),
			'title'    => $this->text( esc_html__( 'Title (H1)', 'owc-custom' ) ),
			'title_em' => $this->text( esc_html__( 'Title — emphasised ending', 'owc-custom' ), esc_html__( 'Shown in the accent style after the title.', 'owc-custom' ) ),
			'style'    => $this->style_field(),
		);
	}

	public function render( $attrs, $content, $render_slug ) {
		$p     = $this->prefix();
		$kids  = owc_ed_children( $this->content );
		$em    = $this->p( 'title_em' );
		$title = $this->p( 'title' ) . ( '' !== $em ? ' <span>' . $em . '</span>' : '' );
		$lede  = owc_ed_kind( $kids, 'para', "\n\t\t\t\t" );
		$stats = owc_ed_kind( $kids, 'stat' );

		$out  = "\n\t<section class=\"{$p}-hero\">\n\t\t<div class=\"{$p}-container\">\n";
		$out .= '' !== $this->p( 'eyebrow' ) ? "\t\t\t<p class=\"{$p}-eyebrow\">" . $this->p( 'eyebrow' ) . "</p>\n" : '';
		$out .= "\t\t\t<h1 class=\"{$p}-title\">{$title}</h1>\n";
		$out .= '' !== $lede ? "\t\t\t<div class=\"{$p}-lede\">\n\t\t\t\t{$lede}\n\t\t\t</div>\n" : '';
		$out .= '' !== $stats ? "\t\t\t<dl class=\"{$p}-stats\">{$stats}</dl>\n" : '';
		$out .= "\t\t</div>\n\t</section>\n";
		return $this->expand_children( $out, $p );
	}
}

class OWC_Ed_Hero_Item_Module extends OWC_Raw_Child_Module {
	public $slug = 'owc_ed_hero_item';

	protected function init() {
		$this->base_init( esc_html__( 'Intro paragraph or stat', 'owc-custom' ), esc_html__( 'Intro paragraphs and stats', 'owc-custom' ) );
		$this->child_title_var          = 'admin_label';
		$this->child_title_fallback_var = 'value';
	}

	public function get_fields() {
		return array(
			'kind'    => array(
				'label'           => esc_html__( 'Type', 'owc-custom' ),
				'type'            => 'select',
				'option_category' => 'basic_option',
				'options'         => array(
					'para' => esc_html__( 'Intro paragraph', 'owc-custom' ),
					'stat' => esc_html__( 'Stat (figure + label)', 'owc-custom' ),
				),
				'default'         => 'para',
				'affects'         => array( 'value', 'label', 'content' ),
				'toggle_slug'     => 'main_content',
			),
			'content' => array_merge( $this->rich( esc_html__( 'Paragraph', 'owc-custom' ) ), array( 'depends_show_if' => 'para' ) ),
			'value'   => array_merge( $this->text( esc_html__( 'Figure', 'owc-custom' ), esc_html__( 'e.g. 25+', 'owc-custom' ) ), array( 'depends_show_if' => 'stat' ) ),
			'label'   => array_merge( $this->text( esc_html__( 'Label', 'owc-custom' ) ), array( 'depends_show_if' => 'stat' ) ),
		);
	}

	public function render( $attrs, $content, $render_slug ) {
		if ( 'stat' === ( $this->props['kind'] ?? 'para' ) ) {
			return '<!--owc:stat--><div class="%%owc_p%%-stat"><dt>' . $this->p( 'value' ) . '</dt><dd>' . $this->p( 'label' ) . '</dd></div><!--/owc-->';
		}
		return '<!--owc:para-->' . $this->body() . '<!--/owc-->';
	}
}

/* ------------------------------------------------------------------ */
/* FAQ list: numbered <details> items                                  */
/* ------------------------------------------------------------------ */

class OWC_Ed_Faq_Module extends OWC_Raw_Module {
	public $slug = 'owc_ed_faq';

	protected function init() {
		$this->base_init( esc_html__( 'OWC FAQ List', 'owc-custom' ) );
		$this->fullwidth       = true;
		$this->child_slug      = 'owc_ed_faq_item';
		$this->child_item_text = esc_html__( 'Question', 'owc-custom' );
	}

	public function get_fields() {
		return array( 'style' => $this->style_field() );
	}

	public function render( $attrs, $content, $render_slug ) {
		$p    = $this->prefix();
		$list = owc_ed_kind( owc_ed_children( $this->content ), 'faq' );
		return $this->expand_children( "\n\t<section class=\"{$p}-list\">\n\t\t<div class=\"{$p}-container\">{$list}</div>\n\t</section>\n", $p );
	}
}

class OWC_Ed_Faq_Item_Module extends OWC_Raw_Child_Module {
	public $slug = 'owc_ed_faq_item';

	protected function init() {
		$this->base_init( esc_html__( 'Question', 'owc-custom' ), esc_html__( 'Questions', 'owc-custom' ) );
		$this->child_title_var = 'question';
	}

	public function get_fields() {
		return array(
			'question' => $this->text( esc_html__( 'Question', 'owc-custom' ) ),
			'content'  => $this->rich( esc_html__( 'Answer', 'owc-custom' ) ),
		);
	}

	public function render( $attrs, $content, $render_slug ) {
		return '<!--owc:faq--><details class="%%owc_p%%-item" name="owc-faq">'
			. '<summary><span class="%%owc_p%%-num">%%owc_n%%</span>'
			. '<h3 class="%%owc_p%%-q">' . $this->p( 'question' ) . '</h3>' // H3 for SEO; faq.css keeps the plain-text look
			. '<span class="%%owc_p%%-toggle" aria-hidden="true"></span></summary>'
			. '<div class="%%owc_p%%-a">' . $this->body() . '</div>'
			. '</details><!--/owc-->';
	}
}

/* ------------------------------------------------------------------ */
/* Call to action: eyebrow, H2, a row of arrow links                    */
/* ------------------------------------------------------------------ */

class OWC_Ed_Cta_Module extends OWC_Raw_Module {
	public $slug = 'owc_ed_cta';

	protected function init() {
		$this->base_init( esc_html__( 'OWC Call to Action', 'owc-custom' ) );
		$this->fullwidth       = true;
		$this->child_slug      = 'owc_ed_link';
		$this->child_item_text = esc_html__( 'Link', 'owc-custom' );
	}

	public function get_fields() {
		return array(
			'eyebrow' => $this->text( esc_html__( 'Eyebrow', 'owc-custom' ) ),
			'heading' => $this->text( esc_html__( 'Heading (H2)', 'owc-custom' ) ),
			'style'   => $this->style_field(),
		);
	}

	public function render( $attrs, $content, $render_slug ) {
		$p     = $this->prefix();
		$links = owc_ed_kind( owc_ed_children( $this->content ), 'link', "\n\t\t\t\t" );
		$out   = "\n\t<section class=\"{$p}-cta\">\n\t\t<div class=\"{$p}-container\">\n";
		$out  .= '' !== $this->p( 'eyebrow' ) ? "\t\t\t<p class=\"{$p}-eyebrow\">" . $this->p( 'eyebrow' ) . "</p>\n" : '';
		$out  .= "\t\t\t<h2 class=\"{$p}-heading\">" . $this->p( 'heading' ) . "</h2>\n";
		$out  .= "\t\t\t<p class=\"{$p}-cta-links\">\n\t\t\t\t{$links}\n\t\t\t</p>\n\t\t</div>\n\t</section>\n";
		return $this->expand_children( $out, $p );
	}
}

class OWC_Ed_Link_Module extends OWC_Raw_Child_Module {
	public $slug = 'owc_ed_link';

	protected function init() {
		$this->base_init( esc_html__( 'Link', 'owc-custom' ), esc_html__( 'Links', 'owc-custom' ) );
		$this->child_title_var = 'label';
	}

	public function get_fields() {
		return array(
			'label' => $this->text( esc_html__( 'Link text', 'owc-custom' ) ),
			'url'   => $this->url( esc_html__( 'Link URL', 'owc-custom' ) ),
			'arrow' => $this->yesno( esc_html__( 'Show arrow', 'owc-custom' ) ),
		);
	}

	public function render( $attrs, $content, $render_slug ) {
		$arrow = 'off' === ( $this->props['arrow'] ?? 'on' ) ? '' : ' <span class="%%owc_p%%-arrow" aria-hidden="true">&rarr;</span>';
		return '<!--owc:link--><a href="' . esc_url( $this->props['url'] ?? '' ) . '">' . $this->p( 'label' ) . $arrow . '</a><!--/owc-->';
	}
}
